<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Employee;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $deptMap = Department::pluck('id', 'code')->toArray();

        $employees = [
            [
                'name' => 'Bambang Irawan',
                'email' => 'bambang.irawan@bsp.co.id',
                'department_code' => 'KOMISARIS',
                'position' => 'Komite Audit',
            ],
            [
                'name' => 'Siti Rahmawati',
                'email' => 'siti.rahmawati@bsp.co.id',
                'department_code' => 'KOMISARIS',
                'position' => 'Staf Sekretariat Komisaris',
            ],
            [
                'name' => 'Ahmad Fauzi',
                'email' => 'ahmad.fauzi@bsp.co.id',
                'department_code' => 'QHSE',
                'position' => 'PIC Departemen QHSE',
            ],
            [
                'name' => 'Hendra Saputra',
                'email' => 'hendra.saputra@bsp.co.id',
                'department_code' => 'OPS',
                'position' => 'PIC Departemen Operations',
            ],
            [
                'name' => 'Dewi Kartika',
                'email' => 'dewi.kartika@bsp.co.id',
                'department_code' => 'FIN&ICT',
                'position' => 'Analis Keuangan',
            ],
            [
                'name' => 'Rizky Pratama',
                'email' => 'rizky.pratama@bsp.co.id',
                'department_code' => 'SCM',
                'position' => 'Staf Supply Chain Management',
            ],
            [
                'name' => 'Rahmat Hidayat',
                'email' => 'rahmat.hidayat@bsp.co.id',
                'department_code' => 'FIN&ICT',
                'position' => 'Analis ICT',
            ],
            [
                'name' => 'Maya Kusuma',
                'email' => 'maya.kusuma@bsp.co.id',
                'department_code' => 'HCM',
                'position' => 'Staf Human Capital Management',
            ],
        ];

        foreach ($employees as $emp) {
            $deptId = $deptMap[$emp['department_code']] ?? null;
            Employee::updateOrCreate(
                ['email' => $emp['email']],
                [
                    'name' => $emp['name'],
                    'department_id' => $deptId,
                    'position' => $emp['position'],
                ]
            );
        }
    }
}

