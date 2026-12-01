<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Pakaian;
use App\Models\Pengguna;
use App\Models\SesiCoba;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VirtualFitCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_semua_halaman_utama_dapat_diakses_saat_kosong(): void
    {
        $this->get('/')->assertOk()->assertSee('Virtual FitCheck');
        $this->get('/sesi-coba')->assertOk()->assertSee('Belum ada riwayat sesi virtual try-on');
        $this->get('/pakaian')->assertOk()->assertSee('Katalog pakaian masih kosong');
        $this->get('/kategori')->assertOk()->assertSee('Belum ada data kategori pakaian');
        $this->get('/pengguna')->assertOk()->assertSee('Belum ada data pengguna');
    }

    public function test_pengguna_dapat_ditambahkan_dan_ditampilkan_terurut_abjad(): void
    {
        $this->post('/pengguna', [
            'nama' => 'Zaki',
            'email' => 'zaki@example.com',
            'role' => 'user',
        ])->assertRedirect('/pengguna');

        $this->post('/pengguna', [
            'nama' => 'Andi',
            'email' => 'andi@example.com',
            'role' => 'admin',
        ])->assertRedirect('/pengguna');

        $response = $this->get('/pengguna');
        $response->assertOk();
        $response->assertSeeInOrder(['Andi', 'Zaki']);
    }

    public function test_kategori_dan_pakaian_multi_kategori_serta_filter_marketplace(): void
    {
        Storage::fake('public');

        $pengguna = Pengguna::create([
            'nama' => 'Gaza',
            'email' => 'gaza@example.com',
            'role' => 'user',
        ]);

        $this->post('/kategori', ['nama_kategori' => 'Kemeja'])->assertRedirect('/kategori');
        $this->post('/kategori', ['nama_kategori' => 'Casual'])->assertRedirect('/kategori');

        $katIds = Kategori::pluck('id')->all();
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        $this->post('/pakaian', [
            'pengguna_id' => $pengguna->id,
            'nama_baju' => 'Kemeja Flanel',
            'sumber_marketplace' => 'Shopee',
            'link_produk' => 'https://shopee.co.id/item',
            'harga' => 150000,
            'gambar_baju' => UploadedFile::fake()->createWithContent('flanel.png', $pngBytes),
            'kategori_ids' => $katIds,
        ])->assertRedirect('/pakaian');

        $pakaian = Pakaian::first();
        $this->assertNotNull($pakaian);
        $this->assertCount(2, $pakaian->kategori);
        Storage::disk('public')->assertExists($pakaian->gambar_baju);

        $this->get('/pakaian?marketplace=Shopee')
            ->assertOk()
            ->assertSee('Kemeja Flanel');

        $this->get('/pakaian?marketplace=Tokopedia')
            ->assertOk()
            ->assertDontSee('Kemeja Flanel');
    }

    public function test_sesi_coba_fallback_canvas_dan_detail_pengguna_relasi(): void
    {
        Storage::fake('public');
        config(['services.replicate.token' => '']);

        $pengguna = Pengguna::create([
            'nama' => 'Rafli',
            'email' => 'rafli@example.com',
            'role' => 'user',
        ]);
        $kat = Kategori::create(['nama_kategori' => 'Hoodie']);
        $pakaian = Pakaian::create([
            'pengguna_id' => $pengguna->id,
            'nama_baju' => 'Hoodie Hitam',
            'sumber_marketplace' => 'Tokopedia',
            'gambar_baju' => 'baju/test.png',
            'harga' => 200000,
        ]);
        $pakaian->kategori()->sync([$kat->id]);

        $dummyPngBase64 = 'data:image/png;base64,' . base64_encode(
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
        );

        $this->post('/sesi-coba', [
            'pengguna_id' => $pengguna->id,
            'pakaian_id' => $pakaian->id,
            'foto_kamera_base64' => $dummyPngBase64,
            'hasil_canvas_base64' => $dummyPngBase64,
            'catatan_kecocokan' => 'Pas dan nyaman dipakai',
        ])->assertRedirect('/sesi-coba');

        $sesi = SesiCoba::first();
        $this->assertNotNull($sesi);
        $this->assertEquals('selesai_fallback', $sesi->status);
        Storage::disk('public')->assertExists($sesi->foto_kamera);
        Storage::disk('public')->assertExists($sesi->hasil_ai);

        $this->get('/sesi-coba')
            ->assertOk()
            ->assertSee('Hoodie Hitam')
            ->assertSee('Pas dan nyaman dipakai');

        $this->get("/pengguna/{$pengguna->id}")
            ->assertOk()
            ->assertSee('Rafli')
            ->assertSee('Hoodie Hitam')
            ->assertSee('Hoodie')
            ->assertSee('Pas dan nyaman dipakai');
    }

    public function test_sesi_coba_dengan_replicate_api_terkonfigurasi(): void
    {
        Storage::fake('public');
        config(['services.replicate.token' => 'test-token-123']);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        Storage::disk('public')->put('baju/kaos.png', $pngBytes);

        $pengguna = Pengguna::create([
            'nama' => 'Nizar',
            'email' => 'nizar@example.com',
            'role' => 'admin',
        ]);
        $pakaian = Pakaian::create([
            'pengguna_id' => $pengguna->id,
            'nama_baju' => 'Kaos Putih',
            'sumber_marketplace' => 'Lazada',
            'gambar_baju' => 'baju/kaos.png',
            'harga' => 90000,
        ]);

        Http::fake([
            'https://api.replicate.com/v1/predictions' => Http::response([
                'id' => 'pred_123',
                'status' => 'succeeded',
                'output' => 'https://replicate.delivery/result.png',
                'urls' => ['get' => 'https://api.replicate.com/v1/predictions/pred_123'],
            ], 201),
            'https://replicate.delivery/result.png' => Http::response($pngBytes, 200),
        ]);

        $dummyPngBase64 = 'data:image/png;base64,' . base64_encode($pngBytes);

        $this->post('/sesi-coba', [
            'pengguna_id' => $pengguna->id,
            'pakaian_id' => $pakaian->id,
            'foto_kamera_base64' => $dummyPngBase64,
            'hasil_canvas_base64' => $dummyPngBase64,
            'catatan_kecocokan' => 'Hasil AI bagus',
        ])->assertRedirect('/sesi-coba');

        $sesi = SesiCoba::first();
        $this->assertEquals('selesai_ai', $sesi->status);
        Storage::disk('public')->assertExists($sesi->hasil_ai);
    }

    public function test_sesi_coba_dapat_diperbarui_diunduh_dan_dihapus_beserta_file_storage(): void
    {
        Storage::fake('public');

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        Storage::disk('public')->put('kamera/test-cam.png', $pngBytes);
        Storage::disk('public')->put('hasil/test-out.png', $pngBytes);

        $pengguna = Pengguna::create([
            'nama' => 'Gaza',
            'email' => 'gaza-crud@example.com',
            'role' => 'user',
        ]);
        $pakaian = Pakaian::create([
            'pengguna_id' => $pengguna->id,
            'nama_baju' => 'Jaket Denim',
            'sumber_marketplace' => 'Shopee',
            'gambar_baju' => 'baju/jaket.png',
            'harga' => 250000,
        ]);

        $sesi = SesiCoba::create([
            'pengguna_id' => $pengguna->id,
            'pakaian_id' => $pakaian->id,
            'foto_kamera' => 'kamera/test-cam.png',
            'hasil_ai' => 'hasil/test-out.png',
            'status' => 'selesai_ai',
            'catatan_kecocokan' => 'Catatan awal',
        ]);

        // Update catatan kecocokan
        $this->patch("/sesi-coba/{$sesi->id}", [
            'catatan_kecocokan' => 'Ukuran L sangat pas di bahu',
        ])->assertRedirect('/sesi-coba');

        $this->assertDatabaseHas('sesi_coba', [
            'id' => $sesi->id,
            'catatan_kecocokan' => 'Ukuran L sangat pas di bahu',
        ]);

        // Unduh hasil try-on
        $downloadResponse = $this->get("/sesi-coba/{$sesi->id}/download");
        $downloadResponse->assertOk();
        $this->assertStringContainsString(
            'virtual-fitcheck-sesi-' . $sesi->id . '.png',
            (string) $downloadResponse->headers->get('content-disposition')
        );

        // Hapus riwayat & verifikasi file gambar ikut terhapus
        $this->delete("/sesi-coba/{$sesi->id}")
            ->assertRedirect('/sesi-coba');

        $this->assertDatabaseMissing('sesi_coba', ['id' => $sesi->id]);
        Storage::disk('public')->assertMissing('kamera/test-cam.png');
        Storage::disk('public')->assertMissing('hasil/test-out.png');
    }

    public function test_sesi_coba_mode_fallback_manual_tidak_memanggil_replicate(): void
    {
        Storage::fake('public');
        Http::fake();
        config(['services.replicate.token' => 'token-aktif-123']);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        Storage::disk('public')->put('baju/kemeja.png', $pngBytes);

        $pengguna = Pengguna::create([
            'nama' => 'Tester',
            'email' => 'tester-fallback@example.com',
            'role' => 'user',
        ]);
        $pakaian = Pakaian::create([
            'pengguna_id' => $pengguna->id,
            'nama_baju' => 'Kemeja Linen',
            'sumber_marketplace' => 'TikTok Shop',
            'gambar_baju' => 'baju/kemeja.png',
            'harga' => 135000,
        ]);

        $dummyPngBase64 = 'data:image/png;base64,' . base64_encode($pngBytes);

        $this->post('/sesi-coba', [
            'pengguna_id' => $pengguna->id,
            'pakaian_id' => $pakaian->id,
            'foto_kamera_base64' => $dummyPngBase64,
            'hasil_canvas_base64' => $dummyPngBase64,
            'render_mode' => 'fallback',
        ])->assertRedirect('/sesi-coba');

        Http::assertNothingSent();
        $sesi = SesiCoba::first();
        $this->assertEquals('selesai_fallback', $sesi->status);
    }
}
