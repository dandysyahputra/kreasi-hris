<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Modules\Identity\Enums\UserRole;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                Select::make('role')
                    ->label('Peran')
                    ->options(function (): array {
                        $user = Auth::user();

                        if (! $user instanceof User) {
                            return [UserRole::Employee->value => UserRole::Employee->label()];
                        }

                        $rawRole = $user->getAttribute('role');
                        $role = $rawRole instanceof UserRole ? $rawRole : (is_string($rawRole) ? UserRole::tryFrom($rawRole) : null);

                        if ($role === UserRole::SuperAdmin) {
                            return collect(UserRole::cases())->mapWithKeys(fn (UserRole $r) => [$r->value => $r->label()])->all();
                        }

                        if ($role === UserRole::Admin) {
                            return [UserRole::Employee->value => UserRole::Employee->label()];
                        }

                        return [UserRole::Employee->value => UserRole::Employee->label()];
                    })
                    ->default(fn () => UserRole::Employee->value)
                    ->required()
                    ->native(false),
                TextInput::make('password')
                    ->label('Kata Sandi')
                    ->password()
                    ->revealable()
                    ->rule(Password::defaults())
                    ->dehydrateStateUsing(fn (string $state): string => Hash::make($state))
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->helperText(fn (string $operation): string => $operation === 'edit'
                        ? 'Kosongkan jika tidak ingin mengubah kata sandi. Kata sandi baru perlu minimal 12 karakter, huruf besar dan kecil, angka, serta simbol.'
                        : 'Gunakan minimal 12 karakter, dengan huruf besar, huruf kecil, angka, dan simbol.'),
            ]);
    }
}
