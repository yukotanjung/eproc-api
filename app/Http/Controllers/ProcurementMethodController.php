<?php

namespace App\Http\Controllers;

use Exception;
use App\Models\ProcurementMethod;
use App\Models\ProcurementMethodStage;
use App\Models\ProcurementStage;
use App\Support\ProcurementStageRegistry;
use App\Traits\RuleTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProcurementMethodController extends Controller
{
    use RuleTrait;

    public function index(Request $request)
    {
        if ($input_error = $this->check_input_validation()) return $this->errorResponses($input_error);

        $page = $request->has('page') ? $request->page : 1;
        $pageSize = $request->has('page_size') ? $request->page_size : 10;
        // accepts ?all=true, ?all=1, ?all=yes; the shared 'boolean' rule rejects the word "true"
        $all = $request->has('all') ? filter_var($request->all, FILTER_VALIDATE_BOOLEAN) : false;

        $data = ProcurementMethod::getProcurementMethod($request, $page, $pageSize, $all);

        $result = $data->map(function ($item) {
            return $item->toApiArray();
        });

        return $this->baseResponse('Success get list procurement method', $result, !$all ? $this->pagination($data) : null);
    }

    public function store(Request $request)
    {
        try {
            if ($input_error = $this->check_input_validation()) return $this->errorResponses($input_error);

            DB::beginTransaction();

            $result = ProcurementMethod::create([
                'name'        => $request->name,
                'description' => $request->description,
                'is_active'   => true,
            ]);

            if ($request->has('stages') && is_array($request->stages)) {
                $error = $this->syncInlineStages($result, $request->stages);
                if ($error !== null) {
                    DB::rollBack();

                    return $this->errorValidateResponse($error);
                }
            }

            DB::commit();
            if ($request->has('stages')) {
                $result->load(['stages' => fn ($q) => $q->with('procurementStage')->orderBy('sequence')]);
            }

            return $this->baseResponse('Success create procurement method', $result->toApiArray($request->has('stages')));
        } catch (Exception $e) {
            DB::rollBack();
            return $this->failedActionResponse($e, 'Gagal menyimpan metode pengadaan.');
        }
    }

    public function show($id)
    {
        $data = ProcurementMethod::with(['stages' => function ($query) {
            $query->with('procurementStage')->orderBy('sequence');
        }])->find($id);

        if ($data) {
            return $this->baseResponse('Success', $data->toApiArray(true));
        }
        return $this->invalidResponse('Data metode pengadaan tidak ditemukan.');
    }

    public function update(Request $request, $id)
    {
        try {
            if ($input_error = $this->check_input_validation(['own_id' => $id])) return $this->errorResponses($input_error);

            $data = ProcurementMethod::find($id);
            if ($data) {
                DB::beginTransaction();

                $data->update([
                    'name'        => $request->name,
                    'description' => $request->description,
                    'is_active'   => $request->has('is_active') ? filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN) : $data->is_active,
                ]);

                if ($request->has('stages') && is_array($request->stages)) {
                    $data->stages()->each(function (ProcurementMethodStage $stage) {
                        $stage->update(['sequence' => -1 * $stage->id]);
                        $stage->delete();
                    });

                    $error = $this->syncInlineStages($data, $request->stages);
                    if ($error !== null) {
                        DB::rollBack();

                        return $this->errorValidateResponse($error);
                    }
                }

                DB::commit();
                if ($request->has('stages')) {
                    $data->load(['stages' => fn ($q) => $q->with('procurementStage')->orderBy('sequence')]);
                }

                return $this->baseResponse('Success update procurement method', $data->toApiArray($request->has('stages')));
            }
            return $this->invalidResponse('Data metode pengadaan tidak ditemukan.');
        } catch (Exception $e) {
            DB::rollBack();
            return $this->failedActionResponse($e, 'Gagal memperbarui metode pengadaan.');
        }
    }

    public function destroy($id)
    {
        try {
            $data = ProcurementMethod::find($id);
            if ($data) {
                DB::beginTransaction();

                $data->stages()->delete();
                $data->delete();

                DB::commit();
                return $this->baseResponse('Success delete procurement method', null);
            }
            return $this->invalidResponse('Data metode pengadaan tidak ditemukan.');
        } catch (Exception $e) {
            DB::rollBack();
            return $this->failedActionResponse($e, 'Gagal menghapus metode pengadaan.');
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $stagesInput
     */
    private function syncInlineStages(ProcurementMethod $method, array $stagesInput): ?string
    {
        $stages = collect($stagesInput)->sortBy('sequence')->values();
        $stageIds = $stages->pluck('procurement_stage_id')->map(fn ($id) => (int) $id)->all();

        if (count($stageIds) !== count(array_unique($stageIds))) {
            return 'Master tahapan yang sama tidak boleh duplikat dalam satu metode pengadaan.';
        }

        $masters = ProcurementStage::whereIn('id', $stageIds)->get()->keyBy('id');

        foreach ($stages as $index => $stageData) {
            $masterStage = $masters->get((int) $stageData['procurement_stage_id']);
            if (!$masterStage) {
                return 'Master tahapan pengadaan tidak ditemukan.';
            }

            $flow = ProcurementStageRegistry::resolveFlowMetadata($masterStage->process_key);
            $name = isset($stageData['name']) && trim((string) $stageData['name']) !== ''
                ? trim((string) $stageData['name'])
                : $masterStage->name;

            ProcurementMethodStage::create([
                'procurement_method_id' => $method->id,
                'procurement_stage_id'  => $masterStage->id,
                'sequence'              => $index + 1,
                'name'                  => $name,
                'duration_days'         => isset($stageData['duration_days']) && $stageData['duration_days'] !== ''
                    ? (int) $stageData['duration_days']
                    : (int) $masterStage->default_duration_days,
                'day_type'              => !empty($stageData['day_type'])
                    ? $stageData['day_type']
                    : $masterStage->default_day_type,
                'requires_file'         => array_key_exists('requires_file', $stageData) && $stageData['requires_file'] !== null
                    ? filter_var($stageData['requires_file'], FILTER_VALIDATE_BOOLEAN)
                    : (bool) $masterStage->default_requires_file,
                'is_public'             => array_key_exists('is_public', $stageData) && $stageData['is_public'] !== null
                    ? filter_var($stageData['is_public'], FILTER_VALIDATE_BOOLEAN)
                    : (bool) ($masterStage->default_is_public ?? true),
                'gating_mode'           => !empty($stageData['gating_mode'])
                    ? $stageData['gating_mode']
                    : ($masterStage->default_gating_mode ?: $flow['gating_mode']),
                'description'           => array_key_exists('description', $stageData)
                    ? $stageData['description']
                    : $masterStage->description,
                'is_active'             => array_key_exists('is_active', $stageData)
                    ? filter_var($stageData['is_active'], FILTER_VALIDATE_BOOLEAN)
                    : true,
            ]);
        }

        return null;
    }
}
