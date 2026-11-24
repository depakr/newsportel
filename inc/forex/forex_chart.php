<?php
/**
 * Dual-line SVG chart for FOREX buy/sell (no JS library).
 */
function halchal_forex_render_chart_svg(array $buySeries, array $sellSeries, $title = '', $width = 480, $height = 300) {
    $buySeries = array_values(array_filter($buySeries, function ($p) {
        return is_array($p) && isset($p['value']) && (float) $p['value'] > 0;
    }));
    $sellSeries = array_values(array_filter($sellSeries, function ($p) {
        return is_array($p) && isset($p['value']) && (float) $p['value'] > 0;
    }));
    if (count($buySeries) < 2 && count($sellSeries) < 2) {
        return '<p class="halchal-fx-chart-empty">चार्टका लागि कम्तीमा २ दिनको दर चाहिन्छ।</p>';
    }
    $series = count($buySeries) >= 2 ? $buySeries : $sellSeries;
    $padL = 58;
    $padR = 16;
    $padT = 36;
    $padB = 48;
    $plotW = $width - $padL - $padR;
    $plotH = $height - $padT - $padB;

    $values = array();
    foreach (array($buySeries, $sellSeries) as $set) {
        foreach ($set as $p) {
            $values[] = (float) $p['value'];
        }
    }
    if (empty($values)) {
        return '<p class="halchal-fx-chart-empty">चार्ट डाटा छैन।</p>';
    }
    $min = min($values);
    $max = max($values);
    if ($max <= $min) {
        $max = $min + 0.01;
    }
    $range = $max - $min;
    $minPad = $min - ($range * 0.12);
    $maxPad = $max + ($range * 0.12);
    $span = $maxPad - $minPad;
    if ($span <= 0) {
        $span = 1;
    }

    $pointCoords = function ($set) use ($padL, $plotW, $padT, $plotH, $minPad, $span) {
        $coords = array();
        $n = count($set);
        for ($i = 0; $i < $n; $i++) {
            $x = $padL + ($n === 1 ? $plotW / 2 : ($i / ($n - 1)) * $plotW);
            $v = (float) $set[$i]['value'];
            $y = $padT + $plotH - (($v - $minPad) / $span) * $plotH;
            $coords[] = array('x' => round($x, 2), 'y' => round($y, 2), 'value' => $v);
        }
        return $coords;
    };

    $svg = '<svg class="halchal-fx-chart-svg" viewBox="0 0 ' . (int) $width . ' ' . (int) $height . '" role="img" aria-label="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '">';
    $svg .= '<defs>';
    $svg .= '<linearGradient id="halchalFxBuyFill" x1="0" y1="0" x2="0" y2="1">';
    $svg .= '<stop offset="0%" stop-color="#e85d04" stop-opacity="0.28"/>';
    $svg .= '<stop offset="100%" stop-color="#e85d04" stop-opacity="0.02"/>';
    $svg .= '</linearGradient>';
    $svg .= '<linearGradient id="halchalFxSellFill" x1="0" y1="0" x2="0" y2="1">';
    $svg .= '<stop offset="0%" stop-color="#1d4ed8" stop-opacity="0.22"/>';
    $svg .= '<stop offset="100%" stop-color="#1d4ed8" stop-opacity="0.02"/>';
    $svg .= '</linearGradient>';
    $svg .= '</defs>';

    $svg .= '<rect x="' . $padL . '" y="' . $padT . '" width="' . $plotW . '" height="' . $plotH . '" class="halchal-fx-chart-plot-bg" rx="8"/>';

    for ($g = 0; $g <= 4; $g++) {
        $gy = $padT + ($g / 4) * $plotH;
        $gv = $maxPad - ($g / 4) * $span;
        $svg .= '<line x1="' . $padL . '" y1="' . round($gy, 1) . '" x2="' . ($width - $padR) . '" y2="' . round($gy, 1) . '" class="halchal-fx-chart-grid"/>';
        $svg .= '<text x="' . ($padL - 8) . '" y="' . round($gy + 4, 1) . '" text-anchor="end" class="halchal-fx-chart-axis-y">' . number_format($gv, 2) . '</text>';
    }

    $drawArea = function ($set, $fillId) use ($pointCoords, $padT, $plotH, &$svg) {
        if (count($set) < 2) {
            return;
        }
        $coords = $pointCoords($set);
        $bottom = $padT + $plotH;
        $path = 'M ' . $coords[0]['x'] . ',' . $bottom;
        foreach ($coords as $c) {
            $path .= ' L ' . $c['x'] . ',' . $c['y'];
        }
        $last = $coords[count($coords) - 1];
        $path .= ' L ' . $last['x'] . ',' . $bottom . ' Z';
        $svg .= '<path d="' . $path . '" fill="url(#' . $fillId . ')" stroke="none"/>';
    };
    $drawArea($buySeries, 'halchalFxBuyFill');
    $drawArea($sellSeries, 'halchalFxSellFill');

    $drawLine = function ($set, $class) use ($pointCoords, &$svg) {
        if (count($set) < 2) {
            return;
        }
        $coords = $pointCoords($set);
        $pts = array();
        foreach ($coords as $c) {
            $pts[] = $c['x'] . ',' . $c['y'];
        }
        $svg .= '<polyline points="' . implode(' ', $pts) . '" class="halchal-fx-chart-line halchal-fx-chart-line--' . $class . '" fill="none"/>';
        $last = $coords[count($coords) - 1];
        $svg .= '<circle cx="' . $last['x'] . '" cy="' . $last['y'] . '" r="4.5" class="halchal-fx-chart-dot halchal-fx-chart-dot--' . $class . '"/>';
        $svg .= '<circle cx="' . $last['x'] . '" cy="' . $last['y'] . '" r="7.5" class="halchal-fx-chart-dot-ring halchal-fx-chart-dot-ring--' . $class . '"/>';
    };
    $drawLine($buySeries, 'buy');
    $drawLine($sellSeries, 'sell');

    $firstDate = isset($series[0]['date']) ? $series[0]['date'] : '';
    $lastDate = isset($series[count($series) - 1]['date']) ? $series[count($series) - 1]['date'] : '';
    if ($firstDate !== '') {
        $svg .= '<text x="' . $padL . '" y="' . ($height - 14) . '" class="halchal-fx-chart-axis-x">' . htmlspecialchars(halchal_forex_short_date($firstDate), ENT_QUOTES, 'UTF-8') . '</text>';
    }
    if ($lastDate !== '' && $lastDate !== $firstDate) {
        $svg .= '<text x="' . ($width - $padR) . '" y="' . ($height - 14) . '" text-anchor="end" class="halchal-fx-chart-axis-x">' . htmlspecialchars(halchal_forex_short_date($lastDate), ENT_QUOTES, 'UTF-8') . '</text>';
    }

    $legendX = $padL + 8;
    $legendY = 14;
    $svg .= '<rect x="' . ($legendX - 6) . '" y="' . ($legendY - 11) . '" width="108" height="22" rx="11" class="halchal-fx-chart-legend-box"/>';
    $svg .= '<circle cx="' . ($legendX + 4) . '" cy="' . $legendY . '" r="4" class="halchal-fx-chart-legend-dot halchal-fx-chart-legend-dot--buy"/>';
    $svg .= '<text x="' . ($legendX + 12) . '" y="' . ($legendY + 4) . '" class="halchal-fx-chart-legend halchal-fx-chart-legend--buy">Buy</text>';
    $svg .= '<circle cx="' . ($legendX + 52) . '" cy="' . $legendY . '" r="4" class="halchal-fx-chart-legend-dot halchal-fx-chart-legend-dot--sell"/>';
    $svg .= '<text x="' . ($legendX + 60) . '" y="' . ($legendY + 4) . '" class="halchal-fx-chart-legend halchal-fx-chart-legend--sell">Sell</text>';
    $svg .= '</svg>';
    return $svg;
}

function halchal_forex_short_date($ymd) {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim((string) $ymd), $m)) {
        return $ymd;
    }
    return $m[1] . '-' . $m[2] . '-' . $m[3];
}
