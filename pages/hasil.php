<?php
$p = wajib_periode();
$metode = isset(METODE[$_GET['metode'] ?? '']) ? $_GET['metode'] : $p['metode'];
$d = data_spk((int) $p['id']);
$saw = $d['alternatif'] && $d['kriteria'] ? hitung_saw($d) : null;
$top = $d['alternatif'] && $d['kriteria'] ? hitung_topsis($d) : null;
$h = $metode === 'topsis' ? $top : $saw;
$byId = array_column($d['alternatif'], null, 'id');
if ($h && ($_GET['unduh'] ?? '') === 'csv') {
    $out = [['peringkat', 'kode', 'nama', 'keterangan', 'skor_' . $metode, 'peringkat_saw', 'peringkat_topsis', 'status']];
    foreach ($h['rank'] as $id => $r) $out[] = [$r, $byId[$id]['kode'], $byId[$id]['nama'], $byId[$id]['keterangan'], round($h['v'][$id], 6), $saw['rank'][$id], $top['rank'][$id], $r <= $p['kuota'] ? 'Diterima' : 'Tidak diterima'];
    kirim_csv('hasil-' . $metode . '-' . preg_replace('/\W+/', '-', strtolower($p['nama'])) . '.csv', $out);
}
$sama = $h ? count(array_filter(array_keys($h['rank']), fn($id) => $saw['rank'][$id] === $top['rank'][$id])) : 0;
$title = 'Langkah 5 · Hasil & ranking';
$sub = 'Metode ' . e(strtoupper($metode)) . ' · kuota <b>' . (int) $p['kuota'] . '</b> penerima' . ($h ? ' · peringkat SAW dan TOPSIS sama untuk ' . $sama . ' dari ' . count($h['rank']) . ' alternatif' : '');
$actions = $h ? '<a class="btn" href="' . url('hasil', ['metode' => $metode, 'unduh' => 'csv']) . '">' . icon('unduh') . 'CSV</a><a class="btn utama" href="' . url('cetak', ['metode' => $metode]) . '" target="_blank">' . icon('cetak') . 'Cetak laporan</a>' : '';
require __DIR__ . '/../includes/header.php';
?>
<nav class="tab-metode"><?php foreach (METODE as $k => $l): ?><a href="<?= url('hasil', ['metode' => $k]) ?>" class="<?= $metode === $k ? 'aktif' : '' ?>"><?= e($l) ?><?= $p['metode'] === $k ? ' <small>utama</small>' : '' ?></a><?php endforeach; ?></nav>
<?php if (!$h): ?><div class="pesan info"><?= icon('info') ?><span>Belum ada hasil. Lengkapi langkah 1-3.</span></div>
<?php else: $maks = max($h['v']) ?: 1; ?>
<section class="kartu rata">
  <div class="tabel-wrap"><table class="tabel hasil">
    <thead><tr><th class="tengah">#</th><th>Alternatif</th><th>Skor <?= e(strtoupper($metode)) ?></th><th class="tengah">SAW</th><th class="tengah">TOPSIS</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($h['rank'] as $id => $r): $a = $byId[$id]; $lolos = $r <= $p['kuota']; ?>
      <tr class="<?= $lolos ? 'lolos' : '' ?>">
        <td class="tengah"><span class="medali r<?= min($r, 4) ?>"><?= $r ?></span></td>
        <td><b><?= e($a['nama']) ?></b><div class="kecil muted"><span class="mono"><?= e($a['kode']) ?></span> · <?= e($a['keterangan']) ?></div></td>
        <td><div class="skor-sel"><span class="batang"><i style="width:<?= round($h['v'][$id] / $maks * 100, 1) ?>%"></i></span><b class="mono"><?= angka($h['v'][$id]) ?></b></div></td>
        <td class="tengah mono"><?= $saw['rank'][$id] ?></td><td class="tengah mono"><?= $top['rank'][$id] ?></td>
        <td><?= $lolos ? '<span class="chip lime">Diterima</span>' : '<span class="chip abu">Cadangan / tidak</span>' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
