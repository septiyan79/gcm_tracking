<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\Role;
use App\Models\User;
use App\Models\FormSection;
use App\Models\UserSectionPermission;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. SEED 10 SEKSI FORM (7 GCM + 3 NASKAH)
        $sections = [
            [
                'section_code' => 'ORDER_INFO',
                'module' => 'GCM',
                'section_name' => 'Section 1: Data Order & Komersial',
                'description' => 'No Order, Article, Customer, Sales PIC, Status Order, ACC, Tanggal Printing, KET',
                'sort_order' => 1,
            ],
            [
                'section_code' => 'CYLINDER_SPECS',
                'module' => 'GCM',
                'section_name' => 'Section 2: Spesifikasi Silinder & Matrix Warna',
                'description' => 'Lebar Material, Width, Circum, Pitch, Total Color, Matrix Silinder 1-9',
                'sort_order' => 2,
            ],
            [
                'section_code' => 'BLACK_PRINT',
                'module' => 'GCM',
                'section_name' => 'Section 3: Black Print & Chromalin',
                'description' => 'Date In, Date Out, Durasi, Remark Proofing Desain',
                'sort_order' => 3,
            ],
            [
                'section_code' => 'TOOL_LINK',
                'module' => 'GCM',
                'section_name' => 'Section 4: Proses Tool Link',
                'description' => 'Date In, Date Out, Durasi, Remark Persiapan Repro / File Ukir',
                'sort_order' => 4,
            ],
            [
                'section_code' => 'SO_DOCUMENT',
                'module' => 'GCM',
                'section_name' => 'Section 5: Dokumen Pendukung (SO)',
                'description' => 'Date In, Date Out, Durasi, Remark Verifikasi SO, RFQ, Changing Sheets',
                'sort_order' => 5,
            ],
            [
                'section_code' => 'MDG_PROCESS',
                'module' => 'GCM',
                'section_name' => 'Section 6: Master Data Gravure (MDG)',
                'description' => 'No Register MDG, Kode Profil Gravure, Date In, Date Out, Durasi, Remark MDG',
                'sort_order' => 6,
            ],
            [
                'section_code' => 'CYLINDER_MAKING',
                'module' => 'GCM',
                'section_name' => 'Section 7: Cylinder Making & Finishing',
                'description' => 'Date In, Date Out, Target Cetak H-2, Remark Pembuatan Silinder / Subcont',
                'sort_order' => 7,
            ],
            [
                'section_code' => 'NASKAH_INFO',
                'module' => 'NASKAH',
                'section_name' => 'Naskah Section 1: Data Naskah & Spesifikasi Awal',
                'description' => 'No Job AW, Article, Customer, Sales, No MDG, Color Proses, Total Color, Status (N/C), Proses (BM/BC), Refrensi MDG, Keterangan, Status Cancel',
                'sort_order' => 8,
            ],
            [
                'section_code' => 'NASKAH_ARTWORK',
                'module' => 'NASKAH',
                'section_name' => 'Naskah Section 2: Proses Artwork & Koreksi Dinamis',
                'description' => 'Date In, Date Out, Remark Artwork, serta putaran koreksi K1..Kn tanpa batas',
                'sort_order' => 9,
            ],
            [
                'section_code' => 'NASKAH_BP',
                'module' => 'NASKAH',
                'section_name' => 'Naskah Section 3: Black Print / Cromalin (Trigger GCM)',
                'description' => 'Date In, Date Out, Remark BP (Mengisi BP Date Out otomatis meneruskan job ke GCM Tracking)',
                'sort_order' => 10,
            ],
        ];

        foreach ($sections as $sec) {
            FormSection::updateOrCreate(['section_code' => $sec['section_code']], $sec);
        }

        // 2. SEED 2 ROLE (Admin & User)
        $adminRole = Role::updateOrCreate(
            ['name' => 'admin'],
            ['label' => 'Administrator', 'description' => 'Akses penuh sistem & pengatur hak akses input']
        );

        $userRole = Role::updateOrCreate(
            ['name' => 'user'],
            ['label' => 'User / Staff Operasional', 'description' => 'Hak akses input diatur spesifik oleh Administrator']
        );

        // 3. SEED AKUN PENGGUNA DEFAULT BESERTA PENGATURAN SEKSINYA
        $defaultUsers = [
            [
                'name' => 'M. Ridiansyah',
                'email' => 'admin@dnp.local',
                'department' => 'DTP',
                'role' => $adminRole,
                'can_edit' => [
                    'ORDER_INFO',
                    'CYLINDER_SPECS',
                    'BLACK_PRINT',
                    'TOOL_LINK',
                    'SO_DOCUMENT',
                    'MDG_PROCESS',
                    'CYLINDER_MAKING',
                    'NASKAH_INFO',
                    'NASKAH_ARTWORK',
                    'NASKAH_BP',
                ],
            ],

        ];

        foreach ($defaultUsers as $uData) {
            $user = User::updateOrCreate(
                ['email' => $uData['email']],
                [
                    'name' => $uData['name'],
                    'password' => Hash::make('password'), // Password default: password
                    'department' => $uData['department'],
                    'is_active' => true,
                ]
            );

            // Hubungkan role
            $user->roles()->sync([$uData['role']->id]);

            // Set izin seksi untuk user ini
            foreach ($sections as $sec) {
                $code = $sec['section_code'];
                $canEdit = in_array($code, $uData['can_edit']);

                UserSectionPermission::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'section_code' => $code,
                    ],
                    [
                        'can_view' => true, // Semua user boleh melihat
                        'can_edit' => $canEdit,
                    ]
                );
            }
        }
    }
}