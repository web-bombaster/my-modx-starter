<?php
/**
 * Import/export static elements.
 * Skeleton stage 3: templates/chunks/snippets first, then plugins and events.
 */

$root = dirname(__DIR__);
$elementsPath = $root . '/assets/static/elements';
$manifestPath = $elementsPath . '/manifest.json';

if (!is_file($manifestPath)) {
    fwrite(STDERR, "manifest.json not found\n");
    exit(1);
}

$manifest = json_decode(file_get_contents($manifestPath), true);
if (!is_array($manifest)) {
    fwrite(STDERR, "manifest.json is invalid\n");
    exit(1);
}

echo "[sync-static] elements: {$elementsPath}\n";
echo "[sync-static] sections: " . implode(', ', array_keys($manifest)) . "\n";
echo "[sync-static] TODO (stage 3): import/export templates, chunks, snippets\n";
echo "[sync-static] TODO (stage 5): plugins and events from manifest.plugins[].events\n";
