<?php

namespace Tests\Feature;

class ProcurementStageTest extends ApiTestCase
{
    public function test_can_fetch_stage_registry(): void
    {
        $this->actingAsApiUser()
            ->getJson('/api/procurement-stage/registry')
            ->assertStatus(201)
            ->assertJsonStructure([
                'result' => [
                    'processes' => [
                        '*' => [
                            'process_key',
                            'label',
                            'vendor_action_type',
                            'vendor_action_label',
                            'admin_action_type',
                            'admin_action_label',
                            'default_gating_mode',
                            'default_gating_mode_label',
                            'vendor_page_key',
                            'admin_page_key',
                            'supports_file_checklist',
                        ],
                    ],
                    'vendor_action_types',
                    'admin_action_types',
                    'gating_modes',
                ],
            ]);
    }

    public function test_can_crud_master_procurement_stage_and_share_process_key(): void
    {
        $file1 = $this->actingAsApiUser()
            ->postJson('/api/procurement-stage', [
                'name'        => 'Pemasukan Penawaran Uji File I',
                'process_key' => 'stage.bid_submission',
            ])
            ->assertStatus(201)
            ->assertJsonPath('result.process_key', 'stage.bid_submission')
            ->assertJsonPath('result.vendor_action_type', 'form_and_upload')
            ->assertJsonPath('result.vendor_page_key', 'procurement/stage/bid-submission')
            ->assertJsonPath('result.default_requires_file', true);

        $file2 = $this->actingAsApiUser()
            ->postJson('/api/procurement-stage', [
                'name'        => 'Pemasukan Penawaran Uji File II',
                'process_key' => 'stage.bid_submission',
            ])
            ->assertStatus(201)
            ->assertJsonPath('result.process_key', 'stage.bid_submission')
            ->assertJsonPath('result.vendor_page_key', 'procurement/stage/bid-submission');

        $id1 = (int) $file1->json('result.id');
        $id2 = (int) $file2->json('result.id');

        $this->actingAsApiUser()
            ->postJson("/api/procurement-stage/{$id1}", [
                'name'                  => 'Pemasukan Penawaran Uji File I Revisi',
                'process_key'           => 'stage.bid_submission',
                'default_duration_days' => 4,
            ])
            ->assertStatus(201)
            ->assertJsonPath('result.default_duration_days', 4);

        $this->actingAsApiUser()
            ->deleteJson("/api/procurement-stage/{$id2}")
            ->assertStatus(201);
    }

    public function test_rejects_unregistered_process_key(): void
    {
        $this->actingAsApiUser()
            ->postJson('/api/procurement-stage', [
                'name'        => 'Tahapan Tidak Valid',
                'process_key' => 'stage.not_in_registry',
            ])
            ->assertStatus(400);
    }

    public function test_cannot_delete_master_stage_while_attached_to_method(): void
    {
        $stageId = (int) $this->actingAsApiUser()
            ->postJson('/api/procurement-stage', [
                'name'        => 'Tahapan Dipakai Metode',
                'process_key' => 'stage.announcement',
            ])
            ->json('result.id');

        $methodId = (int) $this->actingAsApiUser()
            ->postJson('/api/procurement-method', ['name' => 'Metode Pemakai Tahapan'])
            ->json('result.id');

        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$methodId}/stage", [
                'procurement_stage_id' => $stageId,
                'sequence'             => 1,
            ])
            ->assertStatus(201);

        $this->actingAsApiUser()
            ->deleteJson("/api/procurement-stage/{$stageId}")
            ->assertStatus(400);
    }
}
