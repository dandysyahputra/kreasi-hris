<?php

declare(strict_types=1);

namespace App\Filament\Resources\AuditLogs;

use App\Filament\Resources\AuditLogs\Pages\ManageAuditLogs;
use App\Filament\Resources\AuditLogs\Pages\ViewAuditLog;
use App\Models\User;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Identity\Enums\UserRole;
use Modules\Leave\Models\AuditLog;
use UnitEnum;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $modelLabel = 'Audit Log';

    protected static ?string $pluralModelLabel = 'Audit Log';

    protected static string|UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?int $navigationSort = 100;

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        $role = $user->getAttribute('role');

        return $role === UserRole::SuperAdmin || $role === 'super_admin';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('action')
                    ->label('Aksi'),
                TextEntry::make('actor_name')
                    ->label('Aktor')
                    ->state(fn (AuditLog $record): string => self::actorName($record)),
                TextEntry::make('auditable_type')
                    ->label('Model')
                    ->placeholder('—'),
                TextEntry::make('auditable_id')
                    ->label('ID Model')
                    ->placeholder('—'),
                TextEntry::make('reason')
                    ->label('Alasan')
                    ->placeholder('—')
                    ->columnSpanFull(),
                TextEntry::make('before')
                    ->label('Sebelum')
                    ->state(fn (AuditLog $record): string => self::formatAuditData($record->beforeData()))
                    ->columnSpanFull(),
                TextEntry::make('after')
                    ->label('Sesudah')
                    ->state(fn (AuditLog $record): string => self::formatAuditData($record->afterData()))
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->addSelect([
                'actor_name' => User::query()
                    ->select('name')
                    ->whereColumn('users.id', 'audit_logs.actor_user_id')
                    ->limit(1),
            ]))
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('action')
                    ->label('Aksi')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('actor_name')
                    ->label('Aktor')
                    ->placeholder('—')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereIn(
                        'actor_user_id',
                        User::query()->select('id')->where('name', 'like', '%'.$search.'%'),
                    )),
                TextColumn::make('actor_user_id')
                    ->label('ID Aktor')
                    ->sortable(),
                TextColumn::make('before')
                    ->label('Sebelum')
                    ->state(fn (AuditLog $record): string => self::formatAuditData($record->beforeData()))
                    ->wrap()
                    ->limit(80),
                TextColumn::make('after')
                    ->label('Sesudah')
                    ->state(fn (AuditLog $record): string => self::formatAuditData($record->afterData()))
                    ->wrap()
                    ->limit(80),
                TextColumn::make('auditable_type')
                    ->label('Model')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('auditable_id')
                    ->label('ID Model')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('reason')
                    ->label('Alasan')
                    ->limit(50),
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('action')
                    ->label('Aksi')
                    ->options(fn (): array => AuditLog::query()
                        ->whereNotNull('action')
                        ->distinct()
                        ->orderBy('action')
                        ->pluck('action', 'action')
                        ->all())
                    ->searchable(),
                SelectFilter::make('auditable_type')
                    ->label('Model')
                    ->options(fn (): array => AuditLog::query()
                        ->whereNotNull('auditable_type')
                        ->distinct()
                        ->orderBy('auditable_type')
                        ->pluck('auditable_type', 'auditable_type')
                        ->all())
                    ->searchable(),
                SelectFilter::make('actor_user_id')
                    ->label('Aktor')
                    ->options(fn (): array => User::query()
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable(),
                Filter::make('created_at')
                    ->label('Rentang Waktu')
                    ->schema([
                        DatePicker::make('from')->label('Dari'),
                        DatePicker::make('until')->label('Sampai'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                filled($data['from'] ?? null),
                                fn (Builder $query): Builder => $query->whereDate('created_at', '>=', $data['from']),
                            )
                            ->when(
                                filled($data['until'] ?? null),
                                fn (Builder $query): Builder => $query->whereDate('created_at', '<=', $data['until']),
                            );
                    }),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Lihat'),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAuditLogs::route('/'),
            'view' => ViewAuditLog::route('/{record}'),
        ];
    }

    private static function actorName(AuditLog $record): string
    {
        $actorUserId = $record->getAttribute('actor_user_id');

        if (! is_numeric($actorUserId)) {
            return '—';
        }

        $actor = User::query()->find((int) $actorUserId);

        return $actor->name ?? 'User #'.$actorUserId;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function formatAuditData(array $data): string
    {
        if ($data === []) {
            return '—';
        }

        return json_encode(self::redactSensitiveData($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private static function redactSensitiveData(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && (str_contains(strtolower($key), 'password') || strtolower($key) === 'remember_token')) {
                $data[$key] = '[disembunyikan]';

                continue;
            }

            if (is_array($value)) {
                $data[$key] = self::redactSensitiveData($value);
            }
        }

        return $data;
    }
}
