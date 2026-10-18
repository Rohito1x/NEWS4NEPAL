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
                $webpResult = self::convertToWebP($destPath, $ext);
                if ($webpResult) $result['webp_path'] = $webpResult;
                $thumbResult = self::createThumbnail($destPath, $ext);
                if ($thumbResult) $result['thumbnail_path'] = $thumbResult;
            }
        }

        return $result;
    }

    public static function bulkUpload(array $files, string $subfolder = ''): array {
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
                $results[] = self::upload($file, $subfolder);
            }
        }
        return $results;
    }

    public static function convertToWebP(string $sourcePath, string $ext): ?string {
        if (!extension_loaded('gd') || !function_exists('imagewebp')) return null;
        $quality = self::$config['webp_quality'] ?? 85;
        $image = null;
        switch ($ext) {
            case 'jpg':
            case 'jpeg':
                $image = @imagecreatefromjpeg($sourcePath); break;
            case 'png':
                $image = @imagecreatefrompng($sourcePath);
                if ($image) { imagepalettetotruecolor($image); imagealphablending($image, true); imagesavealpha($image, true); }
                break;
            case 'gif':
                $image = @imagecreatefromgif($sourcePath); break;
            case 'webp':
                $image = @imagecreatefromwebp($sourcePath); break;
        }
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
        $image = null;
        switch ($ext) {
            case 'jpg': case 'jpeg': $image = @imagecreatefromjpeg($sourcePath); break;
            case 'png': $image = @imagecreatefrompng($sourcePath); break;
            case 'gif': $image = @imagecreatefromgif($sourcePath); break;
            default: return null;
        }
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
