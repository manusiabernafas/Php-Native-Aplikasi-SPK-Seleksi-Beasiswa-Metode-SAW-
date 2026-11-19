<?php
$p = wajib_periode();
$pid = (int) $p['id'];
$kriteria = q('SELECT * FROM kriteria WHERE periode_id = ? ORDER BY urutan, id', [$pid])->fetchAll();
$alt = q('SELECT * FROM alternatif WHERE periode_id = ? ORDER BY LENGTH(kode), kode', [$pid])->fetchAll();
$subk = sub_kriteria($pid);
$x = [];
foreach (q('SELECT n.* FROM nilai n JOIN alternatif a ON a.id = n.alternatif_id WHERE a.periode_id = ?', [$pid])->fetchAll() as $r) $x[$r['alternatif_id']][$r['kriteria_id']] = $r['nilai'];
$salah = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $masuk = (array) ($_POST['n'] ?? []);
    $altIds = array_column($alt, 'id'); $kId = array_column($kriteria, null, 'id');
    $simpan = []; $hapus = [];
    foreach ($masuk as $aid => $baris) {
        if (!in_array((int) $aid, array_map('intval', $altIds), true) || !is_array($baris)) continue;
        foreach ($baris as $kid => $v) {
            if (!isset($kId[(int) $kid])) continue;
            $k = $kId[(int) $kid];
            $v = trim((string) $v);
            if ($v === '') { $hapus[] = [(int) $aid, (int) $kid]; continue; }
            $n = baca_angka($v);
            $okPilihan = $k['tipe'] !== 'pilihan' || array_filter($subk[$k['id']] ?? [], fn($s) => $n !== null && abs((float) $s['nilai'] - $n) < 1e-9);
            if ($n === null || $n < 0 || $n > 1e9 || !$okPilihan) { $salah[(int) $aid][(int) $kid] = $v; continue; }
            $simpan[] = [(int) $aid, (int) $kid, $n];
        }
    }
    if ($salah) {
        // Tampilkan kembali isian beserta sel yang salah; tidak ada yang disimpan
        foreach ($masuk as $aid => $baris) foreach ((array) $baris as $kid => $v) $x[(int) $aid][(int) $kid] = $v;
    } else {
        db()->beginTransaction();
        foreach ($simpan as [$a, $k, $n]) q('INSERT INTO nilai (alternatif_id, kriteria_id, nilai) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)', [$a, $k, $n]);
        foreach ($hapus as [$a, $k]) q('DELETE FROM nilai WHERE alternatif_id = ? AND kriteria_id = ?', [$a, $k]);
        db()->commit();
        flash(count($simpan) . ' nilai disimpan.');
        redirect('penilaian');
    }
}
$kosong = 0; foreach ($alt as $a) foreach ($kriteria as $k) if (!isset($x[$a['id']][$k['id']]) || $x[$a['id']][$k['id']] === '') $kosong++;
$title = 'Langkah 3 · Penilaian';
$sub = 'Matriks keputusan X: isi nilai setiap alternatif pada setiap kriteria.' . ($kosong ? ' <b class="teks-koral">' . $kosong . ' sel masih kosong.</b>' : ' Semua sel sudah terisi.');
require __DIR__ . '/../includes/header.php';
?>
<?php if ($salah): ?><div class="pesan error"><?= icon('awas') ?><span>Ada <?= array_sum(array_map('count', $salah)) ?> sel yang tidak valid (ditandai merah). Isi angka 0 atau lebih, atau pilih dari daftar. Belum ada yang disimpan.</span></div><?php endif; ?>
<?php if (!$kriteria || !$alt): ?>
  <div class="pesan info"><?= icon('info') ?><span>Tambahkan <a href="<?= url('kriteria') ?>">kriteria</a> dan <a href="<?= url('alternatif') ?>">alternatif</a> terlebih dahulu.</span></div>
<?php else: ?>
<form method="post" class="kartu rata">
  <?= csrf_field() ?>
  <div class="tabel-wrap matriks-wrap"><table class="tabel matriks">
    <thead><tr><th>Alternatif</th><?php foreach ($kriteria as $k): ?><th><span class="mono"><?= e($k['kode']) ?></span><small><?= e($k['nama']) ?></small><span class="chip <?= $k['jenis'] === 'benefit' ? 'lime' : 'koral' ?>"><?= e($k['jenis']) ?></span></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php foreach ($alt as $a): ?>
      <tr><th scope="row"><b class="mono"><?= e($a['kode']) ?></b> <?= e($a['nama']) ?></th>
        <?php foreach ($kriteria as $k): $v = $x[$a['id']][$k['id']] ?? ''; $err = isset($salah[$a['id']][$k['id']]); $lbl = e($a['kode'] . ' ' . $k['kode']); ?>
          <td class="<?= $err ? 'sel-salah' : '' ?> <?= $v === '' ? 'sel-kosong' : '' ?>">
            <?php if ($k['tipe'] === 'pilihan'): ?>
              <select name="n[<?= (int) $a['id'] ?>][<?= (int) $k['id'] ?>]" aria-label="Nilai <?= $lbl ?>"><option value="">-</option><?php foreach ($subk[$k['id']] ?? [] as $s): ?><option value="<?= e(angka_pendek($s['nilai'])) ?>" <?= $v !== '' && is_numeric($v) && abs((float) $v - (float) $s['nilai']) < 1e-9 ? 'selected' : '' ?>><?= e(angka_pendek($s['nilai']) . ' · ' . $s['label']) ?></option><?php endforeach; ?></select>
            <?php else: ?>
              <input name="n[<?= (int) $a['id'] ?>][<?= (int) $k['id'] ?>]" value="<?= e($err ? $v : angka_pendek($v)) ?>" inputmode="decimal" class="mono" aria-label="Nilai <?= $lbl ?>">
            <?php endif; ?>
          </td>
        <?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="bawah-form"><span class="kecil muted">Desimal boleh pakai koma, mis. 87,5. Kosongkan sel untuk menghapus nilai.</span><button class="btn utama"><?= icon('centang') ?>Simpan semua nilai</button></div>
</form>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
