<?php

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$search = trim($_GET['q'] ?? '');
$filterType = $_GET['filter'] ?? 'all';
$filterDate = $_GET['filter_date'] ?? '';

$perPage = LIST_PAGE_SIZE;
$page = list_page_from_request('page');
$totalCountRows = count_admin_count_monitor_list($search, $filterType, $filterDate);
$rows = fetch_admin_count_monitor_list(
    $search,
    $filterType,
    $filterDate,
    $perPage,
    ($page - 1) * $perPage
);
$paginationPreserve = ['q' => $search, 'filter' => $filterType, 'filter_date' => $filterDate];
$showPhoto = is_photo_enabled();
$monitorColspan = 10 + ($showPhoto ? 1 : 0);

$pageTitle = t('nav_monitor');
$activeNav = 'monitor';
require dirname(__DIR__) . '/includes/header.php';
?>
<h1 class="page-title"><?= e(t('page_admin_monitor')) ?></h1>

<div class="card">
    <form method="get" class="toolbar auto-filter-form">
        <div class="form-group">
            <label><?= e(t('monitor_search')) ?></label>
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="<?= e(t('monitor_search_ph')) ?>">
        </div>
        <div class="form-group">
            <label><?= e(t('count_date_filter')) ?></label>
            <select name="filter" id="filter_type">
                <option value="all" <?= $filterType === 'all' ? 'selected' : '' ?>><?= e(t('all')) ?></option>
                <option value="today" <?= $filterType === 'today' ? 'selected' : '' ?>><?= e(t('today')) ?></option>
                <option value="7days" <?= $filterType === '7days' ? 'selected' : '' ?>><?= e(t('last_7_days')) ?></option>
                <option value="date" <?= $filterType === 'date' ? 'selected' : '' ?>><?= e(t('specific_date')) ?></option>
            </select>
        </div>
        <div class="form-group filter-date-field">
            <label><?= e(t('specific_date')) ?></label>
            <input type="date" name="filter_date" value="<?= e($filterDate) ?>">
        </div>
    </form>

    <div class="section-head">
        <h2><?= e(t('recent_records')) ?> <span class="record-total">(<?= (int) $totalCountRows ?>)</span></h2>
        <a href="<?= e(app_url('admin/history.php')) ?>#count-records" class="btn btn-sm btn-outline"><?= e(t('view_all_records')) ?></a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th><?= e(t('entry_order_no')) ?></th>
                    <th><?= e(t('product_name')) ?></th>
                    <?php if ($showPhoto): ?><th><?= e(t('photo')) ?></th><?php endif; ?>
                    <th><?= e(t('inbound_qty')) ?></th>
                    <th><?= e(t('count_person')) ?></th>
                    <th><?= e(t('count_date')) ?></th>
                    <th><?= e(t('time_range')) ?></th>
                    <th><?= e(t('counted_qty')) ?></th>
                    <th><?= e(t('is_match')) ?></th>
                    <th><?= e(t('remarks')) ?></th>
                    <th><?= e(t('system_user')) ?></th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="<?= (int) $monitorColspan ?>" class="empty-state"><?= e(t('no_count_records')) ?></td></tr>
            <?php else: ?>
                <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= e($row['entry_order_no']) ?></td>
                    <td><?= e($row['product_name']) ?></td>
                    <?php if ($showPhoto): ?>
                    <td><?= render_photo_thumb($row['photo_path'] ?? null, $row['product_name']) ?></td>
                    <?php endif; ?>
                    <td><?= (int) $row['total_quantity'] ?></td>
                    <td><?= e($row['counter_name']) ?></td>
                    <td><?= e($row['count_date']) ?></td>
                    <td>
                        <?= e(format_count_time_ranges_display($row)) ?>
                    </td>
                    <td><?= (int) $row['total_counted'] ?></td>
                    <td class="status-cell"><?= render_count_match_html((int) $row['total_quantity'], (int) $row['total_counted']) ?></td>
                    <td><?= e($row['remarks'] ?? '') ?></td>
                    <td><?= e($row['username']) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= render_list_pagination($totalCountRows, $page, $perPage, 'page', $paginationPreserve) ?>
</div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
