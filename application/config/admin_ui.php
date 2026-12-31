<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

/*
| Screens of the admin panel which use the new design:
| includes/admin_ui_header.php, includes/admin_menu.php, assets/css/admin-theme.css and assets/js/admin-ui.js.
|
| name of the view => array(title in the browser tab, menu entry which is marked as open)
|
| A screen which is not in this list looks the same as before.
*/
$config['admin_ui'] = array(
    'dashbord' => array('Dashboard', 'admin/dashboard'),

    // Operations
    'admin-point' => array('Rides', 'admin/pointview'),
    'admin_invoice' => array('Ride details', 'admin/pointview'),
    'view_map' => array('Live map', 'admin/view_map'),
    'sos_alerts' => array('SOS alerts', 'admin/sos_alerts'),
    'support_message' => array('Chat support', 'admin/support_message'),

    // People
    'admin-dashboard' => array('Customers', 'admin/userlist'),
    'admin-add-userdetails' => array('Add customer', 'admin/userlist'),
    'admin-edit-userdetails' => array('Edit customer', 'admin/userlist'),
    'view-booking-by-userid' => array('Rides of a customer', 'admin/userlist'),
    'view-driver-details' => array('Drivers', 'admin/view_driver'),
    'view-online-driver' => array('Online drivers', 'admin/view_driver'),
    'add-driver-details' => array('Add driver', 'admin/view_driver'),
    'edit-driver' => array('Edit driver', 'admin/view_driver'),
    'driver-document' => array('Driver details', 'admin/view_driver'),
    'view-booking-by-driverid' => array('Rides of a driver', 'admin/view_driver'),
    'view_driver' => array('Notifications of a driver', 'admin/view_driver'),
    'view-driver-details_status' => array('Rejected drivers', 'admin/view_driver_status'),
    'review_rating' => array('Reviews', 'admin/review_rating'),

    // Money
    'payment_request' => array('Withdrawals', 'admin/payment_request'),
    'admin_commission' => array('Commission', 'admin/admin_commission'),
    'driver_earnings' => array('Driver earnings', 'admin/driver_earnings'),
    'transaction_history' => array('Transactions', 'admin/user_transaction_history'),
    'user_refferal_list' => array('Referrals', ''), // two entries, found by the address

    // Marketing
    'view-promocode' => array('Promo codes', 'admin/view_promocode'),
    'add-promocode' => array('Add promo code', 'admin/view_promocode'),
    'edit-promocode' => array('Edit promo code', 'admin/view_promocode'),
    'notification' => array('Notifications', 'admin/notification'),

    // Setup
    'city_list' => array('Cities and rates', 'admin/city'),
    'cab_model' => array('Vehicle types', 'admin/cab_model'),
    'car_modeledit' => array('Edit vehicle type', 'admin/cab_model'),
    'trip-type' => array('Trip types', 'admin/add_trip_type'),
    'trip-type_edit' => array('Edit trip type', 'admin/add_trip_type'),
    'pricing_list' => array('Pricing', ''), // not in the menu
    'edit_pricing_list' => array('Edit pricing', ''),
    'faq_view' => array('FAQ', 'admin/faq'),
    'edit-faq' => array('Edit FAQ', 'admin/faq'),
    'cancel_reason_view' => array('Cancel reasons', 'admin/cancel_reason'),
    'edit-cancel-reason' => array('Edit cancel reason', 'admin/cancel_reason'),
    'edit-rule' => array('Rules and regulations', 'admin/edit_rules'),
    'edit_privacy_policy' => array('Privacy policy', 'admin/edit_privacy_policy'),
    'terms_and_conditions' => array('Terms and conditions', 'admin/terms_and_conditions'),
    'add-settings' => array('Settings', 'admin/add_settings'),

    // Administration
    'backend-user-lists' => array('Staff', 'admin/backened_user'),
    'backend-add-userdetails' => array('Add staff member', 'admin/backened_user'),
    'backend-edit-userdetails' => array('Edit staff member', 'admin/backened_user'),
    'role-management' => array('Roles', 'admin/role_management'),

    // Others
    'change-password' => array('Change password', ''),
    'admin-404' => array('Page not available', ''),
);
