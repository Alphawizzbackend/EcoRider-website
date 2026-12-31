<?php include "includes/admin_header.php";  ?>
<div class="page-wrapper">
            <!-- ============================================================== -->
            <!-- Bread crumb and right sidebar toggle -->
            <!-- ============================================================== -->
            <div class="row page-titles">
                <div class="col-md-5 align-self-center">
                    <h3 class="text-themecolor">Edit FAQ</h3>
                </div>
                <div class="col-md-7 align-self-center">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/dashboard">Home</a></li>
                        <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/faq">FAQ</a></li>
                        <li class="breadcrumb-item active">Edit</li>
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
				<div class="box-header with-border">
                  <h3 class="box-title"></h3>
				   <div class="edituser"></div>
                </div><!-- /.box-header -->
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-body">
								<!-- -->
							<?php if ($this->session->flashdata('item')) { $message = $this->session->flashdata('item'); ?>
								<div class="<?= $message['class'] ?>"><?= html_escape($message['message']) ?></div>
							<?php } ?>
								<form action="<?php echo base_url();?>admin/updatefaq" role="form"  method="post" id="signupForm">
								   <div class="row">
								   <div class="col-md-6">
									  <div class="form-group">
										 <label>Question</label>
										 <input name="id" type="hidden" value="<?= (int) $faq['id'] ?>">
										 <input name="title" value="<?= html_escape($faq['title']) ?>" maxlength="255" class="form-control regcom" required>
									  </div>

									  <div class="form-group">
										 <label>Shown To</label>
										 <select name="audience" class="form-control" required>
											<option value="user" <?= $faq['audience'] !== 'driver' ? 'selected' : '' ?>>Customers (customer app)</option>
											<option value="driver" <?= $faq['audience'] === 'driver' ? 'selected' : '' ?>>Drivers (driver app)</option>
										 </select>
									  </div>
									  <?php if (isset($faq['is_active'])) { ?>
									  <div class="form-group">
										 <label>Status</label>
										 <select name="is_active" class="form-control">
											<option value="1" <?= $faq['is_active'] ? 'selected' : '' ?>>Shown</option>
											<option value="0" <?= $faq['is_active'] ? '' : 'selected' ?>>Hidden</option>
										 </select>
									  </div>
									  <?php } ?>

									  <div class="form-group">
										 <label>Answer</label>
										 <textarea name="description" rows="8" class="form-control regcom" required><?= html_escape($faq['description']) ?></textarea>
									  </div>
									  
									  
									  <!-- /.form group -->	  
									  <div class="form-group">
										 <button type="submit" class="btn btn-primary" value="Submit"  name="Save" > Save </button>
										 					  
									  </div>
								   </div>
								  
                                    </div>
								</form>
								<!-- -->
                            </div>
                        </div>
                    </div>
				</div>
			</div>
<?php include "includes/admin-footer.php"; ?>
