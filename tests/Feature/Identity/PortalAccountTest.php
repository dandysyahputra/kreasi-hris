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

    public function test_akun_changes_password_with_current_password(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Account::class)
            ->set('current_password', 'password')
            ->set('password', 'new-password')
            ->set('password_confirmation', 'new-password')
            ->call('changePassword')
            ->assertSet('status', 'Kata sandi berhasil diperbarui.');

        $this->assertTrue(Hash::check('new-password', (string) $user->fresh()->password));
    }

    public function test_akun_rejects_wrong_current_password(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Account::class)
            ->set('current_password', 'wrong-password')
            ->set('password', 'new-password')
            ->set('password_confirmation', 'new-password')
            ->call('changePassword')
            ->assertHasErrors('current_password');

        $this->assertTrue(Hash::check('password', (string) $user->fresh()->password));
    }

    public function test_logout_invalidates_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
