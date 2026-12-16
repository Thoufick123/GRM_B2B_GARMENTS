<?php
namespace App\Core;

class CloudinaryUploader
{
    private $cloudName;
    private $apiKey;
    private $apiSecret;

    public function __construct()
    {
        if (defined('CLOUDINARY_CLOUD_NAME') && CLOUDINARY_CLOUD_NAME !== '') {
            $this->cloudName = CLOUDINARY_CLOUD_NAME;
            $this->apiKey    = CLOUDINARY_API_KEY;
            $this->apiSecret = CLOUDINARY_API_SECRET;
            return;
        }

        $envPath = dirname(__DIR__, 2) . '/.env';
        $envVars = [];
        if (file_exists($envPath)) {
            $parsed = @parse_ini_file($envPath);
            if ($parsed !== false && is_array($parsed) && !empty($parsed)) {
                $envVars = $parsed;
            } else {
                $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                if ($lines) {
                    foreach ($lines as $line) {
                        $line = trim($line);
                        if ($line === '' || str_starts_with($line, '#') || str_starts_with($line, ';') || str_starts_with($line, '//')) {
                            continue;
                        }
                        if (strpos($line, '=') !== false) {
                            list($k, $v) = explode('=', $line, 2);
                            $envVars[trim($k)] = trim(trim($v), "'\"");
                        }
                    }
                }
            }
        }
        
        $this->cloudName = trim($envVars['CLOUDINARY_CLOUD_NAME'] ?? '');
        $this->apiKey    = trim($envVars['CLOUDINARY_API_KEY'] ?? '');
        $this->apiSecret = trim($envVars['CLOUDINARY_API_SECRET'] ?? '');
    }

    /**
     * Alias for uploadMedia specifically for images.
     */
    public function uploadImage(string $filePath, ?string $publicId = null, ?string $originalFilename = null)
    {
        return $this->uploadMedia($filePath, $publicId, $originalFilename);
    }

    /**
     * Upload an image or video to Cloudinary. Images are forced to WebP.
     * 
     * @param string $filePath The local file path to upload
     * @param string|null $publicId Optional custom public ID
     * @return array|false The JSON response array on success, or false on failure
     */
    public function uploadMedia(string $filePath, ?string $publicId = null, ?string $originalFilename = null)
    {
        if (empty($this->cloudName) || empty($this->apiKey) || empty($this->apiSecret)) {
            error_log("Cloudinary credentials are missing.");
            return false;
        }

        $mime = mime_content_type($filePath);
        $isVideo = strpos($mime, 'video/') === 0;
        
        // Fallback to extension check if mime_content_type fails
        if (!$isVideo && $originalFilename) {
            $isVideo = preg_match('/\.(mp4|webm|ogg|mov|avi|mkv)$/i', $originalFilename) === 1;
        }

        $resourceType = $isVideo ? 'video' : 'image';
        $url = "https://api.cloudinary.com/v1_1/{$this->cloudName}/{$resourceType}/upload";
        
        $timestamp = time();

        // Build the params to be SIGNED (must exactly match what is sent, excluding file and api_key)
        $signedParams = [
            'timestamp' => $timestamp,
        ];

        if ($publicId) {
            $signedParams['overwrite'] = 'true';
            $signedParams['public_id'] = $publicId;
        }

        // Generate Signature from EXACTLY the signedParams set
        ksort($signedParams);
        $strToSign = "";
        foreach ($signedParams as $k => $v) {
            $strToSign .= $k . "=" . $v . "&";
        }
        $strToSign = rtrim($strToSign, "&");
        $signature = sha1($strToSign . $this->apiSecret);

        // Build POST fields using signedParams + file + api_key + signature
        $postFields = $signedParams;
        $postFields['file']      = new \CURLFile($filePath);
        $postFields['api_key']   = $this->apiKey;
        $postFields['signature'] = $signature;

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_TCP_NODELAY, 1);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);

        if ($curlError) {
            error_log("Cloudinary CURL Error: " . $curlError);
            return ['error' => ['message' => 'Network error: ' . $curlError]];
        }

        $result = json_decode($response, true);

        if ($httpCode >= 200 && $httpCode < 300 && isset($result['secure_url'])) {
            return $result;
        } else {
            $errorMsg = $result['error']['message'] ?? "HTTP $httpCode: $response";
            error_log("Cloudinary Upload Error ($httpCode): " . $response);
            return $result ?? false;
        }
    }

    /**
     * Delete an image or video from Cloudinary.
     * 
     * @param string $publicId The Cloudinary public ID
     * @param string $resourceType 'image' or 'video'
     * @return bool True on success, false on failure
     */
    public function deleteMedia(string $publicId, string $resourceType = 'image')
    {
        if (empty($this->cloudName) || empty($this->apiKey) || empty($this->apiSecret)) {
            error_log("Cloudinary credentials are missing.");
            return false;
        }

        $url = "https://api.cloudinary.com/v1_1/{$this->cloudName}/{$resourceType}/destroy";
        
        $timestamp = time();
        $params = [
            'public_id' => $publicId,
            'timestamp' => $timestamp,
        ];
        
        ksort($params);
        $strToSign = "";
        foreach ($params as $k => $v) {
            $strToSign .= $k . "=" . $v . "&";
        }
        $strToSign = rtrim($strToSign, "&");
        $signature = sha1($strToSign . $this->apiSecret);
        
        $postFields = [
            'public_id' => $publicId,
            'api_key' => $this->apiKey,
            'timestamp' => $timestamp,
            'signature' => $signature
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($httpCode >= 200 && $httpCode < 300) {
            return true;
        } else {
            error_log("Cloudinary Delete Error: " . $response);
            return false;
        }
    }

    /**
     * Fetch a page of uploaded image resources from Cloudinary Admin API.
     */
    public function inventoryImages(?string $nextCursor = null, int $maxResults = 100): array
    {
        $maxResults = max(1, min(500, $maxResults));
        $query = http_build_query(array_filter([
            'type'        => 'upload',
            'max_results' => $maxResults,
            'next_cursor' => $nextCursor ?: null,
        ], static fn($v) => $v !== null));

        $res = $this->adminGet("resources/image?{$query}");
        if (!empty($res['error'])) {
            return ['resources' => [], 'next_cursor' => null, 'error' => $res['error']];
        }

        return [
            'resources'   => is_array($res['data']['resources'] ?? null) ? $res['data']['resources'] : [],
            'next_cursor' => $res['data']['next_cursor'] ?? null,
            'error'       => null,
        ];
    }

    /**
     * Fetch Cloudinary account storage and credit usage snapshot.
     */
    public function getUsage(): array
    {
        $res = $this->adminGet('usage');
        if (!empty($res['error'])) {
            return ['error' => $res['error']];
        }

        $d = $res['data'] ?? [];
        return [
            'storage_bytes' => (int)($d['storage']['usage'] ?? 0),
            'credits_used'  => (float)($d['credits']['usage'] ?? 0),
            'credits_limit' => (float)($d['credits']['limit'] ?? 0),
            'resources'     => (int)($d['resources'] ?? 0),
            'last_updated'  => $d['last_updated'] ?? null,
            'error'         => null,
        ];
    }

    /**
     * Execute an authenticated GET request against Cloudinary Admin API.
     */
    private function adminGet(string $endpoint): array
    {
        if (empty($this->cloudName) || empty($this->apiKey) || empty($this->apiSecret)) {
            return ['error' => 'Cloudinary credentials are missing.'];
        }

        $url = "https://api.cloudinary.com/v1_1/{$this->cloudName}/" . ltrim($endpoint, '/');
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, $this->apiKey . ':' . $this->apiSecret);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError || $response === false) {
            return ['error' => 'Cloudinary Admin API network error: ' . $curlError];
        }

        $decoded = json_decode($response, true);
        if ($httpCode < 200 || $httpCode >= 300 || !is_array($decoded)) {
            $msg = $decoded['error']['message'] ?? "HTTP {$httpCode}";
            error_log("Cloudinary Admin API Error ({$endpoint}): {$msg}");
            return ['error' => $msg];
        }

        return ['data' => $decoded, 'error' => null];
    }
}
