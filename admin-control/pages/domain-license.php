<?php
if ($previlage != 'All') {
    echo '<p class="alert alert-warning">Access denied. Only administrators can view domain license status.</p>';
    return;
}

$info = halchal_license_status_info();
$logs = halchal_license_read_log(50);

$statusLabel = 'Inactive';
$statusClass = 'danger';
if ($info['status'] === 'verified') {
    $statusLabel = 'Verified';
    $statusClass = 'success';
} elseif ($info['status'] === 'pending') {
    $statusLabel = 'Pending approval';
    $statusClass = 'warning';
} elseif ($info['status'] === 'revoked') {
    $statusLabel = 'Revoked / blocked';
    $statusClass = 'danger';
}
?>
<article class="module">
    <header>
        <h2><i class="fa fa-key"></i> Domain license</h2>
    </header>
    <section>
        <div class="row">
            <div class="col-md-6">
                <div class="panel panel-default" style="margin-bottom:20px">
                    <div class="panel-heading"><strong>Current status</strong></div>
                    <div class="panel-body">
                        <p>
                            <span class="label label-<?php echo htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8'); ?>" style="font-size:14px;padding:6px 10px">
                                <?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </p>
                        <table class="table table-condensed" style="margin-bottom:0">
                            <tr>
                                <th style="width:40%">Current host</th>
                                <td><?php echo htmlspecialchars($info['current_host'], ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                            <tr>
                                <th>SITE_URL</th>
                                <td style="word-break:break-all"><?php echo htmlspecialchars($info['site_url'], ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                            <tr>
                                <th>Licensed domain</th>
                                <td><?php echo $info['domain'] !== '' ? htmlspecialchars($info['domain'], ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                            </tr>
                            <tr>
                                <th>Last request</th>
                                <td><?php echo $info['last_request_at'] !== '' ? htmlspecialchars($info['last_request_at'], ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                            </tr>
                            <tr>
                                <th>Verified at</th>
                                <td><?php echo $info['verified_at'] !== '' ? htmlspecialchars($info['verified_at'], ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                            </tr>
                        </table>
                        <p class="help-block" style="margin-top:12px;margin-bottom:0">
                            Approval is done by the developer via email. The developer email cannot be changed from admin.
                            <?php if (!$info['verified']): ?>
                                <a href="domain-verify.php">Open verify page</a>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="panel panel-default" style="margin-bottom:20px">
                    <div class="panel-heading"><strong>What this means</strong></div>
                    <div class="panel-body">
                        <ul style="padding-left:18px;margin-bottom:0">
                            <li><strong>Verified</strong> — this domain is approved; public site and admin work normally.</li>
                            <li><strong>Pending</strong> — verification email was requested; waiting for developer approve link.</li>
                            <li><strong>Revoked</strong> — developer blocked the license; admin must request verify again.</li>
                            <li><strong>Inactive</strong> — not licensed; visitors are blocked until approved.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <h4 style="margin-top:8px"><i class="fa fa-list"></i> Verification log</h4>
        <?php if (empty($logs)): ?>
            <p class="text-muted">No verification events logged yet. Requests and approvals will appear here.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th style="width:160px">Time</th>
                            <th style="width:160px">Event</th>
                            <th style="width:140px">Domain</th>
                            <th>Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['time'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['event'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['domain'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['detail'], ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</article>
