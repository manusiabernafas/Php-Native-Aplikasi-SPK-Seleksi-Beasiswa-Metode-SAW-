<?php
$p = wajib_periode();
$pid = (int) $p['id'];
$kriteria = q('SELECT * FROM kriteria WHERE periode_id = ? ORDER BY urutan, id', [$pid])->fetchAll();
$subk = sub_kriteria($pid);
$err = null; $hasil = null;

if (($_GET['unduh'] ?? '') === 'templat') {
    $rows = [array_merge(['kode', 'nama', 'keterangan'], array_column($kriteria, 'kode'))];
    $rows[] = array_merge(['A1', 'Contoh Nama Siswa', 'XI IPA 1'], array_map(fn($k) => $k['tipe'] === 'pilihan' ? ($subk[$k['id']][0]['label'] ?? '') : '85', $kriteria));
    kirim_csv('templat-alternatif.csv', $rows);
}

/** Nilai dari CSV: angka, atau keterangan pilihan (tidak peka huruf besar). */
function nilai_csv(array $k, string $v, array $subk): ?float
{
    $v = trim($v);
    if ($v === '') return null;
    if ($k['tipe'] === 'pilihan') {
        foreach ($subk[$k['id']] ?? [] as $s) if (mb_strtolower($s['label']) === mb_strtolower($v)) return (float) $s['nilai'];
        $n = baca_angka($v);
        foreach ($subk[$k['id']] ?? [] as $s) if ($n !== null && abs((float) $s['nilai'] - $n) < 1e-9) return $n;
        return null;
    }
    return baca_angka($v);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = (string) ($_POST['aksi'] ?? 'simpan');
    $id = (int) ($_POST['id'] ?? 0);
    if ($aksi === 'hapus') {
        q('DELETE FROM alternatif WHERE id = ? AND periode_id = ?', [$id, $pid]);
        flash('Alternatif dihapus.');
        redirect('alternatif');
    }
    if ($aksi === 'impor') {
        $f = $_FILES['berkas'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 1_000_000) { flash('Pilih berkas CSV (maks. 1 MB).', 'error'); redirect('alternatif'); }
        $baris = baca_csv($f['tmp_name'], 2000);
        $kepala = array_map(fn($h) => strtoupper(trim($h)), array_shift($baris) ?? []);
        $pos = array_flip($kepala);
        if (!isset($pos['KODE'], $pos['NAMA'])) { flash('Baris pertama harus berisi kolom kode dan nama. Unduh templat.', 'error'); redirect('alternatif'); }
        $hasil = ['baru' => 0, 'ubah' => 0, 'nilai' => 0, 'salah' => []];
        db()->beginTransaction();
        foreach ($baris as $i => $r) {
            $kode = strtoupper(trim((string) ($r[$pos['KODE']] ?? ''))); $nama = trim((string) ($r[$pos['NAMA']] ?? ''));
            if (!preg_match('/^[A-Z0-9]{1,10}$/', $kode) || $nama === '') { $hasil['salah'][] = 'Baris ' . ($i + 2) . ': kode / nama tidak valid.'; continue; }
            $ket = isset($pos['KETERANGAN']) ? mb_substr(trim((string) ($r[$pos['KETERANGAN']] ?? '')), 0, 120) : '';
            $ada = q('SELECT id FROM alternatif WHERE periode_id = ? AND kode = ?', [$pid, $kode])->fetchColumn();
            if ($ada) { q('UPDATE alternatif SET nama = ?, keterangan = ? WHERE id = ?', [mb_substr($nama, 0, 120), $ket, $ada]); $aid = (int) $ada; $hasil['ubah']++; }
            else { q('INSERT INTO alternatif (periode_id, kode, nama, keterangan) VALUES (?, ?, ?, ?)', [$pid, $kode, mb_substr($nama, 0, 120), $ket]); $aid = (int) db()->lastInsertId(); $hasil['baru']++; }
            foreach ($kriteria as $k) {
                if (!isset($pos[strtoupper($k['kode'])])) continue;
                $mentah = (string) ($r[$pos[strtoupper($k['kode'])]] ?? '');
                if (trim($mentah) === '') continue;
                $v = nilai_csv($k, $mentah, $subk);
                if ($v === null) { $hasil['salah'][] = 'Baris ' . ($i + 2) . ' ' . $k['kode'] . ': "' . $mentah . '" tidak dikenali.'; continue; }
                q('INSERT INTO nilai (alternatif_id, kriteria_id, nilai) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)', [$aid, $k['id'], $v]);
                $hasil['nilai']++;
            }
        }
        db()->commit();
    } else {
        $kode = strtoupper(trim((string) ($_POST['kode'] ?? ''))); $nama = trim((string) ($_POST['nama'] ?? '')); $ket = mb_substr(trim((string) ($_POST['keterangan'] ?? '')), 0, 120);
        if (!preg_match('/^[A-Z0-9]{1,10}$/', $kode)) $err = 'Kode berupa huruf/angka tanpa spasi, mis. A12.';
        elseif ($nama === '' || mb_strlen($nama) > 120) $err = 'Nama wajib diisi.';
        elseif (q('SELECT id FROM alternatif WHERE periode_id = ? AND kode = ? AND id <> ?', [$pid, $kode, $id])->fetch()) $err = 'Kode ' . $kode . ' sudah dipakai.';
        else {
            if ($id) q('UPDATE alternatif SET kode = ?, nama = ?, keterangan = ? WHERE id = ? AND periode_id = ?', [$kode, $nama, $ket, $id, $pid]);
            else q('INSERT INTO alternatif (periode_id, kode, nama, keterangan) VALUES (?, ?, ?, ?)', [$pid, $kode, $nama, $ket]);
            flash('Alternatif ' . $kode . ' ' . $nama . ' disimpan.' . ($id ? '' : ' Isi nilainya di langkah Penilaian.'));
            redirect('alternatif');
        }
    }
}
$rows = q('SELECT a.*, (SELECT COUNT(*) FROM nilai n WHERE n.alternatif_id = a.id) nn FROM alternatif a WHERE a.periode_id = ? ORDER BY LENGTH(a.kode), a.kode', [$pid])->fetchAll();
$ubah = null; foreach ($rows as $r) if ((int) $r['id'] === (int) ($_GET['ubah'] ?? 0)) $ubah = $r;
$maks = 0; foreach ($rows as $r) $maks = max($maks, (int) preg_replace('/\D/', '', $r['kode']));
$title = 'Langkah 2 · Alternatif';
$sub = count($rows) . ' alternatif (calon) di periode ini.';
$actions = '<a class="btn" href="' . url('alternatif', ['unduh' => 'templat']) . '">' . icon('unduh') . 'Templat CSV</a>';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($err): ?><div class="pesan error"><?= icon('awas') ?><span><?= e($err) ?></span></div><?php endif; ?>
<?php if ($hasil): ?>
  <div class="pesan <?= $hasil['salah'] ? 'info' : 'ok' ?>"><?= icon('centang') ?><span><b><?= $hasil['baru'] ?></b> alternatif baru, <b><?= $hasil['ubah'] ?></b> diperbarui, <b><?= $hasil['nilai'] ?></b> nilai tersimpan.<?php foreach (array_slice($hasil['salah'], 0, 15) as $x): ?><br><?= e($x) ?><?php endforeach; ?></span></div>
<?php endif; ?>
<div class="grid dua lebar-kiri">
  <section class="kartu rata">
    <div class="tabel-wrap"><table class="tabel">
      <thead><tr><th>Kode</th><th>Nama</th><th>Keterangan</th><th>Nilai</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): $lengkap = (int) $r['nn'] >= count($kriteria) && $kriteria; ?>
        <tr class="<?= $ubah && (int) $ubah['id'] === (int) $r['id'] ? 'dipilih' : '' ?>"><td class="mono"><b><?= e($r['kode']) ?></b></td><td><?= e($r['nama']) ?></td><td class="muted"><?= e($r['keterangan']) ?></td>
          <td><?= $lengkap ? '<span class="chip lime">lengkap</span>' : '<span class="chip koral">' . (int) $r['nn'] . '/' . count($kriteria) . '</span>' ?></td>
          <td class="kanan nowrap"><a class="ibtn" href="<?= url('alternatif', ['ubah' => $r['id']]) ?>" aria-label="Ubah <?= e($r['kode']) ?>"><?= icon('pena', 16) ?></a>
            <form method="post" class="inline" data-yakin="Hapus <?= e($r['kode'] . ' ' . $r['nama']) ?> beserta nilainya?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="ibtn" aria-label="Hapus <?= e($r['kode']) ?>"><?= icon('sampah', 16) ?></button></form></td></tr>
      <?php endforeach; if (!$rows): ?><tr><td colspan="5" class="kosong">Belum ada alternatif.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>
  <div class="tumpuk">
    <form method="post" class="kartu">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($ubah['id'] ?? 0) ?>">
      <h2><?= $ubah ? 'Ubah ' . e($ubah['kode']) : 'Alternatif baru' ?></h2>
      <div class="baris-f">
        <label class="f"><span>Kode</span><input name="kode" value="<?= e($ubah['kode'] ?? ($_POST['kode'] ?? 'A' . ($maks + 1))) ?>" required maxlength="10" class="mono"></label>
        <label class="f"><span>Keterangan</span><input name="keterangan" value="<?= e($ubah['keterangan'] ?? ($_POST['keterangan'] ?? '')) ?>" maxlength="120" placeholder="Kelas / unit"></label>
      </div>
      <label class="f"><span>Nama</span><input name="nama" value="<?= e($ubah['nama'] ?? ($_POST['nama'] ?? '')) ?>" required maxlength="120"></label>
      <button class="btn utama"><?= icon('centang') ?>Simpan</button>
      <?php if ($ubah): ?><a class="btn" href="<?= url('alternatif') ?>">Batal</a><?php endif; ?>
    </form>
    <form method="post" enctype="multipart/form-data" class="kartu">
      <?= csrf_field() ?><input type="hidden" name="aksi" value="impor">
      <h2>Impor dari Excel / CSV</h2>
      <p class="kecil muted">Kolom: <code>kode</code>, <code>nama</code>, <code>keterangan</code>, lalu satu kolom per kode kriteria (<?= e(implode(', ', array_column($kriteria, 'kode'))) ?>). Kriteria pilihan boleh diisi keterangannya atau angkanya. Kode yang sudah ada akan diperbarui.</p>
      <label class="f"><span>Berkas .csv</span><input type="file" name="berkas" accept=".csv,text/csv" required></label>
      <button class="btn"><?= icon('unggah') ?>Impor</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
