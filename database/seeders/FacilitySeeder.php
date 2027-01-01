<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Facility;
use Illuminate\Database\Seeder;

class FacilitySeeder extends Seeder
{
    public function run(): void
    {
        $facility = Facility::firstOrCreate(
            ['code' => 'MAIN'],
            [
                'name' => 'My Hospital',
                'county' => 'Nairobi',
                'level' => 'Level 4',
                'is_active' => true,
            ]
        );

        // Department name => short code
        // Edit this list freely — existing departments will not be duplicated.
        $departments = [
            // Clinical / Wards
            'OPD'               => 'OPD',
            'Casualty'          => 'CAS',
            'Male Ward'         => 'MLW',
            'Female Ward'       => 'FMW',
            'Maternity'         => 'MAT',
            'Pediatric Ward'    => 'PED',
            'ICU'               => 'ICU',
            'Theatre'           => 'THR',
            'Radiology'         => 'RAD',
            'Laboratory'        => 'LAB',
            'Pharmacy'          => 'PHA',
            'Dental'            => 'DEN',
            'Eye Clinic'        => 'EYE',
            'Physiotherapy'     => 'PHY',
            'Antenatal'         => 'ANC',
            'CCC'               => 'CCC',
            'Nutrition'         => 'NUT',
            'Mental Health'     => 'MEN',

            // Administrative / Support
            'ICT'               => 'ICT',
            'CEO Office'        => 'CEO',
            'Admin Office'      => 'ADM',
            'Accounts'          => 'ACC',
            'Procurement'       => 'PRC',
            'Records'           => 'REC',
            'Security'          => 'SEC',
            'Human Resources'   => 'HR',
            'Reception'         => 'FRO',
            'Stores'            => 'STR',
            'Laundry'           => 'LAU',
            'Catering'          => 'KIT',
            'Maintenance'       => 'MNT',
        ];

        foreach ($departments as $name => $code) {
            Department::firstOrCreate(
                ['facility_id' => $facility->id, 'name' => $name],
                ['code' => $code]
            );
        }
    }
}