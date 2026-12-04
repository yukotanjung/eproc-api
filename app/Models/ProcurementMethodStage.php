<?php

namespace App\Models;

use App\Support\ProcurementStageRegistry;
use App\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class ProcurementMethodStage extends Model
{
    use HasFactory, ModelTrait, SoftDeletes;

    public const DAY_TYPE_CALENDAR = 'calendar';
    public const DAY_TYPE_WORKING_DAY = 'working_day';
    public const DAY_TYPES = [self::DAY_TYPE_CALENDAR, self::DAY_TYPE_WORKING_DAY];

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
        'procurement_method_id' => 'integer',
        'procurement_stage_id'  => 'integer',
        'sequence'              => 'integer',
        'duration_days'         => 'integer',
        'requires_file'         => 'boolean',
        'is_public'             => 'boolean',
        'is_active'             => 'boolean',
    ];

    public $filterable = [
        'name',
    ];

    public function procurementMethod()
    {
        return $this->belongsTo(ProcurementMethod::class, 'procurement_method_id');
    }

    public function procurementStage()
    {
        return $this->belongsTo(ProcurementStage::class, 'procurement_stage_id');
    }

    public function resolvedProcessKey(): ?string
    {
        $masterStage = $this->relationLoaded('procurementStage')
            ? $this->procurementStage
            : $this->procurementStage()->first();

        return $masterStage?->process_key;
    }

    public function toApiArray(): array
    {
        $masterStage = $this->relationLoaded('procurementStage')
            ? $this->procurementStage
            : $this->procurementStage()->first();
        $processKey = $masterStage?->process_key;
        $gatingOverride = $this->gating_mode ?: $masterStage?->default_gating_mode;
        $flow = ProcurementStageRegistry::resolveFlowMetadata($processKey, null, $gatingOverride);

        return [
            'id'                      => (int) $this->id,
            'procurement_method_id'   => (int) $this->procurement_method_id,
            'procurement_stage_id'    => $this->procurement_stage_id !== null ? (int) $this->procurement_stage_id : null,
            'sequence'                => (int) $this->sequence,
            'name'                    => $this->name,
            'duration_days'           => (int) $this->duration_days,
            'day_type'                => $this->day_type,
            'requires_file'           => (bool) $this->requires_file,
            'is_public'               => (bool) ($this->is_public ?? true),
            'page_key'                => $flow['vendor_page_key'],
            'vendor_page_key'         => $flow['vendor_page_key'],
            'admin_page_key'          => $flow['admin_page_key'],
            'process_key'             => $processKey,
            'process_label'           => $flow['process_label'],
            'vendor_action_type'      => $flow['vendor_action_type'],
            'vendor_action_label'     => $flow['vendor_action_label'],
            'admin_action_type'       => $flow['admin_action_type'],
            'admin_action_label'      => $flow['admin_action_label'],
            'gating_mode'             => $flow['gating_mode'],
            'gating_mode_label'       => $flow['gating_mode_label'],
            'supports_file_checklist' => (bool) $flow['supports_file_checklist'],
            'stage'                   => $masterStage ? [
                'id'          => (int) $masterStage->id,
                'code'        => $masterStage->code,
                'name'        => $masterStage->name,
                'process_key' => $masterStage->process_key,
            ] : null,
            'description'             => $this->description,
            'is_active'               => (bool) $this->is_active,
            'created_at'              => $this->created_at,
            'updated_at'              => $this->updated_at,
        ];
    }

    public static function nextSequence(int $procurementMethodId): int
    {
        return (int) static::where('procurement_method_id', $procurementMethodId)->max('sequence') + 1;
    }

    /** @return int[] */
    public static function orderedIds(int $procurementMethodId): array
    {
        return static::where('procurement_method_id', $procurementMethodId)
            ->orderBy('sequence')
            ->pluck('id')
            ->all();
    }

    /**
     * Rewrites `sequence` to 1..N following $orderedIds.
     *
     * Oracle validates pms_method_seq_uq at the end of every statement, so a direct
     * swap (1->2 while 2 still exists) raises ORA-00001. Negating first frees every slot.
     *
     * @param  int[]  $orderedIds
     */
    public static function reorderWithin(int $procurementMethodId, array $orderedIds): void
    {
        $orderedIds = array_values($orderedIds);
        if ($orderedIds === []) {
            return;
        }

        static::withTrashed()
            ->where('procurement_method_id', $procurementMethodId)
            ->whereIn('id', $orderedIds)
            ->update(['sequence' => DB::raw('-"sequence"')]);

        foreach ($orderedIds as $index => $id) {
            static::withTrashed()->where('id', $id)->update(['sequence' => $index + 1]);
        }
    }
}
