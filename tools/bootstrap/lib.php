<?php
/**
 * Shared helpers for starter bootstrap.
 * Skeleton stage 3: MODX upsert helpers are implemented later.
 */

function starter_env(string $key, string $default = ''): string
{
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
}

/**
 * Minimal .env reader: supports # comments, blank lines, `export KEY=...`
 * and single/double quoted values. Comments must be on their own line.
 */
function starter_load_env(string $file): array
{
    if (!is_file($file)) {
        return [];
    }

    $env = [];
    foreach (file($file, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || $line[0] === ';') {
            continue;
        }
        if (str_starts_with($line, 'export ')) {
            $line = ltrim(substr($line, 7));
        }
        $pos = strpos($line, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($line, 0, $pos));
        if ($key === '') {
            continue;
        }
        $value = trim(substr($line, $pos + 1));
        $len = strlen($value);
        if ($len >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[$len - 1] === $value[0]) {
            $value = substr($value, 1, -1);
        }
        $env[$key] = $value;
    }

    return $env;
}

/**
 * Single source for media path settings.
 * .env is read by media-sources.php and written to resource_media_* settings;
 * runtime code must use starter_media_settings(), not getenv().
 */
function starter_media_settings(): array
{
    return [
        'resource_media_source_name' => starter_env('RESOURCE_MEDIA_SOURCE_NAME', 'ResourceMediaPath'),
        'resource_media_root' => starter_env('RESOURCE_MEDIA_ROOT', 'assets/resourcefiles/'),
        'resource_media_path' => starter_env('RESOURCE_MEDIA_PATH', 'assets/resourcefiles/{id}/'),
        'resource_media_fallback' => starter_env('RESOURCE_MEDIA_FALLBACK', 'assets/resourcefiles/_no-docid/'),
    ];
}

// TODO (stage 3): upsert modSystemSetting, modMediaSource, modTemplateVar,
// modTemplateVarTemplate, modCategory, ClientConfig keys and MODX resources.
