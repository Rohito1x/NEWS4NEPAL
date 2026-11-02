<?php
/**
 * ==============================================================================
 * News4Nepal - Facebook Graph API Publisher Helper
 * ==============================================================================
 * Handles publishing news articles to the official Facebook Page via Meta Graph API.
 * Uses native PHP cURL (no heavyweight external SDK required).
 */

if (!function_exists('publish_to_facebook_page')) {
    /**
     * Publish an article post to a Facebook Page feed.
     *
     * @param string $message The text/caption for the Facebook post (e.g. headline + summary).
     * @param string $articleUrl The absolute canonical URL of the article.
     * @param string|null $pageId Optional custom Page ID (falls back to config / env).
     * @param string|null $accessToken Optional custom Page Access Token (falls back to config / env).
     * @return array ['success' => bool, 'post_id' => string] on success OR ['success' => false, 'error' => string] on failure.
     */
    function publish_to_facebook_page(
        string $message,
        string $articleUrl,
        ?string $pageId = null,
        ?string $accessToken = null
    ): array {
        // 1. Resolve credentials from parameters, central config, or environment
        if (empty($pageId) || empty($accessToken)) {
            $configPath = dirname(__DIR__) . '/config/app.php';
            if (file_exists($configPath)) {
                $appConfig = require $configPath;
                $pageId = $pageId ?: ($appConfig['facebook']['page_id'] ?? getenv('FB_PAGE_ID') ?: '');
                $accessToken = $accessToken ?: ($appConfig['facebook']['page_access_token'] ?? getenv('FB_PAGE_ACCESS_TOKEN') ?: '');
            } else {
                $pageId = $pageId ?: (getenv('FB_PAGE_ID') ?: '');
                $accessToken = $accessToken ?: (getenv('FB_PAGE_ACCESS_TOKEN') ?: '');
            }
        }

        $apiVersion = getenv('FB_API_VERSION') ?: 'v19.0';

        // 2. Validate essential configuration
        if (empty($pageId) || empty($accessToken)) {
            $errorMsg = 'Facebook Page ID or Page Access Token is missing. Please configure FB_PAGE_ID and FB_PAGE_ACCESS_TOKEN in .env or config.';
            error_log('[Facebook Publisher] ' . $errorMsg);
            return [
                'success' => false,
                'error'   => $errorMsg,
            ];
        }

        // 3. Validate article URL
        if (empty($articleUrl) || !filter_var($articleUrl, FILTER_VALIDATE_URL)) {
            $errorMsg = 'A valid absolute article URL is required for Facebook posting. Given: "' . $articleUrl . '"';
            error_log('[Facebook Publisher] ' . $errorMsg);
            return [
                'success' => false,
                'error'   => $errorMsg,
            ];
        }

        // 4. Build endpoint and payload
        $endpoint = 'https://graph.facebook.com/' . rawurlencode($apiVersion) . '/' . rawurlencode($pageId) . '/feed';

        $payload = [
            'message'      => $message,
            'link'         => $articleUrl,
            'access_token' => $accessToken,
        ];

        // 5. Initialize cURL request
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL            => $endpoint,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 10, // 8-10 seconds timeout
            CURLOPT_USERAGENT      => 'News4Nepal-Facebook-Publisher/1.0',
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/x-www-form-urlencoded',
                'Accept: application/json',
            ],
        ]);

        $response   = curl_exec($ch);
        $curlError  = curl_error($ch);
        $curlErrno  = curl_errno($ch);
        $httpCode   = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        // 6. Handle network / cURL connection failure
        if ($curlErrno !== 0) {
            $errorMsg = "cURL error ({$curlErrno}): {$curlError}";
            error_log('[Facebook Publisher] Network failure: ' . $errorMsg);
            return [
                'success' => false,
                'error'   => $errorMsg,
            ];
        }

        // 7. Parse response body
        $data = json_decode($response, true);

        if (!is_array($data)) {
            $errorMsg = "Invalid JSON response from Facebook API (HTTP {$httpCode}): " . substr((string)$response, 0, 255);
            error_log('[Facebook Publisher] ' . $errorMsg);
            return [
                'success' => false,
                'error'   => $errorMsg,
            ];
        }

        // 8. Handle Meta Graph API error response
        if ($httpCode >= 400 || isset($data['error'])) {
            $apiMessage = $data['error']['message'] ?? 'Unknown Meta Graph API error.';
            $apiCode    = $data['error']['code'] ?? $httpCode;
            $apiType    = $data['error']['type'] ?? 'GraphException';
            $errorMsg   = "Meta API Error [{$apiType} #{$apiCode}]: {$apiMessage}";
            error_log('[Facebook Publisher] ' . $errorMsg);
            return [
                'success' => false,
                'error'   => $errorMsg,
            ];
        }

        // 9. Verify returned post ID
        $postId = $data['id'] ?? null;
        if (empty($postId)) {
            $errorMsg = 'Facebook API returned HTTP 200 but no post ID was received in response.';
            error_log('[Facebook Publisher] ' . $errorMsg);
            return [
                'success' => false,
                'error'   => $errorMsg,
            ];
        }

        return [
            'success' => true,
            'post_id' => (string)$postId,
        ];
    }
}
