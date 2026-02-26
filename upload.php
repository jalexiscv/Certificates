<?php
/**
 * upload.php
 * AJAX endpoint — receives a template image, validates it and stores it.
 * Returns JSON: { success, filename, url } or { error }
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

// ── Config ────────────────────────────────────────────────────────────────────
const MAX_SIZE      = 10 * 1024 * 1024; // 10 MB
const ALLOWED_MIME  = ['image/jpeg', 'image/png'];
const UPLOAD_DIR    = __DIR__ . '/uploads/templates/';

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

// ── Validate request ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Método no permitido.', 405);
}

if (empty($_FILES['template'])) {
    jsonError('No se recibió ningún archivo.');
}

$file = $_FILES['template'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    $msgs = [
        UPLOAD_ERR_INI_SIZE   => 'El archivo supera upload_max_filesize.',
        UPLOAD_ERR_FORM_SIZE  => 'El archivo supera MAX_FILE_SIZE del formulario.',
        UPLOAD_ERR_PARTIAL    => 'El archivo se subió parcialmente.',
        UPLOAD_ERR_NO_FILE    => 'No se seleccionó ningún archivo.',
        UPLOAD_ERR_NO_TMP_DIR => 'Falta la carpeta temporal.',
        UPLOAD_ERR_CANT_WRITE => 'Error al escribir en disco.',
        UPLOAD_ERR_EXTENSION  => 'Extensión PHP bloqueó la subida.',
    ];
    jsonError($msgs[$file['error']] ?? 'Error desconocido al subir.');
}

// Size check
if ($file['size'] > MAX_SIZE) {
    jsonError('El archivo supera el límite de 10 MB.');
}

// Real MIME check (not just extension)
$finfo    = new finfo(FILEINFO_MIME_TYPE);
$realMime = $finfo->file($file['tmp_name']);

if (!in_array($realMime, ALLOWED_MIME, true)) {
    jsonError('Solo se aceptan imágenes JPG o PNG.');
}

// ── Save file ─────────────────────────────────────────────────────────────────
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

$ext      = $realMime === 'image/png' ? 'png' : 'jpg';
$filename = 'tpl_' . bin2hex(random_bytes(8)) . '.' . $ext;
$dest     = UPLOAD_DIR . $filename;

if (!move_uploaded_file($file['tmp_name'], $dest)) {
    jsonError('No se pudo guardar el archivo en el servidor.', 500);
}

// Return relative URL so the browser can display the preview
$url = 'uploads/templates/' . $filename;

jsonOk(['filename' => $filename, 'url' => $url]);
