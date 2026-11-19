<?php
$_s = setelan();
$_p = periode();
$_langkah = [['kriteria', 'Kriteria & bobot'], ['alternatif', 'Alternatif'], ['penilaian', 'Penilaian'], ['hitung', 'Perhitungan'], ['hasil', 'Hasil & ranking']];
$_cur = $_GET['page'] ?? 'dasbor';
$_flash = flash();
$_semua = q('SELECT id, nama FROM periode ORDER BY id DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title><?= e($title ?? 'Dasbor') ?> · SPK <?= e($_s['instansi']) ?></title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&family=Fira+Code:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=1">
</head>
<body>
<header class="atas">
  <a class="merek" href="<?= url('dasbor') ?>"><img src="assets/favicon.svg" alt="" width="36" height="36"><span><b>SPK Seleksi</b><small><?= e($_s['instansi']) ?></small></span></a>
  <?php if ($_semua): ?>
  <form class="pilih-periode" method="get">
    <input type="hidden" name="page" value="<?= e(in_array($_cur, ['periode', 'pengaturan', 'pengguna', 'profil'], true) ? 'dasbor' : $_cur) ?>">
    <label><span>Periode</span><select name="periode" onchange="this.form.submit()"><?php foreach ($_semua as $_x): ?><option value="<?= (int) $_x['id'] ?>" <?= $_p && (int) $_p['id'] === (int) $_x['id'] ? 'selected' : '' ?>><?= e($_x['nama']) ?></option><?php endforeach; ?></select></label>
  </form>
  <?php endif; ?>
  <nav class="menu-kanan">
    <a href="<?= url('periode') ?>" class="<?= $_cur === 'periode' ? 'aktif' : '' ?>"><?= icon('kalender', 17) ?><span>Periode</span></a>
    <?php if (is_admin()): ?><a href="<?= url('pengaturan') ?>" class="<?= $_cur === 'pengaturan' ? 'aktif' : '' ?>"><?= icon('setel', 17) ?><span>Pengaturan</span></a><a href="<?= url('pengguna') ?>" class="<?= $_cur === 'pengguna' ? 'aktif' : '' ?>"><?= icon('users', 17) ?><span>Pengguna</span></a><?php endif; ?>
    <a href="<?= url('profil') ?>" class="<?= $_cur === 'profil' ? 'aktif' : '' ?>" title="<?= e(user()['nama']) ?>"><?= icon('user', 17) ?><span>Akun</span></a>
    <form method="post" action="<?= url('logout') ?>"><?= csrf_field() ?><button class="ibtn" title="Keluar" aria-label="Keluar"><?= icon('keluar', 17) ?></button></form>
  </nav>
</header>
<?php if ($_p): ?>
<nav class="langkah" aria-label="Alur perhitungan">
  <a href="<?= url('dasbor') ?>" class="<?= $_cur === 'dasbor' ? 'aktif' : '' ?>"><i><?= icon('home', 15) ?></i><span>Ringkasan</span></a>
  <?php foreach ($_langkah as $_i => [$_k, $_l]): ?>
    <a href="<?= url($_k) ?>" class="<?= $_cur === $_k ? 'aktif' : '' ?>"><i><?= $_i + 1 ?></i><span><?= e($_l) ?></span></a>
  <?php endforeach; ?>
</nav>
<?php endif; ?>
<main class="isi">
  <div class="judul-hal">
    <div>
      <h1><?= e($title ?? '') ?></h1>
      <?php if (!empty($sub)): ?><p><?= $sub ?></p><?php endif; ?>
    </div>
    <?php if (!empty($actions)): ?><div class="aksi"><?= $actions ?></div><?php endif; ?>
  </div>
  <?php if ($_flash): ?><div class="pesan <?= e($_flash['type']) ?>" role="status"><?= icon($_flash['type'] === 'error' ? 'awas' : ($_flash['type'] === 'info' ? 'info' : 'centang')) ?> <span><?= e($_flash['msg']) ?></span></div><?php endif; ?>
