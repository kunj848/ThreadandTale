<?php
/**
 * Thread & Tale — Provider-Independent Courier Tracking Interface
 * All courier adapters (manual, shiprocket, delhivery) must implement this contract.
 */
interface CourierProviderInterface
{
    public function getProviderKey(): string;

    public function getProviderName(): string;

    public function isConfigured(): bool;

    /**
     * Register or create a shipment when supported by the provider.
     */
    public function createShipment(array $orderData): array;

    /**
     * Fetch normalized tracking details & scan history for an AWB/order.
     */
    public function fetchTracking(string $awbNumber, array $context = []): array;

    /**
     * Verify incoming webhook signature/token authenticity.
     */
    public function verifyWebhook(string $rawPayload, array $headers = []): bool;

    /**
     * Normalize provider-specific status into Thread & Tale standard status.
     */
    public function normalizeStatus(string $rawStatus): string;

    /**
     * Normalize provider scan events into standard event records.
     */
    public function normalizeEvents(array $rawEvents): array;
}
