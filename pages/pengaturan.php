<?php
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = array_map(fn($v) => mb_substr(trim((string) $v), 0, 200), array_intersect_key($_POST, PENGATURAN_AWAL));
    if (($d['instansi'] ?? '') === '') flash('Nama instansi wajib diisi.', 'error');
    else { simpan_setelan($d); flash('Pengaturan disimpan.'); }
    redirect('pengaturan');
}
$s = setelan();
$title = 'Pengaturan';
$sub = 'Identitas untuk kop dan tanda tangan laporan.';
require __DIR__ . '/../includes/header.php';
?>
<form method="post" class="kartu sempit-form">
  <?= csrf_field() ?>
  <label class="f"><span>Nama instansi</span><input name="instansi" value="<?= e($s['instansi']) ?>" required maxlength="200"></label>
  <label class="f"><span>Alamat</span><input name="alamat" value="<?= e($s['alamat']) ?>" maxlength="200"></label>
  <div class="baris-f">
    <label class="f"><span>Kota (untuk tanggal laporan)</span><input name="kota" value="<?= e($s['kota']) ?>" maxlength="60"></label>
    <label class="f"><span>Jabatan penanda tangan</span><input name="jabatan" value="<?= e($s['jabatan']) ?>" maxlength="100"></label>
  </div>
  <div class="baris-f">
    <label class="f"><span>Nama penanda tangan</span><input name="penanggung_jawab" value="<?= e($s['penanggung_jawab']) ?>" maxlength="100"></label>
    <label class="f"><span>NIP (opsional)</span><input name="nip" value="<?= e($s['nip']) ?>" maxlength="30"></label>
  </div>
  <button class="btn utama"><?= icon('centang') ?>Simpan</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
