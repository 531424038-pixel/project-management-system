<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ActivityDependency;
use App\Models\Project;
use App\Models\Resource;
use App\Models\User;
use App\Services\CpmService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Tester',
            'email' => 'tester@proyek.test',
            'password' => Hash::make('password'),
        ]);
    }

    private function makeProject(string $startDate = '2026-01-01'): Project
    {
        $this->actingAs($this->user)
            ->post(route('projects.store'), [
                'name' => 'Proyek Uji Coba',
                'code' => 'TST-01',
                'description' => 'Deskripsi proyek uji',
                'start_date' => $startDate,
                'end_date' => null,
                'status' => 'perencanaan',
            ])
            ->assertRedirect();

        return Project::firstOrFail();
    }

    private function addActivity(Project $project, string $name, int $duration = 1, array $resources = []): Activity
    {
        $this->actingAs($this->user)
            ->post(route('projects.activities.store', $project), [
                'name' => $name,
                'description' => null,
                'duration' => $duration,
                'status' => 'belum_mulai',
                'resources' => $resources,
            ])
            ->assertRedirect();

        return Activity::where('project_id', $project->id)->where('name', $name)->firstOrFail();
    }

    private function addDependency(Project $project, Activity $pred, Activity $succ)
    {
        return $this->actingAs($this->user)
            ->post(route('projects.dependencies.store', $project), [
                'predecessor_id' => $pred->id,
                'successor_id' => $succ->id,
            ]);
    }

    public function test_tamu_diarahkan_ke_halaman_login_dan_bisa_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $this->post(route('login.submit'), [
            'email' => 'tester@proyek.test',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($this->user);
    }

    public function test_login_dengan_password_salah_ditolak(): void
    {
        $this->from(route('login'))
            ->post(route('login.submit'), [
                'email' => 'tester@proyek.test',
                'password' => 'salah',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_crud_proyek_berjalan(): void
    {
        $this->actingAs($this->user)
            ->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Daftar Proyek');

        $project = $this->makeProject();

        $this->actingAs($this->user)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Proyek Uji Coba');

        $this->actingAs($this->user)
            ->put(route('projects.update', $project), [
                'name' => 'Proyek Uji Coba (Revisi)',
                'code' => 'TST-01',
                'description' => 'Diperbarui',
                'start_date' => '2026-01-05',
                'end_date' => '2026-02-01',
                'status' => 'berjalan',
            ])
            ->assertRedirect(route('projects.show', $project));

        $project->refresh();
        $this->assertSame('Proyek Uji Coba (Revisi)', $project->name);
        $this->assertSame('berjalan', $project->status);
        $this->assertSame('2026-01-05', $project->start_date->toDateString());

        // Validasi: tanggal selesai sebelum tanggal mulai ditolak
        $this->actingAs($this->user)
            ->put(route('projects.update', $project), [
                'name' => 'Proyek Uji Coba',
                'start_date' => '2026-01-05',
                'end_date' => '2025-12-31',
                'status' => 'berjalan',
            ])
            ->assertSessionHasErrors('end_date');

        $this->actingAs($this->user)
            ->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.index'));

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_crud_aktivitas_dan_perhitungan_cpm_otomatis(): void
    {
        $project = $this->makeProject('2026-01-01');

        $a = $this->addActivity($project, 'A', 5);
        $b = $this->addActivity($project, 'B', 3);
        $c = $this->addActivity($project, 'C', 2);
        $d = $this->addActivity($project, 'D', 4);

        $this->addDependency($project, $a, $b)->assertSessionHas('success');
        $this->addDependency($project, $a, $c)->assertSessionHas('success');
        $this->addDependency($project, $b, $d)->assertSessionHas('success');
        $this->addDependency($project, $c, $d)->assertSessionHas('success');

        $a->refresh();
        $b->refresh();
        $c->refresh();
        $d->refresh();

        // Forward pass
        $this->assertSame([0, 5], [$a->es, $a->ef]);
        $this->assertSame([5, 8], [$b->es, $b->ef]);
        $this->assertSame([5, 7], [$c->es, $c->ef]);
        $this->assertSame([8, 12], [$d->es, $d->ef]);

        // Backward pass
        $this->assertSame([0, 5, 0], [$a->ls, $a->lf, $a->total_float]);
        $this->assertSame([5, 8, 0], [$b->ls, $b->lf, $b->total_float]);
        $this->assertSame([6, 8, 1], [$c->ls, $c->lf, $c->total_float]);
        $this->assertSame([8, 12, 0], [$d->ls, $d->lf, $d->total_float]);

        $this->assertTrue($a->is_critical);
        $this->assertTrue($b->is_critical);
        $this->assertFalse($c->is_critical);
        $this->assertTrue($d->is_critical);

        // Tanggal: hari ke-0 = 1 Jan 2026
        $this->assertSame('2026-01-01', $a->start_date->toDateString());
        $this->assertSame('2026-01-05', $a->end_date->toDateString());
        $this->assertSame('2026-01-06', $b->start_date->toDateString());
        $this->assertSame('2026-01-12', $d->end_date->toDateString());

        // Jalur kritis
        $cpm = app(CpmService::class)->calculate($project);
        $this->assertSame(12, $cpm['project_duration']);
        $this->assertSame(1, count($cpm['critical_paths']));
        $this->assertSame([$a->id, $b->id, $d->id], $cpm['critical_paths'][0]);

        // Perubahan durasi B (3 -> 4) memperbarui jadwal dan jalur kritis
        $this->actingAs($this->user)
            ->put(route('projects.activities.update', [$project, $b]), [
                'name' => 'B',
                'duration' => 4,
                'status' => 'berjalan',
                'resources' => [],
            ])
            ->assertRedirect(route('projects.show', $project));

        $b->refresh();
        $c->refresh();
        $d->refresh();
        $this->assertSame([5, 9], [$b->es, $b->ef]);
        $this->assertSame([5, 7], [$c->es, $c->ef]);
        $this->assertSame([9, 13], [$d->es, $d->ef]);
        $this->assertSame(2, $c->total_float);
        $this->assertSame(13, $project->fresh()->cpm_duration);
        $this->assertSame('berjalan', $b->status);

        // Hapus dependensi A -> C: C kini tidak punya predecessor (ES = 0), LF mengikuti LS(D) = 9
        $depAC = ActivityDependency::where('predecessor_id', $a->id)->where('successor_id', $c->id)->firstOrFail();
        $this->actingAs($this->user)
            ->delete(route('projects.dependencies.destroy', [$project, $depAC]))
            ->assertRedirect(route('projects.show', $project));

        $c->refresh();
        $d->refresh();
        $this->assertSame([0, 2], [$c->es, $c->ef]);
        $this->assertSame([7, 9, 7], [$c->ls, $c->lf, $c->total_float]);
        $this->assertSame([9, 13], [$d->es, $d->ef]);

        // Hapus aktivitas C
        $this->actingAs($this->user)
            ->delete(route('projects.activities.destroy', [$project, $c]))
            ->assertRedirect(route('projects.show', $project));
        $this->assertDatabaseMissing('activities', ['id' => $c->id]);

        // Edit aktivitas D via form
        $this->actingAs($this->user)
            ->get(route('projects.activities.edit', [$project, $d]))
            ->assertOk()
            ->assertSee('Edit Aktivitas');
    }

    public function test_circular_dependency_ditolak(): void
    {
        $project = $this->makeProject();
        $a = $this->addActivity($project, 'A', 2);
        $b = $this->addActivity($project, 'B', 2);
        $c = $this->addActivity($project, 'C', 2);

        $this->addDependency($project, $a, $b)->assertSessionHas('success');
        $this->addDependency($project, $b, $c)->assertSessionHas('success');

        $countBefore = ActivityDependency::count();

        // C -> A membentuk siklus A -> B -> C -> A
        $this->addDependency($project, $c, $a)->assertSessionHas('error');
        $this->assertSame($countBefore, ActivityDependency::count());

        // Aktivitas tidak boleh menjadi predecessor dirinya sendiri
        $this->addDependency($project, $a, $a)->assertSessionHas('error');
        $this->assertSame($countBefore, ActivityDependency::count());

        // Duplikat ditolak
        $this->addDependency($project, $a, $b)->assertSessionHas('error');
        $this->assertSame($countBefore, ActivityDependency::count());

        // Dependensi tidak melingkar tetap diterima
        $d = $this->addActivity($project, 'D', 1);
        $this->addDependency($project, $c, $d)->assertSessionHas('success');
        $this->assertSame($countBefore + 1, ActivityDependency::count());

        // Jadwal tetap konsisten: semua aktivitas berurutan
        $this->assertSame(0, $a->fresh()->es);
        $this->assertSame(2, $b->fresh()->es);
        $this->assertSame(4, $c->fresh()->es);
        $this->assertSame(6, $d->fresh()->es);
        $this->assertSame(7, $project->fresh()->cpm_duration);
    }

    public function test_crud_sumber_daya_dan_penugasan(): void
    {
        $this->actingAs($this->user)
            ->post(route('resources.store'), [
                'name' => 'Budi Santoso',
                'role' => 'Ketua Tim',
                'email' => 'budi@proyek.test',
                'phone' => '0812-0000-0001',
            ])
            ->assertRedirect(route('resources.index'));

        $resource = Resource::firstOrFail();

        $this->actingAs($this->user)
            ->put(route('resources.update', $resource), [
                'name' => 'Budi Santoso, S.Kom',
                'role' => 'Manajer Proyek',
                'email' => 'budi@proyek.test',
                'phone' => '0812-0000-0001',
            ])
            ->assertRedirect(route('resources.index'));

        $this->assertSame('Manajer Proyek', $resource->fresh()->role);

        // Penugasan lewat form aktivitas
        $project = $this->makeProject();
        $activity = $this->addActivity($project, 'Aktivitas dengan Tim', 3, [$resource->id]);
        $this->assertTrue($activity->resources()->where('resources.id', $resource->id)->exists());

        // Hapus penugasan lewat update aktivitas
        $this->actingAs($this->user)
            ->put(route('projects.activities.update', [$project, $activity]), [
                'name' => 'Aktivitas dengan Tim',
                'duration' => 3,
                'status' => 'selesai',
                'resources' => [],
            ])
            ->assertRedirect(route('projects.show', $project));
        $this->assertSame(0, $activity->resources()->count());

        // Hapus sumber daya
        $this->actingAs($this->user)
            ->delete(route('resources.destroy', $resource))
            ->assertRedirect(route('resources.index'));
        $this->assertDatabaseMissing('resources', ['id' => $resource->id]);

        // Validasi field wajib
        $this->actingAs($this->user)
            ->post(route('resources.store'), ['name' => '', 'role' => ''])
            ->assertSessionHasErrors(['name', 'role']);
    }

    public function test_halaman_visualisasi_dan_dashboard_tampil(): void
    {
        $this->seed();

        $project = Project::where('code', 'PRJ-2026-01')->firstOrFail();

        $this->actingAs($this->user);

        foreach ([
            route('dashboard'),
            route('projects.gantt', $project),
            route('projects.cpm', $project),
            route('projects.network', $project),
            route('projects.index'),
            route('resources.index'),
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get(route('projects.gantt', $project))->assertSee('Gantt Chart');
        $this->get(route('projects.network', $project))->assertSee('network-svg', false);
        $this->get(route('projects.cpm', $project))->assertSee('Jalur Kritis');
    }

    public function test_data_demo_pengadaan_sistem_informasi_benar(): void
    {
        $this->seed();

        $project = Project::where('code', 'PRJ-2026-01')->firstOrFail();
        $cpm = app(CpmService::class)->calculate($project);

        // Total durasi = 57 hari
        $this->assertSame(57, $cpm['project_duration']);

        $criticalNames = Activity::where('project_id', $project->id)
            ->where('is_critical', true)
            ->orderBy('es')
            ->pluck('name')
            ->all();

        $expected = [
            'Studi Kelayakan dan Analisis Kebutuhan',
            'Penyusunan Rencana Anggaran Biaya',
            'Penyusunan Dokumen Pengadaan dan Spesifikasi Teknis',
            'Pengumuman dan Pendaftaran Vendor',
            'Evaluasi Penawaran Vendor',
            'Penetapan Pemenang dan Negosiasi Kontrak',
            'Penandatanganan Kontrak',
            'Pengadaan Perangkat Keras dan Jaringan',
            'Instalasi dan Konfigurasi Sistem Informasi',
            'Uji Coba dan Serah Terima Sistem',
            'Dokumentasi dan Laporan Akhir Proyek',
        ];
        $this->assertSame($expected, $criticalNames);

        // Aktivitas non-kritis: Pembentukan Panitia (TF 1) dan Migrasi Data (TF 2)
        $panitia = Activity::where('project_id', $project->id)->where('name', 'Pembentukan Panitia Pengadaan')->firstOrFail();
        $migrasi = Activity::where('project_id', $project->id)->where('name', 'Migrasi Data dan Pelatihan Pengguna')->firstOrFail();
        $this->assertSame(1, $panitia->total_float);
        $this->assertSame(2, $migrasi->total_float);

        // Tanggal proyek: mulai 7 Des 2026, selesai CPM = mulai + 56 hari = 1 Feb 2027
        $this->assertSame('2027-02-01', $project->cpm_end_date->toDateString());
        $this->assertSame([5, 8], [$panitia->es, $panitia->ef]);
        $this->assertSame([6, 9], [$panitia->ls, $panitia->lf]);

        // Jalur kritis yang ditemukan berakhir di aktivitas terakhir
        $this->assertNotEmpty($cpm['critical_paths']);
        $last = Activity::where('project_id', $project->id)->where('name', 'Dokumentasi dan Laporan Akhir Proyek')->firstOrFail();
        foreach ($cpm['critical_paths'] as $path) {
            $this->assertSame($last->id, end($path));
        }
    }
}
