<?php /* Page links below an admin list, all filters stay in the links. Needs $list from Admin_list::run() */
if ($list['pages'] > 1) {
    $first = max(1, min($list['page'] - 2, $list['pages'] - 4));
    $last = min($list['pages'], $first + 4);
    $links = array('First' => 1, 'Previous' => max(1, $list['page'] - 1));
    for ($p = $first; $p <= $last; $p++) {
        $links[$p] = $p;
    }
    $links['Next'] = min($list['pages'], $list['page'] + 1);
    $links['Last (' . $list['pages'] . ')'] = $list['pages']; ?>
    <nav aria-label="Pages" class="list-pager m-t-20">
        <ul class="pagination justify-content-end flex-wrap">
            <?php foreach ($links as $label => $target) {
                $is_number = is_int($label);
                $class = $is_number && $target === $list['page'] ? 'active' : (!$is_number && $target === $list['page'] ? 'disabled' : ''); ?>
                <li class="page-item <?= $class ?>"><a class="page-link" href="<?= Admin_list::e(Admin_list::url(array('page' => $target))) ?>"><?= $label ?></a></li>
            <?php } ?>
        </ul>
    </nav>
<?php } ?>
