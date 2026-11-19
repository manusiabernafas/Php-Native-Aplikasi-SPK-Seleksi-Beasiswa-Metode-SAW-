<?php
$p = wajib_periode();
$metode = isset(METODE[$_GET['metode'] ?? '']) ? $_GET['metode'] : $p['metode'];
$d = data_spk((int) $p['id']);
$subk = sub_kriteria((int) $p['id']);
$K = $d['kriteria']; $A = $d['alternatif'];
$h = $K && $A ? hitung($d, $metode) : null;
$title = 'Langkah 4 · Perhitungan';
$sub = 'Semua langkah ditampilkan agar hasil bisa diperiksa ulang secara manual.';
require __DIR__ . '/../includes/header.php';

function tabel_matriks(array $K, array $A, callable $sel, string $kepalaKiri = 'Alternatif', ?callable $akhir = null, string $judulAkhir = ''): string
{
    ob_start(); ?>
  <div class="tabel-wrap"><table class="tabel angka-tabel">
    <thead><tr><th><?= e($kepalaKiri) ?></th><?php foreach ($K as $k): ?><th class="kanan mono"><?= e($k['kode']) ?></th><?php endforeach; ?><?= $akhir ? '<th class="kanan">' . e($judulAkhir) . '</th>' : '' ?></tr></thead>
    <tbody><?php foreach ($A as $a): ?><tr><th scope="row" class="mono"><?= e($a['kode']) ?></th><?php foreach ($K as $k): ?><td class="kanan mono"><?= $sel($a, $k) ?></td><?php endforeach; ?><?= $akhir ? '<td class="kanan mono tebal">' . $akhir($a) . '</td>' : '' ?></tr><?php endforeach; ?></tbody>
  </table></div>
<?php return ob_get_clean();
}
?>
<nav class="tab-metode" aria-label="Metode">
  <?php foreach (METODE as $k => $l): ?><a href="<?= url('hitung', ['metode' => $k]) ?>" class="<?= $metode === $k ? 'aktif' : '' ?>"><?= e($l) ?><?= $p['metode'] === $k ? ' <small>utama</small>' : '' ?></a><?php endforeach; ?>
</nav>
<?php if ($d['kurang']): ?><div class="pesan info"><?= icon('info') ?><span>Tidak ikut dihitung karena nilainya belum lengkap: <?= e(implode(', ', array_map(fn($a) => $a['kode'], $d['kurang']))) ?>.</span></div><?php endif; ?>
<?php if (!$h): ?>
  <div class="pesan info"><?= icon('info') ?><span>Belum bisa dihitung. Pastikan ada kriteria dan minimal satu alternatif dengan nilai lengkap.</span></div>
<?php else: ?>
<section class="kartu langkah-hitung">
  <h2><span class="nomor">a</span> Bobot kriteria (w)</h2>
  <p class="rumus-teks">w<sub>j</sub> = bobot<sub>j</sub> / &Sigma; bobot = bobot<sub>j</sub> / <?= angka($d['total_bobot'], 2) ?></p>
  <div class="tabel-wrap"><table class="tabel angka-tabel"><thead><tr><th>Kode</th><th>Kriteria</th><th>Jenis</th><th class="kanan">Bobot</th><th class="kanan">w</th></tr></thead><tbody>
    <?php foreach ($K as $k): ?><tr><td class="mono"><?= e($k['kode']) ?></td><td><?= e($k['nama']) ?></td><td><span class="chip <?= $k['jenis'] === 'benefit' ? 'lime' : 'koral' ?>"><?= e($k['jenis']) ?></span></td><td class="kanan mono"><?= angka($k['bobot'], 2) ?></td><td class="kanan mono"><?= angka($d['w'][$k['id']]) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<section class="kartu langkah-hitung">
  <h2><span class="nomor">b</span> Matriks keputusan (X)</h2>
  <?= tabel_matriks($K, $A, fn($a, $k) => angka_pendek($d['x'][$a['id']][$k['id']])) ?>
</section>
<?php if ($metode === 'saw'): ?>
  <section class="kartu langkah-hitung">
    <h2><span class="nomor">c</span> Normalisasi (R)</h2>
    <p class="rumus-teks">Benefit: r<sub>ij</sub> = x<sub>ij</sub> / max x<sub>j</sub> &nbsp;·&nbsp; Cost: r<sub>ij</sub> = min x<sub>j</sub> / x<sub>ij</sub></p>
    <p class="kecil muted">Pembanding: <?= implode(' · ', array_map(fn($k) => '<b class="mono">' . e($k['kode']) . '</b> ' . ($k['jenis'] === 'benefit' ? 'max' : 'min') . ' = ' . angka_pendek($h['acuan'][$k['id']]), $K)) ?></p>
    <?= tabel_matriks($K, $A, fn($a, $k) => angka($h['r'][$a['id']][$k['id']])) ?>
  </section>
  <section class="kartu langkah-hitung">
    <h2><span class="nomor">d</span> Nilai preferensi (V)</h2>
    <p class="rumus-teks">V<sub>i</sub> = &Sigma; w<sub>j</sub> &times; r<sub>ij</sub></p>
    <?= tabel_matriks($K, $A, fn($a, $k) => angka($d['w'][$k['id']] * $h['r'][$a['id']][$k['id']]), 'w × r', fn($a) => angka($h['v'][$a['id']]), 'V') ?>
  </section>
<?php else: ?>
  <section class="kartu langkah-hitung">
    <h2><span class="nomor">c</span> Normalisasi (R)</h2>
    <p class="rumus-teks">r<sub>ij</sub> = x<sub>ij</sub> / &radic;(&Sigma; x<sub>ij</sub><sup>2</sup>)</p>
    <p class="kecil muted">Pembagi: <?= implode(' · ', array_map(fn($k) => '<b class="mono">' . e($k['kode']) . '</b> ' . angka($h['pembagi'][$k['id']]), $K)) ?></p>
    <?= tabel_matriks($K, $A, fn($a, $k) => angka($h['r'][$a['id']][$k['id']])) ?>
  </section>
  <section class="kartu langkah-hitung">
    <h2><span class="nomor">d</span> Normalisasi terbobot (Y)</h2>
    <p class="rumus-teks">y<sub>ij</sub> = w<sub>j</sub> &times; r<sub>ij</sub></p>
    <?= tabel_matriks($K, $A, fn($a, $k) => angka($h['y'][$a['id']][$k['id']])) ?>
  </section>
  <section class="kartu langkah-hitung">
    <h2><span class="nomor">e</span> Solusi ideal positif (A<sup>+</sup>) & negatif (A<sup>-</sup>)</h2>
    <p class="rumus-teks">Benefit: A<sup>+</sup> = max y, A<sup>-</sup> = min y &nbsp;·&nbsp; Cost: A<sup>+</sup> = min y, A<sup>-</sup> = max y</p>
    <div class="tabel-wrap"><table class="tabel angka-tabel"><thead><tr><th></th><?php foreach ($K as $k): ?><th class="kanan mono"><?= e($k['kode']) ?></th><?php endforeach; ?></tr></thead><tbody>
      <tr><th class="mono">A+</th><?php foreach ($K as $k): ?><td class="kanan mono"><?= angka($h['plus'][$k['id']]) ?></td><?php endforeach; ?></tr>
      <tr><th class="mono">A-</th><?php foreach ($K as $k): ?><td class="kanan mono"><?= angka($h['minus'][$k['id']]) ?></td><?php endforeach; ?></tr>
    </tbody></table></div>
  </section>
  <section class="kartu langkah-hitung">
    <h2><span class="nomor">f</span> Jarak & nilai preferensi (V)</h2>
    <p class="rumus-teks">D<sub>i</sub><sup>+</sup> = &radic;&Sigma;(y<sub>ij</sub> - A<sub>j</sub><sup>+</sup>)<sup>2</sup> &nbsp;·&nbsp; D<sub>i</sub><sup>-</sup> = &radic;&Sigma;(y<sub>ij</sub> - A<sub>j</sub><sup>-</sup>)<sup>2</sup> &nbsp;·&nbsp; V<sub>i</sub> = D<sub>i</sub><sup>-</sup> / (D<sub>i</sub><sup>-</sup> + D<sub>i</sub><sup>+</sup>)</p>
    <div class="tabel-wrap"><table class="tabel angka-tabel"><thead><tr><th>Alternatif</th><th class="kanan">D+</th><th class="kanan">D-</th><th class="kanan">V</th></tr></thead><tbody>
      <?php foreach ($A as $a): ?><tr><th class="mono"><?= e($a['kode']) ?></th><td class="kanan mono"><?= angka($h['dplus'][$a['id']]) ?></td><td class="kanan mono"><?= angka($h['dmin'][$a['id']]) ?></td><td class="kanan mono tebal"><?= angka($h['v'][$a['id']]) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  </section>
<?php endif; ?>
<section class="kartu langkah-hitung">
  <h2><span class="nomor">&#10003;</span> Peringkat <?= e(strtoupper($metode)) ?></h2>
  <a class="btn utama" href="<?= url('hasil', ['metode' => $metode]) ?>"><?= icon('bintang') ?>Lihat hasil & cetak laporan</a>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
