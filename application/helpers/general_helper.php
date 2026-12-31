<?php
function check_installer(){
  
  $file = "INSTALLER_TRUE.php";
    if(file_exists($file)){
        redirect(base_url().'Installer/installer.php');
    } 
}
function get_icon(){

	$ci = & get_instance();
	$ci->db->select('*');
	$ci->db->where('id', 1);
	$ci->db->from('settings');
	$result = $CI->db->get()->row();
	return $result;

}
function get_airports(){

	$ci = & get_instance();

	//$settings = $ci->db->select('country')->get('settings')->row();

	

	$results = $ci->db->query('SELECT airport_list.name,airport_list.code FROM airport_list INNER JOIN settings ON airport_list.iso = settings.country ORDER BY airport_list.name ASC')->result();	

	return json_encode($results);



}

function get_stations(){
	$ci = & get_instance();
	$results = $ci->db->order_by('package','ASC')->get('round_trip_package')->result();	
	return json_encode($results);
}

function get_cab_info(){
	$ci = & get_instance();
	$results = $ci->db->order_by('package','ASC')->get('round_trip_package')->result();	
	return json_encode($results);
}

function get_wallet($user){
	$ci = & get_instance();
	$settings = $ci->db->select('currency')->get('settings')->row();
	$results = $ci->db->select('wallet_amount')->where('username',$user)->get('userdetails')->row();	
	list($word,$code) = explode(',', $settings->currency);
	$amount = $results->wallet_amount>0?$results->wallet_amount:0;
	return $code.$amount;
}



function convert_to_usd($amount,$from_Currency){	

		$to_Currency = 'USD';

		$amount = urlencode($amount);

		$from_Currency = urlencode($from_Currency);

		$to_Currency = urlencode($to_Currency);

		$get = file_get_contents("https://www.google.com/finance/converter?a=$amount&from=$from_Currency&to=$to_Currency");

		$get = explode("<span class=bld>",$get);

		$get = explode("</span>",$get[1]);

		return $converted_amount = preg_replace("/[^0-9\.]/", null, $get[0]);

	}


	function push_notification_android($title='',$types='',$sender_user_id='',$receiver_user_id=''){
        $ci = & get_instance();
        $driver = $ci->db->query('SELECT device_id FROM driver_details WHERE id = ?', array((int) $receiver_user_id))->row();
        return $driver && $driver->device_id ? push_notification(array('title' => 'Notification', 'body' => $title), $driver->device_id) : null;
    }

    function send_notification($fcmMsg, $registrationIDs_chunks, $data_book) {
        return json_encode(push_notification($fcmMsg, $registrationIDs_chunks, $data_book));
    }

    /**
     * Ends the request with a clear message, for old pages that trusted the browser: they booked,
     * paid or changed accounts without checking the payment or the owner.
     */
    function closed_page($message) {
        $ci = & get_instance();
        error_log('[BLOCKED_OLD_PAGE] ' . $ci->router->fetch_class() . '/' . $ci->router->fetch_method());
        if ($ci->input->is_ajax_request()) {
            set_status_header(410);
            header('Content-Type: text/plain; charset=utf-8');
            exit($message);
        }
        show_error($message, 410, 'This page is closed');
    }

    /**
     * Sends one push through the same service as the API. Google switched off the old address
     * (fcm.googleapis.com/fcm/send) that this website used, so nothing arrived.
     *
     * Only the fields that the apps read leave the server: some callers hand over a complete
     * customer or driver row.
     */
    function push_notification($message, $device_id, $data = array()) {
        while (is_array($device_id)) {
            $device_id = reset($device_id);
        }
        if (!is_string($device_id) || $device_id === '') {
            return null;
        }
        $allowed = array('booking_id', 'id', 'type', 'sound_check', 'image', 'status');
        $clean = array();
        foreach ((array) $data as $key => $value) {
            if (is_scalar($value) && in_array(strtolower($key), $allowed, true)) {
                $clean[$key] = $value;
            }
        }
        $clean['type'] = isset($message['type']) ? $message['type'] : '';
        $clean['sound_check'] = isset($message['sound_check']) ? $message['sound_check'] : 'false';

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://firebase.alphawizzserver.com/api/send-notification',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode(array(
                'token' => array($device_id),
                'title' => $message['title'],
                'body' => $message['body'],
                'project' => 'ecorider',
                'data' => $clean,
                'android' => array(
                    'channelId' => isset($message['android']['channelId']) ? $message['android']['channelId'] : 'channel_sound_test',
                    'sound' => isset($message['sound']) ? $message['sound'] : 'test.mp3',
                ),
            )),
            CURLOPT_HTTPHEADER => array('Accept: application/json', 'Content-Type: application/json'),
        ));
        $response = curl_exec($curl);
        if ($response === false) {
            error_log('Push not sent: ' . curl_error($curl));
        }
        curl_close($curl);
        return $response === false ? null : json_decode($response, true);
    }

?>