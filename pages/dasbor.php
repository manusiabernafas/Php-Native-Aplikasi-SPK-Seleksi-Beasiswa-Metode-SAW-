<?php
$p = wajib_periode();
$d = data_spk((int) $p['id']);
$h = $d['alternatif'] && $d['kriteria'] ? hitung($d, $p['metode']) : null;
$nAlt = count($d['alternatif']) + count($d['kurang']);
$cek = [
    ['Kriteria', count($d['kriteria']) . ' kriteria', count($d['kriteria']) >= 2, 'kriteria'],
    ['Total bobot', angka($d['total_bobot'], 2) . '%', abs($d['total_bobot'] - 100) < 0.001, 'kriteria'],
    ['Alternatif', $nAlt . ' alternatif', $nAlt >= 2, 'alternatif'],
    ['Nilai lengkap', count($d['alternatif']) . ' dari ' . $nAlt, !$d['kurang'] && $nAlt > 0, 'penilaian'],
];
$title = $p['nama'];
$sub = e($p['keterangan']) . ' · metode utama ' . e(strtoupper($p['metode'])) . ' · kuota ' . (int) $p['kuota'];
$actions = '<a class="btn" href="' . url('hitung') . '">' . icon('grafik') . 'Lihat perhitungan</a><a class="btn utama" href="' . url('hasil') . '">' . icon('bintang') . 'Hasil</a>';
require __DIR__ . '/../includes/header.php';
?>
<div class="cek-langkah">
  <?php foreach ($cek as [$l, $v, $ok, $hal]): ?>
    <a class="cek-item <?= $ok ? 'ok' : 'belum' ?>" href="<?= url($hal) ?>"><i><?= icon($ok ? 'centang' : 'awas', 16) ?></i><span><small><?= e($l) ?></small><b><?= e($v) ?></b></span></a>
  <?php endforeach; ?>
</div>
<?php if ($d['kurang']): ?><div class="pesan info"><?= icon('info') ?><span><?= count($d['kurang']) ?> alternatif belum lengkap nilainya dan tidak ikut dihitung: <?= e(implode(', ', array_map(fn($a) => $a['kode'] . ' ' . $a['nama'], $d['kurang']))) ?>. <a href="<?= url('penilaian') ?>">Lengkapi nilai</a></span></div><?php endif; ?>
<div class="grid dua">
  <section class="kartu">
    <div class="kartu-kepala"><h2>Peringkat teratas (<?= e(strtoupper($p['metode'])) ?>)</h2><a class="kecil" href="<?= url('hasil') ?>">Semua</a></div>
    <?php if ($h): $no = 0; ?>
      <ol class="podium">
        <?php foreach ($h['rank'] as $id => $r): if (++$no > 8) break; $a = array_values(array_filter($d['alternatif'], fn($x) => (int) $x['id'] === (int) $id))[0]; $maks = max($h['v']) ?: 1; ?>
          <li class="<?= $r <= $p['kuota'] ? 'lolos' : '' ?>"><span class="no"><?= $r ?></span><span class="nm"><b><?= e($a['nama']) ?></b><small><?= e($a['kode']) ?> · <?= e($a['keterangan']) ?></small></span><span class="batang"><i style="width:<?= round($h['v'][$id] / $maks * 100) ?>%"></i></span><span class="skor mono"><?= angka($h['v'][$id]) ?></span></li>
        <?php endforeach; ?>
      </ol>
    <?php else: ?><p class="muted">Lengkapi kriteria, alternatif, dan nilai untuk melihat peringkat.</p><?php endif; ?>
  </section>
  <section class="kartu">
    <div class="kartu-kepala"><h2>Kriteria & bobot</h2><a class="kecil" href="<?= url('kriteria') ?>">Atur</a></div>
    <div class="bobot-bar" role="img" aria-label="Komposisi bobot kriteria">
      <?php foreach ($d['kriteria'] as $i => $k): ?><i class="w<?= $i % 6 ?>" style="width:<?= $d['total_bobot'] > 0 ? round($k['bobot'] / $d['total_bobot'] * 100, 2) : 0 ?>%" title="<?= e($k['kode'] . ' ' . $k['nama']) ?>"></i><?php endforeach; ?>
    </div>
    <ul class="legenda">
      <?php foreach ($d['kriteria'] as $i => $k): ?><li><i class="w<?= $i % 6 ?>"></i><span><b class="mono"><?= e($k['kode']) ?></b> <?= e($k['nama']) ?></span><span class="chip <?= $k['jenis'] === 'benefit' ? 'lime' : 'koral' ?>"><?= e($k['jenis']) ?></span><b class="mono"><?= angka($k['bobot'], 0) ?>%</b></li><?php endforeach; ?>
    </ul>
  </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
