<?php
declare(strict_types=1);

const MAX_LIMIT = 20;
const DATA_FILE = __DIR__ . '/fake_profiles.json';

function send_json(mixed $payload, int $status = 200, array $extraHeaders = []): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    foreach ($extraHeaders as $h) { header($h); }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function error_response(int $status, string $code, string $message, array $meta = []): void {
    $body = [
        'data'   => null,
        'meta'   => $meta,
        'errors' => [['code' => $code, 'message' => $message]]
    ];
    send_json($body, $status);
}

function base_url(): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $path   = $_SERVER['SCRIPT_NAME'] ?? '/api.php';
    return $scheme . '://' . $host . $path;
}

function get_int_param(string $name, ?int $min = null, ?int $max = null): ?int {
    $val = filter_input(INPUT_GET, $name, FILTER_VALIDATE_INT);
    if ($val === null || $val === false) return null;
    if ($min !== null && $val < $min) return null;
    if ($max !== null && $val > $max) return null;
    return $val;
}

if (!file_exists(DATA_FILE)) {
    error_response(500, 'DATA_FILE_MISSING', 'Le fichier de données est introuvable.');
}
$filesize = filesize(DATA_FILE);
$filemtime = filemtime(DATA_FILE);
$etag = '"' . md5($filesize . '|' . $filemtime) . '"';
header('ETag: ' . $etag);
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $filemtime) . ' GMT');
header('Cache-Control: public, max-age=60');

$ifNoneMatch = $_SERVER['HTTP_IF_NONE_MATCH'] ?? '';
if ($ifNoneMatch === $etag) {
    http_response_code(304);
    exit;
}

$json = file_get_contents(DATA_FILE);
if ($json === false) {
    error_response(500, 'DATA_READ_ERROR', 'Impossible de lire le fichier de données.');
}

$profiles = json_decode($json, true);
if (!is_array($profiles)) {
    error_response(500, 'DATA_PARSE_ERROR', 'Le fichier JSON est invalide.');
}
$total = count($profiles);

$v = get_int_param('v', 1, 1) ?? 1;
if ($v !== 1) {
    error_response(400, 'UNSUPPORTED_VERSION', 'Version non supportée.');
}

$id = get_int_param('id', 1, PHP_INT_MAX);
$limit = get_int_param('limit', 1, MAX_LIMIT) ?? 10;
$offset = get_int_param('offset', 0, PHP_INT_MAX) ?? 0;
$random = filter_input(INPUT_GET, 'random', FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;

if ($id !== null) {
    $index = $id - 1;
    if ($index < 0 || $index >= $total) {
        error_response(404, 'PROFILE_NOT_FOUND', "Aucun profil avec l'id $id.");
    }
    $data = $profiles[$index];
    $meta = ['total' => $total, 'limit' => 1, 'offset' => $index, 'count' => 1];
    send_json(['data' => $data, 'meta' => $meta, 'errors' => []], 200);
} else {
    if ($total === 0) {
        send_json(['data' => [], 'meta' => ['total' => 0, 'limit' => $limit, 'offset' => 0, 'count' => 0], 'errors' => []], 200);
    }

    if ($random) {
        $maxOffset = max(0, $total - $limit);
        try {
            $offset = random_int(0, $maxOffset);
        } catch (Throwable $e) {
            $offset = 0;
        }
    } else {
        $maxOffset = max(0, $total - 1);
        if ($offset > $maxOffset) {
            $offset = max(0, $total - $limit);
        }
    }

    $slice = array_slice($profiles, $offset, $limit);
    $count = count($slice);

    $self = base_url() . '?' . http_build_query(['v' => $v, 'limit' => $limit, 'offset' => $offset]);
    $next = null;
    $prev = null;
    if ($offset + $count < $total) {
        $next = base_url() . '?' . http_build_query(['v' => $v, 'limit' => $limit, 'offset' => $offset + $count]);
    }
    if ($offset > 0) {
        $prev = base_url() . '?' . http_build_query(['v' => $v, 'limit' => $limit, 'offset' => max(0, $offset - $limit)]);
    }

    $meta = [
        'total' => $total,
        'limit' => $limit,
        'offset' => $offset,
        'count' => $count,
        'links' => [
            'self' => $self,
            'next' => $next,
            'prev' => $prev
        ]
    ];

    send_json(['data' => $slice, 'meta' => $meta, 'errors' => []], 200);
}