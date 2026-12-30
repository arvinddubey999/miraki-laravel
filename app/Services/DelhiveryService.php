<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DelhiveryService
{
    private function baseUrl(): string
    {
        return env('DELHIVERY_MODE', 'STAGING') === 'LIVE'
            ? 'https://track.delhivery.com'
            : 'https://staging-express.delhivery.com';
    }

    private function isLive(): bool
    {
        $enabled = filter_var(env('DELHIVERY_ENABLED', false), FILTER_VALIDATE_BOOLEAN);
        $token = trim((string) env('DELHIVERY_API_TOKEN', ''));
        return $enabled && $token !== '' && !str_starts_with($token, 'dummy_');
    }

    public function checkServiceability(string $pincode): array
    {
        $pincode = trim($pincode);
        if ($this->isLive()) {
            try {
                $resp = Http::withHeaders(['Authorization' => 'Token ' . env('DELHIVERY_API_TOKEN')])
                    ->get($this->baseUrl() . '/c/api/pin-codes/json/', ['filter_codes' => $pincode]);
                $row = $resp->json('delivery_codes.0.postal_code');
                if ($row) {
                    return [
                        'provider' => 'DELHIVERY',
                        'pincode' => $pincode,
                        'isServiceable' => true,
                        'codAvailable' => ($row['cod'] ?? 'N') === 'Y',
                        'city' => $row['district'] ?? $row['city'] ?? '',
                        'state' => $row['state_code'] ?? '',
                        'estimatedDays' => 4,
                    ];
                }
                return ['provider' => 'DELHIVERY', 'pincode' => $pincode, 'isServiceable' => false, 'codAvailable' => false, 'estimatedDays' => 0];
            } catch (\Throwable $e) {
                Log::warning('Delhivery pincode error: ' . $e->getMessage());
            }
        }
        $valid = (bool) preg_match('/^[1-9][0-9]{5}$/', $pincode);
        return [
            'provider' => 'DELHIVERY_TEST',
            'pincode' => $pincode,
            'isServiceable' => $valid,
            'codAvailable' => $valid,
            'city' => 'Standard Zone',
            'state' => 'India',
            'estimatedDays' => $valid ? 4 : 0,
        ];
    }

    public function createShipment(Order $order, int $estimatedDays = 4): array
    {
        $addr = $order->shipping_address ?? [];
        $waybill = $order->tracking_number ?: '';
        $providerResponse = 'TEST_MODE_SHIPMENT_CREATED';

        if ($this->isLive()) {
            try {
                $payload = [
                    'shipments' => [[
                        'name' => $order->customer_name,
                        'add' => $addr['line1'] ?? 'Customer Address',
                        'pin' => (string) ($addr['pincode'] ?? '394210'),
                        'city' => $addr['city'] ?? 'Surat',
                        'state' => $addr['state'] ?? 'Gujarat',
                        'country' => 'India',
                        'phone' => substr(preg_replace('/\D/', '', $order->customer_phone), -10),
                        'order' => $order->order_number,
                        'payment_mode' => $order->payment_method === 'COD' ? 'COD' : 'Prepaid',
                        'total_amount' => (string) $order->grand_total,
                        'cod_amount' => $order->payment_method === 'COD' ? (string) $order->grand_total : '0',
                        'products_desc' => substr($order->items->pluck('product_name')->implode(', '), 0, 120),
                        'weight' => (string) env('DELHIVERY_DEFAULT_WEIGHT_G', 250),
                        'quantity' => (string) $order->items->sum('quantity'),
                    ]],
                    'pickup_location' => ['name' => env('DELHIVERY_PICKUP_LOCATION', 'MERAQI JEWELS B2C')],
                ];
                $resp = Http::asForm()
                    ->withHeaders(['Authorization' => 'Token ' . env('DELHIVERY_API_TOKEN')])
                    ->post($this->baseUrl() . '/api/cmu/create.json', [
                        'format' => 'json',
                        'data' => json_encode($payload),
                    ]);
                $data = $resp->json();
                $waybill = $data['packages'][0]['waybill'] ?? '';
                $providerResponse = substr(json_encode($data), 0, 500);
            } catch (\Throwable $e) {
                $providerResponse = 'LIVE_ERROR_FALLBACK: ' . $e->getMessage();
            }
        }

        $usedFallback = $waybill === '';
        if ($usedFallback) {
            $waybill = 'DLV' . substr((string) time(), -10);
        }

        $eta = now()->addDays($estimatedDays);
        $trackingUrl = 'https://www.delhivery.com/track/package/' . $waybill;

        $order->update([
            'courier_name' => 'Delhivery One',
            'tracking_number' => $waybill,
            'tracking_url' => $trackingUrl,
            'status' => 'SHIPPED',
            'shipped_at' => now(),
            'estimated_delivery' => $eta,
        ]);

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'status' => 'SHIPPED',
            'note' => "Dispatched via Delhivery One (AWB: {$waybill}) — Est. Delivery: " . $eta->format('d M Y'),
        ]);

        return [
            'waybill' => $waybill,
            'trackingUrl' => $trackingUrl,
            'estimatedDelivery' => $eta->toDateString(),
            'mode' => ($this->isLive() && !$usedFallback) ? 'LIVE' : 'TEST',
            'providerResponse' => $providerResponse,
        ];
    }

    public function handleWebhook(array $payload): array
    {
        $ship = $payload['Shipment'] ?? $payload['shipment'] ?? $payload;
        $waybill = trim((string) ($ship['AWB'] ?? $ship['awb'] ?? $ship['waybill'] ?? $payload['waybill'] ?? ''));
        $rawStatus = (string) ($ship['Status']['Status'] ?? $ship['status'] ?? $payload['status'] ?? 'IN_TRANSIT');
        $location = (string) ($ship['Status']['StatusLocation'] ?? $ship['location'] ?? '');

        if ($waybill === '') {
            return ['received' => false];
        }

        $order = Order::where('tracking_number', $waybill)->first();
        if (!$order) {
            return ['received' => true, 'updated' => false];
        }

        $upper = strtoupper($rawStatus);
        $newStatus = 'SHIPPED';
        if (str_contains($upper, 'RTO') || str_contains($upper, 'RETURN')) {
            $newStatus = 'RETURNED';
        } elseif ($upper === 'DL' || str_contains($upper, 'DELIVERED')) {
            $newStatus = 'DELIVERED';
        }

        $order->update([
            'status' => $newStatus,
            'delivered_at' => $newStatus === 'DELIVERED' ? ($order->delivered_at ?? now()) : $order->delivered_at,
        ]);

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'status' => $newStatus,
            'note' => trim("Delhivery: {$rawStatus} " . ($location ? "({$location})" : '')),
        ]);

        return ['received' => true, 'updated' => true, 'order_number' => $order->order_number, 'status' => $newStatus];
    }

    public function syncActiveShipments(): array
    {
        if (!$this->isLive()) {
            return ['mode' => 'TEST', 'checked' => 0, 'updated' => 0, 'message' => 'Set DELHIVERY_ENABLED=true in .env to sync live statuses.'];
        }
        $orders = Order::where('status', 'SHIPPED')->whereNotNull('tracking_number')->take(50)->get();
        $updated = 0;
        foreach ($orders as $order) {
            try {
                $resp = Http::withHeaders(['Authorization' => 'Token ' . env('DELHIVERY_API_TOKEN')])
                    ->get($this->baseUrl() . '/api/v1/packages/json/', ['waybill' => $order->tracking_number]);
                $ship = $resp->json('ShipmentData.0.Shipment');
                if ($ship && isset($ship['Status']['Status'])) {
                    $this->handleWebhook(['Shipment' => ['AWB' => $order->tracking_number, 'Status' => $ship['Status']]]);
                    $updated++;
                }
            } catch (\Throwable $e) {
                Log::warning('Sync failed for ' . $order->tracking_number . ': ' . $e->getMessage());
            }
        }
        return ['mode' => 'LIVE', 'checked' => $orders->count(), 'updated' => $updated];
    }
}
