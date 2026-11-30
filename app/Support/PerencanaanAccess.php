<?php

namespace App\Support;

use App\Models\ModulPerencanaan\PerencanaanDelegasi;

class PerencanaanAccess
{
    public static function isAdmin(): bool
    {
        return session('perencanaan_role') === 'Admin Full';
    }

    public static function isOperator(): bool
    {
        return session('perencanaan_role') === 'Operator';
    }

    public static function canEditSubKegiatan(string $uid): bool
    {
        if (self::isAdmin()) {
            return true;
        }

        if (!self::isOperator()) {
            return false;
        }

        return PerencanaanDelegasi::aktif()
            ->where(
                'saplarin_perencanaan_delegasi_user_id',
                session('perencanaan_user_id')
            )
            ->where(
                'saplarin_perencanaan_delegasi_sub_kegiatan_uid',
                $uid
            )
            ->exists();
    }

    public static function authorizeEdit(string $uid): void
    {
        abort_unless(self::canEditSubKegiatan($uid), 403);
    }
}