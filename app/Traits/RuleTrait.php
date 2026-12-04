<?php

namespace App\Traits;

use Illuminate\Support\Facades\Validator;
use App\Rules\IsUniqueOtherRule;
use App\Support\ProcurementStageRegistry;

trait RuleTrait
{
    public function check_input_validation($custom_var = [])
    {
        $controller = get_called_class();
        $method = debug_backtrace()[1]['function'];
        $path = explode('\\', $controller);
        $controller = array_pop($path);

        if ($controller === 'ProcurementMethodStageController') {
            if (!request()->has('sequence')) {
                if (request()->has('order')) {
                    request()->merge(['sequence' => request()->order]);
                } elseif (request()->has('position')) {
                    request()->merge(['sequence' => request()->position]);
                }
            }
        } elseif ($controller === 'ProcurementMethodController' && request()->has('stages') && is_array(request()->stages)) {
            $stages = request()->stages;
            $modified = false;
            foreach ($stages as $k => $stg) {
                if (is_array($stg) && !isset($stg['sequence'])) {
                    if (isset($stg['order'])) {
                        $stages[$k]['sequence'] = $stg['order'];
                        $modified = true;
                    } elseif (isset($stg['position'])) {
                        $stages[$k]['sequence'] = $stg['position'];
                        $modified = true;
                    }
                }
            }
            if ($modified) {
                request()->merge(['stages' => $stages]);
            }
        } elseif ($controller === 'ProcurementDocumentController' && request()->has('is_public')) {
            $rawPublic = request()->input('is_public');
            if (is_string($rawPublic) && in_array(strtolower($rawPublic), ['true', 'false'], true)) {
                request()->merge(['is_public' => strtolower($rawPublic) === 'true']);
            }
        }

        if (request()->has('all')) {
            $rawAll = request()->input('all');
            if (is_string($rawAll) && in_array(strtolower($rawAll), ['true', 'false'], true)) {
                request()->merge(['all' => strtolower($rawAll) === 'true']);
            }
        }

        $datas = request()->all();
        $validator = Validator::make($datas, $this->rules_lists($controller, $method, $custom_var), $this->custom_messages());
        if ($validator->fails()) return $validator->getMessageBag();
        else return null;
    }

    private function custom_messages()
    {
        $customMessages = [
            'password.regex'            => 'Kata sandi harus mengandung minimal satu huruf besar, satu huruf kecil, dan salah satu simbol berikut: @$!%*?&.',
            'new_password.regex'        => 'Kata sandi baru harus mengandung minimal satu huruf besar, satu huruf kecil, dan salah satu simbol berikut: @$!%*?&.',
            'start_time.regex'          => 'Format waktu mulai tidak valid (gunakan HH:MM atau HH:MM:SS).',
            'end_time.regex'            => 'Format waktu selesai tidak valid (gunakan HH:MM atau HH:MM:SS).',
            'schedules.*.start_at.regex' => 'Format waktu mulai jadwal tidak valid (gunakan YYYY-MM-DD HH:MM).',
            'schedules.*.end_at.regex'   => 'Format waktu selesai jadwal tidak valid (gunakan YYYY-MM-DD HH:MM).',
        ];
        return $customMessages;
    }

    private function rules_lists($controller, $method, $params = [])
    {
        switch ($controller) {
            case 'PermissionController':
                if ($method == "index") {
                    return [
                        'page' => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all' => 'boolean|nullable',
                    ];
                }
                break;

            case 'RoleController':
                if ($method == "index") {
                    return [
                        'page' => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all' => 'boolean|nullable',
                    ];
                } elseif ($method == "store") {
                    return [
                        'name' => 'required|unique:roles,name,NULL,id,deleted_at,NULL|string|max:100',
                        'description' => 'string|max:255',
                        'permission_ids' => 'required|array|min:1'
                    ];
                } elseif ($method == "update") {
                    return [
                        'name' => ['required', 'max:100', new IsUniqueOtherRule("roles", "name", $params["own_id"])],
                        'description' => 'string|max:255',
                        'permission_ids' => 'required|array|min:1'
                    ];
                }
                break;

            case 'UserController':
                if ($method == 'store') {
                    return [
                        'name'          => 'required|string|max:100',
                        'username'      => 'required|unique:users,username,NULL,id,deleted_at,NULL|string|max:100',
                        'employee_code' => 'nullable|string|max:50',
                        'email'         => 'required|unique:users,email,NULL,id,deleted_at,NULL|string|email|max:100',
                        'role_id'       => 'required|string',
                        'photo'         => 'nullable|mimes:jpeg,jpg,png,gif',
                    ];
                } else if ($method == 'update') {
                    return [
                        'name'          => 'required|string|max:100',
                        'username'      => ['required', 'string', 'max:100', new IsUniqueOtherRule("users", "username", $params["own_id"])],
                        'employee_code' => 'nullable|string|max:50',
                        'email'         => ['required', 'string', 'email', 'max:100', new IsUniqueOtherRule("users", "email", $params["own_id"])],
                        'role_id'       => 'required|string',
                        'photo'         => 'nullable|mimes:jpeg,jpg,png,gif',
                    ];
                } else if ($method == 'updatePassword') {
                    return [
                        'old_password' => 'required',
                        'new_password' => 'required',
                    ];
                } else if ($method == 'updateProfile') {
                    return [
                        'name'          => 'required|string|max:100',
                        'username'      => ['nullable', 'string', 'max:100', new IsUniqueOtherRule("users", "username", $params["own_id"])],
                        'employee_code' => 'nullable|string|max:50',
                        'email'         => ['required', 'string', 'email', 'max:100', new IsUniqueOtherRule("users", "email", $params["own_id"])],
                        'photo'         => 'nullable|mimes:jpeg,jpg,png,gif',
                        'callback_url'  => 'required',
                    ];
                } else if ($method == 'updateNotificationDevice') {
                    return [
                        'notification_device' => 'required',
                    ];
                }
                break;

            case 'PasswordForgotController':

                if ($method == "sendLink") {
                    return [
                        'email' => 'required',
                    ];
                } elseif ($method == "updatePassword") {
                    return [
                        'email' => 'required',
                        'token' => 'required',
                        'password' => 'required|min:6',

                    ];
                }

                break;


            case 'FundingSourceController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'name'        => 'required|unique:funding_sources,name,NULL,id,deleted_at,NULL|string|max:100',
                        'description' => 'nullable|string|max:500',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'name'        => ['required', 'max:100', new IsUniqueOtherRule('funding_sources', 'name', $params['own_id'])],
                        'description' => 'nullable|string|max:500',
                        'is_active'   => 'nullable|boolean',
                    ];
                }
                break;

            case 'TaxController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'name'   => 'required|unique:taxes,name,NULL,id,deleted_at,NULL|string|max:100',
                        'is_spt' => 'nullable|boolean',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'name'      => ['required', 'max:100', new IsUniqueOtherRule('taxes', 'name', $params['own_id'])],
                        'is_spt'    => 'nullable|boolean',
                        'is_active' => 'nullable|boolean',
                    ];
                }
                break;

            case 'BusinessTypeController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'boolean|nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'name'        => 'required|unique:business_types,name,NULL,id,deleted_at,NULL|string|max:100',
                        'description' => 'nullable|string|max:500',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'name'        => ['required', 'max:100', new IsUniqueOtherRule('business_types', 'name', $params['own_id'])],
                        'description' => 'nullable|string|max:500',
                        'is_active'   => 'nullable|boolean',
                    ];
                }
                break;

            case 'WorkUnitController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'boolean|nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'name'        => 'required|unique:work_units,name,NULL,id,deleted_at,NULL|string|max:100',
                        'code'        => 'required|unique:work_units,code,NULL,id,deleted_at,NULL|string|max:50',
                        'description' => 'nullable|string|max:500',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'name'        => ['required', 'max:100', new IsUniqueOtherRule('work_units', 'name', $params['own_id'])],
                        'code'        => ['required', 'max:50', new IsUniqueOtherRule('work_units', 'code', $params['own_id'])],
                        'description' => 'nullable|string|max:500',
                        'is_active'   => 'nullable|boolean',
                    ];
                }
                break;

            case 'QualificationController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'name'        => 'required|unique:qualifications,name,NULL,id,deleted_at,NULL|string|max:100',
                        'description' => 'nullable|string|max:500',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'name'        => ['required', 'max:100', new IsUniqueOtherRule('qualifications', 'name', $params['own_id'])],
                        'description' => 'nullable|string|max:500',
                        'is_active'   => 'nullable|boolean',
                    ];
                }
                break;

            case 'EducationLevelController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'name' => 'required|unique:education_levels,name,NULL,id,deleted_at,NULL|string|max:100',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'name'      => ['required', 'max:100', new IsUniqueOtherRule('education_levels', 'name', $params['own_id'])],
                        'is_active' => 'nullable|boolean',
                    ];
                }
                break;

            case 'MajorController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'boolean|nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'name' => 'required|unique:majors,name,NULL,id,deleted_at,NULL|string|max:100',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'name'      => ['required', 'max:100', new IsUniqueOtherRule('majors', 'name', $params['own_id'])],
                        'is_active' => 'nullable|boolean',
                    ];
                }
                break;

            case 'JobTypeController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'name' => 'required|unique:job_types,name,NULL,id,deleted_at,NULL|string|max:100',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'name'      => ['required', 'max:100', new IsUniqueOtherRule('job_types', 'name', $params['own_id'])],
                        'is_active' => 'nullable|boolean',
                    ];
                }
                break;

            case 'JobFieldController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'job_type_id' => 'required|integer|exists:job_types,id,deleted_at,NULL',
                        'name'        => 'required|unique:job_fields,name,NULL,id,deleted_at,NULL|string|max:100',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'job_type_id' => 'required|integer|exists:job_types,id,deleted_at,NULL',
                        'name'        => ['required', 'max:100', new IsUniqueOtherRule('job_fields', 'name', $params['own_id'])],
                        'is_active'   => 'nullable|boolean',
                    ];
                }
                break;

            case 'ClassificationController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'boolean|nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'job_type_id'  => 'required|integer|exists:job_types,id,deleted_at,NULL',
                        'job_field_id' => 'required|integer|exists:job_fields,id,deleted_at,NULL',
                        'name'         => 'required|unique:classifications,name,NULL,id,deleted_at,NULL|string|max:100',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'job_type_id'  => 'required|integer|exists:job_types,id,deleted_at,NULL',
                        'job_field_id' => 'required|integer|exists:job_fields,id,deleted_at,NULL',
                        'name'         => ['required', 'max:100', new IsUniqueOtherRule('classifications', 'name', $params['own_id'])],
                        'is_active'    => 'nullable|boolean',
                    ];
                }
                break;

            case 'JobSubFieldController':
                if ($method == 'index') {
                    return [
                        'page'         => 'integer|min:1|nullable',
                        'page_size'    => 'integer|min:1|nullable',
                        'all'          => 'nullable',
                        'job_field_id' => 'integer|nullable',
                        'job_type_id'  => 'integer|nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'job_type_id'  => 'required|integer|exists:job_types,id,deleted_at,NULL',
                        'job_field_id' => 'required|integer|exists:job_fields,id,deleted_at,NULL',
                        'name'         => 'required|unique:job_sub_fields,name,NULL,id,deleted_at,NULL|string|max:255',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'job_type_id'  => 'required|integer|exists:job_types,id,deleted_at,NULL',
                        'job_field_id' => 'required|integer|exists:job_fields,id,deleted_at,NULL',
                        'name'         => ['required', 'max:255', new IsUniqueOtherRule('job_sub_fields', 'name', $params['own_id'])],
                        'is_active'    => 'nullable|boolean',
                    ];
                }
                break;

            case 'ProcurementStageController':
                $validProcessKeys = implode(',', ProcurementStageRegistry::keys());
                $validGatingModes = implode(',', ProcurementStageRegistry::gatingModeKeys());
                if ($method == 'index') {
                    return [
                        'page'               => 'integer|min:1|nullable',
                        'page_size'          => 'integer|min:1|nullable',
                        'all'                => 'nullable',
                        'search'             => 'string|nullable',
                        'filter'             => 'array|nullable',
                        'filter.name'        => 'string|nullable',
                        'filter.process_key' => 'string|nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'code'                  => 'nullable|unique:procurement_stages,code,NULL,id,deleted_at,NULL|string|max:80',
                        'name'                  => 'required|unique:procurement_stages,name,NULL,id,deleted_at,NULL|string|max:150',
                        'process_key'           => 'required|string|in:'.$validProcessKeys,
                        'default_duration_days' => 'nullable|integer|min:1|max:3650',
                        'default_day_type'      => 'nullable|in:calendar,working_day',
                        'default_requires_file' => 'nullable|boolean',
                        'default_is_public'     => 'nullable|boolean',
                        'default_gating_mode'   => 'nullable|string|in:'.$validGatingModes,
                        'description'           => 'nullable|string|max:500',
                        'is_active'             => 'nullable|boolean',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'code'                  => ['nullable', 'string', 'max:80', new IsUniqueOtherRule('procurement_stages', 'code', $params['own_id'])],
                        'name'                  => ['required', 'string', 'max:150', new IsUniqueOtherRule('procurement_stages', 'name', $params['own_id'])],
                        'process_key'           => 'required|string|in:'.$validProcessKeys,
                        'default_duration_days' => 'nullable|integer|min:1|max:3650',
                        'default_day_type'      => 'nullable|in:calendar,working_day',
                        'default_requires_file' => 'nullable|boolean',
                        'default_is_public'     => 'nullable|boolean',
                        'default_gating_mode'   => 'nullable|string|in:'.$validGatingModes,
                        'description'           => 'nullable|string|max:500',
                        'is_active'             => 'nullable|boolean',
                    ];
                }
                break;

            case 'ProcurementMethodController':
                $validMethodGatingModes = implode(',', ProcurementStageRegistry::gatingModeKeys());
                if ($method == 'index') {
                    return [
                        'page'        => 'integer|min:1|nullable',
                        'page_size'   => 'integer|min:1|nullable',
                        'all'         => 'nullable',
                        'search'      => 'string|nullable',
                        'filter'      => 'array|nullable',
                        'filter.name' => 'string|nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'name'                          => 'required|unique:procurement_methods,name,NULL,id,deleted_at,NULL|string|max:100',
                        'description'                   => 'nullable|string|max:500',
                        'stages'                        => 'nullable|array',
                        'stages.*.procurement_stage_id' => 'required_with:stages|integer|exists:procurement_stages,id,deleted_at,NULL',
                        'stages.*.sequence'             => 'required_with:stages|integer|min:1',
                        'stages.*.name'                 => 'nullable|string|max:150',
                        'stages.*.duration_days'        => 'nullable|integer|min:1|max:3650',
                        'stages.*.day_type'             => 'nullable|in:calendar,working_day',
                        'stages.*.requires_file'        => 'nullable|boolean',
                        'stages.*.is_public'            => 'nullable|boolean',
                        'stages.*.gating_mode'          => 'nullable|string|in:'.$validMethodGatingModes,
                        'stages.*.description'          => 'nullable|string|max:500',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'name'                          => ['required', 'max:100', new IsUniqueOtherRule('procurement_methods', 'name', $params['own_id'])],
                        'description'                   => 'nullable|string|max:500',
                        'is_active'                     => 'nullable|boolean',
                        'stages'                        => 'nullable|array',
                        'stages.*.procurement_stage_id' => 'required_with:stages|integer|exists:procurement_stages,id,deleted_at,NULL',
                        'stages.*.sequence'             => 'required_with:stages|integer|min:1',
                        'stages.*.name'                 => 'nullable|string|max:150',
                        'stages.*.duration_days'        => 'nullable|integer|min:1|max:3650',
                        'stages.*.day_type'             => 'nullable|in:calendar,working_day',
                        'stages.*.requires_file'        => 'nullable|boolean',
                        'stages.*.is_public'            => 'nullable|boolean',
                        'stages.*.gating_mode'          => 'nullable|string|in:'.$validMethodGatingModes,
                        'stages.*.description'          => 'nullable|string|max:500',
                    ];
                }
                break;

            case 'ProcurementMethodStageController':
                $validStageGatingModes = implode(',', ProcurementStageRegistry::gatingModeKeys());
                if ($method == 'store') {
                    return [
                        'procurement_stage_id' => 'required|integer|exists:procurement_stages,id,deleted_at,NULL',
                        'sequence'             => 'required|integer|min:1',
                        'name'                 => 'nullable|string|max:150',
                        'duration_days'        => 'nullable|integer|min:1|max:3650',
                        'day_type'             => 'nullable|in:calendar,working_day',
                        'requires_file'        => 'nullable|boolean',
                        'is_public'            => 'nullable|boolean',
                        'gating_mode'          => 'nullable|string|in:'.$validStageGatingModes,
                        'description'          => 'nullable|string|max:500',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'procurement_stage_id' => 'nullable|integer|exists:procurement_stages,id,deleted_at,NULL',
                        'sequence'             => 'nullable|integer|min:1',
                        'name'                 => 'nullable|string|max:150',
                        'duration_days'        => 'nullable|integer|min:1|max:3650',
                        'day_type'             => 'nullable|in:calendar,working_day',
                        'requires_file'        => 'nullable|boolean',
                        'is_public'            => 'nullable|boolean',
                        'gating_mode'          => 'nullable|string|in:'.$validStageGatingModes,
                        'description'          => 'nullable|string|max:500',
                        'is_active'            => 'nullable|boolean',
                    ];
                } elseif ($method == 'reorder') {
                    return [
                        'stage_ids'   => 'required|array|min:1',
                        'stage_ids.*' => 'required|integer',
                    ];
                } elseif ($method == 'previewSchedule') {
                    return [
                        'start_date' => 'required|date_format:Y-m-d',
                    ];
                }
                break;

            case 'ProcurementController':
                if ($method == 'index') {
                    return [
                        'page'        => 'integer|min:1|nullable',
                        'page_size'   => 'integer|min:1|nullable',
                        'all'         => 'nullable',
                        'search'      => 'string|nullable',
                        'filter'      => 'array|nullable',
                        'filter.name' => 'string|nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'job_number'            => 'required|unique:procurements,job_number,NULL,id,deleted_at,NULL|string|max:100',
                        'name'                  => 'required|string|max:255',
                        'budget_ceiling'        => 'required|numeric|min:0',
                        'estimated_price'       => 'required|numeric|min:0',
                        'planned_date'          => 'required|date_format:Y-m-d',
                        'job_type_id'           => 'required|integer|exists:job_types,id,deleted_at,NULL',
                        'qualification_id'      => 'required|integer|exists:qualifications,id,deleted_at,NULL',
                        'funding_source_id'     => 'required|integer|exists:funding_sources,id,deleted_at,NULL',
                        'budget_year'           => 'required|integer|min:1900|max:2100',
                        'project_location'      => 'required|string|max:255',
                        'latitude'              => 'nullable|numeric|between:-90,90',
                        'longitude'             => 'nullable|numeric|between:-180,180',
                        'procurement_method_id' => 'required|integer|exists:procurement_methods,id,deleted_at,NULL',
                        'announcement_location' => 'required|string|max:255',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'job_number'            => ['required', 'string', 'max:100', new IsUniqueOtherRule('procurements', 'job_number', $params['own_id'])],
                        'name'                  => 'required|string|max:255',
                        'budget_ceiling'        => 'required|numeric|min:0',
                        'estimated_price'       => 'required|numeric|min:0',
                        'planned_date'          => 'required|date_format:Y-m-d',
                        'job_type_id'           => 'required|integer|exists:job_types,id,deleted_at,NULL',
                        'qualification_id'      => 'required|integer|exists:qualifications,id,deleted_at,NULL',
                        'funding_source_id'     => 'required|integer|exists:funding_sources,id,deleted_at,NULL',
                        'budget_year'           => 'required|integer|min:1900|max:2100',
                        'project_location'      => 'required|string|max:255',
                        'latitude'              => 'nullable|numeric|between:-90,90',
                        'longitude'             => 'nullable|numeric|between:-180,180',
                        'procurement_method_id' => 'required|integer|exists:procurement_methods,id,deleted_at,NULL',
                        'announcement_location' => 'required|string|max:255',
                        'is_active'             => 'nullable|boolean',
                    ];
                } elseif ($method == 'cancel') {
                    return [
                        'reason'              => 'nullable|string|max:500',
                        'cancellation_reason' => 'nullable|string|max:500',
                    ];
                }
                break;

            case 'HolidayController':
                if ($method == 'index') {
                    return [
                        'page'         => 'integer|min:1|nullable',
                        'page_size'    => 'integer|min:1|nullable',
                        'all'          => 'nullable',
                        'year'         => 'nullable|integer|min:1900|max:2100',
                        'tahun'        => 'nullable|integer|min:1900|max:2100',
                        'holiday_date' => 'nullable|date_format:Y-m-d',
                    ];
                } elseif ($method == 'store' || $method == 'update') {
                    return [
                        'holiday_date' => 'required|date_format:Y-m-d',
                        'name'         => 'required|string|max:150',
                        'description'  => 'nullable|string|max:500',
                        'is_active'    => 'nullable|boolean',
                    ];
                }
                break;

            case 'ProcurementScheduleController':
                if ($method == 'generate') {
                    return [
                        'start_date'    => 'nullable|date_format:Y-m-d',
                        'from_sequence' => 'nullable|integer|min:1',
                        'start_time'    => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
                        'end_time'      => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
                        'save'          => 'nullable',
                    ];
                } elseif ($method == 'save') {
                    return [
                        'schedules'            => 'required|array|min:1',
                        'schedules.*.id'       => 'nullable|integer',
                        'schedules.*.sequence' => 'nullable|integer|min:1',
                        'schedules.*.start_at' => ['nullable', 'date', 'regex:/^\d{4}-\d{2}-\d{2} ([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
                        'schedules.*.end_at'   => ['nullable', 'date', 'regex:/^\d{4}-\d{2}-\d{2} ([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
                        'schedules.*.is_public' => 'nullable|boolean',
                    ];
                }
                break;

            case 'ProcurementJobSubFieldController':
                if ($method == 'store') {
                    return [
                        'job_sub_field_ids'   => 'present|array',
                        'job_sub_field_ids.*' => 'required|integer|exists:job_sub_fields,id,deleted_at,NULL,is_active,1',
                    ];
                }
                break;

            case 'ProcurementDocumentController':
                if ($method == 'store') {
                    return [
                        'name'      => 'required|string|max:255',
                        'file'      => 'required|file|extensions:pdf,doc,docx,xls,xlsx,ppt,pptx,csv,txt,jpg,jpeg,png,zip,rar,dwg|max:20480',
                        'is_public' => 'nullable|boolean',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'name'      => 'required|string|max:255',
                        'file'      => 'nullable|file|extensions:pdf,doc,docx,xls,xlsx,ppt,pptx,csv,txt,jpg,jpeg,png,zip,rar,dwg|max:20480',
                        'is_public' => 'nullable|boolean',
                    ];
                }
                break;

            case 'ProcurementChecklistFileController':
                if ($method == 'index') {
                    return [
                        'procurement_schedule_id' => 'nullable|integer',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'procurement_schedule_id' => 'required|integer',
                        'name'                    => 'required|string|max:255',
                        'max_size'                => 'required|integer|min:1|max:102400',
                        'file_types'              => 'required|array|min:1',
                        'file_types.*'            => 'required|string|in:pdf,doc,docx,xls,xlsx,ppt,pptx,csv,txt,jpg,jpeg,png,zip,rar,dwg,PDF,DOC,DOCX,XLS,XLSX,PPT,PPTX,CSV,TXT,JPG,JPEG,PNG,ZIP,RAR,DWG',
                        'is_required'             => 'nullable|boolean',
                        'description'             => 'nullable|string|max:1000',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'procurement_schedule_id' => 'nullable|integer',
                        'name'                    => 'required|string|max:255',
                        'max_size'                => 'required|integer|min:1|max:102400',
                        'file_types'              => 'required|array|min:1',
                        'file_types.*'            => 'required|string|in:pdf,doc,docx,xls,xlsx,ppt,pptx,csv,txt,jpg,jpeg,png,zip,rar,dwg,PDF,DOC,DOCX,XLS,XLSX,PPT,PPTX,CSV,TXT,JPG,JPEG,PNG,ZIP,RAR,DWG',
                        'is_required'             => 'nullable|boolean',
                        'description'             => 'nullable|string|max:1000',
                    ];
                }
                break;

            case 'UnitController':
                if ($method == 'index') {
                    return [
                        'page'        => 'integer|min:1|nullable',
                        'page_size'   => 'integer|min:1|nullable',
                        'all'         => 'nullable',
                        'search'      => 'string|nullable',
                        'filter'      => 'array|nullable',
                        'filter.name' => 'string|nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'name' => 'required|unique:units,name,NULL,id,deleted_at,NULL|string|max:100',
                        'code' => 'nullable|string|max:50',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'name'      => ['required', 'max:100', new IsUniqueOtherRule('units', 'name', $params['own_id'])],
                        'code'      => 'nullable|string|max:50',
                        'is_active' => 'nullable|boolean',
                    ];
                }
                break;

            case 'ProcurementHpsController':
                if ($method == 'store' || $method == 'update') {
                    return [
                        'name'       => 'required|string|max:255',
                        'unit_id'    => 'required|integer|exists:units,id,deleted_at,NULL,is_active,1',
                        'quantity'   => 'required|integer|min:1',
                        'unit_price' => 'required|numeric|min:0',
                        'use_tax'    => 'nullable|boolean',
                    ];
                }
                break;

            case 'PasswordActivateController':
                if ($method == "activateAccount") {
                    return [
                        'email' => 'required',
                        'token' => 'required',
                        'password' => 'required|min:6',

                    ];
                } else if ($method == "verifyEmail") {
                    return [
                        'email' => 'required',
                        'token' => 'required',
                    ];
                }
                break;

            case 'ProvinceController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'name' => 'required|unique:provinces,name,NULL,id,deleted_at,NULL|string|max:150',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'name'      => ['required', 'string', 'max:150', new IsUniqueOtherRule('provinces', 'name', $params['own_id'])],
                        'is_active' => 'nullable|boolean',
                    ];
                }
                break;

            case 'CityController':
                if ($method == 'index') {
                    return [
                        'page'        => 'integer|min:1|nullable',
                        'page_size'   => 'integer|min:1|nullable',
                        'all'         => 'nullable',
                        'province_id' => 'integer|nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'province_id' => 'required|integer|exists:provinces,id,deleted_at,NULL',
                        'name'        => 'required|unique:cities,name,NULL,id,deleted_at,NULL|string|max:150',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'province_id' => 'required|integer|exists:provinces,id,deleted_at,NULL',
                        'name'        => ['required', 'string', 'max:150', new IsUniqueOtherRule('cities', 'name', $params['own_id'])],
                        'is_active'   => 'nullable|boolean',
                    ];
                }
                break;

            case 'VendorController':
                if ($method == 'index' || $method == 'indexUsers') {
                    return [
                        'page'        => 'integer|min:1|nullable',
                        'page_size'   => 'integer|min:1|nullable',
                        'all'         => 'nullable',
                        'province_id' => 'integer|nullable',
                        'city_id'     => 'integer|nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'npwp'                => 'required|unique:vendors,npwp,NULL,id,deleted_at,NULL|string|max:50',
                        'company_name'        => 'required|string|max:255',
                        'phone'               => 'nullable|string|max:50',
                        'pic'                 => 'required|string|max:150',
                        'email'               => 'required|unique:vendors,email,NULL,id,deleted_at,NULL|string|email|max:150',
                        'address'             => 'nullable|string|max:1000',
                        'province_id'         => 'nullable|integer|exists:provinces,id,deleted_at,NULL',
                        'city_id'             => 'nullable|integer|exists:cities,id,deleted_at,NULL',
                        'is_active'           => 'nullable|boolean',
                        'create_initial_user' => 'nullable|boolean',
                        'user_name'           => 'nullable|string|max:150',
                        'user_email'          => 'nullable|unique:vendor_users,email,NULL,id,deleted_at,NULL|string|email|max:150',
                        'username'            => 'nullable|unique:vendor_users,username,NULL,id,deleted_at,NULL|string|max:100',
                        'user_phone'          => 'nullable|string|max:50',
                        'password'            => 'nullable|string|min:6',
                        'callback_url'        => 'nullable|string|max:255',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'npwp'         => ['required', 'string', 'max:50', new IsUniqueOtherRule('vendors', 'npwp', $params['own_id'])],
                        'company_name' => 'required|string|max:255',
                        'phone'        => 'nullable|string|max:50',
                        'pic'          => 'required|string|max:150',
                        'email'        => ['required', 'string', 'email', 'max:150', new IsUniqueOtherRule('vendors', 'email', $params['own_id'])],
                        'address'      => 'nullable|string|max:1000',
                        'province_id'  => 'nullable|integer|exists:provinces,id,deleted_at,NULL',
                        'city_id'      => 'nullable|integer|exists:cities,id,deleted_at,NULL',
                        'is_active'    => 'nullable|boolean',
                    ];
                } elseif ($method == 'storeUser') {
                    return [
                        'name'         => 'required|string|max:150',
                        'username'     => 'nullable|unique:vendor_users,username,NULL,id,deleted_at,NULL|string|max:100',
                        'email'        => 'required|unique:vendor_users,email,NULL,id,deleted_at,NULL|string|email|max:150',
                        'phone'        => 'nullable|string|max:50',
                        'password'     => 'nullable|string|min:6',
                        'is_active'    => 'nullable|boolean',
                        'callback_url' => 'nullable|string|max:255',
                    ];
                } elseif ($method == 'updateUser') {
                    return [
                        'name'      => 'required|string|max:150',
                        'username'  => ['nullable', 'string', 'max:100', new IsUniqueOtherRule('vendor_users', 'username', $params['own_id'])],
                        'email'     => ['required', 'string', 'email', 'max:150', new IsUniqueOtherRule('vendor_users', 'email', $params['own_id'])],
                        'phone'     => 'nullable|string|max:50',
                        'password'  => 'nullable|string|min:6',
                        'is_active' => 'nullable|boolean',
                    ];
                }
                break;

            case 'VendorOwnerController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'name'        => 'required|string|max:150',
                        'ktp_number'  => 'required|string|max:50',
                        'npwp_number' => 'required|string|max:50',
                        'address'     => 'required|string|max:1000',
                        'percentage'  => 'required|numeric|min:0|max:100',
                        'photo'       => 'required|file|mimes:jpeg,jpg,png|max:5120',
                        'npwp'        => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'ktp'         => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'name'        => 'required|string|max:150',
                        'ktp_number'  => 'required|string|max:50',
                        'npwp_number' => 'required|string|max:50',
                        'address'     => 'required|string|max:1000',
                        'percentage'  => 'required|numeric|min:0|max:100',
                        'photo'       => 'nullable|file|mimes:jpeg,jpg,png|max:5120',
                        'npwp'        => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'ktp'         => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                }
                break;

            case 'VendorCommissionerController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'name'        => 'required|string|max:150',
                        'npwp_number' => 'required|string|max:50',
                        'position'    => 'required|string|max:150',
                        'photo'       => 'required|file|mimes:jpeg,jpg,png|max:5120',
                        'npwp'        => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'ktp'         => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'name'        => 'required|string|max:150',
                        'npwp_number' => 'required|string|max:50',
                        'position'    => 'required|string|max:150',
                        'photo'       => 'nullable|file|mimes:jpeg,jpg,png|max:5120',
                        'npwp'        => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'ktp'         => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                }
                break;

            case 'VendorDirectorController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'name'        => 'required|string|max:150',
                        'ktp_number'  => 'required|string|max:50',
                        'npwp_number' => 'required|string|max:50',
                        'position'    => 'required|string|max:150',
                        'is_pic'      => 'nullable|boolean',
                        'photo'       => 'required|file|mimes:jpeg,jpg,png|max:5120',
                        'npwp'        => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'ktp'         => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'name'        => 'required|string|max:150',
                        'ktp_number'  => 'required|string|max:50',
                        'npwp_number' => 'required|string|max:50',
                        'position'    => 'required|string|max:150',
                        'is_pic'      => 'nullable|boolean',
                        'photo'       => 'nullable|file|mimes:jpeg,jpg,png|max:5120',
                        'npwp'        => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'ktp'         => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                }
                break;

            case 'VendorExpertController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'name'               => 'required|string|max:150',
                        'birth_place'        => 'required|string|max:150',
                        'birth_date'         => 'required|date_format:Y-m-d',
                        'position'           => 'required|string|max:150',
                        'npwp_number'        => 'required|string|max:50',
                        'ktp_number'         => 'required|string|max:50',
                        'address'            => 'required|string|max:1000',
                        'education_level_id' => 'required|integer|exists:education_levels,id,deleted_at,NULL',
                        'major'              => 'required|string|max:150',
                        'diploma_number'     => 'required|string|max:100',
                        'experience_years'   => 'required|integer|min:0|max:100',
                        'photo'              => 'required|file|mimes:jpeg,jpg,png|max:5120',
                        'diploma'            => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'certificate'        => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'name'               => 'required|string|max:150',
                        'birth_place'        => 'required|string|max:150',
                        'birth_date'         => 'required|date_format:Y-m-d',
                        'position'           => 'required|string|max:150',
                        'npwp_number'        => 'required|string|max:50',
                        'ktp_number'         => 'required|string|max:50',
                        'address'            => 'required|string|max:1000',
                        'education_level_id' => 'required|integer|exists:education_levels,id,deleted_at,NULL',
                        'major'              => 'required|string|max:150',
                        'diploma_number'     => 'required|string|max:100',
                        'experience_years'   => 'required|integer|min:0|max:100',
                        'photo'              => 'nullable|file|mimes:jpeg,jpg,png|max:5120',
                        'diploma'            => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'certificate'        => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                }
                break;

            case 'VendorFinancialController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store' || $method == 'update') {
                    return [
                        'report_date'            => 'required|date_format:Y-m-d',
                        'fixed_assets'           => 'required|numeric|min:0',
                        'current_assets'         => 'required|numeric|min:0',
                        'other_assets'           => 'required|numeric|min:0',
                        'long_term_liabilities'  => 'required|numeric|min:0',
                        'short_term_liabilities' => 'required|numeric|min:0',
                        'capital'                => 'required|numeric|min:0',
                        'net_worth'              => 'required|numeric',
                    ];
                }
                break;

            case 'VendorTaxController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'report_date'    => 'required|date_format:Y-m-d',
                        'tax_id'         => 'required|integer|exists:taxes,id,deleted_at,NULL',
                        'receipt_number' => 'required|string|max:100',
                        'receipt_file'   => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'report_date'    => 'required|date_format:Y-m-d',
                        'tax_id'         => 'required|integer|exists:taxes,id,deleted_at,NULL',
                        'receipt_number' => 'required|string|max:100',
                        'receipt_file'   => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                }
                break;

            case 'VendorLegalController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'establishment_date'        => 'required|date_format:Y-m-d',
                        'establishment_deed_number' => 'required|string|max:100',
                        'establishment_notary'      => 'required|string|max:150',
                        'establishment_deed_file'   => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'amendment_date'            => 'nullable|date_format:Y-m-d',
                        'amendment_deed_number'     => 'nullable|string|max:100',
                        'amendment_notary'          => 'nullable|string|max:150',
                        'amendment_deed_file'       => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'establishment_date'        => 'required|date_format:Y-m-d',
                        'establishment_deed_number' => 'required|string|max:100',
                        'establishment_notary'      => 'required|string|max:150',
                        'establishment_deed_file'   => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'amendment_date'            => 'nullable|date_format:Y-m-d',
                        'amendment_deed_number'     => 'nullable|string|max:100',
                        'amendment_notary'          => 'nullable|string|max:150',
                        'amendment_deed_file'       => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                }
                break;

            case 'VendorLicenseController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'license_type'   => 'required|string|in:SIUP,SIUJK,SBU',
                        'license_number' => 'required|string|max:100',
                        'issued_date'    => 'required|date_format:Y-m-d',
                        'expired_date'   => 'required|date_format:Y-m-d|after_or_equal:issued_date',
                        'issuing_agency' => 'required|string|max:150',
                        'file'           => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'license_type'   => 'required|string|in:SIUP,SIUJK,SBU',
                        'license_number' => 'required|string|max:100',
                        'issued_date'    => 'required|date_format:Y-m-d',
                        'expired_date'   => 'required|date_format:Y-m-d|after_or_equal:issued_date',
                        'issuing_agency' => 'required|string|max:150',
                        'file'           => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                }
                break;

            case 'VendorEquipmentController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'equipment_type'   => 'required|string|max:150',
                        'brand'            => 'required|string|max:150',
                        'quantity'         => 'required|integer|min:1',
                        'capacity'         => 'required|string|max:100',
                        'manufacture_year' => 'required|integer|min:1900|max:2100',
                        'condition'        => 'required|string|in:Baik,Rusak Ringan,Rusak Berat',
                        'location'         => 'required|string|max:255',
                        'photo'            => 'required|file|mimes:jpeg,jpg,png|max:5120',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'equipment_type'   => 'required|string|max:150',
                        'brand'            => 'required|string|max:150',
                        'quantity'         => 'required|integer|min:1',
                        'capacity'         => 'required|string|max:100',
                        'manufacture_year' => 'required|integer|min:1900|max:2100',
                        'condition'        => 'required|string|in:Baik,Rusak Ringan,Rusak Berat',
                        'location'         => 'required|string|max:255',
                        'photo'            => 'nullable|file|mimes:jpeg,jpg,png|max:5120',
                    ];
                }
                break;

            case 'VendorExperienceController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'job_name'          => 'required|string|max:255',
                        'contract_number'   => 'required|string|max:100',
                        'contract_value'    => 'required|numeric|min:0',
                        'job_type_id'       => 'required|integer|exists:job_types,id,deleted_at,NULL',
                        'client_name'       => 'required|string|max:255',
                        'location'          => 'required|string|max:255',
                        'address'           => 'required|string|max:1000',
                        'contract_date'     => 'required|date_format:Y-m-d',
                        'contract_end_date' => 'required|date_format:Y-m-d|after_or_equal:contract_date',
                        'contract_file'     => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'handover_date'     => 'required|date_format:Y-m-d',
                        'handover_number'   => 'required|string|max:100',
                        'handover_file'     => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'job_name'          => 'required|string|max:255',
                        'contract_number'   => 'required|string|max:100',
                        'contract_value'    => 'required|numeric|min:0',
                        'job_type_id'       => 'required|integer|exists:job_types,id,deleted_at,NULL',
                        'client_name'       => 'required|string|max:255',
                        'location'          => 'required|string|max:255',
                        'address'           => 'required|string|max:1000',
                        'contract_date'     => 'required|date_format:Y-m-d',
                        'contract_end_date' => 'required|date_format:Y-m-d|after_or_equal:contract_date',
                        'contract_file'     => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'handover_date'     => 'required|date_format:Y-m-d',
                        'handover_number'   => 'required|string|max:100',
                        'handover_file'     => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                }
                break;

            case 'VendorAuthController':
                if ($method == 'register') {
                    return [
                        'npwp'         => 'required|unique:vendors,npwp,NULL,id,deleted_at,NULL|string|max:50',
                        'company_name' => 'required|string|max:255',
                        'phone'        => 'nullable|string|max:50',
                        'pic'          => 'required|string|max:150',
                        'email'        => 'required|unique:vendors,email,NULL,id,deleted_at,NULL|unique:vendor_users,email,NULL,id,deleted_at,NULL|string|email|max:150',
                        'address'      => 'nullable|string|max:1000',
                        'province_id'  => 'nullable|integer|exists:provinces,id,deleted_at,NULL',
                        'city_id'      => 'nullable|integer|exists:cities,id,deleted_at,NULL',
                        'name'         => 'nullable|string|max:150',
                        'username'     => 'nullable|unique:vendor_users,username,NULL,id,deleted_at,NULL|string|max:100',
                        'user_email'   => 'nullable|unique:vendor_users,email,NULL,id,deleted_at,NULL|string|email|max:150',
                        'user_phone'   => 'nullable|string|max:50',
                        'password'     => 'required|string|min:6',
                        'callback_url' => 'nullable|string|max:255',
                    ];
                } elseif ($method == 'verify') {
                    return [
                        'token' => 'required|string',
                        'email' => 'nullable|email',
                    ];
                } elseif ($method == 'resendVerification') {
                    return [
                        'email'        => 'required|email',
                        'callback_url' => 'nullable|string|max:255',
                    ];
                } elseif ($method == 'sendForgotPasswordLink') {
                    return [
                        'email' => 'required|email',
                    ];
                } elseif ($method == 'updateForgotPassword') {
                    return [
                        'email'    => 'required',
                        'token'    => 'required',
                        'password' => 'required|min:6',
                    ];
                }
                break;

            case 'VendorProfileController':
                if ($method == 'updateProfile') {
                    return [
                        'name'         => 'required|string|max:150',
                        'username'     => ['nullable', 'string', 'max:100', new IsUniqueOtherRule('vendor_users', 'username', $params['own_id'])],
                        'email'        => ['required', 'string', 'email', 'max:150', new IsUniqueOtherRule('vendor_users', 'email', $params['own_id'])],
                        'phone'        => 'nullable|string|max:50',
                        'photo'        => 'nullable|mimes:jpeg,jpg,png,gif',
                        'callback_url' => 'nullable|string|max:255',
                    ];
                } elseif ($method == 'updatePassword') {
                    return [
                        'old_password' => 'required',
                        'new_password' => 'required|min:6',
                    ];
                } elseif ($method == 'updateCompany') {
                    return [
                        'npwp'         => ['required', 'string', 'max:50', new IsUniqueOtherRule('vendors', 'npwp', $params['own_id'])],
                        'company_name' => 'required|string|max:255',
                        'phone'        => 'nullable|string|max:50',
                        'pic'          => 'required|string|max:150',
                        'email'        => ['required', 'string', 'email', 'max:150', new IsUniqueOtherRule('vendors', 'email', $params['own_id'])],
                        'address'      => 'nullable|string|max:1000',
                        'province_id'  => 'nullable|integer|exists:provinces,id,deleted_at,NULL',
                        'city_id'      => 'nullable|integer|exists:cities,id,deleted_at,NULL',
                    ];
                } elseif ($method == 'indexUsers') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'storeUser') {
                    return [
                        'name'         => 'required|string|max:150',
                        'username'     => 'nullable|unique:vendor_users,username,NULL,id,deleted_at,NULL|string|max:100',
                        'email'        => 'required|unique:vendor_users,email,NULL,id,deleted_at,NULL|string|email|max:150',
                        'phone'        => 'nullable|string|max:50',
                        'password'     => 'nullable|string|min:6',
                        'is_active'    => 'nullable|boolean',
                        'callback_url' => 'nullable|string|max:255',
                    ];
                } elseif ($method == 'updateUser') {
                    return [
                        'name'      => 'required|string|max:150',
                        'username'  => ['nullable', 'string', 'max:100', new IsUniqueOtherRule('vendor_users', 'username', $params['own_id'])],
                        'email'     => ['required', 'string', 'email', 'max:150', new IsUniqueOtherRule('vendor_users', 'email', $params['own_id'])],
                        'phone'     => 'nullable|string|max:50',
                        'password'  => 'nullable|string|min:6',
                        'is_active' => 'nullable|boolean',
                    ];
                }
                break;

            case 'VendorOwnerController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'name'        => 'required|string|max:150',
                        'ktp_number'  => 'required|string|max:50',
                        'npwp_number' => 'required|string|max:50',
                        'address'     => 'required|string|max:1000',
                        'percentage'  => 'required|numeric|min:0|max:100',
                        'photo'       => 'required|file|mimes:jpeg,jpg,png|max:5120',
                        'npwp'        => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'ktp'         => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'name'        => 'required|string|max:150',
                        'ktp_number'  => 'required|string|max:50',
                        'npwp_number' => 'required|string|max:50',
                        'address'     => 'required|string|max:1000',
                        'percentage'  => 'required|numeric|min:0|max:100',
                        'photo'       => 'nullable|file|mimes:jpeg,jpg,png|max:5120',
                        'npwp'        => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'ktp'         => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                }
                break;

            case 'VendorCommissionerController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'name'        => 'required|string|max:150',
                        'npwp_number' => 'required|string|max:50',
                        'position'    => 'required|string|max:150',
                        'photo'       => 'required|file|mimes:jpeg,jpg,png|max:5120',
                        'npwp'        => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'ktp'         => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'name'        => 'required|string|max:150',
                        'npwp_number' => 'required|string|max:50',
                        'position'    => 'required|string|max:150',
                        'photo'       => 'nullable|file|mimes:jpeg,jpg,png|max:5120',
                        'npwp'        => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'ktp'         => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                }
                break;

            case 'VendorDirectorController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'name'        => 'required|string|max:150',
                        'ktp_number'  => 'required|string|max:50',
                        'npwp_number' => 'required|string|max:50',
                        'position'    => 'required|string|max:150',
                        'is_pic'      => 'nullable|boolean',
                        'photo'       => 'required|file|mimes:jpeg,jpg,png|max:5120',
                        'npwp'        => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'ktp'         => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'name'        => 'required|string|max:150',
                        'ktp_number'  => 'required|string|max:50',
                        'npwp_number' => 'required|string|max:50',
                        'position'    => 'required|string|max:150',
                        'is_pic'      => 'nullable|boolean',
                        'photo'       => 'nullable|file|mimes:jpeg,jpg,png|max:5120',
                        'npwp'        => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'ktp'         => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                }
                break;

            case 'VendorExpertController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'name'               => 'required|string|max:150',
                        'birth_place'        => 'required|string|max:150',
                        'birth_date'         => 'required|date_format:Y-m-d',
                        'position'           => 'required|string|max:150',
                        'npwp_number'        => 'required|string|max:50',
                        'ktp_number'         => 'required|string|max:50',
                        'address'            => 'required|string|max:1000',
                        'education_level_id' => 'required|integer|exists:education_levels,id,deleted_at,NULL',
                        'major'              => 'required|string|max:150',
                        'diploma_number'     => 'required|string|max:100',
                        'experience_years'   => 'required|integer|min:0|max:100',
                        'photo'              => 'required|file|mimes:jpeg,jpg,png|max:5120',
                        'diploma'            => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'certificate'        => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'name'               => 'required|string|max:150',
                        'birth_place'        => 'required|string|max:150',
                        'birth_date'         => 'required|date_format:Y-m-d',
                        'position'           => 'required|string|max:150',
                        'npwp_number'        => 'required|string|max:50',
                        'ktp_number'         => 'required|string|max:50',
                        'address'            => 'required|string|max:1000',
                        'education_level_id' => 'required|integer|exists:education_levels,id,deleted_at,NULL',
                        'major'              => 'required|string|max:150',
                        'diploma_number'     => 'required|string|max:100',
                        'experience_years'   => 'required|integer|min:0|max:100',
                        'photo'              => 'nullable|file|mimes:jpeg,jpg,png|max:5120',
                        'diploma'            => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'certificate'        => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                }
                break;

            case 'VendorFinancialController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store' || $method == 'update') {
                    return [
                        'report_date'            => 'required|date_format:Y-m-d',
                        'fixed_assets'           => 'required|numeric|min:0',
                        'current_assets'         => 'required|numeric|min:0',
                        'other_assets'           => 'required|numeric|min:0',
                        'long_term_liabilities'  => 'required|numeric|min:0',
                        'short_term_liabilities' => 'required|numeric|min:0',
                        'capital'                => 'required|numeric|min:0',
                        'net_worth'              => 'required|numeric',
                    ];
                }
                break;

            case 'VendorTaxController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'report_date'    => 'required|date_format:Y-m-d',
                        'tax_id'         => 'required|integer|exists:taxes,id,deleted_at,NULL',
                        'receipt_number' => 'required|string|max:100',
                        'receipt_file'   => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'report_date'    => 'required|date_format:Y-m-d',
                        'tax_id'         => 'required|integer|exists:taxes,id,deleted_at,NULL',
                        'receipt_number' => 'required|string|max:100',
                        'receipt_file'   => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                }
                break;

            case 'VendorLegalController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'establishment_date'        => 'required|date_format:Y-m-d',
                        'establishment_deed_number' => 'required|string|max:100',
                        'establishment_notary'      => 'required|string|max:150',
                        'establishment_deed_file'   => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'amendment_date'            => 'nullable|date_format:Y-m-d',
                        'amendment_deed_number'     => 'nullable|string|max:100',
                        'amendment_notary'          => 'nullable|string|max:150',
                        'amendment_deed_file'       => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'establishment_date'        => 'required|date_format:Y-m-d',
                        'establishment_deed_number' => 'required|string|max:100',
                        'establishment_notary'      => 'required|string|max:150',
                        'establishment_deed_file'   => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'amendment_date'            => 'nullable|date_format:Y-m-d',
                        'amendment_deed_number'     => 'nullable|string|max:100',
                        'amendment_notary'          => 'nullable|string|max:150',
                        'amendment_deed_file'       => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                }
                break;

            case 'VendorLicenseController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'license_type'   => 'required|string|in:SIUP,SIUJK,SBU',
                        'license_number' => 'required|string|max:100',
                        'issued_date'    => 'required|date_format:Y-m-d',
                        'expired_date'   => 'required|date_format:Y-m-d|after_or_equal:issued_date',
                        'issuing_agency' => 'required|string|max:150',
                        'file'           => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'license_type'   => 'required|string|in:SIUP,SIUJK,SBU',
                        'license_number' => 'required|string|max:100',
                        'issued_date'    => 'required|date_format:Y-m-d',
                        'expired_date'   => 'required|date_format:Y-m-d|after_or_equal:issued_date',
                        'issuing_agency' => 'required|string|max:150',
                        'file'           => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                }
                break;

            case 'VendorEquipmentController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'equipment_type'   => 'required|string|max:150',
                        'brand'            => 'required|string|max:150',
                        'quantity'         => 'required|integer|min:1',
                        'capacity'         => 'required|string|max:100',
                        'manufacture_year' => 'required|integer|min:1900|max:2100',
                        'condition'        => 'required|string|in:Baik,Rusak Ringan,Rusak Berat',
                        'location'         => 'required|string|max:255',
                        'photo'            => 'required|file|mimes:jpeg,jpg,png|max:5120',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'equipment_type'   => 'required|string|max:150',
                        'brand'            => 'required|string|max:150',
                        'quantity'         => 'required|integer|min:1',
                        'capacity'         => 'required|string|max:100',
                        'manufacture_year' => 'required|integer|min:1900|max:2100',
                        'condition'        => 'required|string|in:Baik,Rusak Ringan,Rusak Berat',
                        'location'         => 'required|string|max:255',
                        'photo'            => 'nullable|file|mimes:jpeg,jpg,png|max:5120',
                    ];
                }
                break;

            case 'VendorExperienceController':
                if ($method == 'index') {
                    return [
                        'page'      => 'integer|min:1|nullable',
                        'page_size' => 'integer|min:1|nullable',
                        'all'       => 'nullable',
                    ];
                } elseif ($method == 'store') {
                    return [
                        'job_name'          => 'required|string|max:255',
                        'contract_number'   => 'required|string|max:100',
                        'contract_value'    => 'required|numeric|min:0',
                        'job_type_id'       => 'required|integer|exists:job_types,id,deleted_at,NULL',
                        'client_name'       => 'required|string|max:255',
                        'location'          => 'required|string|max:255',
                        'address'           => 'required|string|max:1000',
                        'contract_date'     => 'required|date_format:Y-m-d',
                        'contract_end_date' => 'required|date_format:Y-m-d|after_or_equal:contract_date',
                        'contract_file'     => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'handover_date'     => 'required|date_format:Y-m-d',
                        'handover_number'   => 'required|string|max:100',
                        'handover_file'     => 'required|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                } elseif ($method == 'update') {
                    return [
                        'job_name'          => 'required|string|max:255',
                        'contract_number'   => 'required|string|max:100',
                        'contract_value'    => 'required|numeric|min:0',
                        'job_type_id'       => 'required|integer|exists:job_types,id,deleted_at,NULL',
                        'client_name'       => 'required|string|max:255',
                        'location'          => 'required|string|max:255',
                        'address'           => 'required|string|max:1000',
                        'contract_date'     => 'required|date_format:Y-m-d',
                        'contract_end_date' => 'required|date_format:Y-m-d|after_or_equal:contract_date',
                        'contract_file'     => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                        'handover_date'     => 'required|date_format:Y-m-d',
                        'handover_number'   => 'required|string|max:100',
                        'handover_file'     => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:5120',
                    ];
                }
                break;
        }
    }
}
