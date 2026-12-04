<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PasswordForgotController;
use App\Http\Controllers\PasswordActivateController;
use App\Http\Controllers\FundingSourceController;
use App\Http\Controllers\TaxController;
use App\Http\Controllers\BusinessTypeController;
use App\Http\Controllers\WorkUnitController;
use App\Http\Controllers\QualificationController;
use App\Http\Controllers\EducationLevelController;
use App\Http\Controllers\MajorController;
use App\Http\Controllers\JobTypeController;
use App\Http\Controllers\JobFieldController;
use App\Http\Controllers\ClassificationController;
use App\Http\Controllers\JobSubFieldController;
use App\Http\Controllers\ProcurementMethodController;
use App\Http\Controllers\ProcurementMethodStageController;
use App\Http\Controllers\ProcurementStageController;
use App\Http\Controllers\ProcurementController;
use App\Http\Controllers\ProcurementScheduleController;
use App\Http\Controllers\ProcurementJobSubFieldController;
use App\Http\Controllers\ProcurementDocumentController;
use App\Http\Controllers\ProcurementChecklistFileController;
use App\Http\Controllers\ProcurementHpsController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\ProvinceController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\VendorCommissionerController;
use App\Http\Controllers\VendorDirectorController;
use App\Http\Controllers\VendorEquipmentController;
use App\Http\Controllers\VendorExperienceController;
use App\Http\Controllers\VendorExpertController;
use App\Http\Controllers\VendorLegalController;
use App\Http\Controllers\VendorLicenseController;
use App\Http\Controllers\VendorOwnerController;
use App\Http\Controllers\VendorTaxController;

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']); // Login account
    Route::get('/me', [AuthController::class, 'me']); // Get Profile
    Route::post('/activate', [PasswordActivateController::class, 'activateAccount']); // Get Profile
    Route::post('/activate/check_token', [PasswordActivateController::class, 'checkToken']);
    Route::get('/logout', [UserController::class, 'logout'])->middleware('auth:api'); // Logout account

    Route::post('/verify-email', [PasswordActivateController::class, 'verifyEmail']);

    Route::group(['prefix' => 'forgot_password'], function () {
        Route::post('/send', [PasswordForgotController::class, 'sendLink']);
        Route::post('/check_token', [PasswordForgotController::class, 'checkToken']);
        Route::post('/update_password', [PasswordForgotController::class, 'updatePassword']);
    });
});


Route::middleware(['throttle:600,1'])->prefix('public')->group(function () {
    Route::get('/procurement/{id}/schedule', [ProcurementScheduleController::class, 'publicShow']);
    Route::get('/procurement/{id}/document', [ProcurementDocumentController::class, 'publicIndex']);
    Route::get('/procurement/{id}/document/download-all', [ProcurementDocumentController::class, 'publicDownloadAll']);
    Route::get('/procurement/{id}/document/{documentId}/download', [ProcurementDocumentController::class, 'publicDownload']);
});

Route::middleware(['auth:api', 'throttle:600,1'])->group(function () {

    Route::prefix('permission')->group(function () {
        Route::get('/', [PermissionController::class, 'index'])->middleware('permission:permission_read'); // List permission
        Route::get('/group', [PermissionController::class, 'group'])->middleware('permission:permission_read'); // List group permission
        Route::get('/{id}', [PermissionController::class, 'show'])->middleware('permission:permission_read'); // Show permission by id

    });

    Route::prefix('role')->group(function () {
        Route::get('/', [RoleController::class, 'index'])->middleware('permission:role_read'); // List role
        Route::get('/{id}', [RoleController::class, 'show'])->middleware('permission:role_read'); // Show role by id
        Route::post('/', [RoleController::class, 'store'])->middleware('permission:role_create'); // Add new role
        Route::post('/{id}', [RoleController::class, 'update'])->middleware('permission:role_update'); // Update role by id
        Route::delete('/{id}', [RoleController::class, 'destroy'])->middleware('permission:role_delete'); // Delete role by id

    });

    Route::prefix('user')->group(function () {
        Route::get('/{user}/resend-activation', [UserController::class, 'resendActivation']); // Show user by id
        Route::get('/', [UserController::class, 'index'])->middleware('permission:user_read'); // List of user
        Route::post('/', [UserController::class, 'store'])->middleware('permission:user_create'); // List of user
        Route::post('/{id}', [UserController::class, 'update'])->middleware('permission:user_update'); // Update of user
        Route::get('/{id}', [UserController::class, 'show'])->middleware('permission:user_read'); // Show user by id
        Route::delete('/{id}', [UserController::class, 'destroy'])->middleware('permission:user_delete'); // Delete user by id

    });

    Route::prefix('funding-source')->group(function () {
        Route::get('/', [FundingSourceController::class, 'index'])->middleware('permission:funding_source_read');
        Route::get('/{id}', [FundingSourceController::class, 'show'])->middleware('permission:funding_source_read');
        Route::post('/', [FundingSourceController::class, 'store'])->middleware('permission:funding_source_create');
        Route::post('/{id}', [FundingSourceController::class, 'update'])->middleware('permission:funding_source_update');
        Route::delete('/{id}', [FundingSourceController::class, 'destroy'])->middleware('permission:funding_source_delete');
    });

    Route::prefix('tax')->group(function () {
        Route::get('/', [TaxController::class, 'index'])->middleware('permission:tax_read');
        Route::get('/{id}', [TaxController::class, 'show'])->middleware('permission:tax_read');
        Route::post('/', [TaxController::class, 'store'])->middleware('permission:tax_create');
        Route::post('/{id}', [TaxController::class, 'update'])->middleware('permission:tax_update');
        Route::delete('/{id}', [TaxController::class, 'destroy'])->middleware('permission:tax_delete');
    });

    Route::prefix('business-type')->group(function () {
        Route::get('/', [BusinessTypeController::class, 'index'])->middleware('permission:business_type_read');
        Route::get('/{id}', [BusinessTypeController::class, 'show'])->middleware('permission:business_type_read');
        Route::post('/', [BusinessTypeController::class, 'store'])->middleware('permission:business_type_create');
        Route::post('/{id}', [BusinessTypeController::class, 'update'])->middleware('permission:business_type_update');
        Route::delete('/{id}', [BusinessTypeController::class, 'destroy'])->middleware('permission:business_type_delete');
    });

    Route::prefix('work-unit')->group(function () {
        Route::get('/', [WorkUnitController::class, 'index'])->middleware('permission:work_unit_read');
        Route::get('/{id}', [WorkUnitController::class, 'show'])->middleware('permission:work_unit_read');
        Route::post('/', [WorkUnitController::class, 'store'])->middleware('permission:work_unit_create');
        Route::post('/{id}', [WorkUnitController::class, 'update'])->middleware('permission:work_unit_update');
        Route::delete('/{id}', [WorkUnitController::class, 'destroy'])->middleware('permission:work_unit_delete');
    });

    Route::prefix('qualification')->group(function () {
        Route::get('/', [QualificationController::class, 'index'])->middleware('permission:qualification_read');
        Route::get('/{id}', [QualificationController::class, 'show'])->middleware('permission:qualification_read');
        Route::post('/', [QualificationController::class, 'store'])->middleware('permission:qualification_create');
        Route::post('/{id}', [QualificationController::class, 'update'])->middleware('permission:qualification_update');
        Route::delete('/{id}', [QualificationController::class, 'destroy'])->middleware('permission:qualification_delete');
    });

    Route::prefix('education-level')->group(function () {
        Route::get('/', [EducationLevelController::class, 'index'])->middleware('permission:education_level_read');
        Route::get('/{id}', [EducationLevelController::class, 'show'])->middleware('permission:education_level_read');
        Route::post('/', [EducationLevelController::class, 'store'])->middleware('permission:education_level_create');
        Route::post('/{id}', [EducationLevelController::class, 'update'])->middleware('permission:education_level_update');
        Route::delete('/{id}', [EducationLevelController::class, 'destroy'])->middleware('permission:education_level_delete');
    });

    Route::prefix('major')->group(function () {
        Route::get('/', [MajorController::class, 'index'])->middleware('permission:major_read');
        Route::get('/{id}', [MajorController::class, 'show'])->middleware('permission:major_read');
        Route::post('/', [MajorController::class, 'store'])->middleware('permission:major_create');
        Route::post('/{id}', [MajorController::class, 'update'])->middleware('permission:major_update');
        Route::delete('/{id}', [MajorController::class, 'destroy'])->middleware('permission:major_delete');
    });

    Route::prefix('job-type')->group(function () {
        Route::get('/', [JobTypeController::class, 'index'])->middleware('permission:job_type_read');
        Route::get('/{id}', [JobTypeController::class, 'show'])->middleware('permission:job_type_read');
        Route::post('/', [JobTypeController::class, 'store'])->middleware('permission:job_type_create');
        Route::post('/{id}', [JobTypeController::class, 'update'])->middleware('permission:job_type_update');
        Route::delete('/{id}', [JobTypeController::class, 'destroy'])->middleware('permission:job_type_delete');
    });

    Route::prefix('job-field')->group(function () {
        Route::get('/', [JobFieldController::class, 'index'])->middleware('permission:job_field_read');
        Route::get('/{id}', [JobFieldController::class, 'show'])->middleware('permission:job_field_read');
        Route::post('/', [JobFieldController::class, 'store'])->middleware('permission:job_field_create');
        Route::post('/{id}', [JobFieldController::class, 'update'])->middleware('permission:job_field_update');
        Route::delete('/{id}', [JobFieldController::class, 'destroy'])->middleware('permission:job_field_delete');
    });

    Route::prefix('classification')->group(function () {
        Route::get('/', [ClassificationController::class, 'index'])->middleware('permission:classification_read');
        Route::get('/{id}', [ClassificationController::class, 'show'])->middleware('permission:classification_read');
        Route::post('/', [ClassificationController::class, 'store'])->middleware('permission:classification_create');
        Route::post('/{id}', [ClassificationController::class, 'update'])->middleware('permission:classification_update');
        Route::delete('/{id}', [ClassificationController::class, 'destroy'])->middleware('permission:classification_delete');
    });

    Route::prefix('job-sub-field')->group(function () {
        Route::get('/', [JobSubFieldController::class, 'index'])->middleware('permission:job_sub_field_read');
        Route::get('/{id}', [JobSubFieldController::class, 'show'])->middleware('permission:job_sub_field_read');
        Route::post('/', [JobSubFieldController::class, 'store'])->middleware('permission:job_sub_field_create');
        Route::post('/{id}', [JobSubFieldController::class, 'update'])->middleware('permission:job_sub_field_update');
        Route::delete('/{id}', [JobSubFieldController::class, 'destroy'])->middleware('permission:job_sub_field_delete');
    });

    Route::prefix('procurement-stage')->group(function () {
        Route::get('/registry', [ProcurementStageController::class, 'registry'])->middleware('permission:procurement_method_read');
        Route::get('/', [ProcurementStageController::class, 'index'])->middleware('permission:procurement_method_read');
        Route::get('/{id}', [ProcurementStageController::class, 'show'])->middleware('permission:procurement_method_read');
        Route::post('/', [ProcurementStageController::class, 'store'])->middleware('permission:procurement_method_create');
        Route::post('/{id}', [ProcurementStageController::class, 'update'])->middleware('permission:procurement_method_update');
        Route::delete('/{id}', [ProcurementStageController::class, 'destroy'])->middleware('permission:procurement_method_delete');
    });

    Route::prefix('procurement-method')->group(function () {
        Route::get('/', [ProcurementMethodController::class, 'index'])->middleware('permission:procurement_method_read');
        Route::get('/{id}', [ProcurementMethodController::class, 'show'])->middleware('permission:procurement_method_read');
        Route::post('/', [ProcurementMethodController::class, 'store'])->middleware('permission:procurement_method_create');
        Route::post('/{id}', [ProcurementMethodController::class, 'update'])->middleware('permission:procurement_method_update');
        Route::delete('/{id}', [ProcurementMethodController::class, 'destroy'])->middleware('permission:procurement_method_delete');

        Route::get('/{id}/stage', [ProcurementMethodStageController::class, 'index'])->middleware('permission:procurement_method_read');
        Route::post('/{id}/stage', [ProcurementMethodStageController::class, 'store'])->middleware('permission:procurement_method_create');
        // static segment before the dynamic one, otherwise "reorder" is read as a stage id
        Route::post('/{id}/stage/reorder', [ProcurementMethodStageController::class, 'reorder'])->middleware('permission:procurement_method_update');
        Route::post('/{id}/stage/{stageId}', [ProcurementMethodStageController::class, 'update'])->middleware('permission:procurement_method_update');
        Route::delete('/{id}/stage/{stageId}', [ProcurementMethodStageController::class, 'destroy'])->middleware('permission:procurement_method_delete');
        Route::post('/{id}/preview-schedule', [ProcurementMethodStageController::class, 'previewSchedule'])->middleware('permission:procurement_method_read');
    });

    Route::prefix('holiday')->group(function () {
        Route::get('/', [HolidayController::class, 'index'])->middleware('permission:holiday_read');
        Route::get('/{id}', [HolidayController::class, 'show'])->middleware('permission:holiday_read');
        Route::post('/', [HolidayController::class, 'store'])->middleware('permission:holiday_create');
        Route::post('/{id}', [HolidayController::class, 'update'])->middleware('permission:holiday_update');
        Route::delete('/{id}', [HolidayController::class, 'destroy'])->middleware('permission:holiday_delete');
    });

    Route::prefix('unit')->group(function () {
        Route::get('/', [UnitController::class, 'index'])->middleware('permission:unit_read');
        Route::get('/{id}', [UnitController::class, 'show'])->middleware('permission:unit_read');
        Route::post('/', [UnitController::class, 'store'])->middleware('permission:unit_create');
        Route::post('/{id}', [UnitController::class, 'update'])->middleware('permission:unit_update');
        Route::delete('/{id}', [UnitController::class, 'destroy'])->middleware('permission:unit_delete');
    });

    Route::prefix('province')->group(function () {
        Route::get('/', [ProvinceController::class, 'index'])->middleware('permission:province_read');
        Route::get('/{id}', [ProvinceController::class, 'show'])->middleware('permission:province_read');
        Route::post('/', [ProvinceController::class, 'store'])->middleware('permission:province_create');
        Route::post('/{id}', [ProvinceController::class, 'update'])->middleware('permission:province_update');
        Route::delete('/{id}', [ProvinceController::class, 'destroy'])->middleware('permission:province_delete');
    });

    Route::prefix('city')->group(function () {
        Route::get('/', [CityController::class, 'index'])->middleware('permission:city_read');
        Route::get('/{id}', [CityController::class, 'show'])->middleware('permission:city_read');
        Route::post('/', [CityController::class, 'store'])->middleware('permission:city_create');
        Route::post('/{id}', [CityController::class, 'update'])->middleware('permission:city_update');
        Route::delete('/{id}', [CityController::class, 'destroy'])->middleware('permission:city_delete');
    });

    Route::prefix('vendor')->whereNumber('id')->group(function () {
        Route::get('/', [VendorController::class, 'index'])->middleware('permission:vendor_read');
        Route::get('/{id}', [VendorController::class, 'show'])->middleware('permission:vendor_read');
        Route::post('/', [VendorController::class, 'store'])->middleware('permission:vendor_create');
        Route::post('/{id}', [VendorController::class, 'update'])->middleware('permission:vendor_update');
        Route::delete('/{id}', [VendorController::class, 'destroy'])->middleware('permission:vendor_delete');

        Route::get('/{id}/user/{userId}/resend-activation', [VendorController::class, 'resendActivation'])->middleware('permission:vendor_update');
        Route::get('/{id}/user', [VendorController::class, 'indexUsers'])->middleware('permission:vendor_read');
        Route::post('/{id}/user', [VendorController::class, 'storeUser'])->middleware('permission:vendor_create');
        Route::get('/{id}/user/{userId}', [VendorController::class, 'showUser'])->middleware('permission:vendor_read');
        Route::post('/{id}/user/{userId}', [VendorController::class, 'updateUser'])->middleware('permission:vendor_update');
        Route::delete('/{id}/user/{userId}', [VendorController::class, 'destroyUser'])->middleware('permission:vendor_delete');

        Route::get('/{id}/owner', [VendorOwnerController::class, 'index'])->middleware('permission:vendor_owner_read');
        Route::post('/{id}/owner', [VendorOwnerController::class, 'store'])->middleware('permission:vendor_owner_create');
        Route::get('/{id}/owner/{ownerId}', [VendorOwnerController::class, 'show'])->middleware('permission:vendor_owner_read');
        Route::post('/{id}/owner/{ownerId}', [VendorOwnerController::class, 'update'])->middleware('permission:vendor_owner_update');
        Route::delete('/{id}/owner/{ownerId}', [VendorOwnerController::class, 'destroy'])->middleware('permission:vendor_owner_delete');
        Route::get('/{id}/owner/{ownerId}/file/{type}', [VendorOwnerController::class, 'downloadFile'])->middleware('permission:vendor_owner_read');
        Route::get('/{id}/owner/{ownerId}/download-zip', [VendorOwnerController::class, 'downloadZip'])->middleware('permission:vendor_owner_read');

        Route::get('/{id}/commissioner', [VendorCommissionerController::class, 'index'])->middleware('permission:vendor_commissioner_read');
        Route::post('/{id}/commissioner', [VendorCommissionerController::class, 'store'])->middleware('permission:vendor_commissioner_create');
        Route::get('/{id}/commissioner/{commissionerId}', [VendorCommissionerController::class, 'show'])->middleware('permission:vendor_commissioner_read');
        Route::post('/{id}/commissioner/{commissionerId}', [VendorCommissionerController::class, 'update'])->middleware('permission:vendor_commissioner_update');
        Route::delete('/{id}/commissioner/{commissionerId}', [VendorCommissionerController::class, 'destroy'])->middleware('permission:vendor_commissioner_delete');
        Route::get('/{id}/commissioner/{commissionerId}/file/{type}', [VendorCommissionerController::class, 'downloadFile'])->middleware('permission:vendor_commissioner_read');
        Route::get('/{id}/commissioner/{commissionerId}/download-zip', [VendorCommissionerController::class, 'downloadZip'])->middleware('permission:vendor_commissioner_read');

        Route::get('/{id}/director', [VendorDirectorController::class, 'index'])->middleware('permission:vendor_director_read');
        Route::post('/{id}/director', [VendorDirectorController::class, 'store'])->middleware('permission:vendor_director_create');
        Route::get('/{id}/director/{directorId}', [VendorDirectorController::class, 'show'])->middleware('permission:vendor_director_read');
        Route::post('/{id}/director/{directorId}', [VendorDirectorController::class, 'update'])->middleware('permission:vendor_director_update');
        Route::delete('/{id}/director/{directorId}', [VendorDirectorController::class, 'destroy'])->middleware('permission:vendor_director_delete');
        Route::get('/{id}/director/{directorId}/file/{type}', [VendorDirectorController::class, 'downloadFile'])->middleware('permission:vendor_director_read');
        Route::get('/{id}/director/{directorId}/download-zip', [VendorDirectorController::class, 'downloadZip'])->middleware('permission:vendor_director_read');

        Route::get('/{id}/expert', [VendorExpertController::class, 'index'])->middleware('permission:vendor_expert_read');
        Route::post('/{id}/expert', [VendorExpertController::class, 'store'])->middleware('permission:vendor_expert_create');
        Route::get('/{id}/expert/{expertId}', [VendorExpertController::class, 'show'])->middleware('permission:vendor_expert_read');
        Route::post('/{id}/expert/{expertId}', [VendorExpertController::class, 'update'])->middleware('permission:vendor_expert_update');
        Route::delete('/{id}/expert/{expertId}', [VendorExpertController::class, 'destroy'])->middleware('permission:vendor_expert_delete');
        Route::get('/{id}/expert/{expertId}/file/{type}', [VendorExpertController::class, 'downloadFile'])->middleware('permission:vendor_expert_read');
        Route::get('/{id}/expert/{expertId}/download-zip', [VendorExpertController::class, 'downloadZip'])->middleware('permission:vendor_expert_read');

        Route::get('/{id}/tax', [VendorTaxController::class, 'index'])->middleware('permission:vendor_tax_read');
        Route::post('/{id}/tax', [VendorTaxController::class, 'store'])->middleware('permission:vendor_tax_create');
        Route::get('/{id}/tax/{taxId}', [VendorTaxController::class, 'show'])->middleware('permission:vendor_tax_read');
        Route::post('/{id}/tax/{taxId}', [VendorTaxController::class, 'update'])->middleware('permission:vendor_tax_update');
        Route::delete('/{id}/tax/{taxId}', [VendorTaxController::class, 'destroy'])->middleware('permission:vendor_tax_delete');
        Route::get('/{id}/tax/{taxId}/file', [VendorTaxController::class, 'downloadFile'])->middleware('permission:vendor_tax_read');
        Route::get('/{id}/tax/{taxId}/download-zip', [VendorTaxController::class, 'downloadZip'])->middleware('permission:vendor_tax_read');

        Route::get('/{id}/legal', [VendorLegalController::class, 'index'])->middleware('permission:vendor_legal_read');
        Route::post('/{id}/legal', [VendorLegalController::class, 'store'])->middleware('permission:vendor_legal_create');
        Route::get('/{id}/legal/{legalId}', [VendorLegalController::class, 'show'])->middleware('permission:vendor_legal_read');
        Route::post('/{id}/legal/{legalId}', [VendorLegalController::class, 'update'])->middleware('permission:vendor_legal_update');
        Route::delete('/{id}/legal/{legalId}', [VendorLegalController::class, 'destroy'])->middleware('permission:vendor_legal_delete');
        Route::get('/{id}/legal/{legalId}/file/{type}', [VendorLegalController::class, 'downloadFile'])->middleware('permission:vendor_legal_read');
        Route::get('/{id}/legal/{legalId}/download-zip', [VendorLegalController::class, 'downloadZip'])->middleware('permission:vendor_legal_read');

        Route::get('/{id}/license', [VendorLicenseController::class, 'index'])->middleware('permission:vendor_license_read');
        Route::post('/{id}/license', [VendorLicenseController::class, 'store'])->middleware('permission:vendor_license_create');
        Route::get('/{id}/license/{licenseId}', [VendorLicenseController::class, 'show'])->middleware('permission:vendor_license_read');
        Route::post('/{id}/license/{licenseId}', [VendorLicenseController::class, 'update'])->middleware('permission:vendor_license_update');
        Route::delete('/{id}/license/{licenseId}', [VendorLicenseController::class, 'destroy'])->middleware('permission:vendor_license_delete');
        Route::get('/{id}/license/{licenseId}/file', [VendorLicenseController::class, 'downloadFile'])->middleware('permission:vendor_license_read');
        Route::get('/{id}/license/{licenseId}/download-zip', [VendorLicenseController::class, 'downloadZip'])->middleware('permission:vendor_license_read');

        Route::get('/{id}/equipment', [VendorEquipmentController::class, 'index'])->middleware('permission:vendor_equipment_read');
        Route::post('/{id}/equipment', [VendorEquipmentController::class, 'store'])->middleware('permission:vendor_equipment_create');
        Route::get('/{id}/equipment/{equipmentId}', [VendorEquipmentController::class, 'show'])->middleware('permission:vendor_equipment_read');
        Route::post('/{id}/equipment/{equipmentId}', [VendorEquipmentController::class, 'update'])->middleware('permission:vendor_equipment_update');
        Route::delete('/{id}/equipment/{equipmentId}', [VendorEquipmentController::class, 'destroy'])->middleware('permission:vendor_equipment_delete');
        Route::get('/{id}/equipment/{equipmentId}/file', [VendorEquipmentController::class, 'downloadFile'])->middleware('permission:vendor_equipment_read');

        Route::get('/{id}/experience', [VendorExperienceController::class, 'index'])->middleware('permission:vendor_experience_read');
        Route::post('/{id}/experience', [VendorExperienceController::class, 'store'])->middleware('permission:vendor_experience_create');
        Route::get('/{id}/experience/{experienceId}', [VendorExperienceController::class, 'show'])->middleware('permission:vendor_experience_read');
        Route::post('/{id}/experience/{experienceId}', [VendorExperienceController::class, 'update'])->middleware('permission:vendor_experience_update');
        Route::delete('/{id}/experience/{experienceId}', [VendorExperienceController::class, 'destroy'])->middleware('permission:vendor_experience_delete');
        Route::get('/{id}/experience/{experienceId}/file/{type}', [VendorExperienceController::class, 'downloadFile'])->middleware('permission:vendor_experience_read');
        Route::get('/{id}/experience/{experienceId}/download-zip', [VendorExperienceController::class, 'downloadZip'])->middleware('permission:vendor_experience_read');
    });

    Route::prefix('procurement')->group(function () {
        Route::get('/', [ProcurementController::class, 'index'])->middleware('permission:procurement_read');
        Route::get('/{id}', [ProcurementController::class, 'show'])->middleware('permission:procurement_read');
        Route::post('/', [ProcurementController::class, 'store'])->middleware('permission:procurement_create');
        Route::post('/{id}', [ProcurementController::class, 'update'])->middleware('permission:procurement_update');
        Route::delete('/{id}', [ProcurementController::class, 'destroy'])->middleware('permission:procurement_delete');
        Route::post('/{id}/publish', [ProcurementController::class, 'publish'])->middleware('permission:procurement_update');
        Route::post('/{id}/cancel', [ProcurementController::class, 'cancel'])->middleware('permission:procurement_cancel');

        Route::get('/{id}/schedule', [ProcurementScheduleController::class, 'index'])->middleware('permission:procurement_read');
        Route::post('/{id}/schedule/generate', [ProcurementScheduleController::class, 'generate'])->middleware('permission:procurement_read');
        Route::post('/{id}/schedule', [ProcurementScheduleController::class, 'save'])->middleware('permission:procurement_update');

        Route::get('/{id}/job-sub-field', [ProcurementJobSubFieldController::class, 'index'])->middleware('permission:procurement_read');
        Route::post('/{id}/job-sub-field', [ProcurementJobSubFieldController::class, 'store'])->middleware('permission:procurement_update');
        Route::delete('/{id}/job-sub-field/{jobSubFieldId}', [ProcurementJobSubFieldController::class, 'destroy'])->middleware('permission:procurement_update');

        Route::get('/{id}/document', [ProcurementDocumentController::class, 'index'])->middleware('permission:procurement_document_read');
        Route::post('/{id}/document', [ProcurementDocumentController::class, 'store'])->middleware('permission:procurement_document_create');
        Route::get('/{id}/document/download-all', [ProcurementDocumentController::class, 'downloadAll'])->middleware('permission:procurement_document_read');
        Route::get('/{id}/document/{documentId}/download', [ProcurementDocumentController::class, 'download'])->middleware('permission:procurement_document_read');
        Route::post('/{id}/document/{documentId}', [ProcurementDocumentController::class, 'update'])->middleware('permission:procurement_document_update');
        Route::delete('/{id}/document/{documentId}', [ProcurementDocumentController::class, 'destroy'])->middleware('permission:procurement_document_delete');

        Route::get('/{id}/checklist-file', [ProcurementChecklistFileController::class, 'index'])->middleware('permission:procurement_checklist_file_read');
        Route::get('/{id}/checklist-file/{checklistFileId}', [ProcurementChecklistFileController::class, 'show'])->middleware('permission:procurement_checklist_file_read');
        Route::post('/{id}/checklist-file', [ProcurementChecklistFileController::class, 'store'])->middleware('permission:procurement_checklist_file_create');
        Route::post('/{id}/checklist-file/{checklistFileId}', [ProcurementChecklistFileController::class, 'update'])->middleware('permission:procurement_checklist_file_update');
        Route::delete('/{id}/checklist-file/{checklistFileId}', [ProcurementChecklistFileController::class, 'destroy'])->middleware('permission:procurement_checklist_file_delete');

        Route::get('/{id}/hps', [ProcurementHpsController::class, 'index'])->middleware('permission:procurement_hps_read');
        Route::get('/{id}/hps/{hpsId}', [ProcurementHpsController::class, 'show'])->middleware('permission:procurement_hps_read');
        Route::post('/{id}/hps', [ProcurementHpsController::class, 'store'])->middleware('permission:procurement_hps_create');
        Route::post('/{id}/hps/{hpsId}', [ProcurementHpsController::class, 'update'])->middleware('permission:procurement_hps_update');
        Route::delete('/{id}/hps/{hpsId}', [ProcurementHpsController::class, 'destroy'])->middleware('permission:procurement_hps_delete');
    });

    Route::prefix('profile')->group(function () {
        Route::get('/', [UserController::class, 'profile']);
        Route::post('/update-password', [UserController::class, 'updatePassword']);
        Route::post('/update-profile', [UserController::class, 'updateProfile']);
        Route::post('/update-notification-device', [UserController::class, 'updateNotificationDevice']);
    });
});
