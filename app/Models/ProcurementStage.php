<?php

namespace App\Models;

use App\Support\ProcurementStageRegistry;
use App\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ProcurementStage extends Model
{
    use HasFactory, ModelTrait, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'default_duration_days' => 'integer',
        'default_requires_file' => 'boolean',
        'default_is_public'     => 'boolean',
        'is_active'             => 'boolean',
    ];

    public $filterable = [
        'code',
        'name',
        'process_key',
        'description',
    ];

    public function methodStages()
    {
        return $this->hasMany(ProcurementMethodStage::class, 'procurement_stage_id');
    }

    public function methods()
    {
        return $this->belongsToMany(
            ProcurementMethod::class,
            'procurement_method_stages',
            'procurement_stage_id',
            'procurement_method_id'
        )->wherePivotNull('deleted_at');
    }

    public static function generateCode(string $name, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($name, '_'), 70, '');
        if ($base === '') {
            $base = 'stage';
        }

        $candidate = $base;
        $suffix = 2;

        while (static::query()
            ->where('code', $candidate)
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '<>', $ignoreId))
            ->exists()
        ) {
            $candidate = Str::limit($base, 65, '').'_'.$suffix++;
        }

        return $candidate;
    }

    public function scopeGetProcurementStage($query, $request, $page, $pageSize, $all)
    {
        $data = $query->withCount('methodStages')->filter()->order();
        if ($all) {
            return $data->orderBy('name')->get();
        }

        return $data->orderBy('created_at', 'desc')->paginate($pageSize, ['*'], 'page', $page);
    }

    public function scopeFilter($query)
    {
        $grammar = $query->getGrammar();
        $codeCol = $grammar->wrap('code');
        $nameCol = $grammar->wrap('name');
        $processKeyCol = $grammar->wrap('process_key');
        $descriptionCol = $grammar->wrap('description');

        $nameFilter = request()->input('filter.name');
        if ($nameFilter !== null && $nameFilter !== '') {
            $query->whereRaw("LOWER({$nameCol}) LIKE ?", ['%'.mb_strtolower((string) $nameFilter).'%']);
        }

        $processFilter = request()->input('filter.process_key');
        if ($processFilter !== null && $processFilter !== '') {
            $query->where('process_key', (string) $processFilter);
        }

        $search = request()->input('search');
        if ($search !== null && $search !== '') {
            $needle = '%'.mb_strtolower((string) $search).'%';
            $query->where(function ($q) use ($codeCol, $nameCol, $processKeyCol, $descriptionCol, $needle) {
                $q->whereRaw("LOWER({$codeCol}) LIKE ?", [$needle])
                    ->orWhereRaw("LOWER({$nameCol}) LIKE ?", [$needle])
                    ->orWhereRaw("LOWER({$processKeyCol}) LIKE ?", [$needle])
                    ->orWhereRaw("LOWER({$descriptionCol}) LIKE ?", [$needle]);
            });
        }

        return $query;
    }

    public function scopeOrder($query)
    {
        return $this->order_model($query, $this);
    }

    public function toApiArray(): array
    {
        $flow = ProcurementStageRegistry::resolveFlowMetadata(
            $this->process_key,
            null,
            $this->default_gating_mode
        );

        return [
            'id'                        => (int) $this->id,
            'code'                      => $this->code,
            'name'                      => $this->name,
            'process_key'               => $this->process_key,
            'process_label'             => $flow['process_label'],
            'page_key'                  => $flow['vendor_page_key'],
            'vendor_page_key'           => $flow['vendor_page_key'],
            'admin_page_key'            => $flow['admin_page_key'],
            'vendor_action_type'        => $flow['vendor_action_type'],
            'vendor_action_label'       => $flow['vendor_action_label'],
            'admin_action_type'         => $flow['admin_action_type'],
            'admin_action_label'        => $flow['admin_action_label'],
            'default_gating_mode'       => $flow['gating_mode'],
            'default_gating_mode_label' => $flow['gating_mode_label'],
            'supports_file_checklist'   => (bool) $flow['supports_file_checklist'],
            'default_duration_days'     => (int) $this->default_duration_days,
            'default_day_type'          => $this->default_day_type,
            'default_requires_file'     => (bool) $this->default_requires_file,
            'default_is_public'         => (bool) ($this->default_is_public ?? true),
            'description'               => $this->description,
            'is_active'                 => (bool) $this->is_active,
            'methods_count'             => $this->method_stages_count
                ?? ($this->relationLoaded('methodStages') ? $this->methodStages->count() : $this->methodStages()->count()),
            'created_at'                => $this->created_at,
            'updated_at'                => $this->updated_at,
        ];
    }
}
