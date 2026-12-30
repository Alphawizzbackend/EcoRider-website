<?php /* Filter form above an admin list. Needs $list from Admin_list::run(). Optional: $hide_per_page */ ?>
<style>
    .list-filter { background: #fafbfc; border: 1px solid #e6e9ed; border-radius: 8px; padding: 16px; margin-bottom: 14px; }
    .list-filter .lf-fields { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 12px 14px; align-items: end; }
    .list-filter .lf-item { min-width: 0; }
    .list-filter .lf-search { grid-column: span 2; }
    .list-filter label { display: block; font-size: 12px; font-weight: 500; line-height: 18px; margin: 0 0 4px; color: #555 !important; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .list-filter .form-control,
    .list-filter select.form-control:not([size]):not([multiple]) { width: 100%; height: 38px; min-height: 38px; padding: 6px 10px; font-size: 13px; line-height: 24px; color: #455a64; background-color: #fff; border: 1px solid #ced4da; border-radius: 4px; }
    .list-filter .form-control:focus,
    .list-filter select.form-control:not([size]):not([multiple]):focus { border-color: #f33f22; box-shadow: 0 0 0 2px rgba(243, 63, 34, .15); }
    .list-filter .lf-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
    .list-filter .lf-actions .lf-export { display: flex; flex-wrap: wrap; gap: 8px; margin-left: auto; }
    .list-filter .btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 38px; margin: 0; padding: 0 16px; font-size: 13px; font-weight: 500; border-radius: 4px; box-shadow: none; }
    .list-filter .btn-secondary { background: #fff; color: #455a64; border: 1px solid #ced4da; }
    .list-filter .btn-secondary:hover, .list-filter .btn-secondary:focus { background: #fff; color: #f33f22; border-color: #f33f22; }
    .list-filter-inline { display: flex; flex-wrap: wrap; gap: 12px 8px; align-items: flex-end; }
    .list-filter-inline .lf-fields { display: block; flex: 0 1 420px; min-width: 0; }
    .list-filter-inline .lf-actions { flex: 1 1 auto; margin-top: 0; }
    .list-count { margin-bottom: 10px; font-size: 13px; color: #555; }
    .list-pager .pagination { margin-bottom: 0; }
    .list-pager .page-link { padding: 7px 12px; font-size: 13px; line-height: 20px; color: #455a64; }
    .list-pager .page-link:hover { color: #f33f22; }
    .list-pager .page-item.active .page-link { background: #f33f22; border-color: #f33f22; color: #fff; }
    .list-pager .page-item.disabled .page-link { color: #adb5bd; }
    @media (max-width: 575px) {
        .list-filter { padding: 12px; }
        .list-filter .lf-fields { grid-template-columns: 1fr 1fr; }
        .list-filter-inline .lf-fields { flex: 1 1 100%; }
        .list-filter .lf-actions .lf-export { margin-left: 0; }
        .list-pager .pagination { justify-content: center !important; }
    }
</style>
<?php
$sortable = count($list['sorts']) > 1;
$per_page = empty($hide_per_page);
$inline = count($list['filters']) === 1 && !$sortable && !$per_page; ?>
<form method="get" action="<?= Admin_list::e(strtok($_SERVER['REQUEST_URI'], '?')) ?>" class="list-filter<?= $inline ? ' list-filter-inline' : '' ?>">
    <?php
    // parameters that belong to the page and not to the filters (for example the driver of the page)
    foreach ($_GET as $key => $value) {
        if (is_string($value) && !isset($list['filters'][$key]) && !in_array($key, array('page', 'per_page', 'sort', 'export'), true)) { ?>
            <input type="hidden" name="<?= Admin_list::e($key) ?>" value="<?= Admin_list::e($value) ?>">
    <?php }
    } ?>
    <div class="lf-fields">
    <?php foreach ($list['filters'] as $name => $filter) {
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
    <?php } ?>
    <?php if ($sortable) { ?>
        <div class="lf-item">
            <label for="lf_sort">Sort by</label>
            <select id="lf_sort" name="sort" class="form-control">
                <?php foreach ($list['sorts'] as $key => $sort) { ?>
                    <option value="<?= $key ?>" <?= $key === $list['sort'] ? 'selected' : '' ?>><?= Admin_list::e($sort[0]) ?></option>
                <?php } ?>
            </select>
        </div>
    <?php } ?>
    <?php if ($per_page) { ?>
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
    <div class="lf-actions">
        <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Apply</button>
        <?php
        $reset = array('page' => null, 'per_page' => null, 'sort' => null, 'export' => null);
        foreach ($list['filters'] as $name => $filter) {
            $reset[$name] = null;
        } ?>
        <a href="<?= Admin_list::e(Admin_list::url($reset)) ?>" class="btn btn-secondary">Reset</a>
        <?php if (!$list['errors']) { ?>
            <div class="lf-export">
            <a href="<?= Admin_list::e(Admin_list::url(array('export' => 'csv', 'page' => null))) ?>" class="btn btn-secondary"><i class="fa fa-download"></i> Export CSV</a>
            <a href="<?= Admin_list::e(Admin_list::url(array('export' => 'html', 'page' => null))) ?>" target="_blank" class="btn btn-secondary"><i class="fa fa-print"></i> Print / PDF</a>
            </div>
        <?php } ?>
    </div>
</form>
<?php foreach ($list['errors'] as $error) { ?>
    <div class="alert alert-danger"><?= Admin_list::e($error) ?></div>
<?php } ?>
<div class="list-count">
    <strong><?= number_format($list['total']) ?></strong> record<?= $list['total'] === 1 ? '' : 's' ?> found<?= $list['active'] ? ' with these filters' : '' ?>
    <?= $list['total'] > 0 ? '(showing ' . ($list['offset'] + 1) . ' to ' . ($list['offset'] + count($list['rows'])) . ')' : '' ?>
</div>
