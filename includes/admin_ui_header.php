<?php
/*
| Head, top bar and menu of the screens in config/admin_ui.php. Included by admin_header.php, which sets
| $admin_ui_screen: array(title in the browser tab, menu entry which is marked as open).
*/
$settings_logo = $this->db->query("SELECT * From settings ")->row();
$admin_ui_version = 1; // changes with the files, so that browsers do not keep an old copy
foreach (array('assets/css/admin-theme.css', 'assets/js/admin-ui.js') as $admin_ui_file) {
    $admin_ui_version = max($admin_ui_version, is_file(FCPATH . $admin_ui_file) ? filemtime(FCPATH . $admin_ui_file) : 1);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= base_url() . htmlspecialchars(!empty($settings_logo) ? $settings_logo->favicon : 'assets/images/favicon.png') ?>">
    <title><?= htmlspecialchars($admin_ui_screen[0]) ?> - Eco Rider Admin</title>
    <link href="<?= base_url() ?>assets/plugins/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= base_url() ?>assets/plugins/morrisjs/morris.css" rel="stylesheet">
    <link href="<?= base_url() ?>assets/css/style.css" rel="stylesheet">
    <link href="<?= base_url() ?>assets/css/colors/blue.css" id="theme" rel="stylesheet">
    <link href="<?= base_url() ?>assets/plugins/bootstrap-datepicker/bootstrap-datepicker.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="<?= base_url() ?>assets/css/admin-theme.css?v=<?= $admin_ui_version ?>" rel="stylesheet">
    <script>
        // Uploaded picture not available: show a neutral placeholder instead of the broken image icon
        document.addEventListener('error', function(e) {
            var img = e.target;
            if (!img || img.tagName !== 'IMG' || img.className.indexOf('img-missing') !== -1) return;
            img.classList.add('img-missing');
            img.title = img.title || 'No image';
            img.src = "data:image/svg+xml;utf8," + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 80 80"><rect width="80" height="80" fill="#eef0f3"/><path d="M22 26h36v28H22z M22 48l11-10 9 8 6-5 10 8" fill="none" stroke="#9aa3af" stroke-width="3" stroke-linejoin="round"/></svg>');
        }, true);
    </script>
    <script src="<?= base_url() ?>assets/jquery-3.2.1.js"></script>
    <script src="<?= base_url() ?>assets/jquery.validate.min.js"></script>
</head>

<body class="admin-ui">
    <div id="main-wrapper">
        <a class="ui-skip" href="#ui-content">Skip the menu</a>
        <header class="ui-top">
            <a class="ui-logo" href="<?= base_url() ?>admin/dashboard"><img src="<?= base_url() ?>upload/logo.png" alt="Eco Rider, to the dashboard"></a>
            <button type="button" class="ui-menu-button" id="ui-menu-button" aria-controls="ui-side" aria-expanded="false" title="Open or close the menu" aria-label="Open or close the menu"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
            <div class="ui-user dropdown">
                <button type="button" class="ui-user-button dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i class="fa-solid fa-circle-user" aria-hidden="true"></i> <?= htmlspecialchars(ucfirst((string) $this->session->userdata('role-admin'))) ?></button>
                <div class="dropdown-menu dropdown-menu-right">
                    <a class="dropdown-item" href="<?= base_url() ?>admin/change_password"><i class="fa-solid fa-key" aria-hidden="true"></i> Change password</a>
                    <a class="dropdown-item" href="<?= base_url() ?>admin/add_settings"><i class="fa-solid fa-gear" aria-hidden="true"></i> Settings</a>
                    <a class="dropdown-item" href="<?= base_url() ?>admin/logout"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> Log out</a>
                </div>
            </div>
        </header>
        <aside class="ui-side" id="ui-side">
<?php include 'includes/admin_menu.php'; ?>
        </aside>
        <div class="ui-shade" id="ui-shade"></div>
        <span id="ui-content" tabindex="-1"></span>
