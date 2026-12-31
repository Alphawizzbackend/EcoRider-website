<?php include "includes/admin_header.php";  ?>
<!-- <script src="<?php echo base_url();?>assets/jquery-timepicker-min.js"></script> -->

<div class="page-wrapper">
   <!-- ============================================================== -->
   <!-- Bread crumb and right sidebar toggle -->
   <!-- ============================================================== -->
   <div class="row page-titles">
      <div class="col-md-5 align-self-center">
         <h3 class="text-themecolor">FAQ</h3>
      </div>
      <div class="col-md-7 align-self-center">
         <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/dashboard">Home</a></li>
            <li class="breadcrumb-item active">FAQ</li>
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
                if(($this->session->flashdata('item'))) {
                    $message = $this->session->flashdata('item');
                    ?>
                <div id="mess" class="<?php echo $message['class'];?>"><?php echo $message['message']; ?></div>
                <?php
                }else{
                }
                    
                ?>                         
            </div>
            <!-- /.box-header -->
            <div class="col-md-12">
                <div class="card">
                <div class="card-body">
                    <!-- -->
                    <div class="">
                        <form role="form" id="SignupForm" method="post" action="<?php echo base_url();?>admin/insert_faq" enctype="multipart/form-data">
                            <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Question</label>
                                    <input  id="user_name" name="title" type="text" maxlength="255" class="form-control regcom samples" required>
                                </div>
                                <div class="form-group">
                                    <label>Shown To</label>
                                    <select name="audience" class="form-control" required>
                                        <option value="">Select</option>
                                        <option value="user">Customers (customer app)</option>
                                        <option value="driver">Drivers (driver app)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label>Answer</label>
                                <textarea name="description" rows="5" class="form-control regcom samples" required></textarea>
                            </div>
                            <div class="col-md-6">
                                <input type="submit" class="btn btn-primary" value="Save"  name="Save" >
                            </div>
                            <!-- <button type="reset" class="btn btn-primary">Reset </button> -->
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
<table id="faqList" class="nowrap table table-hover table-striped table-bordered" cellspacing="0" width="100%">
<thead>
<tr>
<th class="ui-main ui-fix">Id</th>
<th class="ui-main">Question</th>
<th>Answer</th>
<th class="ui-main">Shown To</th>
<th class="ui-main">Status</th>
<th class="ui-main ui-act">Action</th>
</tr>
</thead>
<tbody>
<?php foreach ($list['rows'] as $row1) { ?>
<tr>
<td class="center"><?= Admin_list::e($row1['id']) ?></td>
<td class="center wrap-text"><?= Admin_list::e($row1['title']) ?></td>
<td class="center wrap-text"><?= nl2br(Admin_list::e($row1['description'])) ?></td>
<td class="center"><?= $row1['audience'] === 'driver' ? 'Drivers' : 'Customers' ?></td>
<td class="center"><?= isset($row1['is_active']) && !$row1['is_active'] ? '<span class="ui-status is-hidden">Hidden</span>' : '<span class="label label-success">Shown</span>' ?></td>
<td class="center">
<a class="btn btn-sm" href="<?= base_url() ?>admin/edit_faq/<?= (int) $row1['id'] ?>" title="Edit"><i class="fa-solid fa-pen"></i> Edit</a>
<a href="#" title="<?= (int) $row1['id'] ?>" class="delete btn btn-sm btn-danger"><i class="fa-solid fa-trash-can"></i> Delete</a>
</td>
</tr>
<?php }
if (!$list['rows']) { ?>
<tr><td colspan="6" class="text-center">No records match.</td></tr>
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

<!--   <script src="<?php echo base_url();?>assets/js/validation.js"></script> -->
<?php  include"includes/admin-footer.php";  ?>
    <script src="<?php echo base_url(); ?>assets/plugins/styleswitcher/jQuery.style.switcher.js"></script>
<script>

$(document).on('click',"#faqList .delete",function(e){
e.preventDefault();
var r = confirm("Are you sure want to delete the Faq ");
if (r == true) {
var th=$(this);         
var id = $(this).attr('title');
    $.ajax({
    url:'<?php echo base_url();?>admin/deletefaq',
    type:'post',
    data:{'id':id},
    success:function(cancel){
        if($.trim(cancel)=='1'){
            th.hide();
            alert("The FAQ was deleted.");
            location.reload();
        }
        else{
            alert("Error: Record Not Deleted.");
        }
        }
    });                                 
}
});
</script>


