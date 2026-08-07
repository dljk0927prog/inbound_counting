<?php

const UPLOAD_BASE = __DIR__ . '/../uploads';
const UPLOAD_MAX_BYTES = 5 * 1024 * 1024;
const UPLOAD_ALLOWED = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

function photo_url(?string $relativePath): ?string
{
    if ($relativePath === null || $relativePath === '') {
        return null;
    }
    return asset_url('uploads/' . ltrim($relativePath, '/'));
}

function delete_uploaded_photo(?string $relativePath): void
{
    if ($relativePath === null || $relativePath === '') {
        return;
    }
    $full = UPLOAD_BASE . '/' . ltrim($relativePath, '/');
    if (is_file($full)) {
        @unlink($full);
    }
}

/** @return string|null 相对路径 inbound/xxx.jpg */
function save_inbound_photo(array $file, int $inboundId, ?string $oldPath = null): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $oldPath;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('upload_failed');
    }
    if (($file['size'] ?? 0) > UPLOAD_MAX_BYTES) {
        throw new RuntimeException('upload_too_large');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, UPLOAD_ALLOWED, true)) {
        throw new RuntimeException('upload_invalid_type');
    }

    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        default => 'jpg',
    };

    $dir = UPLOAD_BASE . '/inbound';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('upload_failed');
    }

    $filename = $inboundId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $relative = 'inbound/' . $filename;
    $dest = $dir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('upload_failed');
    }

    if ($oldPath) {
        delete_uploaded_photo($oldPath);
    }

    return $relative;
}

function update_inbound_photo_path(int $inboundId, ?string $path): void
{
    $stmt = db()->prepare('UPDATE inbound_records SET photo_path = ? WHERE id = ?');
    $stmt->execute([$path, $inboundId]);
}

function render_photo_thumb(?string $relativePath, string $alt = ''): string
{
    if (!is_photo_enabled()) {
        return '';
    }
    $url = photo_url($relativePath);
    if ($url === null) {
        return '<span style="color:var(--muted)">—</span>';
    }
    return '<img src="' . e($url) . '" alt="' . e($alt) . '" class="photo-thumb" data-lightbox-src="' . e($url) . '">';
}
