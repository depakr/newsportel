<?php
if (!isset($patroData) || !is_array($patroData)) {
    return;
}
$todayBs = isset($patroData['today_bs']) && is_array($patroData['today_bs']) ? $patroData['today_bs'] : array();
$upcoming = isset($patroData['upcoming']) && is_array($patroData['upcoming']) ? $patroData['upcoming'] : array();
$holidays = isset($patroData['holidays']) && is_array($patroData['holidays']) ? $patroData['holidays'] : array();
$monthDays = isset($patroData['month_days']) && is_array($patroData['month_days']) ? $patroData['month_days'] : array();
$todayAd = isset($patroData['today_ad']) ? $patroData['today_ad'] : date('Y-m-d');
$syncedAt = isset($patroData['synced_at']) ? $patroData['synced_at'] : '';
$pageUrl = rtrim(SITE_URL, '/') . '/patro.php';
$patroSettings = isset($patroSettings) && is_array($patroSettings) ? $patroSettings : (isset($obj) ? $obj->getSiteSettings() : array());
$patroShare = patro_get_social_share_data($patroData, $pageUrl, $patroSettings);

$bsYear = isset($todayBs['year']) ? (int) $todayBs['year'] : 0;
$bsMonth = isset($todayBs['month']) ? (int) $todayBs['month'] : 0;
$bsDay = isset($todayBs['date']) ? (int) $todayBs['date'] : 0;
$monthHolidayMap = ($bsYear && $bsMonth) ? patro_month_holiday_map($holidays, $bsYear, $bsMonth) : array();
$totalHolidays = count($holidays);
$nextHoliday = !empty($upcoming) ? $upcoming[0] : null;
$weekdays = array('आइत', 'सोम', 'मंगल', 'बुध', 'बिही', 'शुक्र', 'शनि');
?>
<div class="halchal-patro" data-patro-root>
    <div class="halchal-patro-hero">
        <div class="halchal-patro-today">
            <span class="halchal-patro-today__eyebrow">आजको मिति</span>
            <div class="halchal-patro-today__main">
                <span class="halchal-patro-today__daynum" aria-hidden="true"><?php echo $bsDay > 0 ? (int) $bsDay : '—'; ?></span>
                <div class="halchal-patro-today__meta">
                    <strong class="halchal-patro-today__bs"><?php echo htmlspecialchars(patro_format_bs($todayBs), ENT_QUOTES, 'UTF-8'); ?></strong>
                    <?php if (!empty($todayBs['day'])): ?>
                    <span class="halchal-patro-today__weekday"><?php echo htmlspecialchars($todayBs['day'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endif; ?>
                    <span class="halchal-patro-today__ad">ई.सं. <?php echo htmlspecialchars(patro_format_ad_display($todayAd), ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            </div>
        </div>

        <div class="halchal-patro-stats">
            <div class="halchal-patro-stat">
                <span class="halchal-patro-stat__value"><?php echo (int) $totalHolidays; ?></span>
                <span class="halchal-patro-stat__label">वर्षभरका बिदा / पर्व</span>
            </div>
            <?php if (is_array($nextHoliday)): ?>
            <div class="halchal-patro-stat halchal-patro-stat--next">
                <span class="halchal-patro-stat__label">अर्को बिदा</span>
                <strong class="halchal-patro-stat__title"><?php echo htmlspecialchars($nextHoliday['title_np'], ENT_QUOTES, 'UTF-8'); ?></strong>
                <span class="halchal-patro-stat__sub">
                    <?php echo htmlspecialchars(patro_format_bs_short($nextHoliday['bs']), ENT_QUOTES, 'UTF-8'); ?>
                    · <?php echo htmlspecialchars(patro_days_until_label(patro_days_until($nextHoliday['ad'], $todayAd)), ENT_QUOTES, 'UTF-8'); ?>
                </span>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php patro_render_share_bar($patroShare); ?>

    <?php if (!empty($monthDays) && $bsYear && $bsMonth): ?>
    <section class="halchal-patro-section halchal-patro-month" aria-label="यस महिनाको पात्रो">
        <div class="halchal-patro-section__head">
            <h2 class="halchal-patro-section__title"><?php echo htmlspecialchars(isset($todayBs['nmonth']) ? $todayBs['nmonth'] : 'महिना', ENT_QUOTES, 'UTF-8'); ?> — <?php echo (int) $bsYear; ?></h2>
            <p class="halchal-patro-section__hint">रातो वृत्त भएका दिनहरूमा बिदा वा पर्व छ</p>
        </div>
        <div class="halchal-patro-cal" role="grid" aria-label="महिना क्यालेन्डर">
            <?php foreach ($weekdays as $wd): ?>
            <div class="halchal-patro-cal__weekday" role="columnheader"><?php echo htmlspecialchars($wd, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endforeach; ?>
            <?php
            $firstAd = isset($monthDays[0]['ad']) ? $monthDays[0]['ad'] : '';
            $startPad = 0;
            if ($firstAd !== '') {
                try {
                    $startPad = (int) (new DateTime($firstAd, new DateTimeZone('Asia/Kathmandu')))->format('w');
                } catch (Exception $e) {
                    $startPad = 0;
                }
            }
            for ($i = 0; $i < $startPad; $i++):
            ?>
            <div class="halchal-patro-cal__cell halchal-patro-cal__cell--empty" aria-hidden="true"></div>
            <?php endfor; ?>
            <?php foreach ($monthDays as $md):
                $d = isset($md['bs_day']) ? (int) $md['bs_day'] : 0;
                $isToday = ($d === $bsDay);
                $dayHolidays = isset($monthHolidayMap[$d]) ? $monthHolidayMap[$d] : array();
                $hasHoliday = !empty($dayHolidays);
                $cellClass = 'halchal-patro-cal__cell';
                if ($isToday) {
                    $cellClass .= ' is-today';
                }
                if ($hasHoliday) {
                    $cellClass .= ' has-holiday';
                }
                $tip = '';
                if ($hasHoliday) {
                    $titles = array();
                    foreach ($dayHolidays as $dh) {
                        $titles[] = $dh['title_np'];
                    }
                    $tip = implode(', ', $titles);
                }
            ?>
            <div class="<?php echo $cellClass; ?>" role="gridcell"<?php if ($tip !== ''): ?> title="<?php echo htmlspecialchars($tip, ENT_QUOTES, 'UTF-8'); ?>"<?php endif; ?>>
                <span class="halchal-patro-cal__num"><?php echo (int) $d; ?></span>
                <?php if ($hasHoliday): ?>
                <span class="halchal-patro-cal__dot" aria-hidden="true"></span>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if (!empty($upcoming)): ?>
    <section class="halchal-patro-section">
        <div class="halchal-patro-section__head">
            <h2 class="halchal-patro-section__title">आगामी बिदा / पर्व</h2>
            <p class="halchal-patro-section__hint">नजिकका महत्त्वपूर्ण मितिहरू</p>
        </div>
        <ul class="halchal-patro-upcoming">
            <?php foreach ($upcoming as $h):
                $days = patro_days_until(isset($h['ad']) ? $h['ad'] : '', $todayAd);
                $type = isset($h['type']) ? $h['type'] : 'public';
            ?>
            <li class="halchal-patro-upcoming__card halchal-patro-upcoming__card--<?php echo htmlspecialchars($type, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="halchal-patro-upcoming__when">
                    <span class="halchal-patro-upcoming__bs"><?php echo htmlspecialchars(patro_format_bs_short($h['bs']), ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="halchal-patro-upcoming__ad"><?php echo htmlspecialchars(patro_format_ad_display($h['ad']), ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="halchal-patro-upcoming__body">
                    <strong class="halchal-patro-upcoming__title"><?php echo htmlspecialchars($h['title_np'], ENT_QUOTES, 'UTF-8'); ?></strong>
                    <span class="halchal-patro-badge halchal-patro-badge--<?php echo htmlspecialchars($type, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php echo htmlspecialchars(patro_type_label_np($type), ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                </div>
                <span class="halchal-patro-upcoming__countdown"><?php echo htmlspecialchars(patro_days_until_label($days), ENT_QUOTES, 'UTF-8'); ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>

    <?php if (!empty($holidays)): ?>
    <section class="halchal-patro-section">
        <div class="halchal-patro-section__head">
            <h2 class="halchal-patro-section__title">वर्षभरका बिदा र पर्व</h2>
            <p class="halchal-patro-section__hint">सम्पूर्ण सूची — वि.सं. र ई.सं. मिति सहित</p>
        </div>
        <div class="halchal-patro-table-wrap">
            <table class="halchal-patro-table">
                <thead>
                    <tr>
                        <th scope="col">वि.सं.</th>
                        <th scope="col">ई.सं.</th>
                        <th scope="col">विवरण</th>
                        <th scope="col">प्रकार</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($holidays as $h):
                        $type = isset($h['type']) ? $h['type'] : 'public';
                        $isPast = !empty($h['ad']) && $h['ad'] < $todayAd;
                    ?>
                    <tr class="<?php echo $isPast ? 'is-past' : ''; ?>">
                        <td data-label="वि.सं."><?php echo htmlspecialchars(patro_format_bs_short($h['bs']), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td data-label="ई.सं."><?php echo htmlspecialchars(patro_format_ad_display($h['ad']), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td data-label="विवरण" class="halchal-patro-table__title"><?php echo htmlspecialchars($h['title_np'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td data-label="प्रकार">
                            <span class="halchal-patro-badge halchal-patro-badge--<?php echo htmlspecialchars($type, ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars(patro_type_label_np($type), ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($syncedAt !== ''): ?>
    <p class="halchal-patro-footnote">अद्यावधिक: <?php echo htmlspecialchars($syncedAt, ENT_QUOTES, 'UTF-8'); ?> (नेपाल समय)</p>
    <?php endif; ?>
</div>
