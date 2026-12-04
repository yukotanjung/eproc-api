<?php

namespace App\Models;

use App\Services\StageSchedule;
use App\Support\ProcurementStageRegistry;
use App\Traits\ModelTrait;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProcurementSchedule extends Model
{
    use HasFactory, ModelTrait, SoftDeletes;

    protected $guarded = [];

    public function getSequenceName(): string
    {
        return $this->getTable().'_'.$this->getKeyName().'_seq';
    }

    public function __isset($key)
    {
        if ($key === 'sequence') {
            $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3)[1]['class'] ?? '';
            if (str_contains($trace, 'Yajra')) {
                return false;
            }
        }

        return parent::__isset($key);
    }

    public function __get($key)
    {
        if ($key === 'sequence') {
            $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3)[1]['class'] ?? '';
            if (str_contains($trace, 'Yajra')) {
                return null;
            }
        }

        return parent::__get($key);
    }

    protected $casts = [
        'id'                          => 'integer',
        'procurement_id'              => 'integer',
        'procurement_method_stage_id' => 'integer',
        'procurement_stage_id'        => 'integer',
        'sequence'                    => 'integer',
        'duration_days'               => 'integer',
        'requires_file'               => 'boolean',
        'is_public'                   => 'boolean',
        'start_at'                    => 'datetime',
        'end_at'                      => 'datetime',
    ];

    public function procurement()
    {
        return $this->belongsTo(Procurement::class, 'procurement_id');
    }

    public function procurementMethodStage()
    {
        return $this->belongsTo(ProcurementMethodStage::class, 'procurement_method_stage_id');
    }

    public function procurementStage()
    {
        return $this->belongsTo(ProcurementStage::class, 'procurement_stage_id');
    }

    public function checklistFiles()
    {
        return $this->hasMany(ProcurementChecklistFile::class, 'procurement_schedule_id');
    }

    /**
     * @param  array<string, true>  $holidaySet
     */
    public function computeActualDurationDays(array $holidaySet = []): ?int
    {
        if (!$this->start_at || !$this->end_at) {
            return null;
        }

        return StageSchedule::countActualDays(
            CarbonImmutable::instance($this->start_at),
            CarbonImmutable::instance($this->end_at),
            $this->day_type,
            $holidaySet
        );
    }

    /**
     * @param  array<string, true>  $holidaySet
     */
    public function toApiArray(array $holidaySet = []): array
    {
        $flow = ProcurementStageRegistry::resolveFlowMetadata(
            $this->process_key,
            $this->page_key,
            $this->gating_mode
        );

        return [
            'id'                          => (int) $this->id,
            'procurement_id'              => (int) $this->procurement_id,
            'procurement_method_stage_id' => $this->procurement_method_stage_id !== null ? (int) $this->procurement_method_stage_id : null,
            'procurement_stage_id'        => $this->procurement_stage_id !== null ? (int) $this->procurement_stage_id : null,
            'sequence'                    => (int) $this->sequence,
            'name'                        => $this->name,
            'duration_days'               => (int) $this->duration_days,
            'actual_duration_days'        => $this->computeActualDurationDays($holidaySet),
            'day_type'                    => $this->day_type,
            'requires_file'               => (bool) $this->requires_file,
            'is_public'                   => (bool) $this->is_public,
            'page_key'                    => $flow['vendor_page_key'] ?? $this->page_key,
            'vendor_page_key'             => $flow['vendor_page_key'] ?? $this->page_key,
            'admin_page_key'              => $flow['admin_page_key'] ?? $this->page_key,
            'process_key'                 => $this->process_key,
            'process_label'               => $flow['process_label'],
            'vendor_action_type'          => $flow['vendor_action_type'],
            'vendor_action_label'         => $flow['vendor_action_label'],
            'admin_action_type'           => $flow['admin_action_type'],
            'admin_action_label'          => $flow['admin_action_label'],
            'gating_mode'                 => $flow['gating_mode'],
            'gating_mode_label'           => $flow['gating_mode_label'],
            'supports_file_checklist'     => (bool) $flow['supports_file_checklist'],
            'description'                 => $this->description,
            'start_at'                    => $this->start_at ? $this->start_at->format('Y-m-d H:i') : null,
            'end_at'                      => $this->end_at ? $this->end_at->format('Y-m-d H:i') : null,
            'created_at'                  => $this->created_at,
            'updated_at'                  => $this->updated_at,
        ];
    }

    /**
     * @param  array<string, true>  $holidaySet
     */
    public function toPublicApiArray(array $holidaySet = []): array
    {
        $flow = ProcurementStageRegistry::resolveFlowMetadata(
            $this->process_key,
            $this->page_key,
            $this->gating_mode
        );

        return [
            'id'                   => (int) $this->id,
            'procurement_stage_id' => $this->procurement_stage_id !== null ? (int) $this->procurement_stage_id : null,
            'sequence'             => (int) $this->sequence,
            'name'                 => $this->name,
            'duration_days'        => (int) $this->duration_days,
            'actual_duration_days' => $this->computeActualDurationDays($holidaySet),
            'day_type'             => $this->day_type,
            'page_key'             => $flow['vendor_page_key'] ?? $this->page_key,
            'vendor_page_key'      => $flow['vendor_page_key'] ?? $this->page_key,
            'process_key'          => $this->process_key,
            'vendor_action_type'   => $flow['vendor_action_type'],
            'vendor_action_label'  => $flow['vendor_action_label'],
            'gating_mode'          => $flow['gating_mode'],
            'gating_mode_label'    => $flow['gating_mode_label'],
            'description'          => $this->description,
            'start_at'             => $this->start_at ? $this->start_at->format('Y-m-d H:i') : null,
            'end_at'               => $this->end_at ? $this->end_at->format('Y-m-d H:i') : null,
        ];
    }
}
