<?php include "includes/admin_header.php";  ?>
<script src="<?php echo base_url(); ?>assets/jquery-timepicker-min.js"></script>

<div class="page-wrapper">
   <!-- ============================================================== -->
   <!-- Bread crumb and right sidebar toggle -->
   <!-- ============================================================== -->
   <div class="row page-titles">
      <div class="col-md-5 align-self-center">
         <h3 class="text-themecolor">Trip types</h3>
      </div>
      <div class="col-md-7 align-self-center">
         <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/dashboard">Home</a></li>
            <li class="breadcrumb-item active">Trip types</li>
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



         <?php $row = new stdClass; // the old menu file left a $row behind, so this hidden form was always part of the page
         if (isset($row)) { ?>
            <div class="col-md-12 d-none">
               <div class="card">
                  <div class="panel-heading">
                     <?php if ($this->session->flashdata('item')) {
                        $message = $this->session->flashdata('item'); ?>
                        <div id="mess" class="<?php echo $message['class']; ?>">
                           <?php echo $message['message']; ?>
                        </div>
                     <?php } ?>
                  </div>
                  <div class="card-body">
                     <form role="form" id="SignupForm" method="post" action="<?php echo base_url('admin/upload_trip_type'); ?>" enctype="multipart/form-data">
                        <div class="row">
                           <input type="hidden" name="id" value="<?php echo isset($row->id) ? $row->id : ''; ?>">
                           <div class="col-md-6">
                              <div class="form-group">
                                 <label>Type</label>
                                 <input name="type" type="text" class="form-control" required
                                    value="<?php echo isset($row->type) ? htmlspecialchars($row->type) : ''; ?>">
                              </div>
                           </div>
                           <div class="col-md-6">
                              <div class="form-group">
                                 <label>Image</label>
                                 <input name="image" type="file" class="form-control" <?php echo isset($row->image) ? '' : 'required'; ?>>
                                 <?php if (!empty($row->image)) { ?>
                                    <div class="mt-2">
                                       <img src="<?php echo base_url($row->image); ?>" alt="Trip Image" style="max-width: 100px;">
                                    </div>
                                 <?php } ?>
                              </div>
                           </div>

                           <div class="col-md-6">
                              <div class="form-group">
                                 <input type="submit" class="btn btn-primary" value="<?php echo isset($row->id) ? 'Update' : 'Save'; ?>">
                              </div>
                           </div>
                        </div>
                     </form>
                  </div>
               </div>
            </div>
         <?php } ?>
         <!-- Table Section -->
         <div class="col-12 bottom_pagination">
            <div class="card">
               <div class="card-body">
                  <div><?php $this->load->view('partials/list_filter', array('list' => $list)); ?>
<div class="table-responsive">
<table id="tripTypeList" class="nowrap table table-hover table-striped table-bordered" cellspacing="0" width="100%">
<thead>
<tr>
<th class="ui-main ui-fix">ID</th>
<th class="ui-main">Type</th>
<th class="ui-main">Image</th>
<th class="ui-main ui-act">Action</th>
</tr>
</thead>
<tbody>
<?php foreach ($list['rows'] as $row1) { ?>
<tr id="tr_<?= (int) $row1['id'] ?>">
<td class="center"><?= Admin_list::e($row1['id']) ?></td>
<td class="center"><?= Admin_list::e($row1['type']) ?></td>
<td><?php if (!empty($row1['image'])) { ?><img src="<?= Admin_list::e(base_url($row1['image'])) ?>" style="max-height: 60px;" alt=""><?php } else { ?>No Image<?php } ?></td>
<td><a class="btn btn-sm" title="Edit" href="<?= base_url('admin/edit_trip_type/' . (int) $row1['id']) ?>"><i class="fa-solid fa-pen"></i> Edit</a></td>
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
<script src="<?php echo base_url(); ?>assets/js/validation.js"></script>

<link href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css" rel="stylesheet" />

<script src="https://code.jquery.com/jquery-1.9.1.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>

<script>
   $(document).on('click', "#tripTypeList .delete", function() {
      var r = confirm("Are you sure want to delete the driver details ");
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
</script>


<?php include "includes/admin-footer.php";  ?>