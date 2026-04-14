<?php

namespace Tests\Feature\Api;

use App\Models\Member;
use App\Models\RfidAttendanceLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RfidAttendanceApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_rfid_scan_grants_access_for_active_member(): void
    {
        config()->set('services.rfid.device_key', 'test-device-key');

        $member = Member::query()->create([
            'name' => 'RFID Member',
            'email' => 'rfid-member@example.com',
            'phone' => '9800000001',
            'rfid_tag' => '04A3F19B2C',
            'plan' => 'Premium',
            'status' => 'Active',
            'joined_at' => now()->toDateString(),
        ]);

        $this->postJson('/api/rfid/attendance/scan', [
            'rfid_tag' => $member->rfid_tag,
            'device_id' => 'esp32-gate-1',
        ], [
            'X-Device-Key' => 'test-device-key',
        ])->assertOk()
            ->assertJsonPath('data.granted', true)
            ->assertJsonPath('data.member.id', $member->id);

        $this->assertDatabaseHas('rfid_attendance_logs', [
            'member_id' => $member->id,
            'rfid_tag' => $member->rfid_tag,
            'access_status' => 'granted',
        ]);
    }

    public function test_rfid_scan_denies_unknown_tag(): void
    {
        config()->set('services.rfid.device_key', 'test-device-key');

        $this->postJson('/api/rfid/attendance/scan', [
            'rfid_tag' => 'UNKNOWN123',
            'device_id' => 'esp32-gate-1',
        ], [
            'X-Device-Key' => 'test-device-key',
        ])->assertOk()
            ->assertJsonPath('data.granted', false)
            ->assertJsonPath('data.member', null);

        $this->assertDatabaseHas('rfid_attendance_logs', [
            'rfid_tag' => 'UNKNOWN123',
            'access_status' => 'denied',
            'denial_reason' => 'unknown_tag',
        ]);
    }

    public function test_rfid_scan_denies_inactive_membership(): void
    {
        config()->set('services.rfid.device_key', 'test-device-key');

        $member = Member::query()->create([
            'name' => 'Expired Member',
            'email' => 'expired-member@example.com',
            'phone' => '9800000002',
            'rfid_tag' => 'DEADBEEF01',
            'plan' => 'Basic',
            'status' => 'Expired',
            'joined_at' => now()->subMonth()->toDateString(),
        ]);

        $this->postJson('/api/rfid/attendance/scan', [
            'rfid_tag' => $member->rfid_tag,
            'device_id' => 'esp32-gate-1',
        ], [
            'X-Device-Key' => 'test-device-key',
        ])->assertOk()
            ->assertJsonPath('data.granted', false);

        $this->assertDatabaseHas('rfid_attendance_logs', [
            'member_id' => $member->id,
            'access_status' => 'denied',
            'denial_reason' => 'membership_inactive',
        ]);
    }

    public function test_rfid_scan_requires_valid_device_key_when_configured(): void
    {
        config()->set('services.rfid.device_key', 'expected-key');

        $this->postJson('/api/rfid/attendance/scan', [
            'rfid_tag' => '04A3F19B2C',
        ], [
            'X-Device-Key' => 'wrong-key',
        ])->assertStatus(401)
            ->assertJsonPath('message', 'Unauthorized RFID device request.');
    }

    public function test_admin_can_fetch_rfid_logs_and_stats(): void
    {
        $admin = User::factory()->create([
            'role' => 'Admin',
        ]);

        $member = Member::query()->create([
            'name' => 'Stats Member',
            'email' => 'stats-member@example.com',
            'phone' => '9800000010',
            'rfid_tag' => 'TAG-STATS-1',
            'plan' => 'Standard',
            'status' => 'Active',
            'joined_at' => now()->toDateString(),
        ]);

        RfidAttendanceLog::query()->create([
            'member_id' => $member->id,
            'rfid_tag' => 'TAG-STATS-1',
            'access_status' => 'granted',
            'device_id' => 'gate-1',
            'source_ip' => '127.0.0.1',
            'scanned_at' => now()->subMinute(),
        ]);

        RfidAttendanceLog::query()->create([
            'member_id' => null,
            'rfid_tag' => 'UNKNOWN-TAG',
            'access_status' => 'denied',
            'denial_reason' => 'unknown_tag',
            'device_id' => 'gate-2',
            'source_ip' => '127.0.0.1',
            'scanned_at' => now(),
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/rfid/attendance/logs?status=granted')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/admin/rfid/attendance/stats')
            ->assertOk()
            ->assertJsonPath('data.total_scans', 2)
            ->assertJsonPath('data.granted_scans', 1)
            ->assertJsonPath('data.denied_scans', 1)
            ->assertJsonPath('data.unique_members', 1);
    }
}
