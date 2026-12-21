<?php
declare(strict_types=1);

/** "listings/abc.jpg" -> "listings/abc-t.jpg" */
function ml_thumb_name(string $file): string
{
    return (string) preg_replace('/\.([a-z0-9]+)$/i', '-t.$1', $file);
}

/**
 * Saves an uploaded/source image into public/uploads/<folder>/ as a web-friendly JPEG
 * (max 2000px) plus an 800px thumbnail. Returns the relative file name or null.
 */
function ml_save_image(string $src, string $folder = 'listings', int $max = 2000): ?string
{
    $info = @getimagesize($src);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
        return null;
    }
    $dir = ML_PUBLIC . '/uploads/' . $folder;
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $base = date('ymd') . '-' . bin2hex(random_bytes(5));

    $gd = function_exists('imagecreatetruecolor');
    $img = null;
    if ($gd) {
        @ini_set('memory_limit', '512M');
        $img = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($src),
            IMAGETYPE_PNG => @imagecreatefrompng($src),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src) : false,
            IMAGETYPE_GIF => @imagecreatefromgif($src),
            default => false,
        };
    }

    if (!$img) {
        // No image library: keep the original file as it is.
        $ext = image_type_to_extension($info[2], false) ?: 'jpg';
        $ext = $ext === 'jpeg' ? 'jpg' : $ext;
        $rel = $folder . '/' . $base . '.' . $ext;
        if (!@copy($src, ML_PUBLIC . '/uploads/' . $rel)) {
            return null;
        }
        @copy($src, ML_PUBLIC . '/uploads/' . ml_thumb_name($rel));
        return $rel;
    }

    // Phone photos: rotate according to EXIF orientation.
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($src);
        $o = (int) ($exif['Orientation'] ?? 1);
        $angle = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($angle) {
            $r = imagerotate($img, $angle, 0);
            if ($r) {
                imagedestroy($img);
                $img = $r;
            }
        }
    }

    $rel = $folder . '/' . $base . '.jpg';
    $ok = ml_write_jpeg($img, ML_PUBLIC . '/uploads/' . $rel, $max, 82);
    ml_write_jpeg($img, ML_PUBLIC . '/uploads/' . ml_thumb_name($rel), 800, 78);
    imagedestroy($img);
    return $ok ? $rel : null;
}

function ml_write_jpeg($img, string $dest, int $max, int $q): bool
{
    $w = imagesx($img);
    $h = imagesy($img);
    $scale = min(1, $max / max($w, $h));
    $nw = max(1, (int) round($w * $scale));
    $nh = max(1, (int) round($h * $scale));
    $out = imagecreatetruecolor($nw, $nh);
    $white = imagecolorallocate($out, 255, 255, 255);
    imagefilledrectangle($out, 0, 0, $nw, $nh, $white);
    imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imageinterlace($out, true);
    $ok = imagejpeg($out, $dest, $q);
    imagedestroy($out);
    return $ok;
}

function ml_delete_image(?string $rel): void
{
    if (!$rel || str_contains($rel, '..')) {
        return;
    }
    foreach ([$rel, ml_thumb_name($rel)] as $f) {
        $p = ML_PUBLIC . '/uploads/' . $f;
        if (is_file($p)) {
            @unlink($p);
        }
    }
}
