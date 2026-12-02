<?php

declare(strict_types=1);

use App\Livewire\NotificationBell;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Modules\Identity\Enums\UserRole;

it('shows unread count and marks notifications as read', function (): void {
    $user = User::factory()->create(['role' => UserRole::Employee]);

    DatabaseNotification::query()->create([
        'id' => (string) Str::uuid(),
        'type' => 'test',
        'notifiable_type' => $user->getMorphClass(),
        'notifiable_id' => $user->id,
        'data' => ['title' => 'Tes', 'message' => 'Pesan', 'url' => '/pengajuan/1'],
        'read_at' => null,
    ]);

    Livewire::actingAs($user)
        ->test(NotificationBell::class)
        ->assertSee('1')
        ->call('markAllAsRead');

    expect($user->fresh()->unreadNotifications()->count())->toBe(0);
});
