<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\GuruUserSeeder;
use Database\Seeders\SiswaUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create(['password' => 'correct-password']);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'correct-password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_credentials_do_not_authenticate(): void
    {
        $user = User::factory()->create();

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_pages_require_login_while_student_portal_is_public(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('ruang.index'))->assertRedirect(route('login'));
        $this->get(route('portal.siswa'))->assertOk();
    }

    public function test_siswa_login_redirects_to_public_portal_and_cannot_open_admin_pages(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa']);

        $this->post(route('login.store'), [
            'email' => $siswa->email,
            'password' => 'password',
        ])->assertRedirect(route('portal.siswa'));

        $this->get(route('dashboard'))->assertForbidden();
        $this->get(route('ruang.index'))->assertForbidden();
        $this->get(route('jadwal-guru.index'))->assertForbidden();
        $this->get(route('portal.siswa'))->assertOk();
    }

    public function test_guru_can_only_view_their_own_schedule_and_cannot_open_admin_pages(): void
    {
        $guru = Guru::create([
            'nip' => 'GURU-001',
            'nama' => 'Guru Pertama',
            'email' => 'guru1@sekolah.sch.id',
            'no_hp' => '081234567890',
        ]);
        $otherGuru = Guru::create([
            'nip' => 'GURU-002',
            'nama' => 'Guru Lain',
            'email' => 'guru-lain@sekolah.sch.id',
            'no_hp' => '081234567892',
        ]);
        $user = User::factory()->create([
            'role' => 'guru',
            'id_guru' => $guru->id_guru,
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('jadwal-guru.index'));

        $this->get(route('login'))->assertRedirect(route('jadwal-guru.index'));
        $this->get(route('jadwal-guru.index', ['id_guru' => $otherGuru->id_guru]))
            ->assertOk()
            ->assertSee($guru->nama)
            ->assertDontSee($otherGuru->nama);
        $this->get(route('dashboard'))->assertForbidden();
        $this->get(route('ruang.index'))->assertForbidden();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_seeder_creates_account_from_config_and_does_not_reset_existing_password(): void
    {
        config([
            'admin.name' => 'Admin Akademik',
            'admin.email' => 'admin@sekolah.sch.id',
            'admin.password' => 'initial-password',
        ]);

        $seeder = new AdminUserSeeder;
        $seeder->run();

        $user = User::where('email', 'admin@sekolah.sch.id')->firstOrFail();
        $this->assertSame('Admin Akademik', $user->name);
        $this->assertSame('admin', $user->role);
        $this->assertTrue(Hash::check('initial-password', $user->password));

        $user->update(['password' => 'changed-password']);
        $seeder->run();

        $this->assertTrue(Hash::check('changed-password', $user->fresh()->password));
    }

    public function test_guru_seeder_creates_one_linked_account_and_preserves_its_password(): void
    {
        $guru = Guru::create([
            'nip' => 'GURU-002',
            'nama' => 'Guru Seeder',
            'email' => 'guru-seeder@sekolah.sch.id',
            'no_hp' => '081234567891',
        ]);
        config(['accounts.guru_password' => 'guru-initial-password']);

        $seeder = new GuruUserSeeder;
        $seeder->run();

        $user = User::where('id_guru', $guru->id_guru)->firstOrFail();
        $this->assertSame('guru', $user->role);
        $this->assertTrue(Hash::check('guru-initial-password', $user->password));

        $user->update(['password' => 'guru-changed-password']);
        $seeder->run();

        $this->assertTrue(Hash::check('guru-changed-password', $user->fresh()->password));
    }

    public function test_siswa_seeder_creates_single_portal_account_and_preserves_its_password(): void
    {
        config([
            'accounts.siswa_name' => 'Siswa Portal',
            'accounts.siswa_email' => 'siswa-portal@sekolah.sch.id',
            'accounts.siswa_password' => 'siswa-initial-password',
        ]);

        $seeder = new SiswaUserSeeder;
        $seeder->run();

        $user = User::where('email', 'siswa-portal@sekolah.sch.id')->firstOrFail();
        $this->assertSame('siswa', $user->role);
        $this->assertTrue(Hash::check('siswa-initial-password', $user->password));

        $user->update(['password' => 'siswa-changed-password']);
        $seeder->run();

        $this->assertTrue(Hash::check('siswa-changed-password', $user->fresh()->password));
    }
}
