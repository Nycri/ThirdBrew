<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
session_write_close();
$name = $_GET['file'] ?? null;
$file = is_string($name) ? image_file($name) : null;
$handle = $file === null ? false : @fopen($file, 'rb');
if ($handle === false) {
    redirect('/assets/placeholder.png');
}
header('Content-Type: ' . IMAGE_TYPES[pathinfo($file, PATHINFO_EXTENSION)]);
fpassthru($handle);
fclose($handle);

