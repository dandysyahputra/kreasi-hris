<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Livewire\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Modules\Employee\Models\Employee;
use Tests\TestCase;

final class PortalAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_change_requires_twelve_characters_and_invalidates_remember_token(): void
    {
        $user = User::factory()->create(['remember_token' => 'existing-token']);

        Livewire::actingAs($user)
            ->test(Account::class)
            ->set('current_password', 'password')
            ->set('password', 'short')
            ->set('password_confirmation', 'short')
            ->call('changePassword')
            ->assertHasErrors('password')
            ->assertSee('Panjang kata sandi baru minimal 12 karakter.')
            ->assertDontSee('validation.min.string');

        Livewire::actingAs($user)
            ->test(Account::class)
            ->set('current_password', 'password')
            ->set('password', 'New-password-123!')
            ->set('password_confirmation', 'New-password-123!')
            ->call('changePassword')
            ->assertSet('status', 'Kata sandi berhasil diperbarui.');

        $this->assertTrue(Hash::check('New-password-123!', (string) $user->fresh()->password));
        $this->assertNull($user->fresh()->getRawOriginal('remember_token'));
    }

    public function test_akun_page_shows_read_only_profile(): void
    {
        $user = User::factory()->create();
        $approverUser = User::factory()->create(['name' => 'Atasan Satu']);
        $approver = Employee::factory()->for($approverUser)->create();
        Employee::factory()->for($user)->create([
            'approver_id' => $approver->id,
            'join_date' => '2025-01-15',
        ]);

        $this->actingAs($user)
            ->get('/akun')
            ->assertOk()
            ->assertSee('Akun')
            ->assertSee($user->email)
            ->assertSee('Atasan Satu')
            ->assertSee('15/01/2025');
    }

    public function test_akun_page_explains_the_password_requirements(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/akun')
            ->assertOk()
            ->assertSee('Gunakan minimal 12 karakter, dengan huruf besar, huruf kecil, angka, dan simbol.');
    }

    public function test_akun_changes_password_with_current_password(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Account::class)
            ->set('current_password', 'password')
            ->set('password', 'New-password-123')
            ->set('password_confirmation', 'New-password-123')
            ->call('changePassword')
            ->assertSet('status', 'Kata sandi berhasil diperbarui.');

        $this->assertTrue(Hash::check('New-password-123', (string) $user->fresh()->password));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'identity.password.changed',
            'actor_user_id' => $user->id,
        ]);
    }

    public function test_akun_rejects_wrong_current_password(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Account::class)
            ->set('current_password', 'wrong-password')
            ->set('password', 'New-password-123')
            ->set('password_confirmation', 'New-password-123')
            ->call('changePassword')
            ->assertHasErrors('current_password')
            ->assertSee('Kata sandi saat ini tidak sesuai.')
            ->assertDontSee('validation.current_password');

        $this->assertTrue(Hash::check('password', (string) $user->fresh()->password));
    }

    public function test_logout_invalidates_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'identity.logout',
            'actor_user_id' => $user->id,
        ]);
    }
}
