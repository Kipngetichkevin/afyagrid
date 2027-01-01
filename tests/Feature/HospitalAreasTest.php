<?php

namespace Tests\Feature;

use App\Models\AreaOutage;
use App\Models\Department;
use App\Models\Device;
use App\Models\Facility;
use App\Models\InternetCheck;
use App\Models\NetworkSetting;
use App\Models\User;
use App\Services\AreaStatus;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HospitalAreasTest extends TestCase
{
    use RefreshDatabase;

    private Facility $facility;

    private Department $lab;

    private Department $ward;

    private Device $core;

    private Device $labSwitch;

    private Device $wardSwitch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        $this->facility = Facility::create(['name' => 'Hospital A', 'code' => 'HA']);
        NetworkSetting::create(['facility_id' => $this->facility->id, 'subnet' => '192.168.1.0/24', 'is_enabled' => true]);
        $this->lab = Department::create(['facility_id' => $this->facility->id, 'name' => 'Laboratory']);
        $this->ward = Department::create(['facility_id' => $this->facility->id, 'name' => 'Ward']);
        $this->core = $this->device('Core switch', 1);
        $this->labSwitch = $this->device('Lab switch', 2, $this->core);
        $this->wardSwitch = $this->device('Ward switch', 3, $this->core);
        $this->labSwitch->areas()->attach($this->lab);
        $this->wardSwitch->areas()->attach($this->ward);
    }

    private function device(string $name, int $n, ?Device $parent = null, array $extra = []): Device
    {
        return Device::create(['facility_id' => $this->facility->id, 'device_code' => "HA-NET-000$n", 'name' => $name, 'type' => 'Switch', 'ip_address' => "192.168.1.$n",
            'status' => 'Online', 'is_monitored' => true, 'last_checked_at' => now(), 'parent_id' => $parent?->id, ...$extra]);
    }

    private function area(Department $department): array
    {
        return AreaStatus::forFacility($this->facility->id)->first(fn ($area) => $area['department']->is($department));
    }

    private function officer(): User
    {
        return User::factory()->create(['facility_id' => $this->facility->id, 'is_active' => true])->assignRole('ict_officer');
    }

    public function test_only_the_area_behind_the_failed_switch_is_down(): void
    {
        $this->labSwitch->update(['status' => 'Offline']);

        $this->assertSame(['down', 'Lab switch is not answering'], [$this->area($this->lab)['state'], $this->area($this->lab)['cause']]);
        $this->assertSame('working', $this->area($this->ward)['state']);
    }

    public function test_main_switch_is_named_when_everything_behind_it_fails(): void
    {
        Device::query()->update(['status' => 'Offline']);

        $this->assertSame('Core switch is not answering', $this->area($this->lab)['cause']);
        $this->assertSame('Core switch is not answering', $this->area($this->ward)['cause']);
    }

    public function test_every_area_is_down_when_the_provider_fails(): void
    {
        InternetCheck::create(['facility_id' => $this->facility->id, 'status' => 'Offline', 'gateway_online' => true, 'checked_at' => now()]);

        $this->assertSame(['down', 'The hospital internet connection is down'], [$this->area($this->ward)['state'], $this->area($this->ward)['cause']]);
    }

    public function test_area_with_a_second_working_connection_is_partly_working(): void
    {
        $this->device('Lab access point', 4)->areas()->attach($this->lab);
        $this->labSwitch->update(['status' => 'Offline']);

        $this->assertSame('partial', $this->area($this->lab)['state']);
    }

    public function test_old_results_and_unlinked_areas_are_not_called_working(): void
    {
        $this->labSwitch->update(['last_checked_at' => now()->subHour()]);
        $office = Department::create(['facility_id' => $this->facility->id, 'name' => 'Office']);

        $this->assertSame('unknown', $this->area($this->lab)['state']);
        $this->assertSame('unmonitored', $this->area($office)['state']);
    }

    public function test_switch_serves_its_own_department_by_default(): void
    {
        $office = Department::create(['facility_id' => $this->facility->id, 'name' => 'Office']);
        $this->device('Office switch', 5, null, ['department_id' => $office->id, 'status' => 'Offline']);

        $this->assertSame('down', $this->area($office)['state']);
    }

    public function test_failure_is_logged_once_and_closed_when_it_recovers(): void
    {
        $this->labSwitch->update(['status' => 'Offline']);
        AreaStatus::record($this->facility->id);
        AreaStatus::record($this->facility->id);
        $this->assertNull(AreaOutage::sole()->ended_at);

        $this->travel(7)->minutes();
        $this->labSwitch->update(['status' => 'Online', 'last_checked_at' => now()]);
        AreaStatus::record($this->facility->id);

        $this->assertSame(7, AreaOutage::sole()->minutes());
        $this->assertNotNull(AreaOutage::sole()->ended_at);
    }

    public function test_page_and_dashboard_name_the_area_and_cause(): void
    {
        $this->labSwitch->update(['status' => 'Offline']);
        $this->actingAs($this->officer());

        $this->get('/network/areas')->assertOk()->assertSee('No internet in 1 area')->assertSee('Lab switch is not answering');
        $this->get('/')->assertOk()->assertSee('No internet in Laboratory');
    }

    public function test_areas_can_be_linked_to_equipment(): void
    {
        $this->actingAs($this->officer());
        $this->put('/network/areas', ['served_by' => [$this->lab->id => $this->core->id, $this->ward->id => '']])->assertSessionHasNoErrors();

        $this->assertSame([$this->core->id], $this->lab->servedBy()->pluck('devices.id')->all());
        $this->assertSame(0, $this->ward->servedBy()->count());

        $this->patch("/network/{$this->core->id}", ['areas_shown' => '1', 'areas' => [$this->ward->id], 'is_monitored' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(['Ward'], $this->core->areas()->pluck('name')->all());
    }

    public function test_device_can_be_removed_and_its_open_failure_is_closed(): void
    {
        $this->labSwitch->update(['status' => 'Offline']);
        AreaStatus::record($this->facility->id);

        $this->actingAs($this->officer())->delete("/network/{$this->labSwitch->id}")->assertRedirect('/network');

        $this->assertModelMissing($this->labSwitch);
        $this->assertNotNull(AreaOutage::sole()->ended_at);
    }

    public function test_moving_to_another_network_forgets_the_old_nodes(): void
    {
        \App\Models\NetworkNode::create(['facility_id' => $this->facility->id, 'ip_address' => '192.168.1.9', 'first_seen_at' => now(), 'last_seen_at' => now()]);

        $this->actingAs($this->officer())->put('/network/settings', ['subnet' => '10.0.5.0/24', 'is_enabled' => '1'])->assertSessionHasNoErrors();

        $this->assertSame(0, \App\Models\NetworkNode::count());
    }

    public function test_devices_cannot_depend_on_each_other_in_a_circle(): void
    {
        $this->actingAs($this->officer())
            ->patch("/network/{$this->core->id}", ['parent_id' => $this->labSwitch->id])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_other_facilities_equipment_cannot_be_used(): void
    {
        $other = Facility::create(['name' => 'Hospital B', 'code' => 'HB']);
        $foreign = Device::create(['facility_id' => $other->id, 'device_code' => 'HB-1', 'name' => 'X', 'type' => 'Switch']);

        $this->actingAs($this->officer())->put('/network/areas', ['served_by' => [$this->lab->id => $foreign->id]])->assertSessionHasErrors();
    }

    public function test_ordinary_staff_cannot_open_the_areas_page(): void
    {
        $staff = User::factory()->create(['facility_id' => $this->facility->id, 'is_active' => true])->assignRole('staff');
        $this->actingAs($staff)->get('/network/areas')->assertForbidden();
        $this->get('/')->assertOk();
    }

    public function test_demo_data_loads_twice_and_every_network_page_opens(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('email', 'demo@afyagrid.test')->sole());

        foreach (['areas', 'internet', 'nodes', 'settings', '', 'create', Device::first()->id] as $page) {
            $this->get("/network/$page")->assertOk();
        }
    }
}
