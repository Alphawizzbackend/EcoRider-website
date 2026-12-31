<?php include "includes/admin_header.php"; ?>
<div class="page-wrapper">
<div class="row page-titles">
<div class="col-md-5 align-self-center"><h3 class="text-themecolor">Driver earnings</h3></div>
<div class="col-md-7 align-self-center">
<ol class="breadcrumb">
<li class="breadcrumb-item"><a href="<?= base_url() ?>admin/dashboard">Home</a></li>
<li class="breadcrumb-item active">Driver earnings</li>
</ol>
</div>
</div>
<div class="container-fluid">
<div class="card">
<div class="card-body">
<p class="text-muted">Net earnings = gross fare - commission - GST, completed rides only. The wallet balance is what the driver can withdraw now: it is not the total earned, because cash fares are paid directly to the driver.</p>
<p><?php foreach ($list['totals'] as $label => $sum) { ?><strong><?= $label ?>:</strong> <?= $label === 'Completed rides' ? (int) $sum : '₹' . number_format((float) $sum, 2) ?> &nbsp; <?php } ?></p>
<?php $this->load->view('partials/list_filter', array('list' => $list)); ?>
<div class="table-responsive">
<table id="driverEarningList" class="nowrap table table-hover table-striped table-bordered" cellspacing="0" width="100%">
<thead>
<tr>
<th class="ui-main ui-fix">Driver ID</th>
<th class="ui-main ui-fix">Driver</th>
<th class="ui-main ui-num">Completed Rides</th>
<th class="ui-main ui-num">Net Earnings</th>
<th class="ui-main ui-num">Wallet Balance</th>
<th class="ui-main ui-num">Pending Withdrawals</th>
<th class="ui-num">Paid Withdrawals</th>
<th class="ui-num">Gross Fare</th>
<th class="ui-num">Commission</th>
<th class="ui-num">GST</th>
<th class="ui-num">Rides To Review</th>
<th class="ui-main ui-act">Details</th>
</tr>
</thead>
<tbody>
<?php foreach ($list['rows'] as $row1) { ?>
<tr>
<td class="center"><?= Admin_list::e($row1['id']) ?></td>
<td class="center"><?= Admin_list::e($row1['user_name']) ?><br><small><?= Admin_list::e($row1['phone']) ?></small></td>
<td class="center"><?= Admin_list::e($row1['rides']) ?></td>
<td class="center">₹<?= number_format((float) $row1['net'], 2) ?></td>
<td class="center">₹<?= number_format((float) $row1['wallet_balance'], 2) ?></td>
<td class="center">₹<?= number_format((float) $row1['pending_withdrawals'], 2) ?></td>
<td class="center">₹<?= number_format((float) $row1['approved_withdrawals'], 2) ?></td>
<td class="center">₹<?= number_format((float) $row1['fare'], 2) ?></td>
<td class="center">₹<?= number_format((float) $row1['commission'], 2) ?></td>
<td class="center">₹<?= number_format((float) $row1['gst'], 2) ?></td>
<td class="center"><?php if ($row1['review_rides'] > 0) { ?><a href="<?= base_url('admin/pointview?accept_reject=disputed&driver=' . (int) $row1['id']) ?>"><?= (int) $row1['review_rides'] ?> (₹<?= number_format((float) $row1['review_fare'], 2) ?>)</a><?php } else { echo '-'; } ?></td>
<td class="center">
<a class="btn btn-sm" href="<?= base_url('admin/user_transaction_history?driver=' . (int) $row1['id']) ?>" title="Transactions"><i class="fa-solid fa-receipt"></i> Transactions</a>
<a class="btn btn-sm" href="<?= base_url('admin/view_driver_id_booking?iddriver=' . (int) $row1['id']) ?>" title="Bookings"><i class="fa-solid fa-route"></i> Rides</a>
</td>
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
<?php include "includes/admin-footer.php"; ?>
