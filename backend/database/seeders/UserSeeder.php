<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Marco Conti',
                'email' => 'admin@beautyitaly.it',
                'role' => 'Admin',
                'title' => 'Plant Director & System Admin',
                'initials' => 'MC',
                'department' => 'Executive Operations',
            ],
            [
                'name' => 'Chiara Moretti',
                'email' => 'procurement@beautyitaly.it',
                'role' => 'Procurement Specialist',
                'title' => 'Strategic Sourcing & PO Lead',
                'initials' => 'CM',
                'department' => 'Supply Chain & Procurement',
            ],
            [
                'name' => 'Giulia Romano',
                'email' => 'warehouse@beautyitaly.it',
                'role' => 'Warehouse Operator',
                'title' => 'WMS & Logistics Lead',
                'initials' => 'GR',
                'department' => 'Warehouse & Cold Chain',
            ],
            [
                'name' => 'Dr. Sofia Bianchi',
                'email' => 'rnd@beautyitaly.it',
                'role' => 'R&D Chemist',
                'title' => 'Principal Formulation Chemist',
                'initials' => 'SB',
                'department' => 'R&D & Formulation Lab',
            ],
            [
                'name' => 'Matteo Ferri',
                'email' => 'operator@beautyitaly.it',
                'role' => 'Shopfloor Operator',
                'title' => 'Compounding & Dispensing Tech',
                'initials' => 'MF',
                'department' => 'Cleanroom Production',
            ],
            [
                'name' => 'Luca Bellini',
                'email' => 'qc@beautyitaly.it',
                'role' => 'QC Lab Analyst',
                'title' => 'Senior Analytical QC Chemist',
                'initials' => 'LB',
                'department' => 'Quality Control LIMS',
            ],
            [
                'name' => 'Elena Rossi',
                'email' => 'qa@beautyitaly.it',
                'role' => 'QA Manager',
                'title' => 'Qualified Person (QP) & Head of QA',
                'initials' => 'ER',
                'department' => 'Quality Assurance & GMP',
            ],
        ];

        $defaultPassword = Hash::make('Password123!');

        foreach ($accounts as $acc) {
            User::updateOrCreate(
                ['email' => $acc['email']],
                [
                    'name' => $acc['name'],
                    'password' => $defaultPassword,
                    'role' => $acc['role'],
                    'title' => $acc['title'],
                    'initials' => $acc['initials'],
                    'department' => $acc['department'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
