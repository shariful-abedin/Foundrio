<?php

/*
 * Tests for App\View\Components\Chart\Columns: the column chart on the reports
 * and dashboard pages. It turns rows of numbers into SVG bars and axis ticks.
 * This is a pure unit test: no database and no web request are needed.
 *
 * Run: php artisan test tests/Unit/View/Components/Chart/ColumnsTest.php
 */

use App\View\Components\Chart\Columns;

/**
 * A chart with two series, "Done" and "Open", and the given rows.
 *
 * @param  list<array<string, mixed>>  $rows
 */
function taskChart(array $rows, bool $currency = false): Columns
{
    return new Columns(
        series: [
            ['key' => 'done', 'label' => 'Done', 'class' => 'fill-emerald-500'],
            ['key' => 'open', 'label' => 'Open', 'class' => 'fill-amber-500'],
        ],
        rows: $rows,
        caption: 'Tasks per month',
        currency: $currency,
    );
}

describe('Columns::__construct', function () {
    // Expected: the baseline sits at 212 (240 high minus a 28-pixel bottom margin) and there is one group per row, in order.
    it('lays out one group of bars per row, in order', function () {
        $chart = taskChart([
            ['label' => 'Jan', 'done' => 3, 'open' => 1],
            ['label' => 'Feb', 'done' => 5, 'open' => 2],
        ]);

        expect($chart->baseline)->toBe(212.0)
            ->and(array_column($chart->groups, 'label'))->toBe(['Jan', 'Feb']);
    });

    // Expected: no rows gives no bars, but the axis still shows five ticks from 0 to 4.
    it('still draws an axis when there is no data', function () {
        $chart = taskChart([]);

        expect($chart->groups)->toBe([])
            ->and(array_column($chart->ticks, 'label'))->toBe(['0', '1', '2', '3', '4']);
    });
});

describe('Columns::format', function () {
    // Expected: counts use thousands separators: 1234567 → "1,234,567".
    it('formats counts with thousands separators', function () {
        expect(taskChart([['label' => 'Jan', 'done' => 1, 'open' => 0]])->format(1234567))->toBe('1,234,567');
    });

    // Expected: a money chart shows the amount in Bangladeshi taka with two decimals ("BDT" and "1,500.00").
    it('formats money in taka', function () {
        $formatted = taskChart([['label' => 'Jan', 'done' => 1, 'open' => 0]], currency: true)->format(1500);

        expect($formatted)->toContain('BDT')->toContain('1,500.00');
    });
});

describe('Columns::layout (private, via the constructor)', function () {
    // Expected: a largest count of 10 is rounded up to 12, so the ticks read 0, 3, 6, 9, 12 from bottom to top.
    it('rounds the count axis up to a multiple of four', function () {
        $chart = taskChart([['label' => 'Jan', 'done' => 10, 'open' => 4]]);

        expect(array_column($chart->ticks, 'label'))->toBe(['0', '3', '6', '9', '12'])
            ->and($chart->ticks[0]['y'])->toBe(212.0)
            ->and($chart->ticks[4]['y'])->toBe(12.0);
    });

    // Expected: a zero value gets no bar, but the tooltip still lists every series: "Jan — Done: 3 · Open: 0".
    it('skips empty bars but lists every series in the tooltip', function () {
        $chart = taskChart([['label' => 'Jan', 'done' => 3, 'open' => 0]]);

        expect($chart->groups[0]['bars'])->toHaveCount(1)
            ->and($chart->groups[0]['tooltip'])->toBe('Jan — Done: 3 · Open: 0');
    });
});

describe('Columns::barPath (private, via the constructor)', function () {
    // Expected: the tallest bar starts on the baseline (y = 212) and reaches the top of the plot (y = 12).
    it('draws the tallest bar from the baseline to the top of the chart', function () {
        $chart = taskChart([['label' => 'Jan', 'done' => 4, 'open' => 0]]);
        $path = $chart->groups[0]['bars'][0]['path'];

        expect($path)->toStartWith('M')->toContain(',212.00 ')->toContain(',12.00 ')->toEndWith('Z');
    });

    // Expected: a very short bar is rounded only as much as its own height, so it does not poke below the baseline.
    it('limits the rounded corner to the height of a very short bar', function () {
        $chart = taskChart([['label' => 'Jan', 'done' => 2, 'open' => 400]]);
        $shortBar = $chart->groups[0]['bars'][0]['path'];

        // Height 1 px → corner radius 1 px → the straight side ends on the baseline: "V212.00".
        expect($shortBar)->toContain(' V212.00 Q');
    });
});

describe('Columns::niceMaximum (private, via a money chart)', function () {
    // Expected: 7,300 taka rounds up to 10,000, so the ticks read 0, 2.5K, 5K, 7.5K, 10K.
    it('rounds the money axis up to a readable maximum', function () {
        $chart = taskChart([['label' => 'Jan', 'done' => 7300, 'open' => 0]], currency: true);

        expect(array_column($chart->ticks, 'label'))->toBe(['0', '2.5K', '5K', '7.5K', '10K']);
    });

    // Expected: 230 rounds to 250 (2.5 × 100), and an empty money chart falls back to a maximum of 4.
    it('uses the 2.5 step and falls back to 4 when everything is zero', function () {
        $small = taskChart([['label' => 'Jan', 'done' => 230, 'open' => 0]], currency: true);
        $empty = taskChart([['label' => 'Jan', 'done' => 0, 'open' => 0]], currency: true);

        expect(end($small->ticks)['label'])->toBe('250')
            ->and(array_column($empty->ticks, 'label'))->toBe(['0', '1', '2', '3', '4']);
    });
});
