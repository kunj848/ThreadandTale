<?php
require_once dirname(__DIR__) . '/CourierProviderInterface.php';

/**
 * ManualTrackingProvider
 * Default provider when COURIER_PROVIDER=manual (courier partner not yet selected).
 * Supports admin-managed hub/city tracking updates without claiming live courier API sync.
 */
class ManualTrackingProvider implements CourierProviderInterface
{
    public function getProviderKey(): string
    {
        return 'manual';
    }

    public function getProviderName(): string
    {
        return 'Manual / In-House Dispatch';
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function createShipment(array $orderData): array
    {
        return [
            'success' => true,
            'provider' => $this->getProviderKey(),
            'message' => 'Order registered under manual hub/city tracking mode.'
        ];
    }

    public function fetchTracking(string $awbNumber, array $context = []): array
    {
        return [
            'success' => true,
            'provider' => $this->getProviderKey(),
            'awb_number' => $awbNumber,
            'live_courier_verified' => false,
            'message' => 'Manual tracking mode active. Updates are managed by Thread & Tale operations.'
        ];
    }

    public function verifyWebhook(string $rawPayload, array $headers = []): bool
    {
        return false;
    }

    public function normalizeStatus(string $rawStatus): string
    {
        $clean = strtoupper(trim(str_replace([' ', '-'], '_', $rawStatus)));
        return $clean !== '' ? $clean : 'ORDER_PLACED';
    }

    public function normalizeEvents(array $rawEvents): array
    {
        return $rawEvents;
    }
}
