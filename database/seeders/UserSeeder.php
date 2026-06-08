<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'nip' => '111111111111111111',
            'nama' => 'Admin',
            'jabatan' => 'Administrator',
            'role' => 'admin',
            'password' => Hash::make('password'),
        ]);

        User::create([
            'nip' => '222222222222222222',
            'nama' => 'Pegawai',
            'jabatan' => 'Staff',
            'role' => 'pegawai',
            'password' => Hash::make('password'),
        ]);

        User::create([
            'nip' => '333333333333333333',
            'nama' => 'Atasan',
            'jabatan' => 'Supervisor',
            'role' => 'atasan',
            'password' => Hash::make('password'),
        ]);

        User::create([
            'nip' => '444444444444444444',
            'nama' => 'Kepegawaian',
            'jabatan' => 'HRD',
            'role' => 'kepegawaian',
            'password' => Hash::make('password'),
        ]);
    }
}