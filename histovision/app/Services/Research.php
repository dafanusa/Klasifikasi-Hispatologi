<?php

namespace App\Services;

use Illuminate\Support\Facades\File;

class Research
{
    public const MODES = ['ResNet50', 'MobileNetV2', 'Ensemble'];

    public function labels(): array
    {
        $meta = File::json(base_path('../models/class_names.json'));

        return collect($meta['classes'])->mapWithKeys(fn ($key) => [$key => $meta['class_names_id'][$key]])->all();
    }

    public function summary(): array
    {
        $report = File::json(base_path('../reports/ringkasan.json'));
        $results = collect($report['results'])->keyBy(fn ($row) => explode(' ', $row['Model'])[0]);
        $best = $results->only(array_slice(self::MODES, 0, 2))->sortByDesc('F1 (macro)')->keys()->first();

        return ['report' => $report, 'results' => $results, 'best' => $best, 'labels' => $this->labels()];
    }

    public function perClass(): array
    {
        $tables = [];
        $labels = $this->labels();
        foreach (self::MODES as $mode) {
            $rows = file(base_path("../reports/classification_report_{$mode}.csv"), FILE_IGNORE_NEW_LINES);
            foreach ($rows as $line) {
                [$code, $precision, $recall, $f1, $support] = str_getcsv($line, ',', '"', '');
                if (isset($labels[$code])) {
                    $tables[$mode][$code] = compact('precision', 'recall', 'f1', 'support');
                }
            }
        }

        return $tables;
    }
}
