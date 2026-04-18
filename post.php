<?php

// === KONFIGURASI ===
define('SAVE_DIR', __DIR__ . '/captured/');
define('LOG_FILE', __DIR__ . '/Log.log');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // Maksimal 5MB per gambar
define('ALLOWED_ORIGIN', '*'); // Ganti '*' dengan domain spesifik jika perlu

// === HEADER KEAMANAN ===
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: ' . ALLOWED_ORIGIN);
header('X-Content-Type-Options: nosniff');

// === FUNGSI LOGGING ===
function writeLog($message) {
    $timestamp = date('d-M-Y H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    error_log("[{$timestamp}] [IP: {$ip}] {$message}\n", 3, LOG_FILE);
}

// === FUNGSI RESPONSE JSON ===
function sendResponse($success, $message, $code = 200) {
    http_response_code($code);
    echo json_encode(['success' => $success, 'message' => $message]);
    exit();
}

// === HANYA TERIMA METHOD POST ===
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Method tidak diizinkan.', 405);
}

// === VALIDASI INPUT ===
if (!isset($_POST['cat']) || empty(trim($_POST['cat']))) {
    writeLog("Permintaan diterima tanpa data gambar.");
    sendResponse(false, 'Data gambar tidak ditemukan.', 400);
}

$imageData = trim($_POST['cat']);

// === VALIDASI FORMAT BASE64 DATA URI ===
// Format yang valid: data:image/png;base64,xxxxx  atau  data:image/jpeg;base64,xxxxx
if (!preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,/i', $imageData)) {
    writeLog("Format data tidak valid dari IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    sendResponse(false, 'Format data gambar tidak valid.', 400);
}

// === PISAHKAN HEADER DAN DATA BASE64 ===
$commaPos = strpos($imageData, ',');
if ($commaPos === false) {
    sendResponse(false, 'Data gambar rusak atau tidak lengkap.', 400);
}

$base64Data = substr($imageData, $commaPos + 1);

// === VALIDASI BASE64 MURNI ===
if (!preg_match('/^[a-zA-Z0-9+\/=]+$/', $base64Data)) {
    writeLog("Data base64 mengandung karakter tidak valid.");
    sendResponse(false, 'Data gambar mengandung karakter tidak valid.', 400);
}

// === DECODE BASE64 ===
$decodedData = base64_decode($base64Data, true);
if ($decodedData === false) {
    writeLog("Gagal mendekode data base64.");
    sendResponse(false, 'Gagal memproses data gambar.', 400);
}

// === CEK UKURAN FILE ===
if (strlen($decodedData) > MAX_FILE_SIZE) {
    writeLog("Ukuran file melebihi batas maksimal.");
    sendResponse(false, 'Ukuran gambar terlalu besar (maks 5MB).', 413);
}

// === BUAT DIREKTORI PENYIMPANAN JIKA BELUM ADA ===
if (!is_dir(SAVE_DIR)) {
    if (!mkdir(SAVE_DIR, 0755, true)) {
        writeLog("Gagal membuat direktori penyimpanan.");
        sendResponse(false, 'Gagal menyiapkan penyimpanan server.', 500);
    }
}

// === SIMPAN FILE ===
$date     = date('d-M-Y_H-i-s');
$filename = 'cam_' . $date . '_' . bin2hex(random_bytes(4)) . '.png';
$filepath = SAVE_DIR . $filename;

$bytesWritten = file_put_contents($filepath, $decodedData);

if ($bytesWritten === false || $bytesWritten === 0) {
    writeLog("Gagal menyimpan file: {$filename}");
    sendResponse(false, 'Gagal menyimpan gambar di server.', 500);
}

// === LOG KEBERHASILAN ===
writeLog("Gambar berhasil disimpan: {$filename} ({$bytesWritten} bytes)");

sendResponse(true, 'Gambar berhasil diterima.');
?>
