<?php
declare(strict_types=1);

const IMAGE_TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
const MAX_IMAGE_BYTES = 2097152;

function upload_directory(): string
{
    return getenv('THIRDBREW_UPLOAD_DIR') ?: __DIR__ . '/../../storage/uploads';
}

function image_file(string $name): ?string
{
    return preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $name)
        ? upload_directory() . '/' . $name : null;
}

function store_image(?array $upload): ?string
{
    if ($upload === null || ($upload['error'] ?? null) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $temp = $upload['tmp_name'] ?? null;
    $original = $upload['name'] ?? null;
    if (($upload['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($temp) || !is_uploaded_file($temp) ||
        !is_string($original) || !is_int($upload['size'] ?? null) ||
        $upload['size'] < 1 || $upload['size'] > MAX_IMAGE_BYTES) {
        throw new ValidationError('Choose an image no larger than 2 MB.');
    }

    $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temp);
    $image = @getimagesize($temp);
    if (!isset(IMAGE_TYPES[$extension]) || IMAGE_TYPES[$extension] !== $mime || ($image['mime'] ?? '') !== $mime) {
        throw new ValidationError('Choose a valid JPEG, PNG, or WebP image with a matching extension.');
    }

    $name = bin2hex(random_bytes(16)) . '.' . ($extension === 'jpeg' ? 'jpg' : $extension);
    if (!move_uploaded_file($temp, image_file($name))) {
        throw new RuntimeException('Could not store menu image. Check the private upload directory permissions.');
    }
    return $name;
}

function remove_image(?string $name): void
{
    $file = $name === null ? null : image_file($name);
    if ($file !== null && is_file($file) && !@unlink($file)) {
        error_log('ThirdBrew could not remove an unused menu image: ' . $name);
    }
}

function image_url(?string $name): string
{
    return $name === null ? url('/assets/placeholder.png') : url('/image.php', ['file' => $name]);
}

