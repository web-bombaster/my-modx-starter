<?php
/**
 * Format a Russian phone number as +7 (XXX) XXX-XX-XX.
 * Returns the original value when it is not a complete Russian number.
 *
 * {'site_format_phone' | snippet : ['value' => $phone]}
 */

$value = trim((string)$modx->getOption('value', $scriptProperties, ''));
if ($value === '') {
    return '';
}
$digits = preg_replace('/\D+/', '', $value);
$length = strlen($digits);
if ($length === 11) {
    if ($digits[0] === '8') {
        $digits = '7' . substr($digits, 1);
    }
} elseif ($length === 10 && $digits[0] !== '7' && $digits[0] !== '8') {
    $digits = '7' . $digits;
}
if (strlen($digits) !== 11 || $digits[0] !== '7') {
    return $value;
}
return '+7 (' . substr($digits, 1, 3) . ') ' . substr($digits, 4, 3) . '-' . substr($digits, 7, 2) . '-' . substr($digits, 9, 2);
