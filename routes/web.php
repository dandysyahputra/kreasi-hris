<?php

use App\Http\Controllers\DocumentDownloadController;
use App\Livewire\ApprovalInbox;
use App\Livewire\ForgotPassword;
use App\Livewire\LeaveRequestDetail;
use App\Livewire\LeaveRequestForm;
use App\Livewire\Login;
use App\Livewire\MyLeaveRequests;
use App\Livewire\ResetPassword;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = Auth::user();

    if (! $user instanceof User) {
        return redirect()->route('login');
    }

    return redirect()->to($user->redirectPath());
});

Route::livewire('/login', Login::class)->name('login');
Route::livewire('/forgot-password', ForgotPassword::class)->name('password.request');
Route::livewire('/reset-password/{token}', ResetPassword::class)->name('password.reset');

Route::livewire('/pengajuan', LeaveRequestForm::class)
    ->middleware('auth')
    ->name('leave-requests.create');

Route::livewire('/pengajuan/saya', MyLeaveRequests::class)
    ->middleware('auth')
    ->name('leave-requests.index');

Route::livewire('/pengajuan/{leaveRequest}', LeaveRequestDetail::class)
    ->middleware('auth')
    ->name('leave-requests.show');

Route::livewire('/persetujuan', ApprovalInbox::class)
    ->middleware('auth')
    ->name('approvals.inbox');

Route::get('/dokumen/{document}', DocumentDownloadController::class)
    ->middleware('auth')
    ->name('documents.show');
