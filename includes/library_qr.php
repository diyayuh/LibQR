<?php

use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

final class LibraryQrRenderException extends RuntimeException
{
    public function __construct(public readonly string $operation, Throwable $cause)
    {
        parent::__construct('QR rendering failed.', 0, $cause);
    }
}

function buildLibraryQr(string $value, int $size = 300, int $margin = 10): string
{
    // Keep incidental library output (including displayed deprecations) out of the PNG response.
    $bufferLevel = ob_get_level();
    ob_start();
    try {
        $operation = 'Composer autoload';
        $autoload = __DIR__ . '/../vendor/autoload.php';
        if (!is_readable($autoload)) {
            throw new RuntimeException('Composer autoload is missing or unreadable.');
        }
        require_once $autoload;

        $operation = 'GD PNG capability check';
        if (!function_exists('imagepng') || !function_exists('imagetypes') || !(imagetypes() & IMG_PNG)) {
            throw new RuntimeException('GD PNG support is unavailable.');
        }

        $operation = 'Endroid writer configuration';
        $qrCode = new QrCode(
            data: $value,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: $size,
            margin: $margin,
        );
        // Builder::build() evaluates the default font even when no label is supplied.
        $operation = 'QR matrix generation and GD drawing';
        $result = (new PngWriter())->write($qrCode);
        $operation = 'GD PNG encoding';
        $png = $result->getString();
        if (!str_starts_with($png, "\x89PNG\r\n\x1a\n")) {
            throw new RuntimeException('QR renderer did not return a PNG.');
        }
        return $png;
    } catch (Throwable $cause) {
        throw new LibraryQrRenderException($operation, $cause);
    } finally {
        while (ob_get_level() > $bufferLevel) {
            ob_end_clean();
        }
    }
}
