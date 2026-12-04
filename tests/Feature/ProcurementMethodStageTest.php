<?php

namespace Tests\Feature;

class ProcurementMethodStageTest extends ApiTestCase
{
    private int $stageCounter = 0;

    private function createMethod(string $name = 'Tender Uji'): int
    {
        return (int) $this->actingAsApiUser()
            ->postJson('/api/procurement-method', ['name' => $name])
            ->json('result.id');
    }

    private function createMasterStage(string $name, string $processKey = 'stage.announcement', array $overrides = []): int
    {
        $this->stageCounter++;

        return (int) $this->actingAsApiUser()
            ->postJson('/api/procurement-stage', array_merge([
                'name'                  => $name.' #'.$this->stageCounter,
                'process_key'           => $processKey,
                'default_duration_days' => 5,
                'default_day_type'      => 'calendar',
                'default_requires_file' => false,
                'default_is_public'     => true,
            ], $overrides))
            ->assertStatus(201)
            ->json('result.id');
    }

    private function stagePayload(array $overrides = []): array
    {
        $stageId = $overrides['procurement_stage_id']
            ?? $this->createMasterStage($overrides['name'] ?? 'Pengumuman', $overrides['process_key'] ?? 'stage.announcement');

        unset($overrides['process_key'], $overrides['page_key']);

        return array_merge([
            'procurement_stage_id' => $stageId,
            'sequence'             => 1,
            'name'                 => 'Pengumuman',
            'duration_days'        => 5,
            'day_type'             => 'calendar',
            'requires_file'        => false,
            'description'          => null,
        ], $overrides);
    }

    public function test_stage_is_appended_with_incrementing_sequence_and_exposes_registry_metadata(): void
    {
        $methodId = $this->createMethod();

        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage", $this->stagePayload())
            ->assertStatus(201)
            ->assertJsonPath('result.sequence', 1)
            ->assertJsonPath('result.requires_file', false)
            ->assertJsonPath('result.process_key', 'stage.announcement')
            ->assertJsonPath('result.vendor_action_type', 'view_only')
            ->assertJsonPath('result.vendor_page_key', 'procurement/stage/announcement');

        $evalMasterId = $this->createMasterStage('Evaluasi', 'stage.bid_evaluation');
        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage", $this->stagePayload([
                'procurement_stage_id' => $evalMasterId,
                'sequence'             => 2,
                'name'                 => 'Evaluasi',
                'day_type'             => 'working_day',
                'duration_days'        => 3,
                'requires_file'        => true,
            ]))
            ->assertStatus(201)
            ->assertJsonPath('result.sequence', 2)
            ->assertJsonPath('result.day_type', 'working_day')
            ->assertJsonPath('result.requires_file', true)
            ->assertJsonPath('result.process_key', 'stage.bid_evaluation');

        $this->actingAsApiUser()
            ->getJson("/api/procurement-method/{$methodId}/stage")
            ->assertStatus(201)
            ->assertJsonPath('result.0.sequence', 1)
            ->assertJsonPath('result.1.sequence', 2);

        $this->actingAsApiUser()
            ->getJson("/api/procurement-method/{$methodId}")
            ->assertStatus(201)
            ->assertJsonPath('result.stages_count', 2)
            ->assertJsonPath('result.stages.1.name', 'Evaluasi');
    }

    public function test_same_master_stage_can_be_reused_across_different_methods_with_same_process(): void
    {
        $methodA = $this->createMethod('Metode A');
        $methodB = $this->createMethod('Metode B');
        $bidMasterId = $this->createMasterStage('Pemasukan Penawaran', 'stage.bid_submission');

        $resA = $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodA}/stage", [
                'procurement_stage_id' => $bidMasterId,
                'sequence'             => 1,
                'duration_days'        => 3,
                'day_type'             => 'working_day',
                'gating_mode'          => 'admin_passed',
            ])
            ->assertStatus(201);

        $resB = $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodB}/stage", [
                'procurement_stage_id' => $bidMasterId,
                'sequence'             => 1,
                'duration_days'        => 5,
                'day_type'             => 'calendar',
                'gating_mode'          => 'vendor_submitted',
            ])
            ->assertStatus(201);

        $this->assertSame($resA->json('result.process_key'), $resB->json('result.process_key'));
        $this->assertSame($resA->json('result.vendor_page_key'), $resB->json('result.vendor_page_key'));
        $this->assertSame('form_and_upload', $resB->json('result.vendor_action_type'));
        $this->assertSame('verify_files', $resB->json('result.admin_action_type'));
        $this->assertSame('admin_passed', $resA->json('result.gating_mode'));
        $this->assertSame('vendor_submitted', $resB->json('result.gating_mode'));
    }

    public function test_duplicate_master_stage_within_same_method_is_rejected(): void
    {
        $methodId = $this->createMethod();
        $masterId = $this->createMasterStage('Pendaftaran', 'stage.registration');

        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage", [
                'procurement_stage_id' => $masterId,
                'sequence'             => 1,
            ])
            ->assertStatus(201);

        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage", [
                'procurement_stage_id' => $masterId,
                'sequence'             => 2,
            ])
            ->assertStatus(400);
    }

    public function test_day_type_must_be_calendar_or_working_day(): void
    {
        $methodId = $this->createMethod();

        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage", $this->stagePayload(['day_type' => 'bulan']))
            ->assertStatus(400);
    }

    public function test_duration_days_must_be_at_least_one(): void
    {
        $methodId = $this->createMethod();

        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage", $this->stagePayload(['duration_days' => 0]))
            ->assertStatus(400);
    }

    public function test_stage_on_unknown_method_returns_403(): void
    {
        $this->actingAsApiUser()
            ->postJson('/api/procurement-method/999999/stage', $this->stagePayload())
            ->assertStatus(403);
    }

    public function test_stage_update_keeps_sequence(): void
    {
        $methodId = $this->createMethod();
        $masterId = $this->createMasterStage('Pengumuman', 'stage.announcement');
        $stageId = (int) $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage", $this->stagePayload(['procurement_stage_id' => $masterId]))
            ->json('result.id');

        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage/{$stageId}", [
                'name'          => 'Pengumuman Revisi',
                'duration_days' => 7,
                'requires_file' => true,
                'is_active'     => false,
            ])
            ->assertStatus(201)
            ->assertJsonPath('result.name', 'Pengumuman Revisi')
            ->assertJsonPath('result.duration_days', 7)
            ->assertJsonPath('result.requires_file', true)
            ->assertJsonPath('result.is_active', false)
            ->assertJsonPath('result.sequence', 1);
    }

    public function test_delete_compacts_sequence(): void
    {
        $methodId = $this->createMethod();

        $ids = [];
        $seq = 1;
        foreach (['A', 'B', 'C'] as $name) {
            $ids[$name] = (int) $this->actingAsApiUser()
                ->postJson("/api/procurement-method/{$methodId}/stage", $this->stagePayload(['name' => $name, 'sequence' => $seq++]))
                ->json('result.id');
        }

        $this->actingAsApiUser()
            ->deleteJson("/api/procurement-method/{$methodId}/stage/{$ids['B']}")
            ->assertStatus(201);

        $remaining = $this->actingAsApiUser()
            ->getJson("/api/procurement-method/{$methodId}/stage")
            ->assertStatus(201);

        $this->assertSame(['A', 'C'], array_column($remaining->json('result'), 'name'));
        $this->assertSame([1, 2], array_column($remaining->json('result'), 'sequence'));
    }

    public function test_stage_of_another_method_is_not_reachable(): void
    {
        $first = $this->createMethod('Metode Satu');
        $second = $this->createMethod('Metode Dua');

        $stageId = (int) $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$first}/stage", $this->stagePayload(['sequence' => 1]))
            ->json('result.id');

        $this->actingAsApiUser()
            ->deleteJson("/api/procurement-method/{$second}/stage/{$stageId}")
            ->assertStatus(403);
    }

    public function test_reorder_rewrites_sequence_contiguously(): void
    {
        $methodId = $this->createMethod();

        $ids = [];
        $seq = 1;
        foreach (['A', 'B', 'C'] as $name) {
            $ids[$name] = (int) $this->actingAsApiUser()
                ->postJson("/api/procurement-method/{$methodId}/stage", $this->stagePayload(['name' => $name, 'sequence' => $seq++]))
                ->json('result.id');
        }

        $response = $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage/reorder", [
                'stage_ids' => [$ids['C'], $ids['A'], $ids['B']],
            ])
            ->assertStatus(201);

        $this->assertSame(['C', 'A', 'B'], array_column($response->json('result'), 'name'));
        $this->assertSame([1, 2, 3], array_column($response->json('result'), 'sequence'));
    }

    public function test_reorder_rejects_incomplete_id_list(): void
    {
        $methodId = $this->createMethod();

        $first = (int) $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage", $this->stagePayload(['name' => 'A', 'sequence' => 1]))
            ->json('result.id');

        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage", $this->stagePayload(['name' => 'B', 'sequence' => 2]))
            ->assertStatus(201);

        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage/reorder", ['stage_ids' => [$first]])
            ->assertStatus(400);
    }

    public function test_sequence_is_required_when_creating_stage(): void
    {
        $methodId = $this->createMethod();
        $payload = $this->stagePayload();
        unset($payload['sequence']);

        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage", $payload)
            ->assertStatus(400);
    }

    public function test_can_insert_stage_at_specific_sequence_and_shift_existing(): void
    {
        $methodId = $this->createMethod();

        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage", $this->stagePayload(['name' => 'Tahap 1', 'sequence' => 1]))
            ->assertStatus(201);

        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage", $this->stagePayload(['name' => 'Tahap 3', 'sequence' => 2]))
            ->assertStatus(201);

        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage", $this->stagePayload(['name' => 'Tahap 2', 'sequence' => 2]))
            ->assertStatus(201)
            ->assertJsonPath('result.sequence', 2);

        $list = $this->actingAsApiUser()
            ->getJson("/api/procurement-method/{$methodId}/stage")
            ->assertStatus(201);

        $this->assertSame(['Tahap 1', 'Tahap 2', 'Tahap 3'], array_column($list->json('result'), 'name'));
        $this->assertSame([1, 2, 3], array_column($list->json('result'), 'sequence'));
    }

    public function test_can_update_stage_sequence(): void
    {
        $methodId = $this->createMethod();

        $this->actingAsApiUser()->postJson("/api/procurement-method/{$methodId}/stage", $this->stagePayload(['name' => 'A', 'sequence' => 1]));
        $this->actingAsApiUser()->postJson("/api/procurement-method/{$methodId}/stage", $this->stagePayload(['name' => 'B', 'sequence' => 2]));
        $id3 = $this->actingAsApiUser()->postJson("/api/procurement-method/{$methodId}/stage", $this->stagePayload(['name' => 'C', 'sequence' => 3]))->json('result.id');

        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage/{$id3}", ['name' => 'C Pindah', 'sequence' => 1])
            ->assertStatus(201)
            ->assertJsonPath('result.sequence', 1);

        $list = $this->actingAsApiUser()
            ->getJson("/api/procurement-method/{$methodId}/stage")
            ->assertStatus(201);

        $this->assertSame(['C Pindah', 'A', 'B'], array_column($list->json('result'), 'name'));
        $this->assertSame([1, 2, 3], array_column($list->json('result'), 'sequence'));
    }

    public function test_accepts_order_or_position_alias_for_sequence(): void
    {
        $methodId = $this->createMethod();
        $payload = $this->stagePayload();
        unset($payload['sequence']);

        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage", array_merge($payload, ['order' => 1]))
            ->assertStatus(201)
            ->assertJsonPath('result.sequence', 1);

        $payload2 = $this->stagePayload(['name' => 'Next']);
        unset($payload2['sequence']);

        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage", array_merge($payload2, ['position' => 2]))
            ->assertStatus(201)
            ->assertJsonPath('result.sequence', 2);
    }

    public function test_stage_supports_is_public_default_and_override(): void
    {
        $methodId = $this->createMethod();

        $stageId = (int) $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage", $this->stagePayload())
            ->assertStatus(201)
            ->assertJsonPath('result.is_public', true)
            ->json('result.id');

        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage/{$stageId}", ['is_public' => false])
            ->assertStatus(201)
            ->assertJsonPath('result.is_public', false);
    }
}
