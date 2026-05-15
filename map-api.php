<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');

const MAP_CACHE_TTL_SECONDS = 86400;
const MAP_REQUEST_TIMEOUT_SECONDS = 15;

function respond(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function sanitizeText(?string $value): string
{
    return trim((string) $value);
}

function getCacheDirectory(): string
{
    $directory = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'map-cache';

    if (!is_dir($directory) && !mkdir($directory, 0777, true) && !is_dir($directory)) {
        respond(500, ['error' => 'Harita önbelleği oluşturulamadı.']);
    }

    return $directory;
}

function getCacheKey(string $prefix, array $params): string
{
    ksort($params);
    return sha1($prefix . ':' . json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function readCache(string $prefix, array $params): ?array
{
    $path = getCacheDirectory() . DIRECTORY_SEPARATOR . getCacheKey($prefix, $params) . '.json';
    if (!is_file($path)) {
        return null;
    }

    if ((time() - filemtime($path)) > MAP_CACHE_TTL_SECONDS) {
        @unlink($path);
        return null;
    }

    $content = file_get_contents($path);
    if ($content === false) {
        return null;
    }

    $decoded = json_decode($content, true);
    return is_array($decoded) ? $decoded : null;
}

function writeCache(string $prefix, array $params, array $payload): void
{
    $path = getCacheDirectory() . DIRECTORY_SEPARATOR . getCacheKey($prefix, $params) . '.json';
    @file_put_contents($path, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function requestJson(string $url): array
{
    $userAgent = 'PreminumNakliyat/1.0 (+http://localhost/Preminum)';

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => MAP_REQUEST_TIMEOUT_SECONDS,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'User-Agent: ' . $userAgent
            ]
        ]);

        $body = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($body === false || $body === '') {
            throw new RuntimeException($error !== '' ? $error : 'Boş yanıt alındı.');
        }
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => MAP_REQUEST_TIMEOUT_SECONDS,
                'header' => "Accept: application/json\r\nUser-Agent: {$userAgent}\r\n"
            ]
        ]);

        $body = @file_get_contents($url, false, $context);
        $httpCode = 0;

        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $headerLine) {
                if (preg_match('/HTTP\/\S+\s+(\d{3})/', $headerLine, $matches)) {
                    $httpCode = (int) $matches[1];
                    break;
                }
            }
        }

        if ($body === false || $body === '') {
            throw new RuntimeException('Dış servis yanıt vermedi.');
        }
    }

    if ($httpCode >= 400) {
        throw new RuntimeException('Dış servis HTTP ' . $httpCode . ' döndürdü.');
    }

    $decoded = json_decode($body, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('Geçersiz JSON yanıtı alındı.');
    }

    return $decoded;
}

function filterGeocodeParams(): array
{
    $allowed = ['q', 'street', 'county', 'city', 'postalcode', 'country', 'format', 'addressdetails', 'limit', 'accept-language'];
    $params = [];

    foreach ($allowed as $key) {
        $value = sanitizeText($_GET[$key] ?? '');
        if ($value !== '') {
            $params[$key] = $value;
        }
    }

    $params['format'] = 'jsonv2';
    $params['addressdetails'] = '1';
    $params['limit'] = '5';
    $params['accept-language'] = 'tr';

    return $params;
}

function validateCoordinate(string $name): float
{
    $raw = sanitizeText($_GET[$name] ?? '');
    if ($raw === '' || !is_numeric($raw)) {
        respond(422, ['error' => 'Koordinat bilgisi eksik veya geçersiz.']);
    }

    return (float) $raw;
}

try {
    $action = sanitizeText($_GET['action'] ?? '');

    if ($action === 'geocode') {
        $params = filterGeocodeParams();
        if (!isset($params['q']) && !isset($params['street']) && !isset($params['city']) && !isset($params['county'])) {
            respond(422, ['error' => 'Adres sorgusu eksik.']);
        }

        $cached = readCache('geocode', $params);
        if ($cached !== null) {
            respond(200, ['data' => $cached, 'cached' => true]);
        }

        $url = 'https://nominatim.openstreetmap.org/search?' . http_build_query($params);
        $data = requestJson($url);
        writeCache('geocode', $params, $data);

        respond(200, ['data' => $data, 'cached' => false]);
    }

    if ($action === 'route') {
        $originLat = validateCoordinate('origin_lat');
        $originLon = validateCoordinate('origin_lon');
        $destinationLat = validateCoordinate('destination_lat');
        $destinationLon = validateCoordinate('destination_lon');

        $params = [
            'origin_lat' => $originLat,
            'origin_lon' => $originLon,
            'destination_lat' => $destinationLat,
            'destination_lon' => $destinationLon
        ];

        $cached = readCache('route', $params);
        if ($cached !== null) {
            respond(200, ['data' => $cached, 'cached' => true]);
        }

        $url = 'https://router.project-osrm.org/route/v1/driving/'
            . rawurlencode((string) $originLon) . ',' . rawurlencode((string) $originLat) . ';'
            . rawurlencode((string) $destinationLon) . ',' . rawurlencode((string) $destinationLat)
            . '?overview=full&geometries=geojson&steps=false';

        $data = requestJson($url);

        if (($data['code'] ?? '') !== 'Ok') {
            $message = sanitizeText($data['message'] ?? '') ?: 'Rota oluşturulamadı.';
            respond(502, ['error' => $message]);
        }

        writeCache('route', $params, $data);
        respond(200, ['data' => $data, 'cached' => false]);
    }

    respond(400, ['error' => 'Geçersiz işlem.']);
} catch (Throwable $e) {
    respond(502, ['error' => 'Harita servisi geçici olarak yanıt vermiyor. Lütfen kısa süre sonra tekrar deneyin.']);
}
