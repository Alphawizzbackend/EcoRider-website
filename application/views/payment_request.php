<?php include "includes/admin_header.php";  ?>
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">Withdrawals</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/dashboard">Home</a></li>
                <li class="breadcrumb-item active">Withdrawals</li>
            </ol>
        </div>

    </div>
    <!-- ============================================================== -->
    <!-- End Bread crumb and right sidebar toggle -->
    <!-- ============================================================== -->
    <!-- ============================================================== -->
    <!-- Container fluid  -->
    <!-- ============================================================== -->
    <div class="container-fluid">
        <!-- ============================================================== -->
        <!-- Start Page Content -->
        <!-- ============================================================== -->
        <div class="row">
          


        <?php
          if(($this->session->flashdata('item'))) {
            $message = $this->session->flashdata('item'); ?>
            <div id="mess" class="<?php echo $message['class'];?>"><?php echo $message['message']; ?></div>
        <?php } ?>


            <div class="col-12 bottom_pagination">
                <div class="card">
                    <div class="card-body">
                        <div><?php $names = array('Pending' => 'pending', 'Approved' => 'approved', 'Disapproved' => 'disapproved'); ?>
<div class="card-group">
<?php foreach ($list['totals'] as $label => $sum) { ?>
<div class="card<?= $names[$label] === $list['filters']['status']['value'] ? ' is-on' : '' ?>" style="margin: 3px;"><a href="<?= Admin_list::e(Admin_list::url(array('status' => $names[$label], 'page' => null))) ?>"><div class="card-body">
<h3>₹<?= number_format((float) $sum, 2) ?></h3><h6 class="card-subtitle"><?= $label ?> withdrawals</h6>
</div></a></div>
<?php } ?>
</div>
<?php $this->load->view('partials/list_filter', array('list' => $list)); ?>
<div class="table-responsive">
<table id="withdrawalList" class="nowrap table table-hover table-striped table-bordered" cellspacing="0" width="100%">
<thead>
<tr>
<th class="ui-main ui-fix">Request</th>
<th class="ui-main ui-fix">Name</th>
<th class="ui-main">Type</th>
<th class="ui-main ui-num">Amount</th>
<th class="ui-main">Status</th>
<th class="ui-main">Bank Account Details</th>
<th class="ui-main ui-num">Current Wallet Balance</th>
<th class="ui-main">Requested On</th>
<th class="ui-main ui-act">Action</th>
</tr>
</thead>
<tbody>
<?php foreach ($list['rows'] as $row1) { ?>
<tr>
<td class="center"><?= Admin_list::e('#' . $row1['payment_request_id']) ?></td>
<td class="center">
<?php if (empty($row1['found_id'])) { ?>
<span class="label label-warning">Account deleted</span> ID <?= (int) $row1['account_id'] ?>
<?php } else { ?>
<?= Admin_list::e($row1['user_name'] . ' - ' . $row1['phone']) ?><br><small>ID <?= (int) $row1['account_id'] ?></small>
<?php } ?>
</td>
<td class="center"><?= Admin_list::e($row1['account_type']) ?></td>
<td class="center">₹<?= number_format((float) $row1['amount'], 2) ?></td>
<td class="center"><?= Admin_list::status($row1['status_label']) ?></td>
<td class="center">Bank Name:- <?= Admin_list::e($row1['bank_name'] ?? '-') ?><br>
Bank Account Number:- <?= Admin_list::e($row1['account_number'] ?? '-') ?><br>
Bank IFSC:- <?= Admin_list::e($row1['ifsc_code'] ?? '-') ?></td>
<td class="center"><?= empty($row1['found_id']) ? '-' : '₹' . number_format((float) $row1['wallet_amount'], 2) ?></td>
<td class="center"><?= date('d-m-Y H:i', strtotime($row1['added_date'])) ?></td>
<td class="center">
<?php if ($row1['withdrawal_status'] != '0') {
    echo Admin_list::e($row1['status_label']);
} elseif (empty($row1['found_id'])) { ?>
<small>The account does not exist any more. Needs a decision by the owner.</small>
<?php } else {
    foreach (array('approved' => array('Approve', 'btn-success'), 'disapproved' => array('Disapprove', 'btn-danger')) as $action => $button) { ?>
<form method="post" action="<?= site_url('admin/payment_request_' . $action . '/' . (int) $row1['payment_request_id']) ?>" style="display: inline-block"
    onsubmit="if (!confirm('<?= $button[0] ?> this request of ₹<?= (int) $row1['amount'] ?>?')) return false; $(this).find('button').prop('disabled', true); return true;">
<input type="hidden" name="action_token" value="<?= Admin_list::e($action_token) ?>">
<button type="submit" class="btn btn-sm <?= $button[1] ?> waves-effect"><?= $button[0] ?></button>
</form>
<?php }
} ?>
</td>
</tr>
<?php }
if (!$list['rows']) { ?>
<tr><td colspan="9" class="text-center">No records match.</td></tr>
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
</div>
<script>
    $(function() {
        $(document).on('click', "#example23 .delete", function() {
            var r = confirm("Are you sure want to delete the Taxi details ");
            if (r == true) {
                var th = $(this);
                var id = $(this).attr('title');
                $.ajax({
                    url: '<?php echo base_url(); ?>admin/delete_taxi',
                    type: 'post',
                    data: {
                        'id': id
                    },
                    success: function(cancel) {
                        $(".editbook").show();
                        console.log(cancel);
                        if (cancel == 1) {
                            $(".editbook").html('<p class="success">Delete Successfully</p>');
                            setTimeout(function() {
                                $(".editbook").hide();
                            }, 3000);
                            th.hide();
                            location.reload();
                        } else {
                            $(".editbook").html('<p class="error">Error!! </p>');
                            setTimeout(function() {
                                $(".editbook").hide();
                            }, 3000);
                        }
                    }
                });
            }
        });

    });
</script>
<?php include "includes/admin-footer.php";  ?>