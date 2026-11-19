<?php
$p = wajib_periode();
$metode = isset(METODE[$_GET['metode'] ?? '']) ? $_GET['metode'] : $p['metode'];
$d = data_spk((int) $p['id']);
if (!$d['alternatif'] || !$d['kriteria']) redirect('hasil');
$h = hitung($d, $metode);
$byId = array_column($d['alternatif'], null, 'id');
$s = setelan();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title>Laporan <?= e($p['nama']) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&family=Fira+Code:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/cetak.css?v=1">
</head>
<body>
<div class="alat"><button onclick="window.print()">Cetak / simpan PDF</button></div>
<article class="lembar">
  <header class="kop"><h1><?= e(strtoupper($s['instansi'])) ?></h1><p><?= e($s['alamat']) ?></p></header>
  <h2>LAPORAN HASIL SELEKSI</h2>
  <p class="tengah"><b><?= e($p['nama']) ?></b><br>Metode <?= e(METODE[$metode]) ?> · <?= count($d['alternatif']) ?> alternatif · kuota <?= (int) $p['kuota'] ?></p>
  <h3>A. Kriteria dan bobot</h3>
  <table><thead><tr><th>Kode</th><th>Kriteria</th><th>Jenis</th><th>Bobot</th><th>w</th></tr></thead><tbody>
    <?php foreach ($d['kriteria'] as $k): ?><tr><td><?= e($k['kode']) ?></td><td><?= e($k['nama']) ?></td><td><?= e(ucfirst($k['jenis'])) ?></td><td class="kanan"><?= angka($k['bobot'], 2) ?>%</td><td class="kanan"><?= angka($d['w'][$k['id']]) ?></td></tr><?php endforeach; ?>
  </tbody></table>
  <h3>B. Peringkat akhir</h3>
  <table><thead><tr><th>No</th><th>Kode</th><th>Nama</th><th>Keterangan</th><th>Nilai V</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($h['rank'] as $id => $r): ?><tr class="<?= $r <= $p['kuota'] ? 'lolos' : '' ?>"><td class="tengah"><?= $r ?></td><td><?= e($byId[$id]['kode']) ?></td><td><?= e($byId[$id]['nama']) ?></td><td><?= e($byId[$id]['keterangan']) ?></td><td class="kanan"><?= angka($h['v'][$id]) ?></td><td><?= $r <= $p['kuota'] ? 'Diterima' : '-' ?></td></tr><?php endforeach; ?>
  </tbody></table>
  <?php if ($d['kurang']): ?><p class="kecil">Tidak dihitung karena data belum lengkap: <?= e(implode(', ', array_map(fn($a) => $a['kode'] . ' ' . $a['nama'], $d['kurang']))) ?>.</p><?php endif; ?>
  <footer class="ttd"><p><?= e($s['kota']) ?>, <?= e(tgl(date('Y-m-d'))) ?><br><?= e($s['jabatan']) ?>,</p><p class="nama"><?= e($s['penanggung_jawab']) ?></p><p><?= $s['nip'] ? 'NIP. ' . e($s['nip']) : '' ?></p></footer>
</article>
</body>
</html>
