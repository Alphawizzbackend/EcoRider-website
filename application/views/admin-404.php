<?php include "includes/admin_header.php";
// "admin/not_admin": the page exists, but not for the role of this login. Every other address: no such page.
$not_allowed = strtolower((string) $this->uri->segment(2)) == 'not_admin'; ?>
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor"><?= $not_allowed ? 'No access' : 'Page not found' ?></h3>
        </div>
    </div>
    <div class="container-fluid">
        <div class="card">
            <div class="card-body text-center admin-404">
                <?php if (!$not_allowed) { ?><img src="<?= base_url() ?>assets/images/404_admin.png" alt=""><?php } ?>
                <p><?= $not_allowed ? 'Your role cannot open this page. Ask an administrator if you need it.' : 'There is no page at this address.' ?></p>
                <a class="btn btn-primary" href="<?= base_url() ?>admin/dashboard">Go to the dashboard</a>
            </div>
        </div>
    </div>
</div>
<?php include "includes/admin-footer.php"; ?>