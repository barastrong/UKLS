<?php
declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';

$siteName = site_setting('site_name', 'UKLS');
$tagline = site_setting('site_tagline', 'Game top up');
$description = site_setting('site_description', 'UKLS — katalog, top up, dan pesanan game dalam satu tempat.');

header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: public, max-age=3600');

echo json_encode([
    'name' => $siteName . ' — ' . $tagline,
    'short_name' => $siteName,
    'description' => $description,
    'lang' => 'id',
    'start_url' => url('index.php'),
    'scope' => rtrim(url(''), '/') . '/',
    'display' => 'standalone',
    'background_color' => '#FECE14',
    'theme_color' => '#FECE14',
    'icons' => [
        ['src' => url('assets/images/pwa-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
        ['src' => url('assets/images/pwa-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
        ['src' => url('assets/images/pwa-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
