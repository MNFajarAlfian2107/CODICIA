<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\{Product,Voucher};
class DatabaseSeeder extends Seeder { public function run(): void {
    foreach(json_decode(file_get_contents(__DIR__.'/products.json'),true,512,JSON_THROW_ON_ERROR) as $p) Product::firstOrCreate(['slug'=>$p['slug']],$p);
    Voucher::firstOrCreate(['code'=>'CODICIA10'],['discount_type'=>'percent','discount_value'=>10,'min_order'=>200000,'max_uses'=>100,'expires_at'=>'2027-12-31 23:59:59']);
}}
