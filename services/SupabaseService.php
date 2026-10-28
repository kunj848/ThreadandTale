<?php
// ==============================================================================
// Thread & Tale - Supabase REST API Service (PostgREST)
// Handles direct REST API communication with https://qytjfdcgkrysjsarphpe.supabase.co
// ==============================================================================

require_once dirname(__DIR__) . '/config/app.php';

class SupabaseService {
    private static function getBaseUrl(): string {
        return rtrim(env('SUPABASE_URL', 'https://qytjfdcgkrysjsarphpe.supabase.co'), '/');
    }

    private static function getApiKey(): ?string {
        // Supports all standard Supabase key environment variable names
        $key = env('SUPABASE_SECRET_KEY', 
               env('SUPABASE_SERVICE_ROLE_KEY', 
               env('SUPABASE_PUBLISHABLE_KEY', 
               env('SUPABASE_ANON_KEY', ''))));
        return !empty($key) ? $key : null;
    }

    public static function isConfigured(): bool {
        return self::getApiKey() !== null;
    }

    public static function restRequest(string $endpoint, string $method = 'GET', array $data = [], array $extraHeaders = []): array {
        $apiKey = self::getApiKey();
        if (!$apiKey) {
            return ['success' => false, 'error' => 'Supabase API key is not configured in .env'];
        }

        $url = self::getBaseUrl() . '/rest/v1/' . ltrim($endpoint, '/');
        $headers = [
            "apikey: {$apiKey}",
            "Authorization: Bearer {$apiKey}",
            "Content-Type: application/json",
            "Prefer: return=representation"
        ];
        $headers = array_merge($headers, $extraHeaders);

        $ch = curl_init();
        if ($method === 'GET' && !empty($data)) {
            $url .= '?' . http_build_query($data);
        }

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

        if (in_array($method, ['POST', 'PUT', 'PATCH']) && !empty($data)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            return ['success' => false, 'error' => 'CURL Error: ' . $curlError];
        }

        $decoded = json_decode($response, true);
        if ($httpCode >= 200 && $httpCode < 300) {
            return ['success' => true, 'data' => $decoded, 'code' => $httpCode];
        }

        return [
            'success' => false, 
            'error' => $decoded['message'] ?? $decoded['error'] ?? "HTTP {$httpCode}: {$response}",
            'code' => $httpCode
        ];
    }

    public static function getAdminByEmail(string $email): ?array {
        $res = self::restRequest('admins?email=eq.' . urlencode(strtolower(trim($email))) . '&select=*');
        if ($res['success'] && !empty($res['data'])) {
            return $res['data'][0];
        }
        return null;
    }

    public static function updateAdmin(int|string $id, array $data): bool {
        $res = self::restRequest('admins?id=eq.' . urlencode((string)$id), 'PATCH', $data);
        return $res['success'];
    }
}
