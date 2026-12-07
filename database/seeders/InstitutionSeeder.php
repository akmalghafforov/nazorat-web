<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Institution;
use Illuminate\Database\Seeder;

/**
 * Imports the 122 institutions from the official registries
 * (public medical, private medical, pharmacies of Sughd region).
 * Text was converted from the legacy Tajik font encoding to Unicode.
 */
class InstitutionSeeder extends Seeder
{
    public function run(): void
    {
        $rows = json_decode(file_get_contents(database_path('data/institutions.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach ($rows as $row) {
            $districtId = $row['district']
                ? District::firstOrCreate(['region' => 'Суғд', 'name' => $row['district']])->id
                : null;

            Institution::withTrashed()->firstOrCreate(
                ['name' => $row['name'], 'type' => $row['type'], 'branch_no' => $row['branch']],
                ['network' => $row['network'], 'district_id' => $districtId, 'is_active' => true],
            );
        }
    }
}
