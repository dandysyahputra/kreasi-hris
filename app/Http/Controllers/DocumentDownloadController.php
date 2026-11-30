<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\LeaveRequestContract;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class DocumentDownloadController extends Controller
{
    public function __invoke(int $document, LeaveRequestContract $leaveRequests): StreamedResponse
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        $role = $user->getAttribute('role');

        if ($role instanceof UserRole) {
            $actorRole = $role;
        } elseif (is_string($role)) {
            $actorRole = UserRole::tryFrom($role);
        } else {
            $actorRole = null;
        }

        if ($actorRole === null) {
            abort(403);
        }

        $authorized = $leaveRequests->documentForActor($document, (int) $user->getKey(), $actorRole);

        if ($authorized === null) {
            abort(403);
        }

        $reference = $authorized->document;
        $disk = Storage::disk($reference->disk);

        if (! $disk->exists($reference->path)) {
            abort(404);
        }

        $leaveRequests->recordDocumentAccess($document, (int) $user->getKey(), $actorRole);

        return $disk->response($reference->path, $reference->originalName, [
            'Content-Type' => $reference->mimeType,
        ]);
    }
}
