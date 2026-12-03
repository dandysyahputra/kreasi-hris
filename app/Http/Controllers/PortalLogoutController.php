<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Leave\Actions\RecordAuditLog;

final class PortalLogoutController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = Auth::guard('web')->user();

        if ($user instanceof \App\Models\User) {
            app(RecordAuditLog::class)->handle(
                action: 'identity.logout',
                auditable: $user,
                before: ['authenticated' => true],
                after: ['authenticated' => false],
                actorUserId: (int) $user->getKey(),
            );
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
