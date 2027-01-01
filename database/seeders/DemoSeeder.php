<?php

namespace Database\Seeders;

use App\Models\AreaOutage;
use App\Models\Asset;
use App\Models\Department;
use App\Models\Device;
use App\Models\DeviceCheck;
use App\Models\Facility;
use App\Models\InternetCheck;
use App\Models\MaintenanceRequest;
use App\Models\NetworkNode;
use App\Models\NetworkSetting;
use App\Models\SpeedTest;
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

        // Running it again replaces the demo hospital. Other facilities are not touched.
        if ($old = Facility::where('code', 'DEMO')->first()) {
            foreach ([AreaOutage::class, InternetCheck::class, SpeedTest::class, NetworkNode::class, NetworkSetting::class, DeviceCheck::class, Device::class, Ticket::class, MaintenanceRequest::class, Asset::class] as $model) {
                $model::withoutGlobalScopes()->where('facility_id', $old->id)->delete();
            }
            User::where('facility_id', $old->id)->get()->each->delete();
            Department::where('facility_id', $old->id)->delete();
            $old->delete();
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

        // Newer open work, then older finished tickets so the two-week chart has some history
        array_splice($tickets, 3, 0, [
            ['Check-in computer freezes at busy hours', 'OPD', 'Hardware', 'High', 'In Progress'],
            ['Ward printer needs toner', 'MAT', 'Printer', 'Low', 'Open'],
            ['Bedside screen not saving readings', 'ICU', 'Software', 'High', 'Open'],
        ]);
        $finished = [
            ['Replace faulty mouse', 'Hardware'], ['Reset email password', 'Account / Access'], ['Printer paper jam', 'Printer'],
            ['No network at desk', 'Network'], ['Update antivirus', 'Software'], ['Add user to shared folder', 'Account / Access'],
        ];
        $codes = $departments->keys();
        foreach (range(0, 25) as $n) {
            [$title, $category] = $finished[$n % count($finished)];
            $tickets[] = [$title, $codes[($n * 7) % $codes->count()], $category, ['Low', 'Medium', 'Medium', 'High'][$n % 4], $n % 3 ? 'Resolved' : 'Closed'];
        }

        $hours = collect($tickets)->map(fn () => mt_rand(2, 318))->sort()->values();
        foreach (array_reverse($tickets, true) as $position => [$title, $department, $category, $priority, $status]) {
            $i = count($tickets) - 1 - $position;
            $created = now()->subHours($hours[$position]);
            $done = in_array($status, ['Resolved', 'Closed']);
            (new Ticket)->forceFill([
                ...$base, 'ticket_number' => sprintf('ICT-%s-%04d', now()->format('Y'), $i + 1), 'title' => $title,
                'description' => 'Example ticket for demonstration.', 'department_id' => $departments[$department],
                'reported_by_id' => $people[mt_rand(3, 7)], 'assigned_to_id' => $status === 'Open' ? null : $people[mt_rand(1, 2)],
                'category' => $category, 'priority' => $priority, 'status' => $status,
                'resolution_notes' => $done ? 'Fixed and confirmed with the department.' : null,
                'resolved_at' => $done ? $created->copy()->addHours(mt_rand(1, 30))->min(now()) : null, 'created_at' => $created, 'updated_at' => $created,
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
            foreach (range(0, 23) as $n) {
                $up = $status === 'Online' ? mt_rand(1, 40) > 1 || $n === 0 : $n > 5;
                DeviceCheck::create([
                    ...$base, 'device_id' => $device->id, 'status' => $up ? 'Online' : 'Offline',
                    'latency_ms' => $up ? mt_rand(1, 14) : null, 'checked_at' => now()->subMinutes(4 + $n * 30),
                ]);
            }
        }

        // Monitoring is off for the demo: 192.0.2.x is reserved for examples and is not a real network
        NetworkSetting::create([...$base, 'provider' => 'Example Fibre', 'subnet' => '192.0.2.0/24', 'gateway' => '192.0.2.1', 'is_enabled' => false, 'last_scanned_at' => now()->subMinutes(12)]);

        $checks = [];
        foreach (range(1439, 0) as $minute) {
            $offline = ($minute > 800 && $minute < 818) || ($minute > 302 && $minute < 308);
            $busy = now()->subMinutes($minute)->hour >= 8 && now()->subMinutes($minute)->hour < 17;
            $latency = $offline ? null : mt_rand(18, 30) + ($busy ? mt_rand(8, 40) : 0);
            $checks[] = [
                ...$base, 'status' => $offline ? 'Offline' : 'Online', 'latency_ms' => $latency, 'packet_loss' => $offline ? 100 : 0,
                'gateway_online' => ! ($minute > 302 && $minute < 308), 'dns_working' => $offline ? null : true, 'checked_at' => now()->subMinutes($minute),
            ];
        }
        foreach (array_chunk($checks, 200) as $chunk) {
            InternetCheck::insert($chunk);
        }

        foreach ([[2, 46.2, 18.9], [26, 48.7, 19.4], [50, 31.5, 17.2]] as [$hours, $down, $up]) {
            SpeedTest::create([...$base, 'download_mbps' => $down, 'upload_mbps' => $up, 'tested_at' => now()->subHours($hours)]);
        }

        $names = ['front-desk', 'triage-pc', 'ward-laptop', 'billing', 'records', 'pharmacy', 'lab-station', 'office', 'camera', 'tablet'];
        foreach ([1, ...range(10, 17), ...range(30, 62), ...range(101, 138, 2), 201, 202, 203, 204, 240] as $n => $last) {
            $online = $last < 18 || $last > 200 ? $last !== 13 : mt_rand(1, 10) > 2;
            NetworkNode::create([
                ...$base, 'ip_address' => "192.0.2.$last", 'mac_address' => sprintf('02:00:00:%02X:%02X:%02X', mt_rand(0, 255), mt_rand(0, 255), $last),
                'hostname' => match (true) { $last === 1 => 'gateway', $last < 18, $last > 200 => null, default => $names[$n % 10].'-'.$last },
                'is_online' => $online, 'is_known' => $last < 200, 'latency_ms' => $online && $last !== 203 ? mt_rand(1, 9) : null,
                'first_seen_at' => now()->subDays($last > 200 ? 0 : 30), 'last_seen_at' => $online ? now()->subMinutes(12) : now()->subHours($last === 13 ? 3 : mt_rand(2, 60)),
            ]);
        }

        // Which equipment serves which area, and what it is plugged into
        $byName = Device::withoutGlobalScopes()->where('facility_id', $facility->id)->get()->keyBy('name');
        foreach (['Core switch' => 'Internet router', 'Laboratory switch' => 'Core switch', 'Maternity access point' => 'Core switch', 'Outpatient access point' => 'Core switch', 'Gate attendance reader' => 'Core switch'] as $name => $parent) {
            $byName[$name]->update(['parent_id' => $byName[$parent]->id]);
        }
        foreach ([
            'Core switch' => ['ICT', 'ADM', 'ACC', 'HR', 'PRC', 'REC', 'STR'], 'Laboratory switch' => ['LAB', 'RAD', 'PHA'],
            'Maternity access point' => ['MAT', 'ANC', 'PED', 'FMW', 'MLW', 'ICU', 'THR'], 'Outpatient access point' => ['OPD', 'CAS', 'DEN', 'EYE', 'NUT'],
            'Gate attendance reader' => ['SEC'],
        ] as $name => $codes) {
            $byName[$name]->areas()->sync($departments->only($codes)->values());
        }

        $log = [];
        foreach (['LAB', 'RAD', 'PHA'] as $code) {
            $log[] = [$code, 'Laboratory switch', 180, null];
        }
        array_push($log, ['OPD', 'Outpatient access point', 1700, 1676], ['CAS', 'Outpatient access point', 1700, 1676], ['SEC', 'Gate attendance reader', 2900, 2888], ['MAT', 'Maternity access point', 4400, 4359]);
        foreach ($log as [$code, $name, $from, $to]) {
            AreaOutage::create([
                ...$base, 'department_id' => $departments[$code], 'device_id' => $byName[$name]->id, 'cause' => "$name is not answering",
                'started_at' => now()->subMinutes($from), 'ended_at' => $to ? now()->subMinutes($to) : null,
            ]);
        }
    }
}
