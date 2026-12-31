<?php include "includes/admin_header.php";  ?>
<div class="page-wrapper">
			<div class="row page-titles">
                <div class="col-md-5 align-self-center">
                    <h3 class="text-themecolor">Staff</h3>
                </div>
                <div class="col-md-7 align-self-center">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/dashboard">Home</a></li>
                        <li class="breadcrumb-item active">Staff</li>
                    </ol>
                </div>
                <div class="ui-title-actions"><a class="btn btn-primary" href="<?= base_url() ?>admin/add_backend_user"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add staff member</a></div>
                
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
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                               <div class="table-responsive m-t-40">
                                    <table id="example23" class="display nowrap table table-hover table-striped table-bordered" cellspacing="0" width="100%">
                                        <thead>
                                            <tr>
												<th>Username</th>
												<th>Mobile</th>
												<th>Email</th>
												<th>Action</th>
                                            </tr>
                                        </thead>
                                        <?php $userdetails =array();
										 $query1 = $this->db->query("SELECT * FROM  adminlogin");
										 $adminlogin  = $query1->result_array('adminlogin');
										?>
										<tbody>
										<?php  if(isset($adminlogin) && $adminlogin!=null){ ?>
										<?php foreach($adminlogin  as $row1){	?>
											<tr class="odd gradeX" >
												<td class="center"> <?php echo $row1['username'];?></td>
												<td class="center"> <?php echo $row1['mobile'];?></td>
												<td class="center"> <?php echo $row1['email'];?></td>
												<td class="center"><a class="btn btn-sm" href="<?php echo base_url();?>admin/edit_bakend_user?id2=<?php echo $row1['id'];?>" title="Edit"><i class="fa-solid fa-pen"></i> Edit</a> <a href="#" title="<?php echo $row1['id'];?>" class="delete btn btn-sm btn-danger"><i class="fa-solid fa-trash-can"></i> Delete</a></td>
											</tr>
										  <?php } 
										}else{ ?>
										<tr class="odd gradeX"> 
											<td class="center" colspan="6">No data available. </td>
										</tr>		
										<?php  	} ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
					</div>
				</div>
			</div>
</div>			
<script>
$(function () {
	   $(document).on('click',"#example23 .delete",function(){
			var r = confirm("Are you sure want to delete the user details ");
			if (r == true) {
				var th=$(this);			
				var id = $(this).attr('title');
				$.ajax({
					url:'<?php echo base_url();?>admin/delete_backend',
					type:'post',
					data:{'id':id},
					success:function(cancel){
						console.log(cancel);
						if(cancel==1){
						  th.hide();
						  location.reload();
						}
						else{
						 alert("Error: Record Not Deleted.");
						}
					}
		});  								
			}

    });
});
</script>
<?php  include"includes/admin-footer.php";  ?>
