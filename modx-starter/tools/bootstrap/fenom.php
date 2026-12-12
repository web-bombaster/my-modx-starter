<?php
/**
 * Fenom settings (docs/decisions/tz.md §7.5).
 * Skeleton stage 3: applied by site-bootstrap.php.
 */

require_once __DIR__ . '/lib.php';

$prod = starter_env('APP_ENV', 'local') === 'prod';

return [
    'pdotools_fenom_parser' => '1',
    'pdotools_fenom_default' => '1',
    'pdotools_fenom_php' => '0',
    'pdotools_fenom_modx' => '0',
    'pdotools_fenom_cache' => $prod ? '1' : '0',
    'pdotools_fenom_save_on_errors' => $prod ? '0' : '1',
    'pdotools_fenom_options' => '{"auto_escape":false}',
];
