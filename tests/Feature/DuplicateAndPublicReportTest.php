<?php

namespace Tests\Feature;

use App\Enums\StatusLaporan;
use App\Models\Facility;
use App\Models\Priority;
use App\Models\Report;
use App\Models\ReportSubscription;
use App\Models\User;
use App\Services\GeminiClient;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;
use Tests\TestCase;

class DuplicateAndPublicReportTest extends TestCase
{
    use RefreshDatabase;

    private function mockGemini(string $decision, ?int $matchedId, float $confidence): void
    {
        $this->mock(GeminiClient::class, function (MockInterface $mock) use ($decision, $matchedId, $confidence) {
            $mock->shouldReceive('assess')->once()->andReturn([
                'decision' => $decision,
                'matched_report_id' => $matchedId,
                'confidence' => $confidence,
                'reason' => 'Penilaian uji.',
                'model' => 'gemini-test',
                'latency_ms' => 5,
                'raw' => '{}',
            ]);
        });
    }

    private function payload(Facility $facility, string $description): array
    {
        return [
            'facility_id' => $facility->id,
            'location_detail' => 'Sayap barat lantai dua',
            'description' => $description,
            'photo' => UploadedFile::fake()->image('bukti.jpg', 640, 480),
            'idempotency_key' => (string) \Illuminate\Support\Str::uuid(),
        ];
    }

    public function test_paraphrased_duplicate_is_rejected_without_new_ticket_and_notifies_reporter(): void
    {
        Storage::fake('public');

        $reporter = User::factory()->create();
        $facility = Facility::factory()->create();

        $parent = Report::factory()->create([
            'facility_id' => $facility->id,
            'reporter_id' => User::factory()->create()->id,
            'description' => 'Tiga lampu PJU di pertigaan padam sejak dua malam lalu.',
            'status' => StatusLaporan::Pending->value,
        ]);

        $this->mockGemini('duplicate', $parent->id, 0.94);

        $response = $this->actingAs($reporter)->post(route('pelapor.reports.store'), $this->payload(
            $facility,
            'Dua hari ini lampu jalan di pertigaan tidak menyala sehingga jalan sangat gelap.',
        ));

        $response->assertRedirect(route('pelapor.reports.duplicate'));
        $this->assertDatabaseCount('reports', 1);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $reporter->id,
            'type' => 'duplicate_detected',
            'report_id' => $parent->id,
        ]);

        $this->actingAs($reporter)
            ->get(route('pelapor.reports.duplicate'))
            ->assertOk()
            ->assertSee($parent->ticket_no);
    }

    public function test_unique_report_is_created_normally(): void
    {
        Storage::fake('public');

        $reporter = User::factory()->create();
        $facility = Facility::factory()->create();

        Report::factory()->create([
            'facility_id' => $facility->id,
            'description' => 'AC di ruang rapat meneteskan air ke meja.',
            'status' => StatusLaporan::Pending->value,
        ]);

        $this->mockGemini('unique', null, 0.96);

        $response = $this->actingAs($reporter)->post(route('pelapor.reports.store'), $this->payload(
            $facility,
            'Proyektor di ruang kelas tidak menampilkan gambar sama sekali.',
        ));

        $response->assertRedirect();
        $this->assertDatabaseCount('reports', 2);
        $this->assertDatabaseHas('reports', [
            'reporter_id' => $reporter->id,
            'ai_check_status' => 'selesai',
            'needs_review' => false,
        ]);
    }

    public function test_subscriber_is_notified_when_duplicate_parent_is_completed(): void
    {
        $reporter = User::factory()->create();
        $watcher = User::factory()->create();
        $officer = User::factory()->create();

        $priority = Priority::query()->firstOrCreate(['name' => 'Sedang'], ['weight' => 2]);

        $parent = Report::factory()->create([
            'reporter_id' => $reporter->id,
            'status' => StatusLaporan::Pending->value,
            'priority_id' => $priority->id,
        ]);

        $service = app(ReportService::class);
        $service->subscribe($parent, $watcher);

        $this->assertDatabaseHas('report_subscriptions', [
            'report_id' => $parent->id,
            'user_id' => $watcher->id,
            'notified_at' => null,
        ]);

        $service->updateStatus($parent, StatusLaporan::Diproses, $officer);
        $service->updateStatus($parent->fresh(), StatusLaporan::Selesai, $officer);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $watcher->id,
            'type' => 'watched_report_resolved',
            'report_id' => $parent->id,
        ]);
        $this->assertNotNull(ReportSubscription::first()->notified_at);
    }

    public function test_public_catalog_hides_merged_reports_and_reporter_identity(): void
    {
        $reporter = User::factory()->create(['name' => 'Nama Rahasia Pelapor']);
        $facility = Facility::factory()->create();

        $visible = Report::factory()->create([
            'facility_id' => $facility->id,
            'reporter_id' => $reporter->id,
            'description' => 'Lampu koridor mati total.',
            'status' => StatusLaporan::Pending->value,
        ]);

        $merged = Report::factory()->create([
            'facility_id' => $facility->id,
            'description' => 'Laporan yang sudah digabung.',
            'status' => StatusLaporan::Digabung->value,
        ]);

        $this->get(route('reports.public.index'))
            ->assertOk()
            ->assertSee($visible->ticket_no)
            ->assertDontSee($merged->ticket_no)
            ->assertDontSee('Nama Rahasia Pelapor');

        $this->get(route('reports.public.show', $visible))
            ->assertOk()
            ->assertSee('Lampu koridor mati total.')
            ->assertDontSee('Nama Rahasia Pelapor')
            ->assertDontSee($reporter->username);
    }
}
