<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Modules\Employee\Models\Employee;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\LeaveBalanceContract;
use Modules\Leave\Models\LeaveType;
use UnitEnum;

/**
 * @property Schema $form
 */
class CorrectLeaveBalance extends Page implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.pages.correct-leave-balance';

    protected static ?string $title = 'Koreksi Saldo Cuti';

    protected static ?string $navigationLabel = 'Koreksi Saldo Cuti';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static string|UnitEnum|null $navigationGroup = 'Cuti & Izin';

    protected static ?int $navigationSort = 30;

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return false;
        }

        $role = $user->getAttribute('role');

        if ($role instanceof UserRole) {
            return $role === UserRole::SuperAdmin;
        }

        return is_string($role) && UserRole::tryFrom($role) === UserRole::SuperAdmin;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Select::make('employee_id')
                    ->label('Karyawan')
                    ->options(fn (): array => Employee::query()
                        ->where('is_active', true)
                        ->with('user')
                        ->get()
                        ->mapWithKeys(fn (Employee $employee): array => [
                            $employee->id => ($employee->user && $employee->user->getAttribute('name')) ? (string) $employee->user->getAttribute('name') : 'Karyawan '.$employee->id,
                        ])
                        ->sort()
                        ->all())
                    ->searchable()
                    ->required(),
                Select::make('leave_type_id')
                    ->label('Jenis Cuti')
                    ->options(fn (): array => LeaveType::query()
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->required(),
                TextInput::make('amount_days')
                    ->label('Jumlah Hari')
                    ->numeric()
                    ->required()
                    ->rules(['numeric', 'not_in:0'])
                    ->helperText('Gunakan angka negatif untuk mengurangi saldo.'),
                Textarea::make('reason')
                    ->label('Alasan Koreksi')
                    ->required()
                    ->maxLength(1000),
                TextInput::make('discussed_with')
                    ->label('Didiskusikan Dengan')
                    ->required()
                    ->maxLength(255)
                    ->helperText('Nama atasan atau HR yang dikonsultasikan sebelum koreksi.'),
            ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->form->validate();

        /** @var array{employee_id: int|string, leave_type_id: int|string, amount_days: int|float|string, reason: string, discussed_with: string} $state */
        $state = $this->form->getState();

        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        app(LeaveBalanceContract::class)->correctBalance(
            employeeId: (int) $state['employee_id'],
            leaveTypeId: (int) $state['leave_type_id'],
            amountDays: (float) $state['amount_days'],
            reason: $state['reason'],
            discussedWith: $state['discussed_with'],
            actorUserId: (int) $user->getKey(),
            actorRole: UserRole::SuperAdmin,
        );

        $this->form->fill();

        Notification::make()
            ->title('Saldo cuti berhasil dikoreksi')
            ->success()
            ->send();
    }

    /** @return array<Action> */
    public function getFormActions(): array
    {
        return [];
    }
}
