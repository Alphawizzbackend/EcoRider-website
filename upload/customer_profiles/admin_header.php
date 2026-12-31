<!DOCTYPE html>
<html lang="en">
<?php 
	$settings_logo = $this->db->query("SELECT * From settings ")->row();
	//echo "<pre>";
	//print_r($settings_logo); die();
	
?>
<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <!-- Tell the browser to be responsive to screen width -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="">
    <meta name="author" content="GNHUB">
    <!-- Favicon icon -->
    <link rel="icon" type="image/png" sizes="16x16" href="<?php echo base_url(); ?><?php echo (isset($settings_logo) & $settings_logo!=null) ? $settings_logo->favicon : 'assets/images/favicon.png'; ?>">
    <title>Admin <?php echo ucfirst ($this->uri->segment(2));?></title>
    <!-- Bootstrap Core CSS -->
    <link href="<?php echo base_url(); ?>assets/plugins/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <!-- morris CSS -->
    <link href="<?php echo base_url(); ?>assets/plugins/morrisjs/morris.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?php echo base_url(); ?>assets/css/style.css" rel="stylesheet">
    <!-- You can change the theme colors from here -->
    <link href="<?php echo base_url(); ?>assets/css/colors/blue.css" id="theme" rel="stylesheet">
    <script src="<?php echo base_url(); ?>assets/jquery-3.2.1.js"></script>
    <script src="<?php echo base_url();?>assets/jquery.validate.min.js" type="text/javascript"></script>
	
    <link href="<?php echo base_url(); ?>/assets/plugins/bootstrap-datepicker/bootstrap-datepicker.min.css" rel="stylesheet" type="text/css" />
<style>
.break-row{
	word-wrap: break-word;
}.error{
	color:red;
}
</style>
</head>

<body class="fix-header fix-sidebar card-no-border">
    
    <!-- Main wrapper - style you can find in pages.scss -->
    <!-- ============================================================== -->
    <div id="main-wrapper">
        <!-- ============================================================== -->
        <!-- Topbar header - style you can find in pages.scss -->
        <!-- ============================================================== -->
        <header class="topbar">
            <nav class="navbar top-navbar navbar-expand-md navbar-light">
                <!-- ============================================================== -->
                <!-- Logo -->
                <!-- ============================================================== -->
                <div class="navbar-header">
				 
					 <a class="navbar-brand" href="<?php echo base_url(); ?>admin/dashboard">
						
							<img class="logo" src="<?php echo base_url(); ?>upload/logo.png" alt="homepage" class="" />
					
						<span>
						 <img src="<?php echo base_url(); ?>upload/logo.png" class="light-logo" alt="homepage" style="width:20px"/>
						 </span> 
					 </a>

                </div>
                <!-- ============================================================== -->
                <!-- End Logo -->
                <!-- ============================================================== -->
                <div class="navbar-collapse">
                    <!-- ============================================================== -->
                    <!-- toggle and nav items -->
                    <!-- ============================================================== -->
                    <ul class="navbar-nav mr-auto mt-md-0">
                        <!-- This is  -->
                        <li class="nav-item"> <a class="nav-link nav-toggler hidden-md-up text-muted waves-effect waves-dark" href="javascript:void(0)"><i class="mdi mdi-menu"></i></a> </li>
                        <li class="nav-item m-l-10"> <a class="nav-link sidebartoggler hidden-sm-down text-muted waves-effect waves-dark" href="javascript:void(0)"><i class="ti-menu"></i></a> </li>
                        <!-- ============================================================== -->
                    </ul>
                    <!-- ============================================================== -->
                    <!-- User profile and search -->
                    <!-- ============================================================== -->
                    <ul class="navbar-nav my-lg-0">
                        <!-- Profile -->
                        <!-- ============================================================== -->
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle text-muted waves-effect waves-dark" href="" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><?php echo ucfirst($this->session->userdata('role-admin'))?></a>
                            <div class="dropdown-menu dropdown-menu-right scale-up">
                                <ul class="dropdown-user">
                                    <li><a href="<?php echo base_url();?>admin/change_password"><i class="ti-user"></i> Change Password</a></li>
                                    <li><a href="<?php echo base_url();?>admin/add_settings"><i class="ti-settings"></i> Setting</a></li>
                                    <li><a href="<?php echo base_url();?>admin/logout"><i class="fa fa-power-off"></i> Logout</a></li>
                                </ul>
                            </div>
                        </li>
                    </ul>
                </div>
            </nav>
        </header>
        <!-- ============================================================== -->
        <!-- End Topbar header -->
        <!-- ============================================================== -->
        <!-- ============================================================== -->
        <!-- Left Sidebar - style you can find in sidebar.scss  -->
        <!-- ============================================================== -->
        <aside class="left-sidebar">
            <!-- Sidebar scroll-->
            <div class="scroll-sidebar">
                <!-- User profile -->
                
                <!-- End User profile text-->
                <!-- Sidebar navigation-->
                <nav class="sidebar-nav">
					<?php
					$user2 = $this->session->userdata('permission');
					$id = $user2;
					$page_name = array();
					$rows = $this->db->query(" SELECT * FROM `role_permission` WHERE page_id='$id' ")->row();
                  //echo   $this->db->last_query();
					$page_name = explode(',', $user2);
                   // print_r($page_name );
					?>
                    <ul id="sidebarnav">
                        <li class="nav-devider"></li>
                        <li> <a class="waves-effect waves-dark" href="<?php echo base_url();?>admin/dashboard" aria-expanded="false"><i class="mdi mdi-gauge"></i><span>Dashboard</span></a>
                        <?php /*<li> <a class="has-arrow waves-effect waves-dark" href="<?php echo base_url();?>admin/import" aria-expanded="false"><i class="mdi mdi-bullseye"></i>Driver Import/Export</a></li>*/ ?>
						<?php  if( in_array('15',$page_name) || in_array('57',$page_name)|| in_array('10',$page_name) || in_array('58',$page_name) || in_array('13',$page_name) || in_array('59',$page_name)|| in_array('14',$page_name)|| in_array('60',$page_name)){ ?>
                        </li>
						<li> <a class="has-arrow waves-effect waves-dark" href="#" aria-expanded="false"><i class="mdi mdi-arrange-send-backward"></i><span class="hide-menu">Booking Management</span></a>
						    
                            <?php if( in_array('15',$page_name) || in_array('57',$page_name)){ ?>
							<ul aria-expanded="false" class="collapse">
                                <?php if( in_array('15',$page_name)){	?>
								    <li><a href="<?php echo base_url();?>admin/pointview">Current Booking</a></li>
                                <?php } if( in_array('57',$page_name)){ ?>
							        <li><a  href="<?php echo base_url();?>admin/pointdriver">Shedual Booking</a></li>
							    <?php } ?>
                            </ul>
							<?php }  ?>
						
						
                        </li>
                        <?php } if( in_array('36',$page_name) || in_array('37',$page_name)|| in_array('38',$page_name) || in_array('39',$page_name)) {  ?> 
						<?php /*<li> <a class="has-arrow waves-effect waves-dark" href="#" aria-expanded="false"><i class="mdi mdi-file"></i><span class="hide-menu">Add Booking Details</span></a>
                            <ul aria-expanded="false" class="collapse">
							<?php if( in_array('36',$page_name)){ ?>
                                <li><a href="<?php echo base_url();?>admin/addpoint">Point To Point Transfer</a></li>
							<?php } if( in_array('37',$page_name)){ ?>	
                                <li><a href="<?php echo base_url();?>admin/addair">Airport Transfer</a></li>
							<?php } if( in_array('38',$page_name)){ ?>	
                                <li><a href="<?php echo base_url();?>admin/addhourly">Hourly Transfer</a></li>
							<?php } if( in_array('39',$page_name)){ ?>	
                                <li><a href="<?php echo base_url();?>admin/addout">Outstation Transfer</a></li>
							<?php } ?>	
                            </ul>
                        </li>*/ ?>
						<?php } if( in_array('32',$page_name) || in_array('2',$page_name))   {   ?>
                        
                        <li> <a class="has-arrow waves-effect waves-dark" href="#" aria-expanded="false"><i class="mdi mdi-chart-bubble"></i><span class="hide-menu">Promocode Mgmt</span></a>
                            <ul aria-expanded="false" class="collapse">
                                <?php    if( in_array('32',$page_name)){  ?>
								<li><a href="<?php echo base_url();?>admin/view_promocode">View All</a></li>
								<?php } if( in_array('2',$page_name)){  ?>
                                <li><a href="<?php echo base_url();?>admin/promocode">Add New</a></li>
								<?php } ?>
                            </ul>
                        </li>
						<?php }if( in_array('67',$page_name) || in_array('66',$page_name)) { ?>
                        <li> <a class="has-arrow waves-effect waves-dark" href="#" aria-expanded="false"><i class="mdi mdi-table"></i><span class="hide-menu">Vehicle Mannagement</span></a>
                            <ul aria-expanded="false" class="collapse">
                                <?php if( in_array('67',$page_name)){  ?>
							 <!-- <li><a href="<?php echo base_url();?>admin/car">Add Cab Type</a></li>  -->
                                <?php }   if( in_array('66',$page_name)){ ?>
								 <li><a href="<?php echo base_url();?>admin/cab_model">Cab Model</a></li> 
                                
                                <?php } ?>

                             
                            </ul>
                        </li>
						<?php  } if( in_array('28',$page_name) || in_array('27',$page_name)|| in_array('29',$page_name) || in_array('30',$page_name)){ ?>
						<li> <a class="has-arrow waves-effect waves-dark" href="#" aria-expanded="false"><i class="mdi mdi-book-multiple"></i><span class="hide-menu">Taxi Details</span></a>
                            <ul aria-expanded="false" class="collapse">
								<?php   if( in_array('28',$page_name)){ ?>
							   <li><a href="<?php echo base_url();?>admin/taxi_view">Point To Point Transfer</a></li>
							   <?php    } if( in_array('29',$page_name)){  ?>
							   <li><a href="<?php echo base_url();?>admin/taxi_hourly">Hourly Transfer</a></li>
							   <?php    } if( in_array('30',$page_name)){  ?>
							   <li><a href="<?php echo base_url();?>admin/taxi_outstation">Outstation Transfer</a></li>
							   <?php   }if( in_array('27',$page_name)){  ?>
							 <!--   <li><a href="<?php echo base_url();?>admin/add_taxi">Add Taxi</a></li> -->
							   <?php   }   ?>
                            </ul>
                        </li>
						<?php  } /*if( in_array('64',$page_name) || in_array('63',$page_name))  {    ?>
						<li> <a class="has-arrow waves-effect waves-dark" href="#" aria-expanded="false"><i class="mdi mdi-widgets"></i><span class="hide-menu">Outstation Package</span></a>
                            <ul aria-expanded="false" class="collapse">
                               <?php if( in_array('64',$page_name)){   ?>
							   <li><a href="<?php echo base_url();?>admin/add_round_package">Add Package</a></li>
							   <?php  }  if( in_array('63',$page_name)){  ?>
							   <li><a href="<?php echo base_url();?>admin/view_round_package">View All</a></li>
							   <?php  } ?>
                            </ul>
                        </li>
						<?php }*/ if( in_array('31',$page_name) || in_array('3',$page_name))   {  ?>
                        <li> <a class="has-arrow waves-effect waves-dark notification" href="#" aria-expanded="false"><span id="post" class="badge"></span><i class="mdi mdi-file-chart"></i><span class="hide-menu">Driver Management</span></a>
                            <ul aria-expanded="false" class="collapse">
                                <?php   if( in_array('31',$page_name)){  ?>
							   <li><a href="<?php echo base_url();?>admin/add_driver">Add Driver</a></li>
							   <li><a href="<?php echo base_url();?>admin/view_driver?is_verified=0&is_active=1">List Driver</a></li>
                               <li><a href="<?php echo base_url();?>admin/view_driver_status?is_verified=0&is_active=1">List Driver Profile Update</a></li>
							   <!-- <li><a href="<?php echo base_url();?>admin/view_driver?is_verified=1&is_active=1">Verified Driver</a></li>
							   <li><a href="<?php echo base_url();?>admin/view_driver?is_verified=0&is_active=1">Active Driver</a></li>
							   <li><a href="<?php echo base_url();?>admin/view_driver?is_active=0">Blocked Driver</a></li> -->
                                <li><a href="<?php echo base_url();?>admin/driver_refferal_detail">Add Driver Refferal </a></li>
                                <li><a href="<?php echo base_url();?>admin/driver_refferal_detail_eligible_list">Driver Refferal Eligible</a></li>
                                <li><a href="<?php echo base_url();?>admin/driver_refferal_detail_pending_list">Driver Refferal Pending</a></li>
							   <?php   }  if( in_array('3',$page_name)){ ?>
							   <?php   } ?>
                            </ul>
                        </li>
						<?php  } if( in_array('9',$page_name) || in_array('1',$page_name)) {  ?>
                        
                        <li> <a class="has-arrow waves-effect waves-dark" href="#" aria-expanded="false"><i class="fa fa-user"></i><span class="hide-menu">User Management</span></a>
                            <ul aria-expanded="false" class="collapse">
                                <?php    if( in_array('9',$page_name)){  ?>
								<li><a href="<?php echo base_url();?>admin/userlist">Manage User</a></li>
								<?php } if( in_array('1',$page_name)){  ?>
                                <li><a href="<?php echo base_url();?>admin/adduser">Add User</a></li>

								<?php } ?>
                                <li><a href="<?php echo base_url();?>admin/user_refferal_detail"> Users Refferal Detail</a></li>
                            </ul>
                        </li>
						<?php } /*if( in_array('40',$page_name)){ ?>
						<li><a href="<?php echo base_url();?>admin/view_airmanage"><i class="fa fa-plane"></i> <span>Airport Management</span></a>
						</li>
						<?php } if( in_array('43',$page_name)){ ?>
						 <li> <a href="<?php echo base_url();?>admin/view_package"><i class="fa fa-road"></i><span>Package Management</span></a>
						 </li>
						 <?php }*/ if( in_array('4',$page_name)){ ?>
						 <li><a href="<?php echo base_url();?>admin/add_settings"><i class="fa fa-wrench"></i><span>Settings</span></a>
						 </li>
                         <li><a href="<?php echo base_url();?>admin/add_taxi">Vehicle Model</a></li>

                         <li><a href="<?php echo base_url();?>admin/edit_rules?idp=1"><i class="fa fa-wrench"></i><span>Rules  Regulatation</span></a>
						 </li>
						<?php  }  if( in_array('26',$page_name)){ ?>
						 <li>
							<a href="<?php echo base_url();?>admin/role_management"><i class="fa fa-user"></i><span>Role Management</span></a>
						 </li>
						 <?php }if( in_array('33',$page_name)){ ?>
						 <li><a href="<?php echo base_url();?>admin/backened_user"><i class="fa fa-toggle-on"></i> <span>Backend User</span>
							</a>
						 </li>
						<?php  } if( in_array('46',$page_name) ||in_array('47',$page_name)){ ?>
						<!-- <li> <a class="has-arrow waves-effect waves-dark" href="#" aria-expanded="false"><i class="mdi mdi-file-chart"></i><span class="hide-menu">Places</span></a>
                            <ul aria-expanded="false" class="collapse">
                                <?php  if( in_array('46',$page_name)){ ?>
							   <li><a href="<?php echo base_url();?>admin/view_places">View All</a></li>
							   <?php }   if( in_array('47',$page_name)){ ?>
							   <li><a href="<?php echo base_url();?>admin/places_add">Add New</a></li>
							   <?php  }  ?>
                            </ul>
                        </li> -->



                        <li> <a class="has-arrow waves-effect waves-dark" href="#" aria-expanded="false"><i class="mdi mdi-file-chart"></i><span class="hide-menu">Account Management</span></a>
                            <ul aria-expanded="false" class="collapse">
                                <?php  if( in_array('46',$page_name)){ ?>

                                    <li><a href="<?php echo base_url();?>admin/cash_payment">Cash Payment</a></li>



							   <li><a href="<?php echo base_url();?>admin/online_payment">Online Payment </a></li>

                               
							   <?php }   if( in_array('47',$page_name)){ ?>
							   <li><a href="<?php echo base_url();?>admin/incentive_list">Incentive Earned</a></li>

                               <li><a href="<?php echo base_url();?>admin/referral_earned_list">Refrerral Earned</a></li>


                               <li><a href="<?php echo base_url();?>admin/payout">Payout Calculation</a></li>
							   <?php  }  ?>
                            </ul>
                        </li>

                        <li> <a class="has-arrow waves-effect waves-dark" href="#" aria-expanded="false"><i class="mdi mdi-file-chart"></i><span class="hide-menu">Incentive Management</span></a>
                            <ul aria-expanded="false" class="collapse">
                                <?php  if( in_array('46',$page_name)){ ?>

                                    <li><a href="<?php echo base_url();?>admin/incent_list">Incentive</a></li>



							   <li><a href="<?php echo base_url();?>admin/view_incetive_eligible">Eligible </a></li>

                               
							   <?php }   if( in_array('47',$page_name)){ ?>
							   <li><a href="<?php echo base_url();?>admin/view_incetive_pending">Pending</a></li>
							   <?php  }  ?>
                            </ul>
                        </li>



                     
						<?php  }  if( in_array('49',$page_name)){ ?>
						<!-- <li> <a class="has-arrow waves-effect waves-dark" href="#" aria-expanded="false"><i class="mdi mdi-brush"></i><span class="hide-menu">Language Translation</span></a>
                            <ul aria-expanded="false" class="collapse">
                               <li><a href="<?php echo base_url();?>admin/view_language"> Language For Web</a></li>
							   <li><a href="<?php echo base_url();?>admin/languageChageForUserApp">Language For User App</a></li>
							   <li><a href="<?php echo base_url();?>admin/languageChageForDriverApp">Language For Driver App</a></li>
                            </ul>
                        </li> -->
						
						<?php  }  if( in_array('61',$page_name)){ ?>
                        <li> <a class="waves-effect waves-dark" href="<?php echo base_url();?>admin/wallet_list" aria-expanded="false"><i class="fa fa-money"></i>
							Wallet</a>
                         </li>


                         <li> <a class="waves-effect waves-dark" href="<?php echo base_url();?>admin/notification" aria-expanded="false"><i class="fa fa-money"></i>
							Notification</a>
                         </li>


                         <li> <a class="waves-effect waves-dark" href="<?php echo base_url();?>admin/booking_type" aria-expanded="false"><i class="fa fa-money"></i>
							Booking Type Surge</a>
                         </li>

                        
						<?php } if( in_array('62',$page_name)){  ?>
						 <!-- <li> <a class="waves-effect waves-dark" href="<?php echo base_url();?>admin/callback_list" aria-expanded="false"><i class="fa fa-google-wallet"></i>
							<span>Callback</span></a>
                         </li>						  -->
						<?php  } ?>


                        <li> <a class="has-arrow waves-effect waves-dark" href="#" aria-expanded="false"><i class="mdi mdi-brush"></i><span class="hide-menu">Support Message</span></a>
                            <ul aria-expanded="false" class="collapse">
                               <li><a href="<?php echo base_url();?>admin/support_message"> List Support Message</a></li>
                              <!--  <li><a href="<?php echo base_url();?>admin/languageChageForUserApp">Language For User App</a></li>
                               <li><a href="<?php echo base_url();?>admin/languageChageForDriverApp">Language For Driver App</a></li> -->
                            </ul>
                        </li>
                    </ul>
                </nav>
                <!-- End Sidebar navigation -->
            </div>
            <!-- End Sidebar scroll-->
        </aside>
        <!-- ============================================================== -->
        <!-- End Left Sidebar - style you can find in sidebar.scss  -->
        <!-- ============================================================== -->
        <!-- ============================================================== -->
<style type="text/css">


.notification {
  background-color: #555;
  color: white;
  text-decoration: none;
  padding: 15px 26px;
  position: relative;
  display: inline-block;
  border-radius: 2px;
}

.notification:hover {
  background: red;
}
.notification .badge {
    position: absolute;
    top: -9px;
    right: 4px;
    padding: 5px 10px;
    border-radius: 50%;
    background: red;
    color: white;
    z-index: 999999;
    width: 25px;
    height: 25px;
    line-height: 20px;
}



</style>