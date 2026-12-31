<?php include "includes/admin_header.php";  ?>
<style>
    .view-info {
        font-size: 14px;
    }
</style>
<!-- ============================================================== -->
<div class="page-wrapper">
    <!-- ============================================================== -->
    <!-- Bread crumb and right sidebar toggle -->
    <!-- ============================================================== -->
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">Rides of a customer</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/dashboard">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/userlist">Customers</a></li>
                <li class="breadcrumb-item active">Rides</li>
            </ol>
        </div>

    </div>
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="row ">
                            <?php

                            $driver_datails = $this->db->query("select * from userdetails where id=" . (int) $_GET['iduser'] . "")->row();

                            ?>
                            <div class="col-sm-6">
                                <div class="viewflex">
                                    <h4><i class="fa-solid fa-circle-user"></i> User Name</h4>
                                    <p><?php echo htmlspecialchars((string) ($driver_datails->username ?? 'Deleted customer')); ?></p>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="viewflex">
                                    <h4><i class="fa-solid fa-square-phone"></i> User Phone</h4>
                                    <p><?php echo htmlspecialchars((string) ($driver_datails->mobile ?? '-')); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <style type="text/css">
        .viewflex p {
            margin-left: 10px;
            color: #000;
            font-weight: 500;
        }

        .viewflex {
            display: flex;
        }
    </style>
    <!--    <div class="driver_name">
    <?php

    $driver_datails = $this->db->query("select * from userdetails where id=" . (int) $_GET['iduser'] . "")->row();

    ?>
    <h1>User Name</h1><p><?php echo htmlspecialchars((string) ($driver_datails->username ?? 'Deleted customer')); ?></p>
    <h1>User Phone</h1><p><?php echo htmlspecialchars((string) ($driver_datails->mobile ?? '-')); ?></p>
    </div> -->
    
    <!-- ============================================================== -->
    <div class="container-fluid">
        <!-- ============================================================== -->
        <!-- Start Page Content -->
        <!-- ============================================================== -->
        <div class="card-group">
            <!-- <div class="card" style="margin: 3px;">
                        <a href="<?php echo site_url('admin/addpoint'); ?>" >
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-12">
                                        <h2 class="m-b-0"><i class="mdi mdi-plus text-info"></i></h2>
                                        <h6 class="card-subtitle">Create New</h6></div>
                                </div>
                            </div>
                        </a>
                    </div>  -->



        </div>


        <!-- Row -->
        <div class="row admin_point">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div>
<?php $this->load->view('partials/booking_table', array('list' => $list, 'with_chat' => false)); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- End PAge Content -->
</div>

<!-- This is data table -->
<script src="https://cdn.datatables.net/buttons/1.2.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/1.2.2/js/buttons.flash.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/2.5.0/jszip.min.js"></script>
<script src="https://cdn.rawgit.com/bpampuch/pdfmake/0.1.18/build/pdfmake.min.js"></script>
<script src="https://cdn.rawgit.com/bpampuch/pdfmake/0.1.18/build/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/1.2.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/1.2.2/js/buttons.print.min.js"></script>
<script src="<?php echo base_url(); ?>assets/plugins/datatables/jquery.dataTables.min.js"></script>
<!-- start - This is for export functionality only -->

<!-- end - This is for export functionality only -->
<script>
    $(function() {
        $(document).on('click', "#example1 .delete", function() {
            var r = confirm("Are you sure want to delete the Booking details ");
            if (r == true) {
                var th = $(this);
                var id = $(this).attr('title');


                $.ajax({
                    url: '<?php echo base_url(); ?>admin/bookingdelete',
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
                            alert("err");
                        }
                    }
                });
            }
        });

    });
</script>
<?php include "includes/admin-footer.php";  ?>