<?php

namespace App\Service;

/**
 * Fetches remote URLs for recipe imports.
 *
 * This is a small, best-effort guard rather than a full SSRF boundary. It only
 * permits http(s), rejects URLs with credentials, follows redirects manually,
 * and enforces timeouts/response-size limits. Deployments that expose the
 * import feature to untrusted users should additionally block egress to
 * private/metadata networks at the network or proxy level.
 */
final class RemoteUrlFetcher
{
    private const MAX_REDIRECTS = 3;
    private const CONNECT_TIMEOUT_SECONDS = 5;
    private const TIMEOUT_SECONDS = 15;
    private const MAX_BYTES = 10 * 1024 * 1024;

    public function fetch(string $url, int $maxBytes = self::MAX_BYTES): string
    {
        $currentUrl = $this->assertAllowedUrl($url);

        for ($redirects = 0; $redirects <= self::MAX_REDIRECTS; $redirects++) {
            [$status, $headers, $body] = $this->request($currentUrl, $maxBytes);

            if ($status >= 300 && $status < 400) {
                $location = $headers['location'] ?? null;
                if ($location === null || $location === '') {
                    throw new RemoteUrlException('Remote server sent a redirect without a Location header.');
                }

                $currentUrl = $this->assertAllowedUrl($this->resolveUrl($currentUrl, $location));
                continue;
            }

            if ($status === 0) {
                throw new RemoteUrlException(sprintf('Could not fetch "%s".', $currentUrl));
            }

            if ($status >= 400) {
                throw new RemoteUrlException(sprintf('Remote server returned HTTP %d for "%s".', $status, $currentUrl));
            }

            return $body;
        }

        throw new RemoteUrlException('Too many redirects.');
    }

    public function downloadToFile(string $url, string $targetPath, int $maxBytes = self::MAX_BYTES): void
    {
        $body = $this->fetch($url, $maxBytes);

        if (file_put_contents($targetPath, $body) === false) {
            throw new RemoteUrlException(sprintf('Could not write downloaded file "%s".', $targetPath));
        }
    }

    public function assertAllowedUrl(string $url): string
    {
        $parts = parse_url($url);
        if ($parts === false) {
            throw new RemoteUrlException('Invalid URL.');
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new RemoteUrlException('Only http and https URLs are allowed.');
        }

        if (!empty($parts['user']) || !empty($parts['pass'])) {
            throw new RemoteUrlException('URLs with credentials are not allowed.');
        }

        if (($parts['host'] ?? '') === '') {
            throw new RemoteUrlException('URL has no host.');
        }

        return $url;
    }

    /**
     * @return array{0: int, 1: array<string, string>, 2: string}
     */
    private function request(string $url, int $maxBytes): array
    {
        if (!function_exists('curl_init')) {
            throw new RemoteUrlException('The cURL extension is required to fetch remote URLs.');
        }

        $headers = [];
        $curl = curl_init($url);

        if ($curl === false) {
            throw new RemoteUrlException('Could not initialize HTTP client.');
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT_SECONDS,
            CURLOPT_TIMEOUT => self::TIMEOUT_SECONDS,
            CURLOPT_MAXFILESIZE => $maxBytes,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$headers): int {
                $length = strlen($line);
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
                }

                return $length;
            },
        ];

        if (defined('CURLOPT_PROTOCOLS_STR')) {
            $options[CURLOPT_PROTOCOLS_STR] = 'http,https';
            $options[CURLOPT_REDIR_PROTOCOLS_STR] = 'http,https';
        } else {
            $options[CURLOPT_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
            $options[CURLOPT_REDIR_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
        }

        curl_setopt_array($curl, $options);

        $body = curl_exec($curl);
        $error = curl_error($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        if ($body === false) {
            throw new RemoteUrlException(sprintf('Could not fetch "%s": %s', $url, $error));
        }

        if (strlen($body) > $maxBytes) {
            throw new RemoteUrlException(sprintf('Response from "%s" exceeds the maximum allowed size.', $url));
        }

        return [$status, $headers, $body];
    }

    private function resolveUrl(string $baseUrl, string $location): string
    {
        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }

        $base = parse_url($baseUrl);
        if ($base === false) {
            throw new RemoteUrlException('Invalid base URL.');
        }

        $authority = ($base['scheme'] ?? 'https').'://'.($base['host'] ?? '');
        if (isset($base['port'])) {
            $authority .= ':'.$base['port'];
        }

        if (str_starts_with($location, '//')) {
            return ($base['scheme'] ?? 'https').':'.$location;
        }

        if (str_starts_with($location, '/')) {
            return $authority.$location;
        }

        $path = $base['path'] ?? '/';
        $directory = rtrim(str_contains($path, '/') ? dirname($path) : '', '/');

        return $authority.$directory.'/'.$location;
    }
}
