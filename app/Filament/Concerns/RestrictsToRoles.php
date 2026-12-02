<?php

namespace App\Filament\Concerns;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Batasi resource ke peran tertentu. Pemilik selalu boleh.
 * Resource yang memakai trait ini wajib mengisi `protected static function allowedRoles(): array`.
 */
trait RestrictsToRoles
{
    /** @return list<Role> */
    abstract protected static function allowedRoles(): array;

    public static function userAllowed(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasRole(...static::allowedRoles());
    }

    public static function canAccess(): bool
    {
        return static::userAllowed();
    }

    public static function canViewAny(): bool
    {
        return static::userAllowed();
    }

    public static function canView(Model $record): bool
    {
        return static::userAllowed();
    }

    public static function canCreate(): bool
    {
        return static::userAllowed();
    }

    public static function canEdit(Model $record): bool
    {
        return static::userAllowed();
    }

    public static function canDelete(Model $record): bool
    {
        return static::userAllowed();
    }

    public static function canDeleteAny(): bool
    {
        return static::userAllowed();
    }
}
