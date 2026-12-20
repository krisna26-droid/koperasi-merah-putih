<?php

namespace Tests\Feature;

use App\Models\Anggota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesKoperasiData;
use Tests\TestCase;

class AnggotaManagementTest extends TestCase
{
    use CreatesKoperasiData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedKoperasi();
    }

    public function test_all_member_fields_are_saved_on_registration(): void
    {
        $this->actingAs($this->adminUser)
            ->post(route('pengurus.anggota.store'), [
                'id_anggota' => 'ag-00002',
                'nama' => 'Ni Luh Putu Ayu',
                'nik' => '5104 0123 4567 8901',
                'jenis_kelamin' => 'Perempuan',
                'pekerjaan' => 'Pedagang',
                'alamat' => 'Banjar Kaja, Desa Buruan',
                'no_telepon' => '0812-3456-7890',
                'email' => 'AYU@Example.test',
                'status' => 'Aktif',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('pengurus.anggota.index'));

        $this->assertDatabaseHas('tb_anggota', [
            'id_anggota' => 'AG-00002',
            'nik' => '5104012345678901',
            'jenis_kelamin' => 'Perempuan',
            'pekerjaan' => 'Pedagang',
            'no_telepon' => '081234567890',
            'email' => 'ayu@example.test',
            'created_by' => 'admin_test',
        ]);
    }

    public function test_member_can_be_updated_but_id_is_immutable(): void
    {
        $this->actingAs($this->adminUser)
            ->put(route('pengurus.anggota.update', 'A-001'), [
                'nama' => 'I Made Surya Wibawa',
                'jenis_kelamin' => 'Laki-laki',
                'alamat' => 'Banjar Kelod',
                'no_telepon' => '081111111111',
                'status' => 'Cuti',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tb_anggota', ['id_anggota' => 'A-001', 'nama' => 'I Made Surya Wibawa', 'status' => 'Cuti']);

        $this->actingAs($this->adminUser)
            ->put(route('pengurus.anggota.update', 'A-001'), [
                'id_anggota' => 'A-999',
                'nama' => 'X', 'jenis_kelamin' => 'Laki-laki', 'alamat' => 'X', 'no_telepon' => '081111111111', 'status' => 'Aktif',
            ])
            ->assertSessionHasErrors('id_anggota');

        $this->assertNull(Anggota::query()->find('A-999'));
    }

    public function test_invalid_member_input_is_rejected_with_indonesian_messages(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->post(route('pengurus.anggota.store'), [
                'id_anggota' => 'A-001',
                'nama' => '',
                'nik' => '123',
                'jenis_kelamin' => 'Lainnya',
                'alamat' => '',
                'no_telepon' => 'abc',
                'status' => 'Pensiun',
            ]);

        $response->assertSessionHasErrors(['id_anggota', 'nama', 'nik', 'jenis_kelamin', 'alamat', 'no_telepon', 'status']);
        $this->assertSame('Nama wajib diisi.', session('errors')->first('nama'));
    }

    public function test_member_search_and_status_filter(): void
    {
        $this->makeAnggota('A-002', 'Wayan Cuti', 'Cuti');

        $this->actingAs($this->adminUser)->get(route('pengurus.anggota.index', ['status' => 'Cuti']))
            ->assertOk()->assertSee('Wayan Cuti')->assertDontSee('I Made Surya');

        $this->actingAs($this->adminUser)->get(route('pengurus.anggota.index', ['search' => 'Surya']))
            ->assertOk()->assertSee('I Made Surya')->assertDontSee('Wayan Cuti');
    }
}
