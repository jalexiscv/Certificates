<?php
/**
 * generate.php
 * AJAX endpoint — receives form data + field layout, renders the certificate
 * using PHP GD and returns JSON { success, url } or { error }.
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

// ── Config ────────────────────────────────────────────────────────────────────
const UPLOAD_DIR    = __DIR__ . '/uploads/templates/';
const OUTPUT_DIR    = __DIR__ . '/generated/';
const OUTPUT_URL    = 'generated/';
const MAX_IMG_SIZE  = 10 * 1024 * 1024;

// TTF font candidates (first found is used)
const FONT_CANDIDATES = [
    __DIR__ . '/fonts/custom.ttf',
    '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
    '/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf',
    '/usr/share/fonts/truetype/freefont/FreeSans.ttf',
    '/usr/share/fonts/truetype/ubuntu/Ubuntu-R.ttf',
];

const FONT_BOLD_CANDIDATES = [
    __DIR__ . '/fonts/custom-bold.ttf',
    '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
    '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
    '/usr/share/fonts/truetype/freefont/FreeSansBold.ttf',
    '/usr/share/fonts/truetype/ubuntu/Ubuntu-B.ttf',
];

// ── Helpers ───────────────────────────────────────────────────────────────────
function jsonError(string $msg, int $code = 400): never
{
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $msg]);
    exit;
}

function jsonOk(array $data): never
{
    echo json_encode(array_merge(['success' => true], $data));
    exit;
}

function findFont(array $candidates): ?string
{
    foreach ($candidates as $f) {
        if (file_exists($f)) {
            return $f;
        }
    }
    return null;
}

/**
 * Parse CSS-like hex color string (#rgb, #rrggbb) plus optional opacity (0–1).
 * Returns [r, g, b, alpha_gd] where alpha_gd is 0 (opaque) – 127 (transparent).
 */
function parseColor(string $hex, float $opacity = 1.0): array
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
    }
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    $alpha = (int) round((1 - $opacity) * 127);
    return [$r, $g, $b, $alpha];
}

/**
 * Wrap text to fit within $maxWidth pixels, returns array of lines.
 */
function wrapText(string $text, string $font, int $size, int $maxWidth): array
{
    $words = explode(' ', $text);
    $lines = [];
    $current = '';

    foreach ($words as $word) {
        $test = $current === '' ? $word : $current . ' ' . $word;
        $box  = imagettfbbox($size, 0, $font, $test);
        $w    = abs($box[4] - $box[0]);
        if ($w > $maxWidth && $current !== '') {
            $lines[]  = $current;
            $current  = $word;
        } else {
            $current = $test;
        }
    }
    if ($current !== '') {
        $lines[] = $current;
    }
    return $lines ?: [''];
}

// ── Validate request ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Método no permitido.', 405);
}

$raw  = file_get_contents('php://input');
$body = json_decode($raw, true);

if (!$body) {
    jsonError('Datos JSON inválidos.');
}

// ── Sanitize & build data ─────────────────────────────────────────────────────
$data = [];
$required = ['nombre_completo', 'documento', 'titulo', 'descripcion', 'institucion', 'fecha', 'codigo'];
foreach ($required as $key) {
    $val = trim((string)($body[$key] ?? ''));
    if ($val === '') {
        jsonError("El campo «{$key}» es obligatorio.");
    }
    $data[$key] = htmlspecialchars_decode(strip_tags($val));
}

$data['tipo_documento'] = trim((string)($body['tipo_documento'] ?? 'CC'));
$data['firma']          = trim((string)($body['firma'] ?? ''));

// Format date
$dateObj = DateTimeImmutable::createFromFormat('Y-m-d', $data['fecha']);
if ($dateObj === false) {
    jsonError('Fecha inválida. Use el formato YYYY-MM-DD.');
}
$months = ['enero','febrero','marzo','abril','mayo','junio',
           'julio','agosto','septiembre','octubre','noviembre','diciembre'];
$data['fecha_formateada'] = $dateObj->format('j') . ' de '
    . $months[(int)$dateObj->format('n') - 1]
    . ' de ' . $dateObj->format('Y');

// Field values map (keyed by field id)
$fieldValues = [
    'nombre_completo' => $data['nombre_completo'],
    'documento'       => $data['tipo_documento'] . ' ' . $data['documento'],
    'titulo'          => $data['titulo'],
    'descripcion'     => $data['descripcion'],
    'institucion'     => $data['institucion'],
    'firma'           => $data['firma'],
    'fecha'           => $data['fecha_formateada'],
    'codigo'          => $data['codigo'],
];

// ── Load template image ───────────────────────────────────────────────────────
$filename = basename((string)($body['template'] ?? ''));
if ($filename === '') {
    jsonError('No se especificó la plantilla.');
}

$templatePath = UPLOAD_DIR . $filename;
if (!file_exists($templatePath)) {
    jsonError('Plantilla no encontrada en el servidor.');
}
if (filesize($templatePath) > MAX_IMG_SIZE) {
    jsonError('El archivo de plantilla es demasiado grande.');
}

$finfo    = new finfo(FILEINFO_MIME_TYPE);
$mime     = $finfo->file($templatePath);
$imgOrig  = match ($mime) {
    'image/jpeg' => imagecreatefromjpeg($templatePath),
    'image/png'  => imagecreatefrompng($templatePath),
    default      => null,
};

if ($imgOrig === false || $imgOrig === null) {
    jsonError('No se pudo cargar la imagen de plantilla.');
}

$imgW = imagesx($imgOrig);
$imgH = imagesy($imgOrig);

// Work on a true-color copy
$img = imagecreatetruecolor($imgW, $imgH);
imagecopy($img, $imgOrig, 0, 0, 0, 0, $imgW, $imgH);
imagedestroy($imgOrig);

// ── Find fonts ────────────────────────────────────────────────────────────────
$fontRegular = findFont(FONT_CANDIDATES);
$fontBold    = findFont(FONT_BOLD_CANDIDATES) ?? $fontRegular;

if ($fontRegular === null) {
    jsonError('No se encontró ninguna fuente TTF en el servidor.');
}

// ── Draw fields ───────────────────────────────────────────────────────────────
$fields = $body['fields'] ?? [];

if (!is_array($fields) || count($fields) === 0) {
    jsonError('No se recibió la configuración de los campos.');
}

foreach ($fields as $field) {
    $id      = (string)($field['id'] ?? '');
    $visible = (bool)($field['visible'] ?? true);

    if (!$visible || !isset($fieldValues[$id])) {
        continue;
    }

    $text    = $fieldValues[$id];
    if ($text === '') {
        continue;
    }

    // Coordinates stored as percentages (0–100)
    $xPct    = (float)($field['x'] ?? 50);
    $yPct    = (float)($field['y'] ?? 50);
    $x       = (int)($xPct / 100 * $imgW);
    $y       = (int)($yPct / 100 * $imgH);

    // Style
    $fontSize  = (int)($field['fontSize'] ?? 24);
    $bold      = (bool)($field['bold'] ?? false);
    $italic    = (bool)($field['italic'] ?? false);   // note: no separate italic font, we simulate slant
    $align     = (string)($field['align'] ?? 'center');
    $colorHex  = (string)($field['color'] ?? '#000000');
    $opacity   = (float)($field['opacity'] ?? 1.0);
    $maxWidthPct = (float)($field['maxWidthPct'] ?? 80);

    $font      = $bold ? $fontBold : $fontRegular;
    $maxWidth  = (int)($maxWidthPct / 100 * $imgW);

    [$r, $g, $b, $alpha] = parseColor($colorHex, $opacity);
    $color = imagecolorallocatealpha($img, $r, $g, $b, $alpha);

    // Word-wrap
    $lines     = wrapText($text, $font, $fontSize, $maxWidth);
    $lineCount = count($lines);
    $lineH     = (int)($fontSize * 1.4);
    $totalH    = $lineCount * $lineH;

    // Vertically center the block around y
    $startY = $y - (int)($totalH / 2) + $lineH;

    foreach ($lines as $i => $line) {
        $box  = imagettfbbox($fontSize, 0, $font, $line);
        $lineW = abs($box[4] - $box[0]);
        $drawX = match ($align) {
            'left'  => $x,
            'right' => $x - $lineW,
            default => $x - (int)($lineW / 2),   // center
        };
        $drawY = $startY + $i * $lineH;
        imagettftext($img, $fontSize, 0, $drawX, $drawY, $color, $font, $line);
    }
}

// ── Save output ───────────────────────────────────────────────────────────────
if (!is_dir(OUTPUT_DIR)) {
    mkdir(OUTPUT_DIR, 0755, true);
}

$outName = 'cert_' . bin2hex(random_bytes(8)) . '.png';
$outPath = OUTPUT_DIR . $outName;

imagesavealpha($img, true);
if (!imagepng($img, $outPath, 6)) {
    imagedestroy($img);
    jsonError('Error al guardar el certificado generado.', 500);
}
imagedestroy($img);

jsonOk(['url' => OUTPUT_URL . $outName, 'filename' => $outName]);
