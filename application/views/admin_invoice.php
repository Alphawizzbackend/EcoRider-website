<?php include "includes/admin_header.php"; ?>
<style>
    .title {
        line-height: 25px;
        font-size: 20px;
    }

    .table td {
        padding: 5px !important;
    }

    .b_dtl {
        margin-top: 20px;
    }

    
    .ride-images-container {
        border: 1px solid #ddd;
        padding: 15px;
        border-radius: 5px;
        background-color: #f9f9f9;
        min-height: 150px;
    }

    .ride-image-section h4 {
        margin-bottom: 15px;
        font-weight: 600;
        color: #333;
        border-bottom: 2px solid #007bff;
        padding-bottom: 10px;
    }

    .ride-image-thumbnail {
        display: inline-block;
        margin-bottom: 10px;
        margin-right: 10px;
        position: relative;
        overflow: hidden;
        border-radius: 5px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .ride-image-thumbnail img {
        height: 120px;
        width: auto;
        border-radius: 5px;
        border: 1px solid #ddd;
        cursor: pointer;
        transition: transform 0.2s ease;
        display: block;
    }

    .ride-image-thumbnail:hover img {
        transform: scale(1.05);
    }

    .ride-image-thumbnail a {
        text-decoration: none;
        color: inherit;
    }

    .no-images-message {
        color: #999;
        font-style: italic;
        padding: 30px 0;
        text-align: center;
    }
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/css/lightbox.min.css" />


<div class="page-wrapper">
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h3 class="text-themecolor">Ride details</h3>
        </div>
        <div class="col-md-7 align-self-center">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/dashboard">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url() ?>admin/pointview">Rides</a></li>
                <li class="breadcrumb-item active">Details</li>
            </ol>
        </div>
    </div>



    <div class="container-fluid">
        <div class="row ride-head">
            <div class="col-md-4">
                <img height="75px" alt="<?php echo Admin_list::e($company_data[0]['title']); ?>" src='<?php echo Admin_list::e(base_url($company_data[0]['logo'])) ?>'>
            </div>
            <!-- <div class="col-md-4">
                <h4 class="semi-bold cname" style="color:white"><?php echo Admin_list::e($company_data[0]['title']); ?></h4> 	
            </div> -->
            <div class="col-md-8 text-right">
                <p>Booking ID: #<?php echo Admin_list::e($bookingdetails['book_id']); ?></p>
                <p>Date: <?php echo date('d-m-Y', strtotime($bookingdetails['created_date'])); ?></p>
            </div>
        </div>

        <div class="ride-box">
            <div class="row">

                <?php if ($this->session->flashdata('assign_error')): ?>
                    <div class="col-md-12">
                        <div class="alert alert-danger"><?= htmlspecialchars($this->session->flashdata('assign_error')) ?></div>
                    </div>
                <?php endif; ?>

                <!-- User Details Section -->
                <div class="col-md-6">
                    <h1 class="title">User Details</h1>
                    <table class="table table-striped table_invoice">
                        <tbody>
                            <tr>
                                <td>Name</td>
                                <td><?php echo Admin_list::e($bookingdetails['cust_username']); ?></td>
                            </tr>
                            <tr>
                                <td>Mobile No.</td>
                                <td><?php echo Admin_list::e($bookingdetails['user_mob']); ?></td>
                            </tr>
                            <tr>
                                <td>Email ID</td>
                                <td><?php echo Admin_list::e($bookingdetails['user_mail']); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Driver Details Section -->
                <div class="col-md-6">
                    <h1 class="title">Driver Details</h1>
                    <table class="table table-striped table_invoice">
                        <tbody>
                            <tr>
                                <td>Name</td>
                                <td><?php echo !empty($bookingdetails['driver_name']) ? Admin_list::e($bookingdetails['driver_name']) : 'Not Assigned'; ?><?php if (!empty($bookingdetails['driver_name']) && $bookingdetails['driver_verified'] != 1): ?> <span class="label label-warning">Unverified</span><?php endif; ?></td>
                            </tr>
                            <tr>
                                <td>Mobile No.</td>
                                <td><?php echo !empty($bookingdetails['driver_mob']) ? Admin_list::e($bookingdetails['driver_mob']) : 'N/A'; ?></td>
                            </tr>
                            <tr>
                                <td>Email ID</td>
                                <td><?php echo !empty($bookingdetails['driver_email']) ? Admin_list::e($bookingdetails['driver_email']) : 'N/A'; ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Booking Details Section -->
                <div class="col-md-6 b_dtl mb-2">
                    <h1 class="title">Booking Details</h1>
                    <table class="table table-striped table_invoice">
                        <tbody>
                            <tr>
                                <td>Payment Mode</td>
                                <td><?php echo Admin_list::e($bookingdetails['payment_media']); ?></td>
                            </tr>
                            <tr>
                                <td>Booking Status</td>
                                <td><?php echo Admin_list::e($bookingdetails['status']); ?></td>
                            </tr>
                            <tr>
                                <td>Ride OTP</td>
                                <td><?php echo Admin_list::e($bookingdetails['start_otp']); ?></td>
                            </tr>

                            <tr>
                                <td>Reporting Time</td>
                                <td><?php echo date("d-m-Y h:i A", strtotime($bookingdetails['reporting_time'])); ?></td>
                            </tr>

                            <tr>
                                <td>Pickup Date & Time</td>
                                <td><?php echo date("d-m-Y h:i A", strtotime($bookingdetails['pickup_date']  . " " . $bookingdetails['pickup_time'])); ?></td>
                            </tr>

                            <tr>
                                <td>Drop Date & Time</td>
                                <td><?php echo date("d-m-Y h:i A", strtotime($bookingdetails['drop_date'] . " " . $bookingdetails['drop_time'])); ?></td>
                            </tr>

                            <tr>
                                <td>Pickup Address</td>
                                <td><?php echo Admin_list::e($bookingdetails['pickup_address']); ?></td>
                            </tr>
                            <tr>
                                <td>Drop Address</td>
                                <td><?php echo Admin_list::e($bookingdetails['drop_address']); ?></td>
                            </tr>
                            <tr>
                                <td>Duration</td>
                                <td><?php echo Admin_list::e($bookingdetails['duration']); ?></td>
                            </tr>
                            <tr>
                                <td>City</td>
                                <td><?php echo Admin_list::e($bookingdetails['city_name']); ?></td>
                            </tr>

                            <?php if (!empty($bookingdetails['is_outstation']) && $bookingdetails['is_outstation'] == 1): ?>
                            <tr>
                                <td>Trip Type</td>
                                <td>
                                    <?php
                                    echo !empty($bookingdetails['is_outstation']) && $bookingdetails['is_outstation'] == 1
                                        ? ucfirst($bookingdetails['trip_type_name']) . ' (Outstation)'
                                        : 'Local Trip';
                                    ?>
                                </td>
                            </tr>
                                <tr>
                                    <td>Total Distance (KM)</td>
                                    <td><?php echo number_format($bookingdetails['distance_km'], 2); ?> km</td>
                                </tr>
                            <?php endif; ?>



                            <!-- <tr>
                                <td>Booking OTP</td>
                                <td><?php echo Admin_list::e($bookingdetails['booking_otp']); ?></td>
                            </tr> -->
                        </tbody>
                    </table>
                </div>

                <!-- Fare Rate Details Section -->
                <div class="col-md-6 b_dtl mb-2">
                    <h1 class="title">Fare Rate Details</h1>
                    <table class="table table-striped table_invoice">
                        <tbody>
                            <tr>
                                <td>Base Fare</td>
                                <td>Rs. <?php echo number_format($bookingdetails['base_fare'], 2); ?></td>
                            </tr>
                            <tr>
                                <td>Night Charge (<?php echo Admin_list::e($bookingdetails['night_hours']); ?> hours)</td>
                                <td>Rs. <?php echo number_format($bookingdetails['night_charge'], 2); ?></td>
                            </tr>
                            <tr>
                                <td>Day Charge (<?php echo Admin_list::e($bookingdetails['day_hours']); ?> hours)</td>
                                <td>Rs. <?php echo number_format($bookingdetails['day_amount'], 2); ?></td>
                            </tr>

                            <?php $admin_commission_amount = 0; ?>
                            <?php if (!empty($bookingdetails['admin_percentage']) && $bookingdetails['admin_percentage']): ?>


                                <tr>
                                    <td>Admin Commission (<?php echo Admin_list::e($bookingdetails['admin_percentage']); ?>%)</td>
                                    <?php 
                                    $admin_commission_amount = ($bookingdetails['base_fare'] * $bookingdetails['admin_percentage']) / 100;
                                    ?>
                                    <td>Rs <?php echo number_format($admin_commission_amount, 2); ?></td>
                                </tr>


                                <?php endif; ?>



                            <?php if (!empty($bookingdetails['is_outstation']) && $bookingdetails['is_outstation'] == 1): ?>
                                <tr>
                                    <td>Per KM Charge</td>
                                    <td>Rs. <?php echo number_format($bookingdetails['per_km_charge'], 2); ?></td>
                                </tr>
                                <tr>
                                    <td>Distance Amount</td>
                                    <td>Rs. <?php echo number_format($bookingdetails['distance_amount'], 2); ?></td>
                                </tr>
                            <?php endif; ?>

                            <tr>
                                <td>GST (<?php echo Admin_list::e($bookingdetails['gst_charge']); ?>%)</td>
                                <?php 
                                $gst_amount = ($admin_commission_amount * $bookingdetails['gst_charge']) / 100;
                                
                                ?>
                                <td>Rs. <?php echo number_format($gst_amount, 2); ?></td>
                            </tr>
                            <!-- <tr>
                                <td>Platform Charge</td>
                                <td>Rs. <?php echo number_format($bookingdetails['platfarm_charge'], 2); ?></td>
                            </tr> -->
                            <?php if ($bookingdetails['promo_discount'] > 0): ?>
                                <tr>
                                    <td>Promo Code Discount<?php echo trim((string) $bookingdetails['promo_code']) !== '' ? ' (' . Admin_list::e($bookingdetails['promo_code']) . ')' : ''; ?></td>
                                    <td>- Rs. <?php echo number_format($bookingdetails['promo_discount'], 2); ?></td>
                                </tr>
                            <?php endif; ?>
                            <?php if ((float) $bookingdetails['extra_time_charge'] > 0): ?>
                                <tr>
                                    <td>Overtime (<?php echo (int) $bookingdetails['extra_time']; ?> minutes)</td>
                                    <td>Rs. <?php echo number_format((float) $bookingdetails['extra_time_charge'], 2); ?></td>
                                </tr>
                            <?php endif; ?>
                            <tr class="ride-total">
                                <td>Total Amount</td>
                                <td>Rs. <?php echo number_format($bookingdetails['amount'], 2); ?></td>
                            </tr>
                            <!-- <tr>
                                <td>Paid Amount</td>
                                <td>Rs. <?php echo number_format($bookingdetails['paid_amount'], 2); ?></td>
                            </tr>
                            <tr>
                                <td>Balance Amount</td>
                                <td>Rs. <?php echo number_format($bookingdetails['amount'] - $bookingdetails['paid_amount'], 2); ?></td>
                            </tr> -->
                        </tbody>
                    </table>
                </div>

                <!-- Driver Assignment Section (if pending) -->
                <?php if ($bookingdetails['status'] == 'Processing' && empty($bookingdetails['driver_id'])): ?>
                    <div class="col-md-12 b_dtl d-none mb-2">
                        <h1 class="title">Assign Driver</h1>
                        <form action="<?= base_url('admin/assign_driver') ?>" method="POST">
                            <input type="hidden" value="<?= Admin_list::e($bookingdetails['id']) ?>" name="booking_id">
                            <div class="row">
                                <div class="col-md-4">
                                    <select name="driver_id" class="form-control" required>
                                        <option value="">Select Driver</option>
                                        <?php
                                        $drivers = $this->db->where("is_active", 1)->get('driver_details')->result_array();
                                        foreach ($drivers as $driver) {
                                            echo '<option value="' . $driver['id'] . '">' . Admin_list::e($driver['user_name']) . ($driver['is_verified'] == 1 ? '' : ' (Unverified)') . '</option>';
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <input type="submit" class="btn btn-primary" value="Assign Driver">
                                </div>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <?php if($bookingdetails['ride_start_images'] || $bookingdetails['ride_complete_images']): ?>
                    <div class="col-md-12 b_dtl mb-2">
                        <h1 class="title">Ride Images</h1>
                        <div class="row">
                            <!-- Ride Start Images -->
                            <div class="col-md-6 ride-image-section">
                                <h4>Ride Start Images</h4>
                                <div class="ride-images-container">
                                    <?php
                                    if (!empty($bookingdetails['ride_start_images'])) {
                                        $images = explode(',', $bookingdetails['ride_start_images']);
                                        $hasImages = false;
                                        foreach ($images as $index => $image) {
                                            if (!empty(trim($image))) {
                                                $hasImages = true;
                                                echo '<div class="ride-image-thumbnail">';
                                                echo '<a href="' . Admin_list::e(base_url(trim($image))) . '" target="_blank" data-lightbox="ride-start" data-title="Ride Start Image ' . ($index + 1) . '">';
                                                echo '<img src="' . Admin_list::e(base_url(trim($image))) . '" alt="Ride Start Image ' . ($index + 1) . '" />';
                                                echo '</a>';
                                                echo '</div>';
                                            }
                                        }
                                        if (!$hasImages) {
                                            echo '<p class="no-images-message">No ride start images uploaded</p>';
                                        }
                                    } else {
                                        echo '<p class="no-images-message">No ride start images uploaded</p>';
                                    }
                                    ?>
                                </div>
                            </div>

                            <!-- Ride Complete Images -->
                            <div class="col-md-6 ride-image-section">
                                <h4>Ride Complete Images</h4>
                                <div class="ride-images-container">
                                    <?php
                                    if (!empty($bookingdetails['ride_complete_images'])) {
                                        $images = explode(',', $bookingdetails['ride_complete_images']);
                                        $hasImages = false;
                                        foreach ($images as $index => $image) {
                                            if (!empty(trim($image))) {
                                                $hasImages = true;
                                                echo '<div class="ride-image-thumbnail">';
                                                echo '<a href="' . Admin_list::e(base_url(trim($image))) . '" target="_blank" data-lightbox="ride-complete" data-title="Ride Complete Image ' . ($index + 1) . '">';
                                                echo '<img src="' . Admin_list::e(base_url(trim($image))) . '" alt="Ride Complete Image ' . ($index + 1) . '" />';
                                                echo '</a>';
                                                echo '</div>';
                                            }
                                        }
                                        if (!$hasImages) {
                                            echo '<p class="no-images-message">No ride complete images uploaded</p>';
                                        }
                                    } else {
                                        echo '<p class="no-images-message">No ride complete images uploaded</p>';
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                
            </div>
        </div>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/js/lightbox.min.js"></script>

<?php include "includes/admin-footer.php"; ?>