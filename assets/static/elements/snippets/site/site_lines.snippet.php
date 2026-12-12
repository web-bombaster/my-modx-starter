<?php
/**
 * Turn a multi-line textarea value into <li> items.
 */

$text = (string)$modx->getOption('text', $scriptProperties, '');
$lines = preg_split('/\R/u', $text) ?: [];
$out = '';
foreach ($lines as $line) {
    $line = trim($line);
    if ($line === '') {
        continue;
    }
    $out .= '<li>' . htmlspecialchars($line, ENT_QUOTES, 'UTF-8') . '</li>';
}

return $out;
