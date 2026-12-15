<?php
/**
 * Normalize a list of recipient email addresses.
 *
 * Accepts comma/semicolon/whitespace separated addresses, trims them,
 * removes invalid/duplicates and returns a comma-separated list suitable
 * for FormIt's emailTo option.
 *
 * {'site_email_list' | snippet : ['value' => $_modx->config.form_email_to]}
 */

$value = trim((string)$modx->getOption('value', $scriptProperties, ''));
if ($value === '') {
    return '';
}

$parts = preg_split('/[\s,;]+/', $value);
$emails = [];
foreach ($parts as $part) {
    $email = trim((string)$part);
    if ($email === '') {
        continue;
    }
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $emails[] = $email;
    }
}

return implode(',', array_values(array_unique($emails)));
