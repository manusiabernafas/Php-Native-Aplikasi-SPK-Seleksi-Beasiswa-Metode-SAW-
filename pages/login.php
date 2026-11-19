<?php
if (user()) redirect('dasbor');
$err = null;
$username = strtolower(trim((string) ($_POST['username'] ?? '')));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kunci = 'login:' . ip();
    if (coba_terkunci($kunci, 5, 600)) {
        $err = 'Terlalu banyak percobaan masuk. Coba lagi 10 menit lagi.';
    } else {
        $u = q('SELECT * FROM pengguna WHERE username = ?', [$username])->fetch();
        if (!$u || !password_verify((string) ($_POST['password'] ?? ''), $u['password'])) {
            coba_gagal($kunci, 600);
            $err = 'Username atau kata sandi salah.';
        } elseif (!$u['aktif']) {
            $err = 'Akun ini dinonaktifkan.';
        } else {
            coba_reset($kunci);
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int) $u['id'], 'nama' => $u['nama'], 'username' => $u['username'], 'role' => $u['role']];
            redirect('dasbor');
        }
    }
}
$f = flash();
$s = setelan();
$pub = q('SELECT id, nama FROM periode WHERE publik = 1 ORDER BY id DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Masuk · SPK <?= e($s['instansi']) ?></title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&family=Fira+Code:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=1">
</head>
<body class="hal-masuk">
<div class="masuk-wrap">
  <section class="masuk-info">
    <img src="assets/favicon.svg" alt="" width="48" height="48">
    <h1>Sistem Pendukung Keputusan</h1>
    <p>Seleksi yang adil dan bisa dipertanggungjawabkan: setiap langkah perhitungan SAW dan TOPSIS ditampilkan apa adanya.</p>
    <div class="rumus" aria-hidden="true"><span>V<sub>i</sub> = &Sigma; w<sub>j</sub> r<sub>ij</sub></span><span>V<sub>i</sub> = D<sub>i</sub><sup>-</sup> / (D<sub>i</sub><sup>+</sup> + D<sub>i</sub><sup>-</sup>)</span></div>
    <?php if ($pub): ?><p class="kecil">Hasil seleksi: <?php foreach ($pub as $x): ?><a href="<?= url('umum', ['id' => $x['id']]) ?>"><?= e($x['nama']) ?></a> <?php endforeach; ?></p><?php endif; ?>
  </section>
  <form method="post" class="kartu masuk-form">
    <?= csrf_field() ?>
    <h2>Masuk</h2>
    <p class="muted kecil"><?= e($s['instansi']) ?></p>
    <?php if ($f): ?><div class="pesan <?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="pesan error" role="alert"><?= icon('awas') ?><span><?= e($err) ?></span></div><?php endif; ?>
    <label class="f"><span>Username</span><input name="username" value="<?= e($username) ?>" autocomplete="username" required autofocus></label>
    <label class="f"><span>Kata sandi</span><input name="password" type="password" autocomplete="current-password" required></label>
    <button class="btn utama blok">Masuk</button>
  </form>
</div>
</body>
</html>
