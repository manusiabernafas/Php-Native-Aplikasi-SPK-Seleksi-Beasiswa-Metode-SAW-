# SPK Seleksi Beasiswa: Metode SAW & TOPSIS (PHP Native + MySQL)

Sistem Pendukung Keputusan untuk seleksi penerima beasiswa, siswa berprestasi, atau seleksi apa pun yang memakai beberapa kriteria berbobot. Dua metode sekaligus, **SAW** dan **TOPSIS**, dengan setiap langkah perhitungan ditampilkan (matriks keputusan, normalisasi, terbobot, solusi ideal, jarak, preferensi) sehingga cocok untuk sekolah maupun bahan skripsi.

## Isi folder
```
index.php                  router
config/database.php        koneksi MySQL
includes/spk.php           mesin perhitungan SAW & TOPSIS
includes/                  fungsi bantu, keamanan, header & footer
pages/                     periode, kriteria, alternatif, penilaian, perhitungan, hasil, cetak, halaman publik
database/spk_beasiswa.sql  skema + 2 contoh periode (Beasiswa Prestasi 40 siswa, Siswa Teladan 15 siswa)
```

## Instalasi (XAMPP / Laragon)
1. Salin folder `spk-saw-topsis` ke `C:\xampp\htdocs\`.
2. Jalankan Apache dan MySQL.
3. Buka `http://localhost/phpmyadmin` → **Import** → pilih `database/spk_beasiswa.sql`.
4. Sesuaikan `config/database.php` bila user/password MySQL berbeda.
5. Buka `http://localhost/spk-saw-topsis`.

| Peran | Username | Sandi | Akses |
|---|---|---|---|
| Admin | `admin` | `admin123` | semua: periode, kriteria & bobot, pengaturan, pengguna |
| Penilai | `penilai` | `penilai123` | alternatif, impor, penilaian, melihat perhitungan & hasil |

## Alur
1. **Periode**: buat kegiatan seleksi, tentukan kuota penerima dan metode utama. Kriteria bisa disalin dari periode lain.
2. **Kriteria & bobot**: kode, nama, bobot (%), jenis benefit/cost, cara isi (angka langsung atau pilihan/sub-kriteria, mis. Penghasilan < 1 juta = 1).
3. **Alternatif**: tambah satu per satu atau impor CSV (kolom `kode;nama;keterangan;C1;C2;...`). Kriteria pilihan boleh diisi keterangannya.
4. **Penilaian**: isi matriks nilai langsung dalam satu tabel. Sel kosong ditandai; alternatif yang belum lengkap tidak ikut dihitung.
5. **Perhitungan**: lihat langkah SAW atau TOPSIS lengkap dengan rumus.
6. **Hasil**: peringkat, status diterima sesuai kuota, perbandingan peringkat SAW vs TOPSIS, ekspor CSV, cetak laporan dengan tanda tangan, dan (opsional) halaman publik tanpa login.

## Rumus
- **SAW**: benefit r = x / max, cost r = min / x; V = Σ w·r.
- **TOPSIS**: r = x / √Σx²; y = w·r; A⁺/A⁻ dari max/min (dibalik untuk cost); D⁺, D⁻ jarak Euclid; V = D⁻ / (D⁺ + D⁻).
- Bobot dinormalisasi otomatis (dibagi total), jadi total yang belum tepat 100% tetap bisa dihitung.

## Keamanan
PDO prepared statement, CSRF di semua form, password_hash, batas percobaan login per IP, hak akses admin/penilai, validasi angka di server (tidak ada nilai yang tersimpan bila satu sel salah), escape output, folder internal ditutup `.htaccess`, dan CSV aman dari formula injection.
