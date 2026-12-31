<?php /* Booking list with filters. Needs $list (config admin_lists: bookings) and $with_chat.
The main columns come first. Meaning of the ui- classes: assets/js/admin-ui.js */ ?>
<?php
$ride_time = function ($date, $time) {
    $stamp = trim((string) $date) !== '' ? strtotime($date) : false;
    return $stamp > 0 ? date('d-m-Y', $stamp) . ' / ' . Admin_list::e($time) : '-';
};
$this->load->view('partials/list_filter', array('list' => $list)); ?>
<div class="table-responsive">
<table id="bookingList" class="nowrap table table-striped tablePadding table-bordered" cellspacing="0" width="100%">
<thead>
<tr>
<th class="ui-main ui-fix">Trip Id</th>
<th class="ui-main ui-fix">Customer</th>
<th class="ui-main">Driver</th>
<th class="ui-main">Status</th>
<th class="ui-main">Booking Date/Time</th>
<th class="ui-main">Pickup Date/Time</th>
<th class="ui-main">Drop Date/Time</th>
<th class="ui-main ui-num">Total Amount</th>
<th>Payment</th>
<th>Pickup Address</th>
<th>Drop Address</th>
<th>City</th>
<th>Trip Type</th>
<th>Vehicle</th>
<th>Vehicle Type</th>
<th class="ui-num">Distance (KM)</th>
<th class="ui-num">Base Fare</th>
<th class="ui-num">Distance Amount</th>
<th class="ui-num">Night Charge</th>
<th class="ui-num">Gst Amount</th>
<th class="ui-num">Admin Commission</th>
<th>Otp</th>
<th>Reason</th>
<th>Ride Images</th>
<th class="ui-main ui-act">Action</th>
</tr>
</thead>
<tbody>
<?php foreach ($list['rows'] as $row1) { ?>
<tr>
<td class="center"><?= Admin_list::e($row1['uneaque_id']) ?></td>
<td class="center"><?= Admin_list::e($row1['username'] ?? 'Deleted customer') ?><br><small>ID <?= (int) $row1['user_id'] ?></small></td>
<td class="center"><?php if ($row1['ride_driver_id']) { ?><?= Admin_list::e($row1['driver_name'] ?? 'Deleted driver') ?><br><small>ID <?= (int) $row1['ride_driver_id'] ?></small><?php } else { echo '-'; } ?></td>
<td class="center"><?= Admin_list::status(booking_state_label($row1), $row1['state']) ?></td>
<td class="center"><?= date('d-m-Y', strtotime($row1['created_date'])) ?> / <?= Admin_list::e($row1['booking_time']) ?></td>
<td class="center"><?= $ride_time($row1['pickup_date'], $row1['pickup_time']) ?></td>
<td class="center"><?= $ride_time($row1['drop_date'], $row1['drop_time']) ?></td>
<td class="center"><?= number_format((float) $row1['amount'], 2) ?></td>
<td class="center"><?= Admin_list::e(trim((string) $row1['payment_media'])) ?></td>
<td class="address"><?= Admin_list::e($row1['pickup_address']) ?></td>
<td class="address"><?= Admin_list::e($row1['drop_address']) ?></td>
<td class="center"><?= Admin_list::e($row1['city_name'] ?? '-') ?></td>
<td class="center"><?= Admin_list::e($row1['trip_name'] ?? '-') ?></td>
<td class="center"><?= Admin_list::e($row1['car_model'] ?? '-') ?></td>
<td class="center"><?= Admin_list::e($row1['manual_type']) ?></td>
<td class="center"><?= !empty($row1['is_outstation']) ? number_format((float) $row1['distance_km'], 2) : '-' ?></td>
<td class="center"><?= number_format((float) $row1['base_fare'], 2) ?></td>
<td class="center"><?= !empty($row1['is_outstation']) ? number_format((float) $row1['distance_amount'], 2) : '-' ?></td>
<td class="center"><?= number_format((float) $row1['night_charge'], 2) ?></td>
<td class="center"><?= number_format((float) $row1['gst_amount'], 2) ?></td>
<td class="center"><?= number_format((float) $row1['admin_commision'], 2) ?></td>
<td class="center"><?= Admin_list::e($row1['start_otp'] ?? '-') ?></td>
<td class="address"><?= Admin_list::e($row1['reason'] ?? '-') ?></td>
<td class="center">
<?php
$images = array_filter(explode(',', $row1['ride_start_images'] . ',' . $row1['ride_complete_images']));
foreach (array_values($images) as $index => $image) { ?>
<a href="<?= Admin_list::e(base_url(trim($image))) ?>" target="_blank" class="btn btn-sm btn-info"><i class="fa fa-image"></i> Image <?= $index + 1 ?></a>
<?php }
echo $images ? '' : '-'; ?>
</td>
<td class="center">
<?php if ($row1['state'] === 'cancelled') { ?>
-
<?php } else { ?>
<a class="btn btn-sm" title="view details" href="<?= base_url('admin/invoice') . '?id=' . (int) $row1['b_id'] ?>" target="_blank"><i class="fa-solid fa-circle-info"></i> Details</a>
<?php }
if ($with_chat && in_array($row1['state'], array('pending', 'ongoing'))) { ?>
<button type="button" class="btn btn-info btn-sm view-conversation" data-booking-id="<?= (int) $row1['b_id'] ?>" data-booking-code="<?= Admin_list::e($row1['uneaque_id']) ?>"
    data-user-name="<?= Admin_list::e($row1['username']) ?>" data-driver-name="<?= Admin_list::e($row1['driver_name']) ?>"><i class="fa-solid fa-comments"></i> View Chat</button>
<?php } ?>
</td>
</tr>
<?php }
if (!$list['rows']) { ?>
<tr><td colspan="25" class="text-center">No records match.</td></tr>
<?php } ?>
</tbody>
</table>
</div>
<?php $this->load->view('partials/list_pager', array('list' => $list)); ?>
