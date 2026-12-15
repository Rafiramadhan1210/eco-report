<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LaporanPopupTest extends TestCase
{
    use RefreshDatabase;

    public function test_mengirim_laporan_menampilkan_popup_berhasil_di_tengah(): void
    {
        Storage::fake('public');

        $wilayah = Wilayah::create([
            'nama_wilayah' => 'RW 01 Sukamaju',
            'jenis' => 'RW',
            'kode_wilayah' => 'RW01',
        ]);

        $kategori = Kategori::create([
            'nama_kategori' => 'Sampah Menumpuk',
            'tingkat_prioritas' => 'tinggi',
        ]);

        $warga = User::factory()->create([
            'role' => 'warga',
            'wilayah_id' => $wilayah->id,
        ]);

        $response = $this->actingAs($warga)->post(route('laporan.store'), [
            'kategori_id' => $kategori->id,
            'wilayah_id' => $wilayah->id,
            'judul' => 'Sampah menumpuk di pinggir jalan',
            'deskripsi' => 'Sudah menumpuk selama 3 hari dan menimbulkan bau.',
            'latitude' => '-6.9175000',
            'longitude' => '107.6191000',
            'foto' => UploadedFile::fake()->image('sampah.jpg'),
        ]);

        $response->assertRedirect(route('laporan.index'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('laporan_terkirim');

        $laporan = Laporan::first();
        $this->assertNotNull($laporan);

        $halaman = $this->actingAs($warga)->get(route('laporan.index'));
        $halaman->assertOk();
        $halaman->assertSee('role="dialog"', false);
        $halaman->assertSee('flex items-center justify-center', false);
        $halaman->assertSee('Laporan Berhasil Dikirim!');
        $halaman->assertSee('Anda sudah berhasil melapor.');
        $halaman->assertSee('Sampah menumpuk di pinggir jalan');
        $halaman->assertSee(route('laporan.show', $laporan), false);

        // Setelah dimuat ulang, popup tidak muncul lagi karena flash session sudah habis
        $halamanUlang = $this->actingAs($warga)->get(route('laporan.index'));
        $halamanUlang->assertOk();
        $halamanUlang->assertDontSee('Laporan Berhasil Dikirim!');
    }
}
