<?php

namespace Tests\Feature;

use App\Models\Holiday;

class ProcurementMethodScheduleTest extends ApiTestCase
{
    private function createMasterStage(string $name, string $processKey): int
    {
        return (int) $this->actingAsApiUser()
            ->postJson('/api/procurement-stage', [
                'name'        => $name,
                'process_key' => $processKey,
            ])
            ->assertStatus(201)
            ->json('result.id');
    }

    public function test_preview_returns_effective_dates_for_each_stage_and_skips_holidays(): void
    {
        Holiday::create([
            'holiday_date' => '2026-01-13',
            'name'         => 'Libur Uji',
            'is_active'    => true,
        ]);

        $methodId = (int) $this->actingAsApiUser()
            ->postJson('/api/procurement-method', ['name' => 'Tender Jadwal'])
            ->json('result.id');

        $annId = $this->createMasterStage('Pengumuman Jadwal', 'stage.announcement');
        $evalId = $this->createMasterStage('Evaluasi Jadwal', 'stage.bid_evaluation');

        $this->actingAsApiUser()->postJson("/api/procurement-method/{$methodId}/stage", [
            'procurement_stage_id' => $annId,
            'sequence'             => 1,
            'name'                 => 'Pengumuman',
            'duration_days'        => 5,
            'day_type'             => 'calendar',
        ])->assertStatus(201);

        $this->actingAsApiUser()->postJson("/api/procurement-method/{$methodId}/stage", [
            'procurement_stage_id' => $evalId,
            'sequence'             => 2,
            'name'                 => 'Evaluasi',
            'duration_days'        => 3,
            'day_type'             => 'working_day',
        ])->assertStatus(201);

        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/preview-schedule", ['start_date' => '2026-01-05'])
            ->assertStatus(201)
            ->assertJsonPath('result.start_date', '2026-01-05')
            ->assertJsonPath('result.stages.0.start_date', '2026-01-05')
            ->assertJsonPath('result.stages.0.end_date', '2026-01-09')
            ->assertJsonPath('result.stages.0.next_start_date', '2026-01-10')
            ->assertJsonPath('result.stages.1.start_date', '2026-01-12')
            ->assertJsonPath('result.stages.1.end_date', '2026-01-15')
            ->assertJsonPath('result.stages.1.next_start_date', '2026-01-16');
    }

    public function test_preview_ignores_inactive_stages(): void
    {
        $methodId = (int) $this->actingAsApiUser()
            ->postJson('/api/procurement-method', ['name' => 'Tender Nonaktif'])
            ->json('result.id');

        $skippedMasterId = $this->createMasterStage('Dilewati Master', 'stage.announcement');
        $processedMasterId = $this->createMasterStage('Diproses Master', 'stage.registration');

        $skippedId = (int) $this->actingAsApiUser()->postJson("/api/procurement-method/{$methodId}/stage", [
            'procurement_stage_id' => $skippedMasterId,
            'sequence'             => 1,
            'name'                 => 'Dilewati',
            'duration_days'        => 9,
            'day_type'             => 'calendar',
        ])->json('result.id');

        $this->actingAsApiUser()->postJson("/api/procurement-method/{$methodId}/stage/{$skippedId}", [
            'name'          => 'Dilewati',
            'duration_days' => 9,
            'day_type'      => 'calendar',
            'is_active'     => false,
        ])->assertStatus(201);

        $this->actingAsApiUser()->postJson("/api/procurement-method/{$methodId}/stage", [
            'procurement_stage_id' => $processedMasterId,
            'sequence'             => 2,
            'name'                 => 'Diproses',
            'duration_days'        => 2,
            'day_type'             => 'calendar',
        ])->assertStatus(201);

        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/preview-schedule", ['start_date' => '2026-01-05'])
            ->assertStatus(201)
            ->assertJsonCount(1, 'result.stages')
            ->assertJsonPath('result.stages.0.name', 'Diproses')
            ->assertJsonPath('result.stages.0.start_date', '2026-01-05');
    }

    public function test_start_date_is_required(): void
    {
        $methodId = (int) $this->actingAsApiUser()
            ->postJson('/api/procurement-method', ['name' => 'Tender Tanpa Tanggal'])
            ->json('result.id');

        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/preview-schedule", [])
            ->assertStatus(400);
    }
}
