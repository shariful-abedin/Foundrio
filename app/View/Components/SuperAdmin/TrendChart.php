<?php

namespace App\View\Components\SuperAdmin;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Number;
use Illuminate\View\Component;

/**
 * A line chart with a soft area wash, e.g. revenue and expenses per month,
 * drawn as inline SVG (inline styles are blocked by the CSP). Geometry is
 * computed here so the template only places shapes. One y-axis, 2px lines,
 * a hairline grid, a legend for two or more series, one keyboard-focusable
 * hover target per period with a tooltip, and the same figures in a table.
 */
class TrendChart extends Component
{
    public const WIDTH = 720;

    public const HEIGHT = 250;

    private const TOP = 14;

    private const BOTTOM = 30;

    private const LEFT = 52;

    private const RIGHT = 14;

    /**
     * @var list<array{key: string, label: string, stroke: string, fill: string, dot: string, swatch: string, line: string, area: string, points: list<array{x: float, y: float}>}>
     */
    public array $lines = [];

    /**
     * @var list<array{label: string, x: float, hitX: float, hitWidth: float, tooltip: string, showLabel: bool, dots: list<array{x: float, y: float, class: string}>}>
     */
    public array $periods = [];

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
     * @param  list<array{key: string, label: string, color: int}>  $series  in fixed colour order; color is the series slot 1–4
     * @param  list<array<string, mixed>>  $rows  each with a `label` and a number per series key
     */
    public function __construct(
        public array $series,
        public array $rows,
        public string $caption,
        public bool $currency = true,
    ) {
        $this->baseline = self::HEIGHT - self::BOTTOM;
        $this->layout();
    }

    public function format(int|float $value): string
    {
        return $this->currency ? 'BDT '.Number::format($value, 0) : Number::format($value);
    }

    private function layout(): void
    {
        $plotHeight = $this->baseline - self::TOP;
        $plotWidth = self::WIDTH - self::LEFT - self::RIGHT;
        $count = count($this->rows);
        $largest = 0.0;

        foreach ($this->rows as $row) {
            foreach ($this->series as $series) {
                $largest = max($largest, (float) ($row[$series['key']] ?? 0));
            }
        }

        $max = $this->niceMaximum($largest);

        foreach (range(0, 4) as $step) {
            $value = $max / 4 * $step;
            $this->ticks[] = [
                'y' => round($this->baseline - ($value / $max) * $plotHeight, 2),
                'label' => $this->currency ? Number::abbreviate($value, maxPrecision: 1) : Number::format($value),
            ];
        }

        $xFor = fn (int $index): float => $count <= 1
            ? self::LEFT + $plotWidth / 2
            : self::LEFT + $plotWidth * $index / ($count - 1);
        $yFor = fn (float $value): float => round($this->baseline - ($value / $max) * $plotHeight, 2);

        foreach ($this->series as $series) {
            $slot = max(1, min(4, (int) $series['color']));
            $points = [];

            foreach ($this->rows as $index => $row) {
                $points[] = ['x' => round($xFor($index), 2), 'y' => $yFor((float) ($row[$series['key']] ?? 0))];
            }

            $line = collect($points)->map(fn (array $point, int $index): string => ($index === 0 ? 'M' : 'L').$point['x'].','.$point['y'])->implode(' ');
            $area = $points === [] ? '' : $line.' L'.end($points)['x'].','.$this->baseline.' L'.$points[0]['x'].','.$this->baseline.' Z';

            $this->lines[] = [
                'key' => $series['key'],
                'label' => $series['label'],
                'stroke' => "stroke-series-{$slot}",
                'fill' => "fill-series-{$slot}/10",
                'dot' => "fill-series-{$slot}",
                'swatch' => "bg-series-{$slot}",
                'line' => $line,
                'area' => $area,
                'points' => $points,
            ];
        }

        $band = $count <= 1 ? $plotWidth : $plotWidth / ($count - 1);
        $labelEvery = $count > 12 ? (int) ceil($count / 12) : 1;

        foreach ($this->rows as $index => $row) {
            $x = $xFor($index);
            $hitX = max(self::LEFT - 6, $x - $band / 2);
            $hitRight = min(self::WIDTH - self::RIGHT + 6, $x + $band / 2);

            $this->periods[] = [
                'label' => (string) $row['label'],
                'x' => round($x, 2),
                'hitX' => round($hitX, 2),
                'hitWidth' => round($hitRight - $hitX, 2),
                'showLabel' => $index % $labelEvery === 0 || $index === $count - 1,
                'tooltip' => $row['label'].' — '.collect($this->series)
                    ->map(fn (array $series): string => $series['label'].': '.$this->format((float) ($row[$series['key']] ?? 0)))
                    ->implode(' · '),
                'dots' => collect($this->lines)->map(fn (array $line): array => [
                    'x' => $line['points'][$index]['x'],
                    'y' => $line['points'][$index]['y'],
                    'class' => $line['dot'],
                ])->all(),
            ];
        }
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
        return view('components.super-admin.trend-chart');
    }
}
