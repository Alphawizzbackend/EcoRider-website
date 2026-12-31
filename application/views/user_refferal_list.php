<?php include "includes/admin_header.php";  ?>
<div class="page-wrapper">
	<div class="row page-titles">
		<div class="col-md-5 align-self-center">
			<h3 class="text-themecolor"><?= ucfirst($type) === 'Driver' ? 'Driver' : 'Customer' ?> referrals</h3> 
		</div>
		<div class="col-md-7 align-self-center">
			<ol class="breadcrumb">
				<li class="breadcrumb-item"><a href="<?= base_url() ?>admin/dashboard">Home</a></li>
				<li class="breadcrumb-item active"><?= ucfirst($type) === 'Driver' ? 'Driver' : 'Customer' ?> referrals</li>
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


			<div class="col-12">
				<div class="card">
					<div class="card-body">

						<?php if ($this->session->flashdata('error_false')) { ?>
							<div class="alert alert-success"><?= $this->session->flashdata('error_false') ?></div>
						<?php } ?>
						<?php if ($this->session->flashdata('error_true')) { ?>
							<div class="alert alert-danger"><?= $this->session->flashdata('error_true') ?></div>
						<?php } ?>
						<form method="post" action="<?= base_url('admin/refferal_setting_update'); ?>">
							<input type="hidden" name="id" value="<?= $reffer->id ?>">

							<div class="row">
								<div class="col-sm-6">
									<div class="form-group">
										<label for="refferal_amount" class="col-form-label">Referral Amount</label>
										<input id="refferal_amount" name="refferal_amount" type="number" value="<?= $reffer->refferal_amount ?>" class="form-control" required min="1">
									</div>
								</div>

								<div class="col-sm-6">
									<div class="form-group">
										<label for="reffer_amount" class="col-form-label">Referral Amount (Friend)</label>
										<input id="reffer_amount" name="reffer_amount" type="number" value="<?= $reffer->reffer_amount ?>" class="form-control" required min="1">
									</div>
								</div>

								<div class="col-sm-6">
									<div class="form-group">
										<label for="minimum_booking_reffer" class="col-form-label">Minimum Booking Referral</label>
										<input id="minimum_booking_reffer" name="minimum_booking_reffer" type="number" value="<?= $reffer->minimum_booking_reffer ?>" class="form-control" required min="1">
									</div>
								</div>

								<div class="col-sm-6">
									<div class="form-group">
										<label for="no_person" class="col-form-label">No Of Person</label>
										<input id="no_person" name="no_person" type="number" value="<?= $reffer->no_person ?>" class="form-control" required min="1">
									</div>
								</div>

								<div class="col-sm-6">
									<div class="form-group">
										<label for="is_enabled" class="col-form-label">Is Enabled</label>
										<select id="is_enabled" name="is_enabled" class="form-control" required>
											<option value="1" <?= ($reffer->is_enabled == 1) ? 'selected' : '' ?>>Yes</option>
											<option value="0" <?= ($reffer->is_enabled == 0) ? 'selected' : '' ?>>No</option>
										</select>
									</div>
								</div>

								<!-- <input type="hidden" name="type" value="User"> -->

								<div class="col-sm-6">
									<div class="form-group">
										<label for="type" class="mr-2 font-weight-bold">Referral Type:</label>
										<input type="hidden" name="type" value="<?= Admin_list::e($type) ?>">
<select id="type" class="form-control mr-3" onchange="window.location.href = this.value">
<?php foreach (array('User', 'Driver') as $option) { ?>
<option value="<?= base_url('admin/view_all_refral_history/' . $option) ?>" <?= $type === $option ? 'selected' : '' ?>><?= $option ?></option>
<?php } ?>
</select>
									</div>
								</div>

								<div class="col-sm-12">
									<div class="form-group">
										<button name="submit" type="submit" class="btn btn-primary">Submit</button>
									</div>
								</div>
								
							</div>
						</form>



					</div>
				</div>
			</div>

			<div class="col-12 bottom_pagination">
				<div class="card">
					<div class="card-body">
						<div><p>
<?php foreach ($list['totals'] as $label => $sum) { ?><strong><?= $label ?>:</strong> ₹<?= number_format((float) $sum, 2) ?> &nbsp; <?php } ?>
</p>
<?php $this->load->view('partials/list_filter', array('list' => $list)); ?>
<div class="table-responsive">
<table id="referralList" class="nowrap table table-hover table-striped table-bordered" cellspacing="0" width="100%">
<thead>
<tr>
<th class="ui-main ui-fix">ID</th>
<th class="ui-main">Referrer Name</th>
<th>Referrer Mobile</th>
<th class="ui-main">Friend Name</th>
<th>Friend Mobile</th>
<th class="ui-main">Status</th>
<th class="ui-main ui-num">Referrer Bonus</th>
<th class="ui-main ui-num">Friend Bonus</th>
<th>Ride ID</th>
<th class="ui-main">Date</th>
</tr>
</thead>
<tbody>
<?php foreach ($list['rows'] as $row1) { ?>
<tr>
<td class="center"><?= Admin_list::e($row1['id']) ?></td>
<td class="center"><?= Admin_list::e($row1['referrer_name'] ?? 'Deleted (ID ' . $row1['referral_id'] . ')') ?></td>
<td class="center"><?= Admin_list::e($row1['referrer_mobile'] ?? '-') ?></td>
<td class="center"><?= Admin_list::e($row1['friend_name'] ?? 'Deleted (ID ' . $row1['friend_id'] . ')') ?></td>
<td class="center"><?= Admin_list::e($row1['friend_mobile'] ?? '-') ?></td>
<td class="center"><?= Admin_list::status(ucfirst((string) $row1['status'])) ?></td>
<td class="center"><?= Admin_list::e($row1['referral_bonus'] ?? '0') ?></td>
<td class="center"><?= Admin_list::e($row1['friend_bonus'] ?? '0') ?></td>
<td class="center"><?= Admin_list::e($row1['ride_id'] ?? '-') ?></td>
<td><?= date('d-m-Y h:i A', strtotime($row1['created_at'])) ?></td>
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
</div>











<?php include "includes/admin-footer.php";  ?>