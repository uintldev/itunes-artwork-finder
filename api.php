<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    respond(['ok' => false, 'error' => 'Only GET requests are supported.'], 405);
}

$action = $_GET['action'] ?? 'search';

if ($action !== 'search') {
    respond(['ok' => false, 'error' => 'Unknown action.'], 400);
}

$term = trim((string)($_GET['term'] ?? ''));
if ($term === '') {
    respond(['ok' => false, 'error' => 'Missing search term.'], 400);
}

$country = strtolower(trim((string)($_GET['country'] ?? 'us')));
if (!preg_match('/^[a-z]{2}$/', $country)) {
    respond(['ok' => false, 'error' => 'Country must be a two-letter country code.'], 400);
}

$allowedMedia = [
    'all',
    'movie',
    'podcast',
    'music',
    'musicVideo',
    'audiobook',
    'shortFilm',
    'tvShow',
    'software',
    'ebook',
];

$allowedEntities = [
    '',
    'movieArtist',
    'movie',
    'podcastAuthor',
    'podcast',
    'podcastEpisode',
    'musicArtist',
    'musicTrack',
    'album',
    'musicVideo',
    'mix',
    'song',
    'audiobookAuthor',
    'audiobook',
    'shortFilmArtist',
    'shortFilm',
    'tvEpisode',
    'tvSeason',
    'software',
    'iPadSoftware',
    'macSoftware',
    'ebook',
];

$media = trim((string)($_GET['media'] ?? 'all'));
$entity = trim((string)($_GET['entity'] ?? ''));
$limit = (int)($_GET['limit'] ?? 50);
$limit = max(1, min($limit, 200));

if (!in_array($media, $allowedMedia, true)) {
    respond(['ok' => false, 'error' => 'Unsupported media type.'], 400);
}

if (!in_array($entity, $allowedEntities, true)) {
    respond(['ok' => false, 'error' => 'Unsupported entity type.'], 400);
}

$request = buildAppleRequest($term, $country, $media, $entity, $limit);
$data = fetchJson($request['url']);

respond([
    'ok' => true,
    'source' => $request['source'],
    'count' => $data['resultCount'] ?? 0,
    'results' => $data['results'] ?? [],
]);

function buildAppleRequest(string $term, string $country, string $media, string $entity, int $limit): array
{
    $urlInfo = parseAppleUrl($term);

    if ($urlInfo !== null && count($urlInfo['ids']) > 0) {
        $lookupCountry = $urlInfo['country'] ?: $country;
        $query = [
            'id' => implode(',', $urlInfo['ids']),
            'country' => $lookupCountry,
        ];

        return [
            'source' => 'itunes-lookup-api',
            'url' => 'https://itunes.apple.com/lookup?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986),
        ];
    }

    if (preg_match('/^\d{5,}$/', $term)) {
        $query = [
            'id' => $term,
            'country' => $country,
        ];

        return [
            'source' => 'itunes-lookup-api',
            'url' => 'https://itunes.apple.com/lookup?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986),
        ];
    }

    $query = [
        'term' => $term,
        'country' => $country,
        'limit' => $limit,
    ];

    if ($media !== 'all') {
        $query['media'] = $media;
    }

    if ($entity !== '') {
        $query['entity'] = $entity;
    }

    return [
        'source' => 'itunes-search-api',
        'url' => 'https://itunes.apple.com/search?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986),
    ];
}

function parseAppleUrl(string $input): ?array
{
    if (!preg_match('/^https?:\/\//i', $input)) {
        return null;
    }

    $parts = parse_url($input);
    if (!is_array($parts)) {
        return null;
    }

    $host = strtolower((string)($parts['host'] ?? ''));
    $isAppleUrl = str_contains($host, 'apple.com') || str_contains($host, 'itunes.com');
    if (!$isAppleUrl) {
        return null;
    }

    $path = (string)($parts['path'] ?? '');
    $queryString = (string)($parts['query'] ?? '');
    parse_str($queryString, $queryParams);

    $country = null;
    $pathSegments = array_values(array_filter(explode('/', trim($path, '/')), 'strlen'));
    if (isset($pathSegments[0]) && preg_match('/^[a-z]{2}$/i', $pathSegments[0])) {
        $country = strtolower($pathSegments[0]);
    }

    $ids = [];

    foreach (['id', 'i'] as $param) {
        if (isset($queryParams[$param]) && preg_match('/^\d+$/', (string)$queryParams[$param])) {
            $ids[] = (string)$queryParams[$param];
        }
    }

    if (preg_match_all('/(?:^|\/|\b)id(\d{5,})(?:\b|\/|$)/i', $path, $matches)) {
        foreach ($matches[1] as $id) {
            $ids[] = $id;
        }
    }

    if (preg_match_all('/\/(\d{5,})(?:\/)?$/', $path, $matches)) {
        foreach ($matches[1] as $id) {
            $ids[] = $id;
        }
    }

    $ids = array_values(array_unique($ids));

    return [
        'country' => $country,
        'ids' => $ids,
    ];
}

function fetchJson(string $url): array
{
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 12,
            'header' => "Accept: application/json\r\nUser-Agent: uintldev-artwork-finder/1.1\r\n",
        ],
    ]);

    $response = @file_get_contents($url, false, $context);

    if ($response === false) {
        respond(['ok' => false, 'error' => 'Unable to contact Apple API.'], 502);
    }

    $data = json_decode($response, true);

    if (!is_array($data)) {
        respond(['ok' => false, 'error' => 'Invalid response from Apple API.'], 502);
    }

    return $data;
}

function respond(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
