<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\InternetCheck;
use App\Models\NetworkNode;
use App\Models\NetworkSetting;
use App\Models\SpeedTest;
use App\Models\User;
use App\Services\InternetMonitor;
use App\Services\NetworkTools;
use App\Services\NodeScanner;
use App\Services\Subnet;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NetworkMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private Facility $facility;

    private NetworkSetting $setting;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);
        $this->facility = Facility::create(['name' => 'Hospital A', 'code' => 'HA']);
        $this->setting = NetworkSetting::create(['facility_id' => $this->facility->id, 'subnet' => '192.168.1.0/29', 'gateway' => '192.168.1.1', 'is_enabled' => true]);
    }

    private function user(string $role, ?Facility $facility = null): User
    {
        return User::factory()->create(['facility_id' => ($facility ?? $this->facility)->id, 'is_active' => true])->assignRole($role);
    }

    /** @param array<string, string> $replies ping output by address */
    private function fakeNetwork(array $replies, string $arp = '', string $nslookup = ''): void
    {
        Process::fake(function ($process) use ($replies, $arp, $nslookup) {
            $command = (array) $process->command;

            return match ($command[0]) {
                'ping' => Process::result($replies[end($command)] ?? 'Request timed out.'),
                'nslookup' => Process::result($nslookup),
                default => Process::result($arp),
            };
        });
    }

    // ---- Reading Windows output -----------------------------------------

    public function test_windows_ping_output_is_understood(): void
    {
        $ok = "Reply from 1.1.1.1: bytes=32 time=12ms TTL=57\r\nReply from 1.1.1.1: bytes=32 time=18ms TTL=57\r\nRequest timed out.\r\n    Minimum = 12ms, Maximum = 18ms, Average = 15ms";

        $this->assertSame(['received' => 2, 'latency_ms' => 15], NetworkTools::readPing($ok));
        $this->assertSame(1, NetworkTools::readPing('Reply from 192.168.1.1: bytes=32 time<1ms TTL=64')['received']);
        $this->assertSame(0, NetworkTools::readPing('Reply from 192.168.1.9: Destination host unreachable.')['received']);
    }

    public function test_windows_arp_and_nslookup_output_is_understood(): void
    {
        $arp = "Interface: 192.168.1.20 --- 0x7\r\n  Internet Address      Physical Address      Type\r\n  192.168.1.1           a4-2b-b0-11-22-33     dynamic\r\n  192.168.1.255         ff-ff-ff-ff-ff-ff     static\r\n  224.0.0.22            01-00-5e-00-00-16     static";

        $this->assertSame(['192.168.1.1' => 'A4:2B:B0:11:22:33'], NetworkTools::readMacAddresses($arp));
        $this->assertSame('printer.local', NetworkTools::readHostname("Server:  router\r\nAddress:  192.168.1.1\r\n\r\nName:    printer.local\r\nAddress:  192.168.1.5\r\n"));
        $this->assertNull(NetworkTools::readHostname("*** router can't find 192.168.1.9: Non-existent domain"));
    }

    public function test_the_connected_adapter_is_found_in_ipconfig(): void
    {
        $output = "\r\nWindows IP Configuration\r\n\r\n\r\nEthernet adapter VirtualBox:\r\n\r\n   IPv4 Address. . . . . . . . . . . : 192.168.56.1\r\n   Subnet Mask . . . . . . . . . . . : 255.255.255.0\r\n   Default Gateway . . . . . . . . . : \r\n\r\nWireless LAN adapter Wi-Fi:\r\n\r\n   Connection-specific DNS Suffix  . : \r\n   IPv4 Address. . . . . . . . . . . : 10.20.5.77\r\n   Subnet Mask . . . . . . . . . . . : 255.255.252.0\r\n   Default Gateway . . . . . . . . . : fe80::1%7\r\n                                       10.20.4.1\r\n";

        $this->assertSame(['subnet' => '10.20.5.0/24', 'gateway' => '10.20.4.1'], NetworkTools::readIpconfig($output));
    }

    // ---- Which networks may be scanned ----------------------------------

    public function test_private_network_is_accepted(): void
    {
        $subnet = Subnet::parse('192.168.1.77/24');

        $this->assertSame('192.168.1.0/24', (string) $subnet);
        $this->assertCount(254, $subnet->hosts());
        $this->assertTrue($subnet->contains('192.168.1.254'));
        $this->assertFalse($subnet->contains('192.168.2.1'));
    }

    #[DataProvider('refusedNetworks')]
    public function test_public_or_huge_networks_are_refused(string $cidr): void
    {
        $this->expectException(InvalidArgumentException::class);
        Subnet::parse($cidr);
    }

    public static function refusedNetworks(): array
    {
        return [['8.8.8.0/24'], ['172.32.0.0/24'], ['10.0.0.0/8'], ['192.168.1.0'], ['192.168.1.0/24; del'], ['999.1.1.1/24']];
    }

    // ---- Internet checks ------------------------------------------------

    public function test_working_internet_is_recorded(): void
    {
        $reply = str_repeat("Reply: bytes=32 time=20ms TTL=57\n", 4);
        $this->fakeNetwork(['1.1.1.1' => $reply, '8.8.8.8' => $reply, '192.168.1.1' => $reply]);

        $check = InternetMonitor::check($this->setting);

        $this->assertSame(['Online', 20, 0, true], [$check->status, $check->latency_ms, $check->packet_loss, $check->gateway_online]);
    }

    public function test_slow_or_lossy_internet_is_recorded(): void
    {
        $this->fakeNetwork(['1.1.1.1' => str_repeat("time=30ms\n", 2)]);
        $check = InternetMonitor::check($this->setting);

        $this->assertSame(['Slow', 50], [$check->status, $check->packet_loss]);
    }

    public function test_internet_is_down_when_nothing_or_only_a_firewall_answers(): void
    {
        $this->fakeNetwork(['192.168.1.1' => "time=1ms\n"]);
        Http::fake(['*' => Http::response('Blocked by firewall', 200)]);

        $check = InternetMonitor::check($this->setting);

        $this->assertSame(['Offline', true], [$check->status, $check->gateway_online]);
    }

    public function test_internet_is_up_when_only_ping_is_blocked(): void
    {
        $this->fakeNetwork([]);
        Http::fake(['*' => Http::response('', 204)]);

        $this->assertSame('Online', InternetMonitor::check($this->setting)->status);
    }

    public function test_explanation_separates_router_and_provider_faults(): void
    {
        $this->assertStringContainsString('provider', InternetMonitor::explain(new InternetCheck(['status' => 'Offline', 'gateway_online' => true])));
        $this->assertStringContainsString('router is not answering', InternetMonitor::explain(new InternetCheck(['status' => 'Offline', 'gateway_online' => false])));
    }

    public function test_dropouts_are_shown(): void
    {
        foreach ([10 => 'Online', 9 => 'Offline', 8 => 'Offline', 7 => 'Online', 1 => 'Online'] as $ago => $status) {
            InternetCheck::create(['facility_id' => $this->facility->id, 'status' => $status, 'gateway_online' => true, 'latency_ms' => $status === 'Online' ? 20 : null, 'checked_at' => now()->subMinutes($ago)]);
        }

        $this->actingAs($this->user('ict_officer'))->get('/network/internet')->assertOk()
            ->assertSee('The internet is working')->assertSee('1 dropout')->assertSee('2 min')->assertDontSee('monitoring is not running');
    }

    public function test_speed_test_is_saved_and_failure_is_explained(): void
    {
        Http::fake(['speed.cloudflare.com/*' => Http::sequence()->push(str_repeat('0', 1000))->push('ok')->whenEmpty(Http::response('', 500))]);
        $this->actingAs($this->user('ict_officer'));

        $this->post('/network/internet/speed-test')->assertSessionHas('success');
        $this->assertSame(1, SpeedTest::count());
        $this->post('/network/internet/speed-test')->assertSessionHas('error');
    }

    // ---- Finding nodes --------------------------------------------------

    public function test_scan_finds_devices_including_ones_that_block_ping(): void
    {
        $this->fakeNetwork(['192.168.1.1' => 'time<1ms', '192.168.1.3' => 'time=4ms'], "192.168.1.3  aa-bb-cc-00-00-03 dynamic\n192.168.1.5  aa-bb-cc-00-00-05 dynamic\n192.168.9.9  aa-bb-cc-00-00-09 dynamic");

        $this->assertSame(3, NodeScanner::scan($this->setting));
        $this->assertSame(['192.168.1.1', '192.168.1.3', '192.168.1.5'], NetworkNode::orderBy('ip_address')->pluck('ip_address')->all());
        $this->assertNull($this->setting->fresh()->scan_started_at);
    }

    public function test_device_keeps_its_record_when_its_address_changes(): void
    {
        $this->fakeNetwork(['192.168.1.3' => 'time=4ms'], '192.168.1.3 aa-bb-cc-00-00-03 dynamic');
        NodeScanner::scan($this->setting);
        NetworkNode::first()->update(['is_known' => true]);

        Process::swap(new \Illuminate\Process\Factory);
        $this->fakeNetwork(['192.168.1.6' => 'time=4ms'], '192.168.1.6 aa-bb-cc-00-00-03 dynamic');
        NodeScanner::scan($this->setting);

        $node = NetworkNode::sole();
        $this->assertSame(['192.168.1.6', true], [$node->ip_address, $node->is_known]);
    }

    public function test_device_that_leaves_is_marked_not_connected(): void
    {
        $node = NetworkNode::create(['facility_id' => $this->facility->id, 'ip_address' => '192.168.1.4', 'is_online' => true, 'first_seen_at' => now(), 'last_seen_at' => now()]);
        $this->fakeNetwork([]);
        NodeScanner::scan($this->setting);

        $this->assertFalse($node->fresh()->is_online);
    }

    public function test_scan_button_queues_a_scan_that_the_monitor_picks_up(): void
    {
        $this->fakeNetwork(['192.168.1.2' => 'time=1ms']);
        $this->actingAs($this->user('ict_officer'))->post('/network/nodes/scan')->assertRedirect('/network/nodes');
        $this->get('/network/nodes')->assertSee('Scanning the network');
        auth()->logout();

        $this->artisan('network:scan --requested')->assertSuccessful();

        $this->assertSame(1, NetworkNode::count());
        $this->assertNull($this->setting->fresh()->scan_requested_at);
    }

    public function test_nodes_page_flags_unrecognised_devices(): void
    {
        $node = NetworkNode::create(['facility_id' => $this->facility->id, 'ip_address' => '192.168.1.4', 'is_online' => true, 'first_seen_at' => now(), 'last_seen_at' => now()]);
        $this->actingAs($this->user('ict_officer'));

        $this->get('/network/nodes')->assertOk()->assertSee('1 not recognised');
        $this->post("/network/nodes/{$node->id}/know")->assertRedirect();
        $this->get('/network/nodes')->assertSee('Every connected device is recognised');
    }

    // ---- Settings and permissions ---------------------------------------

    public function test_settings_refuse_a_public_network(): void
    {
        $this->actingAs($this->user('facility_admin'));

        $this->put('/network/settings', ['subnet' => '8.8.8.0/24'])->assertSessionHasErrors('subnet');
        $this->put('/network/settings', ['subnet' => '192.168.5.9/24', 'is_enabled' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('192.168.5.0/24', $this->setting->fresh()->subnet);
    }

    public function test_ordinary_staff_and_other_facilities_cannot_see_the_network(): void
    {
        $node = NetworkNode::create(['facility_id' => $this->facility->id, 'ip_address' => '192.168.1.4', 'is_online' => true, 'first_seen_at' => now(), 'last_seen_at' => now()]);

        $this->actingAs($this->user('staff'));
        foreach (['internet', 'nodes', 'settings'] as $page) {
            $this->get("/network/$page")->assertForbidden();
        }

        $other = Facility::create(['name' => 'Hospital B', 'code' => 'HB']);
        $this->actingAs($this->user('ict_officer', $other));
        $this->get('/network/nodes')->assertRedirect('/network/settings');
        $this->post("/network/nodes/{$node->id}/know")->assertNotFound();
    }

    public function test_settings_page_suggests_the_detected_network(): void
    {
        Process::fake(['*' => Process::result('1.1.1.1 via 192.168.7.1 dev eth0 src 192.168.7.20 uid 0')]);
        $this->setting->delete();

        $this->actingAs($this->user('ict_officer'))->get('/network/settings')->assertOk()->assertSee('192.168.7.0/24');
    }
}
