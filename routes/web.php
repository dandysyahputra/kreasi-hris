<?php

use App\Http\Controllers\DocumentDownloadController;
use App\Http\Controllers\MonthlyLeaveReportController;
use App\Http\Controllers\PortalLogoutController;
use App\Livewire\Account;
use App\Livewire\ApprovalInbox;
use App\Livewire\Beranda;
use App\Livewire\ForgotPassword;
use App\Livewire\LeaveRequestDetail;
use App\Livewire\LeaveRequestForm;
use App\Livewire\Login;
use App\Livewire\MyLeaveRequests;
use App\Livewire\ResetPassword;
use App\Livewire\TeamCalendar;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = Auth::user();

    if (! $user instanceof User) {
        return view('landing');
    }

    return redirect()->to($user->redirectPath());
})->name('home');

Route::livewire('/login', Login::class)->name('login');
Route::livewire('/forgot-password', ForgotPassword::class)->name('password.request');
Route::livewire('/reset-password/{token}', ResetPassword::class)->name('password.reset');

Route::livewire('/beranda', Beranda::class)
    ->middleware('auth')
    ->name('portal.dashboard');

Route::livewire('/akun', Account::class)
    ->middleware('auth')
    ->name('account.show');

Route::post('/logout', PortalLogoutController::class)
    ->middleware('auth')
    ->name('logout');

Route::livewire('/pengajuan', LeaveRequestForm::class)
    ->middleware('auth')
    ->name('leave-requests.create');

Route::livewire('/pengajuan/saya', MyLeaveRequests::class)
    ->middleware('auth')
    ->name('leave-requests.index');

Route::livewire('/pengajuan/baru', LeaveRequestForm::class)
    ->middleware('auth')
    ->name('leave-requests.form');

Route::livewire('/pengajuan/draft/{draft}', LeaveRequestForm::class)
    ->middleware('auth')
    ->name('leave-requests.draft');

Route::livewire('/pengajuan/{leaveRequest}', LeaveRequestDetail::class)
    ->middleware('auth')
    ->name('leave-requests.show');

Route::livewire('/persetujuan', ApprovalInbox::class)
    ->middleware('auth')
    ->name('approvals.inbox');

Route::livewire('/kalender-cuti', TeamCalendar::class)
    ->middleware('auth')
    ->name('team-calendar.index');

Route::get('/laporan/pengajuan-bulanan.csv', MonthlyLeaveReportController::class)
    ->middleware('auth')
    ->name('reports.monthly-leave');

Route::get('/dokumen/{document}', DocumentDownloadController::class)
    ->middleware('auth')
    ->name('documents.show');
