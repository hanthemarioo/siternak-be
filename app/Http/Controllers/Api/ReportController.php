<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportFilterRequest;
use App\Http\Resources\GrowerReportResource;
use App\Http\Resources\LayerReportResource;
use App\Models\Coop;
use App\Models\Farm;
use App\Models\Flock;
use App\Services\Reports\FlockReportService;
use App\Services\Reports\ReportExportService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly FlockReportService $reports,
        private readonly ReportExportService $exports,
    ) {}

    public function grower(ReportFilterRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $rows = $this->reports->grower($filters);

        return response()->json([
            'filters' => $filters,
            'columns' => array_keys($this->growerColumns()),
            'data' => GrowerReportResource::collection($rows)->resolve(),
        ]);
    }

    public function layer(ReportFilterRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $rows = $this->reports->layer($filters);

        return response()->json([
            'filters' => $filters,
            'columns' => array_keys($this->layerColumns()),
            'data' => LayerReportResource::collection($rows)->resolve(),
        ]);
    }

    public function exportGrower(ReportFilterRequest $request): BinaryFileResponse
    {
        $filters = $request->filters();
        $rows = $this->reports->grower($filters);

        return $this->download(
            $rows,
            $this->growerColumns(),
            'grower-report',
            'Laporan Produksi Fase Grower',
            $request->exportFormat(),
            $this->exportMeta($filters)
        );
    }

    public function exportLayer(ReportFilterRequest $request): BinaryFileResponse
    {
        $filters = $request->filters();
        $rows = $this->reports->layer($filters);

        return $this->download(
            $rows,
            $this->layerColumns(),
            'layer-report',
            'Laporan Produksi Fase Layer',
            $request->exportFormat(),
            $this->exportMeta($filters)
        );
    }

    private function download(
        array $rows,
        array $columns,
        string $fileName,
        string $title,
        string $format,
        array $meta = []
    ): BinaryFileResponse {
        if ($format === 'pdf') {
            $path = $this->exports->pdf($rows, $columns, $title, $meta);

            return response()
                ->download($path, $fileName . '.pdf', ['Content-Type' => 'application/pdf'])
                ->deleteFileAfterSend();
        }

        $path = $this->exports->xlsx($rows, $columns, $fileName, $title, $meta);

        return response()
            ->download($path, $fileName . '.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend();
    }

    private function exportMeta(array $filters): array
    {
        return [
            'farm' => Farm::query()->whereKey($filters['farm_id'])->value('name') ?? '-',
            'flock' => !empty($filters['flock_id'])
                ? (Flock::query()->whereKey($filters['flock_id'])->value('name') ?? '-')
                : 'Semua Flock',
            'coop' => !empty($filters['coop_id'])
                ? (Coop::query()->whereKey($filters['coop_id'])->value('name') ?? '-')
                : 'Semua Kandang',
            'period' => ($filters['start_date'] ?? '-') . ' s/d ' . ($filters['end_date'] ?? '-'),
        ];
    }

    private function growerColumns(): array
    {
        return [
            'date' => 'Tanggal',
            'age_week' => 'Umur (Mgg)',
            'population' => 'Populasi',
            'mortality' => 'Mati',
            'culling' => 'Afkir',
            'mortality_percent' => 'Mortalitas (%)',
            'feed_total_kg' => 'Pakan (kg)',
            'feed_gram_per_bird' => 'Pakan/Ekor (g)',
            'water_total_l' => 'Air (L)',
            'water_ml_per_bird' => 'Air/Ekor (ml)',
            'actual_body_weight_g' => 'Bobot (g)',
            'temperature_c' => 'Suhu (°C)',
            'actual_uniformity_percent' => 'Uniformity (%)',
            'feed_name' => 'Nama Pakan',
            'medicine_vitamin' => 'Obat / Vitamin',
            'vaccine' => 'Vaksin',
            'notes' => 'Perlakuan / Catatan',
        ];
    }

    private function layerColumns(): array
    {
        return [
            'date' => 'Tanggal',
            'age_week' => 'Umur (Mgg)',
            'age_day' => 'Umur (Hr)',
            'population' => 'Populasi Awal',
            'mortality' => 'Mati',
            'current_population' => 'Populasi Akhir',
            'feed_total_kg' => 'Pakan (kg)',
            'feed_gram_per_bird' => 'Pakan/Ekor (g)',
            'water_total_l' => 'Air (L)',
            'water_ml_per_bird' => 'Air/Ekor (ml)',
            'normal_egg_count' => 'Telur Normal (btr)',
            'normal_egg_weight_kg' => 'Berat Normal (kg)',
            'sorted_egg_count' => 'Telur Sortir (btr)',
            'sorted_egg_weight_kg' => 'Berat Sortir (kg)',
            'broken_egg_count' => 'Telur Pecah (btr)',
            'broken_egg_weight_kg' => 'Berat Pecah (kg)',
            'spoiled_egg_count' => 'Telur Busuk (btr)',
            'spoiled_egg_weight_kg' => 'Berat Busuk (kg)',
            'avg_egg_weight_g' => 'Avg Egg (g)',
            'egg_weight_per_1000_birds' => 'Berat/1000 Ekor',
            'hen_day_production' => 'HDP (%)',
            'fcr' => 'FCR',
            'feed_name' => 'Nama Pakan',
            'medicine_vitamin' => 'Obat / Vitamin',
            'vaccine' => 'Vaksin',
            'notes' => 'Perlakuan / Catatan',
        ];
    }
}
