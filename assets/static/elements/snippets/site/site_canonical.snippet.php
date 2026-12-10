<?php
/**
 * Absolute canonical URL of the current resource.
 */

if (!is_object($modx->resource)) {
    return '';
}

$id = (int)$modx->resource->get('id');
if ($id < 1) {
    return '';
}

return $modx->makeUrl($id, '', '', 'full');
