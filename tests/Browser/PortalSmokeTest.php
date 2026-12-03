<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Employee\Models\Employee;

it('shows both sign-in entry points on the landing page', function (): void {
    $page = visit('/');

    $page->assertSee('Masuk Portal Karyawan')
        ->assertSee('Masuk Panel Admin');
});

it('allows an employee to sign in through the browser', function (): void {
    $user = User::factory()->create([
        'email' => 'browser.employee@example.test',
        'password' => 'password',
    ]);
    Employee::factory()->for($user)->create();

    $page = visit('/login');

    $page->fill('#email', 'browser.employee@example.test')
        ->fill('#password', 'password')
        ->click('Masuk')
        ->assertUrlIs('/beranda')
        ->assertSee('Beranda');

    $this->assertAuthenticatedAs($user);
});
