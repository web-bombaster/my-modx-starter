<?php
/**
 * Image optimization helper for ResourceMediaPath uploads.
 *
 * Converts uploaded raster images to WebP, limits max width/height and can
 * remove the original. Uses Imagick when available (with WebP support), then
 * GD with WebP support, and returns an error/skipped status otherwise.
 */

class SiteImageOptimizer
{
    /** @var string|null|false */
    private static $driver = false;

    public static function detectDriver(): ?string
    {
        if (self::$driver !== false) {
            return self::$driver;
        }

        if (extension_loaded('imagick') && class_exists('\\Imagick')) {
            try {
                $formats = \Imagick::queryFormats('WEBP');
                if (!empty($formats)) {
                    self::$driver = 'imagick';
                    return self::$driver;
                }
            } catch (\Throwable $e) {
                // try GD below
            }
        }

        if (function_exists('imagewebp') && function_exists('gd_info')) {
            $gd = gd_info();
            if (!empty($gd['WebP Support'])) {
                self::$driver = 'gd';
                return self::$driver;
            }
        }

        self::$driver = null;
        return null;
    }

    public static function driverInfo(): array
    {
        $gd = function_exists('gd_info') ? gd_info() : [];
        return [
            'driver' => self::detectDriver(),
            'imagick' => extension_loaded('imagick'),
            'imagick_webp' => extension_loaded('imagick') && class_exists('\\Imagick')
                ? !empty(@\Imagick::queryFormats('WEBP'))
                : false,
            'gd' => extension_loaded('gd'),
            'gd_webp' => !empty($gd['WebP Support']),
        ];
    }

    public static function readOptions(array $properties): array
    {
        $optimize = self::propValue($properties, 'optimize', '1');
        $format = strtolower(trim((string)self::propValue($properties, 'format', 'webp')));
        $quality = (int)self::propValue($properties, 'quality', 92);
        if ($quality < 1 || $quality > 100) {
            $quality = 92;
        }

        return [
            'optimize' => self::truthy($optimize),
            'max_width' => max(0, (int)self::propValue($properties, 'max_width', 1200)),
            'max_height' => max(0, (int)self::propValue($properties, 'max_height', 1200)),
            'quality' => $quality,
            'format' => $format !== '' ? $format : 'webp',
            'keep_original' => self::truthy(self::propValue($properties, 'keep_original', '0')),
        ];
    }

    public static function isOptimizableExtension(string $ext): bool
    {
        return in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'webp'], true);
    }

    /**
     * Convert/resize one image file.
     *
     * @return array{status:string,source:string,target:string,reason?:string,driver?:string,width?:int,height?:int,original_deleted?:bool}
     */
    public static function processFile(string $sourcePath, array $options, bool $dryRun = false): array
    {
        $sourcePath = realpath($sourcePath) ?: $sourcePath;
        $ext = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION));

        if (!self::isOptimizableExtension($ext)) {
            return ['status' => 'skipped', 'reason' => 'unsupported_extension', 'source' => $sourcePath, 'target' => $sourcePath];
        }
        if (!is_file($sourcePath)) {
            return ['status' => 'error', 'reason' => 'file_not_found', 'source' => $sourcePath, 'target' => $sourcePath];
        }
        if (($options['format'] ?? 'webp') !== 'webp') {
            return ['status' => 'skipped', 'reason' => 'unsupported_format', 'source' => $sourcePath, 'target' => $sourcePath];
        }

        $driver = self::detectDriver();
        if ($driver === null) {
            return ['status' => 'error', 'reason' => 'no_webp_driver', 'source' => $sourcePath, 'target' => $sourcePath];
        }

        $info = @getimagesize($sourcePath);
        if (!$info || empty($info[0]) || empty($info[1])) {
            return ['status' => 'error', 'reason' => 'invalid_image', 'source' => $sourcePath, 'target' => $sourcePath];
        }
        $width = (int)$info[0];
        $height = (int)$info[1];

        $targetPath = self::plannedTarget($sourcePath);
        $samePath = ($targetPath === $sourcePath);
        $maxWidth = (int)($options['max_width'] ?? 0);
        $maxHeight = (int)($options['max_height'] ?? 0);
        $needsResize = ($maxWidth > 0 && $width > $maxWidth) || ($maxHeight > 0 && $height > $maxHeight);

        if ($ext === 'webp' && !$needsResize) {
            return [
                'status' => 'skipped',
                'reason' => 'already_webp_within_limits',
                'source' => $sourcePath,
                'target' => $sourcePath,
                'driver' => $driver,
                'width' => $width,
                'height' => $height,
            ];
        }

        [$newWidth, $newHeight] = self::targetDimensions($width, $height, $maxWidth, $maxHeight);

        if ($dryRun) {
            return [
                'status' => 'ok',
                'dry_run' => true,
                'source' => $sourcePath,
                'target' => $targetPath,
                'driver' => $driver,
                'width' => $newWidth,
                'height' => $newHeight,
            ];
        }

        $tmpPath = $targetPath . '.tmp-' . getmypid() . '-' . substr(md5(uniqid('', true)), 0, 6);
        $encoded = false;
        $error = '';

        if ($driver === 'imagick') {
            try {
                if (class_exists('\\Imagick')) {
                    \Imagick::setResourceLimit(\Imagick::RESOURCETYPE_MEMORY, 128 * 1024 * 1024);
                    \Imagick::setResourceLimit(\Imagick::RESOURCETYPE_MAP, 256 * 1024 * 1024);
                    \Imagick::setResourceLimit(\Imagick::RESOURCETYPE_DISK, 512 * 1024 * 1024);
                }
                $im = new \Imagick($sourcePath);
                if ($im->getNumberImages() > 1) {
                    $im->clear();
                    $im->destroy();
                    return ['status' => 'skipped', 'reason' => 'animated_image', 'source' => $sourcePath, 'target' => $sourcePath];
                }
                if (method_exists($im, 'autoOrient')) {
                    $im->autoOrient();
                }
                $im->stripImage();
                if ($needsResize) {
                    $im->resizeImage($newWidth, $newHeight, \Imagick::FILTER_LANCZOS, 1, false);
                }
                $im->setImageFormat('webp');
                $im->setImageCompressionQuality((int)$options['quality']);
                $encoded = $im->writeImage($tmpPath);
                $im->clear();
                $im->destroy();
                if (!$encoded) {
                    $error = 'imagick_write_failed';
                }
            } catch (\Throwable $e) {
                $error = 'imagick_error: ' . $e->getMessage();
            }
        } else {
            $memoryLimit = self::memoryLimitBytes();
            $estimated = $width * $height * 4 * 2 + 4 * 1024 * 1024;
            if ($memoryLimit > 0 && $estimated > $memoryLimit) {
                return ['status' => 'error', 'reason' => 'gd_memory_limit', 'source' => $sourcePath, 'target' => $sourcePath];
            }

            $src = null;
            $type = (int)$info[2];
            switch ($type) {
                case IMAGETYPE_JPEG:
                    if (function_exists('imagecreatefromjpeg')) {
                        $src = @imagecreatefromjpeg($sourcePath);
                    }
                    break;
                case IMAGETYPE_PNG:
                    if (function_exists('imagecreatefrompng')) {
                        $src = @imagecreatefrompng($sourcePath);
                        if ($src && !imageistruecolor($src)) {
                            @imagepalettetotruecolor($src);
                        }
                    }
                    break;
                case IMAGETYPE_WEBP:
                    if (function_exists('imagecreatefromwebp')) {
                        $src = @imagecreatefromwebp($sourcePath);
                    }
                    break;
            }

            if (!$src) {
                return ['status' => 'error', 'reason' => 'gd_read_failed', 'source' => $sourcePath, 'target' => $sourcePath];
            }

            if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $src = self::applyExifOrientation($src, $sourcePath);
                $width = imagesx($src);
                $height = imagesy($src);
                [$newWidth, $newHeight] = self::targetDimensions($width, $height, $maxWidth, $maxHeight);
            }

            $dst = imagecreatetruecolor($newWidth, $newHeight);
            if (!$dst) {
                imagedestroy($src);
                return ['status' => 'error', 'reason' => 'gd_memory_limit', 'source' => $sourcePath, 'target' => $sourcePath];
            }
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefilledrectangle($dst, 0, 0, $newWidth, $newHeight, $transparent);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            $encoded = @imagewebp($dst, $tmpPath, (int)$options['quality']);
            imagedestroy($dst);
            imagedestroy($src);
            if (!$encoded) {
                $error = 'gd_webp_failed';
            }
        }

        if (!$encoded || !is_file($tmpPath) || filesize($tmpPath) === 0) {
            @unlink($tmpPath);
            return ['status' => 'error', 'reason' => $error !== '' ? $error : 'encode_failed', 'source' => $sourcePath, 'target' => $sourcePath, 'driver' => $driver];
        }

        $check = @getimagesize($tmpPath);
        if (!$check || empty($check[0])) {
            @unlink($tmpPath);
            return ['status' => 'error', 'reason' => 'invalid_output', 'source' => $sourcePath, 'target' => $sourcePath, 'driver' => $driver];
        }

        $perms = @fileperms($sourcePath);
        if (!@rename($tmpPath, $targetPath)) {
            @unlink($tmpPath);
            return ['status' => 'error', 'reason' => 'rename_failed', 'source' => $sourcePath, 'target' => $sourcePath, 'driver' => $driver];
        }
        if ($perms !== false) {
            @chmod($targetPath, $perms & 0777);
        }

        $deleted = false;
        if (!$samePath && empty($options['keep_original'])) {
            $deleted = @unlink($sourcePath);
        }

        return [
            'status' => 'ok',
            'source' => $sourcePath,
            'target' => $targetPath,
            'driver' => $driver,
            'width' => (int)$check[0],
            'height' => (int)$check[1],
            'original_deleted' => $deleted,
        ];
    }

    public static function plannedTarget(string $sourcePath): string
    {
        $dir = dirname($sourcePath);
        $base = pathinfo($sourcePath, PATHINFO_FILENAME);
        $target = $dir . '/' . $base . '.webp';
        if (strcasecmp($target, $sourcePath) === 0) {
            return $sourcePath;
        }
        $counter = 2;
        while (file_exists($target)) {
            $target = $dir . '/' . $base . '-' . $counter . '.webp';
            $counter++;
        }
        return $target;
    }

    public static function normalizeFilename(string $value, string $folderAbs, ?array $map = null): string
    {
        $clean = trim($value);
        if ($clean === '' || preg_match('~^(https?:)?//~i', $clean) || str_starts_with($clean, '/')) {
            return $value;
        }
        $ext = strtolower(pathinfo($clean, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
            return $value;
        }
        $candidate = preg_replace('~\.(?:jpe?g|png)$~i', '.webp', $clean);
        if ($map !== null) {
            $normalized = str_replace('\\', '/', $clean);
            if (isset($map[$normalized])) {
                return $map[$normalized];
            }
        }
        if (is_file(rtrim($folderAbs, '/') . '/' . $candidate)) {
            return $candidate;
        }
        return $value;
    }

    public static function migxImageFields($inputProperties): array
    {
        if (is_string($inputProperties)) {
            $inputProperties = json_decode($inputProperties, true);
        }
        if (!is_array($inputProperties) || empty($inputProperties['formtabs'])) {
            return [];
        }
        $formtabs = $inputProperties['formtabs'];
        if (is_string($formtabs)) {
            $formtabs = json_decode($formtabs, true);
        }
        if (!is_array($formtabs)) {
            return [];
        }
        $fields = [];
        foreach ($formtabs as $tab) {
            $tabFields = $tab['fields'] ?? [];
            if (!is_array($tabFields)) {
                continue;
            }
            foreach ($tabFields as $field) {
                $name = (string)($field['field'] ?? '');
                $type = (string)($field['inputTVtype'] ?? '');
                if ($name !== '' && in_array($type, ['image', 'file'], true)) {
                    $fields[] = $name;
                }
            }
        }
        return array_values(array_unique($fields));
    }

    public static function normalizeMigxValue(string $value, string $folderAbs, array $imageFields, ?array $map = null): string
    {
        if ($value === '' || empty($imageFields)) {
            return $value;
        }
        $rows = json_decode($value, true);
        if (!is_array($rows)) {
            return $value;
        }
        $changed = false;
        foreach ($rows as &$row) {
            if (!is_array($row)) {
                continue;
            }
            foreach ($imageFields as $field) {
                if (isset($row[$field]) && is_string($row[$field])) {
                    $new = self::normalizeFilename($row[$field], $folderAbs, $map);
                    if ($new !== $row[$field]) {
                        $row[$field] = $new;
                        $changed = true;
                    }
                }
            }
        }
        unset($row);
        return $changed ? json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $value;
    }

    private static function targetDimensions(int $width, int $height, int $maxWidth, int $maxHeight): array
    {
        $scale = 1.0;
        if ($maxWidth > 0 && $width > $maxWidth) {
            $scale = min($scale, $maxWidth / $width);
        }
        if ($maxHeight > 0 && $height > $maxHeight) {
            $scale = min($scale, $maxHeight / $height);
        }
        if ($scale >= 1.0) {
            return [$width, $height];
        }
        return [max(1, (int)round($width * $scale)), max(1, (int)round($height * $scale))];
    }

    private static function propValue(array $properties, string $key, $default = null)
    {
        if (!array_key_exists($key, $properties)) {
            return $default;
        }
        $value = $properties[$key];
        if (is_array($value) && array_key_exists('value', $value)) {
            return $value['value'];
        }
        return $value;
    }

    private static function truthy($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        return in_array(strtolower(trim((string)$value)), ['1', 'true', 'yes', 'on'], true);
    }

    private static function memoryLimitBytes(): int
    {
        $raw = trim((string)ini_get('memory_limit'));
        if ($raw === '' || $raw === '-1') {
            return 0;
        }
        $unit = strtolower(substr($raw, -1));
        $value = (int)$raw;
        switch ($unit) {
            case 'g':
                return $value * 1024 * 1024 * 1024;
            case 'm':
                return $value * 1024 * 1024;
            case 'k':
                return $value * 1024;
            default:
                return $value;
        }
    }

    private static function applyExifOrientation($image, string $path)
    {
        $exif = @exif_read_data($path);
        $orientation = (int)($exif['Orientation'] ?? 1);
        if ($orientation <= 1) {
            return $image;
        }
        $angle = 0;
        $flip = null;
        switch ($orientation) {
            case 2:
                $flip = IMG_FLIP_HORIZONTAL;
                break;
            case 3:
                $angle = 180;
                break;
            case 4:
                $flip = IMG_FLIP_VERTICAL;
                break;
            case 5:
                $angle = -90;
                $flip = IMG_FLIP_HORIZONTAL;
                break;
            case 6:
                $angle = -90;
                break;
            case 7:
                $angle = 90;
                $flip = IMG_FLIP_HORIZONTAL;
                break;
            case 8:
                $angle = 90;
                break;
        }
        if ($angle !== 0) {
            $rotated = imagerotate($image, $angle, 0);
            if ($rotated) {
                imagedestroy($image);
                $image = $rotated;
            }
        }
        if ($flip !== null && function_exists('imageflip')) {
            imageflip($image, $flip);
        }
        return $image;
    }
}
