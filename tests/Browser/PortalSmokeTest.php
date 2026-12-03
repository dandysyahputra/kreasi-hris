<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Employee\Models\Employee;

it('offers one shared sign-in entry point on the landing page', function (): void {
    $page = visit('/');

    $page->assertSee('Masuk HRIS')
        ->assertDontSee('Masuk Panel Admin')
        ->click('a[href="/login"]')
        ->assertUrlIs('/login')
        ->assertSee('Gunakan akun Kreasi Advertising Anda.');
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
