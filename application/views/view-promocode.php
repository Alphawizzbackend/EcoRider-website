<?php include "includes/admin_header.php";  ?>
<div class="page-wrapper">
			<div class="row page-titles">
                <div class="col-md-5 align-self-center">
                    <h3 class="text-themecolor">Promo codes</h3>
                </div>
                <div class="col-md-7 align-self-center">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/dashboard">Home</a></li>
                        <li class="breadcrumb-item active">Promo codes</li>
                    </ol>
                </div>
                <?php if (!empty($admin_ui_add)) { ?><div class="ui-title-actions"><a class="btn btn-primary" href="<?= base_url() . $admin_ui_add[0] ?>"><i class="fa-solid fa-plus" aria-hidden="true"></i> <?= $admin_ui_add[1] ?></a></div><?php } ?>
                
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
                	<div class="editbook"></div>
                    <div class="col-12 bottom_pagination">
                        <div class="card">
                            <div class="card-body">
							<?php  if(isset($error)){ echo $error; }
foreach (array('message' => 'info', 'success_req' => 'success', 'error' => 'danger') as $message_name => $message_class) {
    if (is_string($this->session->flashdata($message_name))) { ?>
<div class="alert alert-<?= $message_class ?>"><?= $this->session->flashdata($message_name) ?></div>
<?php }
} ?>
                               <div><?php $this->load->view('partials/list_filter', array('list' => $list)); ?>
<div class="table-responsive">
<table id="promoList" class="nowrap table table-hover table-striped table-bordered" cellspacing="0" width="100%">
<thead>
<tr>
<th class="ui-main ui-fix">Promo Code</th>
<th class="ui-main ui-num">Amount</th>
<th>Type</th>
<th class="ui-main">Status</th>
<th class="ui-main">Start Date</th>
<th class="ui-main">End Date</th>
<th class="ui-main">Used / Maximum</th>
<th>Customers</th>
<th>Vehicle Type</th>
<th class="ui-num">Min Booking Amount</th>
<th class="ui-num">Max Booking Amount</th>
<th>Message</th>
<th class="ui-main ui-act">Action</th>
</tr>
</thead>
<tbody>
<?php foreach ($list['rows'] as $row1) { ?>
<tr>
<td class="center"><?= Admin_list::e($row1['promocode']) ?></td>
<td class="center"><?= $row1['type'] === 'Percentage' ? Admin_list::e($row1['amount']) . '%' : '₹' . Admin_list::e($row1['amount']) ?></td>
<td class="center"><?= Admin_list::e($row1['type']) ?></td>
<td class="center"><?= Admin_list::status($row1['state']) ?></td>
<td class="center"><?= date('d-m-Y', strtotime($row1['startdate'])) ?></td>
<td class="center"><?= date('d-m-Y', strtotime($row1['enddate'])) ?></td>
<td class="center"><?= (int) $row1['used'] ?> / <?= (int) $row1['no_users'] ?></td>
<td class="center"><?= Admin_list::e($row1['audience']) ?></td>
<td class="center"><?= $row1['vehicle_type'] == '1' ? 'Bike' : 'Car' ?></td>
<td class="center"><?= Admin_list::e($row1['min_order_amount'] ?: '-') ?></td>
<td class="center"><?= Admin_list::e($row1['max_order_amount'] ?: '-') ?></td>
<td class="center wrap-text"><?= Admin_list::e($row1['message']) ?></td>
<td class="center">
<a class="btn btn-sm" href="<?= base_url() ?>admin/edit_promocode?idp=<?= (int) $row1['id'] ?>" title="Edit"><i class="fa-solid fa-pen"></i> Edit</a>
<a href="#" title="<?= (int) $row1['id'] ?>" class="delete btn btn-sm btn-danger"><i class="fa-solid fa-trash-can"></i> Delete</a>
</td>
</tr>
<?php }
if (!$list['rows']) { ?>
<tr><td colspan="13" class="text-center">No records match.</td></tr>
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
<script>
 $(function () {
$(document).on('click',"#promoList .delete",function(){		
	var r = confirm("Are you sure want to delete the Promo Code ");
	if (r == true) {
		var th=$(this);			
		var id = $(this).attr('title');
		
		$.ajax({
			url:'<?php echo base_url();?>admin/promo_delete',
			type:'post',
			data:{'id':id},
			success:function(cancel){
				$(".editbook").show();
				console.log(cancel);
				if(cancel==1){
					$(".editbook").html('<p class="success">Delete Successfully</p>');
					setTimeout(function(){$(".editbook").hide(); }, 1500);
					th.hide();
				  location.reload();
				}
				else{
					$(".editbook").html('<p class="error"></p>').find('p').text(cancel);
						setTimeout(function(){$(".editbook").hide(); }, 6000);
					}
			}
		});  								
	}		   
});				
});
</script>
<?php  include"includes/admin-footer.php";  ?>
