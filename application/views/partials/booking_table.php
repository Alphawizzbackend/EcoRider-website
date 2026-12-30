<?php /* Booking list with filters. Needs $list (config admin_lists: bookings) and $with_chat */ ?>
<?php $this->load->view('partials/list_filter', array('list' => $list)); ?>
<div class="table-responsive">
<table id="bookingList" class="nowrap table-striped tablePadding table-bordered" cellspacing="0" width="100%">
<thead>
<tr>
<th>Trip Id</th>
<th>Customer</th>
<th>Driver</th>
<th>Pickup Address</th>
<th>Drop Address</th>
<th>City</th>
<th>Base Fare</th>
<th>Gst Amount</th>
<th>Admin Commission</th>
<th>Night Charge</th>
<th>Distance (KM)</th>
<th>Distance Amount</th>
<th>Total Amount</th>
<th>Payment</th>
<th>Status</th>
<th>Otp</th>
<th>Vehicle</th>
<th>Vehicle Type</th>
<th>Trip Type</th>
<th>Reason</th>
<th>Ride Images</th>
<th>Booking Date/Time</th>
<?php if ($with_chat) { ?><th>Chat</th><?php } ?>
<th>Action</th>
</tr>
</thead>
<tbody>
<?php foreach ($list['rows'] as $row1) { ?>
<tr>
<td class="center"><?= Admin_list::e($row1['uneaque_id']) ?></td>
<td class="center"><?= Admin_list::e($row1['username'] ?? 'Deleted customer') ?><br><small>ID <?= (int) $row1['user_id'] ?></small></td>
<td class="center"><?php if ($row1['ride_driver_id']) { ?><?= Admin_list::e($row1['driver_name'] ?? 'Deleted driver') ?><br><small>ID <?= (int) $row1['ride_driver_id'] ?></small><?php } else { echo '-'; } ?></td>
<td class="address"><?= Admin_list::e($row1['pickup_address']) ?></td>
<td class="address"><?= Admin_list::e($row1['drop_address']) ?></td>
<td class="center"><?= Admin_list::e($row1['city_name'] ?? '-') ?></td>
<td class="center"><?= number_format((float) $row1['base_fare'], 2) ?></td>
<td class="center"><?= number_format((float) $row1['gst_amount'], 2) ?></td>
<td class="center"><?= number_format((float) $row1['admin_commision'], 2) ?></td>
<td class="center"><?= number_format((float) $row1['night_charge'], 2) ?></td>
<td class="center"><?= !empty($row1['is_outstation']) ? number_format((float) $row1['distance_km'], 2) : '-' ?></td>
<td class="center"><?= !empty($row1['is_outstation']) ? number_format((float) $row1['distance_amount'], 2) : '-' ?></td>
<td class="center"><?= number_format((float) $row1['amount'], 2) ?></td>
<td class="center"><?= Admin_list::e(trim((string) $row1['payment_media'])) ?></td>
<td class="center"><?= Admin_list::e(booking_state_label($row1)) ?></td>
<td class="center"><?= Admin_list::e($row1['start_otp'] ?? '-') ?></td>
<td class="center"><?= Admin_list::e($row1['car_model'] ?? '-') ?></td>
<td class="center"><?= Admin_list::e($row1['manual_type']) ?></td>
<td class="center"><?= Admin_list::e($row1['trip_name'] ?? '-') ?></td>
<td class="address"><?= Admin_list::e($row1['reason'] ?? '-') ?></td>
<td class="center">
<?php
$images = array_filter(explode(',', $row1['ride_start_images'] . ',' . $row1['ride_complete_images']));
foreach (array_values($images) as $index => $image) { ?>
<a href="<?= Admin_list::e(base_url(trim($image))) ?>" target="_blank" class="btn btn-sm btn-info mb-1"><i class="fa fa-image"></i> Image <?= $index + 1 ?></a><br>
<?php }
echo $images ? '' : '-'; ?>
</td>
<td class="center"><?= date('d-m-Y', strtotime($row1['created_date'])) ?> / <?= Admin_list::e($row1['booking_time']) ?></td>
<?php if ($with_chat) { ?>
<td class="center">
<?php if (in_array($row1['state'], array('pending', 'ongoing'))) { ?>
<button type="button" class="btn btn-info btn-sm view-conversation" data-booking-id="<?= (int) $row1['b_id'] ?>" data-booking-code="<?= Admin_list::e($row1['uneaque_id']) ?>"
    data-user-name="<?= Admin_list::e($row1['username']) ?>" data-driver-name="<?= Admin_list::e($row1['driver_name']) ?>"><i class="fa-solid fa-comments"></i> View Chat</button>
<?php } else { ?>
<span class="text-muted">Chat Not Available</span>
<?php } ?>
</td>
<?php } ?>
<td class="center">
<?php if ($row1['state'] === 'cancelled') { ?>
-
<?php } else { ?>
<a title="view details" href="<?= base_url('admin/invoice') . '?id=' . (int) $row1['b_id'] ?>" target="_blank"><i class="fa-solid fa-users-viewfinder fa-lg"></i></a>
<?php } ?>
</td>
</tr>
<?php }
if (!$list['rows']) { ?>
<tr><td colspan="24" class="text-center">No records match.</td></tr>
<?php } ?>
</tbody>
</table>
</div>
<?php $this->load->view('partials/list_pager', array('list' => $list)); ?>
