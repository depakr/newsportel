<?php
/**
 * Shared hourly / daily forecast markup (PHP + geo JS use same structure).
 */

if (!function_exists('wx_weekday_np')) {
    function wx_weekday_np($dateStr) {
        $map = array('आइत', 'सोम', 'मङ्गल', 'बुध', 'बिही', 'शुक्र', 'शनि');
        $ts = strtotime($dateStr . 'T12:00:00');
        if ($ts === false) {
            return '';
        }
        return $map[(int) date('w', $ts)];
    }
}

if (!function_exists('wx_is_today')) {
    function wx_is_today($dateStr) {
        $tz = new DateTimeZone('Asia/Kathmandu');
        $today = (new DateTime('now', $tz))->format('Y-m-d');
        return $dateStr === $today;
    }
}

if (!function_exists('wx_format_day_heading')) {
    function wx_format_day_heading($dateStr) {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
            return array('week' => '', 'date' => $dateStr, 'is_today' => false);
        }
        $isToday = wx_is_today($dateStr);
        $ts = strtotime($dateStr . 'T12:00:00');
        return array(
            'week' => $isToday ? 'आज' : wx_weekday_np($dateStr),
            'date' => date('M j', $ts),
            'is_today' => $isToday,
        );
    }
}

if (!function_exists('wx_daily_temp_range')) {
    function wx_daily_temp_range(array $days) {
        $min = null;
        $max = null;
        foreach ($days as $day) {
            if ($day['temp_min'] !== null) {
                $min = ($min === null) ? $day['temp_min'] : min($min, $day['temp_min']);
            }
            if ($day['temp_max'] !== null) {
                $max = ($max === null) ? $day['temp_max'] : max($max, $day['temp_max']);
            }
        }
        if ($min === null || $max === null || $max <= $min) {
            return array('min' => 0, 'max' => 30);
        }
        return array('min' => $min, 'max' => $max);
    }
}

if (!function_exists('wx_temp_bar_width')) {
    function wx_temp_bar_width($low, $high, $rangeMin, $rangeMax) {
        $span = $rangeMax - $rangeMin;
        if ($span <= 0 || $low === null || $high === null) {
            return 50;
        }
        $left = (($low - $rangeMin) / $span) * 100;
        $width = (($high - $low) / $span) * 100;
        return array(
            'left' => max(0, min(100, round($left, 1))),
            'width' => max(8, min(100, round($width, 1))),
        );
    }
}

if (!function_exists('wx_is_hour_now')) {
    function wx_is_hour_now($timeStr) {
        $ts = strtotime($timeStr);
        if ($ts === false) {
            return false;
        }
        $tz = new DateTimeZone('Asia/Kathmandu');
        $now = new DateTime('now', $tz);
        $hour = new DateTime('@' . $ts);
        $hour->setTimezone($tz);
        return $now->format('Y-m-d H') === $hour->format('Y-m-d H');
    }
}

if (!function_exists('wx_render_hourly_forecast')) {
    function wx_render_hourly_forecast(array $hours) {
        if (empty($hours)) {
            return '';
        }
        ob_start();
        ?>
        <section class="halchal-wx-panel halchal-wx-panel--hourly" aria-label="२४ घण्टाको पूर्वानुमान">
            <div class="halchal-wx-panel__head">
                <h3 class="halchal-wx-panel__title">२४ घण्टा</h3>
                <p class="halchal-wx-panel__sub">अर्को २४ घण्टाको प्रति घण्टा पूर्वानुमान · ← स्क्रोल गर्नुहोस्</p>
            </div>
            <div class="halchal-wx-hourly-wrap">
                <div class="halchal-wx-hourly">
                    <?php foreach ($hours as $h): ?>
                    <?php
                    $hm = wx_weather_meta(isset($h['code']) ? $h['code'] : 0);
                    $isNow = wx_is_hour_now(isset($h['time']) ? $h['time'] : '');
                    $timeLabel = $isNow ? 'अहिले' : date('H:i', strtotime($h['time']));
                    $precip = isset($h['precip_prob']) ? (int) $h['precip_prob'] : null;
                    ?>
                    <div class="halchal-wx-hour<?php echo $isNow ? ' halchal-wx-hour--now' : ''; ?>">
                        <span class="halchal-wx-hour__time"><?php echo htmlspecialchars($timeLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="halchal-wx-hour__icon" aria-hidden="true"><?php echo $hm['icon']; ?></span>
                        <strong class="halchal-wx-hour__temp"><?php echo $h['temp'] !== null ? htmlspecialchars(number_format($h['temp'], 0) . '°', ENT_QUOTES, 'UTF-8') : '—'; ?></strong>
                        <?php if ($precip !== null && $precip > 0): ?>
                        <span class="halchal-wx-hour__rain">💧 <?php echo (int) $precip; ?>%</span>
                        <?php else: ?>
                        <span class="halchal-wx-hour__rain halchal-wx-hour__rain--dry">—</span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('wx_render_daily_forecast')) {
    function wx_render_daily_forecast(array $days) {
        if (empty($days)) {
            return '';
        }
        $range = wx_daily_temp_range($days);
        ob_start();
        ?>
        <section class="halchal-wx-panel halchal-wx-panel--daily" aria-label="दैनिक पूर्वानुमान">
            <div class="halchal-wx-panel__head">
                <h3 class="halchal-wx-panel__title"><?php echo count($days); ?> दिन पूर्वानुमान</h3>
                <p class="halchal-wx-panel__sub">उच्च / न्यून तापक्रम र वर्षाको सम्भावना</p>
            </div>
            <div class="halchal-wx-daily">
                <?php foreach ($days as $day): ?>
                <?php
                $dm = wx_weather_meta(isset($day['code']) ? $day['code'] : 0);
                $head = wx_format_day_heading($day['date']);
                $bar = wx_temp_bar_width($day['temp_min'], $day['temp_max'], $range['min'], $range['max']);
                $precip = isset($day['precip_prob']) ? (int) $day['precip_prob'] : null;
                ?>
                <article class="halchal-wx-day<?php echo $head['is_today'] ? ' halchal-wx-day--today' : ''; ?>">
                    <p class="halchal-wx-day__week"><?php echo htmlspecialchars($head['week'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="halchal-wx-day__date"><?php echo htmlspecialchars($head['date'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <div class="halchal-wx-day__icon-wrap">
                        <span class="halchal-wx-day__icon" aria-hidden="true"><?php echo $dm['icon']; ?></span>
                    </div>
                    <p class="halchal-wx-day__label"><?php echo htmlspecialchars($dm['label_np'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <div class="halchal-wx-day__bar-track" aria-hidden="true">
                        <span class="halchal-wx-day__bar-fill" style="left:<?php echo $bar['left']; ?>%;width:<?php echo $bar['width']; ?>%"></span>
                    </div>
                    <div class="halchal-wx-day__temps">
                        <span class="halchal-wx-day__max" title="अधिकतम"><?php echo $day['temp_max'] !== null ? htmlspecialchars(number_format($day['temp_max'], 0) . '°', ENT_QUOTES, 'UTF-8') : '—'; ?></span>
                        <span class="halchal-wx-day__min" title="न्यूनतम"><?php echo $day['temp_min'] !== null ? htmlspecialchars(number_format($day['temp_min'], 0) . '°', ENT_QUOTES, 'UTF-8') : '—'; ?></span>
                    </div>
                    <?php if ($precip !== null && $precip > 0): ?>
                    <span class="halchal-wx-day__rain">💧 <?php echo (int) $precip; ?>%</span>
                    <?php else: ?>
                    <span class="halchal-wx-day__rain halchal-wx-day__rain--dry">सुख्खा</span>
                    <?php endif; ?>
                </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }
}
