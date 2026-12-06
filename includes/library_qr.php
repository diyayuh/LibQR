<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\Result\ResultInterface;

function buildLibraryQr(string $value, int $size = 300, int $margin = 10): ResultInterface
{
    return Builder::create()
        ->writer(new PngWriter())
        ->data($value)
        ->encoding(new Encoding('UTF-8'))
        ->errorCorrectionLevel(ErrorCorrectionLevel::High)
        ->size($size)
        ->margin($margin)
        ->build();
}
