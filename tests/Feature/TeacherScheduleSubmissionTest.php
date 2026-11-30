<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\GuruMapel;
use App\Models\JadwalPelajaran;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Ruang;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherScheduleSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private Guru $guru;

    private Guru $otherGuru;

    private MataPelajaran $mapel;

    private MataPelajaran $otherMapel;

    private Kelas $kelas;

    private Ruang $ruang;

    private TahunAjaran $tahunAjaran;

    private JamPelajaran $jam;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru = Guru::create([
            'nip' => 'GURU-100',
            'nama' => 'Guru Pengaju',
            'email' => 'pengaju@sekolah.sch.id',
            'no_hp' => '081234567801',
        ]);
        $this->otherGuru = Guru::create([
            'nip' => 'GURU-101',
            'nama' => 'Guru Lain',
            'email' => 'lain@sekolah.sch.id',
            'no_hp' => '081234567802',
        ]);
        $this->mapel = MataPelajaran::create([
            'kode_mapel' => 'MAP01',
            'nama_mapel' => 'Matematika',
            'jam_per_minggu' => 3,
        ]);
        $this->otherMapel = MataPelajaran::create([
            'kode_mapel' => 'MAP02',
            'nama_mapel' => 'IPA',
            'jam_per_minggu' => 3,
        ]);
        GuruMapel::create([
            'id_guru' => $this->guru->id_guru,
            'id_mapel' => $this->mapel->id_mapel,
        ]);
        $this->kelas = Kelas::create([
            'nama_kelas' => 'VII-A',
            'tingkat' => 'VII',
            'jurusan' => 'Reguler',
        ]);
        $this->ruang = Ruang::create([
            'kode_ruang' => 'R-100',
            'nama_ruang' => 'Ruang 100',
            'jenis' => 'Kelas',
            'kapasitas' => 32,
        ]);
        $this->tahunAjaran = TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'status_aktif' => true,
        ]);
        $this->jam = JamPelajaran::create([
            'jam_ke' => 1,
            'jam_mulai' => '07:30:00',
            'jam_selesai' => '08:10:00',
        ]);

        $user = User::factory()->create([
            'role' => 'guru',
            'id_guru' => $this->guru->id_guru,
        ]);
        $this->assertSame($this->guru->id_guru, $user->fresh()->id_guru);
        $this->assertSame('guru', $user->fresh()->role);
        $this->assertNotNull($user->fresh()->guru);
        $this->actingAs($user);
    }

    public function test_teacher_can_add_schedule_for_themselves_using_an_assigned_subject(): void
    {
        $this->get(route('jadwal-pelajaran.create'))
            ->assertOk()
            ->assertSee('Matematika')
            ->assertDontSee('IPA');

        $response = $this->post(route('jadwal-pelajaran.store'), [
            'id_tahun_ajaran' => $this->tahunAjaran->id_tahun_ajaran,
            'id_kelas' => $this->kelas->id_kelas,
            'id_mapel' => $this->mapel->id_mapel,
            'id_guru' => $this->otherGuru->id_guru,
            'id_ruang' => $this->ruang->id_ruang,
            'id_jam' => $this->jam->id_jam,
            'hari' => 'Senin',
        ]);

        $response->assertRedirect(route('jadwal-guru.index'));
        $this->assertDatabaseHas('jadwal_pelajaran', [
            'id_guru' => $this->guru->id_guru,
            'id_mapel' => $this->mapel->id_mapel,
            'id_ruang' => $this->ruang->id_ruang,
            'hari' => 'Senin',
        ]);
    }

    public function test_teacher_cannot_schedule_unassigned_subject_or_non_active_year(): void
    {
        $this->post(route('jadwal-pelajaran.store'), [
            'id_tahun_ajaran' => $this->tahunAjaran->id_tahun_ajaran,
            'id_kelas' => $this->kelas->id_kelas,
            'id_mapel' => $this->otherMapel->id_mapel,
            'id_ruang' => $this->ruang->id_ruang,
            'id_jam' => $this->jam->id_jam,
            'hari' => 'Senin',
        ])->assertSessionHasErrors('id_mapel');

        $inactiveYear = TahunAjaran::create([
            'tahun' => '2025/2026',
            'semester' => 'Genap',
            'status_aktif' => false,
        ]);

        $this->post(route('jadwal-pelajaran.store'), [
            'id_tahun_ajaran' => $inactiveYear->id_tahun_ajaran,
            'id_kelas' => $this->kelas->id_kelas,
            'id_mapel' => $this->mapel->id_mapel,
            'id_ruang' => $this->ruang->id_ruang,
            'id_jam' => $this->jam->id_jam,
            'hari' => 'Senin',
        ])->assertSessionHasErrors('id_tahun_ajaran');

        $this->assertDatabaseCount('jadwal_pelajaran', 0);
    }

    public function test_teacher_schedule_submission_is_rejected_when_it_conflicts(): void
    {
        JadwalPelajaran::create([
            'id_tahun_ajaran' => $this->tahunAjaran->id_tahun_ajaran,
            'id_kelas' => $this->kelas->id_kelas,
            'id_mapel' => $this->mapel->id_mapel,
            'id_guru' => $this->guru->id_guru,
            'id_ruang' => $this->ruang->id_ruang,
            'id_jam' => $this->jam->id_jam,
            'hari' => 'Senin',
        ]);

        $this->from(route('jadwal-pelajaran.create'))
            ->post(route('jadwal-pelajaran.store'), [
                'id_tahun_ajaran' => $this->tahunAjaran->id_tahun_ajaran,
                'id_kelas' => $this->kelas->id_kelas,
                'id_mapel' => $this->mapel->id_mapel,
                'id_ruang' => $this->ruang->id_ruang,
                'id_jam' => $this->jam->id_jam,
                'hari' => 'Senin',
            ])
            ->assertRedirect(route('jadwal-pelajaran.create'))
            ->assertSessionHas('conflict_errors');

        $this->assertDatabaseCount('jadwal_pelajaran', 1);
    }
}
