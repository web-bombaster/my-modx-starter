<?php
/**
 * Absolute canonical URL of the current resource.
 * Falls back to site_url when there is no current resource.
 */

if (is_object($modx->resource)) {
    $id = (int)$modx->resource->get('id');
    if ($id > 0) {
        return $modx->makeUrl($id, '', '', 'full');
    }
}

return rtrim((string)$modx->getOption('site_url'), '/') . '/';
