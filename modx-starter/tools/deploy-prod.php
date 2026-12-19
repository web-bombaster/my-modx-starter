<?php
/**
 * Подготовка ручного (архивного) деплоя на прод.
 *
 * Обновляет .env на прод-значения, правит core/config/<key>.inc.php (учётные
 * данные БД опционально, фолбэк $http_host всегда), обеспечивает .htaccess,
 * опционально чистит локальный мусор, запускает site-bootstrap.php и patch-htaccess.php,
 * опционально меняет пароль администратора, исправляет права и запускает verify.php.
 *
 * Использование: php modx-starter/tools/deploy-prod.php --domain=example.com [опции]
 * См. modx-starter/docs/deploy.md §5.
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "deploy-prod: только для CLI\n");
    exit(1);
}

require_once __DIR__ . '/bootstrap/roots.php';
require_once __DIR__ . '/bootstrap/lib.php';

$opts = [
    'dry-run' => false,
    'yes' => false,
    'help' => false,
    'clean' => false,
    'force-https' => true,
    'no-smtp' => false,
    'skip-verify' => false,
    'domain' => null,
    'canonical-host' => null,
    'site-url' => null,
    'smtp-host' => null,
    'smtp-port' => null,
    'smtp-user' => null,
    'smtp-pass' => null,
    'smtp-secure' => null,
    'smtp-auth' => null,
    'smtp-autotls' => null,
    'emailsender' => null,
    'db-host' => null,
    'db-name' => null,
    'db-user' => null,
    'db-pass' => null,
    'admin-password' => null,
    'web-user' => null,
    'web-group' => null,
    'backup-dir' => null,
];

$boolFlags = [
    'dry-run' => true,
    'yes' => true,
    'help' => true,
    'clean' => true,
    'skip-verify' => true,
    'no-smtp' => true,
];

foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '-h' || $arg === '--help') {
        $opts['help'] = true;
        continue;
    }
    if ($arg === '--no-force-https') {
        $opts['force-https'] = false;
        continue;
    }
    if ($arg === '--force-https') {
        $opts['force-https'] = true;
        continue;
    }
    if ($arg === '--admin-password') {
        $opts['admin-password'] = '__ASK__';
        continue;
    }
    if ($arg === '--smtp-pass') {
        $opts['smtp-pass'] = '__ASK__';
        continue;
    }
    if ($arg === '--db-pass') {
        $opts['db-pass'] = '__ASK__';
        continue;
    }
    if (str_starts_with($arg, '--')) {
        $eq = strpos($arg, '=');
        if ($eq === false) {
            $name = substr($arg, 2);
            if (isset($boolFlags[$name])) {
                $opts[$name] = true;
                continue;
            }
            deploy_die("неизвестная опция: {$arg} (используйте --help)");
        }
        $name = substr($arg, 2, $eq - 2);
        $value = substr($arg, $eq + 1);
        if (!array_key_exists($name, $opts) || isset($boolFlags[$name])) {
            deploy_die("неизвестная опция: --{$name} (используйте --help)");
        }
        $opts[$name] = $value;
        continue;
    }
    deploy_die("неожиданный аргумент: {$arg} (используйте --help)");
}

if ($opts['help']) {
    deploy_print_help();
    exit(0);
}

/* -------------------------------------------------------------------------
 * Вспомогательные функции
 * ---------------------------------------------------------------------- */

function deploy_die(string $message, int $code = 1): void
{
    fwrite(STDERR, "[deploy-prod] ОШИБКА: {$message}\n");
    exit($code);
}

function deploy_log(string $message): void
{
    echo "[deploy-prod] {$message}\n";
}

function deploy_print_help(): void
{
    echo <<<'HELP'
Использование:
  php modx-starter/tools/deploy-prod.php --domain=example.com [опции]

Обязательное:
  --domain=HOST          Прод-домен (без схемы), например example.com
                         Для кириллических доменов/IDN (зона .рф и т.п.) —
                         только Punycode: xn--... (не кириллицей)
                         (если не указан и STDIN — это TTY, скрипт спросит)

Окружение:
  --canonical-host=HOST  CANONICAL_HOST (по умолчанию: совпадает с --domain;
                         для IDN — тоже только Punycode)
  --no-force-https       Установить FORCE_HTTPS=0 (по умолчанию: 1)
  --site-url=URL         Переопределить SITE_URL (по умолчанию: https://HOST/ или http://HOST/)
  --no-smtp              Не настраивать SMTP в .env (bootstrap отключает локальный MailHog)

SMTP (записывается в .env как MAIL_*):
  --smtp-host=HOST       SMTP-хост; включает прод-блок почты
  --smtp-port=PORT       Порт SMTP (по умолчанию: 587)
  --smtp-user=USER       Пользователь SMTP (по умолчанию: текущее значение из .env)
  --smtp-pass[=PASS]     Пароль SMTP; без значения запрашивается скрыто
  --smtp-auth=0|1        Аутентификация SMTP (по умолчанию: 1, если задан пользователь, иначе 0)
  --smtp-secure=tls|ssl  Режим защиты SMTP (по умолчанию: пусто)
  --smtp-autotls=0|1     SMTP autotls (по умолчанию: 0)
  --emailsender=EMAIL    Системная настройка emailsender

База данных (core/config/<MODX_CONFIG_KEY>.inc.php):
  --db-host=HOST         Сервер БД (используйте вместе с --db-name/--db-user/--db-pass)
  --db-name=NAME         Имя базы данных
  --db-user=USER         Пользователь БД
  --db-pass[=PASS]       Пароль БД; без значения запрашивается скрыто
                         Если не указан, учётные данные в конфиге остаются без изменений.

Прочее:
  --admin-password[=PASS] Сменить пароль пользователя admin после bootstrap
                         (без значения запрашивается скрыто)
  --clean                Удалить локальный мусор: кэши core/xpdo, кэш phtumb,
                         .git, .cache, .docker, .cursor, .idea, .vscode,
                         .gitignore, .detached-from-starter, AGENTS.md, README.md,
                         start-local.sh, verstka/, setup/, assets/image-cache/,
                         *.log; перенести dumps/*.sql из webroot в каталог резервных
                         копий и удалить dumps/; в modx-starter/ оставить только
                         .env.example, .htaccess и инструменты деплоя/проверки
  --yes                  Не запрашивать подтверждения (обязательно для --clean в неинтерактивном режиме)
  --backup-dir=DIR       Каталог резервных копий вне корня проекта
                         (по умолчанию: <parent>/<project>-backup-<timestamp>)
  --web-user=USER        chown -R USER[:GROUP] для корня проекта (требует root);
                         иначе запускайте скрипт от пользователя веб-сервера
  --web-group=GROUP      Группа для --web-user
  --skip-verify          Не запускать verify.php в конце
  --dry-run              Показать действия без изменения файлов/БД
  --help, -h             Показать эту справку

Полный чек-лист см. в modx-starter/docs/deploy.md §5.
HELP;
    echo "\n";
}

function deploy_is_tty(): bool
{
    return function_exists('posix_isatty') && posix_isatty(STDIN);
}

function deploy_prompt(string $label): string
{
    echo $label;
    $value = fgets(STDIN);
    return $value === false ? '' : trim($value);
}

function deploy_prompt_hidden(string $label): string
{
    if (!deploy_is_tty()) {
        deploy_die("нельзя запросить секрет: STDIN не является TTY; передайте значение явно");
    }
    $stty = trim((string)shell_exec('stty -g 2>/dev/null'));
    shell_exec('stty -echo');
    echo $label;
    $value = fgets(STDIN);
    shell_exec('stty ' . escapeshellarg($stty !== '' ? $stty : 'echo'));
    echo "\n";
    return $value === false ? '' : trim($value);
}

function deploy_confirm(string $question, bool $assumeYes): bool
{
    if ($assumeYes) {
        return true;
    }
    if (!deploy_is_tty()) {
        fwrite(STDERR, "[deploy-prod] отказ без --yes (неинтерактивный режим): {$question}\n");
        return false;
    }
    echo $question . ' [y/N]: ';
    $answer = trim((string)fgets(STDIN));
    return in_array(strtolower($answer), ['y', 'yes', 'д', 'да'], true);
}

function deploy_normalize_host(string $value): string
{
    $value = trim($value);
    $value = (string)preg_replace('~^https?://~i', '', $value);
    $value = rtrim($value, '/');
    if (($slash = strpos($value, '/')) !== false) {
        $value = substr($value, 0, $slash);
    }
    return $value;
}

function deploy_php_quote(string $value): string
{
    return "'" . str_replace(['\\', "'"], ['\\\\', "\\'"], $value) . "'";
}

function deploy_env_format(string $value): string
{
    if ($value === '') {
        return '';
    }
    if (preg_match('~^[A-Za-z0-9_./:@+,=-]+$~', $value)) {
        return $value;
    }
    if (!str_contains($value, "'") && !str_contains($value, "\n") && !str_contains($value, "\r")) {
        return "'" . $value . "'";
    }
    return '"' . str_replace(['\\', '"', '$', '`'], ['\\\\', '\\"', '\\$', '\\`'], $value) . '"';
}

function deploy_env_set(string $content, string $key, string $value): string
{
    $lines = preg_split('/\r\n|\n|\r/', $content) ?: [];
    $formatted = deploy_env_format($value);
    $found = false;
    foreach ($lines as $i => $line) {
        if (preg_match('/^(\s*(?:export\s+)?' . preg_quote($key, '/') . '\s*=\s*).*$/', $line, $m)) {
            $lines[$i] = $m[1] . $formatted;
            $found = true;
        }
    }
    if (!$found) {
        while ($lines && end($lines) === '') {
            array_pop($lines);
        }
        $lines[] = $key . '=' . $formatted;
    }
    return implode("\n", $lines) . "\n";
}

function deploy_ensure_backup_dir(string $backupDir, string $root, bool $dryRun): void
{
    $rootNorm = rtrim(str_replace('\\', '/', $root), '/') . '/';
    $backupNorm = rtrim(str_replace('\\', '/', $backupDir), '/') . '/';
    if (str_starts_with($backupNorm, $rootNorm)) {
        deploy_die("каталог резервных копий должен быть вне корня проекта (там .env и учётные данные конфига): {$backupDir}");
    }
    if ($dryRun || is_dir($backupDir)) {
        return;
    }
    if (!mkdir($backupDir, 0700, true) && !is_dir($backupDir)) {
        deploy_die("не удалось создать каталог резервных копий: {$backupDir}");
    }
}

function deploy_backup_file(string $path, string $backupDir, string $root, bool $dryRun): void
{
    if (!is_file($path)) {
        return;
    }
    deploy_ensure_backup_dir($backupDir, $root, $dryRun);
    $rel = ltrim(str_replace('\\', '/', substr($path, strlen($root))), '/');
    $dest = rtrim($backupDir, '/') . '/' . $rel;
    if ($dryRun) {
        echo "[dry-run] резервная копия {$rel} -> {$dest}\n";
        return;
    }
    $dir = dirname($dest);
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        deploy_die("не удалось создать подкаталог резервных копий: {$dir}");
    }
    if (!copy($path, $dest)) {
        deploy_die("не удалось сохранить резервную копию {$rel} в {$dest}");
    }
    @chmod($dest, 0600);
    deploy_log("резервная копия: {$rel} -> {$dest}");
}

function deploy_set_php_var(string $content, string $var, string $value, int $limit = 1): array
{
    $pattern = '/\$' . preg_quote($var, '/') . '\s*=\s*\'[^\']*\';/';
    $count = 0;
    $new = preg_replace_callback(
        $pattern,
        static fn() => '$' . $var . ' = ' . deploy_php_quote($value) . ';',
        $content,
        $limit,
        $count
    );
    return [$new ?? $content, $count];
}

function deploy_lint_php(string $source): bool
{
    $tmp = tempnam(sys_get_temp_dir(), 'deploy-prod-');
    if ($tmp === false) {
        return false;
    }
    file_put_contents($tmp, $source);
    $output = [];
    $code = 0;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($tmp) . ' 2>&1', $output, $code);
    @unlink($tmp);
    if ($code !== 0) {
        fwrite(STDERR, implode("\n", $output) . "\n");
        return false;
    }
    return true;
}

function deploy_run_php(string $root, string $script, array $args = [], bool $dryRun = false, ?array $env = null): int
{
    $cmd = array_merge([PHP_BINARY, $script], $args);
    if ($dryRun) {
        echo '[dry-run] ' . implode(' ', array_map('escapeshellarg', $cmd)) . "\n";
        return 0;
    }
    $proc = proc_open($cmd, [0 => STDIN, 1 => STDOUT, 2 => STDERR], $pipes, $root, $env);
    if (!is_resource($proc)) {
        fwrite(STDERR, "[deploy-prod] не удалось запустить: {$script}\n");
        return 1;
    }
    return proc_close($proc);
}

function deploy_run_php_code(string $root, string $code, array $env, bool $dryRun = false): int
{
    if ($dryRun) {
        echo "[dry-run] php -r <встроенный код>\n";
        return 0;
    }
    $proc = proc_open([PHP_BINARY, '-r', $code], [0 => STDIN, 1 => STDOUT, 2 => STDERR], $pipes, $root, $env);
    if (!is_resource($proc)) {
        fwrite(STDERR, "[deploy-prod] не удалось запустить inline php\n");
        return 1;
    }
    return proc_close($proc);
}

function deploy_remove_path(string $path, string $root, bool $dryRun): void
{
    if (!file_exists($path) && !is_link($path)) {
        return;
    }
    $rel = ltrim(str_replace('\\', '/', substr($path, strlen($root))), '/');
    if (is_link($path) || is_file($path)) {
        if ($dryRun) {
            echo "[dry-run] удалить {$rel}\n";
        } elseif (!@unlink($path)) {
            deploy_die("не удалось удалить {$path}");
        }
        return;
    }
    if ($dryRun) {
        echo "[dry-run] удалить каталог {$rel}\n";
        return;
    }
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($items as $item) {
        $itemPath = $item->getPathname();
        if ($item->isLink() || $item->isFile()) {
            if (!@unlink($itemPath)) {
                deploy_die("не удалось удалить {$itemPath}");
            }
        } elseif (!@rmdir($itemPath)) {
            deploy_die("не удалось удалить каталог {$itemPath}");
        }
    }
    if (!@rmdir($path)) {
        deploy_die("не удалось удалить каталог {$path}");
    }
}

function deploy_clear_dir(string $dir, string $root, bool $dryRun): void
{
    if (!is_dir($dir)) {
        return;
    }
    $rel = ltrim(str_replace('\\', '/', substr($dir, strlen($root))), '/');
    if ($dryRun) {
        echo "[dry-run] очистить {$rel}/\n";
        return;
    }
    foreach (scandir($dir) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        deploy_remove_path($dir . '/' . $entry, $root, false);
    }
    deploy_log("очищено: {$rel}/");
}

function deploy_chmod_tree(string $path, int $dirMode, int $fileMode, bool $dryRun): void
{
    if (is_link($path)) {
        return;
    }
    if (is_file($path)) {
        if (!$dryRun) {
            @chmod($path, $fileMode);
        }
        return;
    }
    if (!is_dir($path)) {
        return;
    }
    if (!$dryRun) {
        @chmod($path, $dirMode);
    }
    foreach (scandir($path) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        deploy_chmod_tree($path . '/' . $entry, $dirMode, $fileMode, $dryRun);
    }
}

function deploy_cleanup(string $root, string $backupDir, bool $dryRun, bool $assumeYes): void
{
    $clearDirs = ['core/cache', 'core/xpdo/cache', 'assets/components/phpthumbof/cache', 'assets/cache_image'];
    $removeTrees = [
        '.git', '.gitignore', '.gitattributes', '.cursor', '.idea', '.vscode',
        '.cache', '.docker', '.detached-from-starter',
        'verstka', 'setup', 'node_modules', 'assets/image-cache', 'dumps',
        'AGENTS.md', 'README.md', 'start-local.sh',
    ];
    // modx-starter/: на проде оставляем только .env.example, .htaccess и то,
    // что нужно deploy-prod.php / site-bootstrap.php / verify.php/verify.sh.
    $keepStarter = ['.env.example', '.htaccess', 'tools'];
    $keepTools = [
        'bootstrap', 'lib.sh', 'deploy-prod.php', 'site-bootstrap.php',
        'patch-htaccess.php', 'verify.php', 'verify.sh',
        'verify-manifest.php', 'verify-php-lint.php',
    ];
    $starterDir = $root . '/modx-starter';
    if (is_dir($starterDir)) {
        foreach (scandir($starterDir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            if (!in_array($entry, $keepStarter, true)) {
                $removeTrees[] = 'modx-starter/' . $entry;
            }
        }
        $toolsDir = $starterDir . '/tools';
        if (is_dir($toolsDir)) {
            foreach (scandir($toolsDir) ?: [] as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }
                if (!in_array($entry, $keepTools, true)) {
                    $removeTrees[] = 'modx-starter/tools/' . $entry;
                }
            }
        }
    }
    $removeTrees[] = 'modx-starter/tools/bootstrap/integration.example.php';
    $removeTrees = array_values(array_unique($removeTrees));
    $dumpFiles = array_merge(
        glob($root . '/dumps/*.sql') ?: [],
        glob($root . '/dumps/*.sql.partial') ?: []
    );
    $rootLogs = glob($root . '/*.log') ?: [];

    $present = [];
    foreach ($clearDirs as $rel) {
        if (is_dir($root . '/' . $rel)) {
            $present[] = "очистить {$rel}/";
        }
    }
    foreach ($removeTrees as $rel) {
        if (file_exists($root . '/' . $rel) || is_link($root . '/' . $rel)) {
            $present[] = "удалить {$rel}";
        }
    }
    foreach ($rootLogs as $log) {
        $present[] = 'удалить ' . basename($log);
    }
    if ($dumpFiles) {
        $present[] = 'перенести файлов дампов: ' . count($dumpFiles) . ' в ' . rtrim($backupDir, '/') . '/dumps/';
    }

    if (!$present) {
        deploy_log('очистка: нечего удалять');
        return;
    }

    echo "[deploy-prod] план очистки:\n  - " . implode("\n  - ", $present) . "\n";
    if (!deploy_confirm('Выполнить очистку?', $assumeYes)) {
        deploy_log('очистка пропущена');
        return;
    }

    if ($dumpFiles) {
        deploy_ensure_backup_dir($backupDir, $root, $dryRun);
        if ($dryRun) {
            echo "[dry-run] перенести дампы -> {$backupDir}/dumps/\n";
        } else {
            $dumpsTarget = rtrim($backupDir, '/') . '/dumps';
            if (!is_dir($dumpsTarget) && !mkdir($dumpsTarget, 0700, true) && !is_dir($dumpsTarget)) {
                deploy_die("не удалось создать {$dumpsTarget}");
            }
            foreach ($dumpFiles as $file) {
                $dest = $dumpsTarget . '/' . basename($file);
                if (!@rename($file, $dest)) {
                    if (!copy($file, $dest)) {
                        deploy_die("не удалось перенести дамп {$file}");
                    }
                    @unlink($file);
                }
                @chmod($dest, 0600);
                deploy_log('дамп перенесён: ' . basename($file) . ' -> ' . $dest);
            }
        }
    }
    foreach ($clearDirs as $rel) {
        deploy_clear_dir($root . '/' . $rel, $root, $dryRun);
    }
    foreach ($removeTrees as $rel) {
        deploy_remove_path($root . '/' . $rel, $root, $dryRun);
    }
    foreach ($rootLogs as $log) {
        deploy_remove_path($log, $root, $dryRun);
    }
}

/* -------------------------------------------------------------------------
 * Основная часть
 * ---------------------------------------------------------------------- */

$root = rtrim($root, '/');
$starterRoot = rtrim($starterRoot, '/');
$envFile = $root . '/.env';
$exampleFile = $starterRoot . '/.env.example';

// Домен
if ($opts['domain'] === null) {
    if (deploy_is_tty()) {
        $opts['domain'] = deploy_prompt('Прод-домен (например example.com): ');
    } else {
        deploy_die('требуется --domain=example.com (или запустите интерактивно)');
    }
}
$httpHost = deploy_normalize_host((string)$opts['domain']);
if ($httpHost === '' || !preg_match('/^[A-Za-z0-9.-]+(?::\d+)?$/', $httpHost)) {
    deploy_die("некорректный --domain: {$opts['domain']} (домен без схемы; для кириллических доменов/IDN используйте Punycode xn--..., не кириллицу)");
}
$canonicalHost = $opts['canonical-host'] !== null
    ? deploy_normalize_host((string)$opts['canonical-host'])
    : $httpHost;
if ($canonicalHost === '') {
    $canonicalHost = $httpHost;
}
$forceHttps = (bool)$opts['force-https'];
$scheme = $forceHttps ? 'https' : 'http';
$siteUrl = $opts['site-url'] !== null
    ? trim((string)$opts['site-url'])
    : $scheme . '://' . $httpHost . '/';
if ($siteUrl !== '' && !str_ends_with($siteUrl, '/')) {
    $siteUrl .= '/';
}

// Каталог резервных копий
$backupDir = $opts['backup-dir'] !== null
    ? rtrim((string)$opts['backup-dir'], '/')
    : dirname($root) . '/' . basename($root) . '-backup-' . date('Ymd-His');
deploy_ensure_backup_dir($backupDir, $root, (bool)$opts['dry-run']);

// Файл конфигурации
$existingEnv = is_file($envFile)
    ? starter_load_env($envFile)
    : (is_file($exampleFile) ? starter_load_env($exampleFile) : []);
$configKey = $existingEnv['MODX_CONFIG_KEY'] ?? 'config';
$configFile = $root . '/core/config/' . $configKey . '.inc.php';
if (!is_file($configFile)) {
    deploy_die("конфиг MODX не найден: {$configFile} (MODX установлен / конфиг скопирован?)");
}

// Подготовка .env
if (is_file($envFile)) {
    $envContent = file_get_contents($envFile);
    if ($envContent === false) {
        deploy_die("не удалось прочитать {$envFile}");
    }
} elseif (is_file($exampleFile)) {
    $envContent = file_get_contents($exampleFile);
    if ($envContent === false) {
        deploy_die("не удалось прочитать {$exampleFile}");
    }
    deploy_log('создание .env из modx-starter/.env.example');
} else {
    $envContent = '';
    deploy_log('создание пустого .env');
}

$envUpdates = [
    'APP_ENV' => 'prod',
    'FORCE_HTTPS' => $forceHttps ? '1' : '0',
    'CANONICAL_HOST' => $canonicalHost,
    'HTTP_HOST' => $httpHost,
    'SITE_URL' => $siteUrl,
];

$smtpConfigured = ($existingEnv['MAIL_SMTP_HOSTS'] ?? '') !== '';
if ($opts['no-smtp']) {
    if ($opts['smtp-host'] !== null) {
        deploy_die('--no-smtp конфликтует с --smtp-host');
    }
    $envUpdates['MAIL_SMTP_HOSTS'] = '';
    $smtpConfigured = false;
} elseif ($opts['smtp-host'] !== null) {
    $smtpHost = trim((string)$opts['smtp-host']);
    if ($smtpHost === '') {
        deploy_die('--smtp-host не должен быть пустым');
    }
    $smtpUser = $opts['smtp-user'] !== null
        ? (string)$opts['smtp-user']
        : (string)($existingEnv['MAIL_SMTP_USER'] ?? '');
    $smtpPass = $opts['smtp-pass'];
    if ($smtpPass === '__ASK__') {
        $smtpPass = deploy_prompt_hidden('Пароль SMTP: ');
    } elseif ($smtpPass === null) {
        if ($smtpUser !== '' && deploy_is_tty()) {
            $smtpPass = deploy_prompt_hidden('Пароль SMTP (оставьте пустым, чтобы пропустить): ');
        } else {
            $smtpPass = '';
        }
    }
    $smtpPort = $opts['smtp-port'] !== null ? (string)$opts['smtp-port'] : '587';
    $smtpAuth = $opts['smtp-auth'] !== null ? (string)$opts['smtp-auth'] : ($smtpUser !== '' ? '1' : '0');
    $smtpSecure = $opts['smtp-secure'] !== null ? (string)$opts['smtp-secure'] : '';
    $smtpAutotls = $opts['smtp-autotls'] !== null ? (string)$opts['smtp-autotls'] : '0';
    $envUpdates = array_merge($envUpdates, [
        'MAIL_USE_SMTP' => '1',
        'MAIL_SMTP_HOSTS' => $smtpHost,
        'MAIL_SMTP_PORT' => $smtpPort,
        'MAIL_SMTP_AUTH' => $smtpAuth,
        'MAIL_SMTP_USER' => $smtpUser,
        'MAIL_SMTP_PASS' => (string)$smtpPass,
        'MAIL_SMTP_SECURE' => $smtpSecure,
        'MAIL_SMTP_AUTOTLS' => $smtpAutotls,
    ]);
    $smtpConfigured = true;
} elseif ($opts['smtp-pass'] !== null) {
    deploy_die('--smtp-pass требует --smtp-host');
}
if ($opts['emailsender'] !== null) {
    $envUpdates['EMAILSENDER'] = trim((string)$opts['emailsender']);
}
if (($existingEnv['ADMIN_PASSWORD'] ?? '') === 'admin123') {
    $envUpdates['ADMIN_PASSWORD'] = '';
}

foreach ($envUpdates as $key => $value) {
    $envContent = deploy_env_set($envContent, $key, $value);
}

// Изменения конфига: учётные данные БД (опционально) + фолбэк $http_host
$dbFlags = ['db-host' => 'database_server', 'db-name' => 'dbase', 'db-user' => 'database_user', 'db-pass' => 'database_password'];
$dbProvided = array_filter($dbFlags, static fn($k) => $opts[$k] !== null, ARRAY_FILTER_USE_KEY);
if ($dbProvided && count($dbProvided) !== count($dbFlags)) {
    deploy_die('укажите все --db-host/--db-name/--db-user/--db-pass или ни одного из них');
}
if ($dbProvided && $opts['db-pass'] === '__ASK__') {
    $opts['db-pass'] = deploy_prompt_hidden('Пароль БД: ');
}
$configOriginal = file_get_contents($configFile);
if ($configOriginal === false) {
    deploy_die("не удалось прочитать {$configFile}");
}
$configNew = $configOriginal;
if ($dbProvided) {
    $dbHost = (string)$opts['db-host'];
    $dbName = (string)$opts['db-name'];
    $dbUser = (string)$opts['db-user'];
    $dbPass = (string)$opts['db-pass'];
    $dbFields = [
        'database_server' => $dbHost,
        'dbase' => $dbName,
        'database_user' => $dbUser,
        'database_password' => $dbPass,
        'database_dsn' => "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
    ];
    foreach ($dbFields as $var => $value) {
        [$configNew, $count] = deploy_set_php_var($configNew, $var, $value, 1);
        if ($count < 1) {
            deploy_die("не удалось найти \${$var} в {$configFile}");
        }
    }
}
$hostCount = 0;
$configNew = preg_replace_callback(
    '/^(\s*\$http_host\s*=\s*array_key_exists\([^\n]*?\?\s*parse_url\([^\n]*?\)\s*:\s*)\'[^\']*\';/m',
    static function (array $m) use ($httpHost, &$hostCount): string {
        $hostCount++;
        return $m[1] . deploy_php_quote($httpHost) . ';';
    },
    $configNew
) ?? $configNew;
[$configNew, $cliHostCount] = deploy_set_php_var($configNew, 'http_host', $httpHost, -1);
$hostCount += $cliHostCount;
if ($hostCount < 1) {
    deploy_die("не удалось найти литерал \$http_host в {$configFile}");
}
if (!deploy_lint_php($configNew)) {
    deploy_die("исправленный конфиг не прошёл php -l, ничего не записано");
}
$configChanged = $configNew !== $configOriginal;

// Применить .env и файл конфига
if ($opts['dry-run']) {
    echo "[dry-run] обновить .env: " . implode(', ', array_keys($envUpdates)) . "\n";
    if ($configChanged) {
        echo "[dry-run] исправить {$configFile} (" . ($dbProvided ? 'учётные данные БД + ' : '') . "\$http_host x{$hostCount})\n";
    } else {
        echo "[dry-run] {$configFile} уже соответствует\n";
    }
} else {
    if (is_file($envFile)) {
        deploy_backup_file($envFile, $backupDir, $root, false);
    }
    if (file_put_contents($envFile, $envContent) === false) {
        deploy_die("не удалось записать {$envFile}");
    }
    @chmod($envFile, 0600);
    deploy_log(".env обновлён: APP_ENV=prod, domain={$httpHost}, site_url={$siteUrl}");

    if ($configChanged) {
        deploy_backup_file($configFile, $backupDir, $root, false);
        if (file_put_contents($configFile, $configNew) === false) {
            deploy_die("не удалось записать {$configFile}");
        }
        @chmod($configFile, 0600);
        deploy_log("конфиг исправлен: {$configFile}" . ($dbProvided ? ' (учётные данные БД + $http_host)' : ' ($http_host)'));
    } else {
        deploy_log("конфиг уже соответствует: {$configFile}");
    }
}

// .htaccess + patch-htaccess
$htaccess = $root . '/.htaccess';
$htSource = $root . '/ht.access';
if (!is_file($htaccess)) {
    if (!is_file($htSource)) {
        deploy_die("не найден ни .htaccess, ни ht.access в {$root}");
    }
    if ($opts['dry-run']) {
        echo "[dry-run] скопировать ht.access -> .htaccess\n";
    } else {
        if (!copy($htSource, $htaccess)) {
            deploy_die('не удалось скопировать ht.access в .htaccess');
        }
        deploy_log('создан .htaccess из ht.access');
    }
}
deploy_backup_file($htaccess, $backupDir, $root, (bool)$opts['dry-run']);
deploy_backup_file($htSource, $backupDir, $root, (bool)$opts['dry-run']);
$patchCode = deploy_run_php(
    $root,
    $starterRoot . '/tools/patch-htaccess.php',
    $opts['dry-run'] ? ['--dry-run'] : [],
    (bool)$opts['dry-run']
);
if ($patchCode !== 0) {
    deploy_die("patch-htaccess.php завершился с ошибкой (код выхода {$patchCode})");
}

// Очистка (опционально, деструктивно)
if ($opts['clean']) {
    deploy_cleanup($root, $backupDir, (bool)$opts['dry-run'], (bool)$opts['yes']);
} else {
    deploy_log('очистка пропущена (передайте --clean, чтобы удалить локальные .git/кэши и т.п.)');
}

// Bootstrap: применяет site_url/http_host/mail/app_env/Fenom к БД и очищает кэш
if ($opts['dry-run']) {
    deploy_run_php($root, $starterRoot . '/tools/site-bootstrap.php', [], true);
} else {
    deploy_log('запуск site-bootstrap.php');
    $bootCode = deploy_run_php($root, $starterRoot . '/tools/site-bootstrap.php');
    if ($bootCode !== 0) {
        deploy_die("site-bootstrap.php завершился с ошибкой (код выхода {$bootCode}); проверьте учётные данные БД в {$configFile}");
    }
}

// Пароль администратора (опционально)
$adminPassword = $opts['admin-password'];
if ($adminPassword === '__ASK__') {
    $adminPassword = deploy_prompt_hidden('Новый пароль администратора: ');
    if ($adminPassword === '') {
        deploy_die('пустой пароль администратора');
    }
}
if ($adminPassword !== null && $adminPassword !== '') {
    $code = <<<'PHP'
define('MODX_API_MODE', true);
require getenv('DEPLOY_ROOT') . '/index.php';
if (!isset($modx) || !($modx instanceof \MODX\Revolution\modX)) {
    fwrite(STDERR, "не удалось инициализировать MODX\n");
    exit(1);
}
$modx->initialize('mgr');
$username = getenv('DEPLOY_ADMIN_USER') ?: 'admin';
$user = $modx->getObject(\MODX\Revolution\modUser::class, ['username' => $username]);
if (!$user) {
    fwrite(STDERR, "пользователь admin не найден: {$username}\n");
    exit(1);
}
$user->set('password', getenv('DEPLOY_ADMIN_PASSWORD'));
if (!$user->save()) {
    fwrite(STDERR, "не удалось сохранить пароль администратора\n");
    exit(1);
}
echo "[deploy-prod] пароль администратора обновлён для {$username}\n";
PHP;
    $env = getenv();
    if (!is_array($env)) {
        $env = [];
    }
    $env['DEPLOY_ROOT'] = $root;
    $env['DEPLOY_ADMIN_USER'] = 'admin';
    $env['DEPLOY_ADMIN_PASSWORD'] = $adminPassword;
    if (deploy_run_php_code($root, $code, $env, (bool)$opts['dry-run']) !== 0) {
        deploy_die('не удалось обновить пароль администратора');
    }
}

// Права: chmod для доступных на запись каталогов/файлов; chown опционально
$writableDirs = ['core/cache', 'assets/resourcefiles', 'assets/components/phpthumbof/cache', 'assets/image-cache'];
foreach ($writableDirs as $rel) {
    $dir = $root . '/' . $rel;
    if (!is_dir($dir)) {
        continue;
    }
    if ($opts['dry-run']) {
        echo "[dry-run] chmod -R 0775/0664 {$rel}\n";
    } else {
        deploy_chmod_tree($dir, 0775, 0664, false);
    }
}
if ($opts['dry-run']) {
    echo "[dry-run] chmod 0600 .env и core/config/{$configKey}.inc.php\n";
} else {
    @chmod($envFile, 0600);
    @chmod($configFile, 0600);
    deploy_log('права: каталоги кэша/ресурсов 0775/0664, .env и конфиг 0600');
}

// Проверка
$exitCode = 0;
if ($opts['skip-verify']) {
    deploy_log('проверка пропущена (--skip-verify)');
} elseif ($opts['dry-run']) {
    deploy_run_php($root, $starterRoot . '/tools/verify.php', [], true);
} else {
    deploy_log('запуск verify.php');
    $verifyCode = deploy_run_php($root, $starterRoot . '/tools/verify.php');
    if ($verifyCode !== 0) {
        fwrite(STDERR, "[deploy-prod] verify.php сообщил об ошибках (код выхода {$verifyCode})\n");
        $exitCode = 1;
    } else {
        deploy_log('verify.php OK');
    }
}

// chown после проверки (verify может создавать логи/кэш от текущего пользователя)
if ($opts['web-user'] !== null) {
    $owner = (string)$opts['web-user'] . ($opts['web-group'] !== null ? ':' . $opts['web-group'] : '');
    $isRoot = function_exists('posix_geteuid') && posix_geteuid() === 0;
    if (!$isRoot) {
        fwrite(STDERR, "[deploy-prod] ВНИМАНИЕ: --web-user требует root; chown пропущен (запустите от пользователя веб-сервера или через sudo)\n");
    } elseif ($opts['dry-run']) {
        echo "[dry-run] chown -R {$owner} {$root}\n";
    } else {
        $proc = proc_open(['chown', '-R', $owner, $root], [0 => STDIN, 1 => STDOUT, 2 => STDERR], $pipes, $root);
        if (!is_resource($proc) || proc_close($proc) !== 0) {
            deploy_die("chown -R {$owner} завершился с ошибкой");
        }
        deploy_log("владелец установлен: {$owner}");
    }
} elseif (function_exists('posix_geteuid') && posix_geteuid() === 0 && !$opts['dry-run']) {
    fwrite(STDERR, "[deploy-prod] ВНИМАНИЕ: скрипт запущен от root; укажите --web-user=<веб-пользователь>, иначе созданные CLI файлы могут принадлежать root\n");
}

// Итоговые напоминания
$envNow = $opts['dry-run']
    ? array_merge($existingEnv, $envUpdates)
    : starter_load_env($envFile);
if (($envNow['ADMIN_PASSWORD'] ?? '') === 'admin123') {
    fwrite(STDERR, "[deploy-prod] ВНИМАНИЕ: в .env всё ещё ADMIN_PASSWORD=admin123 (переменная только для установщика); смените пароль администратора в админке или передайте --admin-password\n");
}
if (($envNow['MYSQL_HOST'] ?? '') === 'db') {
    deploy_log('примечание: MYSQL_HOST=db в .env используется только Deploy Local/Docker; для работы MODX безвредно');
}
if (!$smtpConfigured) {
    fwrite(STDERR, "[deploy-prod] ВНИМАНИЕ: MAIL_SMTP_HOSTS не задан: bootstrap отключил локальный MailHog (mail_use_smtp=0).\n"
        . "               Настройте MAIL_SMTP_* в .env и перезапустите site-bootstrap.php или задайте почту в системных настройках.\n");
}
echo "[deploy-prod] " . ($opts['dry-run'] ? 'dry-run завершён' : 'готово') . "\n";
if (!$opts['dry-run']) {
    echo "[deploy-prod] Следующие шаги:\n";
    echo "  - HTTP-проверки: VERIFY_SKIP_GIT=1 ./modx-starter/tools/verify.sh\n";
    echo "  - Проверьте админку, отправку форм, robots.txt/sitemap.xml, доступ к /core/ и /dumps/\n";
    if (is_dir($backupDir)) {
        echo "  - Резервные копии (вне webroot): {$backupDir}\n";
    }
    echo "  - Оставшийся чек-лист см. в modx-starter/docs/deploy.md §6, §8\n";
}
exit($exitCode);
