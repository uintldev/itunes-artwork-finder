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

$url = 'https://itunes.apple.com/search?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);

$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'timeout' => 12,
        'header' => "Accept: application/json\r\nUser-Agent: ArtworkFinder/1.0\r\n",
    ],
]);

$response = @file_get_contents($url, false, $context);

if ($response === false) {
    respond(['ok' => false, 'error' => 'Unable to contact Apple search API.'], 502);
}

$data = json_decode($response, true);

if (!is_array($data)) {
    respond(['ok' => false, 'error' => 'Invalid response from Apple search API.'], 502);
}

respond([
    'ok' => true,
    'source' => 'itunes-search-api',
    'count' => $data['resultCount'] ?? 0,
    'results' => $data['results'] ?? [],
]);

function respond(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
