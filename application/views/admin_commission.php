<?php include "includes/admin_header.php";  ?>
<style>
    .view-info {
        font-size: 14px;
    }
</style>
<!-- ============================================================== -->
<div class="page-wrapper">
    <!-- ============================================================== -->
    <!-- Bread crumb and right sidebar toggle -->
    <!-- ============================================================== -->
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">Commission</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/dashboard">Home</a></li>
                <li class="breadcrumb-item active">Commission</li>
            </ol>
        </div>

    </div>
    
    <!-- ============================================================== -->
    <div class="container-fluid">
        <!-- ============================================================== -->
        <!-- Start Page Content -->
        <!-- ============================================================== -->
        <div class="card-group">
<?php
$cards = array('complete' => array('Commission earned (completed)', 'completed', 'text-success'), 'pending' => array('Pending bookings (not earned)', 'pending', 'text-warning'),
    'start' => array('Ongoing rides (not earned)', 'ongoing', 'text-info'), 'cancel' => array('Cancelled (not earned)', 'cancelled', 'text-danger'), 'disputed' => array('Needs review (status conflict)', 'disputed', 'text-warning'));
foreach ($cards as $value => $card) { ?>
<div class="card<?= $value === $list['filters']['accept_reject']['value'] ? ' is-on' : '' ?>" style="margin: 3px;">
<a href="<?= site_url('admin/admin_commission?accept_reject=' . $value) ?>">
<div class="card-body">
<h2 class="m-b-0"><i class="mdi mdi-cash-multiple <?= $card[2] ?>"></i></h2>
<h3>₹<?= number_format($totals[$card[1]]['commission'], 2) ?></h3>
<h6 class="card-subtitle"><?= $card[0] ?><br><?= $totals[$card[1]]['bookings'] ?> bookings, GST ₹<?= number_format($totals[$card[1]]['gst'], 2) ?></h6>
</div>
</a>
</div>
<?php } ?>
</div>
<p class="text-muted">Only completed rides count as earned. In "Needs review" the ride is marked complete and cancelled at the same time, so it is kept apart until its status is decided. The cards show all bookings, the list below shows your filters. Amounts marked "estimated" were calculated at booking and are earned only when the ride is completed.</p>
<!-- Row -->
        <div class="row admin_point">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div>
<p>
<?php foreach ($list['totals'] as $label => $sum) { ?><strong><?= $label ?>:</strong> <?= $label === 'Bookings' ? (int) $sum : '₹' . number_format((float) $sum, 2) ?> &nbsp; <?php } ?>
</p>
<?php $this->load->view('partials/list_filter', array('list' => $list)); ?>
<div class="table-responsive">
<table id="commissionList" class="nowrap table table-hover table-striped table-bordered" cellspacing="0" width="100%">
<thead>
<tr>
<th class="ui-main ui-fix">Trip Id</th>
<th class="ui-main">Driver</th>
<th>Customer</th>
<th class="ui-main">Status</th>
<th class="ui-main">Booking Date/Time</th>
<th class="ui-main ui-num">Gross Fare</th>
<th class="ui-main ui-num">Commission</th>
<th class="ui-num">GST</th>
<th class="ui-main ui-num">Driver Net</th>
<th class="ui-num">Base Fare</th>
<th class="ui-num">Night Charge</th>
<th>Payment</th>
</tr>
</thead>
<tbody>
<?php foreach ($list['rows'] as $row1) { ?>
<tr>
<td class="center"><?= Admin_list::e($row1['uneaque_id']) ?></td>
<td class="center"><?php if ($row1['ride_driver_id']) { ?><?= Admin_list::e($row1['driver_name'] ?? 'Deleted driver') ?><br><small>ID <?= (int) $row1['ride_driver_id'] ?></small><?php } else { echo '-'; } ?></td>
<td class="center"><?= Admin_list::e($row1['username'] ?? 'Deleted customer') ?></td>
<td class="center"><?= Admin_list::status(booking_state_label($row1), $row1['state']) ?></td>
<td class="center"><?= date('d-m-Y', strtotime($row1['created_date'])) ?> / <?= Admin_list::e($row1['booking_time']) ?></td>
<td class="center"><?= number_format((float) $row1['amount'], 2) ?></td>
<?php foreach (array('admin_commision', 'gst_amount', 'driver_net') as $key) { ?>
<td class="center"><?php if ($row1['state'] === 'completed') {
    echo number_format((float) $row1[$key], 2);
} elseif ($row1['state'] === 'cancelled') {
    echo '0.00';
} else { ?><span class="text-muted"><?= number_format((float) $row1[$key], 2) ?><br><small>(<?= $row1['state'] === 'disputed' ? 'not counted' : 'estimated' ?>)</small></span><?php } ?></td>
<?php } ?>
<td class="center"><?= number_format((float) $row1['base_fare'], 2) ?></td>
<td class="center"><?= number_format((float) $row1['night_charge'], 2) ?></td>
<td class="center"><?= Admin_list::e(trim((string) $row1['payment_media'])) ?></td>
</tr>
<?php }
if (!$list['rows']) { ?>
<tr><td colspan="12" class="text-center">No records match.</td></tr>
<?php } ?>
</tbody>
</table>
</div>
<?php $this->load->view('partials/list_pager', array('list' => $list)); ?>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- End PAge Content -->
</div>

<script>
    $(function() {
        $(document).on('click', "#example1 .delete", function() {
            var r = confirm("Are you sure want to delete the Booking details ");
            if (r == true) {
                var th = $(this);
                var id = $(this).attr('title');


                $.ajax({
                    url: '<?php echo base_url(); ?>admin/bookingdelete',
                    type: 'post',
                    data: {
                        'id': id
                    },
                    success: function(cancel) {
                        console.log(cancel);
                        if (cancel == 1) {
                            th.hide();
                            location.reload();

                        } else {
                            alert("err");
                        }
                    }
                });
            }
        });

    });
</script>
<style type="text/css">

</style>
<?php include "includes/admin-footer.php";  ?>