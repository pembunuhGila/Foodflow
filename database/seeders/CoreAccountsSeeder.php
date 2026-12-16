<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CoreAccountsSeeder extends Seeder
{
    /**
     * Seed hanya 4 akun inti FoodFlow tanpa data dummy master/transaksi
     * untuk memulai pencatatan data aktual dari kondisi bersih.
     */
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Admin FoodFlow',
                'email' => 'admin@foodflow.test',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'status' => UserStatus::Aktif,
            ],
            [
                'name' => 'Staff Gudang',
                'email' => 'gudang@foodflow.test',
                'password' => Hash::make('password'),
                'role' => UserRole::Gudang,
                'status' => UserStatus::Aktif,
            ],
            [
                'name' => 'Staff Produksi',
                'email' => 'produksi@foodflow.test',
                'password' => Hash::make('password'),
                'role' => UserRole::Produksi,
                'status' => UserStatus::Aktif,
            ],
            [
                'name' => 'Owner Manager',
                'email' => 'owner@foodflow.test',
                'password' => Hash::make('password'),
                'role' => UserRole::Owner,
                'status' => UserStatus::Aktif,
            ],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                $account
            );
        }
    }
}
