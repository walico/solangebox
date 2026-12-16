<?php

declare(strict_types=1);

final class ApiClient
{
    /** @return array{status:int, data:array<string, mixed>} */
    public static function get(string $path, array $query = []): array
    {
        return self::request('GET', $path, $query, null);
    }

    /** @return array{status:int, data:array<string, mixed>} */
    public static function post(string $path, array $body = []): array
    {
        return self::request('POST', $path, [], $body);
    }

    /** @return array{status:int, data:array<string, mixed>} */
    private static function request(string $method, string $path, array $query, ?array $body): array
    {
        $url = absolute_url($path);
        if ($query !== []) {
            $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($query);
        }

        $headers = [
            'Accept: application/json',
            'X-Shop-Client: storefront',
        ];
        $cookie = self::cookieHeader();
        if ($cookie !== '') {
            $headers[] = 'Cookie: ' . $cookie;
        }

        $content = '';
        if ($body !== null) {
            $content = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($content === false) {
                throw new RuntimeException('Could not encode the API request.');
            }
            $headers[] = 'Content-Type: application/json';
            $headers[] = 'Content-Length: ' . strlen($content);
        }

        $restart = session_status() === PHP_SESSION_ACTIVE;
        if ($restart) {
            session_write_close();
        }

        try {
            $context = stream_context_create([
                'http' => [
                    'method' => $method,
                    'header' => implode("\r\n", $headers),
                    'content' => $content,
                    'ignore_errors' => true,
                    'timeout' => 15,
                ],
            ]);
            $raw = @file_get_contents($url, false, $context);
            $status = self::status($http_response_header ?? []);
        } finally {
            if ($restart && session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }
        }

        if ($raw === false) {
            throw new RuntimeException('The shop API could not be reached.');
        }

        $decoded = json_decode($raw, true);
        return [
            'status' => $status,
            'data' => is_array($decoded) ? $decoded : [],
        ];
    }

    private static function cookieHeader(): string
    {
        $cookie = (string) ($_SERVER['HTTP_COOKIE'] ?? '');
        $name = session_name();
        $id = session_id();
        if ($id === '') {
            return $cookie;
        }
        $pair = $name . '=' . $id;
        if ($cookie === '') {
            return $pair;
        }
        if (!preg_match('/(?:^|;\s*)' . preg_quote($name, '/') . '=/', $cookie)) {
            return $cookie . '; ' . $pair;
        }
        return $cookie;
    }

    /** @param list<string> $headers */
    private static function status(array $headers): int
    {
        $code = 0;
        foreach ($headers as $header) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $header, $matches)) {
                $code = (int) $matches[1];
            }
        }
        return $code;
    }
}

function absolute_url(string $path): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443);
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    return ($https ? 'https' : 'http') . '://' . $host . url($path);
}
