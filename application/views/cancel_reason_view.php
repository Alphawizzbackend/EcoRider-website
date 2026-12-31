<?php include "includes/admin_header.php";  ?>
<!-- <script src="<?php echo base_url(); ?>assets/jquery-timepicker-min.js"></script> -->

<div class="page-wrapper">
    <!-- ============================================================== -->
    <!-- Bread crumb and right sidebar toggle -->
    <!-- ============================================================== -->
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">Cancel reasons</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/dashboard">Home</a></li>
                <li class="breadcrumb-item active">Cancel reasons</li>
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
            <div class="panel-heading">
                <!-- /.box-header -->
                <?php
                if (($this->session->flashdata('item'))) {
                    $message = $this->session->flashdata('item');
                ?>
                    <div id="mess" class="<?php echo $message['class']; ?>"><?php echo $message['message']; ?></div>
                <?php
                } else {
                }

                ?>
            </div>
            <!-- /.box-header -->
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <!-- -->
                        <div class="">
                            <form role="form" id="SignupForm" method="post" action="<?php echo base_url(); ?>admin/insert_reason" enctype="multipart/form-data">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="user_type">User Type</label>
                                            <select id="user_type" name="user_type" class="form-control regcom samples" required>
                                                <option value="">Select User Type</option>
                                                <option value="User">User</option>
                                                <option value="Driver">Driver</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label>Reason</label>
                                        <textarea id="user_name" name="reason" type="text" class="form-control regcom samples" required>
                                </textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <input type="submit" class="btn btn-primary" value="Save" name="Save">
                                    </div>
                                </div>
                        </div>
                        </form>
                    </div>
                    <!-- -->
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div><?php $this->load->view('partials/list_filter', array('list' => $list)); ?>
<div class="table-responsive">
<table id="reasonList" class="nowrap table table-hover table-striped table-bordered" cellspacing="0" width="100%">
<thead>
<tr>
<th class="ui-main ui-fix">Id</th>
<th class="ui-main">User Type</th>
<th class="ui-main">Reason</th>
<th class="ui-main ui-act">Action</th>
</tr>
</thead>
<tbody>
<?php foreach ($list['rows'] as $row1) { ?>
<tr>
<td class="center"><?= Admin_list::e($row1['id']) ?></td>
<td class="center"><?= Admin_list::e(ucfirst($row1['user_type'])) ?></td>
<td class="center wrap-text"><?= Admin_list::e($row1['reason']) ?></td>
<td class="center">
<a class="btn btn-sm" href="<?= base_url() ?>admin/edit_reason/<?= (int) $row1['id'] ?>" title="Edit"><i class="fa-solid fa-pen"></i> Edit</a>
<a href="#" title="<?= (int) $row1['id'] ?>" class="delete btn btn-sm btn-danger"><i class="fa-solid fa-trash-can"></i> Delete</a>
</td>
</tr>
<?php }
if (!$list['rows']) { ?>
<tr><td colspan="4" class="text-center">No records match.</td></tr>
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

<!--   <script src="<?php echo base_url(); ?>assets/js/validation.js"></script> -->
<?php include "includes/admin-footer.php";  ?>
<script src="<?php echo base_url(); ?>assets/plugins/styleswitcher/jQuery.style.switcher.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
  $(document).on('click', ".delete", function(e) {
    e.preventDefault();
    var th = $(this);
    var id = th.attr('title');

    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '<?php echo base_url(); ?>admin/deletereason',
                type: 'POST',
                data: { id: id },
                success: function(cancel) {
                    if ($.trim(cancel) == '1') {
                        Swal.fire(
                            'Deleted!',
                            'The reason has been deleted.',
                            'success'
                        ).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire(
                            'Not deleted',
                            'The reason could not be deleted. Please try again.',
                            'error'
                        ).then(() => {
                            location.reload();
                        });
                    }
                }
            });
        }
    });
});

</script>