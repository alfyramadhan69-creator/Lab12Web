<?php
ob_start(); // dibutuhkan untuk redirect
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
]);

const BASE_URL = '/lab10_php_oop/';

require_once __DIR__ . "/class/Database.php";
require_once __DIR__ . "/class/Form.php";
require_once __DIR__ . "/class/Helper.php";
require_once __DIR__ . "/class/Auth.php";

$path = $_SERVER["PATH_INFO"] ?? "/artikel/index";
$segments = array_values(array_filter(explode("/", trim($path, "/"))));
$module = $segments[0] ?? "artikel";
$page = $segments[1] ?? "index";

$routes = [
    "artikel/index"    => __DIR__ . "/module/artikel/index.php",
    "artikel/tambah"   => __DIR__ . "/module/artikel/tambah.php",
    "artikel/ubah"     => __DIR__ . "/module/artikel/ubah.php",
    "artikel/api-demo" => __DIR__ . "/module/artikel/api-demo.php",
    "barang/index"     => __DIR__ . "/module/barang/index.php",
    "barang/tambah"    => __DIR__ . "/module/barang/tambah.php",
    "barang/ubah"      => __DIR__ . "/module/barang/ubah.php",
    "barang/hapus"     => __DIR__ . "/module/barang/hapus.php",
    "auth/register"    => __DIR__ . "/module/auth/register.php",
    "auth/login"       => __DIR__ . "/module/auth/login.php",
    "auth/logout"      => __DIR__ . "/module/auth/logout.php",
    "dashboard/index"  => __DIR__ . "/module/dashboard/index.php",
    "dashboard/profil" => __DIR__ . "/module/dashboard/profil.php",
    "admin/kelola"     => __DIR__ . "/module/admin/kelola.php",
];

// rute yang wajib login
$protectedRoutes = [
    "dashboard/index",
    "dashboard/profil",
    "artikel/tambah",
    "artikel/ubah",
    "barang/tambah",
    "barang/ubah",
    "barang/hapus",
    "admin/kelola",
];

// rute yang wajib role tertentu
$roleRoutes = [
    "admin/kelola" => "admin",
];

$routeKey = $module . "/" . $page;
$ditemukan = count($segments) <= 2 && isset($routes[$routeKey]);

if (!$ditemukan) {
    http_response_code(404);
} else {
    if (in_array($routeKey, $protectedRoutes, true)) {
        Auth::requireLogin();
    }
    if (isset($roleRoutes[$routeKey])) {
        Auth::requireRole($roleRoutes[$routeKey]);
    }
}

include __DIR__ . "/template/header.php";
if ($ditemukan) {
    try {
        require $routes[$routeKey];
    } catch (Throwable $e) {
        error_log($e->getMessage());
        http_response_code(500);
        echo "<h2>Terjadi kesalahan</h2><p>Permintaan tidak dapat diproses. Silakan coba lagi.</p>";
    }
} else {
    echo "<h2>404 - Modul atau halaman tidak ditemukan</h2>";
}
include __DIR__ . "/template/footer.php";