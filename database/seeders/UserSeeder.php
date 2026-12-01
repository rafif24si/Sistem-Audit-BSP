<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $komisarisDept = Department::where('code', 'KOMISARIS')->first()
            ?? Department::where('code', 'SPI')->first();
        $qhseDept = Department::where('code', 'QHSE')->first();

        $users = [
            // 1. Super Admin
            [
                'name' => 'Super Administrator Komisaris',
                'email' => 'superadmin@bsp.com',
                'password' => Hash::make('password'),
                'role' => 'super_admin',
                'department_id' => $komisarisDept?->id,
            ],
            // 2. Pimpinan Komisaris / Komite Audit
            [
                'name' => 'Bambang Irawan (Komite Audit)',
                'email' => 'manager@bsp.com',
                'password' => Hash::make('password'),
                'role' => 'manager_spi',
                'department_id' => $komisarisDept?->id,
            ],
            // 3. Staf Sekretariat Komisaris
            [
                'name' => 'Rendra Pratama (Staf Sekretariat)',
                'email' => 'auditor@bsp.com',
                'password' => Hash::make('password'),
                'role' => 'auditor',
                'department_id' => $komisarisDept?->id,
            ],
            // 4. Auditee QHSE
            [
                'name' => 'Ahmad Fauzi (PIC QHSE)',
                'email' => 'auditee.qhse@bsp.com',
                'password' => Hash::make('password'),
                'role' => 'auditee',
                'department_id' => $qhseDept?->id,
            ],
        ];

        foreach ($users as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                $userData
            );
        }
    }
}
