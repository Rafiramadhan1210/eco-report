<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\Tiket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TiketTest extends TestCase
{
    use RefreshDatabase;

    private function buatTiket(User $pemilik): Tiket
    {
        return Tiket::create([
            'user_id' => $pemilik->id,
            'kode' => Tiket::buatKode(),
            'judul' => 'Lokasi laporan saya salah',
            'deskripsi' => 'Titik lokasi di peta tidak sesuai alamat.',
            'prioritas' => 'Sedang',
        ]);
    }

    public function test_warga_dapat_membuat_tiket_dan_admin_menerima_notifikasi(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($warga)->post(route('tiket.store'), [
            'judul' => 'Aplikasi sulit dibuka',
            'prioritas' => 'Tinggi',
            'deskripsi' => 'Halaman laporan tidak mau terbuka sejak pagi.',
        ])->assertRedirect();

        $tiket = Tiket::firstOrFail();
        $this->assertSame('Baru', $tiket->status);
        $this->assertSame($warga->id, $tiket->user_id);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $admin->id, 'tiket_id' => $tiket->id]);
    }

    public function test_warga_tidak_dapat_melihat_tiket_milik_warga_lain(): void
    {
        $pemilik = User::factory()->create(['role' => 'warga']);
        $lain = User::factory()->create(['role' => 'warga']);
        $tiket = $this->buatTiket($pemilik);

        $this->actingAs($lain)->get(route('tiket.show', $tiket))->assertForbidden();
        $this->actingAs($pemilik)->get(route('tiket.show', $tiket))->assertOk();
    }

    public function test_admin_membalas_dan_mengubah_status_serta_pemilik_diberi_notifikasi(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $admin = User::factory()->create(['role' => 'admin']);
        $tiket = $this->buatTiket($warga);

        $this->actingAs($admin)->post(route('tiket.balas', $tiket), [
            'isi' => 'Sudah kami perbaiki, silakan dicek kembali.',
            'status' => 'Selesai',
        ])->assertRedirect();

        $tiket->refresh();
        $this->assertSame('Selesai', $tiket->status);
        $this->assertNotNull($tiket->selesai_at);
        $this->assertDatabaseHas('balasan_tiket', ['tiket_id' => $tiket->id, 'user_id' => $admin->id]);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $warga->id, 'tiket_id' => $tiket->id]);
    }

    public function test_balasan_warga_tidak_mengubah_status_dan_admin_diberi_notifikasi(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $admin = User::factory()->create(['role' => 'admin']);
        $tiket = $this->buatTiket($warga);

        $this->actingAs($warga)->post(route('tiket.balas', $tiket), [
            'isi' => 'Mohon segera ditanggapi.',
            'status' => 'Selesai',
        ])->assertRedirect();

        $this->assertSame('Baru', $tiket->fresh()->status);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $admin->id, 'tiket_id' => $tiket->id]);
    }

    public function test_hak_akses_halaman_tiket_sesuai_peran(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('tiket.create'))->assertForbidden();
        $this->actingAs($warga)->get(route('kelola.tiket'))->assertForbidden();
        $this->actingAs($admin)->get(route('kelola.tiket'))->assertOk();
        $this->actingAs($warga)->get(route('tiket.index'))->assertOk();
    }

    public function test_membaca_notifikasi_tiket_mengarah_ke_detail_tiket(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);
        $tiket = $this->buatTiket($warga);
        $notifikasi = Notifikasi::kirimTiket($warga->id, $tiket->id, 'Tiket Anda dibalas.');

        $this->actingAs($warga)->get(route('notifikasi.baca', $notifikasi))
            ->assertRedirect(route('tiket.show', $tiket));

        $this->assertNotNull($notifikasi->fresh()->dibaca_at);
    }
}
