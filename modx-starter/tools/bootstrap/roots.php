<?php
/**
 * Resolve project and starter roots for isolated and legacy layouts.
 *
 * Included from CLI tools in modx-starter/tools/; variables are intentionally
 * global because the existing tools use $root, $projectRoot and $starterRoot.
 */

$starterRoot = dirname(__DIR__, 2);
$projectRoot = basename($starterRoot) === 'modx-starter' ? dirname($starterRoot) : $starterRoot;
$root = $projectRoot;
