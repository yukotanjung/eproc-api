<?php

namespace App\Http\Controllers;

use App\Models\ProcurementStage;
use App\Support\ProcurementStageRegistry;
use App\Traits\RuleTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProcurementStageController extends Controller
{
    use RuleTrait;

    public function registry()
    {
        return $this->baseResponse('Success get procurement stage registry', [
            'processes'           => ProcurementStageRegistry::all(),
            'vendor_action_types' => ProcurementStageRegistry::vendorActionTypes(),
            'admin_action_types'  => ProcurementStageRegistry::adminActionTypes(),
            'gating_modes'        => ProcurementStageRegistry::gatingModes(),
        ]);
    }

    public function index(Request $request)
    {
        if ($input_error = $this->check_input_validation()) return $this->errorResponses($input_error);

        $page = $request->has('page') ? $request->page : 1;
        $pageSize = $request->has('page_size') ? $request->page_size : 10;
        $all = $request->has('all') ? filter_var($request->all, FILTER_VALIDATE_BOOLEAN) : false;

        $data = ProcurementStage::getProcurementStage($request, $page, $pageSize, $all);

        $result = $data->map(fn (ProcurementStage $item) => $item->toApiArray());

        return $this->baseResponse('Success get list procurement stage', $result, !$all ? $this->pagination($data) : null);
    }

    public function show($id)
    {
        $data = ProcurementStage::withCount('methodStages')->find($id);
        if (!$data) {
            return $this->invalidResponse('Data master tahapan pengadaan tidak ditemukan.');
        }

        return $this->baseResponse('Success', $data->toApiArray());
    }

    public function store(Request $request)
    {
        try {
            if ($input_error = $this->check_input_validation()) return $this->errorResponses($input_error);

            $registryEntry = ProcurementStageRegistry::get($request->process_key);
            if (!$registryEntry) {
                return $this->errorValidateResponse('Process key tahapan tidak terdaftar pada registry.');
            }

            $code = $request->filled('code')
                ? trim((string) $request->code)
                : ProcurementStage::generateCode((string) $request->name);

            DB::beginTransaction();

            $result = ProcurementStage::create([
                'code'                  => $code,
                'name'                  => $request->name,
                'process_key'           => $registryEntry['process_key'],
                'default_duration_days' => $request->filled('default_duration_days')
                    ? (int) $request->default_duration_days
                    : (int) $registryEntry['default_duration_days'],
                'default_day_type'      => $request->filled('default_day_type')
                    ? $request->default_day_type
                    : $registryEntry['default_day_type'],
                'default_requires_file' => $request->has('default_requires_file')
                    ? filter_var($request->default_requires_file, FILTER_VALIDATE_BOOLEAN)
                    : (bool) $registryEntry['default_requires_file'],
                'default_is_public'     => $request->has('default_is_public')
                    ? filter_var($request->default_is_public, FILTER_VALIDATE_BOOLEAN)
                    : (bool) $registryEntry['default_is_public'],
                'default_gating_mode'   => $request->filled('default_gating_mode')
                    ? $request->default_gating_mode
                    : $registryEntry['default_gating_mode'],
                'description'           => $request->description,
                'is_active'             => $request->has('is_active')
                    ? filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN)
                    : true,
            ]);

            DB::commit();

            return $this->baseResponse('Success create procurement stage', $result->toApiArray());
        } catch (Exception $e) {
            DB::rollBack();

            return $this->failedActionResponse($e, 'Gagal menyimpan master tahapan pengadaan.');
        }
    }

    public function update(Request $request, $id)
    {
        try {
            if ($input_error = $this->check_input_validation(['own_id' => $id])) return $this->errorResponses($input_error);

            $data = ProcurementStage::find($id);
            if (!$data) {
                return $this->invalidResponse('Data master tahapan pengadaan tidak ditemukan.');
            }

            $registryEntry = ProcurementStageRegistry::get($request->process_key);
            if (!$registryEntry) {
                return $this->errorValidateResponse('Process key tahapan tidak terdaftar pada registry.');
            }

            $code = $request->filled('code')
                ? trim((string) $request->code)
                : $data->code;

            DB::beginTransaction();

            $data->update([
                'code'                  => $code,
                'name'                  => $request->name,
                'process_key'           => $registryEntry['process_key'],
                'default_duration_days' => $request->filled('default_duration_days')
                    ? (int) $request->default_duration_days
                    : (int) $data->default_duration_days,
                'default_day_type'      => $request->filled('default_day_type')
                    ? $request->default_day_type
                    : $data->default_day_type,
                'default_requires_file' => $request->has('default_requires_file')
                    ? filter_var($request->default_requires_file, FILTER_VALIDATE_BOOLEAN)
                    : (bool) $data->default_requires_file,
                'default_is_public'     => $request->has('default_is_public')
                    ? filter_var($request->default_is_public, FILTER_VALIDATE_BOOLEAN)
                    : (bool) $data->default_is_public,
                'default_gating_mode'   => $request->filled('default_gating_mode')
                    ? $request->default_gating_mode
                    : ($data->default_gating_mode ?: $registryEntry['default_gating_mode']),
                'description'           => $request->has('description') ? $request->description : $data->description,
                'is_active'             => $request->has('is_active')
                    ? filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN)
                    : (bool) $data->is_active,
            ]);

            DB::commit();

            return $this->baseResponse('Success update procurement stage', $data->fresh()->toApiArray());
        } catch (Exception $e) {
            DB::rollBack();

            return $this->failedActionResponse($e, 'Gagal memperbarui master tahapan pengadaan.');
        }
    }

    public function destroy($id)
    {
        try {
            $data = ProcurementStage::find($id);
            if (!$data) {
                return $this->invalidResponse('Data master tahapan pengadaan tidak ditemukan.');
            }

            $usedCount = $data->methodStages()->count();
            if ($usedCount > 0) {
                return $this->errorValidateResponse(
                    "Master tahapan masih digunakan oleh {$usedCount} susunan tahapan metode pengadaan."
                );
            }

            DB::beginTransaction();
            $data->delete();
            DB::commit();

            return $this->baseResponse('Success delete procurement stage', null);
        } catch (Exception $e) {
            DB::rollBack();

            return $this->failedActionResponse($e, 'Gagal menghapus master tahapan pengadaan.');
        }
    }
}
