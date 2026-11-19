<?php
// Hasil seleksi untuk umum (tanpa login), hanya bila periode diizinkan tampil publik
$p = q('SELECT * FROM periode WHERE id = ? AND publik = 1', [(int) ($_GET['id'] ?? 0)])->fetch();
if (!$p) { http_response_code(404); exit('Hasil seleksi tidak ditemukan atau belum diumumkan.'); }
$d = data_spk((int) $p['id']);
$h = $d['alternatif'] && $d['kriteria'] ? hitung($d, $p['metode']) : null;
$byId = array_column($d['alternatif'], null, 'id');
$s = setelan();
$cari = trim((string) ($_GET['cari'] ?? ''));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Hasil <?= e($p['nama']) ?> · <?= e($s['instansi']) ?></title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&family=Fira+Code:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=1">
</head>
<body>
<main class="isi umum">
  <p class="kecil muted"><?= e($s['instansi']) ?></p>
  <h1><?= e($p['nama']) ?></h1>
  <p class="muted"><?= e($p['keterangan']) ?> · <?= (int) $p['kuota'] ?> penerima · metode <?= e(strtoupper($p['metode'])) ?></p>
  <form method="get" class="cari-umum"><input type="hidden" name="page" value="umum"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><input name="cari" value="<?= e($cari) ?>" placeholder="Cari nama" aria-label="Cari nama"><button class="btn"><?= icon('cari') ?>Cari</button></form>
  <?php if ($h): ?>
  <section class="kartu rata"><div class="tabel-wrap"><table class="tabel hasil">
    <thead><tr><th class="tengah">#</th><th>Nama</th><th>Keterangan</th><th class="kanan">Nilai</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($h['rank'] as $id => $r): $a = $byId[$id]; if ($cari !== '' && mb_stripos($a['nama'], $cari) === false) continue; ?>
      <tr class="<?= $r <= $p['kuota'] ? 'lolos' : '' ?>"><td class="tengah"><span class="medali r<?= min($r, 4) ?>"><?= $r ?></span></td><td><b><?= e($a['nama']) ?></b></td><td class="muted"><?= e($a['keterangan']) ?></td><td class="kanan mono"><?= angka($h['v'][$id]) ?></td><td><?= $r <= $p['kuota'] ? '<span class="chip lime">Diterima</span>' : '<span class="chip abu">Tidak diterima</span>' ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div></section>
  <?php endif; ?>
  <p class="kecil muted">Penilaian memakai kriteria: <?= e(implode(', ', array_map(fn($k) => $k['nama'] . ' (' . angka($k['bobot'], 0) . '%)', $d['kriteria']))) ?>.</p>
</main>
</body>
</html>
