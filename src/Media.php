<?php
declare(strict_types=1);

namespace Olh\Portal;

use RuntimeException;

/**
 * Media service.
 * - Hash-based dedup (SHA-256 of the original bytes). Same image uploaded twice → one row.
 * - Convert JPEG/PNG/AVIF to WebP for storage (smaller, near-lossless at q=88).
 * - WebP and SVG kept as-is. SVG is rejected unless explicitly allowed.
 * - Generates a 320px webp thumbnail for grid display.
 *
 * Layout:
 *   storage/uploads/YYYY/MM/{hash}.{ext}            ← primary file served by /media/{id}
 *   storage/thumbs/{hash}.webp                       ← thumbnail served by /media/{id}?thumb=1
 */
final class Media
{
    private const ALLOWED = ['image/jpeg', 'image/png', 'image/webp', 'image/avif'];
    private const WEBP_QUALITY = 88;
    private const THUMB_SIZE   = 320;

    /** True when GD with WebP output is available. Otherwise we store originals. */
    private static function hasGd(): bool {
        return function_exists('imagewebp');
    }

    /**
     * Ingest an uploaded file (from $_FILES) or a server-side path (for seeding).
     * Returns the media row (existing if dedup hit, new otherwise).
     *
     * @param array{tmp_name:string, name:string, type:string, size:int, error:int}|string $upload
     *        Either a $_FILES entry or an absolute filesystem path.
     */
    public static function ingest(array|string $upload, ?string $altText = null): array {
        if (is_array($upload)) {
            if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new RuntimeException(self::uploadError((int)$upload['error']));
            }
            $tmp     = (string)$upload['tmp_name'];
            $origNm  = (string)$upload['name'];
            $size    = (int)$upload['size'];
            $isFiles = true;
        } else {
            if (!is_file($upload)) {
                throw new RuntimeException("Source file not found: {$upload}");
            }
            $tmp     = $upload;
            $origNm  = basename($upload);
            $size    = (int)filesize($upload);
            $isFiles = false;
        }

        $maxBytes = (int)\env('UPLOAD_MAX_BYTES', '8388608');
        if ($size > $maxBytes) {
            throw new RuntimeException("File too large (max " . round($maxBytes / 1024 / 1024, 1) . " MB).");
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime  = (string)$finfo->file($tmp);
        if (!in_array($mime, self::ALLOWED, true)) {
            throw new RuntimeException("Unsupported file type: {$mime}.");
        }

        $hash = hash_file('sha256', $tmp);
        if ($hash === false) {
            throw new RuntimeException('Could not hash uploaded file.');
        }

        // Dedup
        $existing = Db::one('SELECT * FROM media WHERE content_hash = :h', ['h' => $hash]);
        if ($existing !== null) {
            // Optionally update alt text if previously empty
            if ($altText !== null && $altText !== '' && empty($existing['alt_text'])) {
                Db::run('UPDATE media SET alt_text = :a WHERE id = :id', ['a' => $altText, 'id' => $existing['id']]);
                $existing['alt_text'] = $altText;
            }
            return $existing;
        }

        // Read intrinsic dimensions. getimagesize() works without GD.
        $dims   = @getimagesize($tmp) ?: [0, 0];
        $width  = (int)($dims[0] ?? 0);
        $height = (int)($dims[1] ?? 0);

        $monthDir = date('Y') . '/' . date('m');
        $baseDir  = PORTAL_STORAGE . "/uploads/{$monthDir}";
        if (!is_dir($baseDir)) {
            if (!mkdir($baseDir, 0775, true) && !is_dir($baseDir)) {
                throw new RuntimeException("Could not create directory {$baseDir}");
            }
        }
        $thumbDir = PORTAL_STORAGE . '/thumbs';
        if (!is_dir($thumbDir)) {
            @mkdir($thumbDir, 0775, true);
        }

        $hasGd = self::hasGd();
        $img   = $hasGd ? self::decode($tmp, $mime) : null;

        // Decide the final on-disk format & path:
        //   - GD available + non-webp source  → convert to webp
        //   - GD available + webp source      → keep as webp
        //   - GD missing                      → keep original bytes + extension
        if ($hasGd && $img !== null) {
            $finalExt  = 'webp';
            $finalMime = 'image/webp';
            $finalPath = "{$baseDir}/{$hash}.webp";
            if ($mime === 'image/webp') {
                if ($isFiles) {
                    if (!move_uploaded_file($tmp, $finalPath)) throw new RuntimeException('Could not store uploaded file.');
                } else {
                    if (!copy($tmp, $finalPath)) throw new RuntimeException('Could not copy source file.');
                }
            } else {
                if (!imagewebp($img, $finalPath, self::WEBP_QUALITY)) {
                    imagedestroy($img);
                    throw new RuntimeException('Could not write WebP.');
                }
            }
        } else {
            // Store original bytes as-is. Pick extension from MIME (never from filename).
            $finalExt  = self::extensionForMime($mime);
            $finalMime = $mime;
            $finalPath = "{$baseDir}/{$hash}.{$finalExt}";
            if ($isFiles) {
                if (!move_uploaded_file($tmp, $finalPath)) throw new RuntimeException('Could not store uploaded file.');
            } else {
                if (!copy($tmp, $finalPath)) throw new RuntimeException('Could not copy source file.');
            }
        }

        // Thumbnail — only when GD is available. Otherwise serve() falls back to the original.
        $relThumb = null;
        if ($img !== null) {
            $thumbPath = "{$thumbDir}/{$hash}.webp";
            self::writeThumbnail($img, $thumbPath, self::THUMB_SIZE);
            $relThumb = "thumbs/{$hash}.webp";
        }
        if ($img !== null) imagedestroy($img);

        $relStorage = "uploads/{$monthDir}/{$hash}.{$finalExt}";
        $finalSize  = (int)@filesize($finalPath);

        // Mirror to /images/cms/ for public site rendering. Filename is the content
        // hash; extension matches the stored file (webp when GD is on, original otherwise).
        $publicAbs = self::publicMirrorPath($hash, $finalExt);
        if ($publicAbs !== null && !is_file($publicAbs)) {
            @copy($finalPath, $publicAbs);
        }
        $relPublic = self::publicMirrorRel($hash, $finalExt);

        Db::run(
            'INSERT INTO media
                (content_hash, filename, original_name, mime_type, width, height, byte_size, alt_text, storage_path, thumb_path, public_path, uploaded_by)
             VALUES
                (:h, :fn, :on, :mt, :w, :ht, :sz, :alt, :sp, :tp, :pp, :uid)',
            [
                'h'   => $hash,
                'fn'  => "{$hash}.{$finalExt}",
                'on'  => mb_substr($origNm, 0, 255),
                'mt'  => $finalMime,
                'w'   => $width,
                'ht'  => $height,
                'sz'  => $finalSize,
                'alt' => $altText !== null ? mb_substr($altText, 0, 255) : null,
                'sp'  => $relStorage,
                'tp'  => $relThumb,
                'pp'  => $relPublic,
                'uid' => $_SESSION['user']['id'] ?? null,
            ]
        );
        $id = Db::lastInsertId();
        Audit::log('media.create', 'media', $id, ['original_name' => $origNm, 'mime' => $finalMime, 'width' => $width, 'height' => $height]);

        return Db::one('SELECT * FROM media WHERE id = :id', ['id' => $id]) ?? throw new RuntimeException('Media insert failed.');
    }

    public static function findById(int $id): ?array {
        return Db::one('SELECT * FROM media WHERE id = :id', ['id' => $id]);
    }

    public static function delete(int $id): void {
        $m = self::findById($id);
        if ($m === null) return;
        $primary = PORTAL_STORAGE . '/' . $m['storage_path'];
        $thumb   = $m['thumb_path'] ? PORTAL_STORAGE . '/' . $m['thumb_path'] : null;
        if (is_file($primary)) @unlink($primary);
        if ($thumb !== null && is_file($thumb)) @unlink($thumb);
        if (!empty($m['public_path'])) {
            $publicAbs = PORTAL_ROOT . '/../' . ltrim((string)$m['public_path'], '/');
            $publicAbs = realpath(dirname($publicAbs)) . '/' . basename($publicAbs);
            if (is_file($publicAbs)) @unlink($publicAbs);
        }
        Db::run('DELETE FROM media WHERE id = :id', ['id' => $id]);
        Audit::log('media.delete', 'media', $id, ['filename' => $m['filename']]);
    }

    /** Absolute filesystem path of the public mirror for a given hash, or null if not writable. */
    private static function publicMirrorPath(string $hash, string $ext = 'webp'): ?string {
        $publicDir = realpath(PORTAL_ROOT . '/..');
        if ($publicDir === false) return null;
        $cmsDir = $publicDir . '/images/cms';
        if (!is_dir($cmsDir)) {
            if (!@mkdir($cmsDir, 0775, true) && !is_dir($cmsDir)) return null;
        }
        return $cmsDir . '/' . $hash . '.' . $ext;
    }

    /** Public-facing relative URL path (e.g. images/cms/<hash>.webp) for storage. */
    private static function publicMirrorRel(string $hash, string $ext = 'webp'): string {
        return 'images/cms/' . $hash . '.' . $ext;
    }

    private static function extensionForMime(string $mime): string {
        return match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/avif' => 'avif',
            default      => 'bin',
        };
    }

    public static function updateAlt(int $id, string $alt, ?string $caption = null): void {
        Db::run(
            'UPDATE media SET alt_text = :a, caption = :c WHERE id = :id',
            ['a' => mb_substr($alt, 0, 255), 'c' => $caption !== null ? mb_substr($caption, 0, 500) : null, 'id' => $id]
        );
        Audit::log('media.update', 'media', $id, ['alt_text' => $alt]);
    }

    /** Stream a stored file to the browser. Used by MediaController::serve. */
    public static function stream(int $id, bool $thumb): void {
        $m = self::findById($id);
        if ($m === null) {
            http_response_code(404);
            exit;
        }
        // Prefer thumbnail when requested AND it exists. Otherwise fall back to original.
        $useThumb = $thumb && !empty($m['thumb_path']) && is_file(PORTAL_STORAGE . '/' . $m['thumb_path']);
        $rel = $useThumb ? $m['thumb_path'] : $m['storage_path'];
        $abs = PORTAL_STORAGE . '/' . $rel;
        if (!is_file($abs)) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: ' . ($useThumb ? 'image/webp' : $m['mime_type']));
        header('Content-Length: ' . (string)filesize($abs));
        header('Cache-Control: private, max-age=300');
        header('X-Content-Type-Options: nosniff');
        readfile($abs);
        exit;
    }

    // ----- internals ----------------------------------------------------------

    private static function decode(string $path, string $mime): ?\GdImage {
        $img = null;
        switch ($mime) {
            case 'image/jpeg': $img = @imagecreatefromjpeg($path); break;
            case 'image/png':
                $img = @imagecreatefrompng($path);
                if ($img) {
                    imagepalettetotruecolor($img);
                    imagealphablending($img, true);
                    imagesavealpha($img, true);
                }
                break;
            case 'image/webp': $img = @imagecreatefromwebp($path); break;
            case 'image/avif': $img = function_exists('imagecreatefromavif') ? @imagecreatefromavif($path) : null; break;
        }
        return $img instanceof \GdImage ? $img : null;
    }

    private static function writeThumbnail(\GdImage $src, string $destPath, int $size): void {
        $sw = imagesx($src);
        $sh = imagesy($src);
        // cover-fit crop
        $srcRatio = $sw / $sh;
        if ($srcRatio > 1) {
            $cropH = $sh;
            $cropW = (int)round($sh);
            $cropX = (int)round(($sw - $cropW) / 2);
            $cropY = 0;
        } else {
            $cropW = $sw;
            $cropH = (int)round($sw);
            $cropX = 0;
            $cropY = (int)round(($sh - $cropH) / 2);
        }
        $thumb = imagecreatetruecolor($size, $size);
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        $transparent = imagecolorallocatealpha($thumb, 0, 0, 0, 127);
        imagefilledrectangle($thumb, 0, 0, $size, $size, $transparent);
        imagecopyresampled($thumb, $src, 0, 0, $cropX, $cropY, $size, $size, $cropW, $cropH);
        imagewebp($thumb, $destPath, self::WEBP_QUALITY);
        imagedestroy($thumb);
    }

    private static function uploadError(int $code): string {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File is larger than the server limit.',
            UPLOAD_ERR_PARTIAL  => 'Upload was interrupted.',
            UPLOAD_ERR_NO_FILE  => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server temp directory is missing.',
            UPLOAD_ERR_CANT_WRITE => 'Could not write file to disk.',
            UPLOAD_ERR_EXTENSION  => 'Upload blocked by a PHP extension.',
            default => 'Unknown upload error.',
        };
    }
}
