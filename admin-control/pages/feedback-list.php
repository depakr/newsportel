<?php
if ($previlage != 'All') {
    echo '<p class="alert alert-warning">Access denied. Only administrators can manage feedback.</p>';
    return;
}
$filter = isset($_GET['status']) ? $_GET['status'] : '';
if ($filter === 'approved') {
    $list = $obj->getFeedbackAll(1, 300);
    $filterLabel = 'Approved';
} elseif ($filter === 'removed') {
    $list = $obj->getFeedbackAll(-1, 300);
    $filterLabel = 'Removed';
} else {
    $list = $obj->getFeedbackAll(null, 300);
    $filterLabel = 'All';
}
?>
<article class="module">
    <header>
        <h2>Feedback</h2>
        <span class="pull-right">
            <a href="?page=feedback-settings" class="btn btn-sm btn-default" title="Configure what users can post">Feedback settings</a>
            <a href="?page=feedback-list" class="btn btn-sm btn-default<?php echo $filter === '' ? ' active' : ''; ?>">All</a>
            <a href="?page=feedback-list&status=approved" class="btn btn-sm btn-default<?php echo $filter === 'approved' ? ' active' : ''; ?>">Approved</a>
            <a href="?page=feedback-list&status=removed" class="btn btn-sm btn-default<?php echo $filter === 'removed' ? ' active' : ''; ?>">Removed</a>
        </span>
    </header>
    <section>
        <p class="help-block">Feedback from news posts. Remove inappropriate items; removed items are hidden on the site. Use <strong>Feedback settings</strong> to control allowed text, characters, URLs, and length (Setting → Feedback settings).</p>
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>News</th>
                        <th>Author</th>
                        <th>Comment</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (empty($list)) {
                        echo '<tr><td colspan="7" class="text-muted">No feedback found.</td></tr>';
                    } else {
                        foreach ($list as $row) {
                            $id = (int) $row['id'];
                            $status = (int) $row['status'];
                            $statusText = $status === 1 ? 'Approved' : ($status === -1 ? 'Removed' : 'Pending');
                            $newsTitle = isset($row['news_title']) ? Functions::fixNepaliMojibake($row['news_title']) : '—';
                            $newsTitle = htmlspecialchars($newsTitle, ENT_QUOTES, 'UTF-8');
                            if (strlen($newsTitle) > 50) $newsTitle = substr($newsTitle, 0, 47) . '…';
                            $author = htmlspecialchars(Functions::fixNepaliMojibake($row['author_name']), ENT_QUOTES, 'UTF-8');
                            $body = htmlspecialchars(Functions::fixNepaliMojibake($row['body']), ENT_QUOTES, 'UTF-8');
                            if (strlen($body) > 120) $body = substr($body, 0, 117) . '…';
                            $body = nl2br($body);
                            $date = date('Y-m-d H:i', strtotime($row['created_at']));
                            $isReply = (int) $row['parent_id'] > 0;
                            $actionRemove = $status !== -1 ? '<a href="?fol=actpages&amp;page=act_feedback&amp;action=remove&amp;id=' . $id . '" class="btn btn-sm btn-danger" onclick="return confirm(\'Remove this feedback? It will be hidden on the site.\');">Remove</a>' : '<span class="text-muted">Removed</span>';
                    ?>
                    <tr>
                        <td><?php echo $id; ?></td>
                        <td><?php echo $newsTitle; ?><?php if ($isReply) echo ' <small>(reply)</small>'; ?></td>
                        <td><?php echo $author; ?></td>
                        <td><?php echo $body; ?></td>
                        <td><?php echo $date; ?></td>
                        <td><?php echo $statusText; ?></td>
                        <td><?php echo $actionRemove; ?></td>
                    </tr>
                    <?php
                        }
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </section>
</article>
