<?php
/**
 * Mesin perhitungan SPK. Semua langkah dikembalikan agar bisa ditampilkan di halaman
 * (matriks keputusan -> normalisasi -> terbobot -> preferensi), bukan hanya hasil akhir.
 */

/** Ambil data periode: kriteria (bobot dinormalisasi jadi total 1), alternatif, dan matriks nilai. */
function data_spk(int $periodeId): array
{
    $kriteria = q('SELECT * FROM kriteria WHERE periode_id = ? ORDER BY urutan, id', [$periodeId])->fetchAll();
    $alt = q('SELECT * FROM alternatif WHERE periode_id = ? ORDER BY LENGTH(kode), kode, id', [$periodeId])->fetchAll();
    $x = [];
    foreach (q('SELECT n.alternatif_id, n.kriteria_id, n.nilai FROM nilai n JOIN alternatif a ON a.id = n.alternatif_id WHERE a.periode_id = ?', [$periodeId])->fetchAll() as $r) {
        $x[$r['alternatif_id']][$r['kriteria_id']] = (float) $r['nilai'];
    }
    $total = array_sum(array_map(fn($k) => (float) $k['bobot'], $kriteria));
    $w = [];
    foreach ($kriteria as $k) $w[$k['id']] = $total > 0 ? (float) $k['bobot'] / $total : 0;
    // Alternatif yang nilainya belum lengkap tidak ikut dihitung (agar tidak dianggap bernilai 0)
    $lengkap = []; $kurang = [];
    foreach ($alt as $a) {
        $ok = true;
        foreach ($kriteria as $k) if (!isset($x[$a['id']][$k['id']])) { $ok = false; break; }
        $ok ? $lengkap[] = $a : $kurang[] = $a;
    }
    return ['kriteria' => $kriteria, 'alternatif' => $lengkap, 'kurang' => $kurang, 'x' => $x, 'w' => $w, 'total_bobot' => $total];
}

/** Urutkan skor besar ke kecil; skor sama (selisih < 1e-9) mendapat peringkat sama. */
function peringkat(array $skor): array
{
    arsort($skor);
    $rank = []; $i = 0; $lalu = null; $r = 0;
    foreach ($skor as $id => $v) {
        $i++;
        if ($lalu === null || abs($v - $lalu) > 1e-9) $r = $i;
        $rank[$id] = $r; $lalu = $v;
    }
    return $rank;
}

/** SAW: r = x / max (benefit) atau min / x (cost); V = jumlah w * r */
function hitung_saw(array $d): array
{
    $r = []; $acuan = []; $v = [];
    foreach ($d['kriteria'] as $k) {
        $kol = array_map(fn($a) => $d['x'][$a['id']][$k['id']], $d['alternatif']);
        $acuan[$k['id']] = $kol ? ($k['jenis'] === 'benefit' ? max($kol) : min($kol)) : 0;
    }
    foreach ($d['alternatif'] as $a) {
        $v[$a['id']] = 0;
        foreach ($d['kriteria'] as $k) {
            $xij = $d['x'][$a['id']][$k['id']]; $m = $acuan[$k['id']];
            if ($k['jenis'] === 'benefit') $rij = $m != 0 ? $xij / $m : 0;
            else $rij = $xij != 0 ? $m / $xij : ($m == 0 ? 1 : 0); // cost bernilai 0 = paling baik
            $r[$a['id']][$k['id']] = $rij;
            $v[$a['id']] += $d['w'][$k['id']] * $rij;
        }
    }
    return ['acuan' => $acuan, 'r' => $r, 'v' => $v, 'rank' => peringkat($v)];
}

/** TOPSIS: normalisasi vektor, terbobot, solusi ideal positif/negatif, jarak, preferensi */
function hitung_topsis(array $d): array
{
    $pembagi = []; $r = []; $y = []; $plus = []; $minus = []; $dp = []; $dm = []; $v = [];
    foreach ($d['kriteria'] as $k) {
        $pembagi[$k['id']] = sqrt(array_sum(array_map(fn($a) => $d['x'][$a['id']][$k['id']] ** 2, $d['alternatif'])));
    }
    foreach ($d['alternatif'] as $a) foreach ($d['kriteria'] as $k) {
        $r[$a['id']][$k['id']] = $pembagi[$k['id']] > 0 ? $d['x'][$a['id']][$k['id']] / $pembagi[$k['id']] : 0;
        $y[$a['id']][$k['id']] = $d['w'][$k['id']] * $r[$a['id']][$k['id']];
    }
    foreach ($d['kriteria'] as $k) {
        $kol = array_map(fn($a) => $y[$a['id']][$k['id']], $d['alternatif']);
        if (!$kol) { $plus[$k['id']] = $minus[$k['id']] = 0; continue; }
        $plus[$k['id']] = $k['jenis'] === 'benefit' ? max($kol) : min($kol);
        $minus[$k['id']] = $k['jenis'] === 'benefit' ? min($kol) : max($kol);
    }
    foreach ($d['alternatif'] as $a) {
        $sp = $sm = 0;
        foreach ($d['kriteria'] as $k) {
            $sp += ($y[$a['id']][$k['id']] - $plus[$k['id']]) ** 2;
            $sm += ($y[$a['id']][$k['id']] - $minus[$k['id']]) ** 2;
        }
        $dp[$a['id']] = sqrt($sp); $dm[$a['id']] = sqrt($sm);
        $v[$a['id']] = ($dp[$a['id']] + $dm[$a['id']]) > 0 ? $dm[$a['id']] / ($dp[$a['id']] + $dm[$a['id']]) : 0;
    }
    return ['pembagi' => $pembagi, 'r' => $r, 'y' => $y, 'plus' => $plus, 'minus' => $minus, 'dplus' => $dp, 'dmin' => $dm, 'v' => $v, 'rank' => peringkat($v)];
}

function hitung(array $d, string $metode): array
{
    return $metode === 'topsis' ? hitung_topsis($d) : hitung_saw($d);
}

/** Nilai mentah untuk tampilan: label sub-kriteria bila kriteria bertipe pilihan. */
function label_nilai(array $k, ?float $v, array $sub): string
{
    if ($v === null) return '-';
    if ($k['tipe'] === 'pilihan') foreach ($sub[$k['id']] ?? [] as $s) if (abs((float) $s['nilai'] - $v) < 1e-9) return $s['label'];
    return angka_pendek($v) . ($k['satuan'] ? ' ' . $k['satuan'] : '');
}

function sub_kriteria(int $periodeId): array
{
    $out = [];
    foreach (q('SELECT s.* FROM subkriteria s JOIN kriteria k ON k.id = s.kriteria_id WHERE k.periode_id = ? ORDER BY s.nilai', [$periodeId])->fetchAll() as $s) $out[$s['kriteria_id']][] = $s;
    return $out;
}
