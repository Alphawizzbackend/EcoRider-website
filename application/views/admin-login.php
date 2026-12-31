<!DOCTYPE html>
<html>
   <head>
      <meta charset="utf-8">
      <meta http-equiv="X-UA-Compatible" content="IE=edge">
      <title>Log in</title>
      <!-- Tell the browser to be responsive to screen width -->
      <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
      <!-- Bootstrap 3.3.5 -->
      <link rel="stylesheet" href="<?php echo base_url();?>assets/css/bootstrap.min.css">
      <!-- Font Awesome -->
      <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.4.0/css/font-awesome.min.css">
      <!-- Ionicons -->
      <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
      <!-- Theme style -->
      <link rel="stylesheet" href="<?php echo base_url();?>assets/adminlte/dist/css/AdminLTE.min.css">
      <!-- iCheck -->
      <link rel="stylesheet" href="<?php echo base_url();?>assets/adminlte/plugins/iCheck/square/blue.css">
      <!-- the font of the admin panel -->
      <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Poppins:400,500,600">
   </head>
   <style>
      /* same colours as assets/css/admin-theme.css */
      body.login-page, .login-page .form-control, .login-page .btn, h4.login-box-msg {
      font-family: "Poppins", "Helvetica Neue", Arial, sans-serif;
      }
      .loginblock {
      background: url('<?= base_url('upload/background-3.jpg') ?>');
      background-size: cover;
      background-position: top center;
      background-repeat: no-repeat;
      position: relative;
      min-height: 100vh;
      display: flex;
      align-items: center;
      }
      .loginblock:before {
      content: "";
      background: rgb(34 38 44 / 72%);
      position: absolute;
      width: 100%;
      height: 100%;
      }
      .login-box {
      width: 380px;
      max-width: 100%;
      margin: 24px auto;
      position: relative;
      }
      .login-box-body {
      overflow: hidden;
      padding: 0 28px 28px;
      border-top: 0;
      border-radius: 12px;
      background: linear-gradient(#22262c 50px, #fff 50px); /* dark behind the round corners of the logo bar */
      color: #1f2937;
      box-shadow: 0 16px 48px rgb(0 0 0 / 35%);
      }
      /* the logo has white letters */
      .login-logo {
      margin: 0 -28px 24px;
      padding: 14px;
      background: #22262c;
      }
      h4.login-box-msg {
      padding: 0 0 18px;
      color: #1f2937;
      font-size: 17px;
      font-weight: 600;
      }
      .login-page .form-control {
      height: 44px;
      padding: 8px 42px 8px 12px;
      border: 1px solid #c9d0d9;
      border-radius: 8px;
      color: #1f2937;
      font-size: 16px;
      }
      .login-page .form-control::placeholder {color: #6b7280;}
      .login-page .form-control:focus {
      border-color: #1d4ed8;
      box-shadow: 0 0 0 3px rgb(29 78 216 / 15%);
      }
      .login-page .form-control-feedback {
      width: 42px;
      height: 44px;
      line-height: 44px;
      color: #6b7280;
      font-size: 16px;
      }
      .login-page .btn-primary {
      height: 44px;
      margin-top: 6px;
      border: 0;
      border-radius: 8px;
      background: #c8321a;
      color: #fff;
      font-size: 15px;
      font-weight: 600;
      }
      .login-page .btn-primary:hover, .login-page .btn-primary:focus {background: #a62814 !important; color: #fff;}
      .login-page .btn-primary:focus-visible {outline: 2px solid #1d4ed8; outline-offset: 2px;}
      .login_page .alert {
      margin: 14px 0 0 !important;
      padding: 10px 14px !important;
      border: 1px solid #f2bcb6 !important;
      border-radius: 8px;
      background: #fde8e6 !important;
      color: #b42318 !important;
      text-align: center !important;
      }
   </style>
   <body class="hold-transition login-page">
      <section class="loginblock">
         <div class="container">
            <div class="row">
               <div class="login-box">
                 
                  <!-- /.login-logo -->
                  <div class="login-box-body">
                  <div class="login-logo" >
                     <img class="circle" src="<?php echo base_url();?>upload/logo.png" style="     width: 140px;
                        border-radius: 10px;">
                  </div>
                     <h4 class="login-box-msg">Sign in to start your session</h4>
                     <!--<form action="../../index2.html" method="post">-->	
                     <form role="form" id="adminlog">
                        <div class="form-group has-feedback">
                           <div class="form-group">
                              <label class="sr-only" for="login_name">Username</label>
                              <input class="form-control" id="login_name" placeholder="Username" name="email" type="text" autofocus maxlength="250" value="">
                           </div>
                           <span class="glyphicon glyphicon-envelope form-control-feedback"></span>
                        </div>
                        <div class="form-group has-feedback">
                           <div class="form-group">
                              <label class="sr-only" for="login_password">Password</label>
                              <input class="form-control" id="login_password" placeholder="Password" name="password" type="password" maxlength="72" value="">
                           </div>
                           <span class="fa fa-unlock-alt form-control-feedback"></span>
                        </div>
                        <div class="row">
                           <!--  <div class="col-xs-8">
                              <div class="checkbox icheck">
                                                     <label>
                                                        <input  type="checkbox" value="Remember Me" name="rememberme"> Remember Me
                                                     </label>
                              </div>
                              </div> --><!-- /.col -->
                           <div class="col-xs-12">
                              <input type="button" class="btn btn-primary btn-block btn-flat" value="Sign In" id="sublog">
                              <div class="atest2 login_page"></div>
                           </div>
                           <!-- /.col -->
                        </div>
                     </form>
                  </div>
                  <!-- /.login-box-body -->
               </div>
               <!-- /.login-box -->
            </div>
            <!--   <div class="row">
               <marquee><img src="<?php echo base_url(); ?>upload/taxibottom.png" height="80"></marquee>
               
               </div> -->
         </div>
      </section>
      <!-- jQuery 2.1.4 -->
      <script src="<?php echo base_url();?>assets/adminlte/plugins/jQuery/jQuery-2.1.4.min.js"></script>
      <!-- Bootstrap 3.3.5 -->
      <script src="<?php echo base_url();?>assets/adminlte/bootstrap/js/bootstrap.min.js"></script>
      <!-- iCheck -->
      <script src="<?php echo base_url();?>assets/adminlte/plugins/iCheck/icheck.min.js"></script>
      <script type="text/javascript">
         $(function () {
             $('input').iCheck({
               checkboxClass: 'icheckbox_square-blue',
               radioClass: 'iradio_square-blue',
               increaseArea: '20%' // optional
             });
         });
         
         
         $(document).ready(function () {
         $('#adminlog input').keypress(function(e) {
         if (e.keyCode == 13) {
         $('#sublog').click();
         //alert("dfdf");
         }
         });
         $("#sublog").click(function(){
         var value =$("#adminlog").serialize() ;
         $.ajax({
         url:'<?php echo base_url();?>admin/adminlogin',
         type:'post',
         data:value,
         success:function(result){
           
         	$(".atest2").show();
         	console.log(result);
         	if(result==2){
         		$(".atest2").html('<div class="alert alert-danger">Too many attempts. Please try again after 15 minutes.</div>');
         	}
         	else if(result==1){
         		$(".atest2").html('<div class="alert alert-danger">Login Failed</div>');
         		setTimeout(function(){$(".atest2").hide(); }, 3000);
         
         	}
         	else{	
         		window.location.href="<?php echo base_url();?>admin/dashboard";
         
         	}
         }
         });
         
         });
         
         });
      </script>
   </body>
</html>