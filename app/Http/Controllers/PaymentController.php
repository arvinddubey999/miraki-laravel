<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Services\AdminAlertService;
use App\Services\PaymentGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentGatewayService $gateway,
        private readonly AdminAlertService $alerts,
    ) {}

    /**
     * Create a live Cashfree or Razorpay gateway order for an existing pending order.
     */
    public function initiate(Request $request, Order $order)
    {
        if (Auth::check() && $order->user_id && $order->user_id !== Auth::id()) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized order access.'], 403);
        }

        if ($order->payment_status === 'PAID') {
            return response()->json(['ok' => true, 'already_paid' => true, 'order' => $order]);
        }

        $method = strtoupper((string) $order->payment_method);

        if ($method === 'CASHFREE') {
            $res = $this->gateway->createCashfreeOrder($order);
            if (!$res['ok']) {
                return response()->json($res, $res['configured'] ? 502 : 200);
            }
            $order->update(['gateway_order_id' => $res['gateway_order_id']]);
            return response()->json([
                'ok' => true,
                'configured' => true,
                'provider' => 'CASHFREE',
                'mode' => $res['mode'],
                'payment_session_id' => $res['payment_session_id'],
                'gateway_order_id' => $res['gateway_order_id'],
                'order_id' => $order->id,
                'order_number' => $order->order_number,
            ]);
        }

        if ($method === 'RAZORPAY') {
            $res = $this->gateway->createRazorpayOrder($order);
            if (!$res['ok']) {
                return response()->json($res, $res['configured'] ? 502 : 200);
            }
            $order->update(['gateway_order_id' => $res['gateway_order_id']]);
            return response()->json([
                'ok' => true,
                'configured' => true,
                'provider' => 'RAZORPAY',
                'key_id' => $res['key_id'],
                'gateway_order_id' => $res['gateway_order_id'],
                'amount' => $res['amount'],
                'currency' => $res['currency'],
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'customer' => [
                    'name' => $order->customer_name,
                    'email' => $order->customer_email ?: '',
                    'phone' => $order->customer_phone,
                ],
            ]);
        }

        return response()->json(['ok' => false, 'message' => 'Unsupported online payment method.'], 422);
    }

    /**
     * Verify Razorpay Checkout signature after customer completes payment.
     */
    public function verifyRazorpay(Request $request, Order $order)
    {
        $data = $request->validate([
            'razorpay_order_id' => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string',
        ]);

        $valid = $this->gateway->verifyRazorpaySignature(
            $data['razorpay_order_id'],
            $data['razorpay_payment_id'],
            $data['razorpay_signature']
        );

        if (!$valid) {
            return response()->json(['ok' => false, 'message' => 'Payment signature verification failed.'], 400);
        }

        $this->markOrderPaid($order, $data['razorpay_payment_id'], 'RAZORPAY');

        return response()->json(['ok' => true, 'order' => $order->fresh()]);
    }

    /**
     * Handle Cashfree browser redirect return URL.
     */
    public function cashfreeReturn(Request $request, Order $order)
    {
        $cfOrderId = trim((string) $request->query('order_id', $order->gateway_order_id));
        if ($cfOrderId !== '') {
            $check = $this->gateway->verifyCashfreeOrder($cfOrderId);
            if (!empty($check['paid'])) {
                $this->markOrderPaid($order, $check['payment_id'] ?: $cfOrderId, 'CASHFREE');
                return redirect()->route('account', ['tab' => 'orders'])
                    ->with('success', "Payment successful! Order {$order->order_number} is confirmed.");
            }
        }

        return redirect()->route('account', ['tab' => 'orders'])
            ->with('error', "Payment was not completed for Order {$order->order_number}. Please contact support if amount was deducted.");
    }

    /**
     * Cashfree Webhook (CSRF-exempt) — HMAC-SHA256 verified.
     */
    public function webhookCashfree(Request $request)
    {
        $rawBody = $request->getContent();
        $timestamp = (string) $request->header('x-webhook-timestamp', '');
        $signature = (string) $request->header('x-webhook-signature', '');

        if (!$this->gateway->verifyCashfreeWebhookSignature($rawBody, $timestamp, $signature)) {
            Log::warning('Invalid Cashfree webhook signature');
            return response()->json(['ok' => false, 'message' => 'Invalid signature'], 401);
        }

        $payload = json_decode($rawBody, true) ?: [];
        $type = strtoupper((string) ($payload['type'] ?? ''));
        $gatewayOrderId = (string) ($payload['data']['order']['order_id'] ?? '');
        $paymentStatus = strtoupper((string) ($payload['data']['payment']['payment_status'] ?? ''));
        $paymentId = (string) ($payload['data']['payment']['cf_payment_id'] ?? $gatewayOrderId);

        if ($gatewayOrderId !== '' && ($type === 'PAYMENT_SUCCESS_WEBHOOK' || $paymentStatus === 'SUCCESS')) {
            $order = Order::where('gateway_order_id', $gatewayOrderId)->first();
            if ($order) {
                $this->markOrderPaid($order, $paymentId, 'CASHFREE');
            }
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Razorpay Webhook (CSRF-exempt) — HMAC-SHA256 verified.
     */
    public function webhookRazorpay(Request $request)
    {
        $rawBody = $request->getContent();
        $signature = (string) $request->header('X-Razorpay-Signature', '');

        if (!$this->gateway->verifyRazorpayWebhookSignature($rawBody, $signature)) {
            Log::warning('Invalid Razorpay webhook signature');
            return response()->json(['ok' => false, 'message' => 'Invalid signature'], 401);
        }

        $payload = json_decode($rawBody, true) ?: [];
        $event = (string) ($payload['event'] ?? '');
        $entity = $payload['payload']['payment']['entity'] ?? [];
        $rzpOrderId = (string) ($entity['order_id'] ?? '');
        $rzpPaymentId = (string) ($entity['id'] ?? '');

        if ($rzpOrderId !== '' && in_array($event, ['payment.captured', 'order.paid'], true)) {
            $order = Order::where('gateway_order_id', $rzpOrderId)->first();
            if ($order) {
                $this->markOrderPaid($order, $rzpPaymentId, 'RAZORPAY');
            }
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Idempotent helper to mark an order PAID & CONFIRMED and fire admin alerts.
     */
    private function markOrderPaid(Order $order, string $paymentId, string $provider): void
    {
        if ($order->payment_status === 'PAID') {
            return;
        }

        $order->update([
            'payment_status' => 'PAID',
            'status' => $order->status === 'PENDING' ? 'CONFIRMED' : $order->status,
            'gateway_payment_id' => $paymentId,
        ]);

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'status' => 'CONFIRMED',
            'note' => "Prepaid payment verified via {$provider} (Txn: {$paymentId})",
        ]);

        $this->alerts->notify(
            'ADMIN_ORDER',
            "Payment Confirmed: {$order->order_number}",
            "₹" . number_format($order->grand_total) . " received via {$provider} ({$paymentId}) — {$order->customer_name}",
            $order->order_number
        );
    }
}
