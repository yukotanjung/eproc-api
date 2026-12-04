<?php

namespace Tests\Feature;

use App\Models\ProcurementMethodStage;
use App\Models\ProcurementStage;

class ProcurementMethodTest extends ApiTestCase
{
    public function test_can_create_list_show_update_and_delete_a_method(): void
    {
        $create = $this->actingAsApiUser()->postJson('/api/procurement-method', [
            'name'        => 'Tender Uji',
            'description' => 'Metode untuk pengujian',
        ]);

        $create->assertStatus(201)
            ->assertJsonPath('result.name', 'Tender Uji')
            ->assertJsonPath('result.is_active', true)
            ->assertJsonPath('result.stages_count', 0);

        $id = $create->json('result.id');

        $this->actingAsApiUser()
            ->getJson('/api/procurement-method?all=true')
            ->assertStatus(201)
            ->assertJsonPath('result.0.name', 'Tender Uji');

        $this->actingAsApiUser()
            ->getJson("/api/procurement-method/{$id}")
            ->assertStatus(201)
            ->assertJsonPath('result.id', $id)
            ->assertJsonPath('result.stages', []);

        $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$id}", [
                'name'        => 'Tender Uji Revisi',
                'description' => 'Metode untuk pengujian',
            ])
            ->assertStatus(201)
            ->assertJsonPath('result.name', 'Tender Uji Revisi');

        $this->actingAsApiUser()
            ->deleteJson("/api/procurement-method/{$id}")
            ->assertStatus(201);

        $this->actingAsApiUser()
            ->getJson("/api/procurement-method/{$id}")
            ->assertStatus(403);
    }

    public function test_name_is_required(): void
    {
        $this->actingAsApiUser()
            ->postJson('/api/procurement-method', ['description' => 'tanpa nama'])
            ->assertStatus(400);
    }

    public function test_deleting_a_method_soft_deletes_its_stages(): void
    {
        $masterStage = ProcurementStage::create([
            'code'        => 'pengumuman_hapus_' . uniqid(),
            'name'        => 'Pengumuman Hapus ' . uniqid(),
            'process_key' => 'stage.announcement',
            'is_active'   => true,
        ]);

        $id = (int) $this->actingAsApiUser()
            ->postJson('/api/procurement-method', ['name' => 'Tender Hapus'])
            ->json('result.id');

        $stageId = (int) $this->actingAsApiUser()
            ->postJson("/api/procurement-method/{$id}/stage", [
                'procurement_stage_id' => $masterStage->id,
                'sequence'             => 1,
                'name'                 => 'Pengumuman',
                'duration_days'        => 5,
                'day_type'             => 'calendar',
            ])
            ->json('result.id');

        $this->actingAsApiUser()->deleteJson("/api/procurement-method/{$id}")->assertStatus(201);

        $this->assertSame(0, ProcurementMethodStage::where('procurement_method_id', $id)->count());
        $this->assertNotNull(ProcurementMethodStage::withTrashed()->find($stageId));
    }

    public function test_can_create_and_update_method_with_stages_having_required_sequence(): void
    {
        $docStage = ProcurementStage::create([
            'code'        => 'pemasukan_doc_' . uniqid(),
            'name'        => 'Pemasukan Dokumen ' . uniqid(),
            'process_key' => 'stage.bid_submission',
            'is_active'   => true,
        ]);
        $annStage = ProcurementStage::create([
            'code'        => 'pengumuman_inline_' . uniqid(),
            'name'        => 'Pengumuman Inline ' . uniqid(),
            'process_key' => 'stage.announcement',
            'is_active'   => true,
        ]);

        $response = $this->actingAsApiUser()->postJson('/api/procurement-method', [
            'name'        => 'Tender Bersama Tahapan',
            'description' => 'Metode langsung dengan tahapan',
            'stages'      => [
                [
                    'procurement_stage_id' => $docStage->id,
                    'sequence'             => 2,
                    'name'                 => 'Pemasukan Dokumen',
                    'duration_days'        => 3,
                    'day_type'             => 'calendar',
                ],
                [
                    'procurement_stage_id' => $annStage->id,
                    'sequence'             => 1,
                    'name'                 => 'Pengumuman',
                    'duration_days'        => 2,
                    'day_type'             => 'calendar',
                ],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('result.name', 'Tender Bersama Tahapan')
            ->assertJsonPath('result.stages.0.sequence', 1)
            ->assertJsonPath('result.stages.0.name', 'Pengumuman')
            ->assertJsonPath('result.stages.1.sequence', 2)
            ->assertJsonPath('result.stages.1.name', 'Pemasukan Dokumen');

        $this->actingAsApiUser()->postJson('/api/procurement-method', [
            'name'   => 'Tender Invalid Stage',
            'stages' => [
                [
                    'procurement_stage_id' => $docStage->id,
                    'name'                 => 'Tanpa Sequence',
                    'duration_days'        => 3,
                    'day_type'             => 'calendar',
                ],
            ],
        ])->assertStatus(400);
    }

    public function test_can_filter_methods_by_name_case_insensitively(): void
    {
        $this->actingAsApiUser()->postJson('/api/procurement-method', [
            'name'        => 'Tender Khusus Uji',
            'description' => 'Metode kompetisi unik',
        ])->assertStatus(201);

        $this->actingAsApiUser()->postJson('/api/procurement-method', [
            'name'        => 'Penunjukan Uji',
            'description' => 'Metode penunjukan',
        ])->assertStatus(201);

        $response = $this->actingAsApiUser()
            ->getJson('/api/procurement-method?all=true&filter[name]=khusus uji');

        $response->assertStatus(201)
            ->assertJsonCount(1, 'result')
            ->assertJsonPath('result.0.name', 'Tender Khusus Uji');

        $noMatch = $this->actingAsApiUser()
            ->getJson('/api/procurement-method?all=true&filter[name]=kompetisi unik');

        $noMatch->assertStatus(201)
            ->assertJsonCount(0, 'result');
    }
}
