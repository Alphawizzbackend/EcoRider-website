<?php include "includes/admin_header.php";  ?>
    <div class="page-wrapper">
        <div class="row page-titles">
            <div class="col-md-5 align-self-center">
                <h3 class="text-themecolor"> User Details </h3>
            </div>
            <div class="col-md-7 align-self-center">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?php echo base_url();?>admin/dashboard">Home</a></li>
                    <li class="breadcrumb-item">User Management</li>
                    <li class="breadcrumb-item active">View All</li>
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
                <?php if ($this->session->flashdata('message_name')) { ?>
                    <div class="alert alert-success col-md-12" id="selector"><center> <?= $this->session->flashdata('message_name') ?> </center></div> 
                <?php } ?>

                <div class="panel-heading"> <!-- /.box-header -->
                    <?php
                    if(($this->session->flashdata('item'))) {
                        $message = $this->session->flashdata('item'); ?>
                        <div id="mess" class="<?php echo $message['class'];?>"><?php echo $message['message']; ?></div>
                    <?php } ?>
                </div>
                <div class="col-12 bottom_pagination">
                    <div class="card">
                        <div class="card-body">
                            <?php $this->load->view('partials/list_filter', array('list' => $list)); ?>
<div class="table-responsive">
<table id="customerList" class="nowrap table table-hover table-striped table-bordered" cellspacing="0" width="100%">
<thead>
<tr>
<th>ID</th>
<th>Username</th>
<th>Mobile</th>
<th>Email</th>
<th>Gender</th>
<th>City</th>
<th>Referral Code</th>
<th>Wallet Point</th>
<th>Image</th>
<th>Action</th>
</tr>
</thead>
<tbody>
<?php foreach ($list['rows'] as $row1) { ?>
<tr>
<td class="center"><?= Admin_list::e($row1['id']) ?></td>
<td class="center"><?= Admin_list::e($row1['username']) ?></td>
<td class="center"><?= Admin_list::e($row1['mobile']) ?></td>
<td class="center"><?= Admin_list::e($row1['email']) ?></td>
<td class="center"><?= Admin_list::e($row1['gender']) ?></td>
<td class="center"><?= Admin_list::e($row1['city_name'] ?? '-') ?></td>
<td class="center"><?= Admin_list::e($row1['referral_code']) ?></td>
<td class="center"><?= Admin_list::e($row1['wallet_amount']) ?></td>
<td class="center"><img data-enlargable loading="lazy" src="<?= base_url('upload/customer_profiles') . '/' . Admin_list::e(!empty($row1['user_image']) ? $row1['user_image'] : 'no-image-icon-6.png') ?>" width="60" height="60" alt=""></td>
<td class="center">
<a class="btn" title="View booking" href="<?= base_url() ?>admin/view_user_id_booking?iduser=<?= (int) $row1['id'] ?>"><i class="fa-solid fa-users-viewfinder fa-lg"></i></a>
<a class="btn" title="Transactions" href="<?= base_url() ?>admin/user_transaction_history/<?= (int) $row1['id'] ?>"><i class="fa-solid fa-receipt fa-lg"></i></a>
<a class="btn" title="Update" href="<?= base_url() ?>admin/edit_user?id2=<?= (int) $row1['id'] ?>"><i class="fa-solid fa-square-pen fa-lg"></i></a>
<a href="<?= base_url() ?>admin/delete/<?= (int) $row1['id'] ?>" title="Delete" onclick="return confirm('Are you sure delete?')"><i class="fa-solid fa-trash-can fa-lg"></i></a>
</td>
</tr>
<?php }
if (!$list['rows']) { ?>
<tr><td colspan="10" class="text-center">No records match.</td></tr>
<?php } ?>
</tbody>
</table>
</div>
<?php $this->load->view('partials/list_pager', array('list' => $list)); ?>
<div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

		

<?php  include"includes/admin-footer.php";  ?>
<script>
$(function () {
	
 $(document).on('click',"#example1 .delete",function(){
 	
var r = confirm("Are you sure want to delete the user details ");
if (r == true) {
	var th=$(this);			
	var id = $(this).attr('title');
	$.ajax({
		url:'<?php echo base_url();?>admin/delete',
		type:'post',
		data:{'id':id},
		success:function(cancel){
		console.log(cancel);
		if(cancel==1){
		th.hide();
		location.reload();
		}
		else{
		alert("err");
		}
		}
	});  								
}
						   
});				
    });
    </script>
<!-- <link href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css" rel="stylesheet" />

<script src="https://code.jquery.com/jquery-1.9.1.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>

<script>
function sweetalert(ids, status, urls, table, field, suc_msg,idField='') {
  var suc_msg = (suc_msg!='') ? suc_msg : '';    

    swal({
        title: "Do you want to change status?",
        type: "warning",
        showCancelButton: true,
        cancelButtonText: "Cancel",
        confirmButtonColor: "#DD6B55",
        confirmButtonText: "Yes change it",
        closeOnConfirm: false,
    }, function() {
        if(status =='1'){
          swal("Deactive!", "User status has been inactivated.", "success");
        }else{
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

</script> -->
