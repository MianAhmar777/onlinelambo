<?php
/**
 * upload-helper.php — reusable secure image upload utilities for OnlineLambo
 *
 * Include this where you handle uploads:
 *     require_once __DIR__ . '/../includes/upload-helper.php';
 *
 * It provides:
 *   create_uploads_folder(string $subdir = 'products'): string
 *   secure_image_upload(array $file, string $subdir = 'products'): array
 *
 * (admin/products.php already has this logic inline; this file lets other
 *  pages reuse it without duplicating code.)
 */

/**
 * Ensure UPLOADS_DIR/<subdir>/ exists with 0755 perms. Returns the full path.
 */
function create_uploads_folder(string $subdir = 'products'): string
{
    $dir = rtrim(UPLOADS_DIR, '/') . '/' . trim($subdir, '/') . '/';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

/**
 * Securely validate and store an uploaded image.
 *
 * @param array  $file   One entry from $_FILES (e.g. $_FILES['image'])
 * @param string $subdir Sub-folder under uploads/ (default 'products')
 * @return array{ok:bool, filename?:string, error?:string}
 *
 * Security measures:
 *  - Validates by REAL MIME type (finfo), not the spoofable extension.
 *  - Confirms the file is a decodable image via getimagesize().
 *  - Allows only JPG, PNG, WEBP.
 *  - Renames to a random, unguessable name: bin2hex(random_bytes(16)).ext
 *  - Creates the destination folder (0755) if missing.
 */
function secure_image_upload(array $file, string $subdir = 'products'): array
{
    if (empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'No file uploaded or upload error.'];
    }

    $allowedMime = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $realMime = $finfo->file($file['tmp_name']);
    $imgInfo  = @getimagesize($file['tmp_name']);

    if (!isset($allowedMime[$realMime]) || $imgInfo === false) {
        return ['ok' => false, 'error' => 'Invalid image. Allowed: JPG, PNG, WEBP.'];
    }

    $ext     = $allowedMime[$realMime];
    $destDir = create_uploads_folder($subdir);
    $newName = bin2hex(random_bytes(16)) . '.' . $ext;
    $dest    = $destDir . $newName;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'Could not save uploaded file.'];
    }

    @chmod($dest, 0644);
    return ['ok' => true, 'filename' => $newName];
}
