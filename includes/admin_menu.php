<?php
/*
| Menu of the admin panel in groups. Included by admin_ui_header.php, needs $admin_ui_screen[1]: the open entry.
| Every entry is shown under the same condition as in the old menu (admin_header.php): the page numbers of the role.
| The menu only shows or hides. What a role may open is checked in Admin::require_admin_login().
*/
$menu_pages = explode(',', (string) $this->session->userdata('permission'));
$menu_is_admin = $this->session->userdata('role-admin') == 'admin';
$menu_has = array();
foreach (array(2, 9, 15, 31, 32, 33, 49, 61, 66) as $menu_page) {
    $menu_has[$menu_page] = in_array($menu_page, $menu_pages);
}
$menu_accounts = count(array_intersect(array(15, 57, 10, 58, 13, 59, 14, 60), $menu_pages)) > 0;
$menu_drivers = $menu_accounts && $menu_has[31];
$menu_counts = $menu_drivers
    ? $this->db->query('SELECT COALESCE(SUM(reject = 1), 0) AS rejected, COALESCE(SUM(reject IS NULL OR reject <> 1), 0) AS listed FROM driver_details')->row()
    : null;

// name, address, icon, shown, and optional: count, add (address and name of the "+" next to the entry)
$menu_groups = array(
    'Operations' => array(
        array('Rides', 'admin/pointview', 'fa-route', $menu_has[15]),
        array('Live map', 'admin/view_map', 'fa-map-location-dot', $menu_drivers),
        array('SOS alerts', 'admin/sos_alerts', 'fa-life-ring', $menu_has[49]),
        array('Chat support', 'admin/support_message', 'fa-comments', $menu_has[49]),
    ),
    'People' => array(
        array('Customers', 'admin/userlist', 'fa-users', $menu_accounts && $menu_has[9], 'add' => array('admin/adduser', 'Add customer')),
        array('Drivers', 'admin/view_driver', 'fa-id-card', $menu_drivers, 'count' => $menu_counts ? $menu_counts->listed : 0, 'add' => array('admin/add_driver', 'Add driver')),
        array('Rejected drivers', 'admin/view_driver_status', 'fa-user-slash', $menu_drivers, 'count' => $menu_counts ? $menu_counts->rejected : 0),
        array('Reviews', 'admin/review_rating', 'fa-star-half-stroke', $menu_has[61]),
    ),
    'Money' => array(
        array('Withdrawals', 'admin/payment_request', 'fa-money-bill-transfer', $menu_has[33]),
        array('Commission', 'admin/admin_commission', 'fa-percent', $menu_has[61]),
        array('Driver earnings', 'admin/driver_earnings', 'fa-sack-dollar', $menu_has[61] && $menu_is_admin),
        array('Transactions', 'admin/user_transaction_history', 'fa-receipt', $menu_has[61]),
        array('Customer referrals', 'admin/view_all_refral_history/User', 'fa-gift', $menu_has[33]),
        array('Driver referrals', 'admin/view_all_refral_history/Driver', 'fa-gift', $menu_has[33]),
    ),
    'Marketing' => array(
        array('Promo codes', 'admin/view_promocode', 'fa-ticket', $menu_has[2], 'add' => $menu_has[32] ? array('admin/promocode', 'Add promo code') : null),
        array('Add promo code', 'admin/promocode', 'fa-ticket', $menu_has[32] && !$menu_has[2]),
        array('Notifications', 'admin/notification', 'fa-bell', $menu_has[49]),
    ),
    'Setup' => array(
        array('Cities and rates', 'admin/city', 'fa-city', $menu_has[61]),
        array('Vehicle types', 'admin/cab_model', 'fa-car-side', $menu_has[66]),
        array('Trip types', 'admin/add_trip_type', 'fa-road', $menu_has[66]),
        array('FAQ', 'admin/faq', 'fa-circle-question', $menu_has[33]),
        array('Cancel reasons', 'admin/cancel_reason', 'fa-ban', $menu_has[33]),
        array('Rules and regulations', 'admin/edit_rules?idp=1', 'fa-scale-balanced', $menu_has[33]),
        array('Privacy policy', 'admin/edit_privacy_policy?idp=1', 'fa-lock', $menu_has[33]),
        array('Terms and conditions', 'admin/terms_and_conditions?idp=1', 'fa-file-contract', $menu_has[33]),
        array('Settings', 'admin/add_settings', 'fa-gear', $menu_has[61]),
    ),
    // Not shown in the menu (owner, 2026-12-30). To show the group again, remove the comment marks of these four lines.
    // The pages still open by address, only for the role "admin": Admin::require_admin_login()
    // 'Administration' => array(
    //     array('Staff', 'admin/backened_user', 'fa-user-tie', $menu_is_admin, 'add' => array('admin/add_backend_user', 'Add staff member')),
    //     array('Roles', 'admin/role_management', 'fa-user-shield', $menu_is_admin),
    // ),
);
$menu_closed = array('Marketing', 'Setup', 'Administration'); // until the person opens them
$admin_ui_add = null; // the "+" of the open entry, also the button in the title bar of its list
$menu_open = $admin_ui_screen[1] !== '' ? $admin_ui_screen[1] : trim($this->uri->uri_string(), '/');
?>
            <nav class="ui-menu" aria-label="Main menu">
                <ul id="sidebarnav">
                    <li><a href="<?= base_url() ?>admin/dashboard"<?= $menu_open === 'admin/dashboard' ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid fa-gauge-high" aria-hidden="true"></i><span class="ui-name">Dashboard</span></a></li>
<?php foreach ($menu_groups as $menu_name => $menu_entries) {
    $menu_entries = array_filter($menu_entries, function ($entry) {
        return $entry[3];
    });
    if (!$menu_entries) {
        continue;
    }
    $menu_here = false;
    foreach ($menu_entries as $menu_entry) {
        if (strtok($menu_entry[1], '?') === $menu_open) {
            $menu_here = true;
            $admin_ui_add = $menu_entry['add'] ?? null;
        }
    }
    $menu_is_closed = in_array($menu_name, $menu_closed) && !$menu_here; ?>
                    <li class="ui-group<?= $menu_is_closed ? ' is-closed' : '' ?>">
                        <button type="button" class="ui-group-name" aria-expanded="<?= $menu_is_closed ? 'false' : 'true' ?>"><?= $menu_name ?><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></button>
                        <ul>
<?php foreach ($menu_entries as $menu_entry) { ?>
                            <li><a href="<?= base_url() . $menu_entry[1] ?>"<?= strtok($menu_entry[1], '?') === $menu_open ? ' class="active" aria-current="page"' : '' ?>><i class="fa-solid <?= $menu_entry[2] ?>" aria-hidden="true"></i><span class="ui-name"><?= $menu_entry[0] ?></span><?php
    if ($menu_entry[0] === 'Drivers') { ?><span id="post" class="badge" title="New driver profiles"></span><?php }
    if (isset($menu_entry['count'])) { ?><span class="ui-count"><?= (int) $menu_entry['count'] ?></span><?php } ?></a><?php
    if (!empty($menu_entry['add'])) { ?><a class="ui-add" href="<?= base_url() . $menu_entry['add'][0] ?>" title="<?= $menu_entry['add'][1] ?>" aria-label="<?= $menu_entry['add'][1] ?>"><i class="fa-solid fa-plus" aria-hidden="true"></i></a><?php } ?></li>
<?php } ?>
                        </ul>
                    </li>
<?php } ?>
                </ul>
<?php if (!$menu_drivers) { ?>
                <span id="post" class="badge" hidden></span>
<?php } ?>
            </nav>
            <script>
                // groups and width of the menu as the person left them, the group of the open page is always open
                (function() {
                    try {
                        var saved = JSON.parse(localStorage.getItem('adminMenuGroups') || '{}');
                        document.querySelectorAll('.ui-group').forEach(function(group) {
                            var button = group.querySelector('.ui-group-name');
                            var name = button.textContent.trim();
                            if (!(name in saved) || group.querySelector('.active')) return;
                            group.classList.toggle('is-closed', !saved[name]);
                            button.setAttribute('aria-expanded', saved[name] ? 'true' : 'false');
                        });
                        document.body.classList.toggle('ui-narrow', localStorage.getItem('adminMenuNarrow') === '1');
                    } catch (e) {}
                    var side = document.getElementById('ui-side');
                    var open = side.querySelector('.active');
                    if (open) side.scrollTop = open.getBoundingClientRect().top - side.getBoundingClientRect().top - side.clientHeight / 2;
                })();
            </script>
