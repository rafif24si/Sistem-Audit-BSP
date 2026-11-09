<?php

namespace Database\Seeders;

use App\Models\DocumentType;
use Illuminate\Database\Seeder;

class DocumentTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            [
                'code' => 'SOP',
                'name' => 'Standar Operasional Prosedur',
                'is_active' => true,
            ],
            [
                'code' => 'MAN',
                'name' => 'Manual Sistem Manajemen',
                'is_active' => true,
            ],
            [
                'code' => 'WI',
                'name' => 'Work Instruction / Instruksi Kerja',
                'is_active' => true,
            ],
            [
                'code' => 'FORM',
                'name' => 'Formulir / Format Standar',
                'is_active' => true,
            ],
        ];

        foreach ($types as $type) {
            DocumentType::updateOrCreate(
                ['code' => $type['code']],
                $type
            );
        }
    }
}

