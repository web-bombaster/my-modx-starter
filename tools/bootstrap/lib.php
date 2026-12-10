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
