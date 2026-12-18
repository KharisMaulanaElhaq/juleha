<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MaintenanceMigrationRouteAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login_without_running_migrations(): void
    {
        Artisan::spy();

        $this->get('/jalankan-migrasi')
            ->assertRedirect(route('filament.admin.auth.login'));

        Artisan::shouldNotHaveReceived('call');
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function nonSuperAdminRoles(): array
    {
        return [
            'peserta' => [User::ROLE_PARTICIPANT],
            'admin kegiatan' => [User::ROLE_ADMIN_KEGIATAN],
            'editor konten' => [User::ROLE_EDITOR_KONTEN],
        ];
    }

    #[DataProvider('nonSuperAdminRoles')]
    public function test_non_super_admin_roles_are_forbidden(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);
        Artisan::spy();

        $this->actingAs($user)
            ->get('/jalankan-migrasi')
            ->assertForbidden();

        Artisan::shouldNotHaveReceived('call');
    }

    public function test_inactive_super_admin_is_forbidden(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => false,
        ]);
        Artisan::spy();

        $this->actingAs($user)
            ->get('/jalankan-migrasi')
            ->assertForbidden();

        Artisan::shouldNotHaveReceived('call');
    }

    public function test_active_super_admin_can_run_migrations_and_clear_cache(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        Artisan::shouldReceive('call')->with('migrate', ['--force' => true])->once()->andReturn(0);
        Artisan::shouldReceive('call')->with('storage:link')->once()->andReturn(0);
        Artisan::shouldReceive('call')->with('optimize:clear')->once()->andReturn(0);
        Artisan::shouldReceive('output')->andReturn('');

        $this->actingAs($user)
            ->get('/jalankan-migrasi')
            ->assertOk()
            ->assertSee('Hasil Migrasi');
    }
}
