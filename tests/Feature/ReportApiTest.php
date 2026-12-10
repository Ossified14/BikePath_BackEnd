<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Modules\Reports\Enums\ReportStatus;
use Modules\Reports\Models\Report;
use Tests\TestCase;

class ReportApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_report_reverse_geocodes_address_and_stores_public_photo(): void
    {
        Storage::fake('public');

        Http::fake([
            'https://nominatim.openstreetmap.org/reverse*' => Http::response([
                'display_name' => 'Jalan Diponegoro, Bandung, Jawa Barat, Indonesia',
            ], 200),
        ]);

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $photo = UploadedFile::fake()->image('pothole.jpg', 640, 480);

        $response = $this->post('/api/reports', [
            'latitude' => -6.902481,
            'longitude' => 107.618810,
            'description' => 'Jalan berlubang di lajur sepeda',
            'photo' => $photo,
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.address', 'Jalan Diponegoro, Bandung, Jawa Barat, Indonesia')
            ->assertJsonPath('data.status', ReportStatus::Pending->value)
            ->assertJsonPath('data.reporter_id', $user->id);

        $photoPath = $response->json('data.photo_path');
        $this->assertNotNull($photoPath);
        Storage::disk('public')->assertExists($photoPath);
        $this->assertStringEndsWith('/storage/'.$photoPath, $response->json('data.photo_url'));
    }

    public function test_creating_report_allows_manual_address_override(): void
    {
        Http::fake();

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/reports', [
            'latitude' => -6.902481,
            'longitude' => 107.618810,
            'address' => 'Depan Gedung Sate, Bandung',
            'description' => 'Lampu penerangan jalur mati',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.address', 'Depan Gedung Sate, Bandung');

        Http::assertNothingSent();
    }

    public function test_regular_user_sees_only_own_reports_while_admin_sees_all(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $admin = User::factory()->admin()->create();

        Report::factory()->count(2)->create(['reporter_id' => $userA->id]);
        $reportB = Report::factory()->create(['reporter_id' => $userB->id]);

        Sanctum::actingAs($userA);
        $this->getJson('/api/reports')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson("/api/reports/{$reportB->id}")->assertForbidden();

        Sanctum::actingAs($admin);
        $this->getJson('/api/reports')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->getJson("/api/reports/{$reportB->id}")->assertOk();
    }

    public function test_reporter_can_update_only_while_report_is_pending(): void
    {
        Http::fake([
            'https://nominatim.openstreetmap.org/reverse*' => Http::response([
                'display_name' => 'Jalan Dago, Bandung',
            ], 200),
        ]);

        $reporter = User::factory()->create();
        $otherUser = User::factory()->create();

        $pendingReport = Report::factory()->create([
            'reporter_id' => $reporter->id,
            'status' => ReportStatus::Pending,
        ]);

        Sanctum::actingAs($otherUser);
        $this->putJson("/api/reports/{$pendingReport->id}", [
            'description' => 'Unauthorized edit',
        ])->assertForbidden();

        Sanctum::actingAs($reporter);
        $this->putJson("/api/reports/{$pendingReport->id}", [
            'latitude' => -6.885000,
            'longitude' => 107.613000,
            'description' => 'Lokasi dan deskripsi diperbarui',
        ])->assertOk()
            ->assertJsonPath('data.address', 'Jalan Dago, Bandung')
            ->assertJsonPath('data.description', 'Lokasi dan deskripsi diperbarui');

        $verifiedReport = Report::factory()->verified()->create([
            'reporter_id' => $reporter->id,
        ]);

        $this->putJson("/api/reports/{$verifiedReport->id}", [
            'description' => 'Edit after verified',
        ])->assertUnprocessable();
    }

    public function test_only_admin_can_verify_or_reject_report(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $report = Report::factory()->create(['reporter_id' => $user->id]);

        Sanctum::actingAs($user);
        $this->patchJson("/api/reports/{$report->id}/verify", [
            'status' => ReportStatus::Verified->value,
        ])->assertForbidden();

        Sanctum::actingAs($admin);
        $response = $this->patchJson("/api/reports/{$report->id}/verify", [
            'status' => ReportStatus::Verified->value,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', ReportStatus::Verified->value)
            ->assertJsonPath('data.verified_by', $admin->id);

        $this->assertNotNull($response->json('data.verified_at'));
    }
}
