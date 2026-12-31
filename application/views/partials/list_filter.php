<?php
/* Filter form above an admin list. Needs $list from Admin_list::run(). Optional: $hide_per_page
   The first three filters are always visible, the others are behind "More filters". Styles: assets/css/admin-theme.css */
$sortable = count($list['sorts']) > 1;
$per_page = empty($hide_per_page);
$first = array_slice($list['filters'], 0, 3, true);
$more = array_slice($list['filters'], 3, null, true);
$more_active = count(array_filter(array_column($more, 'value'), 'strlen'));

$field = function ($name, $filter) {
    $id = 'lf_' . $name; ?>
        <div class="lf-item <?= $filter['type'] === 'search' ? 'lf-search' : '' ?>">
            <label for="<?= $id ?>"><?= Admin_list::e($filter['label']) ?></label>
            <?php if ($filter['type'] === 'select') { ?>
                <select id="<?= $id ?>" name="<?= $name ?>" class="form-control">
                    <option value="">All</option>
                    <?php foreach ($filter['options'] as $value => $option) { ?>
                        <option value="<?= Admin_list::e($value) ?>" <?= (string) $value === $filter['value'] ? 'selected' : '' ?>><?= Admin_list::e(trim(preg_replace('/\s+/', ' ', $option[0]))) ?></option>
                    <?php } ?>
                </select>
            <?php } else { ?>
                <input id="<?= $id ?>" name="<?= $name ?>" class="form-control" value="<?= Admin_list::e($filter['value']) ?>"
                    type="<?= $filter['type'] === 'search' ? 'search' : ($filter['type'] === 'id' ? 'number' : 'date') ?>" <?= $filter['type'] === 'id' ? 'min="1"' : '' ?>
                    <?= $filter['type'] === 'search' ? 'maxlength="100"' : '' ?>>
            <?php } ?>
        </div>
<?php }; ?>
<form method="get" action="<?= Admin_list::e(strtok($_SERVER['REQUEST_URI'], '?')) ?>" class="list-filter">
    <?php
    // parameters that belong to the page and not to the filters (for example the driver of the page)
    foreach ($_GET as $key => $value) {
        if (is_string($value) && !isset($list['filters'][$key]) && !in_array($key, array('page', 'per_page', 'sort', 'export'), true)) { ?>
            <input type="hidden" name="<?= Admin_list::e($key) ?>" value="<?= Admin_list::e($value) ?>">
    <?php }
    } ?>
    <div class="lf-row">
        <?php foreach ($first as $name => $filter) {
            $field($name, $filter);
        } ?>
        <div class="lf-actions">
            <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Apply</button>
            <?php
            $reset = array('page' => null, 'per_page' => null, 'sort' => null, 'export' => null);
            foreach ($list['filters'] as $name => $filter) {
                $reset[$name] = null;
            } ?>
            <a href="<?= Admin_list::e(Admin_list::url($reset)) ?>" class="btn btn-secondary">Reset</a>
        </div>
        <?php if (!$list['errors']) { ?>
            <div class="lf-export">
                <a href="<?= Admin_list::e(Admin_list::url(array('export' => 'csv', 'page' => null))) ?>" class="btn btn-secondary"><i class="fa fa-download"></i> Export CSV</a>
                <a href="<?= Admin_list::e(Admin_list::url(array('export' => 'html', 'page' => null))) ?>" target="_blank" class="btn btn-secondary"><i class="fa fa-print"></i> Print / PDF</a>
            </div>
        <?php } ?>
    </div>
    <?php if ($more || $sortable || $per_page) { ?>
    <details class="lf-more"<?= $more_active ? ' open' : '' ?>>
        <summary><i class="fa-solid fa-chevron-down" aria-hidden="true"></i> <?= $more ? 'More filters' : 'More options' ?><?= $more_active ? ' (' . $more_active . ' active)' : '' ?></summary>
        <div class="lf-fields">
            <?php foreach ($more as $name => $filter) {
                $field($name, $filter);
            }
            if ($sortable) { ?>
            <div class="lf-item">
                <label for="lf_sort">Sort by</label>
                <select id="lf_sort" name="sort" class="form-control">
                    <?php foreach ($list['sorts'] as $key => $sort) { ?>
                        <option value="<?= $key ?>" <?= $key === $list['sort'] ? 'selected' : '' ?>><?= Admin_list::e($sort[0]) ?></option>
                    <?php } ?>
                </select>
            </div>
            <?php }
            if ($per_page) { ?>
            <div class="lf-item">
                <label for="lf_per_page">Per page</label>
                <select id="lf_per_page" name="per_page" class="form-control">
                    <?php foreach ($list['page_sizes'] as $size) { ?>
                        <option <?= $size === $list['per_page'] ? 'selected' : '' ?>><?= $size ?></option>
                    <?php } ?>
                </select>
            </div>
            <?php } ?>
        </div>
    </details>
    <?php } ?>
</form>
<?php foreach ($list['errors'] as $error) { ?>
    <div class="alert alert-danger"><?= Admin_list::e($error) ?></div>
<?php } ?>
<div class="list-count">
    <strong><?= number_format($list['total']) ?></strong> record<?= $list['total'] === 1 ? '' : 's' ?> found<?= $list['active'] ? ' with these filters' : '' ?>
    <?= $list['total'] > 0 ? '(showing ' . ($list['offset'] + 1) . ' to ' . ($list['offset'] + count($list['rows'])) . ')' : '' ?>
</div>
