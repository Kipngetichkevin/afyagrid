<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $facility = Facility::where('code', 'MAIN')->firstOrFail();
        $ict  = Department::where('facility_id', $facility->id)->where('name', 'ICT')->first();

        // Existing accounts are left alone, so re-seeding never resets a changed password.
        $password = env('ADMIN_PASSWORD') ?: (app()->environment('local', 'testing') ? 'password' : null);

        if (! $password) {
            throw new \RuntimeException('Set ADMIN_PASSWORD in .env before seeding outside local development.');
        }

        $admin = User::firstOrCreate(
            ['email' => 'admin@afyagrid.test'],
            [
                'name' => 'Administrator',
                'password' => Hash::make($password),
                'facility_id' => $facility->id,
                'department_id' => $ict?->id,
                'phone' => '0700000000',
                'job_title' => 'ICT Officer',
                'is_active' => true,
            ]
        );

        if ($admin->wasRecentlyCreated) {
            $admin->syncRoles(['facility_admin', 'ict_officer']);
        }
    }
}