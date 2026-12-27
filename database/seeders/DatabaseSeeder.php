<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\ActivityDependency;
use App\Models\Project;
use App\Models\Resource;
use App\Models\User;
use App\Services\CpmService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Administrator Proyek',
            'email' => 'admin@proyek.test',
            'password' => Hash::make('password'),
        ]);

        $manager = User::create([
            'name' => 'Manajer Proyek',
            'email' => 'manajer@proyek.test',
            'password' => Hash::make('password'),
        ]);

        // ---------- Sumber daya ----------
        $resourceData = [
            ['Budi Santoso', 'Ketua Tim Proyek', 'budi@perusahaan.test', '0812-1000-0001'],
            ['Siti Rahmawati', 'Analis Sistem', 'siti@perusahaan.test', '0812-1000-0002'],
            ['Andi Wijaya', 'Developer', 'andi@perusahaan.test', '0812-1000-0003'],
            ['Dewi Lestari', 'Administrasi & Keuangan', 'dewi@perusahaan.test', '0812-1000-0004'],
            ['Rudi Hartono', 'Teknisi Jaringan', 'rudi@perusahaan.test', '0812-1000-0005'],
            ['Maya Putri', 'Quality Assurance', 'maya@perusahaan.test', '0812-1000-0006'],
            ['Fajar Nugroho', 'Trainer / Pelaksana Pelatihan', 'fajar@perusahaan.test', '0812-1000-0007'],
        ];

        $resources = [];
        foreach ($resourceData as $data) {
            $resources[$data[0]] = Resource::create([
                'name' => $data[0],
                'role' => $data[1],
                'email' => $data[2],
                'phone' => $data[3],
            ]);
        }

        // =========================================================
        // Studi kasus: Pengadaan Sistem Informasi pada Perusahaan
        // =========================================================
        $project1 = Project::create([
            'user_id' => $admin->id,
            'name' => 'Pengadaan Sistem Informasi Perusahaan',
            'code' => 'PRJ-2026-01',
            'description' => 'Proyek pengadaan dan implementasi sistem informasi terintegrasi mulai dari studi kelayakan, pengadaan barang dan jasa, instalasi, hingga serah terima sistem kepada pengguna.',
            'start_date' => '2026-12-07',
            'end_date' => '2027-02-01',
            'status' => 'berjalan',
        ]);

        $acts = [
            // [key, nama, durasi, status, deskripsi, resources]
            ['A', 'Studi Kelayakan dan Analisis Kebutuhan', 5, 'selesai', 'Menganalisis kebutuhan bisnis dan menyusun studi kelayakan sistem informasi.', ['Budi Santoso', 'Siti Rahmawati']],
            ['B', 'Penyusunan Rencana Anggaran Biaya', 4, 'selesai', 'Menyusun rencana anggaran biaya pengadaan perangkat keras, perangkat lunak, dan jasa.', ['Dewi Lestari', 'Budi Santoso']],
            ['C', 'Pembentukan Panitia Pengadaan', 3, 'selesai', 'Membentuk dan menetapkan panitia pengadaan barang dan jasa.', ['Budi Santoso', 'Dewi Lestari']],
            ['D', 'Penyusunan Dokumen Pengadaan dan Spesifikasi Teknis', 5, 'selesai', 'Menyusun dokumen pengadaan, spesifikasi teknis, dan kriteria evaluasi penawaran.', ['Siti Rahmawati', 'Budi Santoso']],
            ['E', 'Pengumuman dan Pendaftaran Vendor', 5, 'selesai', 'Mengumumkan pengadaan dan membuka pendaftaran penyedia barang dan jasa.', ['Dewi Lestari']],
            ['F', 'Evaluasi Penawaran Vendor', 6, 'berjalan', 'Mengevaluasi penawaran vendor berdasarkan administrasi, teknis, dan harga.', ['Budi Santoso', 'Siti Rahmawati', 'Dewi Lestari']],
            ['G', 'Penetapan Pemenang dan Negosiasi Kontrak', 4, 'belum_mulai', 'Menetapkan pemenang pengadaan dan melakukan negosiasi harga serta kontrak.', ['Budi Santoso', 'Dewi Lestari']],
            ['H', 'Penandatanganan Kontrak', 2, 'belum_mulai', 'Menandatangani kontrak kerja sama dengan vendor terpilih.', ['Budi Santoso', 'Dewi Lestari']],
            ['I', 'Pengadaan Perangkat Keras dan Jaringan', 10, 'belum_mulai', 'Mengadakan server, komputer, perangkat jaringan, dan perlengkapan pendukung.', ['Rudi Hartono']],
            ['J', 'Instalasi dan Konfigurasi Sistem Informasi', 8, 'belum_mulai', 'Instalasi server, konfigurasi aplikasi, dan pengaturan basis data.', ['Andi Wijaya', 'Rudi Hartono']],
            ['K', 'Migrasi Data dan Pelatihan Pengguna', 6, 'belum_mulai', 'Memindahkan data lama dan melatih pengguna dalam menggunakan sistem.', ['Andi Wijaya', 'Fajar Nugroho']],
            ['L', 'Uji Coba dan Serah Terima Sistem', 5, 'belum_mulai', 'Melakukan uji coba sistem dan serah terima kepada pengguna.', ['Maya Putri', 'Budi Santoso']],
            ['M', 'Dokumentasi dan Laporan Akhir Proyek', 3, 'belum_mulai', 'Menyusun dokumentasi akhir proyek dan laporan pertanggungjawaban.', ['Budi Santoso', 'Siti Rahmawati']],
        ];

        $deps = [
            ['A', 'B'], ['A', 'C'], ['B', 'D'], ['C', 'D'],
            ['D', 'E'], ['E', 'F'], ['F', 'G'], ['G', 'H'],
            ['H', 'I'], ['I', 'J'], ['I', 'K'], ['J', 'L'],
            ['K', 'L'], ['L', 'M'],
        ];

        $this->buildProject($project1, $acts, $deps, $resources);

        // =========================================================
        // Proyek kedua: Pengembangan Aplikasi Absensi Berbasis Web
        // =========================================================
        $project2 = Project::create([
            'user_id' => $manager->id,
            'name' => 'Pengembangan Aplikasi Absensi Berbasis Web',
            'code' => 'PRJ-2027-01',
            'description' => 'Proyek pengembangan aplikasi absensi pegawai berbasis web dengan fitur rekap kehadiran dan laporan bulanan.',
            'start_date' => '2027-01-11',
            'end_date' => '2027-02-20',
            'status' => 'perencanaan',
        ]);

        $acts2 = [
            ['A', 'Analisis Kebutuhan Aplikasi', 4, 'belum_mulai', 'Wawancara pengguna dan penyusunan kebutuhan fungsional aplikasi.', ['Siti Rahmawati']],
            ['B', 'Perancangan Basis Data dan UI', 5, 'belum_mulai', 'Merancang basis data, alur sistem, dan desain antarmuka pengguna.', ['Siti Rahmawati', 'Andi Wijaya']],
            ['C', 'Pengembangan Backend dan Frontend', 10, 'belum_mulai', 'Membangun fitur absensi, rekap kehadiran, dan laporan.', ['Andi Wijaya']],
            ['D', 'Pengujian Aplikasi', 4, 'belum_mulai', 'Pengujian fungsional dan perbaikan temuan kesalahan.', ['Maya Putri']],
            ['E', 'Pelatihan Pengguna dan Rilis', 3, 'belum_mulai', 'Pelatihan pengguna dan peluncuran aplikasi ke lingkungan produksi.', ['Fajar Nugroho', 'Andi Wijaya']],
        ];

        $deps2 = [['A', 'B'], ['B', 'C'], ['C', 'D'], ['D', 'E']];

        $this->buildProject($project2, $acts2, $deps2, $resources);

        // =========================================================
        // Proyek ketiga: Peningkatan Infrastruktur Jaringan Kantor
        // =========================================================
        $project3 = Project::create([
            'user_id' => $admin->id,
            'name' => 'Peningkatan Infrastruktur Jaringan Kantor',
            'code' => 'PRJ-2026-02',
            'description' => 'Proyek peningkatan infrastruktur jaringan kantor pusat dan cabang untuk mendukung sistem informasi terintegrasi.',
            'start_date' => '2026-09-01',
            'end_date' => '2026-10-15',
            'status' => 'selesai',
        ]);

        $acts3 = [
            ['A', 'Survei dan Perencanaan Jaringan', 4, 'selesai', 'Survei lokasi dan perencanaan topologi jaringan.', ['Rudi Hartono']],
            ['B', 'Pengadaan Perangkat Jaringan', 7, 'selesai', 'Pengadaan router, switch, dan kabel jaringan.', ['Rudi Hartono', 'Dewi Lestari']],
            ['C', 'Instalasi Kabel dan Perangkat', 8, 'selesai', 'Instalasi kabel, switch, dan konfigurasi jaringan.', ['Rudi Hartono']],
            ['D', 'Pengujian Koneksi dan Dokumentasi', 3, 'selesai', 'Pengujian koneksi jaringan dan penyusunan dokumentasi.', ['Rudi Hartono', 'Maya Putri']],
        ];

        $deps3 = [['A', 'B'], ['B', 'C'], ['C', 'D']];

        $this->buildProject($project3, $acts3, $deps3, $resources);
    }

    /**
     * @param  array<int, array{0:string,1:string,2:int,3:string,4:string,5:array<int,string>}>  $activities
     * @param  array<int, array{0:string,1:string}>  $dependencies
     * @param  array<string, Resource>  $resources
     */
    private function buildProject(Project $project, array $activities, array $dependencies, array $resources): void
    {
        $map = [];

        foreach ($activities as [$key, $name, $duration, $status, $description, $resourceNames]) {
            $activity = Activity::create([
                'project_id' => $project->id,
                'name' => $name,
                'description' => $description,
                'duration' => $duration,
                'status' => $status,
            ]);

            $resourceIds = collect($resourceNames)
                ->map(fn ($n) => $resources[$n]->id ?? null)
                ->filter()
                ->all();
            $activity->resources()->sync($resourceIds);

            $map[$key] = $activity;
        }

        foreach ($dependencies as [$predecessor, $successor]) {
            ActivityDependency::create([
                'predecessor_id' => $map[$predecessor]->id,
                'successor_id' => $map[$successor]->id,
                'type' => 'FS',
            ]);
        }

        app(CpmService::class)->recalculate($project);
    }
}
