<?php

namespace Database\Seeders;

use App\Models\ProcurementMethod;
use App\Models\ProcurementMethodStage;
use App\Models\ProcurementStage;
use Illuminate\Database\Seeder;

class ProcurementMethodSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ProcurementStageSeeder::class);

        $cal = ProcurementMethodStage::DAY_TYPE_CALENDAR;
        $work = ProcurementMethodStage::DAY_TYPE_WORKING_DAY;

        $prakualifikasi2FileStages = [
            ['code' => 'pengumuman', 'duration_days' => 7, 'day_type' => $cal, 'requires_file' => false],
            ['code' => 'pendaftaran_pengambilan_dokumen_kualifikasi', 'duration_days' => 5, 'day_type' => $cal, 'requires_file' => false],
            ['code' => 'pengembalian_dokumen_kualifikasi', 'duration_days' => 7, 'day_type' => $work, 'requires_file' => true],
            ['code' => 'hasil_evaluasi_kualifikasi', 'duration_days' => 3, 'day_type' => $cal, 'requires_file' => false],
            ['code' => 'aanwijzing', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => false],
            ['code' => 'pemasukan_penawaran_file_1', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => true],
            ['code' => 'pemasukan_penawaran_file_2', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => true],
            ['code' => 'pembukaan_penawaran_file_1', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => false],
            ['code' => 'hasil_evaluasi_penawaran_file_1', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => false],
            ['code' => 'pembukaan_penawaran_file_2', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => false],
            ['code' => 'hasil_evaluasi_penawaran_file_2', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => false],
            ['code' => 'penetapan_pemenang', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => false],
            ['code' => 'pengumuman_pemenang', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => false],
            ['code' => 'masa_sanggah', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => false],
            ['code' => 'jawaban_sanggah', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => false],
        ];

        $methods = [
            [
                'name'   => 'Seleksi Umum Prakualifikasi Metode Kualitas dan Biaya 2 File',
                'stages' => $prakualifikasi2FileStages,
            ],
            [
                'name'   => 'Tender Umum Prakualifikasi Metode Kualitas dan Biaya 2 File',
                'stages' => $prakualifikasi2FileStages,
            ],
            [
                'name'   => 'Tender Umum Pascakualifikasi Metode Sistem Gugur 1 File',
                'stages' => [
                    ['code' => 'pengumuman', 'duration_days' => 4, 'day_type' => $cal, 'requires_file' => false],
                    ['code' => 'pendaftaran', 'duration_days' => 4, 'day_type' => $cal, 'requires_file' => false],
                    ['code' => 'aanwijzing', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => false],
                    ['code' => 'berita_acara_aanwijzing', 'name' => 'Upload BA Pemberian Penjelasan (Aanwijzing)', 'duration_days' => 2, 'day_type' => $work, 'requires_file' => false],
                    ['code' => 'pemasukan_penawaran', 'duration_days' => 5, 'day_type' => $work, 'requires_file' => true],
                    ['code' => 'pembukaan_penawaran', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => false],
                    ['code' => 'hasil_evaluasi_penawaran', 'duration_days' => 4, 'day_type' => $work, 'requires_file' => false],
                    ['code' => 'penetapan_pemenang', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => false],
                    ['code' => 'pengumuman_pemenang', 'duration_days' => 2, 'day_type' => $cal, 'requires_file' => false],
                    ['code' => 'masa_sanggah', 'duration_days' => 2, 'day_type' => $cal, 'requires_file' => false],
                    ['code' => 'jawaban_sanggah', 'duration_days' => 1, 'day_type' => $cal, 'requires_file' => false],
                ],
            ],
            [
                'name'   => 'Tender Umum Pascakualifikasi Metode Kualitas dan Biaya 2 File',
                'stages' => [
                    ['code' => 'pengumuman', 'duration_days' => 7, 'day_type' => $cal, 'requires_file' => false],
                    ['code' => 'pendaftaran', 'duration_days' => 7, 'day_type' => $cal, 'requires_file' => false],
                    ['code' => 'aanwijzing', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => false],
                    ['code' => 'berita_acara_aanwijzing', 'duration_days' => 2, 'day_type' => $cal, 'requires_file' => false],
                    ['code' => 'pemasukan_penawaran_file_1', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => true],
                    ['code' => 'pemasukan_penawaran_file_2', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => true],
                    ['code' => 'pembukaan_penawaran_file_1', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => false],
                    ['code' => 'hasil_evaluasi_penawaran_file_1', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => false],
                    ['code' => 'pembukaan_penawaran_file_2', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => false],
                    ['code' => 'hasil_evaluasi_penawaran_file_2', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => false],
                    ['code' => 'penetapan_pemenang', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => false],
                    ['code' => 'pengumuman_pemenang', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => false],
                    ['code' => 'masa_sanggah', 'duration_days' => 2, 'day_type' => $work, 'requires_file' => false],
                    ['code' => 'jawaban_sanggah', 'duration_days' => 1, 'day_type' => $work, 'requires_file' => false],
                ],
            ],
        ];

        $allCodes = collect($methods)
            ->flatMap(fn (array $m) => array_column($m['stages'], 'code'))
            ->unique()
            ->values()
            ->all();

        $masters = ProcurementStage::whereIn('code', $allCodes)
            ->get()
            ->keyBy('code');

        foreach ($methods as $methodDef) {
            $method = ProcurementMethod::updateOrCreate(
                ['name' => $methodDef['name']],
                [
                    'name'        => $methodDef['name'],
                    'description' => $methodDef['name'],
                    'is_active'   => true,
                ]
            );

            $method->stages()->forceDelete();

            foreach ($methodDef['stages'] as $index => $item) {
                $master = $masters->get($item['code']);
                if (!$master) {
                    continue;
                }

                ProcurementMethodStage::create([
                    'procurement_method_id' => $method->id,
                    'procurement_stage_id'  => $master->id,
                    'sequence'              => $index + 1,
                    'name'                  => $item['name'] ?? $master->name,
                    'duration_days'         => $item['duration_days'],
                    'day_type'              => $item['day_type'],
                    'requires_file'         => $item['requires_file'],
                    'is_public'             => (bool) $master->default_is_public,
                    'gating_mode'           => $master->default_gating_mode ?: 'none',
                    'description'           => $master->description,
                    'is_active'             => true,
                ]);
            }
        }
    }
}
