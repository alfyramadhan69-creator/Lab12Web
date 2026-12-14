<?php
require_once __DIR__ . '/../class/Database.php';
require_once __DIR__ . '/../class/Helper.php';

header('Content-Type: application/json; charset=utf-8');

function kirimJson($status, array $body)
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    kirimJson(405, ['success' => false, 'message' => 'Method tidak diizinkan']);
}

try {
    $db = new Database();

    if ($method === 'GET') {
        kirimJson(200, ['success' => true, 'data' => $db->getAllArticles()]);
    }

    // ---- POST: wajib login dan token CSRF ----
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
    }
    if (!isset($_SESSION['user'])) {
        kirimJson(401, ['success' => false, 'message' => 'Silakan login terlebih dahulu']);
    }
    if (!Helper::csrfValid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        kirimJson(403, ['success' => false, 'message' => 'Token keamanan tidak valid']);
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        kirimJson(400, ['success' => false, 'message' => 'Body request harus berupa JSON']);
    }
    $judul = is_string($input['judul'] ?? null) ? trim($input['judul']) : '';
    $isi   = is_string($input['isi'] ?? null) ? trim($input['isi']) : '';

    if ($judul === '' || $isi === '') {
        kirimJson(400, ['success' => false, 'message' => 'Judul dan isi wajib diisi']);
    }
    if (mb_strlen($judul) > 150 || mb_strlen($isi) > 5000) {
        kirimJson(400, ['success' => false, 'message' => 'Judul maksimal 150 karakter dan isi maksimal 5000 karakter']);
    }

    $id = $db->insertArticle($judul, $isi);
    if ($id === false) {
        kirimJson(500, ['success' => false, 'message' => 'Gagal menyimpan artikel']);
    }
    kirimJson(201, ['success' => true, 'message' => 'Artikel berhasil ditambahkan', 'id' => $id]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    kirimJson(500, ['success' => false, 'message' => 'Terjadi kesalahan pada server']);
}