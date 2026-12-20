<?php

namespace Tests\Concerns;

use App\Models\Anggota;
use App\Models\User;
use Database\Seeders\CoaSeeder;

trait CreatesKoperasiData
{
    protected User $adminUser;

    protected User $ketuaUser;

    protected Anggota $anggota;

    protected function seedKoperasi(): void
    {
        $this->seed(CoaSeeder::class);

        $this->adminUser = User::create([
            'username' => 'admin_test',
            'name' => 'Admin Test',
            'email' => 'admin_test@example.test',
            'password' => 'rahasia123',
            'peran' => 'Admin',
        ]);

        $this->ketuaUser = User::create([
            'username' => 'ketua_test',
            'name' => 'Ketua Test',
            'email' => 'ketua_test@example.test',
            'password' => 'rahasia123',
            'peran' => 'Ketua',
        ]);

        $this->anggota = $this->makeAnggota('A-001', 'I Made Surya');
    }

    protected function makeAnggota(string $id, string $nama, string $status = 'Aktif'): Anggota
    {
        return Anggota::create([
            'id_anggota' => $id,
            'nama' => $nama,
            'jenis_kelamin' => 'Laki-laki',
            'alamat' => 'Desa Buruan',
            'no_telepon' => '08123456789',
            'status' => $status,
            'created_by' => $this->adminUser->username,
        ]);
    }
}
