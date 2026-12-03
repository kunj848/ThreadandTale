<?php
require_once dirname(__DIR__) . '/CourierProviderInterface.php';

/**
 * ShiprocketProvider (Optional Adapter — Disabled until official credentials are configured)
 * Requires env: SHIPROCKET_EMAIL, SHIPROCKET_PASSWORD, SHIPROCKET_API_BASE_URL
 */
class ShiprocketProvider implements CourierProviderInterface
{
    public function getProviderKey(): string
    {
        return 'shiprocket';
    }

    public function getProviderName(): string
    {
        return 'Shiprocket Logistics';
    }

    public function isConfigured(): bool
    {
        $email = function_exists('env') ? env('SHIPROCKET_EMAIL', '') : '';
        $pass = function_exists('env') ? env('SHIPROCKET_PASSWORD', '') : '';
        return !empty($email) && !empty($pass);
    }

    public function createShipment(array $orderData): array
    {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'message' => 'Shiprocket credentials (SHIPROCKET_EMAIL, SHIPROCKET_PASSWORD) are not configured.'
            ];
        }
        return [
            'success' => false,
            'message' => 'Shiprocket API shipment creation requires an active configured Shiprocket account.'
        ];
    }

    public function fetchTracking(string $awbNumber, array $context = []): array
    {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'message' => 'Shiprocket adapter is disabled until SHIPROCKET_EMAIL and SHIPROCKET_PASSWORD are set in .env.'
            ];
        }
        return [
            'success' => false,
            'message' => 'Shiprocket live sync requires active API credentials and valid AWB.'
        ];
    }

    public function verifyWebhook(string $rawPayload, array $headers = []): bool
    {
        $secret = function_exists('env') ? env('SHIPROCKET_WEBHOOK_TOKEN', '') : '';
        if (empty($secret)) {
            return false;
        }
        $incoming = $headers['X-Api-Key'] ?? ($headers['x-api-key'] ?? '');
        return !empty($incoming) && hash_equals((string)$secret, (string)$incoming);
    }

    public function normalizeStatus(string $rawStatus): string
    {
        $map = [
            'NEW' => 'ORDER_PLACED',
            'READY TO SHIP' => 'PACKED',
            'PICKUP SCHEDULED' => 'PROCESSING',
            'PICKED UP' => 'PICKED_UP',
            'IN TRANSIT' => 'IN_TRANSIT',
            'REACHED AT DESTINATION HUB' => 'ARRIVED_AT_HUB',
            'OUT FOR DELIVERY' => 'OUT_FOR_DELIVERY',
            'DELIVERED' => 'DELIVERED',
            'UNDELIVERED' => 'DELIVERY_ATTEMPTED',
            'RTO INITIATED' => 'RETURN_TO_ORIGIN',
            'CANCELED' => 'CANCELLED',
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
