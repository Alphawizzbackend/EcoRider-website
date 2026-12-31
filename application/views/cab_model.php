<?php include "includes/admin_header.php";  ?>
<script src="<?php echo base_url(); ?>assets/jquery-timepicker-min.js"></script>

<div class="page-wrapper">
    <!-- ============================================================== -->
    <!-- Bread crumb and right sidebar toggle -->
    <!-- ============================================================== -->
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">Vehicle types</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/dashboard">Home</a></li>
                <li class="breadcrumb-item active">Vehicle types</li>
            </ol>
        </div>
        <div class="">
            <button class="right-side-toggle waves-effect waves-light btn-inverse btn btn-circle btn-sm pull-right m-l-10"><i class="ti-settings text-white"></i></button>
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
            <?php if ($this->session->flashdata('message_name')) { ?>
                <div class="alert alert-success col-md-12" id="selector">
                    <center> <?= $this->session->flashdata('message_name') ?> </center>
                </div>
            <?php } ?>
            <?php if ($this->session->flashdata('message_name1')) { ?>
                <div class="alert alert-danger col-md-12" id="selector">
                    <center> <?= $this->session->flashdata('message_name1') ?> </center>
                </div>
            <?php } ?>
            <div class="panel-heading">
                <!-- /.box-header -->






            </div>
            <!-- /.box-header -->
            <div class="col-md-12">
                <div class="card">
                    <div class="panel-heading"> <!-- /.box-header -->
                        <?php
                        if (($this->session->flashdata('item'))) {
                            $message = $this->session->flashdata('item'); ?>
                            <!-- <div id="mess" class="<?php echo $message['class']; ?>"><?php echo $message['message']; ?></div> -->
                        <?php } ?>
                    </div>
                    <div class="card-body">
                        <!-- -->

                        <form role="form" id="SignupForm" method="post" action="<?php echo base_url('admin/add_cabmodel'); ?>" enctype="multipart/form-data">
                            <div class="row">

                                <div class="col-md-6">
                                    <div class="form-group ">
                                        <label>Trip Type</label>
                                        <select id="cartype" class="form-control select2" style="width: 100%;" name="is_minioutstation" required>
                                            <option value='' selected disabled>Type</option>
                                            <?php
                                            $query1 = $this->db->query("SELECT * FROM trip_types");
                                            foreach ($query1->result_array() as $row1) { ?>
                                                <option value="<?php echo $row1['id']; ?>"><?php echo $row1['type']; ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>

                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Vehicle Model Name</label>
                                        <input name="car_model" type="text" class="form-control " required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Transmission Type</label>
                                        <select name="transmission_type" class="form-control select2" style="width: 100%;" required>
                                            <option value='' selected disabled>Select Transmission Type</option>
                                            <option value="manual">Manual</option>
                                            <option value="auto">Automatic</option>
                                        </select>
                                    </div>
                                </div>
                                <!-- <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Per Hours Charges</label>
                                        <input name="per_hour_charges" type="number" min='0' class="form-control " required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Per Hours Overtime Charges</label>
                                        <input name="per_hour_overtime_charges" type="number" min='0' class="form-control " required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Per Hours Night Charges</label>
                                        <input name="per_hour_night_charges" type="number" min='0' class="form-control " required>
                                    </div>
                                </div> -->
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Car Image</label>
                                        <input name="car_image" type="file" class="form-control " required>
                                    </div>
                                </div>
                                <div class="col-md-6 d-flex align-items-center">
                                    <div class="form-group m-0 mt-1">
                                        <input type="submit" class="btn btn-primary" value="Save">
                                    </div>
                                </div>
                            </div>
                        </form>

                    </div>
                    <!-- -->
                </div>
            </div>


            <div class="col-12 bottom_pagination">
                <div class="card">
                    <div class="card-body">
                        <div><?php $this->load->view('partials/list_filter', array('list' => $list)); ?>
<div class="table-responsive">
<table id="vehicleList" class="nowrap table table-hover table-striped table-bordered" cellspacing="0" width="100%">
<thead>
<tr>
<th class="ui-main ui-fix">Model Id</th>
<th class="ui-main ui-fix">Vehicle Model Name</th>
<th class="ui-main">Transmission Type</th>
<th class="ui-main">Trip Type</th>
<th class="ui-main">Car Image</th>
<th class="ui-main">Status</th>
<th class="ui-main ui-act">Action</th>
</tr>
</thead>
<tbody>
<?php foreach ($list['rows'] as $row1) { ?>
<tr id="tr_<?= (int) $row1['id'] ?>">
<td class="center"><?= Admin_list::e($row1['id']) ?></td>
<td class="center"><?= Admin_list::e($row1['car_model']) ?></td>
<td class="center"><?= Admin_list::e(ucfirst((string) $row1['transmission_type'])) ?></td>
<td class="center"><?= Admin_list::e($row1['trip_type_name'] ?? '-') ?></td>
<td class="center"><?php if (!empty($row1['car_image'])) { ?><img loading="lazy" src="<?= base_url('upload/customer_profiles') . '/' . Admin_list::e($row1['car_image']) ?>" alt="Car Image" style="max-height: 60px;"><?php } else { ?>No Image<?php } ?></td>
<td class="center"><a class="ui-status <?= $row1['status'] == '1' ? 'is-active' : 'is-inactive' ?> waves-effect" href="javascript:void(0);" title="<?= $row1['status'] == '1' ? 'Active' : 'Inactive' ?>, click to change"
    onclick="sweetalert('<?= (int) $row1['id'] ?>', '<?= (int) $row1['status'] ?>', '<?= base_url('admin/updateStatus12') ?>', 'car_model', 'status', '<?= $row1['status'] == '1' ? 'Deactivated' : 'Activated' ?>', 'id');"><?= $row1['status'] == '1' ? 'Active' : 'Inactive' ?></a></td>
<td class="center"><a class="btn btn-sm" title="Update" href="<?= base_url() ?>admin/edit_model/<?= (int) $row1['id'] ?>"><i class="fa-solid fa-pen"></i> Edit</a></td>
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
<script src="<?php echo base_url(); ?>assets/js/validation.js"></script>

<link href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css" rel="stylesheet" />

<script src="https://code.jquery.com/jquery-1.9.1.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>

<script>
    /*$("#SignupForm").validate({
	rules: {
		car_type: "required",
		name: "required",
	}
});*/


    $(document).on('click', "#vehicleList .delete", function() {
        var r = confirm("Delete this vehicle? This cannot be undone.");
        if (r == true) {
            var th = $(this);
            var id = $(this).attr('title');
            $.ajax({
                url: '<?php echo base_url(); ?>admin/delete_car_model',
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
</script>
<?php include "includes/admin-footer.php";  ?>
<script src="<?php echo base_url(); ?>assets/js/validation.js"></script>