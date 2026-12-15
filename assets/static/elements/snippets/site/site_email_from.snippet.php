<?php
/**
 * Effective sender email (From) for site messages.
 *
 * Uses the form_email_from setting (site settings TV) when set; otherwise
 * generates info@<site domain> from site_url / http_host. Cyrillic (IDN)
 * domains are converted to punycode so the address is usable in mail headers.
 *
 * {'site_email_from' | snippet}
 */

$toAsciiDomain = static function (string $domain): string {
    $domain = trim($domain);
    if ($domain === '') {
        return '';
    }
    if (function_exists('idn_to_ascii')) {
        $ascii = idn_to_ascii($domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
        if (is_string($ascii) && $ascii !== '') {
            return $ascii;
        }
    }
    return strtolower($domain);
};

$configured = trim((string)$modx->getOption(
    'form_email_from',
    $scriptProperties,
    $modx->getOption('form_email_from', null, '')
));

if ($configured !== '') {
    if (str_contains($configured, '@')) {
        [$local, $domain] = explode('@', $configured, 2);
        $local = trim($local);
        $domain = $toAsciiDomain($domain);
        $email = $local . '@' . $domain;
        if ($local !== '' && $domain !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $email;
        }
    }
    // If setting is invalid, fall through to the generated default.
}

$host = '';
$siteUrl = trim((string)$modx->getOption('site_url', null, ''));
if ($siteUrl !== '') {
    $host = (string)parse_url($siteUrl, PHP_URL_HOST);
}
if ($host === '') {
    $host = trim((string)$modx->getOption('http_host', null, ''));
}
if ($host === '' && !empty($_SERVER['HTTP_HOST'])) {
    $host = (string)$_SERVER['HTTP_HOST'];
}
$host = strtolower(trim($host));
if (str_contains($host, ':') && !str_starts_with($host, '[')) {
    $host = explode(':', $host, 2)[0];
}
$host = $toAsciiDomain($host);
if ($host === '') {
    return '';
}

$email = 'info@' . $host;
return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
