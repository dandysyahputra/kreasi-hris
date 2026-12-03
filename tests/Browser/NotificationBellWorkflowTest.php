<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Modules\Employee\Models\Employee;

it('lets an employee read a request notification from the portal', function (): void {
    $user = User::factory()->create([
        'email' => 'browser.notification@example.test',
        'password' => 'password',
    ]);
    Employee::factory()->for($user)->create(['is_active' => true]);

    $notification = DatabaseNotification::query()->create([
        'id' => (string) Str::uuid(),
        'type' => 'leave_request',
        'notifiable_type' => $user->getMorphClass(),
        'notifiable_id' => $user->id,
        'data' => [
            'title' => 'Pengajuan cuti baru',
            'message' => 'Pengajuan Rina menunggu keputusan.',
            'url' => '/pengajuan/42',
        ],
        'read_at' => null,
    ]);

    $page = visit('/login');

    $page->fill('#email', 'browser.notification@example.test')
        ->fill('#password', 'password')
        ->click('Masuk')
        ->assertUrlIs('/beranda')
        ->click('[aria-label="Notifikasi"]')
        ->assertSee('Pengajuan cuti baru')
        ->assertSee('Pengajuan Rina menunggu keputusan.')
        ->click('Tandai dibaca');

    expect($notification->fresh()->read_at)->not->toBeNull();
});
