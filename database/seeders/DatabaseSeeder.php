<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Dört ana rolü oluştur (Tekrar çalıştırılırsa çoğalmaz: firstOrCreate)
        $roles = [
            ['name' => 'patron',   'display_name' => 'Patron'],
            ['name' => 'muhasebe', 'display_name' => 'Muhasebe'],
            ['name' => 'depo',     'display_name' => 'Depo Sorumlusu'],
            ['name' => 'satisci',  'display_name' => 'Saha Satışçısı'],
        ];

        foreach ($roles as $roleData) {
            Role::firstOrCreate(['name' => $roleData['name']], $roleData);
        }

        // 2. Teslim listesi için her role 1 deneme kullanıcısı oluştur
        $users = [
            [
                'name'     => 'Ahmet Demirtaş (Patron)',
                'email'    => 'patron@demirtas.test',
                'role'     => 'patron',
            ],
            [
                'name'     => 'Ayşe Yılmaz (Muhasebe)',
                'email'    => 'muhasebe@demirtas.test',
                'role'     => 'muhasebe',
            ],
            [
                'name'     => 'Mehmet Kaya (Depo)',
                'email'    => 'depo@demirtas.test',
                'role'     => 'depo',
            ],
            [
                'name'     => 'Caner Öztürk (Satışçı)',
                'email'    => 'satisci@demirtas.test',
                'role'     => 'satisci',
            ],
        ];

        foreach ($users as $userData) {
            $role = Role::where('name', $userData['role'])->first();

            User::firstOrCreate(
                ['email' => $userData['email']],
                [
                    'role_id'   => $role->id,
                    'name'      => $userData['name'],
                    'password'  => Hash::make('12345678'), // Güvenli şifreleme (Bcrypt)
                    'is_active' => true,
                ]
            );
        }
    }
}