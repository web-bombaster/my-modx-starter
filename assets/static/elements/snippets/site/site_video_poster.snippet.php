<?php
/**
 * Poster URL for a video embed.
 *
 * {'site_video_poster' | snippet : ['embed' => $embed, 'poster' => $poster, 'docid' => $id]}
 *
 * If a custom poster is provided (URL, root path or ResourceMediaPath filename),
 * it always wins. Otherwise the provider is detected from the embed URL:
 * - YouTube: https://img.youtube.com/vi/{id}/hqdefault.jpg (no network request)
 * - Rutube: thumbnail_url from https://rutube.ru/api/video/{id}/ (cached)
 * - VK: thumbnail_url from VK oEmbed / og:image fallback (cached)
 * Unsupported providers or failed lookups fall back to the fallback image.
 */

$embed = trim((string)$modx->getOption('embed', $scriptProperties, ''));
$poster = trim((string)$modx->getOption('poster', $scriptProperties, ''));
$docid = (int)$modx->getOption('docid', $scriptProperties, 0);
$fallback = trim((string)$modx->getOption('fallback', $scriptProperties, '/assets/images/video-poster.jpg'));

$resolvePoster = static function (string $file) use ($modx, $docid): string {
    if ($file === '') {
        return '';
    }
    return trim((string)$modx->runSnippet('site_media_url', [
        'file' => $file,
        'docid' => $docid,
    ]));
};

if ($poster !== '') {
    $custom = $resolvePoster($poster);
    if ($custom !== '') {
        return $custom;
    }
}

if ($embed === '') {
    return $fallback;
}

$parts = parse_url($embed);
$host = strtolower((string)($parts['host'] ?? ''));
$path = (string)($parts['path'] ?? '');
$query = [];
parse_str((string)($parts['query'] ?? ''), $query);

$provider = '';
$videoId = '';

if (preg_match('~(?:^|\.)youtube(?:-nocookie)?\.com$~i', $host)) {
    if (preg_match('~^/(?:embed|shorts|live)/([A-Za-z0-9_-]{6,})~', $path, $m)) {
        $videoId = $m[1];
    } elseif (!empty($query['v']) && preg_match('~^[A-Za-z0-9_-]{6,}$~', (string)$query['v'])) {
        $videoId = (string)$query['v'];
    }
    $provider = 'youtube';
} elseif (preg_match('~(?:^|\.)youtu\.be$~i', $host)) {
    if (preg_match('~^/([A-Za-z0-9_-]{6,})~', $path, $m)) {
        $videoId = $m[1];
        $provider = 'youtube';
    }
} elseif (preg_match('~(?:^|\.)rutube\.ru$~i', $host)) {
    if (preg_match('~^/(?:play/embed|video|shorts|live)/([A-Za-z0-9_-]+)~i', $path, $m)) {
        $videoId = $m[1];
        $provider = 'rutube';
    }
} elseif (preg_match('~(?:^|\.)(?:vk\.com|vkvideo\.ru)$~i', $host)) {
    $oid = isset($query['oid']) ? (string)$query['oid'] : '';
    $vid = isset($query['id']) ? (string)$query['id'] : '';
    if ($oid !== '' && $vid !== '') {
        $videoId = $oid . '_' . $vid;
        $provider = 'vk';
    } elseif (preg_match('~/video(-?\d+)_(\d+)~', $path, $m)) {
        $videoId = $m[1] . '_' . $m[2];
        $provider = 'vk';
    }
}

if ($provider === 'youtube' && $videoId !== '') {
    return 'https://img.youtube.com/vi/' . rawurlencode($videoId) . '/hqdefault.jpg';
}

if ($provider === '' || $videoId === '') {
    return $fallback;
}

$cacheKey = 'poster/' . md5($provider . ':' . $videoId);
$cacheOptions = [\xPDO\xPDO::OPT_CACHE_KEY => 'site_video_posters'];
$cached = $modx->cacheManager->get($cacheKey, $cacheOptions);
if (is_string($cached) && $cached !== '') {
    return $cached;
}

$fetch = static function (string $url): string {
    if (!function_exists('curl_init')) {
        return '';
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 3,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; MODX site_video_poster)',
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (!is_string($body) || $code < 200 || $code >= 300) {
        return '';
    }
    return $body;
};

$autoPoster = '';

if ($provider === 'rutube') {
    $body = $fetch('https://rutube.ru/api/video/' . rawurlencode($videoId) . '/');
    if ($body !== '') {
        $data = json_decode($body, true);
        if (is_array($data)) {
            foreach (['thumbnail_url', 'thumbnail', 'poster_url'] as $key) {
                if (!empty($data[$key]) && is_string($data[$key])) {
                    $autoPoster = $data[$key];
                    break;
                }
            }
        }
    }
} elseif ($provider === 'vk') {
    $pair = explode('_', $videoId, 2);
    if (count($pair) === 2) {
        $pageUrl = 'https://vk.com/video' . $pair[0] . '_' . $pair[1];
        $body = $fetch('https://vk.com/oembed?format=json&url=' . rawurlencode($pageUrl));
        if ($body !== '') {
            $data = json_decode($body, true);
            if (!empty($data['thumbnail_url']) && is_string($data['thumbnail_url'])) {
                $autoPoster = $data['thumbnail_url'];
            }
        }
        if ($autoPoster === '') {
            $html = $fetch($pageUrl);
            if ($html !== '' && preg_match('~<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)~i', $html, $m)) {
                $autoPoster = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }
    }
}

if ($autoPoster === '') {
    $modx->cacheManager->set($cacheKey, $fallback, 3600, $cacheOptions);
    return $fallback;
}

$modx->cacheManager->set($cacheKey, $autoPoster, 86400, $cacheOptions);

return $autoPoster;
