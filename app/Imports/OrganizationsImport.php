<?php

namespace App\Imports;

use App\Models\Organization;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class OrganizationsImport implements ToCollection, WithHeadingRow
{
    public int $importedCount = 0;

    public function collection(Collection $rows): void
    {
        foreach ($rows as $row) {
            $name = trim(strip_tags((string) ($row['nama_organisasi'] ?? $row['name'] ?? '')));
            if ($name === '') {
                continue;
            }

            $code = trim(strip_tags((string) ($row['kode'] ?? $row['code'] ?? '')));

            Organization::updateOrCreate(
                $code !== '' ? ['code' => $code] : ['name' => $name],
                [
                    'name' => $name,
                    'category' => trim(strip_tags((string) ($row['kategori'] ?? $row['category'] ?? 'Umum'))),
                    'province_code' => trim((string) ($row['kode_provinsi'] ?? $row['province_code'] ?? '')) ?: null,
                    'regency_code' => trim((string) ($row['kode_kabkota'] ?? $row['regency_code'] ?? '')) ?: null,
                    'district_code' => trim((string) ($row['kode_kecamatan'] ?? $row['district_code'] ?? '')) ?: null,
                    'address' => trim(strip_tags((string) ($row['alamat'] ?? $row['address'] ?? ''))) ?: null,
                    'email' => filter_var($row['email'] ?? '', FILTER_VALIDATE_EMAIL) ?: null,
                    'phone' => trim(strip_tags((string) ($row['telepon'] ?? $row['phone'] ?? ''))) ?: null,
                    'is_active' => true,
                ]
            );

            $this->importedCount++;
        }
    }
}
