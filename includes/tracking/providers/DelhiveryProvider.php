<?php
require_once dirname(__DIR__) . '/CourierProviderInterface.php';

/**
 * DelhiveryProvider (Optional Adapter — Disabled until official API token is configured)
 * Requires env: DELHIVERY_API_TOKEN
 */
class DelhiveryProvider implements CourierProviderInterface
{
    public function getProviderKey(): string
    {
        return 'delhivery';
    }

    public function getProviderName(): string
    {
        return 'Delhivery Express';
    }

    public function isConfigured(): bool
    {
        $token = function_exists('env') ? env('DELHIVERY_API_TOKEN', '') : '';
        return !empty($token);
    }

    public function createShipment(array $orderData): array
    {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'message' => 'Delhivery API token (DELHIVERY_API_TOKEN) is not configured.'
            ];
        }
        return [
            'success' => false,
            'message' => 'Delhivery API shipment creation requires an active configured Delhivery account.'
        ];
    }

    public function fetchTracking(string $awbNumber, array $context = []): array
    {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'message' => 'Delhivery adapter is disabled until DELHIVERY_API_TOKEN is set in .env.'
            ];
        }
        return [
            'success' => false,
            'message' => 'Delhivery live sync requires active API token and valid AWB.'
        ];
    }

    public function verifyWebhook(string $rawPayload, array $headers = []): bool
    {
        $secret = function_exists('env') ? env('DELHIVERY_WEBHOOK_SECRET', '') : '';
        if (empty($secret)) {
            return false;
        }
        $sig = $headers['X-Delhivery-Signature'] ?? ($headers['x-delhivery-signature'] ?? '');
        return !empty($sig) && hash_equals(hash_hmac('sha256', $rawPayload, (string)$secret), (string)$sig);
    }

    public function normalizeStatus(string $rawStatus): string
    {
        $map = [
            'MANIFESTED' => 'ORDER_PLACED',
            'NOT PICKED' => 'PROCESSING',
            'IN TRANSIT' => 'IN_TRANSIT',
            'PENDING' => 'ARRIVED_AT_HUB',
            'DISPATCHED' => 'OUT_FOR_DELIVERY',
            'DELIVERED' => 'DELIVERED',
            'RTO' => 'RETURN_TO_ORIGIN',
            'CANCELLED' => 'CANCELLED'
        ];
        $key = strtoupper(trim($rawStatus));
        return $map[$key] ?? 'STATUS_UPDATE';
    }

    public function normalizeEvents(array $rawEvents): array
    {
        return $rawEvents;
    }
}
