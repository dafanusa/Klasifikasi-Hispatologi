<?php

namespace Tests\Unit;

use App\Services\Research;
use Tests\TestCase;

class ResearchTest extends TestCase
{
    public function test_notebook_artifacts_are_consistent(): void
    {
        $research = new Research;
        $summary = $research->summary();
        $report = $summary['report'];
        $this->assertSame($report['n_images'], array_sum($report['split']));
        $this->assertSame($report['classes'], array_keys($research->labels()));
        $this->assertSame(Research::MODES, $summary['results']->keys()->all());
        foreach ($research->perClass() as $mode => $rows) {
            $this->assertSame($report['classes'], array_keys($rows));
            $this->assertSame($report['split']['test'], (int) array_sum(array_column($rows, 'support')));
            $this->assertEqualsWithDelta($summary['results'][$mode]['F1 (macro)'],
                array_sum(array_column($rows, 'f1')) / count($rows), 1e-8);
        }
    }
}
