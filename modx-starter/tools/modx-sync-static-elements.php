<?php
/**
 * Sync static elements (templates, chunks, snippets, plugins) between
 * assets/static/elements/ and the MODX 3 database.
 *
 * Usage:
 *   php modx-starter/tools/modx-sync-static-elements.php [--dry-run] [--no-delete] [--clear-cache]
 *   php modx-starter/tools/modx-sync-static-elements.php --export [--dry-run]
 *   php modx-starter/tools/modx-sync-static-elements.php --prune [--yes] [--dry-run]
 *   php modx-starter/tools/modx-sync-static-elements.php --elements-path=assets/static/elements
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "sync-static: CLI only\n");
    exit(1);
}

$starterRoot = dirname(__DIR__);
$projectRoot = basename($starterRoot) === 'modx-starter' ? dirname($starterRoot) : $starterRoot;
$root = $projectRoot;
require_once __DIR__ . '/bootstrap/lib.php';

$envFile = $root . '/.env';
if (is_file($envFile)) {
    foreach (starter_load_env($envFile) as $key => $value) {
        if (getenv($key) === false) {
            putenv($key . '=' . $value);
        }
    }
}

$options = [
    'export' => false,
    'dry-run' => false,
    'no-delete' => false,
    'clear-cache' => false,
    'prune' => false,
    'yes' => false,
    'elements-path' => 'assets/static/elements',
];

foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--export' || $arg === '--export-db') {
        $options['export'] = true;
    } elseif ($arg === '--dry-run') {
        $options['dry-run'] = true;
    } elseif ($arg === '--no-delete') {
        $options['no-delete'] = true;
    } elseif ($arg === '--prune') {
        $options['prune'] = true;
    } elseif ($arg === '--yes') {
        $options['yes'] = true;
    } elseif ($arg === '--clear-cache') {
        $options['clear-cache'] = true;
    } elseif (str_starts_with($arg, '--elements-path=')) {
        $options['elements-path'] = substr($arg, strlen('--elements-path='));
    } elseif ($arg === '--help' || $arg === '-h') {
        echo "Usage: php modx-starter/tools/modx-sync-static-elements.php [--export] [--dry-run] [--no-delete] [--prune] [--yes] [--clear-cache] [--elements-path=path]\n";
        exit(0);
    } else {
        fwrite(STDERR, "sync-static: unknown argument {$arg}\n");
        exit(1);
    }
}

$elementsRoot = rtrim($root . '/' . ltrim(str_replace('\\', '/', $options['elements-path']), '/'), '/');
$rootPrefix = rtrim($root, '/') . '/';
if (!str_starts_with($elementsRoot . '/', $rootPrefix)) {
    fwrite(STDERR, "sync-static: elements path must be inside project root\n");
    exit(1);
}

$manifest = [];
$manifestPath = $elementsRoot . '/manifest.json';
if (is_file($manifestPath)) {
    $manifest = json_decode((string)file_get_contents($manifestPath), true);
    if (!is_array($manifest)) {
        fwrite(STDERR, "sync-static: invalid JSON manifest {$manifestPath}\n");
        exit(1);
    }
}

$configKey = starter_env('MODX_CONFIG_KEY', 'config');
$configFile = $root . '/core/config/' . $configKey . '.inc.php';
if (!is_file($configFile)) {
    fwrite(STDERR, "sync-static: MODX is not installed ({$configFile} missing)\n");
    exit(1);
}

define('MODX_API_MODE', true);
require_once $root . '/index.php';

if (!isset($modx) || !($modx instanceof \MODX\Revolution\modX)) {
    fwrite(STDERR, "sync-static: cannot initialize MODX\n");
    exit(1);
}
$modx->initialize('mgr');
$modx->setOption(\xPDO\xPDO::OPT_SETUP, true);

$user = $modx->getObject(\MODX\Revolution\modUser::class, ['sudo' => 1, 'active' => 1])
    ?: $modx->getObject(\MODX\Revolution\modUser::class, 1);
if ($user) {
    $modx->user = $user;
}

$definitions = [
    'templates' => [
        'class' => \MODX\Revolution\modTemplate::class,
        'nameField' => 'templatename',
        'suffix' => '.template.tpl',
        'pattern' => '/\.template\.tpl$/i',
    ],
    'chunks' => [
        'class' => \MODX\Revolution\modChunk::class,
        'nameField' => 'name',
        'suffix' => '.chunk.tpl',
        'pattern' => '/\.chunk\.tpl$/i',
    ],
    'snippets' => [
        'class' => \MODX\Revolution\modSnippet::class,
        'nameField' => 'name',
        'suffix' => '.snippet.php',
        'pattern' => '/\.snippet\.php$/i',
        'script' => true,
    ],
    'plugins' => [
        'class' => \MODX\Revolution\modPlugin::class,
        'nameField' => 'name',
        'suffix' => '.plugin.php',
        'pattern' => '/\.plugin\.php$/i',
        'script' => true,
    ],
];

$stats = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'exported' => 0, 'skipped' => 0, 'deleted' => 0, 'errors' => 0];

$defaultSource = $modx->getObject(\MODX\Revolution\Sources\modMediaSource::class, 1);
if ($defaultSource) {
    $defaultSource->initialize();
}
$defaultBasePath = ($defaultSource && $defaultSource->getBasePath())
    ? rtrim(str_replace('\\', '/', $defaultSource->getBasePath()), '/') . '/'
    : rtrim(str_replace('\\', '/', $root), '/') . '/';
$defaultSourceId = $defaultSource ? (int)$defaultSource->get('id') : 0;

$categoryCache = [];

$categoryId = static function (string $name) use ($modx, &$categoryCache): int {
    $name = trim($name);
    if ($name === '') {
        return 0;
    }
    if (isset($categoryCache[$name])) {
        return $categoryCache[$name];
    }
    $category = $modx->getObject(\MODX\Revolution\modCategory::class, ['category' => $name]);
    if (!$category) {
        $category = $modx->newObject(\MODX\Revolution\modCategory::class);
        $category->set('category', $name);
        $category->set('parent', 0);
        $category->save();
    }
    return $categoryCache[$name] = (int)$category->get('id');
};

$deriveCategory = static function (string $type, string $relative): string {
    $parts = explode('/', $relative);
    $folder = $parts[1] ?? '';
    return match (true) {
        $type === 'templates' => 'Шаблоны',
        $type === 'plugins' => 'Плагины',
        $type === 'snippets' => 'Сайт',
        $folder === 'layout' => 'Каркас',
        $folder === 'menu' => 'Меню',
        $folder === 'blocks' => 'Блоки',
        $folder === 'forms' => 'Формы',
        $folder === 'tpl' => 'tpl',
        $folder === 'common' => 'Общие',
        default => 'Элементы',
    };
};

$resolveStaticFile = static function (string $absolutePath) use ($defaultBasePath, $defaultSourceId, $root): array {
    $absolutePath = str_replace('\\', '/', $absolutePath);
    if ($defaultSourceId > 0 && str_starts_with($absolutePath, $defaultBasePath)) {
        return [$defaultSourceId, ltrim(substr($absolutePath, strlen($defaultBasePath)), '/')];
    }
    return [0, str_replace('\\', '/', $absolutePath)];
};

$saveElement = static function ($element, string $type, string $name, bool $dryRun): bool {
    if ($dryRun) {
        echo "[dry-run] {$type}: {$name}\n";
        return true;
    }
    if (!$element->save()) {
        fwrite(STDERR, "sync-static: cannot save {$type}: {$name}\n");
        return false;
    }
    return true;
};

if ($options['export']) {
    foreach ($definitions as $type => $definition) {
        $collection = $modx->getCollection($definition['class']);
        foreach ($collection as $element) {
            if (!$element->get('static')) {
                continue;
            }
            $name = trim((string)$element->get($definition['nameField']));
            if ($name === '') {
                continue;
            }
            $sourceId = (int)$element->get('source');
            $staticFile = (string)$element->get('static_file');
            $absolute = '';
            if ($sourceId > 0) {
                $source = $modx->getObject(\MODX\Revolution\Sources\modMediaSource::class, $sourceId);
                if ($source) {
                    $source->initialize();
                    $absolute = rtrim(str_replace('\\', '/', $source->getBasePath()), '/') . '/' . ltrim($staticFile, '/');
                }
            } elseif ($staticFile !== '' && str_starts_with($staticFile, '/')) {
                $absolute = $staticFile;
            }
            $absolute = str_replace('\\', '/', $absolute);
            if (!str_starts_with($absolute, $elementsRoot . '/')) {
                if ($sourceId > 0 && str_starts_with($staticFile, 'static/elements/')) {
                    $absolute = $root . '/assets/' . ltrim($staticFile, '/');
                } else {
                    $stats['skipped']++;
                    echo "[skip] {$type}: {$name} (outside elements root)\n";
                    continue;
                }
            }
            $content = (string)$element->get('content');
            if (!empty($definition['script']) && !str_starts_with(ltrim($content), '<?php')) {
                $content = "<?php\n" . ltrim($content);
            }
            if ($content !== '') {
                // MODX strips the trailing newline for snippets/plugins on save;
                // keep exported files newline-terminated so export does not fight Git.
                $content = rtrim($content, "\r\n") . "\n";
            }
            if (!is_file($absolute) || file_get_contents($absolute) !== $content) {
                echo "[export] {$type}: {$name} -> " . substr($absolute, strlen($root) + 1) . "\n";
                if (!$options['dry-run']) {
                    $dir = dirname($absolute);
                    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                        fwrite(STDERR, "sync-static: cannot create {$dir}\n");
                        $stats['errors']++;
                        continue;
                    }
                    if (file_put_contents($absolute, $content) === false) {
                        fwrite(STDERR, "sync-static: cannot write {$absolute}\n");
                        $stats['errors']++;
                        continue;
                    }
                }
                $stats['exported']++;
            } else {
                $stats['unchanged']++;
            }
        }
    }
} else {
    if (!is_dir($elementsRoot)) {
        fwrite(STDERR, "sync-static: elements path not found: {$elementsRoot}\n");
        exit(1);
    }

    foreach ($definitions as $type => $definition) {
        $directory = $elementsRoot . '/' . $type;
        if (!is_dir($directory)) {
            continue;
        }
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );
        foreach ($iterator as $fileInfo) {
            if (!$fileInfo->isFile()) {
                continue;
            }
            $absolute = str_replace('\\', '/', $fileInfo->getPathname());
            $basename = $fileInfo->getBasename();
            if (!preg_match($definition['pattern'], $basename)) {
                $stats['skipped']++;
                continue;
            }

            $name = preg_replace($definition['pattern'], '', $basename);
            $relative = ltrim(substr($absolute, strlen($root) + 1), '/');
            $meta = $manifest[$type][$name] ?? $manifest[$type][$relative] ?? [];
            if (isset($meta['name']) && is_string($meta['name']) && trim($meta['name']) !== '') {
                $name = trim($meta['name']);
                unset($meta['name']);
            }
            $category = (string)($meta['category'] ?? $deriveCategory($type, $relative));
            $categoryIdValue = $categoryId($category);

            $element = $modx->getObject($definition['class'], [$definition['nameField'] => $name]);
            if (!$element && $type === 'templates') {
                // Loosely match existing templates instead of creating duplicates:
                // names may differ only by case or underscores (PortfolioItem/portfolio_item).
                $normalize = static fn(string $value): string => preg_replace('/[^a-z0-9]+/', '', mb_strtolower($value)) ?? '';
                foreach ($modx->getCollection($definition['class']) as $candidate) {
                    if ($normalize((string)$candidate->get($definition['nameField'])) === $normalize($name)) {
                        $element = $candidate;
                        break;
                    }
                }
            }
            $isNew = !$element;
            if (!$element) {
                $element = $modx->newObject($definition['class']);
            }
            if ((string)$element->get($definition['nameField']) !== $name) {
                $element->set($definition['nameField'], $name);
            }

            $element->set('description', (string)($meta['description'] ?? $element->get('description') ?? ''));
            $element->set('category', $categoryIdValue);
            $element->set('static', 1);
            [$sourceId, $staticFile] = $resolveStaticFile($absolute);
            $element->set('source', $sourceId);
            $element->set('static_file', $staticFile);
            $element->set('content', (string)file_get_contents($absolute));

            $changes = $isNew ? 'create' : 'update';
            echo "[{$changes}] {$type}: {$name} -> {$staticFile}\n";
            if (!$saveElement($element, $type, $name, $options['dry-run'])) {
                $stats['errors']++;
                continue;
            }
            $isNew ? $stats['created']++ : $stats['updated']++;

            if ($type === 'plugins' && isset($meta['events']) && is_array($meta['events'])) {
                foreach ($meta['events'] as $event) {
                    $event = trim((string)$event);
                    if ($event === '') {
                        continue;
                    }
                    $pluginEvent = $modx->getObject(
                        \MODX\Revolution\modPluginEvent::class,
                        ['pluginid' => $element->get('id'), 'event' => $event]
                    );
                    if (!$pluginEvent) {
                        if ($options['dry-run']) {
                            echo "[dry-run] plugin event: {$name} -> {$event}\n";
                            continue;
                        }
                        $pluginEvent = $modx->newObject(\MODX\Revolution\modPluginEvent::class);
                        $pluginEvent->set('pluginid', $element->get('id'));
                        $pluginEvent->set('event', $event);
                        $pluginEvent->set('priority', 0);
                        $pluginEvent->set('propertyset', 0);
                        $pluginEvent->save();
                    }
                }
            }
        }
    }
}

if ($options['prune'] && !$options['export']) {
    if ($options['no-delete']) {
        echo "[prune] skipped: --no-delete\n";
    } else {
        $candidates = [];
        foreach ($definitions as $type => $definition) {
            foreach ($modx->getCollection($definition['class']) as $element) {
                if (!$element->get('static')) {
                    continue;
                }
                $sourceId = (int)$element->get('source');
                $staticFile = (string)$element->get('static_file');
                $absolute = '';
                if ($sourceId > 0) {
                    $source = $modx->getObject(\MODX\Revolution\Sources\modMediaSource::class, $sourceId);
                    if ($source) {
                        $source->initialize();
                        $absolute = rtrim(str_replace('\\', '/', $source->getBasePath()), '/')
                            . '/' . ltrim($staticFile, '/');
                    }
                } elseif ($staticFile !== '' && str_starts_with($staticFile, '/')) {
                    $absolute = $staticFile;
                }
                $absolute = str_replace('\\', '/', $absolute);
                if ($absolute === '' || !str_starts_with($absolute . '/', $elementsRoot . '/')) {
                    continue;
                }
                if (is_file($absolute)) {
                    continue;
                }

                $name = (string)$element->get($definition['nameField']);
                if ($type === 'templates') {
                    $used = $modx->getCount(\MODX\Revolution\modResource::class, [
                        'template' => $element->get('id'),
                        'deleted' => 0,
                    ]);
                    if ($used > 0) {
                        echo "[prune] skip template {$name}: {$used} resource(s) use it\n";
                        continue;
                    }
                }

                $candidates[] = [
                    'type' => $type,
                    'element' => $element,
                    'name' => $name,
                    'file' => ltrim(substr($absolute, strlen($root)), '/'),
                ];
            }
        }

        if ($candidates === []) {
            echo "[prune] nothing to delete\n";
        } else {
            echo "[prune] will delete:\n";
            foreach ($candidates as $candidate) {
                echo "  {$candidate['type']}: {$candidate['name']} ({$candidate['file']})\n";
            }

            if ($options['dry-run']) {
                echo "[prune] dry-run: nothing deleted\n";
            } else {
                if (!$options['yes']) {
                    $confirmed = starter_confirm('[prune] Continue? [y/N] ');
                    if ($confirmed === null) {
                        fwrite(STDERR, "sync-static: prune requires --yes in non-interactive mode\n");
                        exit(1);
                    }
                    if (!$confirmed) {
                        echo "[prune] cancelled\n";
                        exit(1);
                    }
                }

                foreach ($candidates as $candidate) {
                    $element = $candidate['element'];
                    if ($candidate['type'] === 'plugins') {
                        foreach ($modx->getCollection(\MODX\Revolution\modPluginEvent::class, [
                            'pluginid' => $element->get('id'),
                        ]) as $event) {
                            $event->remove();
                        }
                    }
                    if ($element->remove()) {
                        echo "[prune] deleted {$candidate['type']}: {$candidate['name']}\n";
                        $stats['deleted']++;
                    } else {
                        fwrite(STDERR, "sync-static: cannot delete {$candidate['type']}: {$candidate['name']}\n");
                        $stats['errors']++;
                    }
                }
            }
        }
    }
}

if ($options['clear-cache'] && !$options['dry-run'] && $modx->getCacheManager()) {
    $modx->cacheManager->refresh();
    echo "[sync-static] cache cleared\n";
}

printf(
    "[sync-static] done: created=%d updated=%d exported=%d unchanged=%d skipped=%d deleted=%d errors=%d%s\n",
    $stats['created'],
    $stats['updated'],
    $stats['exported'],
    $stats['unchanged'],
    $stats['skipped'],
    $stats['deleted'],
    $stats['errors'],
    $options['dry-run'] ? ' (dry-run)' : ''
);

exit($stats['errors'] > 0 ? 1 : 0);
