<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private function siapkan(): array
    {
        $rt1 = Wilayah::create(['nama_wilayah' => 'RT 01', 'jenis' => 'RT', 'kode_wilayah' => 'RT01']);
        $rt2 = Wilayah::create(['nama_wilayah' => 'RT 02', 'jenis' => 'RT', 'kode_wilayah' => 'RT02']);
        $kategori = Kategori::create(['nama_kategori' => 'Sampah Liar', 'tingkat_prioritas' => 'sedang']);

        return [
            'rt1' => $rt1,
            'kategori' => $kategori,
            'warga' => User::factory()->create(['role' => 'warga', 'wilayah_id' => $rt1->id]),
            'pengurus1' => User::factory()->create(['role' => 'pengurus', 'wilayah_id' => $rt1->id]),
            'pengurus2' => User::factory()->create(['role' => 'pengurus', 'wilayah_id' => $rt2->id]),
            'admin' => User::factory()->create(['role' => 'admin']),
        ];
    }

    private function buatLaporan(array $d): Laporan
    {
        return Laporan::create([
            'user_id' => $d['warga']->id,
            'kategori_id' => $d['kategori']->id,
            'wilayah_id' => $d['rt1']->id,
            'judul' => 'Selokan tersumbat',
            'deskripsi' => 'Air meluap ke jalan saat hujan.',
            'latitude' => '-6.9175000',
            'longitude' => '107.6191000',
        ]);
    }

    public function test_laporan_baru_mengirim_notifikasi_ke_pengurus_wilayah_dan_admin(): void
    {
        Storage::fake('public');
        $d = $this->siapkan();

        $this->actingAs($d['warga'])->post(route('laporan.store'), [
            'kategori_id' => $d['kategori']->id,
            'wilayah_id' => $d['rt1']->id,
            'judul' => 'Sampah menumpuk di gang',
            'deskripsi' => 'Sudah menumpuk selama tiga hari dan berbau.',
            'latitude' => '-6.9175000',
            'longitude' => '107.6191000',
            'foto' => UploadedFile::fake()->image('sampah.jpg'),
        ])->assertRedirect(route('laporan.index'));

        $this->assertSame(1, $d['pengurus1']->notifikasi()->count());
        $this->assertSame(1, $d['admin']->notifikasi()->count());
        $this->assertSame(0, $d['pengurus2']->notifikasi()->count(), 'Pengurus wilayah lain tidak boleh diberi tahu.');
        $this->assertSame(0, $d['warga']->notifikasi()->count());
        $this->assertStringContainsString('Sampah menumpuk di gang', $d['pengurus1']->notifikasi()->first()->pesan);
    }

    public function test_cek_hanya_mengembalikan_notifikasi_belum_dibaca_milik_sendiri(): void
    {
        $d = $this->siapkan();
        $laporan = $this->buatLaporan($d);
        Notifikasi::kirim($d['pengurus1']->id, $laporan->id, 'Untuk pengurus 1');
        Notifikasi::kirim($d['pengurus2']->id, $laporan->id, 'Untuk pengurus 2');

        $this->actingAs($d['pengurus1'])
            ->getJson(route('notifikasi.cek', ['setelah' => 0]))
            ->assertOk()
            ->assertJsonPath('belum', 1)
            ->assertJsonCount(1, 'baru')
            ->assertJsonPath('baru.0.pesan', 'Untuk pengurus 1');
    }

    public function test_cek_tidak_mengulang_notifikasi_yang_sudah_diterima(): void
    {
        $d = $this->siapkan();
        $laporan = $this->buatLaporan($d);
        $lama = Notifikasi::kirim($d['pengurus1']->id, $laporan->id, 'Lama');
        $baru = Notifikasi::kirim($d['pengurus1']->id, $laporan->id, 'Baru');

        $this->actingAs($d['pengurus1'])
            ->getJson(route('notifikasi.cek', ['setelah' => $lama->id]))
            ->assertOk()
            ->assertJsonPath('belum', 2)
            ->assertJsonCount(1, 'baru')
            ->assertJsonPath('baru.0.id', $baru->id)
            ->assertJsonPath('terakhir', $baru->id);
    }

    public function test_membuka_notifikasi_menandai_dibaca_dan_membuka_laporan(): void
    {
        $d = $this->siapkan();
        $laporan = $this->buatLaporan($d);
        $notif = Notifikasi::kirim($d['pengurus1']->id, $laporan->id, 'Laporan baru');

        $this->actingAs($d['pengurus1'])
            ->get(route('notifikasi.baca', $notif))
            ->assertRedirect(route('laporan.show', $laporan));

        $this->assertNotNull($notif->fresh()->dibaca_at);
    }

    public function test_notifikasi_milik_orang_lain_tidak_bisa_dibuka(): void
    {
        $d = $this->siapkan();
        $laporan = $this->buatLaporan($d);
        $notif = Notifikasi::kirim($d['pengurus1']->id, $laporan->id, 'Rahasia');

        $this->actingAs($d['pengurus2'])
            ->get(route('notifikasi.baca', $notif))
            ->assertForbidden();
    }

    public function test_mengubah_status_memberi_tahu_pelapor(): void
    {
        $d = $this->siapkan();
        $laporan = $this->buatLaporan($d);

        $this->actingAs($d['pengurus1'])->post(route('kelola.tindaklanjut', $laporan), [
            'status' => 'Diproses',
            'catatan' => 'Petugas dijadwalkan besok pagi.',
        ])->assertRedirect();

        $notif = $d['warga']->notifikasi()->first();
        $this->assertNotNull($notif);
        $this->assertStringContainsString('Diproses', $notif->pesan);
    }

    public function test_tamu_tidak_bisa_memanggil_cek(): void
    {
        $this->getJson(route('notifikasi.cek'))->assertUnauthorized();
    }
}
