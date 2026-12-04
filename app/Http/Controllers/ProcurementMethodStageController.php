<?php

namespace App\Http\Controllers;

use Exception;
use App\Models\Holiday;
use App\Models\ProcurementMethod;
use App\Models\ProcurementMethodStage;
use App\Models\ProcurementStage;
use App\Services\StageSchedule;
use App\Support\ProcurementStageRegistry;
use App\Traits\RuleTrait;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProcurementMethodStageController extends Controller
{
    use RuleTrait;

    public function index(Request $request, $id)
    {
        $method = ProcurementMethod::find($id);
        if (!$method) return $this->invalidResponse('Data metode pengadaan tidak ditemukan.');

        $result = $this->listPayload((int) $method->id);

        return $this->baseResponse('Success get list procurement method stage', $result);
    }

    public function store(Request $request, $id)
    {
        try {
            if ($input_error = $this->check_input_validation()) return $this->errorResponses($input_error);

            $method = ProcurementMethod::find($id);
            if (!$method) return $this->invalidResponse('Data metode pengadaan tidak ditemukan.');

            $masterStage = ProcurementStage::find((int) $request->procurement_stage_id);
            if (!$masterStage) return $this->invalidResponse('Data master tahapan pengadaan tidak ditemukan.');

            $duplicate = ProcurementMethodStage::where('procurement_method_id', $method->id)
                ->where('procurement_stage_id', $masterStage->id)
                ->exists();
            if ($duplicate) {
                return $this->errorValidateResponse('Master tahapan ini sudah terdaftar pada metode pengadaan tersebut.');
            }

            $flow = ProcurementStageRegistry::resolveFlowMetadata($masterStage->process_key);

            DB::beginTransaction();

            $targetSequence = (int) $request->sequence;
            $nextSeq = ProcurementMethodStage::nextSequence((int) $method->id);

            $result = ProcurementMethodStage::create([
                'procurement_method_id' => $method->id,
                'procurement_stage_id'  => $masterStage->id,
                'sequence'              => $nextSeq,
                'name'                  => $request->filled('name') ? trim((string) $request->name) : $masterStage->name,
                'duration_days'         => $request->filled('duration_days')
                    ? (int) $request->duration_days
                    : (int) $masterStage->default_duration_days,
                'day_type'              => $request->filled('day_type')
                    ? $request->day_type
                    : $masterStage->default_day_type,
                'requires_file'         => $request->has('requires_file') && $request->requires_file !== null
                    ? filter_var($request->requires_file, FILTER_VALIDATE_BOOLEAN)
                    : (bool) $masterStage->default_requires_file,
                'is_public'             => $request->has('is_public') && $request->is_public !== null
                    ? filter_var($request->is_public, FILTER_VALIDATE_BOOLEAN)
                    : (bool) ($masterStage->default_is_public ?? true),
                'gating_mode'           => $request->filled('gating_mode')
                    ? $request->gating_mode
                    : ($masterStage->default_gating_mode ?: $flow['gating_mode']),
                'description'           => $request->has('description') ? $request->description : $masterStage->description,
                'is_active'             => true,
            ]);

            $existingIds = ProcurementMethodStage::where('procurement_method_id', $method->id)
                ->where('id', '<>', $result->id)
                ->orderBy('sequence')
                ->pluck('id')
                ->all();

            $targetIndex = max(0, $targetSequence - 1);
            if ($targetIndex >= count($existingIds)) {
                $orderedIds = array_merge($existingIds, [(int) $result->id]);
            } else {
                $orderedIds = $existingIds;
                array_splice($orderedIds, $targetIndex, 0, [(int) $result->id]);
            }

            ProcurementMethodStage::reorderWithin((int) $method->id, $orderedIds);

            DB::commit();
            return $this->baseResponse('Success create procurement method stage', $result->fresh('procurementStage')->toApiArray());
        } catch (Exception $e) {
            DB::rollBack();
            return $this->failedActionResponse($e, 'Gagal menyimpan tahapan metode pengadaan.');
        }
    }

    public function update(Request $request, $id, $stageId)
    {
        try {
            if ($input_error = $this->check_input_validation()) return $this->errorResponses($input_error);

            $data = ProcurementMethodStage::with('procurementStage')->where('procurement_method_id', $id)->find($stageId);
            if (!$data) return $this->invalidResponse('Data tahapan metode pengadaan tidak ditemukan.');

            $masterStage = $data->procurementStage;
            if ($request->filled('procurement_stage_id') && (int) $request->procurement_stage_id !== (int) $data->procurement_stage_id) {
                $masterStage = ProcurementStage::find((int) $request->procurement_stage_id);
                if (!$masterStage) return $this->invalidResponse('Data master tahapan pengadaan tidak ditemukan.');

                $duplicate = ProcurementMethodStage::where('procurement_method_id', $id)
                    ->where('procurement_stage_id', $masterStage->id)
                    ->where('id', '<>', $data->id)
                    ->exists();
                if ($duplicate) {
                    return $this->errorValidateResponse('Master tahapan ini sudah terdaftar pada metode pengadaan tersebut.');
                }
            }

            $processKey = $masterStage?->process_key;
            $flow = ProcurementStageRegistry::resolveFlowMetadata($processKey);

            DB::beginTransaction();

            $targetSequence = $request->has('sequence') && $request->sequence !== null
                ? (int) $request->sequence
                : null;

            $data->update([
                'procurement_stage_id' => $masterStage?->id ?? $data->procurement_stage_id,
                'name'                 => $request->filled('name') ? trim((string) $request->name) : $data->name,
                'duration_days'        => $request->filled('duration_days') ? (int) $request->duration_days : (int) $data->duration_days,
                'day_type'             => $request->filled('day_type') ? $request->day_type : $data->day_type,
                'requires_file'        => $request->has('requires_file') && $request->requires_file !== null
                    ? filter_var($request->requires_file, FILTER_VALIDATE_BOOLEAN)
                    : (bool) $data->requires_file,
                'is_public'            => $request->has('is_public') && $request->is_public !== null
                    ? filter_var($request->is_public, FILTER_VALIDATE_BOOLEAN)
                    : (bool) $data->is_public,
                'gating_mode'          => $request->filled('gating_mode')
                    ? $request->gating_mode
                    : ($data->gating_mode ?: $masterStage?->default_gating_mode ?: $flow['gating_mode']),
                'description'          => $request->has('description') ? $request->description : $data->description,
                'is_active'            => $request->has('is_active') && $request->is_active !== null
                    ? filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN)
                    : (bool) $data->is_active,
            ]);

            if ($targetSequence !== null && $targetSequence !== (int) $data->sequence) {
                $orderedIds = ProcurementMethodStage::where('procurement_method_id', $id)
                    ->where('id', '<>', $data->id)
                    ->orderBy('sequence')
                    ->pluck('id')
                    ->all();

                $targetIndex = max(0, $targetSequence - 1);
                if ($targetIndex >= count($orderedIds)) {
                    $orderedIds[] = (int) $data->id;
                } else {
                    array_splice($orderedIds, $targetIndex, 0, [(int) $data->id]);
                }

                ProcurementMethodStage::reorderWithin((int) $id, $orderedIds);
            }

            DB::commit();
            return $this->baseResponse('Success update procurement method stage', $data->fresh('procurementStage')->toApiArray());
        } catch (Exception $e) {
            DB::rollBack();
            return $this->failedActionResponse($e, 'Gagal memperbarui tahapan metode pengadaan.');
        }
    }

    public function destroy($id, $stageId)
    {
        try {
            $data = ProcurementMethodStage::where('procurement_method_id', $id)->find($stageId);
            if (!$data) return $this->invalidResponse('Data tahapan metode pengadaan tidak ditemukan.');

            DB::beginTransaction();

            $remaining = ProcurementMethodStage::where('procurement_method_id', $id)
                ->where('id', '<>', $data->id)
                ->orderBy('sequence')
                ->pluck('id')
                ->all();

            // Park the slot on a negative unique value so compaction cannot hit pms_method_seq_uq.
            $data->update(['sequence' => -1 * $data->id]);
            $data->delete();

            ProcurementMethodStage::reorderWithin((int) $id, $remaining);

            DB::commit();
            return $this->baseResponse('Success delete procurement method stage', null);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->failedActionResponse($e, 'Gagal menghapus tahapan metode pengadaan.');
        }
    }

    public function reorder(Request $request, $id)
    {
        try {
            if ($input_error = $this->check_input_validation()) return $this->errorResponses($input_error);

            $method = ProcurementMethod::find($id);
            if (!$method) return $this->invalidResponse('Data metode pengadaan tidak ditemukan.');

            $incoming = array_map('intval', $request->stage_ids);

            $current = ProcurementMethodStage::orderedIds((int) $method->id);
            $sortedCurrent = $current;
            $sortedIncoming = $incoming;
            sort($sortedCurrent);
            sort($sortedIncoming);

            if ($sortedCurrent !== $sortedIncoming) {
                return $this->errorValidateResponse('Daftar ID tahapan harus memuat seluruh tahapan pada metode pengadaan ini.');
            }

            DB::beginTransaction();
            ProcurementMethodStage::reorderWithin((int) $method->id, $incoming);
            DB::commit();

            return $this->baseResponse('Success reorder procurement method stage', $this->listPayload((int) $method->id));
        } catch (Exception $e) {
            DB::rollBack();
            return $this->failedActionResponse($e, 'Gagal mengubah urutan tahapan metode pengadaan.');
        }
    }

    public function previewSchedule(Request $request, $id)
    {
        try {
            if ($input_error = $this->check_input_validation()) return $this->errorResponses($input_error);

            $method = ProcurementMethod::find($id);
            if (!$method) return $this->invalidResponse('Data metode pengadaan tidak ditemukan.');

            $stages = ProcurementMethodStage::where('procurement_method_id', $method->id)
                ->where('is_active', true)
                ->orderBy('sequence')
                ->get();

            return $this->baseResponse('Success preview procurement method schedule', [
                'start_date' => $request->start_date,
                'stages'     => StageSchedule::build(
                    $stages,
                    CarbonImmutable::parse($request->start_date),
                    Holiday::activeDateStrings()
                ),
            ]);
        } catch (Exception $e) {
            return $this->failedActionResponse($e, 'Gagal membuat pratinjau jadwal metode pengadaan.');
        }
    }

    private function listPayload(int $procurementMethodId): array
    {
        return ProcurementMethodStage::with('procurementStage')
            ->where('procurement_method_id', $procurementMethodId)
            ->orderBy('sequence')
            ->get()
            ->map(fn (ProcurementMethodStage $stage) => $stage->toApiArray())
            ->all();
    }
}
