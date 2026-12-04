<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/book_creation.php';

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;

function buildBookCopyQr(string $qrValue): \Endroid\QrCode\Writer\Result\ResultInterface
{
    return Builder::create()
        ->writer(new PngWriter())
        ->data($qrValue)
        ->encoding(new Encoding('UTF-8'))
        ->errorCorrectionLevel(ErrorCorrectionLevel::High)
        ->size(300)
        ->margin(10)
        ->build();
}

function saveBookCopyQr(string $directory, int $copyId, string $value, array &$createdFiles): void
{
    if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Cannot create the QR directory.');
    }
    $png = buildBookCopyQr($value)->getString();
    $path = $directory . DIRECTORY_SEPARATOR . "copy_{$copyId}.png";
    $file = @fopen($path, 'xb');
    if ($file === false) {
        throw new RuntimeException('Cannot create the QR image.');
    }
    $createdFiles[] = $path;
    $written = @fwrite($file, $png);
    $closed = @fclose($file);
    if ($written !== strlen($png) || !$closed) {
        throw new RuntimeException('Cannot write the QR image.');
    }
}

function createBookCopiesWithQr(PDO $pdo, int $bookId, int $quantity, string $directory, array &$createdFiles): void
{
    foreach (createBookCopies($pdo, $bookId, $quantity) as $copyId => $value) {
        saveBookCopyQr($directory, $copyId, $value, $createdFiles);
    }
}

function removeUncommittedBookQrs(array $files): void
{
    foreach ($files as $path) {
        if (!@unlink($path)) {
            error_log('Unable to clean up an uncommitted book copy QR image.');
        }
    }
}
