<?php

namespace App\Support;

use App\Models\ProcurementMethodStage;

class ProcurementStageRegistry
{
    public const ACTION_NONE = 'none';
    public const ACTION_VIEW_ONLY = 'view_only';
    public const ACTION_CONFIRM_ACTION = 'confirm_action';
    public const ACTION_QA_FORUM = 'qa_forum';
    public const ACTION_UPLOAD_FILES = 'upload_files';
    public const ACTION_FORM_INPUT = 'form_input';
    public const ACTION_FORM_AND_UPLOAD = 'form_and_upload';

    public const ADMIN_ACTION_NONE = 'none';
    public const ADMIN_ACTION_VIEW_ONLY = 'view_only';
    public const ADMIN_ACTION_UPLOAD_DOCUMENT = 'upload_document';
    public const ADMIN_ACTION_QA_RESPONSE = 'qa_response';
    public const ADMIN_ACTION_VERIFY_FILES = 'verify_files';
    public const ADMIN_ACTION_EVALUATE_SCORE = 'evaluate_score';
    public const ADMIN_ACTION_NEGOTIATE = 'negotiate';
    public const ADMIN_ACTION_SELECT_WINNER = 'select_winner';
    public const ADMIN_ACTION_RESPOND_OBJECTION = 'respond_objection';

    public const GATING_NONE = 'none';
    public const GATING_VENDOR_SUBMITTED = 'vendor_submitted';
    public const GATING_ADMIN_PASSED = 'admin_passed';

    /**
     * @return array<string, array{key: string, label: string, description: string}>
     */
    public static function vendorActionTypeMap(): array
    {
        return [
            self::ACTION_NONE => [
                'key'         => self::ACTION_NONE,
                'label'       => 'Internal Panitia',
                'description' => 'Proses internal panitia tanpa aksi dari sisi vendor.',
            ],
            self::ACTION_VIEW_ONLY => [
                'key'         => self::ACTION_VIEW_ONLY,
                'label'       => 'Lihat Informasi / Unduh',
                'description' => 'Vendor melihat informasi, pengumuman, hasil evaluasi, atau mengunduh berita acara.',
            ],
            self::ACTION_CONFIRM_ACTION => [
                'key'         => self::ACTION_CONFIRM_ACTION,
                'label'       => 'Konfirmasi / Pendaftaran',
                'description' => 'Vendor melakukan konfirmasi keikutsertaan atau pendaftaran pengadaan.',
            ],
            self::ACTION_QA_FORUM => [
                'key'         => self::ACTION_QA_FORUM,
                'label'       => 'Forum Tanya Jawab',
                'description' => 'Vendor mengajukan pertanyaan dan membaca penjelasan panitia (Aanwijzing).',
            ],
            self::ACTION_UPLOAD_FILES => [
                'key'         => self::ACTION_UPLOAD_FILES,
                'label'       => 'Unggah Berkas',
                'description' => 'Vendor mengunggah dokumen persyaratan sesuai checklist berkas tahapan.',
            ],
            self::ACTION_FORM_INPUT => [
                'key'         => self::ACTION_FORM_INPUT,
                'label'       => 'Input Data / Form',
                'description' => 'Vendor mengisi data terstruktur seperti rincian harga, BOQ, atau negosiasi.',
            ],
            self::ACTION_FORM_AND_UPLOAD => [
                'key'         => self::ACTION_FORM_AND_UPLOAD,
                'label'       => 'Input Data & Unggah Berkas',
                'description' => 'Vendor mengisi form data sekaligus mengunggah berkas persyaratan.',
            ],
        ];
    }

    /**
     * @return array<int, array{key: string, label: string, description: string}>
     */
    public static function vendorActionTypes(): array
    {
        return array_values(self::vendorActionTypeMap());
    }

    /**
     * @return array<string, array{key: string, label: string, description: string}>
     */
    public static function adminActionTypeMap(): array
    {
        return [
            self::ADMIN_ACTION_NONE => [
                'key'         => self::ADMIN_ACTION_NONE,
                'label'       => 'Tanpa Aksi Admin',
                'description' => 'Tidak ada tindakan khusus dari admin/panitia pada tahapan ini.',
            ],
            self::ADMIN_ACTION_VIEW_ONLY => [
                'key'         => self::ADMIN_ACTION_VIEW_ONLY,
                'label'       => 'Pantau / Lihat Data',
                'description' => 'Admin memantau aktivitas vendor atau meninjau status tahapan.',
            ],
            self::ADMIN_ACTION_UPLOAD_DOCUMENT => [
                'key'         => self::ADMIN_ACTION_UPLOAD_DOCUMENT,
                'label'       => 'Unggah Dokumen / BA',
                'description' => 'Admin mengunggah berita acara atau dokumen resmi untuk vendor.',
            ],
            self::ADMIN_ACTION_QA_RESPONSE => [
                'key'         => self::ADMIN_ACTION_QA_RESPONSE,
                'label'       => 'Jawab Pertanyaan',
                'description' => 'Admin menjawab pertanyaan vendor pada forum penjelasan (Aanwijzing).',
            ],
            self::ADMIN_ACTION_VERIFY_FILES => [
                'key'         => self::ADMIN_ACTION_VERIFY_FILES,
                'label'       => 'Verifikasi Berkas',
                'description' => 'Admin memeriksa kelengkapan dan keabsahan berkas unggahan vendor.',
            ],
            self::ADMIN_ACTION_EVALUATE_SCORE => [
                'key'         => self::ADMIN_ACTION_EVALUATE_SCORE,
                'label'       => 'Evaluasi & Penilaian',
                'description' => 'Admin melakukan evaluasi teknis/administrasi/harga dan menentukan kelolosan.',
            ],
            self::ADMIN_ACTION_NEGOTIATE => [
                'key'         => self::ADMIN_ACTION_NEGOTIATE,
                'label'       => 'Klarifikasi & Negosiasi',
                'description' => 'Admin memproses klarifikasi dan negosiasi teknis/harga dengan vendor.',
            ],
            self::ADMIN_ACTION_SELECT_WINNER => [
                'key'         => self::ADMIN_ACTION_SELECT_WINNER,
                'label'       => 'Tetapkan Pemenang',
                'description' => 'Admin/PPK menetapkan calon pemenang pengadaan.',
            ],
            self::ADMIN_ACTION_RESPOND_OBJECTION => [
                'key'         => self::ADMIN_ACTION_RESPOND_OBJECTION,
                'label'       => 'Jawab Sanggahan',
                'description' => 'Admin meninjau dan menerbitkan jawaban atas sanggahan vendor.',
            ],
        ];
    }

    /**
     * @return array<int, array{key: string, label: string, description: string}>
     */
    public static function adminActionTypes(): array
    {
        return array_values(self::adminActionTypeMap());
    }

    /**
     * @return array<string, array{key: string, label: string, description: string}>
     */
    public static function gatingModeMap(): array
    {
        return [
            self::GATING_NONE => [
                'key'         => self::GATING_NONE,
                'label'       => 'Tanpa Gerbang',
                'description' => 'Semua peserta aktif dapat melanjutkan ke tahapan berikutnya.',
            ],
            self::GATING_VENDOR_SUBMITTED => [
                'key'         => self::GATING_VENDOR_SUBMITTED,
                'label'       => 'Wajib Submit Vendor',
                'description' => 'Vendor wajib menyelesaikan aksi pada tahap ini sebelum lanjut ke tahap berikut.',
            ],
            self::GATING_ADMIN_PASSED => [
                'key'         => self::GATING_ADMIN_PASSED,
                'label'       => 'Wajib Lolos Verifikasi Admin',
                'description' => 'Vendor wajib dinyatakan lolos oleh admin eproc sebelum dapat lanjut ke tahap berikut.',
            ],
        ];
    }

    /**
     * @return array<int, array{key: string, label: string, description: string}>
     */
    public static function gatingModes(): array
    {
        return array_values(self::gatingModeMap());
    }

    /**
     * @return string[]
     */
    public static function gatingModeKeys(): array
    {
        return array_keys(self::gatingModeMap());
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function processMap(): array
    {
        return [
            'stage.announcement' => [
                'process_key'             => 'stage.announcement',
                'label'                   => 'Pengumuman Pengadaan',
                'description'             => 'Publikasi informasi paket pengadaan dan dokumen lelang.',
                'vendor_action_type'      => self::ACTION_VIEW_ONLY,
                'admin_action_type'       => self::ADMIN_ACTION_VIEW_ONLY,
                'default_gating_mode'     => self::GATING_NONE,
                'vendor_page_key'         => 'procurement/stage/announcement',
                'admin_page_key'          => 'admin/procurement/stage/announcement',
                'supports_file_checklist' => false,
                'default_requires_file'   => false,
                'default_is_public'       => true,
                'default_duration_days'   => 7,
                'default_day_type'        => ProcurementMethodStage::DAY_TYPE_CALENDAR,
            ],
            'stage.registration' => [
                'process_key'             => 'stage.registration',
                'label'                   => 'Pendaftaran Peserta',
                'description'             => 'Vendor mendaftar sebagai peserta pengadaan.',
                'vendor_action_type'      => self::ACTION_CONFIRM_ACTION,
                'admin_action_type'       => self::ADMIN_ACTION_VIEW_ONLY,
                'default_gating_mode'     => self::GATING_VENDOR_SUBMITTED,
                'vendor_page_key'         => 'procurement/stage/registration',
                'admin_page_key'          => 'admin/procurement/stage/registration',
                'supports_file_checklist' => false,
                'default_requires_file'   => false,
                'default_is_public'       => true,
                'default_duration_days'   => 7,
                'default_day_type'        => ProcurementMethodStage::DAY_TYPE_CALENDAR,
            ],
            'stage.prequalification_submission' => [
                'process_key'             => 'stage.prequalification_submission',
                'label'                   => 'Pemasukan Dokumen Kualifikasi',
                'description'             => 'Vendor mengunggah berkas persyaratan prakualifikasi untuk diverifikasi admin.',
                'vendor_action_type'      => self::ACTION_UPLOAD_FILES,
                'admin_action_type'       => self::ADMIN_ACTION_VERIFY_FILES,
                'default_gating_mode'     => self::GATING_ADMIN_PASSED,
                'vendor_page_key'         => 'procurement/stage/prequalification-submission',
                'admin_page_key'          => 'admin/procurement/stage/prequalification-submission',
                'supports_file_checklist' => true,
                'default_requires_file'   => true,
                'default_is_public'       => true,
                'default_duration_days'   => 3,
                'default_day_type'        => ProcurementMethodStage::DAY_TYPE_WORKING_DAY,
            ],
            'stage.prequalification_evaluation' => [
                'process_key'             => 'stage.prequalification_evaluation',
                'label'                   => 'Evaluasi & Hasil Kualifikasi',
                'description'             => 'Panitia mengevaluasi kualifikasi dan menetapkan vendor yang lolos.',
                'vendor_action_type'      => self::ACTION_VIEW_ONLY,
                'admin_action_type'       => self::ADMIN_ACTION_EVALUATE_SCORE,
                'default_gating_mode'     => self::GATING_ADMIN_PASSED,
                'vendor_page_key'         => 'procurement/stage/prequalification-evaluation',
                'admin_page_key'          => 'admin/procurement/stage/prequalification-evaluation',
                'supports_file_checklist' => false,
                'default_requires_file'   => false,
                'default_is_public'       => true,
                'default_duration_days'   => 2,
                'default_day_type'        => ProcurementMethodStage::DAY_TYPE_WORKING_DAY,
            ],
            'stage.aanwijzing' => [
                'process_key'             => 'stage.aanwijzing',
                'label'                   => 'Pemberian Penjelasan (Aanwijzing)',
                'description'             => 'Sesi tanya jawab antara vendor dan panitia terkait dokumen pengadaan.',
                'vendor_action_type'      => self::ACTION_QA_FORUM,
                'admin_action_type'       => self::ADMIN_ACTION_QA_RESPONSE,
                'default_gating_mode'     => self::GATING_NONE,
                'vendor_page_key'         => 'procurement/stage/aanwijzing',
                'admin_page_key'          => 'admin/procurement/stage/aanwijzing',
                'supports_file_checklist' => false,
                'default_requires_file'   => false,
                'default_is_public'       => true,
                'default_duration_days'   => 1,
                'default_day_type'        => ProcurementMethodStage::DAY_TYPE_WORKING_DAY,
            ],
            'stage.aanwijzing_minutes' => [
                'process_key'             => 'stage.aanwijzing_minutes',
                'label'                   => 'Berita Acara Pemberian Penjelasan',
                'description'             => 'Panitia mengunggah berita acara aanwijzing untuk diunduh vendor.',
                'vendor_action_type'      => self::ACTION_VIEW_ONLY,
                'admin_action_type'       => self::ADMIN_ACTION_UPLOAD_DOCUMENT,
                'default_gating_mode'     => self::GATING_NONE,
                'vendor_page_key'         => 'procurement/stage/aanwijzing-minutes',
                'admin_page_key'          => 'admin/procurement/stage/aanwijzing-minutes',
                'supports_file_checklist' => false,
                'default_requires_file'   => false,
                'default_is_public'       => true,
                'default_duration_days'   => 2,
                'default_day_type'        => ProcurementMethodStage::DAY_TYPE_CALENDAR,
            ],
            'stage.bid_submission' => [
                'process_key'             => 'stage.bid_submission',
                'label'                   => 'Pemasukan Penawaran',
                'description'             => 'Vendor mengisi data penawaran dan/atau mengunggah berkas penawaran.',
                'vendor_action_type'      => self::ACTION_FORM_AND_UPLOAD,
                'admin_action_type'       => self::ADMIN_ACTION_VERIFY_FILES,
                'default_gating_mode'     => self::GATING_VENDOR_SUBMITTED,
                'vendor_page_key'         => 'procurement/stage/bid-submission',
                'admin_page_key'          => 'admin/procurement/stage/bid-submission',
                'supports_file_checklist' => true,
                'default_requires_file'   => true,
                'default_is_public'       => true,
                'default_duration_days'   => 1,
                'default_day_type'        => ProcurementMethodStage::DAY_TYPE_WORKING_DAY,
            ],
            'stage.bid_opening' => [
                'process_key'             => 'stage.bid_opening',
                'label'                   => 'Pembukaan Penawaran',
                'description'             => 'Panitia membuka dokumen penawaran dan memeriksa kelengkapan berkas.',
                'vendor_action_type'      => self::ACTION_VIEW_ONLY,
                'admin_action_type'       => self::ADMIN_ACTION_VERIFY_FILES,
                'default_gating_mode'     => self::GATING_NONE,
                'vendor_page_key'         => 'procurement/stage/bid-opening',
                'admin_page_key'          => 'admin/procurement/stage/bid-opening',
                'supports_file_checklist' => false,
                'default_requires_file'   => false,
                'default_is_public'       => true,
                'default_duration_days'   => 1,
                'default_day_type'        => ProcurementMethodStage::DAY_TYPE_WORKING_DAY,
            ],
            'stage.bid_evaluation' => [
                'process_key'             => 'stage.bid_evaluation',
                'label'                   => 'Evaluasi & Hasil Evaluasi Penawaran',
                'description'             => 'Panitia mengevaluasi penawaran dan menetapkan vendor yang lolos.',
                'vendor_action_type'      => self::ACTION_VIEW_ONLY,
                'admin_action_type'       => self::ADMIN_ACTION_EVALUATE_SCORE,
                'default_gating_mode'     => self::GATING_ADMIN_PASSED,
                'vendor_page_key'         => 'procurement/stage/bid-evaluation',
                'admin_page_key'          => 'admin/procurement/stage/bid-evaluation',
                'supports_file_checklist' => false,
                'default_requires_file'   => false,
                'default_is_public'       => true,
                'default_duration_days'   => 1,
                'default_day_type'        => ProcurementMethodStage::DAY_TYPE_WORKING_DAY,
            ],
            'stage.negotiation' => [
                'process_key'             => 'stage.negotiation',
                'label'                   => 'Klarifikasi & Negosiasi',
                'description'             => 'Vendor mengisi penawaran negosiasi teknis dan/atau harga bersama panitia.',
                'vendor_action_type'      => self::ACTION_FORM_INPUT,
                'admin_action_type'       => self::ADMIN_ACTION_NEGOTIATE,
                'default_gating_mode'     => self::GATING_ADMIN_PASSED,
                'vendor_page_key'         => 'procurement/stage/negotiation',
                'admin_page_key'          => 'admin/procurement/stage/negotiation',
                'supports_file_checklist' => true,
                'default_requires_file'   => false,
                'default_is_public'       => false,
                'default_duration_days'   => 1,
                'default_day_type'        => ProcurementMethodStage::DAY_TYPE_WORKING_DAY,
            ],
            'stage.winner_determination' => [
                'process_key'             => 'stage.winner_determination',
                'label'                   => 'Penetapan Pemenang',
                'description'             => 'Proses internal panitia/PPK menetapkan calon pemenang.',
                'vendor_action_type'      => self::ACTION_NONE,
                'admin_action_type'       => self::ADMIN_ACTION_SELECT_WINNER,
                'default_gating_mode'     => self::GATING_ADMIN_PASSED,
                'vendor_page_key'         => 'procurement/stage/winner-determination',
                'admin_page_key'          => 'admin/procurement/stage/winner-determination',
                'supports_file_checklist' => false,
                'default_requires_file'   => false,
                'default_is_public'       => false,
                'default_duration_days'   => 1,
                'default_day_type'        => ProcurementMethodStage::DAY_TYPE_WORKING_DAY,
            ],
            'stage.winner_announcement' => [
                'process_key'             => 'stage.winner_announcement',
                'label'                   => 'Pengumuman Pemenang',
                'description'             => 'Publikasi pemenang pengadaan yang dapat dilihat vendor.',
                'vendor_action_type'      => self::ACTION_VIEW_ONLY,
                'admin_action_type'       => self::ADMIN_ACTION_VIEW_ONLY,
                'default_gating_mode'     => self::GATING_NONE,
                'vendor_page_key'         => 'procurement/stage/winner-announcement',
                'admin_page_key'          => 'admin/procurement/stage/winner-announcement',
                'supports_file_checklist' => false,
                'default_requires_file'   => false,
                'default_is_public'       => true,
                'default_duration_days'   => 1,
                'default_day_type'        => ProcurementMethodStage::DAY_TYPE_WORKING_DAY,
            ],
            'stage.objection' => [
                'process_key'             => 'stage.objection',
                'label'                   => 'Masa Sanggah',
                'description'             => 'Vendor dapat mengajukan sanggahan beserta dokumen bukti pendukung.',
                'vendor_action_type'      => self::ACTION_FORM_AND_UPLOAD,
                'admin_action_type'       => self::ADMIN_ACTION_VIEW_ONLY,
                'default_gating_mode'     => self::GATING_NONE,
                'vendor_page_key'         => 'procurement/stage/objection',
                'admin_page_key'          => 'admin/procurement/stage/objection',
                'supports_file_checklist' => false,
                'default_requires_file'   => false,
                'default_is_public'       => true,
                'default_duration_days'   => 1,
                'default_day_type'        => ProcurementMethodStage::DAY_TYPE_WORKING_DAY,
            ],
            'stage.objection_response' => [
                'process_key'             => 'stage.objection_response',
                'label'                   => 'Jawaban Sanggah',
                'description'             => 'Panitia menerbitkan jawaban atas sanggahan yang dapat dilihat vendor.',
                'vendor_action_type'      => self::ACTION_VIEW_ONLY,
                'admin_action_type'       => self::ADMIN_ACTION_RESPOND_OBJECTION,
                'default_gating_mode'     => self::GATING_NONE,
                'vendor_page_key'         => 'procurement/stage/objection-response',
                'admin_page_key'          => 'admin/procurement/stage/objection-response',
                'supports_file_checklist' => false,
                'default_requires_file'   => false,
                'default_is_public'       => true,
                'default_duration_days'   => 1,
                'default_day_type'        => ProcurementMethodStage::DAY_TYPE_WORKING_DAY,
            ],
            'stage.contract_signing' => [
                'process_key'             => 'stage.contract_signing',
                'label'                   => 'Penandatanganan Kontrak / SPPBJ',
                'description'             => 'Unggah jaminan pelaksanaan dan verifikasi dokumen kontrak/SPPBJ.',
                'vendor_action_type'      => self::ACTION_UPLOAD_FILES,
                'admin_action_type'       => self::ADMIN_ACTION_VERIFY_FILES,
                'default_gating_mode'     => self::GATING_ADMIN_PASSED,
                'vendor_page_key'         => 'procurement/stage/contract-signing',
                'admin_page_key'          => 'admin/procurement/stage/contract-signing',
                'supports_file_checklist' => true,
                'default_requires_file'   => false,
                'default_is_public'       => false,
                'default_duration_days'   => 3,
                'default_day_type'        => ProcurementMethodStage::DAY_TYPE_WORKING_DAY,
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        $vendorMap = self::vendorActionTypeMap();
        $adminMap = self::adminActionTypeMap();
        $gatingMap = self::gatingModeMap();

        return array_values(array_map(function (array $item) use ($vendorMap, $adminMap, $gatingMap) {
            $item['vendor_action_label'] = $vendorMap[$item['vendor_action_type']]['label'] ?? $item['vendor_action_type'];
            $item['admin_action_label'] = $adminMap[$item['admin_action_type']]['label'] ?? $item['admin_action_type'];
            $item['default_gating_mode_label'] = $gatingMap[$item['default_gating_mode']]['label'] ?? $item['default_gating_mode'];
            $item['page_key'] = $item['vendor_page_key'];

            return $item;
        }, self::processMap()));
    }

    /**
     * @return string[]
     */
    public static function keys(): array
    {
        return array_keys(self::processMap());
    }

    public static function has(?string $processKey): bool
    {
        if ($processKey === null || $processKey === '') {
            return false;
        }

        return array_key_exists($processKey, self::processMap());
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function get(?string $processKey): ?array
    {
        if (!self::has($processKey)) {
            return null;
        }

        $item = self::processMap()[$processKey];
        $vendorMap = self::vendorActionTypeMap();
        $adminMap = self::adminActionTypeMap();
        $gatingMap = self::gatingModeMap();

        $item['vendor_action_label'] = $vendorMap[$item['vendor_action_type']]['label'] ?? $item['vendor_action_type'];
        $item['admin_action_label'] = $adminMap[$item['admin_action_type']]['label'] ?? $item['admin_action_type'];
        $item['default_gating_mode_label'] = $gatingMap[$item['default_gating_mode']]['label'] ?? $item['default_gating_mode'];
        $item['page_key'] = $item['vendor_page_key'];

        return $item;
    }

    /**
     * Resolves two-sided flow, routing, and gating metadata for API serialization.
     *
     * @return array{
     *     process_label: ?string,
     *     vendor_action_type: string,
     *     vendor_action_label: string,
     *     admin_action_type: string,
     *     admin_action_label: string,
     *     gating_mode: string,
     *     gating_mode_label: string,
     *     vendor_page_key: ?string,
     *     admin_page_key: ?string,
     *     supports_file_checklist: bool
     * }
     */
    public static function resolveFlowMetadata(
        ?string $processKey,
        ?string $fallbackPageKey = null,
        ?string $gatingModeOverride = null
    ): array {
        $vendorMap = self::vendorActionTypeMap();
        $adminMap = self::adminActionTypeMap();
        $gatingMap = self::gatingModeMap();
        $entry = self::get($processKey);

        if ($entry !== null) {
            $gatingMode = ($gatingModeOverride !== null && isset($gatingMap[$gatingModeOverride]))
                ? $gatingModeOverride
                : $entry['default_gating_mode'];

            return [
                'process_label'           => $entry['label'],
                'vendor_action_type'      => $entry['vendor_action_type'],
                'vendor_action_label'     => $entry['vendor_action_label'],
                'admin_action_type'       => $entry['admin_action_type'],
                'admin_action_label'      => $entry['admin_action_label'],
                'gating_mode'             => $gatingMode,
                'gating_mode_label'       => $gatingMap[$gatingMode]['label'] ?? $gatingMode,
                'vendor_page_key'         => $entry['vendor_page_key'],
                'admin_page_key'          => $entry['admin_page_key'],
                'supports_file_checklist' => (bool) $entry['supports_file_checklist'],
            ];
        }

        $gatingMode = ($gatingModeOverride !== null && isset($gatingMap[$gatingModeOverride]))
            ? $gatingModeOverride
            : self::GATING_NONE;

        return [
            'process_label'           => null,
            'vendor_action_type'      => self::ACTION_VIEW_ONLY,
            'vendor_action_label'     => $vendorMap[self::ACTION_VIEW_ONLY]['label'],
            'admin_action_type'       => self::ADMIN_ACTION_NONE,
            'admin_action_label'      => $adminMap[self::ADMIN_ACTION_NONE]['label'],
            'gating_mode'             => $gatingMode,
            'gating_mode_label'       => $gatingMap[$gatingMode]['label'] ?? $gatingMode,
            'vendor_page_key'         => $fallbackPageKey,
            'admin_page_key'          => $fallbackPageKey,
            'supports_file_checklist' => false,
        ];
    }
}
