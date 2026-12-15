<?php
/**
 * Inline SVG icon from the SiteIcons set (assets/icons/ui/).
 *
 * {'site_icon' | snippet : ['name' => $icon]}
 *
 * Accepts a filename (dumbbell.svg), legacy key (dumbbell) or path
 * (/assets/icons/ui/dumbbell.svg). Requirements for uploaded icons:
 * viewBox="0 0 24 24", colors via currentColor or no colors, no scripts,
 * no raster images. Only .svg files inside assets/icons/ui/ are allowed.
 */

$raw = trim(str_replace('\\', '/', (string)$modx->getOption('name', $scriptProperties, '')));
if ($raw === '') {
    return '';
}

$path = (string)(parse_url($raw, PHP_URL_PATH) ?? $raw);
$file = basename($path);
if ($file === '' || $file === '.' || $file === '..') {
    return '';
}
if (!preg_match('/\.svg$/i', $file)) {
    $file .= '.svg';
}
if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*\.svg$/', $file)) {
    return '';
}

$iconsDir = MODX_BASE_PATH . 'assets/icons/ui/';
$realDir = realpath($iconsDir);
$absolute = realpath($iconsDir . $file);
if ($realDir === false || $absolute === false
    || !str_starts_with($absolute, $realDir . DIRECTORY_SEPARATOR)
    || !is_file($absolute)) {
    return '';
}

static $cache = [];
$mtime = @filemtime($absolute) ?: 0;
if (isset($cache[$absolute]) && $cache[$absolute]['mtime'] === $mtime) {
    return $cache[$absolute]['svg'];
}

$content = (string)@file_get_contents($absolute);
if ($content === '' || !class_exists(\DOMDocument::class)) {
    return '';
}
if (stripos($content, '<!DOCTYPE') !== false || stripos($content, '<!ENTITY') !== false) {
    return '';
}

$dom = new \DOMDocument();
$previous = libxml_use_internal_errors(true);
$loaded = $dom->loadXML($content, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
libxml_clear_errors();
libxml_use_internal_errors($previous);

if (!$loaded || !$dom->documentElement || strtolower($dom->documentElement->localName) !== 'svg') {
    return '';
}

$root = $dom->documentElement;

$viewBox = trim($root->getAttribute('viewBox'));
if ($viewBox === '') {
    $width = (float)$root->getAttribute('width');
    $height = (float)$root->getAttribute('height');
    $viewBox = ($width > 0 && $height > 0) ? "0 0 {$width} {$height}" : '0 0 24 24';
}

$blockedTags = [
    'script', 'foreignobject', 'iframe', 'object', 'embed', 'image', 'a',
    'audio', 'video', 'canvas', 'style', 'animate', 'animatemotion',
    'animatetransform', 'set', 'discard',
];
$allowedColors = ['none', 'currentcolor', 'inherit', 'transparent', 'context-fill', 'context-stroke'];

$sanitize = static function (\DOMElement $element, bool $isRoot) use (&$sanitize, $blockedTags, $allowedColors): void {
    if ($element->attributes) {
        for ($i = $element->attributes->length - 1; $i >= 0; $i--) {
            $attr = $element->attributes->item($i);
            if (!$attr) {
                continue;
            }
            $name = strtolower($attr->nodeName);
            $value = trim($attr->nodeValue);
            $remove = false;

            if (str_starts_with($name, 'on') || $name === 'style' || $name === 'class') {
                $remove = true;
            } elseif ($isRoot && in_array($name, ['width', 'height', 'id', 'aria-hidden', 'focusable'], true)) {
                $remove = true;
            } elseif (in_array($name, ['href', 'xlink:href'], true) && !str_starts_with($value, '#')) {
                $remove = true;
            } elseif (in_array($name, ['fill', 'stroke'], true)) {
                $lower = strtolower($value);
                $isUrlRef = (bool)preg_match('/^url\(#[A-Za-z0-9_-]+\)$/', $value);
                if (!in_array($lower, $allowedColors, true) && !$isUrlRef) {
                    $remove = true;
                }
            } elseif ($name === 'stroke-width' && !preg_match('/^[0-9.]+(px|em|%)?$/i', $value)) {
                $remove = true;
            } elseif ($name === 'color') {
                $remove = true;
            }

            if ($remove) {
                $element->removeAttributeNode($attr);
            }
        }
    }

    $children = [];
    foreach ($element->childNodes as $child) {
        if ($child->nodeType === XML_ELEMENT_NODE) {
            $children[] = $child;
        }
    }
    foreach ($children as $child) {
        $tag = strtolower($child->localName);
        if (in_array($tag, $blockedTags, true)) {
            $child->parentNode?->removeChild($child);
            continue;
        }
        $sanitize($child, false);
    }
};

$sanitize($root, true);
$root->setAttribute('viewBox', $viewBox);
$root->setAttribute('aria-hidden', 'true');
$root->setAttribute('focusable', 'false');

$svg = trim((string)$dom->saveXML($root));
$cache[$absolute] = ['mtime' => $mtime, 'svg' => $svg];

return $svg;
