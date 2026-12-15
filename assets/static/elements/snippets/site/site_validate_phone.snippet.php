<?php
/**
 * FormIt custom validator: Russian phone number must be complete.
 *
 * Accepts mask format or digits; normalizes 8XXXXXXXXXX / XXXXXXXXXX to
 * 7XXXXXXXXXX. Returns true for a complete number or a Russian error message.
 *
 * 'customValidators' => 'site_validate_phone'
 * validate: phone:required:site_validate_phone
 */

$value = trim((string)$modx->getOption('value', $scriptProperties, ''));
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
    return 'Укажите номер телефона полностью в формате +7 (XXX) XXX-XX-XX.';
}

return true;
