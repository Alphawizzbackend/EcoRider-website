<?php include "includes/admin_header.php"; ?>


<link rel="stylesheet" href="//cdnjs.cloudflare.com/ajax/libs/bootstrap-select/1.6.3/css/bootstrap-select.min.css" />
<script src="<?php echo base_url(); ?>assets/jquery-timepicker-min.js"></script>
<style>
    .btn-group label {
        color: #000000 !important;
        margin-bottom: 0px;
    }

    .select_view .btn-group,
    .select_view .btn-group-vertical {
        position: relative;
        display: inline-block;
        vertical-align: middle;
        width: 100% !important;
    }

    .select_view button.multiselect.dropdown-toggle.btn.btn-default {
        width: 100% !important;
        margin-bottom: 15px;
        height: 42px;
    }

    .select_view span.multiselect-selected-text {
        float: left;
    }

    .select_view .dropdown-toggle::after {
        display: inline-block;
        width: 0;
        height: 0;
        margin-left: 0.255em;
        vertical-align: 0.255em;
        content: "";
        border-top: 0.3em solid;
        border-right: 0.3em solid transparent;
        border-bottom: 0;
        border-left: 0.3em solid transparent;
        float: right;
        margin-top: 8px;
    }

    ul.multiselect-container.dropdown-menu.show {
        transform: translate3d(0px, 32px, 0px) !important;
    }

    .dropdown-menu>.active>a,
    .dropdown-menu>.active>a:focus,
    .dropdown-menu>.active>a:hover {
        color: #fff;
        text-decoration: none;
        background-color: #ffe900;
        outline: 0;
    }

    .btn .caret {
        margin-left: 0;
        display: none;
    }

    .bg-primary {
        background-color: #f33f22 !important;
        color: #fff !important;
    }

    h1,
    h2,
    h3,
    h4,
    h5,
    h6 {
        color: #fff;
        font-family: "Poppins", sans-serif;
        font-weight: 400;
    }

    .bg-success {
        background-color: #f33f22 !important;
        color: #fff;
        font-size: 11px;
        padding: 5px;
    }

    .center i {
        color: #fff;
    }

    .bg-warning {
        background-color: #ffb22b !important;
        color: #fff;
        font-size: 11px;
        padding: 5px;
    }

    .bg-danger {
        background-color: #ef5350 !important;
        color: #fff;
        font-size: 11px;
        padding: 5px;
    }

    .bg-info {
        background-color: #1976d2;
        color: #fff;
        font-size: 11px;
        padding: 5px;
    }

    .bg-secondary {
        color: #fff;
        font-size: 11px;
        padding: 5px;
    }

    .table-bordered td,
    .table-bordered th {
        border: 1px solid #dee2e6;
        text-align: center;
    }
</style>
<div class="page-wrapper">
    <!-- ============================================================== -->
    <!-- Bread crumb and right sidebar toggle -->
    <!-- ============================================================== -->
    <div class="container-fluid">
        <div class="row page-titles">
            <div class="col-md-5 align-self-center">
                <h3 class="text-themecolor">Cities and rates</h3>
            </div>
            <div class="col-md-7 align-self-center">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/dashboard">Home</a></li>
                    <li class="breadcrumb-item active">Cities and rates</li>
                </ol>
            </div>
            <div class="">
                <button class="right-side-toggle waves-effect waves-light btn-inverse btn btn-circle btn-sm pull-right m-l-10"><i class="ti-settings text-white"></i></button>
            </div>
        </div>
    </div>
    <div class="container-fluid">
        <div class="row">
            <?php if ($this->session->flashdata('message_name')) { ?>
                <div class="alert alert-success col-md-12">
                    <center> <?= $this->session->flashdata('message_name') ?> </center>
                </div>
            <?php } ?>
            <?php if ($this->session->flashdata('message_name1')) { ?>
                <div class="alert alert-danger col-md-12">
                    <center> <?= $this->session->flashdata('message_name1') ?> </center>
                </div>
            <?php } ?>

            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <!-- -->
                        <form role="form" id="SignupForm" method="post" action="<?php echo base_url('admin/add_city'); ?>" enctype="multipart/form-data">

                            <input name="id" type="hidden" class="form-control" value="<?php echo @$city->id; ?>">

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>City Name</label>
                                        <input name="name" type="text" class="form-control" value="<?php echo @$city->name; ?>"
                                            pattern="[A-Za-z\s]{2,}"
                                            title="City name must be at least 2 characters and contain only letters and spaces"
                                            required>
                                        <input name="id" type="hidden" class="form-control" value="<?php echo @$city->id; ?>">
                                        <small class="text-muted">City name must be unique (case-insensitive)</small>
                                    </div>
                                </div>

                                <!-- <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Vehicle Type with Trip Type</label>
                                        <select id="car_model" name="car_model" class="form-control select2" style="width: 100%;" required>
                                            <option value="">-- Select Vehicle --</option>
                                            <?php if (!empty($car_details)) {
                                                foreach ($car_details as $car_dtls) {
                                                    $selected = (!empty($city->car_model_id) && $city->car_model_id == $car_dtls->id) ? 'selected' : ''; ?>
                                                    <option value="<?= $car_dtls->id ?>" <?= $selected ?>>
                                                        <?= $car_dtls->car_model ?> - <?= $car_dtls->trip_type_name ?>
                                                    </option>
                                            <?php }
                                            } ?>
                                        </select>
                                    </div>
                                </div> -->


                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Vehicle Type with Trip Type</label>
                                        <select id="car_model" name="car_model" class="form-control select2" style="width: 100%;" required>
                                            <option value="">-- Select Vehicle --</option>
                                            <?php if (!empty($car_details)) {
                                                foreach ($car_details as $car_dtls) {
                                                    $selected = (!empty($city->car_model_id) && $city->car_model_id == $car_dtls->id) ? 'selected' : '';
                                                    $trip_type_id = $car_dtls->trip_type_id ?? 0;
                                            ?>
                                                    <option value="<?= $car_dtls->id ?>"
                                                        data-trip-type="<?= $trip_type_id ?>"
                                                        <?= $selected ?>>
                                                        <?= $car_dtls->car_model ?> - <?= $car_dtls->trip_type_name ?>
                                                    </option>
                                            <?php }
                                            } ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="row" id="per_km_charge_section" style="display: none;">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Per KM Charge (₹/km) <span class="text-danger">*</span></label>
                                        <input name="per_km_charge" type="number" class="form-control"
                                            value="<?php echo @$city->per_km_rate; ?>"
                                            min="0" step="0.01" placeholder="0.00" id="per_km_charge_input">
                                        <small class="text-muted">Rate per kilometer for outstation trips</small>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-12">
                                    <div class="card w-100" style="width: 100% !important;">
                                        <div class="card-header bg-primary text-white">
                                            <h5 class="mb-0">
                                                <i class="fas fa-money-bill-wave"></i> Rate Configuration
                                            </h5>
                                        </div>
                                        <div class="card-body d-md-flex">
                                            <div class="col-md-4">
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        <h6 class="text-primary">
                                                            <i class="fas fa-hourglass-half"></i> Hourly Rate
                                                        </h6>

                                                    </div>
                                                    <div class="col-12">
                                                        <div class="form-group">
                                                            <label>Hourly Rate (₹/hour)</label>
                                                            <input name="hourly_rate" type="number" class="form-control"
                                                                value="<?php echo @$city->hourly_rate; ?>"
                                                                min="0" step="0.01" placeholder="0.00" required>
                                                            <small class="text-muted">Standard rate per hour</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <hr>

                                            <div class="col-md-4">
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        <h6 class="text-warning">
                                                            <i class="fas fa-clock"></i> Overtime Rates
                                                        </h6>
                                                    </div>

                                                    <div class="col-md-12">
                                                        <div class="form-group">
                                                            <label>Overtime Rate (₹/hour)</label>
                                                            <input name="overtime_rate" type="number" class="form-control"
                                                                value="<?php echo @$city->overtime_rate; ?>"
                                                                min="0" step="0.01" placeholder="0.00" required>
                                                            <small class="text-muted">Under 60 min overtime: charged per minute (hourly rate ÷ 60)</small>
                                                        </div>
                                                    </div>


                                                </div>
                                            </div>
                                            <hr>
                                            <div class="col-md-4">
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        <h6 class="text-danger">
                                                            <i class="fas fa-moon"></i> Night Rates
                                                        </h6>
                                                    </div>
                                                    <div class="col-md-12">
                                                        <div class="form-group">
                                                            <label>Night Rate (₹/hour)</label>
                                                            <input name="night_rate" type="number" class="form-control"
                                                                value="<?php echo @$city->night_rate; ?>"
                                                                min="0" step="0.01" placeholder="0.00" required>
                                                            <small class="text-muted">Rate during night hours</small>
                                                        </div>
                                                    </div>

                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row mt-3">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save"></i> Save City & Rates
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <?php $this->load->view('partials/list_filter', array('list' => $list)); ?>
<div class="table-responsive">
<table id="cityList" class="nowrap table table-hover table-striped table-bordered" cellspacing="0" width="100%">
<thead>
<tr>
<th class="ui-main ui-fix">ID</th>
<th class="ui-main ui-fix">City Name</th>
<th class="ui-main">Vehicle Type</th>
<th class="ui-main">Trip Type</th>
<th class="ui-main">Status</th>
<th class="ui-main ui-num">Hourly Rate</th>
<th class="ui-num">Overtime Rate</th>
<th class="ui-num">Night Rate</th>
<th>Night Hours</th>
<th class="ui-num">Per KM Charge</th>
<th class="ui-main ui-act">Action</th>
</tr>
</thead>
<tbody>
<?php foreach ($list['rows'] as $row1) {
    $car_dtls = (object) array_map(array('Admin_list', 'e'), $row1);
    $is_on = $car_dtls->status == '1'; ?>
<tr>
<td class="center"><?= $car_dtls->id ?></td>
<td class="center"><?= $car_dtls->name ?></td>
<td class="center"><?= $car_dtls->car_model ?: '-' ?></td>
<td class="center"><?= $car_dtls->trip_type ?: '-' ?></td>
<td class="center"><a class="ui-status <?= $is_on ? 'is-active' : 'is-inactive' ?> waves-effect" href="javascript:void(0);" title="<?= $is_on ? 'Active' : 'Inactive' ?>, click to change"
    onclick="sweetalert('<?= $car_dtls->id ?>','<?= $car_dtls->status ?>','<?= base_url('admin/updateStatus1') ?>','city','status','<?= $is_on ? 'Deactivated' : 'Activated' ?>','id');"><?= $is_on ? 'Active' : 'Inactive' ?></a></td>
<td class="center">₹<?= number_format((float) $car_dtls->hourly_rate, 2) ?>/hr</td>
<td class="center">₹<?= number_format((float) $car_dtls->overtime_rate, 2) ?>/hr<br><small>&lt;60m: ₹<?= number_format((float) $car_dtls->overtime_rate / 60, 2) ?>/min</small></td>
<td class="center">₹<?= number_format((float) $car_dtls->night_rate, 2) ?>/hr</td>
<td class="center"><?= $car_dtls->night_start ? substr($car_dtls->night_start, 0, 5) . ' - ' . substr($car_dtls->night_end, 0, 5) : 'Not set' ?></td>
<td class="center"><?= in_array($car_dtls->trip_type_id, [3, 4]) ? '₹' . number_format((float) $car_dtls->per_km_rate, 2) . '/km' : 'N/A' ?></td>
<td class="center">
<a class="btn btn-sm" title="Update" href="<?= base_url() ?>admin/city/<?= $car_dtls->id ?>"><i class="fa-solid fa-pen"></i> Edit</a>
<a href="<?= base_url() ?>admin/delete_city/<?= $car_dtls->id ?>" title="<?= $car_dtls->id ?>" class="btn btn-danger btn-sm delete"
    onclick="return confirm('Are you sure you want to delete this city?')"><i class="fa-solid fa-trash-can"></i> Delete</a>
</td>
</tr>
<?php }
if (!$list['rows']) { ?>
<tr class="odd gradeX"><td class="center" colspan="11">No cities match.</td></tr>
<?php } ?>
</tbody>
</table>
<?php $this->load->view('partials/list_pager', array('list' => $list)); ?>



                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?php echo base_url(); ?>assets/js/validation.js"></script>

<script>
    $("#SignupForm").validate({
        rules: {
            car_type: "required",
            name: "required",
        }
    });

    $(document).on('change', '#vehicleType', function() {
        let selectedOption = $(this, 'option:selected').val();
        $.ajax({
            url: '<?= base_url('admin/get_driver_lists') ?>',
            type: 'GET',
            dataType: 'json',
            data: {
                vehicle_type: selectedOption
            },
            success: function(response) {
                let data = [];
                $.each(response, function(index, resp) {

                    console.log(resp);
                    data.push({

                        label: resp.user_name + (resp.phone),
                        value: resp.id
                    })
                });
                $("#multiselect").multiselect('dataprovider', data);
            }
        });
    });

    $(document).on('click', ".deleteqq", function() {
        var r = confirm("Are you sure you want to delete this city?");
        if (r == true) {
            var th = $(this);
            var id = $(this).attr('title');
            $.ajax({
                url: '<?php echo base_url(); ?>admin/delete_inc',
                type: 'post',
                data: {
                    'id': id
                },
                success: function(cancel) {
                    if (cancel == 1) {
                        th.hide();
                        location.reload();
                    } else {
                        alert("Error: Record Not Deleted.");
                    }
                }
            });
        }
    });
</script>

<?php include "includes/admin-footer.php"; ?>

<script src="<?php echo base_url(); ?>assets/js/validation.js"></script>
<link href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css" rel="stylesheet" />

<script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>


<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-multiselect/0.9.13/js/bootstrap-multiselect.min.js"></script>
<script type="text/javascript">
    $(document).ready(function() {
        $('#multiselect').multiselect({
            buttonWidth: '160px',
            includeSelectAllOption: true,
            nonSelectedText: 'Select drivers',
            placeholder: "Select drivers"
        });
    });

    function getSelectedValues() {
        var selectedVal = $("#multiselect").val();
        for (var i = 0; i < selectedVal.length; i++) {
            function innerFunc(i) {
                setTimeout(function() {
                    location.href = selectedVal[i];
                }, i * 2000);
            }
            innerFunc(i);
        }
    }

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
                swal("Deactive!", "City has been deactivated.", "success");
            } else {
                swal("Active!", "City has been activated.", "success");
            }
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
                    } else {}
                },
            });
        });
    }
</script>
<script type="text/javascript">
    $("#promocode_reg").validate({
        rules: {
            promocode: "required",
            type: "required",
            amount: "required",
            startdate: "required",
            enddate: "required",
            status: "required",

        },
        submitHandler: function(form) {
            var promocode = $('#promocode').val();
            amount = $('#amount').val();
            startdate = $('#startdate').val();
            enddate = $('#enddate').val();
            if (!promocode) {

                $("#promocode").addClass('error-admin');
                $("#promocode").focus();
                return false;
            }
            if (!amount) {

                $("#amount").addClass('error-admin');
                $("#amount").focus();
                return false;
            }
            if (!startdate) {

                $("#startdate").addClass('error-admin');
                $("#startdate").focus();
                return false;
            }
            if (!enddate) {

                $("#enddate").addClass('error-admin');
                $("#enddate").focus();
                return false;
            }

            var value = $("#promocode_reg").serialize();

            $.ajax({
                url: '<?php echo base_url(); ?>index.php/admin/insert_promocode',
                type: 'post',
                data: value,
                success: function(res) {
                    $(".promo-add").show();
                    console.log(res);
                    if (res == 1) {
                        $(".promo-add").html('<p class="alert alert-success">Promo Code Entered Successfully</p>');
                        setTimeout(function() {
                            $(".promo-add").hide();
                        }, 1500);
                        $('#promocode_reg')[0].reset();
                    } else {
                        $(".promo-add").html('<p class="error">Errorr </p>');
                        setTimeout(function() {
                            $(".promo-add").hide();
                        }, 1500);
                    }
                }
            });
            return false;
        }
    });
    $(document).ready(function() {

        $('.regcom').on('change', function() {
            var a = $(this).val();
            if (a != '') {
                $(this).removeClass('error-admin');
            } else {
                $(this).addClass('error-admin');
                return false;
            }
        });
    });
</script>
<script src="<?php echo base_url(); ?>assets/js/validation.js"></script>
<script type="text/javascript">
    $(document).ready(function() {
        $("#cartype").on('change', function() {


            var level = $(this).val();
            if (level) {
                $.ajax({
                    type: 'GET',
                    url: '<?php echo base_url(); ?>admin/getCategory/' + level,
                    success: function(data) {


                        var obj = JSON.parse(data);
                        if (obj.length > 0) {
                            $("#selectmodel option").remove();
                            $('#selectmodel').append("<option value='' >Select Model</option>");
                            for (var i = 0; i < obj.length; i++) {
                                $('#selectmodel').append("<option value='" + obj[i].id + "' >" + obj[i].car_model + "</option>");
                            }
                        } else {
                            $("#selectmodel option").remove()
                            $('#selectmodel').append("<option value=''>Not available</option>");
                        }
                    }
                });
            }
        });

    });

    window.test = function(e) {

        if (e.value === '1') {
            var element1 = document.getElementById("vehicle_info");
            element1.classList.add("d-none");
        } else if (e.value === '2') {
            var element1 = document.getElementById("vehicle_info");
            element1.classList.remove("d-none");
        }
    }


    window.test1 = function(e) {


        var dtToday = new Date();

        var month = dtToday.getMonth() + 1;
        var day = dtToday.getDate();
        var year = dtToday.getFullYear();

        if (month < 10)
            month = '0' + month.toString();
        if (day < 10)
            day = '0' + day.toString();

        var minDate = year + '-' + month + '-' + day;
        $('#datepicker').attr('min', minDate);
    }
    window.test12 = function(e) {


        var dtToday = new Date();

        var month = dtToday.getMonth() + 1;
        var day = dtToday.getDate();
        var year = dtToday.getFullYear();

        if (month < 10)
            month = '0' + month.toString();
        if (day < 10)
            day = '0' + day.toString();

        var minDate = year + '-' + month + '-' + day;
        $('#datepicker1').attr('min', minDate);
    }
</script>

<script>
    $(document).ready(function() {
        function togglePerKmCharge() {
            var selectedOption = $('#car_model option:selected');
            var tripType = selectedOption.data('trip-type');
            var perKmSection = $('#per_km_charge_section');
            var perKmInput = $('#per_km_charge_input');

            if (tripType == 3 || tripType == 4) {
                perKmSection.show();
                perKmInput.prop('required', true);
            } else {
                perKmSection.hide();
                perKmInput.prop('required', false);
                perKmInput.val('');
            }
        }

        togglePerKmCharge();

        $('#car_model').change(function() {
            togglePerKmCharge();
        });

        $("#SignupForm").validate({
            rules: {
                car_model: "required",
                name: "required",
                per_km_charge: {
                    required: function() {
                        var selectedOption = $('#car_model option:selected');
                        var tripType = selectedOption.data('trip-type');
                        return (tripType == 3 || tripType == 4);
                    }
                }
            },
            messages: {
                per_km_charge: {
                    required: "Per KM charge is required for outstation vehicles"
                }
            }
        });
    });
</script>