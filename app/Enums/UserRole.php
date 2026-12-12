<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Gudang = 'gudang';
    case Produksi = 'produksi';
    case Owner = 'owner';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin Sistem',
            self::Gudang => 'Staf Gudang / Inventaris',
            self::Produksi => 'Staf Produksi / Ahli Gizi',
            self::Owner => 'Pemilik / Manajemen',
        };
    }
}
