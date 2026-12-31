<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/*
 * Admin methods that delete, approve or pay. They run only from the panel itself: opening their address does nothing.
 * The footer turns the existing links and requests of the pages into the POST request that Admin::refuse_unsafe_request() wants.
 */
$config['admin_post_actions'] = array(
    'apprve_disapprove_sta', 'delete', 'delete_car_model', 'delete_cardetails', 'delete_city', 'delete_city_setup',
    'delete_driver', 'delete_emergency_number', 'delete_hourly', 'delete_inc', 'delete_inc_joi', 'delete_price',
    'delete_schedule', 'delete_taxies', 'deletefaq', 'insert_faq', 'insert_promocode', 'promo_delete', 'send_payment',
    'testnotification', 'updatefaq', 'update_promocode', 'add_city', 'weekly_pay_out',
);
