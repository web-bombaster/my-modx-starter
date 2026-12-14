<?php
/**
 * Format a resource date (publishedon / pub_date) for output.
 *
 * {'site_date' | snippet : ['date' => $publishedon, 'format' => 'long']}
 * Formats: long — «3 августа 2022», iso — «2022-08-03», short — «03.08.2022»,
 * datetime — «03.08.2022 12:00».
 */

$value = $modx->getOption('date', $scriptProperties, 0);
$format = trim((string)$modx->getOption('format', $scriptProperties, 'long'));

if ($value === '' || $value === null || $value === 0 || $value === '0') {
    return '';
}
if (!is_numeric($value)) {
    $timestamp = strtotime((string)$value);
    if ($timestamp === false) {
        return '';
    }
} else {
    $timestamp = (int)$value;
}

if ($format === 'iso') {
    return date('Y-m-d', $timestamp);
}
if ($format === 'short') {
    return date('d.m.Y', $timestamp);
}
if ($format === 'datetime') {
    return date('d.m.Y H:i', $timestamp);
}

$months = [
    1 => 'января',
    2 => 'февраля',
    3 => 'марта',
    4 => 'апреля',
    5 => 'мая',
    6 => 'июня',
    7 => 'июля',
    8 => 'августа',
    9 => 'сентября',
    10 => 'октября',
    11 => 'ноября',
    12 => 'декабря',
];

return date('j', $timestamp) . ' ' . $months[(int)date('n', $timestamp)] . ' ' . date('Y', $timestamp);
