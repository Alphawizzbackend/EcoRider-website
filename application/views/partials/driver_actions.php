<?php /* Actions of one driver in the driver lists. Needs $driver (row of the list) and $with_reject */
$driver_id = (int) $driver['driver_id']; ?>
<a class="btn btn-sm" title="View Details" href="<?= base_url() ?>admin/documents?iddriver=<?= $driver_id ?>"><i class="fa-solid fa-circle-info"></i> Details</a>
<a class="btn btn-sm" title="Update" href="<?= base_url() ?>admin/edit_driver?iddriver=<?= $driver_id ?>"><i class="fa-solid fa-pen"></i> Edit</a>
<?php if ($driver['user_status'] == 'Inactive') { ?><a class="assess btn btn-sm" title="<?= $driver_id ?>" href="#"><i class="fa-solid fa-check"></i> Approve</a><?php } ?>
<div class="ui-row-menu">
<button type="button" class="btn btn-sm" title="More actions" aria-label="More actions" aria-expanded="false"><i class="fa-solid fa-ellipsis"></i></button>
<div class="ui-row-items">
<a class="btn btn-sm" title="View booking" href="<?= base_url() ?>admin/view_driver_id_booking?iddriver=<?= $driver_id ?>"><i class="fa-solid fa-route"></i> Rides</a>
<a class="btn btn-sm" title="View Notification" href="<?= base_url() ?>admin/view_message?iddriver=<?= $driver_id ?>"><i class="fa-solid fa-bell"></i> Notifications</a>
<?php if ($with_reject) { ?><button type="button" class="rejectBtn btn btn-sm is-danger" data-toggle="modal" data-target="#exampleModal" data-id="<?= $driver_id ?>" id="comment2"><i class="fa-solid fa-user-slash"></i> Reject Profile</button><?php } ?>
<a class="btn btn-sm is-danger" href="<?= base_url() ?>admin/delete_driver/<?= $driver_id ?>" title="Delete" onclick="return confirm('Are you sure delete?')"><i class="fa-solid fa-trash-can"></i> Delete</a>
</div>
</div>
