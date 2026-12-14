<?php

namespace App\Modules\Stunting\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Stunting\Jobs\ImportStuntingFileJob;
use App\Modules\Stunting\Services\ImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImportController extends Controller
{
    public function __construct(protected ImportService $service) {}

    /**
     * Longgarkan limit PHP khusus proses import (file besar bisa ribuan baris).
     * Ini hanya berlaku untuk request ini, tidak mengubah limit global aplikasi.
     */
    private function relaxLimits(): void
    {
        @ini_set('memory_limit', '512M');
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);
    }

    /**
     * Unduh berkas template Excel lengkap (semua kolom) untuk import data Stunting.
     */
    public function downloadTemplate()
    {
        $filePath = $this->service->generateTemplate();
        $filename = 'Template_Import_Stunting_' . date('Ymd_His') . '.xlsx';

        return response()->download($filePath, $filename)->deleteFileAfterSend(true);
    }

    /**
     * Parse and preview an uploaded Excel file before confirmation.
     */
    public function preview(Request $request)
    {
        $this->relaxLimits();

        $request->validate([
            'file' => 'required|file|extensions:xlsx,xls,sql|max:51200',
        ]);

        $file     = $request->file('file');
        $filename = 'stunting_import_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
        $stored   = $file->storeAs('temp_imports', $filename, 'local');
        $fullPath = Storage::disk('local')->path($stored);

        try {
            $preview                   = $this->service->previewFile($fullPath);
            $preview['temp_token']     = $stored;
            $preview['original_name']  = $file->getClientOriginalName();

            return response()->json(['success' => true, 'data' => $preview]);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($stored);
            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca file: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Commit and import data from previewed file into the database.
     */
    public function commit(Request $request)
    {
        $this->relaxLimits();

        $request->validate(['temp_token' => 'required|string']);

        $tempPath = $request->input('temp_token');

        if (!Storage::disk('local')->exists($tempPath)) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi import kedaluwarsa atau file tidak ditemukan. Silakan upload ulang.',
            ], 404);
        }

        $fullPath = Storage::disk('local')->path($tempPath);

        try {
            $result = $this->service->importFile($fullPath);
            Storage::disk('local')->delete($tempPath);

            return response()->json([
                'success' => true,
                'message' => "Berhasil mengimpor {$result['total']} data balita stunting ({$result['inserted']} baru, {$result['updated']} diperbarui).",
                'result'  => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses import: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Bulk import: process multiple Excel files in one request.
     * Accepts files[] array, imports each immediately, and returns a per-file summary.
     *
     * Hybrid: berkas kecil diproses sinkron (cepat), berkas besar otomatis dilempar
     * ke queue + batch agar request tidak timeout / koneksi DB tidak terputus.
     */
    public function bulkImport(Request $request)
    {
        $this->relaxLimits();

        $request->validate([
            'files'   => 'required|array|min:1|max:20',
            'files.*' => 'required|file|extensions:xlsx,xls,sql|max:51200',
        ]);

        // Simpan semua berkas lebih dulu, lalu tentukan jalur (sinkron vs queue)
        // berdasarkan total ukuran.
        $stored    = [];
        $totalSize = 0;

        foreach ($request->file('files') as $file) {
            $filename = 'stunting_bulk_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $storedPath = $file->storeAs('temp_imports', $filename, 'local');
            $size       = $file->getSize() ?: 0;

            $stored[]   = ['path' => $storedPath, 'name' => $file->getClientOriginalName()];
            $totalSize += $size;
        }

        $threshold = (int) env('STUNTING_IMPORT_ASYNC_THRESHOLD_BYTES', 1048576);

        if ($totalSize > $threshold) {
            return $this->dispatchBulkBatch($stored);
        }

        $results = [];
        $totalIn = 0;
        $totalUp = 0;

        foreach ($stored as $item) {
            $fullPath = Storage::disk('local')->path($item['path']);

            try {
                $result = $this->service->importFile($fullPath);
                Storage::disk('local')->delete($item['path']);

                $results[] = [
                    'file'     => $item['name'],
                    'success'  => true,
                    'total'    => $result['total'],
                    'inserted' => $result['inserted'],
                    'updated'  => $result['updated'],
                    'message'  => "{$result['total']} data ({$result['inserted']} baru, {$result['updated']} diperbarui)",
                ];
                $totalIn += $result['inserted'];
                $totalUp += $result['updated'];
            } catch (\Throwable $e) {
                Storage::disk('local')->delete($item['path']);
                $results[] = [
                    'file'    => $item['name'],
                    'success' => false,
                    'message' => 'Gagal: ' . $e->getMessage(),
                ];
            }
        }

        $totalFiles = count($results);
        $failCount  = count(array_filter($results, fn($r) => !$r['success']));

        return response()->json([
            'success'     => $failCount < $totalFiles,
            'message'     => "Selesai memproses {$totalFiles} file. Total " . ($totalIn + $totalUp) .
                             " data ({$totalIn} baru, {$totalUp} diperbarui)" .
                             ($failCount > 0 ? ", {$failCount} file gagal." : "."),
            'results'     => $results,
            'grand_total' => $totalIn + $totalUp,
            'inserted'    => $totalIn,
            'updated'     => $totalUp,
            'failed'      => $failCount,
        ]);
    }

    /**
     * Lempar berkas-berkas besar ke queue dalam satu batch agar diproses di background.
     *
     * @param  array<int, array{path: string, name: string}>  $stored
     */
    private function dispatchBulkBatch(array $stored)
    {
        $jobs = array_map(
            fn($item) => new ImportStuntingFileJob($item['path'], $item['name']),
            $stored
        );

        $batch = Bus::batch($jobs)
            ->name('Stunting Import')
            ->allowFailures()
            ->dispatch();

        Cache::forget(ImportStuntingFileJob::cacheKey($batch->id));

        return response()->json([
            'success'     => true,
            'async'       => true,
            'batch_id'    => $batch->id,
            'total_files' => count($stored),
            'message'     => 'Berkas besar terdeteksi. Import diproses di background.',
        ]);
    }

    /**
     * Status progress sebuah batch import (untuk polling dari UI).
     */
    public function batchStatus(string $batchId)
    {
        $batch = Bus::findBatch($batchId);

        if (!$batch) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi import tidak ditemukan atau sudah kedaluwarsa.',
            ], 404);
        }

        $results  = Cache::get(ImportStuntingFileJob::cacheKey($batchId), []);
        $inserted = array_sum(array_column($results, 'inserted'));
        $updated  = array_sum(array_column($results, 'updated'));

        return response()->json([
            'success'   => true,
            'finished'  => $batch->finished(),
            'cancelled' => (bool) $batch->cancelledAt,
            'progress'  => $batch->progress(),
            'processed' => $batch->processedJobs(),
            'total'     => $batch->totalJobs,
            'failed'    => $batch->failedJobs,
            'inserted'  => $inserted,
            'updated'   => $updated,
            'results'   => array_values($results),
        ]);
    }
}
