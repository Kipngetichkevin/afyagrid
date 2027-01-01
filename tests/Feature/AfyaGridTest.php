<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Department;
use App\Models\Device;
use App\Models\Facility;
use App\Models\MaintenanceRequest;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AfyaGridTest extends TestCase
{
    use RefreshDatabase;

    private Facility $facility;

    private Department $department;

    private User $admin;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $this->facility = Facility::create(['name' => 'Hospital A', 'code' => 'HA']);
        $this->department = Department::create(['facility_id' => $this->facility->id, 'name' => 'ICT']);
        $this->admin = $this->makeUser($this->facility, 'facility_admin');
        $this->staff = $this->makeUser($this->facility, 'staff');
    }

    private function makeUser(?Facility $facility, ?string $role, array $attributes = []): User
    {
        $user = User::factory()->create([
            'facility_id' => $facility?->id,
            'is_active' => true,
            ...$attributes,
        ]);

        if ($role) {
            $user->assignRole($role);
        }

        return $user;
    }

    private function ticketData(array $overrides = []): array
    {
        return [
            'title' => 'Printer down',
            'department_id' => $this->department->id,
            'category' => 'Printer',
            'priority' => 'High',
            ...$overrides,
        ];
    }

    private function makeTicket(array $overrides = []): Ticket
    {
        return Ticket::create([
            'facility_id' => $this->facility->id,
            'ticket_number' => 'ICT-2026-0001',
            'title' => 'Printer down',
            ...$overrides,
        ]);
    }

    private function makeDevice(array $overrides = []): Device
    {
        return Device::create([
            'facility_id' => $this->facility->id,
            'device_code' => 'HA-NET-0001',
            'name' => 'Core Switch',
            'type' => 'Switch',
            'is_monitored' => true,
            ...$overrides,
        ]);
    }

    private function makeAsset(array $overrides = []): Asset
    {
        return Asset::create([
            'facility_id' => $this->facility->id,
            'asset_code' => 'HA-AST-0001',
            'name' => 'Front desk PC',
            'category' => 'Computer',
            'status' => 'Active',
            'condition' => 'Good',
            ...$overrides,
        ]);
    }

    private function makeMaintenance(array $overrides = []): MaintenanceRequest
    {
        return MaintenanceRequest::create([
            'facility_id' => $this->facility->id,
            'request_number' => 'HA-MNT-0001',
            'title' => 'Leaking tap',
            'category' => 'Plumbing',
            ...$overrides,
        ]);
    }

    // ---- Authentication -------------------------------------------------

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/login')->assertOk();
    }

    public function test_active_user_can_log_in(): void
    {
        $this->post('/login', ['email' => $this->staff->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->staff);
    }

    public function test_deactivated_user_cannot_log_in(): void
    {
        $this->staff->update(['is_active' => false]);

        $this->post('/login', ['email' => $this->staff->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_deactivated_while_signed_in_is_logged_out(): void
    {
        $this->staff->update(['is_active' => false]);

        $this->actingAs($this->staff)->get('/')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_repeated_failed_logins_are_blocked(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $this->staff->email, 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => $this->staff->email, 'password' => 'password']);
        $this->assertGuest();
    }

    public function test_login_page_does_not_show_working_credentials(): void
    {
        $this->get('/login')->assertDontSee('Pilot demo login');
    }

    // ---- Pages ----------------------------------------------------------

    public function test_every_page_opens_for_an_admin(): void
    {
        $ticket = $this->makeTicket();
        $asset = $this->makeAsset();
        $device = $this->makeDevice();
        $maintenance = $this->makeMaintenance();

        $urls = [
            '/', '/tickets', '/tickets/create', "/tickets/{$ticket->id}",
            '/assets', '/assets/create', "/assets/{$asset->id}", "/assets/{$asset->id}/label",
            '/network', '/network/create', "/network/{$device->id}",
            '/maintenance', '/maintenance/create', "/maintenance/{$maintenance->id}",
            '/staff', '/staff/create', "/staff/{$this->staff->id}/edit",
            '/departments', "/departments/{$this->department->id}/edit",
            '/reports', '/reports/print', '/reports/export/tickets', '/reports/export/assets',
            '/reports/export/maintenance', '/reports/export/network',
        ];

        $failed = [];
        foreach ($urls as $url) {
            $status = $this->actingAs($this->admin)->get($url)->getStatusCode();
            if ($status !== 200) {
                $failed[$url] = $status;
            }
        }

        $this->assertSame([], $failed);
    }

    public function test_dashboard_is_rendered_once(): void
    {
        $html = $this->actingAs($this->admin)->get('/')->getContent();

        $this->assertSame(1, substr_count($html, '<!DOCTYPE html>'));
        $this->assertStringContainsString('Recent maintenance', $html);
    }

    public function test_asset_label_shows_code_and_qr(): void
    {
        $asset = $this->makeAsset();

        $this->actingAs($this->admin)->get("/assets/{$asset->id}/label")
            ->assertSee('HA-AST-0001')
            ->assertSee('<svg', false);
    }

    public function test_ordinary_staff_do_not_see_buttons_they_cannot_use(): void
    {
        $ticket = $this->makeTicket();
        $asset = $this->makeAsset();
        $device = $this->makeDevice();
        $maintenance = $this->makeMaintenance();

        $this->actingAs($this->staff);
        $this->get('/')->assertOk()->assertDontSee(route('reports.index'));
        $this->get('/assets')->assertOk()->assertDontSee(route('assets.create'));
        $this->get('/network')->assertOk()->assertDontSee('Check All Now');
        $this->get("/tickets/{$ticket->id}")->assertOk()->assertDontSee('Save Changes');
        $this->get("/assets/{$asset->id}")->assertOk()->assertDontSee('Save Changes');
        $this->get("/network/{$device->id}")->assertOk()->assertDontSee('Save Changes')->assertDontSee('Ping');
        $this->get("/maintenance/{$maintenance->id}")->assertOk()->assertDontSee('Save Changes');

        $this->get('/assets/create')->assertForbidden();
        $this->get('/network/create')->assertForbidden();
        $this->get('/staff')->assertForbidden();
        $this->patch("/tickets/{$ticket->id}", ['priority' => 'Low', 'status' => 'Closed'])->assertForbidden();
    }

    // ---- Creating records -----------------------------------------------

    public function test_two_facilities_can_both_create_tickets(): void
    {
        $this->actingAs($this->staff)->post('/tickets', $this->ticketData())->assertRedirect();

        $other = Facility::create(['name' => 'Hospital B', 'code' => 'HB']);
        $department = Department::create(['facility_id' => $other->id, 'name' => 'ICT']);

        $this->actingAs($this->makeUser($other, 'staff'))
            ->post('/tickets', $this->ticketData(['department_id' => $department->id]))
            ->assertRedirect();

        $this->assertSame(2, Ticket::withoutGlobalScopes()->count());
    }

    public function test_numbers_are_not_reused_after_a_record_is_deleted(): void
    {
        $this->actingAs($this->admin);
        $this->post('/tickets', $this->ticketData());
        $this->post('/tickets', $this->ticketData());
        Ticket::oldest('id')->first()->delete();

        $this->post('/tickets', $this->ticketData())->assertRedirect();

        $this->assertStringEndsWith('-0003', Ticket::latest('id')->first()->ticket_number);
    }

    public function test_assets_devices_and_maintenance_can_be_created(): void
    {
        $this->actingAs($this->admin);

        $this->post('/assets', ['name' => 'PC', 'category' => 'Computer', 'status' => 'Active', 'condition' => 'Good'])->assertRedirect();
        $this->post('/network', ['name' => 'Switch', 'type' => 'Switch', 'is_monitored' => '1'])->assertRedirect();
        $this->post('/maintenance', [
            'title' => 'Socket', 'department_id' => $this->department->id, 'category' => 'Electrical', 'priority' => 'Low',
        ])->assertRedirect();

        $this->assertSame('HA-AST-0001', Asset::first()->asset_code);
        $this->assertSame('HA-NET-0001', Device::first()->device_code);
        $this->assertSame('HA-MNT-0001', MaintenanceRequest::first()->request_number);
    }

    // ---- Checkboxes and filters -----------------------------------------

    public function test_unticking_monitoring_turns_it_off(): void
    {
        $device = $this->makeDevice();

        $this->actingAs($this->admin)->patch("/network/{$device->id}", ['location' => 'Server room']);

        $this->assertFalse($device->fresh()->is_monitored);
    }

    public function test_unticking_active_deactivates_staff(): void
    {
        $this->actingAs($this->admin)->patch("/staff/{$this->staff->id}", [
            'name' => $this->staff->name, 'email' => $this->staff->email, 'roles' => ['staff'],
        ]);

        $this->assertFalse($this->staff->fresh()->is_active);
    }

    public function test_staff_status_filter_works(): void
    {
        $this->makeUser($this->facility, 'staff', ['name' => 'Inactive Person', 'is_active' => false]);

        $this->actingAs($this->admin)->get('/staff?status=active')->assertDontSee('Inactive Person');
        $this->actingAs($this->admin)->get('/staff?status=inactive')->assertSee('Inactive Person');
    }

    // ---- Permissions and facility separation ----------------------------

    public function test_admin_cannot_remove_own_admin_role(): void
    {
        $this->actingAs($this->admin)->patch("/staff/{$this->admin->id}", [
            'name' => $this->admin->name, 'email' => $this->admin->email, 'roles' => ['staff'], 'is_active' => '1',
        ]);

        $this->assertTrue($this->admin->fresh()->hasRole('facility_admin'));
    }

    public function test_facility_admin_cannot_change_a_platform_admin(): void
    {
        $platform = $this->makeUser($this->facility, 'platform_admin');

        $this->actingAs($this->admin)->patch("/staff/{$platform->id}", [
            'name' => 'Taken over', 'email' => $platform->email, 'password' => 'new-password',
        ])->assertForbidden();
        $this->actingAs($this->admin)->post("/staff/{$platform->id}/toggle")->assertForbidden();
    }

    public function test_records_from_another_facility_are_hidden(): void
    {
        $ticket = $this->makeTicket();
        $other = Facility::create(['name' => 'Hospital B', 'code' => 'HB']);

        $this->actingAs($this->makeUser($other, 'facility_admin'))
            ->get("/tickets/{$ticket->id}")->assertNotFound();
    }

    public function test_user_without_a_facility_cannot_see_other_facilities_data(): void
    {
        $this->makeTicket(['title' => 'Secret ticket']);

        $this->actingAs($this->makeUser(null, 'staff'))
            ->get('/tickets')->assertDontSee('Secret ticket');
    }

    public function test_csv_export_neutralises_spreadsheet_formulas(): void
    {
        $this->makeTicket(['title' => '=HYPERLINK("http://evil.test","Click")']);

        $csv = $this->actingAs($this->admin)->get('/reports/export/tickets')->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }
}
