<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\Department;
use App\Models\Device;
use App\Models\DeviceCheck;
use App\Models\Facility;
use App\Models\MaintenanceRequest;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * A made-up hospital for demos and screenshots. No real people or records.
 * Run with: php artisan db:seed --class=DemoSeeder
 * Sign in as demo@afyagrid.test with the password "password".
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('DemoSeeder creates a known password, so it only runs locally.');
        }

        if (Facility::where('code', 'DEMO')->exists()) {
            $this->command?->warn('Demo hospital already exists.');

            return;
        }

        mt_srand(7);
        $this->call(RoleSeeder::class);

        $facility = Facility::create(['name' => 'Mfano Demo Hospital', 'code' => 'DEMO', 'county' => 'Demo', 'level' => 'Level 4']);
        $base = ['facility_id' => $facility->id];

        $departments = collect([
            'OPD' => 'Outpatient', 'CAS' => 'Casualty', 'MLW' => 'Male Ward', 'FMW' => 'Female Ward', 'MAT' => 'Maternity',
            'PED' => 'Pediatrics', 'ICU' => 'ICU', 'THR' => 'Theatre', 'RAD' => 'Radiology', 'LAB' => 'Laboratory',
            'PHA' => 'Pharmacy', 'DEN' => 'Dental', 'EYE' => 'Eye Clinic', 'PHY' => 'Physiotherapy', 'ANC' => 'Antenatal',
            'NUT' => 'Nutrition', 'ICT' => 'ICT', 'ADM' => 'Administration', 'ACC' => 'Accounts', 'PRC' => 'Procurement',
            'REC' => 'Records', 'SEC' => 'Security', 'HR' => 'Human Resources', 'STR' => 'Stores',
        ])->map(fn ($name, $code) => Department::create([...$base, 'name' => $name, 'code' => $code])->id);

        $people = collect([
            ['Demo Admin', 'demo', 'ICT Manager', 'ICT', ['facility_admin', 'ict_officer']],
            ['Achieng Demo', 'achieng', 'ICT Officer', 'ICT', ['ict_officer']],
            ['Mwangi Demo', 'mwangi', 'ICT Officer', 'ICT', ['ict_officer']],
            ['Halima Demo', 'halima', 'Nurse in Charge', 'MAT', ['staff']],
            ['Kiprono Demo', 'kiprono', 'Lab Technologist', 'LAB', ['staff']],
            ['Wanjiru Demo', 'wanjiru', 'Pharmacist', 'PHA', ['staff']],
            ['Otieno Demo', 'otieno', 'Accountant', 'ACC', ['staff']],
            ['Zawadi Demo', 'zawadi', 'Records Officer', 'REC', ['staff']],
        ])->map(function ($person) use ($base, $departments) {
            [$name, $login, $job, $department, $roles] = $person;
            $user = User::create([
                ...$base, 'name' => $name, 'email' => "$login@afyagrid.test", 'password' => 'password',
                'job_title' => $job, 'department_id' => $departments[$department], 'is_active' => true,
            ]);
            $user->syncRoles($roles);

            return $user->id;
        });

        $tickets = [
            ['Lab results not reaching the wards', 'LAB', 'Network', 'Critical', 'In Progress'],
            ['Label printer jams on every second label', 'PHA', 'Printer', 'Medium', 'Open'],
            ['New nurse needs a system account', 'MAT', 'Account / Access', 'Medium', 'Pending'],
            ['X-ray viewing station will not start', 'RAD', 'Hardware', 'High', 'Escalated'],
            ['Slow internet at the billing desk', 'ACC', 'Network', 'Medium', 'In Progress'],
            ['Triage computer needs more memory', 'CAS', 'Hardware', 'Low', 'Open'],
            ['Queue display stuck on the same number', 'OPD', 'Software', 'High', 'Open'],
            ['Cannot open scanned patient files', 'REC', 'Software', 'High', 'In Progress'],
            ['Keyboard replacement at reception', 'OPD', 'Hardware', 'Low', 'Open'],
            ['Password reset for the store clerk', 'STR', 'Account / Access', 'Low', 'Pending'],
            ['Wi-Fi drops in the antenatal clinic', 'ANC', 'Network', 'Medium', 'Resolved'],
            ['Printer offline in administration', 'ADM', 'Printer', 'Medium', 'Resolved'],
            ['Payroll software update', 'HR', 'Software', 'Medium', 'Closed'],
            ['Monitor flickering at the nurses station', 'FMW', 'Hardware', 'Medium', 'Resolved'],
            ['Barcode scanner not reading', 'STR', 'Hardware', 'Medium', 'Open'],
            ['Shared folder access for procurement', 'PRC', 'Account / Access', 'Low', 'Resolved'],
            ['Backup power unit beeping', 'ICU', 'Hardware', 'High', 'Resolved'],
            ['Replace network cable in theatre', 'THR', 'Network', 'High', 'Closed'],
        ];
        foreach (array_reverse($tickets) as $i => [$title, $department, $category, $priority, $status]) {
            $created = now()->subHours((count($tickets) - $i) * 9);
            $done = in_array($status, ['Resolved', 'Closed']);
            (new Ticket)->forceFill([
                ...$base, 'ticket_number' => sprintf('ICT-%s-%04d', now()->format('Y'), $i + 1), 'title' => $title,
                'description' => 'Example ticket for demonstration.', 'department_id' => $departments[$department],
                'reported_by_id' => $people[mt_rand(3, 7)], 'assigned_to_id' => $status === 'Open' ? null : $people[mt_rand(1, 2)],
                'category' => $category, 'priority' => $priority, 'status' => $status,
                'resolution_notes' => $done ? 'Fixed and confirmed with the department.' : null,
                'resolved_at' => $done ? $created->copy()->addHours(4) : null, 'created_at' => $created, 'updated_at' => $created,
            ])->save();
        }

        $requests = [
            ['Theatre air conditioning not cooling', 'THR', 'HVAC', 'Critical', 'In Progress', 48500],
            ['Leaking tap in the sluice room', 'MAT', 'Plumbing', 'Medium', 'Open', null],
            ['Autoclave service due', 'THR', 'Medical Equipment', 'High', 'Pending Parts', 32000],
            ['Broken waiting bench', 'OPD', 'Furniture', 'Low', 'Open', null],
            ['Socket sparking in records office', 'REC', 'Electrical', 'High', 'Completed', 4200],
            ['Repaint pediatrics play area', 'PED', 'Civil / Building', 'Low', 'Completed', 27500],
            ['Corridor lights out near male ward', 'MLW', 'Electrical', 'Medium', 'Completed', 6800],
            ['Blocked drain behind laundry', 'ADM', 'Plumbing', 'High', 'Completed', 9500],
        ];
        foreach (array_reverse($requests) as $i => [$title, $department, $category, $priority, $status, $cost]) {
            $created = now()->subHours((count($requests) - $i) * 20);
            (new MaintenanceRequest)->forceFill([
                ...$base, 'request_number' => sprintf('DEMO-MNT-%04d', $i + 1), 'title' => $title, 'department_id' => $departments[$department],
                'reported_by_id' => $people[mt_rand(3, 7)], 'assigned_to_id' => $status === 'Open' ? null : $people[mt_rand(1, 2)],
                'category' => $category, 'priority' => $priority, 'status' => $status, 'cost' => $cost,
                'completed_at' => $status === 'Completed' ? $created->copy()->addDay() : null, 'created_at' => $created, 'updated_at' => $created,
            ])->save();
        }

        $assets = [
            ['Triage desktop', 'Computer', 'CAS', 'Active', 'Good'], ['Ward laptop', 'Computer', 'FMW', 'Active', 'Good'],
            ['Pharmacy label printer', 'Printer', 'PHA', 'Under Repair', 'Fair'], ['Records scanner', 'Scanner', 'REC', 'Active', 'Good'],
            ['Staff attendance reader', 'Biometric', 'HR', 'Active', 'Good'], ['Patient monitor', 'Medical', 'ICU', 'Active', 'Good'],
            ['Ultrasound machine', 'Medical', 'ANC', 'Active', 'Fair'], ['Server room UPS', 'Power', 'ICT', 'Active', 'Good'],
            ['X-ray viewing station', 'Computer', 'RAD', 'Under Repair', 'Poor'], ['Billing desktop', 'Computer', 'ACC', 'Active', 'Good'],
            ['Core network switch', 'Network', 'ICT', 'Active', 'Good'], ['Old reception printer', 'Printer', 'OPD', 'Retired', 'Poor'],
        ];
        foreach ($assets as $i => [$name, $category, $department, $status, $condition]) {
            Asset::create([
                ...$base, 'asset_code' => sprintf('DEMO-AST-%04d', $i + 1), 'name' => $name, 'category' => $category, 'brand' => 'Example',
                'serial_number' => sprintf('SN-%05d', mt_rand(10000, 99999)), 'department_id' => $departments[$department], 'status' => $status,
                'condition' => $condition, 'warranty_expires_at' => now()->addDays(25 + $i * 40),
            ]);
        }

        $devices = [
            ['Core switch', 'Switch', 'ICT', 'Server room', 'Online'], ['Internet router', 'Router', 'ICT', 'Server room', 'Online'],
            ['File server', 'Server', 'ICT', 'Server room', 'Online'], ['Laboratory switch', 'Switch', 'LAB', 'Lab corridor', 'Offline'],
            ['Maternity access point', 'Access Point', 'MAT', 'Nurses station', 'Online'], ['Outpatient access point', 'Access Point', 'OPD', 'Waiting area', 'Online'],
            ['Pharmacy printer', 'Printer', 'PHA', 'Dispensing counter', 'Online'], ['Gate attendance reader', 'Biometric', 'SEC', 'Main gate', 'Online'],
        ];
        foreach ($devices as $i => [$name, $type, $department, $location, $status]) {
            $device = Device::create([
                ...$base, 'device_code' => sprintf('DEMO-NET-%04d', $i + 1), 'name' => $name, 'type' => $type, 'ip_address' => '192.0.2.'.($i + 10),
                'department_id' => $departments[$department], 'location' => $location, 'status' => $status, 'is_monitored' => true,
                'last_checked_at' => now()->subMinutes(4), 'last_seen_at' => $status === 'Online' ? now()->subMinutes(4) : now()->subHours(3),
            ]);
            foreach (range(0, 7) as $n) {
                $up = $status === 'Online' || $n > 5;
                DeviceCheck::create([
                    ...$base, 'device_id' => $device->id, 'status' => $up ? 'Online' : 'Offline',
                    'latency_ms' => $up ? mt_rand(1, 14) : null, 'checked_at' => now()->subMinutes(4 + $n * 30),
                ]);
            }
        }
    }
}
