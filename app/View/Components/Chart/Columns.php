<?php

namespace App\View\Components\Chart;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Number;
use Illuminate\View\Component;

/**
 * A grouped column chart drawn as inline SVG, e.g. revenue and expenses per
 * month. Geometry is computed here so the template only places shapes.
 * Bars are capped at 24px, rounded at the data end and square at the
 * baseline, with a 2px gap between bars of a group. Each group is one
 * keyboard-focusable hover target with a tooltip, and the same numbers are
 * available in a data table beneath the chart.
 */
class Columns extends Component
{
    public const WIDTH = 640;

    public const HEIGHT = 240;

    private const TOP = 12;

    private const BOTTOM = 28;

    private const LEFT = 64;

    private const RIGHT = 8;

    private const MAX_BAR = 24;

    private const BAR_GAP = 2;

    /**
     * @var list<array{label: string, x: float, width: float, tooltip: string, bars: list<array{path: string, class: string}>}>
     */
    public array $groups = [];

    /**
     * @var list<array{y: float, label: string}>
     */
    public array $ticks = [];

    public float $baseline;

    public int $width = self::WIDTH;

    public int $height = self::HEIGHT;

    public int $plotLeft = self::LEFT;

    public int $plotRight = self::WIDTH - self::RIGHT;

    /**
     * @param  list<array{key: string, label: string, class: string}>  $series  in fixed colour order
     * @param  list<array<string, mixed>>  $rows  each with a `label` and a number per series key
     * @param  bool  $currency  whether values are amounts in taka
     */
    public function __construct(
        public array $series,
        public array $rows,
        public string $caption,
        public bool $currency = false,
    ) {
        $this->baseline = self::HEIGHT - self::BOTTOM;
        $this->layout();
    }

    public function format(int|float $value): string
    {
        return $this->currency ? Number::currency($value, 'BDT') : number_format($value);
    }

    private function layout(): void
    {
        $plotHeight = $this->baseline - self::TOP;
        $plotWidth = self::WIDTH - self::LEFT - self::RIGHT;
        $largest = max([0, ...collect($this->rows)->flatMap(fn (array $row) => collect($this->series)->map(fn (array $series) => (float) $row[$series['key']]))->all()]);
        // Counts step in whole numbers: four ticks of at least 1 each.
        $max = $this->currency ? $this->niceMaximum($largest) : max(4, (int) ceil($largest / 4) * 4);

        foreach (range(0, 4) as $step) {
            $value = $max / 4 * $step;
            $this->ticks[] = [
                'y' => round($this->baseline - ($value / $max) * $plotHeight, 2),
                'label' => $this->currency ? Number::abbreviate($value, maxPrecision: 1) : number_format($value),
            ];
        }

        $count = max(1, count($this->rows));
        $band = $plotWidth / $count;
        $seriesCount = max(1, count($this->series));
        $barWidth = min(self::MAX_BAR, ($band * 0.7 - self::BAR_GAP * ($seriesCount - 1)) / $seriesCount);
        $groupWidth = $barWidth * $seriesCount + self::BAR_GAP * ($seriesCount - 1);

        foreach ($this->rows as $index => $row) {
            $bandStart = self::LEFT + $band * $index;
            $groupStart = $bandStart + ($band - $groupWidth) / 2;
            $bars = [];

            foreach ($this->series as $position => $series) {
                $value = (float) $row[$series['key']];
                $height = $max > 0 ? ($value / $max) * $plotHeight : 0;

                if ($height <= 0) {
                    continue;
                }

                $bars[] = [
                    'path' => $this->barPath($groupStart + $position * ($barWidth + self::BAR_GAP), $barWidth, $height),
                    'class' => $series['class'],
                ];
            }

            $this->groups[] = [
                'label' => (string) $row['label'],
                'x' => round($bandStart, 2),
                'width' => round($band, 2),
                'tooltip' => $row['label'].' — '.collect($this->series)
                    ->map(fn (array $series): string => $series['label'].': '.$this->format((float) $row[$series['key']]))
                    ->implode(' · '),
                'bars' => $bars,
            ];
        }
    }

    /**
     * A column rounded at its top (the data end) and square at the baseline.
     */
    private function barPath(float $x, float $width, float $height): string
    {
        $top = $this->baseline - $height;
        $radius = min(4, $width / 2, $height);

        return sprintf(
            'M%1$.2f,%2$.2f V%3$.2f Q%1$.2f,%4$.2f %5$.2f,%4$.2f H%6$.2f Q%7$.2f,%4$.2f %7$.2f,%3$.2f V%2$.2f Z',
            $x, $this->baseline, $top + $radius, $top, $x + $radius, $x + $width - $radius, $x + $width,
        );
    }

    /**
     * Rounds the largest value up to 1, 2, 2.5 or 5 times a power of ten so
     * the axis ticks are readable.
     */
    private function niceMaximum(float $value): float
    {
        if ($value <= 0) {
            return 4;
        }

        $magnitude = 10 ** floor(log10($value));

        foreach ([1, 2, 2.5, 5, 10] as $step) {
            if ($value <= $step * $magnitude) {
                return $step * $magnitude;
            }
        }

        return 10 * $magnitude;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.chart.columns');
    }
}
