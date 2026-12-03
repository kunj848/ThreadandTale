<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/services/MongoDBService.php';
require_once dirname(__DIR__, 2) . '/services/MailService.php';
require_once __DIR__ . '/CourierProviderInterface.php';
require_once __DIR__ . '/providers/ManualTrackingProvider.php';
require_once __DIR__ . '/providers/ShiprocketProvider.php';
require_once __DIR__ . '/providers/DelhiveryProvider.php';

/**
 * CourierTrackingService
 * Provider-independent order tracking orchestrator backed by MongoDB Atlas (`orders` & `shipment_tracking`).
 */
class CourierTrackingService
{
    public const STANDARD_STATUSES = [
        'ORDER_PLACED'       => ['label' => 'Order Placed',       'rank' => 1],
        'CONFIRMED'          => ['label' => 'Order Confirmed',    'rank' => 2],
        'PROCESSING'         => ['label' => 'Processing',         'rank' => 3],
        'PACKED'             => ['label' => 'Packed',             'rank' => 4],
        'SHIPPED'            => ['label' => 'Shipped',            'rank' => 5],
        'PICKED_UP'          => ['label' => 'Picked Up',          'rank' => 6],
        'IN_TRANSIT'         => ['label' => 'In Transit',         'rank' => 7],
        'ARRIVED_AT_HUB'     => ['label' => 'Arrived at Hub',     'rank' => 8],
        'OUT_FOR_DELIVERY'   => ['label' => 'Out for Delivery',   'rank' => 9],
        'DELIVERED'          => ['label' => 'Delivered',          'rank' => 10],
        'DELIVERY_ATTEMPTED' => ['label' => 'Delivery Attempted', 'rank' => 9],
        'EXCEPTION'          => ['label' => 'Delivery Exception', 'rank' => 9],
        'RETURN_TO_ORIGIN'   => ['label' => 'Return to Origin',   'rank' => 10],
        'CANCELLED'          => ['label' => 'Cancelled',          'rank' => 10],
        'STATUS_UPDATE'      => ['label' => 'Status Update',      'rank' => 0]
    ];

    public const TIMELINE_STEPS = [
        'ORDER_PLACED',
        'CONFIRMED',
        'PACKED',
        'SHIPPED',
        'PICKED_UP',
        'IN_TRANSIT',
        'ARRIVED_AT_HUB',
        'OUT_FOR_DELIVERY',
        'DELIVERED'
    ];

    public static function getProvider(?string $providerKey = null): CourierProviderInterface
    {
        $key = strtolower(trim((string)($providerKey ?: (function_exists('env') ? env('COURIER_PROVIDER', 'manual') : 'manual'))));
        return match ($key) {
            'shiprocket' => new ShiprocketProvider(),
            'delhivery'  => new DelhiveryProvider(),
            default      => new ManualTrackingProvider(),
        };
    }

    public static function getAvailableProviders(): array
    {
        $providers = [
            new ManualTrackingProvider(),
            new ShiprocketProvider(),
            new DelhiveryProvider(),
        ];
        $out = [];
        foreach ($providers as $p) {
            $out[] = [
                'key' => $p->getProviderKey(),
                'name' => $p->getProviderName(),
                'configured' => $p->isConfigured()
            ];
        }
        return $out;
    }

    public static function normalizeStatus(string $rawStatus, ?CourierProviderInterface $provider = null): string
    {
        $mapped = $provider ? $provider->normalizeStatus($rawStatus) : strtoupper(trim(str_replace([' ', '-'], '_', $rawStatus)));
        if (isset(self::STANDARD_STATUSES[$mapped])) {
            return $mapped;
        }
        return 'STATUS_UPDATE';
    }

    public static function getStatusLabel(string $status): string
    {
        return self::STANDARD_STATUSES[$status]['label'] ?? 'Status Update';
    }

    public static function formatIst(?string $dateStr): string
    {
        if (empty($dateStr)) {
            return '';
        }
        try {
            $dt = new DateTime($dateStr, new DateTimeZone('Asia/Kolkata'));
            return $dt->format('M d, Y • h:i A') . ' IST';
        } catch (\Throwable $e) {
            return $dateStr;
        }
    }

    /**
     * Verify Order Reference Number + Registered Email against MongoDB Atlas `orders`.
     */
    public static function verifyAndGetOrder(string $orderRef, string $email): ?array
    {
        $orderRef = ltrim(strtoupper(trim($orderRef)), '#');
        $email = strtolower(trim($email));
        if ($orderRef === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        $mongo = MongoDBService::getInstance();
        if (!$mongo->isConnected()) {
            return null;
        }

        try {
            $order = $mongo->findOne('orders', [
                'order_number' => new MongoDB\BSON\Regex('^' . preg_quote($orderRef, '/') . '$', 'i'),
                'customer_email' => new MongoDB\BSON\Regex('^' . preg_quote($email, '/') . '$', 'i')
            ]);
            return is_array($order) ? $order : null;
        } catch (\Throwable $e) {
            error_log('[Tracking Order Verify Error] ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Fetch recent order references belonging ONLY to the authenticated email.
     */
    public static function getRecentOrderRefsForUser(string $email, int $limit = 5): array
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [];
        }
        $mongo = MongoDBService::getInstance();
        if (!$mongo->isConnected()) {
            return [];
        }
        try {
            $docs = $mongo->find('orders', [
                'customer_email' => new MongoDB\BSON\Regex('^' . preg_quote($email, '/') . '$', 'i')
            ], ['sort' => ['created_at' => -1], 'limit' => $limit]);
            $out = [];
            foreach ($docs as $d) {
                if (!empty($d['order_number'])) {
                    $out[] = [
                        'order_number' => (string)$d['order_number'],
                        'status' => (string)($d['status'] ?? 'confirmed'),
                        'created_at' => self::formatIst((string)($d['created_at'] ?? ''))
                    ];
                }
            }
            return $out;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Find order by reference for Admin Panel only.
     */
    public static function findOrderByReferenceForAdmin(string $orderRef): ?array
    {
        $orderRef = ltrim(strtoupper(trim($orderRef)), '#');
        if ($orderRef === '') {
            return null;
        }
        $mongo = MongoDBService::getInstance();
        if (!$mongo->isConnected()) {
            return null;
        }
        try {
            $order = $mongo->findOne('orders', [
                'order_number' => new MongoDB\BSON\Regex('^' . preg_quote($orderRef, '/') . '$', 'i')
            ]);
            return is_array($order) ? $order : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Get or initialize non-fabricated shipment_tracking state for an order.
     */
    public static function getTrackingForOrder(array $order): array
    {
        $orderRef = (string)($order['order_number'] ?? '');
        $mongo = MongoDBService::getInstance();
        $record = null;

        if ($mongo->isConnected() && $orderRef !== '') {
            try {
                $record = $mongo->findOne('shipment_tracking', ['order_reference' => $orderRef]);
            } catch (\Throwable $e) {}
        }

        if ($record && is_array($record)) {
            return $record;
        }

        // Build baseline purely from actual order document (no fabricated scans or coordinates)
        $orderStatusRaw = strtoupper(trim((string)($order['status'] ?? 'confirmed')));
        $mappedStatus = isset(self::STANDARD_STATUSES[$orderStatusRaw]) ? $orderStatusRaw : 'CONFIRMED';
        $createdAt = (string)($order['created_at'] ?? date('Y-m-d H:i:s'));

        $baseEvents = [
            [
                'status' => 'ORDER_PLACED',
                'label' => 'Order Placed',
                'description' => 'Order received by Thread & Tale Atelier.',
                'location_name' => 'Thread & Tale Atelier',
                'latitude' => null,
                'longitude' => null,
                'event_timestamp' => $createdAt,
                'source' => 'order_system',
                'verified' => true
            ]
        ];
        if ($mappedStatus !== 'ORDER_PLACED') {
            $baseEvents[] = [
                'status' => $mappedStatus,
                'label' => self::getStatusLabel($mappedStatus),
                'description' => self::getStatusLabel($mappedStatus) . ' by Thread & Tale Atelier.',
                'location_name' => trim((string)($order['district'] ?? 'Thread & Tale Atelier')),
                'latitude' => null,
                'longitude' => null,
                'event_timestamp' => $createdAt,
                'source' => 'order_system',
                'verified' => true
            ];
        }

        return [
            'order_reference' => $orderRef,
            'courier_provider' => function_exists('env') ? env('COURIER_PROVIDER', 'manual') : 'manual',
            'courier_name' => 'Courier Pending Assignment',
            'awb_number' => '',
            'tracking_url' => '',
            'shipment_status' => $mappedStatus,
            'last_location' => trim((string)($order['district'] ?? '')),
            'last_location_lat' => null,
            'last_location_lng' => null,
            'estimated_delivery_date' => '',
            'tracking_events' => $baseEvents,
            'last_synced_at' => '',
            'last_error' => '',
            'created_at' => $createdAt,
            'updated_at' => $createdAt
        ];
    }

    /**
     * Admin update / manual tracking event insertion.
     */
    public static function updateTrackingByAdmin(string $orderRef, array $payload, string $adminIdentity): array
    {
        $order = self::findOrderByReferenceForAdmin($orderRef);
        if (!$order) {
            return ['success' => false, 'message' => 'Order reference not found.'];
        }

        $mongo = MongoDBService::getInstance();
        if (!$mongo->isConnected()) {
            return ['success' => false, 'message' => 'MongoDB Atlas is currently unavailable.'];
        }

        $existing = self::getTrackingForOrder($order);
        $nowIst = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');

        $providerKey = strtolower(trim((string)($payload['courier_provider'] ?? ($existing['courier_provider'] ?? 'manual'))));
        $courierName = trim((string)($payload['courier_name'] ?? ($existing['courier_name'] ?? 'Manual / In-House Dispatch')));
        $awbNumber = trim((string)($payload['awb_number'] ?? ($existing['awb_number'] ?? '')));
        $trackingUrl = trim((string)($payload['tracking_url'] ?? ($existing['tracking_url'] ?? '')));
        $eta = trim((string)($payload['estimated_delivery_date'] ?? ($existing['estimated_delivery_date'] ?? '')));

        if ($trackingUrl !== '' && !filter_var($trackingUrl, FILTER_VALIDATE_URL)) {
            return ['success' => false, 'message' => 'Invalid Tracking URL format.'];
        }

        $events = is_array($existing['tracking_events'] ?? null) ? $existing['tracking_events'] : [];
        $currentStatus = (string)($existing['shipment_status'] ?? 'CONFIRMED');
        $previousStatus = $currentStatus;
        $lastLocation = (string)($existing['last_location'] ?? '');
        $lastLat = $existing['last_location_lat'] ?? null;
        $lastLng = $existing['last_location_lng'] ?? null;

        $newStatusRaw = trim((string)($payload['new_status'] ?? ''));
        $newLocation = trim((string)($payload['location_name'] ?? ''));
        $newDesc = trim((string)($payload['description'] ?? ''));
        $newLat = isset($payload['latitude']) && $payload['latitude'] !== '' ? (float)$payload['latitude'] : null;
        $newLng = isset($payload['longitude']) && $payload['longitude'] !== '' ? (float)$payload['longitude'] : null;

        if ($newStatusRaw !== '') {
            $normalized = self::normalizeStatus($newStatusRaw);
            $newEvent = [
                'status' => $normalized,
                'label' => self::getStatusLabel($normalized),
                'description' => $newDesc !== '' ? $newDesc : (self::getStatusLabel($normalized) . ' (Admin updated)'),
                'location_name' => $newLocation,
                'latitude' => $newLat,
                'longitude' => $newLng,
                'event_timestamp' => $nowIst,
                'source' => 'admin_manual',
                'verified' => false,
                'admin_id' => $adminIdentity
            ];

            // Prevent duplicate identical event within same minute
            $dupKey = $normalized . '|' . strtolower($newLocation) . '|' . substr($nowIst, 0, 16);
            $isDuplicate = false;
            foreach ($events as $ev) {
                $evKey = ($ev['status'] ?? '') . '|' . strtolower($ev['location_name'] ?? '') . '|' . substr((string)($ev['event_timestamp'] ?? ''), 0, 16);
                if ($evKey === $dupKey) {
                    $isDuplicate = true;
                    break;
                }
            }

            if (!$isDuplicate) {
                $events[] = $newEvent;
                $oldRank = self::STANDARD_STATUSES[$currentStatus]['rank'] ?? 0;
                $newRank = self::STANDARD_STATUSES[$normalized]['rank'] ?? 0;
                if ($newRank >= $oldRank || in_array($normalized, ['EXCEPTION', 'DELIVERY_ATTEMPTED', 'RETURN_TO_ORIGIN', 'CANCELLED'], true)) {
                    $currentStatus = $normalized;
                }
                if ($newLocation !== '') {
                    $lastLocation = $newLocation;
                }
                if ($newLat !== null && $newLng !== null) {
                    $lastLat = $newLat;
                    $lastLng = $newLng;
                }
            }
        }

        $docToSave = [
            'order_reference' => (string)$order['order_number'],
            'order_id' => (string)($order['_id']['$oid'] ?? ($order['order_number'] ?? '')),
            'customer_id' => $order['user_id'] ?? null,
            'customer_email' => strtolower(trim((string)($order['customer_email'] ?? ''))),
            'courier_provider' => $providerKey,
            'courier_name' => $courierName,
            'awb_number' => $awbNumber,
            'tracking_url' => $trackingUrl,
            'shipment_status' => $currentStatus,
            'last_location' => $lastLocation,
            'last_location_lat' => $lastLat,
            'last_location_lng' => $lastLng,
            'estimated_delivery_date' => $eta,
            'tracking_events' => $events,
            'last_synced_at' => $nowIst,
            'last_error' => '',
            'updated_at' => $nowIst
        ];

        $existingInDb = $mongo->findOne('shipment_tracking', ['order_reference' => (string)$order['order_number']]);
        if ($existingInDb) {
            $mongo->updateOne('shipment_tracking', ['order_reference' => (string)$order['order_number']], $docToSave);
        } else {
            $docToSave['created_at'] = $nowIst;
            $mongo->insertOne('shipment_tracking', $docToSave);
        }

        error_log("[Tracking Admin Update] Order={$order['order_number']} Admin={$adminIdentity} Status={$currentStatus}");

        // Send customer notification email ONLY on meaningful status change
        $notifyStatuses = ['SHIPPED', 'IN_TRANSIT', 'OUT_FOR_DELIVERY', 'DELIVERED', 'EXCEPTION'];
        $emailSent = false;
        if ($currentStatus !== $previousStatus && in_array($currentStatus, $notifyStatuses, true) && !empty($order['customer_email'])) {
            try {
                $trackLink = base_url('client/track-order.php');
                $label = self::getStatusLabel($currentStatus);
                $subj = "Shipment Update: {$label} — Order #{$order['order_number']}";
                $safeName = htmlspecialchars((string)($order['customer_name'] ?? 'Valued Patron'), ENT_QUOTES, 'UTF-8');
                $safeLoc = htmlspecialchars($lastLocation ?: 'Courier Facility', ENT_QUOTES, 'UTF-8');
                $html = "<div style='font-family:Arial,sans-serif;max-width:580px;margin:0 auto;padding:24px;background:#F8F5EF;border:1px solid #D6B77A;border-radius:16px;color:#30251F;'>"
                    . "<h2 style='font-family:Georgia,serif;color:#30251F;'>Thread &amp; Tale Shipment Update</h2>"
                    . "<p>Hello <strong>{$safeName}</strong>,</p>"
                    . "<p>Your order <strong>#{$order['order_number']}</strong> status is now: <strong style='color:#9A7738;'>{$label}</strong></p>"
                    . "<p><strong>Last Location:</strong> {$safeLoc}<br><strong>Updated:</strong> {$nowIst}</p>"
                    . "<p><a href='{$trackLink}' style='display:inline-block;padding:12px 24px;background:#30251F;color:#F8F5EF;text-decoration:none;border-radius:999px;border:1px solid #D6B77A;'>Track Your Order &rarr;</a></p>"
                    . "</div>";
                $res = MailService::sendMail((string)$order['customer_email'], (string)($order['customer_name'] ?? 'Patron'), $subj, $html);
                $emailSent = !empty($res['success']);
            } catch (\Throwable $e) {
                error_log('[Tracking Email Error] ' . $e->getMessage());
            }
        }

        return [
            'success' => true,
            'message' => 'Tracking details updated successfully.',
            'email_sent' => $emailSent,
            'tracking' => $docToSave
        ];
    }

    /**
     * Build sanitized customer-facing tracking payload (never exposes internal IDs or secrets).
     */
    public static function sanitizeTrackingResponse(array $order, array $tracking): array
    {
        $events = is_array($tracking['tracking_events'] ?? null) ? $tracking['tracking_events'] : [];
        $formattedEvents = [];
        foreach ($events as $ev) {
            $st = (string)($ev['status'] ?? 'STATUS_UPDATE');
            $formattedEvents[] = [
                'status' => $st,
                'label' => (string)($ev['label'] ?? self::getStatusLabel($st)),
                'description' => (string)($ev['description'] ?? ''),
                'location_name' => (string)($ev['location_name'] ?? ''),
                'latitude' => isset($ev['latitude']) && is_numeric($ev['latitude']) ? (float)$ev['latitude'] : null,
                'longitude' => isset($ev['longitude']) && is_numeric($ev['longitude']) ? (float)$ev['longitude'] : null,
                'event_timestamp' => (string)($ev['event_timestamp'] ?? ''),
                'event_timestamp_ist' => self::formatIst((string)($ev['event_timestamp'] ?? '')),
                'source' => (string)($ev['source'] ?? 'order_system'),
                'verified' => !empty($ev['verified'])
            ];
        }

        $currentStatus = (string)($tracking['shipment_status'] ?? 'CONFIRMED');
        $eta = trim((string)($tracking['estimated_delivery_date'] ?? ''));

        return [
            'order_reference' => (string)($order['order_number'] ?? ''),
            'order_date' => self::formatIst((string)($order['created_at'] ?? '')),
            'shipment_status' => $currentStatus,
            'shipment_status_label' => self::getStatusLabel($currentStatus),
            'courier_provider' => (string)($tracking['courier_provider'] ?? 'manual'),
            'courier_name' => (string)($tracking['courier_name'] ?? 'Courier Pending Assignment'),
            'awb_number' => (string)($tracking['awb_number'] ?? ''),
            'tracking_url' => (string)($tracking['tracking_url'] ?? ''),
            'last_location' => (string)($tracking['last_location'] ?? ''),
            'last_location_lat' => isset($tracking['last_location_lat']) && is_numeric($tracking['last_location_lat']) ? (float)$tracking['last_location_lat'] : null,
            'last_location_lng' => isset($tracking['last_location_lng']) && is_numeric($tracking['last_location_lng']) ? (float)$tracking['last_location_lng'] : null,
            'destination_city' => trim((string)($order['district'] ?? '')),
            'destination_state' => trim((string)($order['state'] ?? '')),
            'estimated_delivery_date' => $eta !== '' ? $eta : 'Estimated delivery not available yet.',
            'has_eta' => $eta !== '',
            'last_synced_at_ist' => self::formatIst((string)($tracking['last_synced_at'] ?? ($tracking['updated_at'] ?? ''))),
            'events' => $formattedEvents,
            'timeline_steps' => self::TIMELINE_STEPS
        ];
    }
}
