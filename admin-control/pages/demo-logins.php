<?php
/**
 * Demo Viewer login tracker — when and from which location the public demo logged in.
 */
if ($previlage != 'All') {
    echo '<p class="alert alert-warning">Access denied. Only administrators can view demo login tracking.</p>';
    return;
}
if (class_exists('Halchal_Security') && Halchal_Security::isDemoUser()) {
    echo '<p class="alert alert-warning">Demo account cannot view login tracking.</p>';
    return;
}

$obj->ensureDemoLoginLogTable();
$stats = $obj->getDemoLoginStats();
$logs = $obj->getDemoLoginLogs(150, 0);

function demo_login_flag_url($code) {
    $code = strtolower(preg_replace('/[^a-zA-Z]/', '', (string) $code));
    if (strlen($code) !== 2) {
        return '';
    }
    return 'https://flagcdn.com/24x18/' . $code . '.png';
}

function demo_login_location_label($row) {
    $parts = array();
    if (!empty($row['city'])) {
        $parts[] = $row['city'];
    }
    if (!empty($row['region'])) {
        $parts[] = $row['region'];
    }
    if (!empty($row['country'])) {
        $parts[] = $row['country'];
    }
    if (empty($parts)) {
        return 'Unknown location';
    }
    return implode(', ', $parts);
}

function demo_login_device_label($ua) {
    $ua = (string) $ua;
    if ($ua === '') {
        return '—';
    }
    if (preg_match('/Mobile|Android|iPhone|iPad/i', $ua)) {
        $type = 'Mobile';
    } elseif (preg_match('/Tablet|iPad/i', $ua)) {
        $type = 'Tablet';
    } else {
        $type = 'Desktop';
    }
    if (preg_match('/Edg\//i', $ua)) {
        $browser = 'Edge';
    } elseif (preg_match('/Chrome\//i', $ua) && !preg_match('/Edg\//i', $ua)) {
        $browser = 'Chrome';
    } elseif (preg_match('/Firefox\//i', $ua)) {
        $browser = 'Firefox';
    } elseif (preg_match('/Safari\//i', $ua) && !preg_match('/Chrome\//i', $ua)) {
        $browser = 'Safari';
    } else {
        $browser = 'Browser';
    }
    return $type . ' · ' . $browser;
}
?>
<article class="module">
    <header>
        <h2>Demo Viewer logins</h2>
    </header>
    <section>
        <p class="help-block">
            Tracks each time the public <strong>Demo Viewer</strong> (<code>demo</code>) logs in — date/time and approximate location (IP).
            Super Admin only. Demo account cannot see this page.
        </p>

        <div class="row" style="margin-bottom:18px;">
            <div class="col-sm-3 col-xs-6" style="margin-bottom:10px;">
                <div class="well well-sm" style="margin:0;">
                    <div class="text-muted" style="font-size:12px;">Total logins</div>
                    <strong style="font-size:22px;"><?php echo (int) $stats['total']; ?></strong>
                </div>
            </div>
            <div class="col-sm-3 col-xs-6" style="margin-bottom:10px;">
                <div class="well well-sm" style="margin:0;">
                    <div class="text-muted" style="font-size:12px;">Today</div>
                    <strong style="font-size:22px;"><?php echo (int) $stats['today']; ?></strong>
                </div>
            </div>
            <div class="col-sm-3 col-xs-6" style="margin-bottom:10px;">
                <div class="well well-sm" style="margin:0;">
                    <div class="text-muted" style="font-size:12px;">Unique IPs</div>
                    <strong style="font-size:22px;"><?php echo (int) $stats['unique_ips']; ?></strong>
                </div>
            </div>
            <div class="col-sm-3 col-xs-6" style="margin-bottom:10px;">
                <div class="well well-sm" style="margin:0;">
                    <div class="text-muted" style="font-size:12px;">Countries</div>
                    <strong style="font-size:22px;"><?php echo (int) $stats['countries']; ?></strong>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-bordered">
                <thead>
                    <tr class="active">
                        <th>When</th>
                        <th>Location</th>
                        <th>IP</th>
                        <th>Device</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="4">No demo logins yet. After someone uses <code>demo</code> / <code>Demo@ViewOnly</code>, they will appear here.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($logs as $row):
                        $flag = demo_login_flag_url(isset($row['country_code']) ? $row['country_code'] : '');
                        $loc = demo_login_location_label($row);
                        $when = !empty($row['logged_at']) ? $row['logged_at'] : '—';
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($when, ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <?php if ($flag !== ''): ?>
                            <img src="<?php echo htmlspecialchars($flag, ENT_QUOTES, 'UTF-8'); ?>" alt="" width="24" height="18" style="vertical-align:middle;margin-right:6px;border-radius:2px;" loading="lazy">
                            <?php endif; ?>
                            <?php echo htmlspecialchars($loc, ENT_QUOTES, 'UTF-8'); ?>
                        </td>
                        <td><code><?php echo htmlspecialchars(isset($row['ip_address']) ? $row['ip_address'] : '', ENT_QUOTES, 'UTF-8'); ?></code></td>
                        <td><?php echo htmlspecialchars(demo_login_device_label(isset($row['user_agent']) ? $row['user_agent'] : ''), ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</article>
