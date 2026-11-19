<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/spk.php';

$publik = ['login', 'umum'];
$routes = [
    'login'      => 'pages/login.php',
    'logout'     => 'pages/logout.php',
    'umum'       => 'pages/umum.php',        // hasil seleksi untuk publik (bila diizinkan)
    'dasbor'     => 'pages/dasbor.php',
    'periode'    => 'pages/periode.php',
    'kriteria'   => 'pages/kriteria.php',
    'alternatif' => 'pages/alternatif.php',
    'penilaian'  => 'pages/penilaian.php',
    'hitung'     => 'pages/hitung.php',
    'hasil'      => 'pages/hasil.php',
    'cetak'      => 'pages/cetak.php',
    'pengaturan' => 'pages/pengaturan.php',
    'pengguna'   => 'pages/pengguna.php',
    'profil'     => 'pages/profil.php',
];
$page = $_GET['page'] ?? 'dasbor';
if (!isset($routes[$page])) {
    http_response_code(404);
    $page = 'dasbor';
}
if (!in_array($page, $publik, true)) require_login();
verify_csrf();
require __DIR__ . '/' . $routes[$page];
