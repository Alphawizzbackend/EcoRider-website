<?php include "includes/admin_header.php";  ?>
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">Reviews</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/dashboard">Home</a></li>
                <li class="breadcrumb-item active">Reviews</li>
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
            <div class="col-12 bottom_pagination">
                <?php if ($this->session->flashdata('message_name')) { ?>
                    <div class="alert alert-success" id="selector">
                        <strong>Success!</strong><?= $this->session->flashdata('message_name');
                                                    ?>
                    </div>
                <?php } ?>
                <div class="card">
                    <div class="card-body">
                        <div><p><strong><?= (int) $list['totals']['Reviews'] ?></strong> reviews, average rating <strong><?= number_format((float) $list['totals']['Average rating'], 2) ?></strong> of 5</p>
<?php $this->load->view('partials/list_filter', array('list' => $list)); ?>
<div class="table-responsive">
<table id="reviewList" class="nowrap table table-hover table-striped table-bordered" cellspacing="0" width="100%">
<thead>
<tr>
<th class="ui-main ui-fix">ID</th>
<th class="ui-main">Rating</th>
<th class="ui-main">Review</th>
<th class="ui-main">Customer</th>
<th class="ui-main">Driver</th>
<th class="ui-main">Booking</th>
<th class="ui-main">Date</th>
</tr>
</thead>
<tbody>
<?php foreach ($list['rows'] as $row1) { ?>
<tr>
<td class="center"><?= Admin_list::e($row1['id']) ?></td>
<td class="center"><span style="color: #b45309" aria-hidden="true"><?= str_repeat('★', max(0, min(5, (int) round((float) $row1['rating'])))) ?></span> <?= Admin_list::e($row1['rating']) ?></td>
<td style="white-space: normal; min-width: 220px;"><?= nl2br(Admin_list::e(trim((string) $row1['comment']) !== '' ? $row1['comment'] : '-')) ?></td>
<td class="center"><?= $row1['found_user'] ? Admin_list::e($row1['cust_name']) : 'Deleted customer' ?><br><small>ID <?= (int) $row1['user_id'] ?></small></td>
<td class="center"><?= $row1['found_driver'] ? Admin_list::e($row1['driver_name']) : 'Deleted driver' ?><br><small>ID <?= (int) $row1['driver_id'] ?></small>
<?php if ($row1['wrong_driver']) { ?><br><span class="label label-warning">Not the driver of this booking</span><?php } ?></td>
<td class="center"><?= Admin_list::e($row1['booking_id'] ?: '-') ?></td>
<td class="center"><?= date('d-m-Y', strtotime($row1['time'])) ?></td>
</tr>
<?php }
if (!$list['rows']) { ?>
<tr><td colspan="7" class="text-center">No records match.</td></tr>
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
<link href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css" rel="stylesheet" />

<script src="https://code.jquery.com/jquery-1.9.1.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>

<script>
    $(function() {
        $(document).on('click', "#example23 .assess", function() {
            var r = confirm("Are you sure want to Approval");
            if (r == true) {
                var th = $(this);
                var id = $(this).attr('title');
                $.ajax({
                    url: '<?php echo base_url(); ?>admin/approval_driver',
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
                            alert("Error: Status Not Updated.");
                        }
                    }
                });
            }
        });

        $(document).on('click', "#example23 .delete", function() {
            var r = confirm("Are you sure want to delete the driver details ");
            if (r == true) {
                var th = $(this);
                var id = $(this).attr('title');
                $.ajax({
                    url: '<?php echo base_url(); ?>admin/delete_driver',
                    type: 'post',
                    data: {
                        'id': id
                    },
                    success: function(cancel) {
                        console.log(cancel);
                        if (cancel == 1) {
                            th.hide();


                            swal({
                                title: "Good job!",
                                text: "Record Deleted Successful.!",
                                icon: "success",
                            });
                            $('#tr_' + id).remove();

                        } else {
                            Swal.fire({
                                icon: 'success',
                                title: 'Oops...',
                                text: 'Something went wrong!'
                            });
                        }
                    }
                });
            }
        });

    });


    function sweetalert(ids, status, urls, table, field, suc_msg, idField = '') {
        var suc_msg = (suc_msg != '') ? suc_msg : '';

        swal({
            title: "Do you want to change status?",
            type: "warning",
            showCancelButton: true,
            cancelButtonText: "Cancel",
            confirmButtonColor: "#DD6B55",
            confirmButtonText: "Yes change it",
            closeOnConfirm: false,
        }, function() {
            if (status == '1') {
                swal("Deactive!", "User status has been inactivated.", "success");
            } else {
                swal("Active!", "User status has been activated.", "success");
            }
            // swal(suc_msg, 'Status change success', 'Success');
            var formData = {
                'ids': ids,
                'status': status,
                'idField': idField,
                'table': table,
                'field': field,
            };
            $.ajax({
                type: 'POST',
                url: urls,
                dataType: 'json',
                async: false,
                data: formData,
                success: function(data) {
                    if (data.isSuccess == true) {
                        window.location.href = window.location.href;
                    } else {
                        // failed condition code here
                    }
                },
            });
        });
    }



    function sweetalert_sta(ids, val) {
        var suc_msg = (suc_msg != '') ? suc_msg : '';

        swal({
            title: "Do you want to change status?",
            type: "warning",
            showCancelButton: true,
            cancelButtonText: "Cancel",
            confirmButtonColor: "#DD6B55",
            confirmButtonText: "Yes change it",
            closeOnConfirm: false,
        }, function() {

            var status = val.value;

            if (status == '1') {
                swal("Approve!", "User Profile status has been Approve.", "success");
            } else if (status == '2') {
                swal("Active!", "User Profile status has been Disapprove.", "success");
            }
            // swal(suc_msg, 'Status change success', 'Success');
            var formData = {
                'ids': ids,
                'status': status,

            };
            $.ajax({
                type: 'POST',
                url: '<?= base_url('admin/apprve_disapprove_sta'); ?>',
                dataType: 'json',
                async: false,
                data: formData,
                success: function(data) {
                    if (data.isSuccess == true) {
                        window.location.href = window.location.href;
                    } else {
                        // failed condition code here
                    }
                },
            });
        });
    }


    function sweetalert_ins(ids, status, urls, table, field, suc_msg, idField = '') {
        var suc_msg = (suc_msg != '') ? suc_msg : '';

        swal({
            title: "Do you want to change status?",
            type: "warning",
            showCancelButton: true,
            cancelButtonText: "Cancel",
            confirmButtonColor: "#DD6B55",
            confirmButtonText: "Yes change it",
            closeOnConfirm: false,
        }, function() {
            if (status == '1') {
                swal("Deactive!", "User status has been inactivated.", "success");
            } else {
                swal("Active!", "User status has been activated.", "success");
            }
            // swal(suc_msg, 'Status change success', 'Success');
            var formData = {
                'ids': ids,
                'status': status,
                'idField': idField,
                'table': table,
                'field': field,
            };
            $.ajax({
                type: 'POST',
                url: urls,
                dataType: 'json',
                async: false,
                data: formData,
                success: function(data) {
                    if (data.isSuccess == true) {
                        window.location.href = window.location.href;
                    } else {
                        // failed condition code here
                    }
                },
            });
        });
    }
</script>
<?php include "includes/admin-footer.php";  ?>