<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/**
 * Traitement sécurisé des uploads d'images côté administration.
 * Convertit automatiquement toute image valide (JPEG, PNG, WebP) en WebP optimisé.
 */
function handleImageUpload(array $file): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'error' => 'Requête de fichier invalide.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Erreur lors du transfert du fichier (code ' . (int)$file['error'] . ').'];
    }
    if (!isset($file['size']) || (int)$file['size'] <= 0 || (int)$file['size'] > 5 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'Taille d\'image invalide (maximum 5 Mo).'];
    }

    $tmpPath = (string)($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'error' => 'Source du fichier invalide.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpPath);
    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($mime, $allowed, true)) {
        return ['ok' => false, 'error' => 'Format non autorisé. Utilisez JPG, PNG ou WebP.'];
    }

    $imgInfo = @getimagesize($tmpPath);
    if (!$imgInfo || $imgInfo[0] < 100 || $imgInfo[1] < 100) {
        return ['ok' => false, 'error' => 'Dimensions d\'image insuffisantes ou fichier corrompu.'];
    }

    $raw = file_get_contents($tmpPath);
    $src = $raw !== false ? @imagecreatefromstring($raw) : false;
    if (!$src instanceof GdImage) {
        return ['ok' => false, 'error' => 'Impossible de décoder cette image.'];
    }

    $srcW = imagesx($src);
    $srcH = imagesy($src);
    $maxW = 1200;
    if ($srcW > $maxW) {
        $dstW = $maxW;
        $dstH = (int)round(($srcH * $maxW) / $srcW);
    } else {
        $dstW = $srcW;
        $dstH = $srcH;
    }

    $dst = imagecreatetruecolor($dstW, $dstH);
    imagealphablending($dst, true);
    imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
    imagedestroy($src);

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0775, true);
    }

    $filename = 'upload-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.webp';
    $destPath = UPLOAD_DIR . '/' . $filename;
    $saved = imagewebp($dst, $destPath, 84);
    imagedestroy($dst);

    if (!$saved || !file_exists($destPath)) {
        return ['ok' => false, 'error' => 'Échec de l\'enregistrement WebP sur le serveur.'];
    }

    return [
        'ok' => true,
        'path' => 'assets/images/uploads/' . $filename,
        'width' => $dstW,
        'height' => $dstH,
        'bytes' => (int)filesize($destPath),
    ];
}

function listMediaLibrary(): array
{
    $dirs = [
        'produits' => 'assets/images/produits',
        'editorial' => 'assets/images/editorial',
        'uploads' => 'assets/images/uploads',
    ];
    $items = [];
    foreach ($dirs as $group => $relDir) {
        $absDir = APP_ROOT . '/' . $relDir;
        if (!is_dir($absDir)) {
            continue;
        }
        foreach (scandir($absDir) ?: [] as $f) {
            if ($f === '.' || $f === '..' || !preg_match('/\.(webp|jpg|jpeg|png)$/i', $f)) {
                continue;
            }
            $full = $absDir . '/' . $f;
            $items[] = [
                'group' => $group,
                'name' => $f,
                'path' => $relDir . '/' . $f,
                'bytes' => (int)filesize($full),
            ];
        }
    }
    return $items;
}
