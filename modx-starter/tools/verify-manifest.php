<?php
/**
 * Validate assets/static/elements/manifest.json.
 *
 * Checks JSON, element names (no duplicates per type), categories and
 * plugin events.
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "verify-manifest: CLI only\n");
    exit(1);
}

$starterRoot = dirname(__DIR__);
$projectRoot = basename($starterRoot) === 'modx-starter' ? dirname($starterRoot) : $starterRoot;
$root = $projectRoot;
$file = $root . '/assets/static/elements/manifest.json';
if (!is_file($file)) {
    fwrite(STDERR, "[manifest] ERROR missing: assets/static/elements/manifest.json\n");
    exit(1);
}

$raw = file_get_contents($file);
if ($raw === false) {
    fwrite(STDERR, "[manifest] ERROR cannot read manifest.json\n");
    exit(1);
}

$data = json_decode($raw, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    fwrite(STDERR, '[manifest] ERROR invalid JSON: ' . json_last_error_msg() . "\n");
    exit(1);
}
if (!is_array($data)) {
    fwrite(STDERR, "[manifest] ERROR root must be an object\n");
    exit(1);
}

$allowedCategories = [
    'Шаблоны',
    'Каркас',
    'Меню',
    'Блоки',
    'Формы',
    'tpl',
    'Общие',
    'Сайт',
    'Плагины',
];

$errors = [];
$total = 0;
foreach (['templates', 'chunks', 'snippets', 'plugins'] as $type) {
    if (!array_key_exists($type, $data)) {
        continue;
    }
    if (!is_array($data[$type])) {
        $errors[] = "{$type} must be an object";
        continue;
    }

    $seen = [];
    foreach ($data[$type] as $key => $meta) {
        $total++;
        if (!is_array($meta)) {
            $errors[] = "{$type}.{$key} must be an object";
            continue;
        }

        $name = trim((string)($meta['name'] ?? $key));
        if ($name === '') {
            $errors[] = "{$type}.{$key}: name is empty";
        } elseif (isset($seen[$name])) {
            $errors[] = "{$type}.{$key}: duplicate name \"{$name}\"";
        } else {
            $seen[$name] = true;
        }

        $category = (string)($meta['category'] ?? '');
        if ($category === '') {
            $errors[] = "{$type}.{$key}: category is required";
        } elseif (!in_array($category, $allowedCategories, true)) {
            $errors[] = "{$type}.{$key}: unknown category \"{$category}\"";
        }

        if ($type === 'plugins') {
            if (!isset($meta['events']) || !is_array($meta['events'])) {
                $errors[] = "plugins.{$key}: events must be an array";
            } else {
                foreach ($meta['events'] as $event) {
                    if (!is_string($event) || trim($event) === '') {
                        $errors[] = "plugins.{$key}: event must be a non-empty string";
                    }
                }
            }
        }

        if (str_contains((string)$key, '/')) {
            $keyPath = ltrim((string)$key, '/');
            $path = $root . '/' . $keyPath;
            if (!is_file($path)) {
                $path = $root . '/assets/static/elements/' . $keyPath;
            }
            if (!is_file($path)) {
                $errors[] = "{$type}.{$key}: file not found";
            }
        }
    }
}

if ($errors) {
    foreach ($errors as $error) {
        fwrite(STDERR, "[manifest] ERROR {$error}\n");
    }
    fwrite(STDERR, '[manifest] ' . count($errors) . " error(s)\n");
    exit(1);
}

echo "[manifest] ok: {$total} element(s)\n";
