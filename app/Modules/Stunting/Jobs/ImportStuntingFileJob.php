<?php

namespace App\Modules\Stunting\Jobs;

use App\Modules\Stunting\Services\ImportService;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Memproses satu berkas import Stunting di background (queue).
 *
 * Dipakai oleh Bus::batch() saat berkas terlalu besar untuk diproses sinkron.
 * Hasil tiap berkas disimpan ke cache agar endpoint progress bisa menampilkannya.
 */
class ImportStuntingFileJob implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Batas waktu satu job (detik). Harus < REDIS_QUEUE_RETRY_AFTER. */
    public int $timeout = 900;

    /** Coba ulang bila gagal (import bersifat idempoten / upsert). */
    public int $tries = 3;

    /** Jeda antar percobaan ulang (detik). */
    public int $backoff = 30;

    /**
     * @param  string  $storedPath  Path relatif pada disk "local" (folder temp_imports).
     * @param  string  $originalName  Nama asli berkas untuk ditampilkan di UI.
     */
    public function __construct(
        public string $storedPath,
        public string $originalName,
    ) {}

    public function handle(ImportService $service): void
    {
        // Selaraskan limit dengan jalur sinkron (ImportController::relaxLimits).
        @ini_set('memory_limit', '512M');
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);

        $disk     = Storage::disk('local');
        $fullPath = $disk->path($this->storedPath);

        $result = $service->importFile($fullPath);

        $this->record([
            'file'     => $this->originalName,
            'success'  => true,
            'total'    => $result['total'],
            'inserted' => $result['inserted'],
            'updated'  => $result['updated'],
            'message'  => "{$result['total']} data ({$result['inserted']} baru, {$result['updated']} diperbarui)",
        ]);

        // Hapus berkas hanya setelah sukses, agar percobaan ulang masih punya sumbernya.
        $disk->delete($this->storedPath);
    }

    public function failed(Throwable $e): void
    {
        $this->record([
            'file'     => $this->originalName,
            'success'  => false,
            'total'    => 0,
            'inserted' => 0,
            'updated'  => 0,
            'message'  => 'Gagal: ' . $e->getMessage(),
        ]);

        Storage::disk('local')->delete($this->storedPath);
    }

    /**
     * Simpan hasil berkas ini ke cache yang terikat pada id batch.
     */
    private function record(array $entry): void
    {
        if (!$this->batchId) {
            return;
        }

        $key     = self::cacheKey($this->batchId);
        $results = Cache::get($key, []);
        $results[] = $entry;
        Cache::put($key, $results, now()->addHours(6));
    }

    /**
     * Kunci cache hasil import per batch (dipakai juga oleh controller).
     */
    public static function cacheKey(string $batchId): string
    {
        return 'stunting_import_batch:' . $batchId;
    }
}
