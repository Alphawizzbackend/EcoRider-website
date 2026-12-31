<?php include "includes/admin_header.php";
$query1 = $this->db->query("SELECT * FROM  role where rolename!='admin'"); ?>
<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">Add staff member</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/dashboard">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/backened_user">Staff</a></li>
                <li class="breadcrumb-item active">Add</li>
            </ol>
        </div>
    </div>
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <div class="adminuser1" tabindex="-1"></div>
                <form role="form" method="post" id="user_reg">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="signup-username">Username</label>
                            <input class="form-control regcom sample" placeholder="Username" name="username" id="signup-username">
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="signup-password">Password</label>
                            <input class="form-control regcom" placeholder="Password" name="password" id="signup-password" type="password" autocomplete="new-password">
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="signup-role">Role</label>
                            <select class="form-control select2" style="width: 100%;" name="role" id="signup-role">
                                <?php foreach ($query1->result_array('role') as $role_get) { ?>
                                <option value="<?php echo $role_get['rolename']; ?>"><?php echo $role_get['rolename']; ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="signup-email">Email</label>
                            <input class="form-control regcom" placeholder="E-mail" name="email" id="signup-email">
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="signup-mobile">Mobile</label>
                            <input type="number" class="form-control regcom" placeholder="Mobile" name="mobile" id="signup-mobile">
                        </div>
                    </div>
                    <input type="button" class="btn btn-primary" value="Submit" name="Save" id="useradd">
                    <button type="reset" class="btn btn-secondary">Reset</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include "includes/admin-footer.php"; ?>
<script type="text/javascript">
$(document).ready(function(){
	    $(".regcom").on("keydown", function (e) {
        return e.which !== 32;
	    });  
	
        $('.sample').keyup(function()
	     {
			var yourInput = $(this).val();
			re = /[`~!@#$%^&*()_|+\-=?;:'",.<>\{\}\[\]\\\/]/gi;
			var isSplChar = re.test(yourInput);
			if(isSplChar)
			{
				var no_spl_char = yourInput.replace(/[`~!@#$%^&*()_|+\-=?;:'",.<>\{\}\[\]\\\/]/gi, '');
				$(this).val(no_spl_char);
			}
		});	
        $('.regcom').on('change', function (){
		   var a = $(this).val();
		   if(a != '') {
			   $(this).removeClass('error-admin');
		   } else {
				$(this).addClass('error-admin');
		   }
			  
	   });						   


	 function ValidateEmail(email) {
			var expr = /^([\w-\.]+)@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.)|(([\w-]+\.)+))([a-zA-Z]{2,4}|[0-9]{1,3})(\]?)$/;
			return expr.test(email);
		};
		$("#signup-username").on("keydown", function (e) {
		return e.which !== 32;
		});
			$("#useradd").click(function(){
			var username = $('#signup-username').val();
			mobile = $('#signup-mobile').val();
			email = $('#signup-email').val();
			password =  $('#signup-password').val();
			var pattern = /^\d{10}$/;


			if(!username){

			  $( "#signup-username" ).addClass('error-admin');
				$("#signup-username").focus();
				return false;
			}
			if(!password){
				
			   $( "#signup-password" ).addClass('error-admin');
				$("#signup-password").focus();
				return false;
			} if(!ValidateEmail(email)){
			   
			   $( "#signup-email" ).addClass('error-admin');
				$("#signup-email").focus();
				return false;
			}


			if(!pattern.test(mobile)){
			   
			   $( "#signup-mobile" ).addClass('error-admin');
				$("#signup-mobile").focus();
				return false;
			}


            var value =$("#user_reg").serialize() ;

			$.ajax({
				url:'<?php echo base_url();?>admin/insert_backend_user',
				method:'post',
				data:value,
				success:function(res){
					$(".adminuser1").show();
					console.log(res);
					if(res==3){
						$(".adminuser1").focus();
						$(".adminuser1").html('<p class="error">User Already Exist!!!</p>');
						setTimeout(function(){$(".adminuser1").hide(); }, 3000);
					}
					else if(res==0){
						$(".adminuser1").focus();
						$(".adminuser1").html('<p class="error">Sorry Error Occured!!!</p>');
						setTimeout(function(){$(".adminuser1").hide(); }, 3000);
					} else if(res==5){
						$(".adminuser1").html('<p class="error">The password must have at least 8 characters</p>');
					} else if(res==4){
						$(".adminuser1").focus();
					   $(".adminuser1").html('<p class="error">Email Already Exist!!!</p>');
					   setTimeout(function(){$(".adminuser1").hide(); }, 3000);
					}else{
						$(".adminuser1").focus();

						$(".adminuser1").html('<p class="success">User Registered Successfully</p>');
						setTimeout(function(){$(".adminuser1").hide(); }, 1500);
						$('#user_reg')[0].reset();
						 window.location.href="<?php echo base_url();?>index.php/admin/backened_user";
					}
				}
			});
	   });
   });


</script>
