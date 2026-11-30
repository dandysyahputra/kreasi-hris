<?php

declare(strict_types=1);

namespace Tests\Feature\Document;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Document\Contracts\DocumentStore;
use Modules\Document\DTOs\DocumentReference;
use Modules\Employee\Models\Employee;
use Modules\Leave\Models\AuditLog;
use Modules\Leave\Models\LeaveRequest;
use Modules\Leave\Models\LeaveType;
use Tests\TestCase;

class PrivateDocumentDownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_requester_can_download_private_attachment_and_access_is_audited(): void
    {
        [$document, $requester, $request] = $this->makeDocumentWithRequest();
        Storage::disk('private')->put($document->path, 'isi rahasia');

        $this->actingAs($requester);

        $response = $this->get('/dokumen/'.$document->id);

        $response->assertOk();
        $this->assertSame('isi rahasia', $response->streamedContent());

        $log = AuditLog::query()->firstWhere('action', 'leave_request.document_accessed');

        $this->assertNotNull($log);
        $this->assertSame($requester->id, $log->actor_user_id);
        $this->assertSame($document->id, $log->afterData()['document_id'] ?? null);
        $this->assertSame($request->id, $log->afterData()['leave_request_id'] ?? null);
    }

    public function test_assigned_approver_can_download_private_attachment(): void
    {
        [$document, , , $approver] = $this->makeDocumentWithRequest(assignApprover: true);
        Storage::disk('private')->put($document->path, 'isi rahasia');

        $this->actingAs($approver);

        $this->get('/dokumen/'.$document->id)->assertOk();
    }

    public function test_admin_can_download_private_attachment(): void
    {
        [$document] = $this->makeDocumentWithRequest();
        $admin = User::factory()->admin()->create();
        Storage::disk('private')->put($document->path, 'isi rahasia');

        $this->actingAs($admin);

        $this->get('/dokumen/'.$document->id)->assertOk();
    }

    public function test_unrelated_employee_cannot_download_private_attachment(): void
    {
        [$document] = $this->makeDocumentWithRequest();
        Storage::disk('private')->put($document->path, 'isi rahasia');
        $otherUser = User::factory()->create();
        Employee::factory()->create(['user_id' => $otherUser->id]);

        $this->actingAs($otherUser);

        $this->get('/dokumen/'.$document->id)->assertForbidden();
        $this->assertDatabaseMissing('audit_logs', ['action' => 'leave_request.document_accessed']);
    }

    public function test_missing_file_returns_not_found(): void
    {
        [$document, $requester] = $this->makeDocumentWithRequest();
        Storage::disk('private')->delete($document->path);

        $this->actingAs($requester);

        $this->get('/dokumen/'.$document->id)->assertNotFound();
    }

    /**
     * @return array{DocumentReference, User, LeaveRequest, ?User}
     */
    private function makeDocumentWithRequest(bool $assignApprover = false): array
    {
        Storage::fake('private');

        $requester = User::factory()->create();
        $requesterEmployee = Employee::factory()->create(['user_id' => $requester->id]);

        $approver = null;

        if ($assignApprover) {
            $approver = User::factory()->create();
            $approverEmployee = Employee::factory()->create(['user_id' => $approver->id]);
            $requesterEmployee->update(['approver_id' => $approverEmployee->id]);
        }

        $document = app(DocumentStore::class)->store(
            UploadedFile::fake()->create('sakit.pdf', 1, 'application/pdf'),
            (int) $requester->id,
            'leave/sick',
        );

        $request = LeaveRequest::factory()->create([
            'employee_id' => $requesterEmployee->id,
            'leave_type_id' => LeaveType::factory()->create()->id,
            'attachment_document_id' => $document->id,
        ]);

        return [$document, $requester, $request, $approver];
    }
}
