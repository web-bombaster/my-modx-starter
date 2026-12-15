<?php
/**
 * Current year for the footer.
 *
 * {'site_year' | snippet}
 * {'site_year' | snippet : ['text' => $legal]} — заменяет {year} в тексте на текущий год.
 */

$year = date('Y');
$text = (string)$modx->getOption('text', $scriptProperties, '');
if ($text !== '') {
    return str_replace('{year}', $year, $text);
}

return $year;
