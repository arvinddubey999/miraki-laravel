<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentGatewayService
{
    // ---------- CASHFREE (PG API v2023-08-01) ----------

    public function cashfreeAppId(): string
    {
        return trim((string) config('services.cashfree.app_id', ''));
    }

    public function cashfreeSecret(): string
    {
        return trim((string) config('services.cashfree.secret_key', ''));
    }

    public function cashfreeMode(): string
    {
        // Auto-detect Cashfree test keys (TEST...) so sandbox testing never hits production endpoint by mistake
        if (str_starts_with(strtoupper($this->cashfreeAppId()), 'TEST') || str_starts_with(strtolower($this->cashfreeSecret()), 'cfsk_ma_test_')) {
            return 'sandbox';
        }
        return strtoupper((string) config('services.cashfree.env', 'SANDBOX')) === 'PRODUCTION'
            ? 'production'
            : 'sandbox';
    }

    public function isCashfreeConfigured(): bool
    {
        return $this->cashfreeAppId() !== '' && $this->cashfreeSecret() !== '';
    }

    private function cashfreeBaseUrl(): string
    {
        return $this->cashfreeMode() === 'production'
            ? 'https://api.cashfree.com/pg'
            : 'https://sandbox.cashfree.com/pg';
    }

    public function createCashfreeOrder(Order $order): array
    {
        if (!$this->isCashfreeConfigured()) {
            return [
                'ok' => false,
                'configured' => false,
                'message' => 'Cashfree API keys are not configured in .env yet.',
            ];
        }

        $phone = substr(preg_replace('/\D/', '', (string) $order->customer_phone), -10);
        if (strlen($phone) !== 10) {
            $phone = '9999999999';
        }
        $cfOrderId = $order->order_number . '-' . substr((string) time(), -4);

        try {
            $resp = Http::withHeaders([
                'x-client-id' => $this->cashfreeAppId(),
                'x-client-secret' => $this->cashfreeSecret(),
                'x-api-version' => config('services.cashfree.api_version', '2023-08-01'),
                'Content-Type' => 'application/json',
            ])->post($this->cashfreeBaseUrl() . '/orders', [
                'order_id' => $cfOrderId,
                'order_amount' => round((float) $order->grand_total, 2),
                'order_currency' => 'INR',
                'customer_details' => [
                    'customer_id' => 'cust_' . ($order->user_id ?: $order->id),
                    'customer_name' => $order->customer_name,
                    'customer_email' => $order->customer_email ?: 'customer@mirakijewels.in',
                    'customer_phone' => $phone,
                ],
                'order_meta' => [
                    'return_url' => route('payments.cashfree.return', ['order' => $order->id]) . '?order_id={order_id}',
                    'notify_url' => route('webhooks.cashfree'),
                ],
                'order_note' => 'MIRAKI JEWELS Order ' . $order->order_number,
            ]);

            if (!$resp->successful()) {
                Log::error('Cashfree create order failed', ['status' => $resp->status(), 'body' => $resp->body()]);
                return [
                    'ok' => false,
                    'configured' => true,
                    'message' => $resp->json('message') ?: 'Cashfree order creation failed.',
                ];
            }

            $data = $resp->json();
            return [
                'ok' => true,
                'configured' => true,
                'provider' => 'CASHFREE',
                'mode' => $this->cashfreeMode(),
                'gateway_order_id' => $data['order_id'] ?? $cfOrderId,
                'payment_session_id' => $data['payment_session_id'] ?? '',
            ];
        } catch (\Throwable $e) {
            Log::error('Cashfree exception: ' . $e->getMessage());
            return [
                'ok' => false,
                'configured' => true,
                'message' => 'Could not connect to Cashfree. Please try again.',
            ];
        }
    }

    public function verifyCashfreeOrder(string $gatewayOrderId): array
    {
        if (!$this->isCashfreeConfigured()) {
            return ['ok' => false, 'paid' => false];
        }

        try {
            $resp = Http::withHeaders([
                'x-client-id' => $this->cashfreeAppId(),
                'x-client-secret' => $this->cashfreeSecret(),
                'x-api-version' => config('services.cashfree.api_version', '2023-08-01'),
            ])->get($this->cashfreeBaseUrl() . '/orders/' . urlencode($gatewayOrderId));

            if (!$resp->successful()) {
                return ['ok' => false, 'paid' => false, 'status' => 'ERROR'];
            }

            $status = strtoupper((string) $resp->json('order_status', ''));
            $cfPaymentId = (string) ($resp->json('cf_order_id') ?? $gatewayOrderId);

            return [
                'ok' => true,
                'paid' => $status === 'PAID',
                'status' => $status,
                'payment_id' => $cfPaymentId,
            ];
        } catch (\Throwable $e) {
            Log::error('Cashfree verify error: ' . $e->getMessage());
            return ['ok' => false, 'paid' => false, 'status' => 'EXCEPTION'];
        }
    }

    public function verifyCashfreeWebhookSignature(string $rawBody, string $timestamp, string $signature): bool
    {
        $secret = $this->cashfreeSecret();
        if ($secret === '' || $timestamp === '' || $signature === '') {
            return false;
        }
        $expected = base64_encode(hash_hmac('sha256', $timestamp . $rawBody, $secret, true));
        return hash_equals($expected, $signature);
    }

    // ---------- RAZORPAY (Orders API v1) ----------

    public function razorpayKeyId(): string
    {
        return trim((string) config('services.razorpay.key_id', ''));
    }

    public function razorpaySecret(): string
    {
        return trim((string) config('services.razorpay.key_secret', ''));
    }

    public function isRazorpayConfigured(): bool
    {
        return $this->razorpayKeyId() !== '' && $this->razorpaySecret() !== '';
    }

    public function createRazorpayOrder(Order $order): array
    {
        if (!$this->isRazorpayConfigured()) {
            return [
                'ok' => false,
                'configured' => false,
                'message' => 'Razorpay API keys are not configured in .env yet.',
            ];
        }

        $amountPaise = (int) round((float) $order->grand_total * 100);
        try {
            $resp = Http::withBasicAuth($this->razorpayKeyId(), $this->razorpaySecret())
                ->post('https://api.razorpay.com/v1/orders', [
                    'amount' => $amountPaise,
                    'currency' => 'INR',
                    'receipt' => $order->order_number,
                    'notes' => [
                        'miraki_order_id' => (string) $order->id,
                        'order_number' => $order->order_number,
                    ],
                ]);

            if (!$resp->successful()) {
                Log::error('Razorpay create order failed', ['status' => $resp->status(), 'body' => $resp->body()]);
                return [
                    'ok' => false,
                    'configured' => true,
                    'message' => $resp->json('error.description') ?: 'Razorpay order creation failed.',
                ];
            }

            $data = $resp->json();
            return [
                'ok' => true,
                'configured' => true,
                'provider' => 'RAZORPAY',
                'key_id' => $this->razorpayKeyId(),
                'gateway_order_id' => $data['id'] ?? '',
                'amount' => $data['amount'] ?? $amountPaise,
                'currency' => $data['currency'] ?? 'INR',
            ];
        } catch (\Throwable $e) {
            Log::error('Razorpay exception: ' . $e->getMessage());
            return [
                'ok' => false,
                'configured' => true,
                'message' => 'Could not connect to Razorpay. Please try again.',
            ];
        }
    }

    public function verifyRazorpaySignature(string $razorpayOrderId, string $razorpayPaymentId, string $signature): bool
    {
        $secret = $this->razorpaySecret();
        if ($secret === '' || $razorpayOrderId === '' || $razorpayPaymentId === '' || $signature === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, $secret);
        return hash_equals($expected, $signature);
    }

    public function verifyRazorpayWebhookSignature(string $rawBody, string $signature): bool
    {
        $webhookSecret = trim((string) config('services.razorpay.webhook_secret', '')) ?: $this->razorpaySecret();
        if ($webhookSecret === '' || $signature === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $rawBody, $webhookSecret);
        return hash_equals($expected, $signature);
    }
}
