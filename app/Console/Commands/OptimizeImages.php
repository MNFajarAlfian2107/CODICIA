<?php

namespace App\Console\Commands;

use App\Services\ImageOptimizer;
use Illuminate\Console\Command;

class OptimizeImages extends Command
{
    protected $signature = 'codicia:optimize-images {--force : Buat ulang meskipun varian sudah ada}';

    protected $description = 'Buat varian WebP responsif untuk semua foto produk dan aset toko';

    public function handle(): int
    {
        if (!ImageOptimizer::available()) {
            $this->error('Ekstensi PHP GD (dengan dukungan WebP) belum aktif. Aktifkan extension=gd di php.ini.');
            return self::FAILURE;
        }

        $dirs = [public_path('assets/img'), storage_path('app/public/products')];
        $count = 0;

        foreach ($dirs as $dir) {
            foreach (glob($dir . '/*.{jpg,jpeg,png,JPG,JPEG,PNG}', GLOB_BRACE) ?: [] as $file) {
                $base = preg_replace('/\.[A-Za-z0-9]+$/', '', $file);
                if (!$this->option('force') && glob($base . '-*.webp')) {
                    continue;
                }
                $made = ImageOptimizer::variants($file);
                $count += count($made);
                $this->line(basename($file) . ' -> ' . count($made) . ' varian');
            }
        }

        $this->info("Selesai. {$count} file WebP dibuat.");

        return self::SUCCESS;
    }
}
