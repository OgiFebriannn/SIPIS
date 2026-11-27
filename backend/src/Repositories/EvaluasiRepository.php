<?php
declare(strict_types=1);

namespace Sipis\Repositories;

use Sipis\Core\Database as DB;

final class EvaluasiRepository
{
    public function create(array $e): int
    {
        return DB::insert('INSERT INTO evaluasi (k, seed, jumlah_data, model_penuh_id, model_pruning_id, jenis_terpilih,
            akurasi_penuh, std_penuh, akurasi_pruning, std_pruning, precision_macro, recall_macro,
            confusion_json, per_fold_json, per_kelas_json, dijalankan_oleh) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
            $e['k'], $e['seed'], $e['jumlah_data'], $e['model_penuh_id'], $e['model_pruning_id'], $e['jenis_terpilih'],
            $e['akurasi_penuh'], $e['std_penuh'], $e['akurasi_pruning'], $e['std_pruning'], $e['precision_macro'], $e['recall_macro'],
            ModelRepository::json($e['confusion']), ModelRepository::json($e['per_fold']), ModelRepository::json($e['per_kelas']),
            $e['dijalankan_oleh'] ?: null,
        ]);
    }

    public function terakhir(): ?array
    {
        $e = DB::one('SELECT * FROM evaluasi ORDER BY id DESC LIMIT 1');
        if (!$e) {
            return null;
        }
        foreach (['id', 'k', 'seed', 'jumlah_data'] as $k) {
            $e[$k] = (int) $e[$k];
        }
        foreach (['akurasi_penuh', 'std_penuh', 'akurasi_pruning', 'std_pruning', 'precision_macro', 'recall_macro'] as $k) {
            $e[$k] = (float) $e[$k];
        }
        $e['model_penuh_id'] = $e['model_penuh_id'] !== null ? (int) $e['model_penuh_id'] : null;
        $e['model_pruning_id'] = $e['model_pruning_id'] !== null ? (int) $e['model_pruning_id'] : null;
        $e['confusion'] = json_decode($e['confusion_json'], true);
        $e['per_fold'] = json_decode($e['per_fold_json'], true);
        $e['per_kelas'] = json_decode($e['per_kelas_json'], true);
        unset($e['confusion_json'], $e['per_fold_json'], $e['per_kelas_json']);
        return $e;
    }
}
