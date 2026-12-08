<?php

// Temporary read-only probe. Remove from the server after troubleshooting.
ini_set('display_errors', '0');
require_once __DIR__ . '/../includes/auth_check.php';
requireRole('Admin');

header('X-Content-Type-Options: nosniff');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}

require_once __DIR__ . '/../includes/library_qr.php';
require_once __DIR__ . '/../includes/student_qr.php';

$gd = function_exists('imagepng') && function_exists('imagetypes') && (imagetypes() & IMG_PNG);
$openssl = function_exists('openssl_decrypt') && function_exists('openssl_encrypt')
    && function_exists('openssl_get_cipher_methods')
    && in_array('aes-256-gcm', openssl_get_cipher_methods(), true);
$autoload = is_readable(__DIR__ . '/../vendor/autoload.php');
$qrDirectory = __DIR__ . '/../uploads/qr_codes';

function qrDiagnosticFailure(string $probe, Throwable $error): void
{
    $operation = $probe;
    if ($error instanceof LibraryQrRenderException) {
        $operation = $error->operation;
        $error = $error->getPrevious();
    }

    $file = str_replace('\\', '/', $error->getFile());
    $library = 'PHP / application';
    foreach (['endroid/qr-code', 'bacon/bacon-qr-code', 'dasprid/enum', 'composer'] as $package) {
        if (str_contains($file, '/vendor/' . $package . '/')) {
            $library = $package . ' (' . basename($file) . ':' . $error->getLine() . ')';
            break;
        }
    }

    // Display only known fixed messages or narrowly matched PHP errors from synthetic probes.
    $message = $error->getMessage();
    $safeMessages = [
        'Composer autoload is missing or unreadable.',
        'GD PNG support is unavailable.',
        'QR renderer did not return a PNG.',
        'Unable to generate image: please check if the GD extension is enabled and configured correctly',
        'Too much data: increase image dimensions or lower error correction level',
        'Invalid encoding "UTF-8"',
        'Found empty contents',
        'Could not encode content to UTF-8',
        'imagecreatetruecolor returned false.',
        'imagefilledrectangle returned false.',
        'imagepng returned false or produced an invalid PNG.',
    ];
    if (!in_array($message, $safeMessages, true)) {
        $message = match (true) {
            preg_match('/\ACall to undefined function (?:[\w\\\\]+\\\\)?(image[a-z]+|mb_list_encodings|iconv)\(\)\z/', $message, $match) === 1
                => 'Call to undefined function ' . $match[1] . '().',
            preg_match('/\AClass "((?:Endroid|BaconQrCode|DASPRiD|Composer)\\\\[\w\\\\]+)" not found\z/', $message, $match) === 1
                => 'Required class not found: ' . $match[1] . '.',
            $error instanceof ParseError => 'PHP could not parse a required file.',
            str_contains($message, 'Failed opening required') => 'PHP could not open a required file.',
            default => 'Message omitted because it may contain private runtime data.',
        };
    }
    echo "$probe failed (" . get_class($error) . ")\n";
    echo "  Operation: $operation\n  Library: $library\n  Message: $message\n";
}

if (($_GET['view'] ?? '') === 'png') {
    try {
        $png = ($_GET['size'] ?? '') === 'book'
            ? buildLibraryQr('VSU QRLibrary diagnostic')
            : buildLibraryQr(STUDENT_QR_PREFIX . str_repeat('0', 64), 1024, 128);
        header('Content-Type: image/png');
        echo $png;
    } catch (Throwable $error) {
        header('Content-Type: text/plain; charset=UTF-8');
        http_response_code(503);
        echo "PNG probe failed. Open qr_diagnostics.php for stage results.\n";
    }
    exit;
}

header('Content-Type: text/plain; charset=UTF-8');
echo "PHP: " . PHP_VERSION . "\n";
echo 'GD PNG: ' . ($gd ? 'available' : 'unavailable') . "\n";
echo 'OpenSSL AES-256-GCM: ' . ($openssl ? 'available' : 'unavailable') . "\n";
echo 'Composer autoload: ' . ($autoload ? 'readable' : 'missing or unreadable') . "\n";
echo 'Book QR directory: ' . (is_dir($qrDirectory)
    ? (is_writable($qrDirectory) ? 'writable' : 'not writable')
    : (is_writable(dirname($qrDirectory)) ? 'missing (parent writable)' : 'missing (parent unavailable or not writable)')) . "\n";

try {
    if (!$autoload) {
        throw new RuntimeException('Composer autoload is missing or unreadable.');
    }
    require_once __DIR__ . '/../vendor/autoload.php';
    echo "Composer load: passed\n";
} catch (Throwable $error) {
    qrDiagnosticFailure('Composer load', $error);
}

foreach (['endroid/qr-code', 'bacon/bacon-qr-code', 'dasprid/enum'] as $package) {
    try {
        $version = class_exists(Composer\InstalledVersions::class) && Composer\InstalledVersions::isInstalled($package)
            ? Composer\InstalledVersions::getPrettyVersion($package) : null;
        echo "$package: " . (is_string($version) && preg_match('/\A[\w.\-+]{1,80}\z/', $version)
            ? $version : 'version unavailable') . "\n";
    } catch (Throwable $error) {
        qrDiagnosticFailure("$package version metadata", $error);
    }
}

foreach ([
    Endroid\QrCode\Builder\Builder::class,
    Endroid\QrCode\Encoding\Encoding::class,
    Endroid\QrCode\Writer\PngWriter::class,
    Endroid\QrCode\Writer\Result\PngResult::class,
    Endroid\QrCode\Bacon\MatrixFactory::class,
    BaconQrCode\Encoder\Encoder::class,
    DASPRiD\Enum\AbstractEnum::class,
] as $class) {
    try {
        echo "$class: " . (class_exists($class) ? 'loaded' : 'missing or not autoloadable') . "\n";
    } catch (Throwable $error) {
        qrDiagnosticFailure($class, $error);
    }
}

foreach ([
    'mb_list_encodings', 'iconv', 'imagecreatetruecolor', 'imagecolorallocatealpha',
    'imagefill', 'imagefilledrectangle', 'imagecopyresampled', 'imagesx', 'imagesy', 'imagepng',
] as $function) {
    if (!function_exists($function)) {
        echo "$function: unavailable (missing or disabled)\n";
    }
}

$stage = 'GD imagecreatetruecolor';
try {
    $image = imagecreatetruecolor(32, 32);
    if ($image === false) {
        throw new RuntimeException('imagecreatetruecolor returned false.');
    }
    $stage = 'GD imagefilledrectangle';
    if (!imagefilledrectangle($image, 0, 0, 15, 15, 0xffffff)) {
        throw new RuntimeException('imagefilledrectangle returned false.');
    }
    $stage = 'GD imagepng';
    ob_start();
    try {
        $encoded = imagepng($image);
        $bytes = ob_get_contents();
    } finally {
        ob_end_clean();
    }
    if (!$encoded || !str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
        throw new RuntimeException('imagepng returned false or produced an invalid PNG.');
    }
    echo "Direct GD drawing and PNG encoding: passed\n";
} catch (Throwable $error) {
    qrDiagnosticFailure($stage, $error);
}

foreach ([
    'Book-size PNG' => ['VSU QRLibrary diagnostic', 300, 10],
    'Student-size PNG' => [STUDENT_QR_PREFIX . str_repeat('0', 64), 1024, 128],
] as $probe => $arguments) {
    try {
        buildLibraryQr(...$arguments);
        echo "$probe: passed\n";
    } catch (Throwable $error) {
        qrDiagnosticFailure($probe, $error);
    }
}

try {
    studentQrKey();
    echo "Student QR key configuration: valid format\n";
} catch (Throwable $error) {
    echo "Student QR key configuration: missing, invalid, or unreadable\n";
}

$studentId = filter_input(INPUT_GET, 'student_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$studentId) {
    echo "Optional: append ?student_id=ID to test an existing identity (use its numeric library student ID).\n";
    exit;
}

$stage = 'Student identity lookup';
try {
    require_once __DIR__ . '/../config/database.php';
    $query = $pdo->prepare("SELECT s.user_id FROM students s
        JOIN users u ON u.user_id = s.user_id AND u.role = 'Student'
        WHERE s.student_id = ?");
    $query->execute([$studentId]);
    $userId = (int) $query->fetchColumn();
    $identity = $userId ? studentQrIdentity($pdo, $userId) : null;
    if (!$identity) {
        echo "Student identity lookup: no identity found for that student\n";
        exit;
    }
    echo "Student identity lookup: found\n";
    $stage = 'Student token decryption and hash check';
    studentQrPayload($identity, $userId);
    echo "Student token decryption and hash check: passed\n";
} catch (Throwable $error) {
    echo $stage . ' failed (' . get_class($error) . ").\n";
}
