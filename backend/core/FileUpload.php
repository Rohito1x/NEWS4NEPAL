<?php

class FileUpload {
    private static array $config = [];

    public static function init(array $config = []): void {
        self::$config = $config;
    }

    private static function getBaseDir(): string {
        return realpath(__DIR__ . '/../..') . DIRECTORY_SEPARATOR;
    }

    public static function upload(array $file, string $subfolder = '', array $options = []): array {
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return self::error('No file uploaded');
        }
        $maxSize = $options['max_size'] ?? (self::$config['max_size'] ?? 10485760);
        $allowedTypes = $options['allowed_types'] ?? (self::$config['allowed_types'] ?? ['jpg', 'jpeg', 'png', 'gif', 'webp']);
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return self::error(self::uploadError($file['error']));
        }
        if ($file['size'] > $maxSize) {
            return self::error("File exceeds maximum size of " . ($maxSize / 1024 / 1024) . "MB.");
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedTypes, true)) {
            return self::error('File type not allowed: ' . $ext);
        }
        $mimeResult = self::verifyMimeType($file['tmp_name'], $ext);
        if (!$mimeResult['valid']) {
            return self::error($mimeResult['error']);
        }

        $uploadDir = self::getBaseDir() . 'uploads' . DIRECTORY_SEPARATOR . ($subfolder ? str_replace('/', DIRECTORY_SEPARATOR, $subfolder) . DIRECTORY_SEPARATOR : '');

        if (!is_dir($uploadDir)) {
            if (!@mkdir($uploadDir, 0755, true)) {
                return self::error('Failed to create upload directory');
            }
        }

        // Prevent PHP execution in upload directories
        $htaccessPath = $uploadDir . '.htaccess';
        if (!file_exists($htaccessPath)) {
            file_put_contents($htaccessPath, "Options -Indexes\n<FilesMatch \"\.php$\">\n  Deny from all\n</FilesMatch>\n");
        }

        $filename = time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $destPath = $uploadDir . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            return self::error('Failed to save uploaded file - check directory permissions.');
        }

        // Normalize path to use forward slashes for DB storage
        $relativePath = 'uploads/' . ($subfolder ? $subfolder . '/' : '') . $filename;
        $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', $relativePath);

        $result = [
            'success' => true,
            'filename' => $filename,
            'original_name' => $file['name'],
            'path' => $relativePath,
            'full_path' => $destPath,
            'mime_type' => finfo_file(finfo_open(FILEINFO_MIME_TYPE), $destPath),
            'file_size' => $file['size'],
            'ext' => $ext,
        ];

        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $imageInfo = @getimagesize($destPath);
            if ($imageInfo) {
                $result['width'] = $imageInfo[0];
                $result['height'] = $imageInfo[1];
            }

            if (extension_loaded('gd')) {
                $shouldWatermark = array_key_exists('watermark', $options)
                    ? (bool)$options['watermark']
                    : (strpos($subfolder, 'news/') === 0);

                if ($shouldWatermark && self::applyLogoWatermark($destPath, $ext)) {
                    $result['watermarked'] = true;
                }

                $webpResult = self::convertToWebP($destPath, $ext);
                if ($webpResult) $result['webp_path'] = $webpResult;
                $thumbResult = self::createThumbnail($destPath, $ext);
                if ($thumbResult) $result['thumbnail_path'] = $thumbResult;
            }
        }

        return $result;
    }

    /**
     * Load a GD image resource from path based on extension.
     */
    private static function loadGdImage(string $sourcePath, string $ext) {
        switch ($ext) {
            case 'jpg':
            case 'jpeg':
                return @imagecreatefromjpeg($sourcePath);
            case 'png':
                $img = @imagecreatefrompng($sourcePath);
                if ($img) {
                    imagepalettetotruecolor($img);
                    imagealphablending($img, true);
                    imagesavealpha($img, true);
                }
                return $img;
            case 'gif':
                return @imagecreatefromgif($sourcePath);
            case 'webp':
                return function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : null;
            default:
                return null;
        }
    }

    /**
     * Save a GD image resource back to disk preserving format quality/alpha.
     */
    private static function saveGdImage($image, string $destPath, string $ext): bool {
        switch ($ext) {
            case 'jpg':
            case 'jpeg':
                return @imagejpeg($image, $destPath, 90);
            case 'png':
                imagesavealpha($image, true);
                return @imagepng($image, $destPath, 6);
            case 'gif':
                return @imagegif($image, $destPath);
            case 'webp':
                imagesavealpha($image, true);
                return function_exists('imagewebp') ? @imagewebp($image, $destPath, 88) : false;
            default:
                return false;
        }
    }

    /**
     * Stamp the News4Nepal logo cleanly onto the bottom-right corner of uploaded news photos.
     */
    public static function applyLogoWatermark(string $sourcePath, string $ext): bool {
        if (!extension_loaded('gd') || !file_exists($sourcePath)) {
            return false;
        }

        $logoPath = self::getBaseDir() . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'logo.png';
        if (!file_exists($logoPath)) {
            return false;
        }

        $base = self::loadGdImage($sourcePath, $ext);
        $logo = @imagecreatefrompng($logoPath);
        if (!$base || !$logo) {
            if ($base) imagedestroy($base);
            if ($logo) imagedestroy($logo);
            return false;
        }

        $baseW = imagesx($base);
        $baseH = imagesy($base);
        $logoW = imagesx($logo);
        $logoH = imagesy($logo);

        if ($baseW < 80 || $baseH < 80 || $logoW < 1 || $logoH < 1) {
            imagedestroy($base);
            imagedestroy($logo);
            return false;
        }

        $targetW = max(52, min(200, (int)round($baseW * 0.16)));
        $targetH = max(1, (int)round($targetW * ($logoH / $logoW)));
        $maxLogoH = max(32, (int)round($baseH * 0.24));
        if ($targetH > $maxLogoH) {
            $targetH = $maxLogoH;
            $targetW = max(1, (int)round($targetH * ($logoW / $logoH)));
        }

        $marginX = max(12, (int)round($baseW * 0.025));
        $marginY = max(12, (int)round($baseH * 0.025));
        if ($targetW + ($marginX * 2) > $baseW || $targetH + ($marginY * 2) > $baseH) {
            imagedestroy($base);
            imagedestroy($logo);
            return false;
        }

        $destX = $baseW - $targetW - $marginX;
        $destY = $baseH - $targetH - $marginY;

        imagealphablending($base, true);
        imagecopyresampled($base, $logo, $destX, $destY, 0, 0, $targetW, $targetH, $logoW, $logoH);

        $saved = self::saveGdImage($base, $sourcePath, $ext);
        imagedestroy($base);
        imagedestroy($logo);

        return $saved;
    }

    public static function bulkUpload(array $files, string $subfolder = '', array $options = []): array {
        $results = [];
        if (!isset($files['name']) || !is_array($files['name'])) {
            return $results;
        }
        foreach ($files['name'] as $i => $name) {
            if ($files['error'][$i] === UPLOAD_ERR_OK) {
                $file = [
                    'name' => $files['name'][$i],
                    'type' => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error' => $files['error'][$i],
                    'size' => $files['size'][$i],
                ];
                $results[] = self::upload($file, $subfolder, $options);
            }
        }
        return $results;
    }

    public static function convertToWebP(string $sourcePath, string $ext): ?string {
        if (!extension_loaded('gd') || !function_exists('imagewebp')) return null;
        $quality = self::$config['webp_quality'] ?? 85;
        $image = self::loadGdImage($sourcePath, $ext);
        if (!$image) return null;

        $webpPath = preg_replace('/\.(jpg|jpeg|png|gif|webp)$/i', '.webp', $sourcePath);
        $success = @imagewebp($image, $webpPath, $quality);
        imageDestroy($image);
        if ($success) {
            $relativePath = preg_replace('/\.(jpg|jpeg|png|gif|webp)$/i', '.webp', $sourcePath);
            $uploadsPos = strpos($relativePath, 'uploads');
            return $uploadsPos !== false ? str_replace(DIRECTORY_SEPARATOR, '/', substr($relativePath, $uploadsPos)) : null;
        }
        return null;
    }

    public static function createThumbnail(string $sourcePath, string $ext): ?string {
        if (!extension_loaded('gd') || !function_exists('imagecreatetruecolor')) return null;
        $thumbWidth = self::$config['thumbnail_width'] ?? 300;
        $thumbHeight = self::$config['thumbnail_height'] ?? 200;
        $imageInfo = @getimagesize($sourcePath);
        if (!$imageInfo) return null;
        [$origWidth, $origHeight] = $imageInfo;
        $image = self::loadGdImage($sourcePath, $ext);
        if (!$image) return null;
        $ratio = min($thumbWidth / $origWidth, $thumbHeight / $origHeight);
        $newWidth = max(1, (int)round($origWidth * $ratio));
        $newHeight = max(1, (int)round($origHeight * $ratio));
        $thumb = imagecreatetruecolor($thumbWidth, $thumbHeight);
        imagefill($thumb, 0, 0, imagecolorallocate($thumb, 255, 255, 255));
        imagecopyresampled($thumb, $image, (int)(($thumbWidth - $newWidth) / 2), (int)(($thumbHeight - $newHeight) / 2), 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);
        $thumbPath = dirname($sourcePath).DIRECTORY_SEPARATOR.'thumb_'.basename($sourcePath);
        $saved = false;
        switch ($ext) {
            case 'jpg': case 'jpeg': $saved = imagejpeg($thumb, $thumbPath, 80); break;
            case 'png': $saved = imagepng($thumb, $thumbPath, 6); break;
            case 'gif': $saved = imagegif($thumb, $thumbPath); break;
        }
        imagedestroy($image);
        imagedestroy($thumb);
        if ($saved) {
            $relativePath = dirname($sourcePath) . '/thumb_' . basename($sourcePath);
            $uploadsPos = strpos($relativePath, 'uploads');
            return $uploadsPos !== false ? str_replace(DIRECTORY_SEPARATOR, '/', substr($relativePath, $uploadsPos)) : null;
        }
        return null;
    }

    public static function verifyMimeType(string $filePath, string $ext): array {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $filePath);
        finfo_close($finfo);
        $mimeMap = [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
            'svg' => ['image/svg+xml'],
            'mp4' => ['video/mp4'],
            'webm' => ['video/webm'],
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        ];
        $allowedMimes = $mimeMap[$ext] ?? [];
        if (!empty($allowedMimes) && !in_array($mime, $allowedMimes, true)) {
            return ['valid' => false, 'error' => "MIME type mismatch: expected $ext, got $mime"];
        }
        return ['valid' => true];
    }

    public static function deleteFile(string $path): bool {
        $fullPath = self::getBaseDir() . ltrim(str_replace('/', DIRECTORY_SEPARATOR, $path), '\\/');
        if (!file_exists($fullPath)) return true;
        $deleted = @unlink($fullPath);
        foreach (['.webp', '_thumb'] as $suffix) {
            $other = preg_replace('/\.(jpg|jpeg|png|gif|webp)$/i', $suffix, $fullPath);
            if (file_exists($other)) @unlink($other);
        }
        $thumbPath = dirname($fullPath) . DIRECTORY_SEPARATOR . 'thumb_' . basename($fullPath);
        if (file_exists($thumbPath)) @unlink($thumbPath);
        return $deleted;
    }

    public static function getFileUrl(string $path): string {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '/');
        if (preg_match('#^(.+?)/(admin|backend)#', $scriptDir, $m)) {
            $basePath = $m[1];
        } else {
            $basePath = rtrim($scriptDir, '/');
        }
        return $protocol . '://' . $host . $basePath . '/' . ltrim($path, '/');
    }

    private static function error(string $msg): array {
        return ['success' => false, 'error' => $msg];
    }

    private static function uploadError(int $code): string {
        switch ($code) {
            case UPLOAD_ERR_INI_SIZE: case UPLOAD_ERR_FORM_SIZE: return 'File exceeds maximum upload size.';
            case UPLOAD_ERR_PARTIAL: return 'File was only partially uploaded.';
            case UPLOAD_ERR_NO_FILE: return 'No file was uploaded.';
            case UPLOAD_ERR_NO_TMP_DIR: return 'Server configuration error: missing temporary directory.';
            case UPLOAD_ERR_CANT_WRITE: return 'Server error: failed to write file.';
            case UPLOAD_ERR_EXTENSION: return 'File upload stopped by extension.';
            default: return 'Unknown upload error.';
        }
    }
}
