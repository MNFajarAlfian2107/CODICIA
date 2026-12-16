<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class BuildAssets extends Command
{
    protected $signature = 'codicia:build-assets';

    protected $description = 'Minify public/assets/css/store.css menjadi store.min.css (dipakai layout)';

    public function handle(): int
    {
        $src = public_path('assets/css/store.css');
        $css = file_get_contents($src);

        $css = preg_replace('!/\*.*?\*/!s', '', $css);          // komentar
        $css = preg_replace('/\s+/', ' ', $css);                 // spasi berlebih
        $css = preg_replace('/\s*([{};,>])\s*/', '$1', $css);    // spasi di sekitar simbol
        $css = str_replace(';}', '}', $css);

        file_put_contents(public_path('assets/css/store.min.css'), trim($css));
        $this->info('store.min.css dibuat (' . round(strlen($css) / 1024, 1) . ' KB).');

        return self::SUCCESS;
    }
}
