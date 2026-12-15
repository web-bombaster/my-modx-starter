<?php
/**
 * Load cached site settings into $modx->config before page rendering,
 * so Fenom App copies them into $_modx->config for all chunks.
 */
if ($modx->event->name !== 'OnWebPageInit') {
    return;
}
$modx->runSnippet('site_settings');
