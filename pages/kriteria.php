<?php
$p = wajib_periode();
$pid = (int) $p['id'];
$err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_admin();
    $aksi = (string) ($_POST['aksi'] ?? 'simpan');
    $id = (int) ($_POST['id'] ?? 0);
    $milik = fn(int $kid) => q('SELECT * FROM kriteria WHERE id = ? AND periode_id = ?', [$kid, $pid])->fetch();
    if ($aksi === 'hapus' && $milik($id)) {
        q('DELETE FROM kriteria WHERE id = ?', [$id]);
        flash('Kriteria dihapus beserta nilainya.');
        redirect('kriteria');
    }
    if ($aksi === 'sub_tambah' && ($k = $milik($id))) {
        $label = trim((string) ($_POST['label'] ?? '')); $nilai = baca_angka((string) ($_POST['nilai'] ?? ''));
        if ($label === '' || mb_strlen($label) > 100 || $nilai === null) flash('Isi keterangan pilihan dan nilainya (angka).', 'error');
        elseif (q('SELECT id FROM subkriteria WHERE kriteria_id = ? AND nilai = ?', [$id, $nilai])->fetch()) flash('Nilai ' . angka_pendek($nilai) . ' sudah dipakai pilihan lain.', 'error');
        else { q('INSERT INTO subkriteria (kriteria_id, label, nilai) VALUES (?, ?, ?)', [$id, $label, $nilai]); flash('Pilihan ditambahkan ke ' . $k['kode'] . '.'); }
        redirect('kriteria', ['ubah' => $id]);
    }
    if ($aksi === 'sub_hapus') {
        $s = q('SELECT s.*, k.periode_id FROM subkriteria s JOIN kriteria k ON k.id = s.kriteria_id WHERE s.id = ?', [(int) $_POST['sub_id']])->fetch();
        if ($s && (int) $s['periode_id'] === $pid) {
            $dipakai = (int) q('SELECT COUNT(*) FROM nilai WHERE kriteria_id = ? AND nilai = ?', [$s['kriteria_id'], $s['nilai']])->fetchColumn();
            if ($dipakai) flash('Pilihan ini dipakai ' . $dipakai . ' alternatif. Ubah nilai mereka dulu.', 'error');
            else { q('DELETE FROM subkriteria WHERE id = ?', [$s['id']]); flash('Pilihan dihapus.'); }
        }
        redirect('kriteria', ['ubah' => $s['kriteria_id'] ?? 0]);
    }
    $kode = strtoupper(trim((string) ($_POST['kode'] ?? '')));
    $nama = trim((string) ($_POST['nama'] ?? ''));
    $bobot = baca_angka((string) ($_POST['bobot'] ?? ''));
    $jenis = isset(JENIS[$_POST['jenis'] ?? '']) ? $_POST['jenis'] : '';
    $tipe = ($_POST['tipe'] ?? '') === 'pilihan' ? 'pilihan' : 'angka';
    $satuan = mb_substr(trim((string) ($_POST['satuan'] ?? '')), 0, 20);
    $urut = max(1, min(99, (int) ($_POST['urutan'] ?? 1)));
    if (!preg_match('/^[A-Z0-9]{1,10}$/', $kode)) $err = 'Kode kriteria berupa huruf/angka tanpa spasi, mis. C1.';
    elseif ($nama === '' || mb_strlen($nama) > 100) $err = 'Nama kriteria wajib diisi.';
    elseif ($bobot === null || $bobot <= 0 || $bobot > 100) $err = 'Bobot harus lebih dari 0 dan paling besar 100 (persen).';
    elseif (!$jenis) $err = 'Pilih jenis kriteria: benefit atau cost.';
    elseif (q('SELECT id FROM kriteria WHERE periode_id = ? AND kode = ? AND id <> ?', [$pid, $kode, $id])->fetch()) $err = 'Kode ' . $kode . ' sudah dipakai.';
    else {
        $lain = (float) q('SELECT COALESCE(SUM(bobot), 0) FROM kriteria WHERE periode_id = ? AND id <> ?', [$pid, $id])->fetchColumn();
        $v = [$kode, $nama, $bobot, $jenis, $tipe, $satuan, $urut];
        if ($id && $milik($id)) q('UPDATE kriteria SET kode = ?, nama = ?, bobot = ?, jenis = ?, tipe = ?, satuan = ?, urutan = ? WHERE id = ?', [...$v, $id]);
        else { q('INSERT INTO kriteria (kode, nama, bobot, jenis, tipe, satuan, urutan, periode_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [...$v, $pid]); $id = (int) db()->lastInsertId(); }
        $total = $lain + $bobot;
        flash('Kriteria ' . $kode . ' disimpan. Total bobot sekarang ' . angka($total, 2) . '%' . (abs($total - 100) > 0.001 ? ' (sebaiknya tepat 100%).' : '.'), abs($total - 100) > 0.001 ? 'info' : 'ok');
        redirect('kriteria', $tipe === 'pilihan' ? ['ubah' => $id] : []);
    }
}
$kriteria = q('SELECT k.*, (SELECT COUNT(*) FROM subkriteria s WHERE s.kriteria_id = k.id) ns FROM kriteria k WHERE k.periode_id = ? ORDER BY k.urutan, k.id', [$pid])->fetchAll();
$subk = sub_kriteria($pid);
$total = array_sum(array_column($kriteria, 'bobot'));
$ubah = null;
foreach ($kriteria as $k) if ((int) $k['id'] === (int) ($_GET['ubah'] ?? 0)) $ubah = $k;
$d = $err ? $_POST : ($ubah ?: ['id' => 0, 'kode' => 'C' . (count($kriteria) + 1), 'nama' => '', 'bobot' => '', 'jenis' => 'benefit', 'tipe' => 'angka', 'satuan' => '', 'urutan' => count($kriteria) + 1]);
$title = 'Langkah 1 · Kriteria & bobot';
$sub = 'Total bobot <b class="mono ' . (abs($total - 100) < 0.001 ? 'teks-lime' : 'teks-koral') . '">' . angka($total, 2) . '%</b>. Bobot otomatis dinormalisasi (dibagi total) saat perhitungan.';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($err): ?><div class="pesan error"><?= icon('awas') ?><span><?= e($err) ?></span></div><?php endif; ?>
<?php if ($kriteria && abs($total - 100) > 0.001): ?><div class="pesan info"><?= icon('info') ?><span>Total bobot <?= angka($total, 2) ?>%, belum 100%. Perhitungan tetap jalan karena bobot dinormalisasi, tetapi laporan akan lebih mudah dibaca bila totalnya tepat 100%.</span></div><?php endif; ?>
<div class="grid dua lebar-kiri">
  <section class="kartu rata">
    <div class="tabel-wrap"><table class="tabel">
      <thead><tr><th>Kode</th><th>Kriteria</th><th>Jenis</th><th class="kanan">Bobot</th><th class="kanan">Normal (w)</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($kriteria as $k): ?>
        <tr class="<?= $ubah && (int) $ubah['id'] === (int) $k['id'] ? 'dipilih' : '' ?>">
          <td class="mono"><b><?= e($k['kode']) ?></b></td>
          <td><b><?= e($k['nama']) ?></b><div class="kecil muted"><?= $k['tipe'] === 'pilihan' ? (int) $k['ns'] . ' pilihan: ' . e(implode(', ', array_map(fn($s) => $s['label'] . ' = ' . angka_pendek($s['nilai']), $subk[$k['id']] ?? []))) : 'Angka' . ($k['satuan'] ? ' (' . e($k['satuan']) . ')' : '') ?></div></td>
          <td><span class="chip <?= $k['jenis'] === 'benefit' ? 'lime' : 'koral' ?>"><?= e($k['jenis']) ?></span></td>
          <td class="kanan mono"><?= angka($k['bobot'], 2) ?>%</td>
          <td class="kanan mono"><?= $total > 0 ? angka($k['bobot'] / $total, 4) : '-' ?></td>
          <td class="kanan nowrap"><?php if (is_admin()): ?><a class="ibtn" href="<?= url('kriteria', ['ubah' => $k['id']]) ?>" aria-label="Ubah <?= e($k['kode']) ?>"><?= icon('pena', 16) ?></a>
            <form method="post" class="inline" data-yakin="Hapus kriteria <?= e($k['kode']) ?>? Nilai semua alternatif untuk kriteria ini ikut terhapus."><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $k['id'] ?>"><button class="ibtn" aria-label="Hapus <?= e($k['kode']) ?>"><?= icon('sampah', 16) ?></button></form><?php endif; ?></td>
        </tr>
      <?php endforeach; if (!$kriteria): ?><tr><td colspan="6" class="kosong">Belum ada kriteria.</td></tr><?php endif; ?>
      </tbody>
      <?php if ($kriteria): ?><tfoot><tr><td colspan="3"><b>Total</b></td><td class="kanan mono"><b><?= angka($total, 2) ?>%</b></td><td class="kanan mono"><b>1,0000</b></td><td></td></tr></tfoot><?php endif; ?>
    </table></div>
  </section>
  <div class="tumpuk">
  <?php if (is_admin()): ?>
    <form method="post" class="kartu">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
      <h2><?= $ubah ? 'Ubah ' . e($ubah['kode']) : 'Kriteria baru' ?></h2>
      <div class="baris-f">
        <label class="f"><span>Kode</span><input name="kode" value="<?= e($d['kode']) ?>" required maxlength="10" class="mono"></label>
        <label class="f"><span>Bobot (%)</span><input name="bobot" value="<?= e(is_numeric($d['bobot']) ? angka_pendek($d['bobot']) : $d['bobot']) ?>" required inputmode="decimal" class="mono"></label>
      </div>
      <label class="f"><span>Nama kriteria</span><input name="nama" value="<?= e($d['nama']) ?>" required maxlength="100" placeholder="Rata-rata nilai rapor"></label>
      <div class="baris-f">
        <label class="f"><span>Jenis</span><select name="jenis"><?php foreach (JENIS as $k => $l): ?><option value="<?= $k ?>" <?= $d['jenis'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
        <label class="f"><span>Cara isi nilai</span><select name="tipe"><option value="angka">Angka langsung</option><option value="pilihan" <?= $d['tipe'] === 'pilihan' ? 'selected' : '' ?>>Pilihan (sub-kriteria)</option></select></label>
      </div>
      <div class="baris-f">
        <label class="f"><span>Satuan (opsional)</span><input name="satuan" value="<?= e($d['satuan']) ?>" maxlength="20" placeholder="%, orang, poin"></label>
        <label class="f"><span>Urutan</span><input type="number" name="urutan" value="<?= (int) $d['urutan'] ?>" min="1" max="99"></label>
      </div>
      <button class="btn utama"><?= icon('centang') ?>Simpan</button>
      <?php if ($ubah): ?><a class="btn" href="<?= url('kriteria') ?>">Batal</a><?php endif; ?>
    </form>
    <?php if ($ubah && $ubah['tipe'] === 'pilihan'): ?>
      <section class="kartu">
        <h2>Pilihan untuk <?= e($ubah['kode']) ?></h2>
        <p class="kecil muted">Penilai memilih keterangan, sistem memakai angkanya. Untuk kriteria cost, angka kecil = lebih baik.</p>
        <ul class="sub-daftar">
          <?php foreach ($subk[$ubah['id']] ?? [] as $s): ?>
            <li><b class="mono"><?= angka_pendek($s['nilai']) ?></b><span><?= e($s['label']) ?></span>
              <form method="post" data-yakin="Hapus pilihan ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="sub_hapus"><input type="hidden" name="sub_id" value="<?= (int) $s['id'] ?>"><button class="ibtn kecil" aria-label="Hapus pilihan"><?= icon('sampah', 15) ?></button></form></li>
          <?php endforeach; ?>
        </ul>
        <form method="post" class="baris-sub">
          <?= csrf_field() ?><input type="hidden" name="aksi" value="sub_tambah"><input type="hidden" name="id" value="<?= (int) $ubah['id'] ?>">
          <input name="label" placeholder="Keterangan, mis. Juara kabupaten" maxlength="100" required aria-label="Keterangan pilihan">
          <input name="nilai" placeholder="Nilai" inputmode="decimal" required class="mono" aria-label="Nilai pilihan">
          <button class="btn"><?= icon('plus') ?>Tambah</button>
        </form>
      </section>
    <?php endif; ?>
  <?php else: ?>
    <section class="kartu"><p class="muted">Kriteria dan bobot diatur oleh admin.</p></section>
  <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
