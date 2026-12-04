<?php

namespace Tests\Unit;

use App\Support\ProcurementStageRegistry;
use PHPUnit\Framework\TestCase;

class ProcurementStageRegistryTest extends TestCase
{
    public function test_registry_has_expected_vendor_admin_and_gating_taxonomies(): void
    {
        $vendorTypes = array_column(ProcurementStageRegistry::vendorActionTypes(), 'key');
        $adminTypes = array_column(ProcurementStageRegistry::adminActionTypes(), 'key');
        $gatingModes = array_column(ProcurementStageRegistry::gatingModes(), 'key');

        $this->assertSame([
            'none',
            'view_only',
            'confirm_action',
            'qa_forum',
            'upload_files',
            'form_input',
            'form_and_upload',
        ], $vendorTypes);

        $this->assertSame([
            'none',
            'view_only',
            'upload_document',
            'qa_response',
            'verify_files',
            'evaluate_score',
            'negotiate',
            'select_winner',
            'respond_objection',
        ], $adminTypes);

        $this->assertSame([
            'none',
            'vendor_submitted',
            'admin_passed',
        ], $gatingModes);
    }

    public function test_every_registered_process_has_valid_two_sided_actions_and_gating(): void
    {
        $validVendor = array_keys(ProcurementStageRegistry::vendorActionTypeMap());
        $validAdmin = array_keys(ProcurementStageRegistry::adminActionTypeMap());
        $validGating = ProcurementStageRegistry::gatingModeKeys();
        $processes = ProcurementStageRegistry::all();

        $this->assertGreaterThanOrEqual(15, count($processes));

        foreach ($processes as $process) {
            $this->assertNotEmpty($process['process_key']);
            $this->assertNotEmpty($process['label']);
            $this->assertNotEmpty($process['vendor_page_key']);
            $this->assertNotEmpty($process['admin_page_key']);
            $this->assertSame($process['vendor_page_key'], $process['page_key']);
            $this->assertContains($process['vendor_action_type'], $validVendor);
            $this->assertContains($process['admin_action_type'], $validAdmin);
            $this->assertContains($process['default_gating_mode'], $validGating);
            $this->assertNotEmpty($process['vendor_action_label']);
            $this->assertNotEmpty($process['admin_action_label']);
            $this->assertNotEmpty($process['default_gating_mode_label']);
        }
    }

    public function test_resolve_flow_metadata_returns_two_sided_metadata_and_supports_gating_override(): void
    {
        $flow = ProcurementStageRegistry::resolveFlowMetadata('stage.bid_submission', null, 'admin_passed');

        $this->assertSame('Pemasukan Penawaran', $flow['process_label']);
        $this->assertSame('form_and_upload', $flow['vendor_action_type']);
        $this->assertSame('verify_files', $flow['admin_action_type']);
        $this->assertSame('admin_passed', $flow['gating_mode']);
        $this->assertSame('procurement/stage/bid-submission', $flow['vendor_page_key']);
        $this->assertSame('admin/procurement/stage/bid-submission', $flow['admin_page_key']);
        $this->assertTrue($flow['supports_file_checklist']);
    }

    public function test_resolve_flow_metadata_falls_back_gracefully_for_unknown_key(): void
    {
        $flow = ProcurementStageRegistry::resolveFlowMetadata('stage.legacy_unknown', 'legacy/page');

        $this->assertNull($flow['process_label']);
        $this->assertSame('view_only', $flow['vendor_action_type']);
        $this->assertSame('none', $flow['admin_action_type']);
        $this->assertSame('none', $flow['gating_mode']);
        $this->assertSame('legacy/page', $flow['vendor_page_key']);
        $this->assertSame('legacy/page', $flow['admin_page_key']);
        $this->assertFalse($flow['supports_file_checklist']);
    }
}
