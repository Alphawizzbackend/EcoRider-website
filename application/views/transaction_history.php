<?php include "includes/admin_header.php";  ?>
<style>
    .view-info {
        font-size: 14px;
    }

    .dashblock .card {
        margin: 10px 10px 0 0;
    }
</style>

<div class="page-wrapper">


    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">Transactions</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/dashboard">Home</a></li>
                <li class="breadcrumb-item active">Transactions</li>
            </ol>
        </div>

    </div>

    <div class="container-fluid dashblock">


        <div class="row">


            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div><p class="text-muted">A "booking record" is written when a ride is booked. It is not a payment: only "Online payment" (with a gateway ID) and "Cash payment" (ride completed) are payments.</p>
<?php $this->load->view('partials/list_filter', array('list' => $list)); ?>
<div class="table-responsive">
<table id="transactionList" class="nowrap table table-hover table-striped table-bordered" cellspacing="0" width="100%">
<thead>
<tr>
<th class="ui-main ui-fix">Date</th>
<th class="ui-main">Record Type</th>
<th class="ui-main">Customer</th>
<th class="ui-main">Driver</th>
<th class="ui-main">Booking Id</th>
<th class="ui-main ui-num">Amount</th>
<th class="ui-main">Status</th>
<th>Method</th>
<th>Transaction Id</th>
<th>Note</th>
</tr>
</thead>
<tbody>
<?php foreach ($list['rows'] as $row1) { ?>
<tr>
<td class="center"><?= $row1['happened_at'] ? date('d-m-Y H:i', strtotime($row1['happened_at'])) : '-' ?></td>
<td class="center"><?= Admin_list::e($row1['kind_label']) ?></td>
<td class="center"><?php if ($row1['customer_id']) { ?><?= Admin_list::e($row1['customer_name'] ?? 'Deleted customer') ?><br><small>ID <?= (int) $row1['customer_id'] ?> <?= Admin_list::e($row1['customer_phone']) ?></small><?php } else { echo '-'; } ?></td>
<td class="center"><?php if ($row1['driver_id']) { ?><?= Admin_list::e($row1['driver_name'] ?? 'Deleted driver') ?><br><small>ID <?= (int) $row1['driver_id'] ?></small><?php } else { echo '-'; } ?></td>
<td class="center"><?= Admin_list::e($row1['booking_id'] ?: '-') ?></td>
<td class="center">₹<?= number_format((float) $row1['amount'], 2) ?></td>
<td class="center"><?= Admin_list::status($row1['status']) ?></td>
<td class="center"><?= Admin_list::e($row1['method']) ?></td>
<td class="center"><?= Admin_list::e($row1['transaction_id'] !== '' ? $row1['transaction_id'] : '-') ?></td>
<td style="white-space: normal; min-width: 180px;"><?= Admin_list::e($row1['note']) ?></td>
</tr>
<?php }
if (!$list['rows']) { ?>
<tr><td colspan="10" class="text-center">No records match.</td></tr>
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


    <?php include "includes/admin-footer.php";  ?>