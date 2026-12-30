<?php include "includes/admin_header.php"; ?>
<div class="page-wrapper">
<div class="row page-titles">
<div class="col-md-5 align-self-center"><h3 class="text-themecolor">Driver Earnings</h3></div>
<div class="col-md-7 align-self-center">
<ol class="breadcrumb">
<li class="breadcrumb-item"><a href="<?= base_url() ?>admin/dashboard">Home</a></li>
<li class="breadcrumb-item active">Driver Earnings</li>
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
<th>Driver ID</th>
<th>Driver</th>
<th>Completed Rides</th>
<th>Gross Fare</th>
<th>Commission</th>
<th>GST</th>
<th>Net Earnings</th>
<th>Rides To Review</th>
<th>Wallet Balance</th>
<th>Pending Withdrawals</th>
<th>Paid Withdrawals</th>
<th>Details</th>
</tr>
</thead>
<tbody>
<?php foreach ($list['rows'] as $row1) { ?>
<tr>
<td class="center"><?= Admin_list::e($row1['id']) ?></td>
<td class="center"><?= Admin_list::e($row1['user_name']) ?><br><small><?= Admin_list::e($row1['phone']) ?></small></td>
<td class="center"><?= Admin_list::e($row1['rides']) ?></td>
<td class="center">₹<?= number_format((float) $row1['fare'], 2) ?></td>
<td class="center">₹<?= number_format((float) $row1['commission'], 2) ?></td>
<td class="center">₹<?= number_format((float) $row1['gst'], 2) ?></td>
<td class="center">₹<?= number_format((float) $row1['net'], 2) ?></td>
<td class="center"><?php if ($row1['review_rides'] > 0) { ?><a href="<?= base_url('admin/pointview?accept_reject=disputed&driver=' . (int) $row1['id']) ?>"><?= (int) $row1['review_rides'] ?> (₹<?= number_format((float) $row1['review_fare'], 2) ?>)</a><?php } else { echo '-'; } ?></td>
<td class="center">₹<?= number_format((float) $row1['wallet_balance'], 2) ?></td>
<td class="center">₹<?= number_format((float) $row1['pending_withdrawals'], 2) ?></td>
<td class="center">₹<?= number_format((float) $row1['approved_withdrawals'], 2) ?></td>
<td class="center">
<a href="<?= base_url('admin/user_transaction_history?driver=' . (int) $row1['id']) ?>" title="Transactions"><i class="fa-solid fa-receipt"></i></a>&nbsp;
<a href="<?= base_url('admin/view_driver_id_booking?iddriver=' . (int) $row1['id']) ?>" title="Bookings"><i class="fa-solid fa-calendar-days"></i></a>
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
