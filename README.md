# Project Management System

Sistem Informasi Perencanaan dan Penjadwalan Proyek berbasis **Laravel 12**, **PHP 8.2+**, dan **SQLite**.
Studi kasus: **Pengadaan Sistem Informasi pada Perusahaan** (materi GanttProject Bab 4).

## Tampilan Aplikasi

Berikut screenshot asli aplikasi yang dijalankan secara lokal dengan data demonstrasi proyek **PRJ-2026-01 — Pengadaan Sistem Informasi Perusahaan**.

### Dashboard

![Dashboard](docs/screenshots/dashboard.png)

*Dashboard: ringkasan proyek, status aktivitas, jadwal terdekat, aktivitas kritis, dan beban sumber daya.*

### Manajemen Proyek

![Manajemen Proyek](docs/screenshots/manajemen-proyek.png)

*Manajemen Proyek: daftar proyek demonstrasi beserta progres, jumlah aktivitas, dan tombol cepat ke Gantt serta CPM.*

### Gantt Chart

![Gantt Chart](docs/screenshots/gantt-chart.png)

*Gantt Chart: 13 aktivitas selama 57 hari. Batang merah menandai aktivitas di jalur kritis, panah menunjukkan dependensi Finish-to-Start, dan garis merah adalah hari ini.*

### Network Diagram

![Network Diagram](docs/screenshots/network-diagram.png)

*Network Diagram: setiap node menampilkan ES, EF, LS, LF, dan Total Float. Panah merah adalah jalur kritis. Diagram dapat digeser ke kanan untuk melihat aktivitas berikutnya.*

### Analisis CPM

![Analisis CPM](docs/screenshots/analisis-cpm.png)

*Analisis CPM: jalur kritis, tabel perhitungan ES/EF/LS/LF/Total Float untuk 13 aktivitas, dan tabel 14 dependensi Finish-to-Start.*

## Fitur

1. **Dashboard** — statistik proyek, aktivitas, aktivitas kritis, sumber daya, rata-rata progres, status aktivitas, ringkasan jadwal terdekat, daftar aktivitas kritis, dan beban sumber daya. Semua data diambil dari database.
2. **Manajemen Proyek** — CRUD proyek (nama, kode, deskripsi, tanggal mulai, target selesai, status).
3. **Manajemen Aktivitas** — CRUD aktivitas (nama, deskripsi, durasi, status pekerjaan, penugasan sumber daya).
4. **Ketergantungan Aktivitas** — menambah dan menghapus dependensi Finish-to-Start (predecessor → successor). Siklus (circular dependency), duplikat, dan dependensi ke diri sendiri ditolak.
5. **Manajemen Sumber Daya** — CRUD anggota tim (nama, peran, email, telepon) beserta daftar penugasannya.
6. **Gantt Chart** — diagram batang dinamis dari database: batang berdasarkan ES dan durasi, warna kritis/selesai, panah dependensi, garis hari ini, header bulan dan hari.
7. **Critical Path Method (CPM)** — forward pass dan backward pass: ES, EF, LS, LF, Total Float, durasi proyek, jalur kritis, dan tabel dependensi.
8. **Network Diagram** — diagram node dan panah (SVG) dengan nilai ES, EF, LS, LF, Total Float pada setiap node; jalur kritis berwarna merah.

Setiap perubahan aktivitas, durasi, dependensi, atau tanggal mulai proyek langsung menghitung ulang jadwal (ES/EF/LS/LF/float/kritis/tanggal aktivitas) dan memperbarui Gantt Chart, CPM, serta Network Diagram.

## Rumus CPM

Hubungan antaraktivitas memakai **Finish-to-Start (FS)** dengan satuan hari.

- Forward pass: `ES = max(EF predecessor)` dan `EF = ES + Durasi`
- Backward pass: `LF = min(LS successor)` dan `LS = LF - Durasi`
- Total Float: `TF = LS - ES`
- Aktivitas kritis: `TF = 0`
- Durasi proyek: `EF` terbesar
- Tanggal aktivitas: `tanggal mulai proyek + ES` sampai `tanggal mulai proyek + EF - 1`

Implementasi ada di `app/Services/CpmService.php`.

## Teknologi

- Laravel 12 (PHP 8.2+)
- SQLite (`database/database.sqlite`)
- Blade, CSS (`public/css/app.css`), JavaScript (`public/js/app.js`) tanpa library eksternal

## Cara Menjalankan

```bash
composer install
php artisan migrate:fresh --seed
php artisan serve
```

Buka `http://127.0.0.1:8000`.

> Database SQLite sudah terisi data demonstrasi. Jalankan `php artisan migrate:fresh --seed` hanya jika ingin mengatur ulang data.

### Akun Demo

| Peran | Email | Kata sandi |
|-------|-------|------------|
| Administrator | `admin@proyek.test` | `password` |
| Manajer Proyek | `manajer@proyek.test` | `password` |

### Data Demonstrasi

- **PRJ-2026-01 — Pengadaan Sistem Informasi Perusahaan** (berjalan): 13 aktivitas, 14 dependensi FS, durasi CPM 57 hari, 11 aktivitas kritis, 2 aktivitas non-kritis (Float 1 dan 2 hari). Jalur kritis: Studi Kelayakan → Rencana Anggaran Biaya → Dokumen Pengadaan → Pengumuman Vendor → Evaluasi Penawaran → Penetapan Pemenang → Penandatanganan Kontrak → Pengadaan Perangkat Keras → Instalasi dan Konfigurasi → Uji Coba dan Serah Terima → Dokumentasi dan Laporan Akhir.
- **PRJ-2027-01 — Pengembangan Aplikasi Absensi Berbasis Web** (perencanaan): 5 aktivitas, 4 dependensi.
- **PRJ-2026-02 — Peningkatan Infrastruktur Jaringan Kantor** (selesai): 4 aktivitas, 3 dependensi.
- 7 sumber daya (anggota tim) dengan penugasan pada aktivitas.

## Struktur Database

| Tabel | Isi |
|-------|-----|
| `users` | Akun login |
| `projects` | Proyek: nama, kode, deskripsi, tanggal mulai, target selesai, status |
| `activities` | Aktivitas: proyek, nama, deskripsi, durasi, status, hasil CPM (es, ef, ls, lf, total_float, is_critical), tanggal mulai dan selesai |
| `activity_dependencies` | Dependensi: predecessor_id, successor_id, tipe (FS); unik per pasangan |
| `resources` | Anggota tim: nama, peran, email, telepon |
| `activity_resource` | Tabel pivot penugasan sumber daya ke aktivitas |

File migration: `database/migrations/2026_12_28_*.php`. Model: `app/Models/`. Seeder: `database/seeders/DatabaseSeeder.php`.

## Rute Utama

| Halaman | URL |
|---------|-----|
| Login | `/login` |
| Dashboard | `/dashboard` |
| Proyek | `/projects` |
| Detail proyek (aktivitas & dependensi) | `/projects/{project}` |
| Gantt Chart | `/projects/{project}/gantt` |
| Analisis CPM | `/projects/{project}/cpm` |
| Network Diagram | `/projects/{project}/network` |
| Sumber Daya | `/resources` |

Semua rute (selain login) memerlukan autentikasi.

## Pengujian

```bash
php artisan test
```

Feature test di `tests/Feature/ProjectManagementTest.php` menguji login, CRUD proyek/aktivitas/sumber daya, penugasan, perhitungan CPM (forward pass, backward pass, float, jalur kritis), perubahan durasi dan dependensi, penolakan circular dependency, serta data demo Pengadaan Sistem Informasi.
