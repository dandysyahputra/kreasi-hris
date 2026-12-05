<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\User;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Modules\Employee\Models\Employee;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Contracts\LeaveBalanceContract;
use Modules\Leave\Models\LeaveType;
use UnitEnum;
use RuntimeException;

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
                    ->live()
                    ->searchable()
                    ->required(),
                Select::make('leave_type_id')
                    ->label('Jenis Cuti')
                    ->options(fn (): array => LeaveType::query()
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->live()
                    ->searchable()
                    ->required(),
                TextEntry::make('balance_before')
                    ->label('Saldo saat ini')
                    ->state(fn (Get $get): string => self::currentBalancePreview($get)),
                TextInput::make('amount_days')
                    ->label('Jumlah Hari')
                    ->numeric()
                    ->required()
                    ->rules(['numeric', 'not_in:0'])
                    ->live(debounce: 250)
                    ->helperText('Saldo setelah koreksi diperbarui saat jumlah hari diubah. Gunakan angka negatif untuk mengurangi saldo.'),
                TextEntry::make('balance_after')
                    ->label('Saldo setelah koreksi')
                    ->state(fn (Get $get): string => self::balanceAfterPreview($get)),
                Textarea::make('reason')
                    ->label('Alasan Koreksi')
                    ->required()
                    ->maxLength(1000),
                TextInput::make('discussed_with')
                    ->label('Didiskusikan Dengan')
                    ->required()
                    ->maxLength(255)
                    ->helperText('Catat nama pihak yang diajak berdiskusi (atasan atau HR).'),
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

        try {
            app(LeaveBalanceContract::class)->correctBalance(
                employeeId: (int) $state['employee_id'],
                leaveTypeId: (int) $state['leave_type_id'],
                amountDays: (float) $state['amount_days'],
                reason: $state['reason'],
                discussedWith: $state['discussed_with'],
                actorUserId: (int) $user->getKey(),
                actorRole: UserRole::SuperAdmin,
            );
        } catch (InvalidArgumentException $exception) {
            Notification::make()
                ->title($exception->getMessage())
                ->danger()
                ->send();

            return;
        } catch (RuntimeException $exception) {
            report($exception);

            Notification::make()
                ->title('Koreksi saldo cuti belum berhasil disimpan. Coba lagi.')
                ->danger()
                ->send();

            return;
        }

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

    private static function currentBalancePreview(Get $get): string
    {
        $employeeId = self::selectedId($get('employee_id'));
        $leaveTypeId = self::selectedId($get('leave_type_id'));

        if ($employeeId === null) {
            return 'Pilih karyawan untuk melihat saldo.';
        }

        $leaveTypes = LeaveType::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
        $balanceDate = CarbonImmutable::today(config('app.display_timezone'));
        $balances = app(LeaveBalanceContract::class);
        $balanceLines = [];

        foreach ($leaveTypes as $leaveType) {
            $currentLeaveTypeId = (int) $leaveType->getKey();

            if ($leaveTypeId !== null && $currentLeaveTypeId !== $leaveTypeId) {
                continue;
            }

            $balance = $balances->balanceFor($employeeId, $currentLeaveTypeId, $balanceDate);
            $balanceLines[] = $leaveType->name.': '.number_format($balance, 2, ',', '.').' hari';
        }

        if ($leaveTypeId !== null) {
            return $balanceLines[0] ?? 'Jenis cuti tidak aktif.';
        }

        return $balanceLines === []
            ? 'Belum ada jenis cuti aktif.'
            : implode(' | ', $balanceLines);
    }

    private static function balanceAfterPreview(Get $get): string
    {
        $employeeId = self::selectedId($get('employee_id'));
        $leaveTypeId = self::selectedId($get('leave_type_id'));
        $amountDays = $get('amount_days');

        if ($employeeId === null || $leaveTypeId === null || ! is_numeric($amountDays)) {
            return '—';
        }

        $balance = app(LeaveBalanceContract::class)->balanceFor(
            $employeeId,
            $leaveTypeId,
            CarbonImmutable::today(config('app.display_timezone')),
        );

        return number_format($balance + (float) $amountDays, 2, ',', '.').' hari';
    }

    private static function selectedId(mixed $value): ?int
    {
        if (! is_numeric($value) || (int) $value < 1) {
            return null;
        }

        return (int) $value;
    }
}
