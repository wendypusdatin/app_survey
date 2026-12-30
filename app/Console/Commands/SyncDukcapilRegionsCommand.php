<?php

namespace App\Console\Commands;

use App\Models\Region;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncDukcapilRegionsCommand extends Command
{
    protected $signature = 'region:sync';

    protected $description = 'Sinkronisasi data wilayah hybrid ke tabel master regions berstandar Dukcapil';

    public function handle(): int
    {
        $this->info('Memulai sinkronisasi data wilayah ke tabel regions...');

        $now = now();

        // 1. Sinkronisasi Provinsi
        $provinces = DB::table('indonesia_provinces')->get();
        $provinceData = [];
        foreach ($provinces as $prov) {
            $cleanCode = str_replace('.', '', $prov->code);
            $provinceData[] = [
                'code' => $prov->code,
                'dukcapil_code' => $cleanCode,
                'parent_code' => null,
                'level' => 'province',
                'name' => $prov->name,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        foreach (array_chunk($provinceData, 500) as $chunk) {
            Region::upsert($chunk, ['code'], ['dukcapil_code', 'parent_code', 'level', 'name', 'updated_at']);
        }
        $this->line('✓ Provinsi tersinkronisasi: ' . count($provinceData));

        // 2. Sinkronisasi Kabupaten/Kota
        $cities = DB::table('indonesia_cities')->get();
        $cityData = [];
        foreach ($cities as $city) {
            $cleanCode = str_replace('.', '', $city->code);
            $cityData[] = [
                'code' => $city->code,
                'dukcapil_code' => $cleanCode,
                'parent_code' => $city->province_code,
                'level' => 'regency',
                'name' => $city->name,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        foreach (array_chunk($cityData, 500) as $chunk) {
            Region::upsert($chunk, ['code'], ['dukcapil_code', 'parent_code', 'level', 'name', 'updated_at']);
        }
        $this->line('✓ Kabupaten/Kota tersinkronisasi: ' . count($cityData));

        // 3. Sinkronisasi Kecamatan
        $districts = DB::table('indonesia_districts')->get();
        $districtData = [];
        foreach ($districts as $dist) {
            $cleanCode = str_replace('.', '', $dist->code);
            $districtData[] = [
                'code' => $dist->code,
                'dukcapil_code' => $cleanCode,
                'parent_code' => $dist->city_code,
                'level' => 'district',
                'name' => $dist->name,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        foreach (array_chunk($districtData, 1000) as $chunk) {
            Region::upsert($chunk, ['code'], ['dukcapil_code', 'parent_code', 'level', 'name', 'updated_at']);
        }
        $this->line('✓ Kecamatan tersinkronisasi: ' . count($districtData));

        $this->info('Sinkronisasi wilayah selesai 100%!');

        return self::SUCCESS;
    }
}
