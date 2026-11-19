<?php
$err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $aksi = (string) ($_POST['aksi'] ?? 'simpan');
    if ($aksi === 'hapus') {
        q('DELETE FROM periode WHERE id = ?', [$id]);
        unset($_SESSION['periode']);
        flash('Periode dihapus beserta kriteria, alternatif, dan nilainya.');
        redirect('periode');
    }
    $nama = trim((string) ($_POST['nama'] ?? ''));
    $ket = mb_substr(trim((string) ($_POST['keterangan'] ?? '')), 0, 255);
    $kuota = max(0, min(10000, (int) ($_POST['kuota'] ?? 0)));
    $metode = isset(METODE[$_POST['metode'] ?? '']) ? $_POST['metode'] : 'saw';
    $publik = empty($_POST['publik']) ? 0 : 1;
    $salin = (int) ($_POST['salin'] ?? 0);
    if ($nama === '' || mb_strlen($nama) > 120) $err = 'Nama periode wajib diisi (maks. 120 huruf).';
    else {
        db()->beginTransaction();
        if ($id) q('UPDATE periode SET nama = ?, keterangan = ?, kuota = ?, metode = ?, publik = ? WHERE id = ?', [$nama, $ket, $kuota, $metode, $publik, $id]);
        else {
            q('INSERT INTO periode (nama, keterangan, kuota, metode, publik) VALUES (?, ?, ?, ?, ?)', [$nama, $ket, $kuota, $metode, $publik]);
            $id = (int) db()->lastInsertId();
            // Salin kriteria + sub-kriteria dari periode lain (tanpa alternatif & nilai)
            if ($salin) foreach (q('SELECT * FROM kriteria WHERE periode_id = ?', [$salin])->fetchAll() as $k) {
                q('INSERT INTO kriteria (periode_id, kode, nama, bobot, jenis, tipe, satuan, urutan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$id, $k['kode'], $k['nama'], $k['bobot'], $k['jenis'], $k['tipe'], $k['satuan'], $k['urutan']]);
                $baru = (int) db()->lastInsertId();
                q('INSERT INTO subkriteria (kriteria_id, label, nilai) SELECT ?, label, nilai FROM subkriteria WHERE kriteria_id = ?', [$baru, $k['id']]);
            }
        }
        db()->commit();
        $_SESSION['periode'] = $id;
        flash('Periode ' . $nama . ' disimpan.');
        redirect($salin ? 'kriteria' : 'periode');
    }
}
$rows = q('SELECT p.*, (SELECT COUNT(*) FROM kriteria k WHERE k.periode_id = p.id) nk, (SELECT COUNT(*) FROM alternatif a WHERE a.periode_id = p.id) na FROM periode p ORDER BY p.id DESC')->fetchAll();
$ubah = isset($_GET['ubah']) ? q('SELECT * FROM periode WHERE id = ?', [(int) $_GET['ubah']])->fetch() : null;
$title = 'Periode seleksi';
$sub = 'Setiap periode punya kriteria, alternatif, dan nilai sendiri. Contoh: Beasiswa Prestasi 2026, Siswa Teladan 2026.';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($err): ?><div class="pesan error"><?= icon('awas') ?><span><?= e($err) ?></span></div><?php endif; ?>
<div class="grid dua lebar-kiri">
  <section class="kartu rata">
    <div class="tabel-wrap"><table class="tabel">
      <thead><tr><th>Periode</th><th>Metode</th><th class="kanan">Kriteria</th><th class="kanan">Alternatif</th><th class="kanan">Kuota</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr><td><a href="<?= url('dasbor', ['periode' => $r['id']]) ?>"><b><?= e($r['nama']) ?></b></a><div class="kecil muted"><?= e($r['keterangan']) ?><?= $r['publik'] ? ' · <a href="' . url('umum', ['id' => $r['id']]) . '" target="_blank">halaman publik</a>' : '' ?></div></td>
          <td><span class="chip indigo"><?= e(strtoupper($r['metode'])) ?></span></td><td class="kanan mono"><?= (int) $r['nk'] ?></td><td class="kanan mono"><?= (int) $r['na'] ?></td><td class="kanan mono"><?= (int) $r['kuota'] ?></td>
          <td class="kanan nowrap"><?php if (is_admin()): ?><a class="ibtn" href="<?= url('periode', ['ubah' => $r['id']]) ?>" aria-label="Ubah <?= e($r['nama']) ?>"><?= icon('pena', 16) ?></a>
            <form method="post" class="inline" data-yakin="Hapus periode <?= e($r['nama']) ?> beserta semua datanya?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="ibtn" aria-label="Hapus <?= e($r['nama']) ?>"><?= icon('sampah', 16) ?></button></form><?php endif; ?></td></tr>
      <?php endforeach; if (!$rows): ?><tr><td colspan="6" class="kosong">Belum ada periode. Buat periode pertama di samping.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>
  <?php if (is_admin()): ?>
  <form method="post" class="kartu">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($ubah['id'] ?? 0) ?>">
    <h2><?= $ubah ? 'Ubah periode' : 'Periode baru' ?></h2>
    <label class="f"><span>Nama</span><input name="nama" value="<?= e($ubah['nama'] ?? '') ?>" required maxlength="120" placeholder="Seleksi Beasiswa Prestasi 2027"></label>
    <label class="f"><span>Keterangan</span><input name="keterangan" value="<?= e($ubah['keterangan'] ?? '') ?>" maxlength="255"></label>
    <div class="baris-f">
      <label class="f"><span>Kuota diterima</span><input type="number" name="kuota" min="0" value="<?= (int) ($ubah['kuota'] ?? 10) ?>"></label>
      <label class="f"><span>Metode utama</span><select name="metode"><?php foreach (METODE as $k => $l): ?><option value="<?= $k ?>" <?= ($ubah['metode'] ?? 'saw') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    </div>
    <?php if (!$ubah && $rows): ?><label class="f"><span>Salin kriteria dari</span><select name="salin"><option value="">- mulai kosong -</option><?php foreach ($rows as $r): ?><option value="<?= (int) $r['id'] ?>"><?= e($r['nama']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
    <label class="cek"><input type="checkbox" name="publik" value="1" <?= !empty($ubah['publik']) ? 'checked' : '' ?>> Tampilkan hasil di halaman publik (tanpa login)</label>
    <button class="btn utama"><?= icon('centang') ?>Simpan</button>
  </form>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
