<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Pakaian;
use App\Models\Pengguna;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Seed Pengguna (Tim & Contoh User/Admin)
        $nizar = Pengguna::updateOrCreate(
            ['email' => 'nizar@fitcheck.test'],
            ['nama' => 'Nizar', 'role' => 'admin']
        );
        $rafli = Pengguna::updateOrCreate(
            ['email' => 'rafli@fitcheck.test'],
            ['nama' => 'Rafli', 'role' => 'user']
        );
        $gaza = Pengguna::updateOrCreate(
            ['email' => 'gaza@fitcheck.test'],
            ['nama' => 'Gaza Al Aqsho', 'role' => 'user']
        );

        // 2. Seed Master Kategori (FR-04)
        $kategoriNames = ['Kemeja', 'Jaket', 'Hoodie', 'Casual', 'Formal'];
        $kategoriMap = [];
        foreach ($kategoriNames as $nama) {
            $kat = Kategori::updateOrCreate(['nama_kategori' => $nama]);
            $kategoriMap[$nama] = $kat->id;
        }

        // 3. Buat contoh gambar baju SVG agar katalog awal langsung tampil rapi
        Storage::disk('public')->makeDirectory('baju');
        $samples = [
            [
                'pengguna' => $gaza,
                'nama_baju' => 'Kemeja Flanel Kotak Navy',
                'sumber_marketplace' => 'Shopee',
                'link_produk' => 'https://shopee.co.id',
                'harga' => 145000,
                'file' => 'baju/sample-kemeja-flanel.svg',
                'color' => '#1e3a8a',
                'accent' => '#93c5fd',
                'type' => 'shirt',
                'kategori' => ['Kemeja', 'Casual'],
            ],
            [
                'pengguna' => $rafli,
                'nama_baju' => 'Hoodie Boxy Oversize Sage',
                'sumber_marketplace' => 'TikTok Shop',
                'link_produk' => 'https://shop-id.tokopedia.com',
                'harga' => 189000,
                'file' => 'baju/sample-hoodie-sage.svg',
                'color' => '#3f6212',
                'accent' => '#bef264',
                'type' => 'hoodie',
                'kategori' => ['Hoodie', 'Casual'],
            ],
            [
                'pengguna' => $nizar,
                'nama_baju' => 'Jaket Harrington Hitam',
                'sumber_marketplace' => 'Tokopedia',
                'link_produk' => 'https://www.tokopedia.com',
                'harga' => 249000,
                'file' => 'baju/sample-jaket-harrington.svg',
                'color' => '#18181b',
                'accent' => '#a1a1aa',
                'type' => 'jacket',
                'kategori' => ['Jaket', 'Formal', 'Casual'],
            ],
            [
                'pengguna' => $gaza,
                'nama_baju' => 'Kemeja Oxford Putih Slim',
                'sumber_marketplace' => 'Lazada',
                'link_produk' => 'https://www.lazada.co.id',
                'harga' => 165000,
                'file' => 'baju/sample-kemeja-oxford.svg',
                'color' => '#e2e8f0',
                'accent' => '#64748b',
                'type' => 'shirt',
                'kategori' => ['Kemeja', 'Formal'],
            ],
        ];

        foreach ($samples as $item) {
            Storage::disk('public')->put($item['file'], $this->buildGarmentSvg($item['color'], $item['accent'], $item['type']));

            $pakaian = Pakaian::updateOrCreate(
                ['nama_baju' => $item['nama_baju'], 'pengguna_id' => $item['pengguna']->id],
                [
                    'sumber_marketplace' => $item['sumber_marketplace'],
                    'link_produk' => $item['link_produk'],
                    'gambar_baju' => $item['file'],
                    'harga' => $item['harga'],
                ]
            );

            $katIds = array_map(fn (string $k) => $kategoriMap[$k], $item['kategori']);
            $pakaian->kategori()->sync($katIds);
        }
    }

    private function buildGarmentSvg(string $color, string $accent, string $type): string
    {
        $collar = $type === 'hoodie'
            ? "<path d='M165 68 Q200 35 235 68 Q200 115 165 68 Z' fill='{$accent}' opacity='0.55'/>"
            : "<path d='M165 65 L200 105 L235 65 L218 58 L200 80 L182 58 Z' fill='{$accent}' opacity='0.8'/>";

        $zipper = $type === 'jacket'
            ? "<line x1='200' y1='95' x2='200' y2='335' stroke='{$accent}' stroke-width='4' stroke-dasharray='6 4'/>"
            : '';

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400" width="400" height="400">
  <path d="M140 68 L80 108 L45 190 L98 212 L120 155 L120 340 L280 340 L280 155 L302 212 L355 190 L320 108 L260 68 Q200 92 140 68 Z"
        fill="{$color}" stroke="{$accent}" stroke-width="4" stroke-linejoin="round"/>
  {$collar}
  {$zipper}
</svg>
SVG;
    }
}
