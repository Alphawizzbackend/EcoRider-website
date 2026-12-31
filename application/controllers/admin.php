<?php
if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

#[\AllowDynamicProperties]
class Admin extends CI_Controller
{

    public function __construct()
    {

        parent::__construct();
        $this->load->helper(array(
            'form',
            'url',
        ));
        $this->load->helper('date');
        $this->load->helper('file');
        $this->load->helper('general_helper');
        $this->load->library('form_validation');
        $this->load->model('Model_admin', 'home');
        $this->load->database();
        $this->load->library('session');
        $this->load->library('image_lib');
        $this->load->helper('cookie');
        $this->load->helper('url');
        $this->load->library('email');
        $this->load->helper('pagination');
        $this->load->helper('booking_state');
        $this->load->library('admin_list');
        $this->load->library('account_form');

        session_start();

        $this->require_admin_login();
        $this->refuse_unsafe_request();
        $this->refuse_unsafe_uploads();
    }

    /**
     * Another website cannot use the login of an administrator, and opening a link never deletes, approves or pays.
     */
    private function refuse_unsafe_request()
    {
        $post = $this->input->server('REQUEST_METHOD') === 'POST';
        $origin = $this->input->server('HTTP_ORIGIN') ?: $this->input->server('HTTP_REFERER');
        $foreign = $post && $origin && parse_url($origin, PHP_URL_HOST) !== parse_url('http://' . $this->input->server('HTTP_HOST'), PHP_URL_HOST);

        $this->config->load('admin_post_actions');
        $needs_post = in_array(strtolower($this->router->fetch_method()), $this->config->item('admin_post_actions'));

        if ($foreign || ($needs_post && !$post)) {
            if ($this->input->is_ajax_request()) {
                set_status_header(405);
                exit('Nothing was changed.');
            }
            $this->session->set_flashdata('item', array('message' => 'Nothing was changed. Please use the button on the page.', 'class' => 'error'));
            redirect('admin/dashboard');
        }
    }

    /**
     * Every page and action of this controller needs a logged-in session.
     * Roles other than "admin" only reach the shared pages below, or what permission() grants.
     */
    private function require_admin_login()
    {
        $method = strtolower($this->router->fetch_method());

        if (in_array($method, array('index', 'adminlogin', 'logout', 'not_admin'))) {
            return;
        }

        // Trusted identity is the native server-side session set at login (Model_admin::login),
        // never the CI "username-admin"/"role-admin" cookie values, which a client can forge.
        $admin_id = isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : 0;
        $admin = $admin_id > 0
            ? $this->db->select('id, username, role')->where('id', $admin_id)->get('adminlogin')->row()
            : null;

        if (!$admin) {
            if ($this->input->is_ajax_request()) {
                set_status_header(401);
                header('Content-Type: application/json');
                exit(json_encode(array('error' => 'Unauthorized')));
            }
            redirect('admin/index');
        }

        // Re-assert identity and rights from the trusted row, so the per-page role/permission
        // checks (which read the CI session) can no longer be driven by a forged cookie.
        $this->session->set_userdata('username-admin', $admin->username);
        $this->session->set_userdata('role-admin', $admin->role);
        $perm = $this->db->select('A.page_id as pages')
            ->from('role B')
            ->join('role_permission A', 'B.r_id = A.role_id')
            ->where('B.rolename', $admin->role)
            ->get()
            ->row();
        $this->session->set_userdata('permission', $perm ? $perm->pages : '');

        $shared = array('dashboard', 'userdashboard', 'get_dashboard_data', 'new_order', 'change_password', 'check_password', 'edit_point', 'update_point', 'driverlist', 'invoice', 'view_map');

        // Staff accounts and roles: only for the role "admin", whatever pages another role has.
        $admin_only = array('backened_user', 'add_backend_user', 'insert_backend_user', 'edit_bakend_user', 'update_backend_user', 'delete_backend',
            'role_management', 'add_role', 'insert_role', 'update_role', 'role_delete');

        if ($admin->role != 'admin' && (in_array($method, $admin_only) || (!in_array($method, $shared) && $this->permission() != 'access'))) {
            redirect('admin/not_admin');
        }
    }

    /**
     * For the role "admin" and for roles which have the page of this method.
     */
    private function require_page_access()
    {
        if ($this->session->userdata('role-admin') != 'admin' && $this->permission() != 'access') {
            redirect('admin/not_admin');
        }
    }

    /**
     * Secret of the login session for forms that move money.
     */
    private function action_token()
    {
        if (empty($_SESSION['action_token'])) {
            $_SESSION['action_token'] = bin2hex(random_bytes(16));
        }

        return $_SESSION['action_token'];
    }

    /**
     * Money actions run only from a form of the panel: never by opening a link and never from another site.
     */
    private function require_action_post($back)
    {
        $token = (string) $this->input->post('action_token');
        if ($this->input->server('REQUEST_METHOD') !== 'POST' || $token === '' || !hash_equals($this->action_token(), $token)) {
            $this->session->set_flashdata('item', array('message' => 'Nothing was changed. Please use the button on this page again.', 'class' => 'error'));
            redirect($back);
        }
    }

    /**
     * Uploads are stored in public folders, so only images and PDF (CSV for the driver import) are accepted.
     */
    private function refuse_unsafe_uploads()
    {
        $allowed = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'ico', 'pdf');
        if (strtolower($this->router->fetch_method()) == 'importdata') {
            $allowed = array('csv');
        }

        foreach ($_FILES as $file) {
            foreach ((array) $file['name'] as $name) {
                if ($name !== '' && !in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), $allowed)) {
                    $message = 'File type not allowed. Please upload: ' . implode(', ', $allowed);
                    $this->session->set_flashdata('message_name1', $message);
                    $this->session->set_flashdata('item', array('message' => $message, 'class' => 'error'));
                    redirect($this->input->server('HTTP_REFERER') ? $this->input->server('HTTP_REFERER') : 'admin/dashboard');
                }
            }
        }
    }

    public function index()
    {
        $this->load->view('admin-login');
    }

    public function adminlogin()
    {
        $data = $_POST;
        $result = $this->home->login($data);

        echo $result;
    }

    public function userlist()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            //echo "<pre>"; print_r($permission); die();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('admin-dashboard', array('list' => $this->admin_list->run('users')));
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function logout()
    {
        $this->session->unset_userdata(array('username-admin' => '', 'role-admin' => '', 'permission' => ''));
        unset($_SESSION['admin_id']);

        // Full native-session teardown on logout.
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = array();
            session_regenerate_id(true);
            session_destroy();
            if (ini_get('session.use_cookies')) {
                $cp = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $cp['path'], $cp['domain'], $cp['secure'], $cp['httponly']);
            }
        }

        //redirect('/', 'refresh');
        delete_cookie('username-admin');
        redirect('/admin', 'refresh');
    }
    public function delete()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $user = $this->home->deleteuser($data);

        //  $this->session->set_flashdata('item', array(
        //     'message' => 'Deleted Successfully',
        //     'class' => 'error'
        // ));
        $texts = array(1 => 'Deleted Successfully', 2 => 'The personal data was deleted. The rides and payments are kept under "Deleted user".');
        $texts[3] = 'Not deleted: this customer has an open booking. It must be completed or cancelled in the app first.';
        $this->session->set_flashdata('message_name', isset($texts[$user]) ? $texts[$user] : 'Not deleted. Please try again.');
        redirect('admin/userlist');
        // print_r($res);
        // echo $user;
    }
    public function adduser()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                // $query = $this->db->query("SELECT DISTINCT name FROM city WHERE status = 1 ORDER BY name ASC");
                $query = $this->db->query("
                                SELECT id, name 
                                FROM city 
                                WHERE status = 1 
                                GROUP BY name 
                                ORDER BY name ASC
                            ");


                $data['cities'] = $query->result_array();

                $this->load->view('admin-add-userdetails', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    // public function insertuser()
    // {
    //     $data = $_POST;
    //     unset($data['Save']);
    //     $data['password'] = md5($this->input->post('password'));
    //     $data['new_password'] = ($this->input->post('password'));
    //     if (!empty($_FILES["user_image"]["tmp_name"])) {
    //         $uploads_dir2 = './upload/customer_profiles';
    //         $user_image2 = $_FILES["user_image"]["tmp_name"];
    //         $temp2 = explode(".", $_FILES["user_image"]["name"]);
    //         $user_image = 'user_image' . time() . '.' . end($temp2);
    //         $data['user_image'] = $user_image;
    //         move_uploaded_file($user_image2, "$uploads_dir2/$user_image");
    //     }

    //     $res = $this->home->userinsert($data);

    //     if ($res == 1) {
    //         $this->session->set_flashdata('message_name', 'User Successfully Added');
    //         redirect('admin/userlist');
    //     } else if ($res == 0) {
    //         $this->session->set_flashdata('message_name1', 'Server Error');
    //         redirect('admin/adduser');
    //     } else if ($res == 3) {
    //         $this->session->set_flashdata('message_name1', 'Mobile No. Alerdy Exits');
    //         redirect('admin/adduser');
    //     }
    // }

    public function insertuser()
    {
        $data = $_POST;
        unset($data['Save']);

        // Only a hash is stored, never the password itself
        unset($data['new_password']);
        $password = (string) $this->input->post('password');
        $data['password'] = $password === '' ? null : password_hash($password, PASSWORD_DEFAULT);

        $problem = $this->account_form->error('userdetails', $data);
        if ($problem !== '') {
            $this->session->set_flashdata('message_name1', $problem);
            redirect('admin/adduser');
        }

        $uploads_dir = './upload/customer_profiles';

        // Create upload directory if not exists
        if (!is_dir($uploads_dir)) {
            mkdir($uploads_dir, 0755, true);
        }

        function uploadImage($input_name, $prefix, $uploads_dir)
        {
            if (!empty($_FILES[$input_name]["tmp_name"])) {
                $tmp_name = $_FILES[$input_name]["tmp_name"];
                $original_name = $_FILES[$input_name]["name"];
                $ext = pathinfo($original_name, PATHINFO_EXTENSION);
                $unique_name = $prefix . '_' . uniqid() . '.' . $ext;

                // Move the file
                if (move_uploaded_file($tmp_name, "$uploads_dir/$unique_name")) {
                    return $unique_name;
                }
            }
            return null;
        }

        // Upload profile picture
        $data['user_image'] = uploadImage("user_image", "user_image", $uploads_dir);

        $data['referral_code'] = strtoupper(substr($data['username'], 0, 3)) . rand(1000, 9999);;

        // Upload license front image
        // $data['license_front_image'] = uploadImage("license_front_image", "license_front", $uploads_dir);

        // Upload license back image
        // $data['license_back_image'] = uploadImage("license_back_image", "license_back", $uploads_dir);


        // Insert into database
        $res = $this->home->userinsert($data);

        if ($res == 1) {
            $this->session->set_flashdata('message_name', 'User Successfully Added');
            redirect('admin/userlist');
        } else if ($res == 0) {
            $this->session->set_flashdata('message_name1', 'Server Error');
            redirect('admin/adduser');
        } else if ($res == 3) {
            $this->session->set_flashdata('message_name1', 'Mobile No. Already Exists');
            redirect('admin/adduser');
        }
    }



    // public function pointview()
    // {

    //     $this->db->select('bookingdetails.*');
    //     $this->db->from('bookingdetails');
    //     $this->db->order_by('bookingdetails.id', 'desc');

    //     $query = $this->db->get();
    //     $boookings = $query->result();

    //     foreach ($boookings as $book) {
    //         date_default_timezone_set("Asia/Calcutta");

    //         $booking_time = $book->booking_time;

    //         $current_time = date("H:i:s");

    //         //  $time1 = new DateTime($pickup_time);

    //         // $final_time = date("H:i:s", strtotime('+30 minutes' . $booking_time));

    //         $final_time = date("H:i:s", strtotime('+10 minutes' . $booking_time));
    //         // print_r($final_time);die;

    //         //  print_r($final_time);die;
    //         // $date = date('H:i:s', strtotime('-1 hour'. $pickup_time));
    //         //  print_r($date);die;

    //         $this->db->where('id', $book->user_id);
    //         $query_driver = $this->db->get('userdetails');
    //         $user_data = $query_driver->row();


    //         if ($current_time >= $final_time) {

    //             $payment_type = $book->transaction;

    //             $paid_amount = $book->paid_amount;

    //             if ($payment_type != 'CASH') {

    //                 $this->db->where('id', $book->user_id);
    //                 $query_driver = $this->db->get('userdetails');
    //                 $user_data = $query_driver->row();

    //                 if ($user_data) {
    //                     $wallet_amount = isset($user_data->wallet_amount) ? $user_data->wallet_amount : 0;

    //                     $transfer_amount = $wallet_amount + $paid_amount;

    //                     $update_data = array(
    //                         'wallet_amount' => $transfer_amount
    //                     );

    //                     $this->db->where('id', $book->user_id);
    //                     $this->db->update('userdetails', $update_data);

    //                     $date = date('Y-m-d H:i:s');
    //                     $this->db->insert('wallet_transactions_log', [
    //                         'user_id' => $book->user_id,
    //                         'transaction_type' => 'credit',
    //                         'amount' => $paid_amount,
    //                         'description' => 'Auto Cancellation Refund - No Driver Accepted - Booking ID: ' . $book->uneaque_id,
    //                         'wallet_balance_before' => $wallet_amount,
    //                         'wallet_balance_after' => $transfer_amount,
    //                         'created_at' => $date
    //                     ]);

    //                     $this->db->insert('user_wallet_transactions', [
    //                         'user_id' => $book->user_id,
    //                         'amount' => $paid_amount,
    //                         'transaction_id' => 'auto_cancel_refund Trip-id-' . $book->uneaque_id,
    //                         'sign' => '+',
    //                         'created_at' => $date,
    //                     ]);
    //                 }

    //                 $booking_data = array('accept_reject' => '4');
    //                 $this->db->where('id', $book->id);
    //                 $this->db->update('bookingdetails', $booking_data);
    //             } else {

    //                 $booking_data = array('accept_reject' => '4');
    //                 $this->db->where('id', $book->id);
    //                 $this->db->update('bookingdetails', $booking_data);
    //             }

    //             $sql_driver = "Select * from userdetails where id=$book->user_id";
    //             $query_driver = $this->db->query($sql_driver);
    //             $user_data = $query_driver->row();

    //             if ($user_data) {
    //                 $user_id = $user_data->id;
    //                 $fcm_ids = $user_data->device_id;
    //                 $name = isset($user_data->username) ? $user_data->username : (isset($user_data->user_name) ? $user_data->user_name : 'User');
    //                 $title = "Ride Cancel  ";
    //                 $msg = "Hello $name Ride is Cancel Becasue No Driver Accept Ride";
    //                 $fcmMsg = [
    //                     "title" => $title,
    //                     "body" => $msg,
    //                     "sound" => "test.mp3",

    //                     "android" => [
    //                         "channelId" => "high_importance_channel",
    //                         "importance" => "high",
    //                         "priority" => "high",
    //                     ],
    //                 ];

    //                 $this->send_notification_new($fcmMsg, $fcm_ids, $user_data);
    //             }
    //         }
    //     }
    //     if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
    //         $permission = $this->permission();
    //         if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
    //             $this->load->view('admin-point');
    //         } else {
    //             redirect('admin/not_admin');
    //         }
    //     } else {
    //         redirect('admin/index');
    //     }
    // }

   
    // public function pointview()
    // {
    //     date_default_timezone_set("Asia/Calcutta");
        
    //     // Load only eligible bookings for auto-cancellation processing
    //     $sql = "
    //         SELECT b.*, u.id as user_id, u.username, u.wallet_amount, u.device_id
    //         FROM bookingdetails b
    //         JOIN userdetails u ON u.id = b.user_id
    //         WHERE b.accept_reject IN (0,1,2)
    //         AND ADDTIME(b.booking_time, '00:10:00') <= CURTIME()
    //         ORDER BY b.id DESC
    //         LIMIT 100
    //     ";
        
    //     $query = $this->db->query($sql);
    //     $bookings = $query->result();
        
    //     date_default_timezone_set("Asia/Calcutta");
    //     $date = date('Y-m-d H:i:s');
        
    //     foreach ($bookings as $book) {
    //         $payment_type = $book->transaction;
    //         $paid_amount = $book->paid_amount;

    //         // Process wallet refund if not CASH
    //         if ($payment_type != 'CASH') {
    //             $wallet_amount = isset($book->wallet_amount) ? $book->wallet_amount : 0;
    //             $transfer_amount = $wallet_amount + $paid_amount;

    //             // Update wallet
    //             $this->db->where('id', $book->user_id);
    //             $this->db->update('userdetails', ['wallet_amount' => $transfer_amount]);

    //             // Log transaction
    //             $this->db->insert('wallet_transactions_log', [
    //                 'user_id' => $book->user_id,
    //                 'transaction_type' => 'credit',
    //                 'amount' => $paid_amount,
    //                 'description' => 'Auto Cancellation Refund - No Driver Accepted - Booking ID: ' . $book->uneaque_id,
    //                 'wallet_balance_before' => $wallet_amount,
    //                 'wallet_balance_after' => $transfer_amount,
    //                 'created_at' => $date
    //             ]);

    //             $this->db->insert('user_wallet_transactions', [
    //                 'user_id' => $book->user_id,
    //                 'amount' => $paid_amount,
    //                 'transaction_id' => 'auto_cancel_refund Trip-id-' . $book->uneaque_id,
    //                 'sign' => '+',
    //                 'created_at' => $date,
    //             ]);
    //         }

    //         // Update booking status to cancelled (4)
    //         $this->db->where('id', $book->id);
    //         $this->db->update('bookingdetails', ['accept_reject' => '4']);

    //         // Send notification to user
    //         if (!empty($book->device_id)) {
    //             $name = isset($book->username) ? $book->username : 'User';
    //             $title = "Ride Cancel";
    //             $msg = "Hello $name, your ride has been cancelled as no driver accepted it.";
    //             $fcmMsg = [
    //                 "title" => $title,
    //                 "body" => $msg,
    //                 "sound" => "test.mp3",
    //                 "android" => [
    //                     "channelId" => "high_importance_channel",
    //                     "importance" => "high",
    //                     "priority" => "high",
    //                 ],
    //             ];
    //             $this->send_notification_new($fcmMsg, $book->device_id, $book);
    //         }
    //     }
        
    //     // Load all bookings for display in admin-point view
    //     $this->db->select('b.*, b.id as b_id, u.username, cm.car_model, tt.type as trip_name, d.user_name as driver_name');
    //     $this->db->from('bookingdetails b');
    //     $this->db->join('userdetails u', 'u.id = b.user_id', 'left');
    //     $this->db->join('driver_details d', 'd.id = b.driver_id', 'left');
    //     $this->db->join('car_model cm', 'cm.id = b.vehicle_id', 'left');
    //     $this->db->join('trip_types tt', 'tt.id = b.trip_id', 'left');
    //     $this->db->order_by('b.id', 'DESC');
    //     $query_view = $this->db->get();
    //     $view_data = $query_view->result_array();
        
    //     // Load view
    //     if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
    //         $permission = $this->permission();
    //         if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
    //             $this->load->view('admin-point', ['bookings' => $view_data]);
    //         } else {
    //             redirect('admin/not_admin');
    //         }
    //     } else {
    //         redirect('admin/index');
    //     }
    // }

    public function pointview()
    {
        $this->require_page_access();

        // Read-only: expired requests are cancelled by the API command "auto_cancel run", never by this page
        $this->load->view('admin-point', array(
            'list' => $this->admin_list->run('bookings'),
            'totals' => booking_state_totals($this->db),
            'today_count' => $this->db->where('created_date', date('Y-m-d'))->count_all_results('bookingdetails'),
        ));
    }
   
    public function get_booking_conversation()
    {
        $booking_id = $this->input->post('booking_id');

        if (!$booking_id) {
            echo json_encode(["status" => false, "message" => "Booking ID is required"]);
            return;
        }

        try {
            $conversation = $this->db->where('booking_id', $booking_id)
                ->get('contact_details')
                ->row_array();

            if (!$conversation) {
                echo json_encode([
                    "status" => true,
                    "message" => "No conversation found",
                    "data" => ["messages" => []]
                ]);
                return;
            }

            $messages = [];

            $original_sender_type = $conversation['user_type'];
            $original_sender_id = $conversation['user_type'] == 'user' ? $conversation['user_id'] : $conversation['driver_id'];

            $messages[] = [
                'id' => $conversation['id'],
                'message' => $conversation['description'],
                'sender_type' => $original_sender_type,
                'sender_id' => $original_sender_id,
                'sender_name' => $conversation['name'],
                'timestamp' => $conversation['created_at'],
                'type' => 'original'
            ];

            $replies = $this->db->where('contact_id', $conversation['id'])
                ->order_by('created_at', 'ASC')
                ->get('contact_replies')
                ->result_array();

            foreach ($replies as $reply) {
                $messages[] = [
                    'id' => $reply['id'],
                    'message' => $reply['reply_message'],
                    'sender_type' => $reply['user_type'],
                    'sender_id' => $reply['replied_by'],
                    'sender_name' => $reply['sender_name'] ?? '',
                    'timestamp' => $reply['created_at'],
                    'type' => 'reply'
                ];
            }

            usort($messages, function ($a, $b) {
                return strtotime($a['timestamp']) - strtotime($b['timestamp']);
            });

            echo json_encode([
                "status" => true,
                "message" => "Conversation retrieved successfully",
                "data" => [
                    "conversation" => [
                        "id" => $conversation['id'],
                        "booking_id" => $conversation['booking_id'],
                        "initiated_by" => $conversation['user_type']
                    ],
                    "messages" => $messages
                ]
            ], JSON_HEX_TAG);
        } catch (Exception $e) {
            echo json_encode([
                "status" => false,
                "message" => "Error: " . $e->getMessage()
            ]);
        }
    }


    public function airportview()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('admin-airport');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function hourlyview()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('admin-hourly');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function outstationview()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('admin-outstation');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function bookingdelete()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $user = $this->home->deletebook($data);
        // print_r($res);
        // echo $user;
        $this->session->set_flashdata('item', array(
            'message' => 'Deleted Successfully',
            'class' => 'error',
        ));
        $d = $this->session->flashdata('item');
        // redirect('admin/incent_list');
        redirect('admin/pointdriver');
    }


    public function faq()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('faq_view', array('list' => $this->admin_list->run('faqs')));
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function insert_faq()
    {
        $data = $this->faq_form('admin/faq');
        $saved = $this->db->insert('need_help', $data);
        $this->faq_message($saved ? 'The question was added.' : 'The question could not be saved.', $saved);
        redirect('admin/faq');
    }

    private function faq_message($message, $ok = false)
    {
        $this->session->set_flashdata('item', array('message' => $message, 'class' => $ok ? 'alert alert-success' : 'alert alert-danger'));
    }

    /**
     * Checks the add and edit form of a FAQ. Goes back to the page with a message when something is wrong.
     */
    private function faq_form($back)
    {
        $data = array(
            'title' => trim((string) $this->input->post('title')),
            'description' => trim(str_replace("\r\n", "\n", (string) $this->input->post('description'))),
            'audience' => (string) $this->input->post('audience'),
        );
        $problem = '';
        if ($data['title'] === '' || $data['description'] === '') {
            $problem = 'Please fill in the question and the answer.';
        } elseif (!in_array($data['audience'], array('user', 'driver'), true)) {
            $problem = 'Please choose who sees this question.';
        } elseif (mb_strlen($data['title'], 'UTF-8') > 255) {
            $problem = 'The question can have 255 characters.';
        } else {
            $column = $this->db->query("SHOW COLUMNS FROM need_help LIKE 'description'")->row_array();
            if (preg_match('/char\((\d+)\)/', $column['Type'], $size) && mb_strlen($data['description'], 'UTF-8') > $size[1]) {
                $problem = 'The answer can have ' . $size[1] . ' characters; this one has ' . mb_strlen($data['description'], 'UTF-8') . '. Nothing was saved.';
            }
        }
        if ($problem !== '') {
            $this->faq_message($problem);
            redirect($back);
        }
        if ($this->db->field_exists('is_active', 'need_help')) {
            $data['is_active'] = $this->input->post('is_active') === '0' ? 0 : 1;
        }

        return $data;
    }


    public function deletefaq()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $user = $this->home->delete_faq($data);
        // print_r($res);
        // The answer for the page is 1 or 0
    }

    public function updatefaq()
    {
        $id = (int) $this->input->post('id');
        $data = $this->faq_form('admin/edit_faq/' . $id);
        $saved = $this->db->where('id', $id)->update('need_help', $data);
        $this->faq_message($saved ? 'The question was saved.' : 'The question could not be saved.', $saved);
        redirect('admin/faq');
    }

    public function edit_faq()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $faq = $this->db->where('id', (int) $this->uri->segment(3))->get('need_help')->row_array();
                if (!$faq) {
                    $this->faq_message('This question does not exist any more.');
                    redirect('admin/faq');
                }
                $this->load->view('edit-faq', array('faq' => $faq));
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }


    // reason start from here 

    public function cancel_reason()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('cancel_reason_view', array('list' => $this->admin_list->run('cancel_reasons')));
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function insert_reason()
    {
        $id = $this->input->post('id') ?? null;
        if ($this->input->post()) {
            $data = $this->input->post();
            unset($data['Save']);

            if (empty($data['user_type']) || empty($data['reason'])) {
                $this->session->set_flashdata('item', array('message' => 'User Type and Reason are required.', 'class' => 'error'));
                redirect('admin/cancel_reason');
            }

            $res = $this->home->reasoninsert($data, $id);

            if ($res) {
                $this->session->set_flashdata('item', array('message' => $id ? 'Cancel reason updated successfully.' : 'Cancel reason added successfully.', 'class' => 'success'));
            } else {
                $this->session->set_flashdata('item', array('message' => 'Failed to save cancel reason.', 'class' => 'error'));
            }
        } else {
            $this->session->set_flashdata('error', 'Invalid request.');
        }

        redirect('admin/cancel_reason');
    }



    public function deletereason()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $user = $this->home->delete_reason($data);
        // print_r($res);
        // The answer for the page is 1 or 0
    }

    public function edit_reason($id = null)
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                if ($id) {
                    $this->load->model('model_admin');

                    $reason = $this->db->where('id', $id)->get('ride_cancel_reason')->row_array();

                    if ($reason) {
                        $data['reason'] = $reason;
                        $this->load->view('edit-cancel-reason', $data);
                    } else {
                        $this->session->set_flashdata('item', array('message' => 'Reason not found.', 'class' => 'error'));
                        redirect('admin/cancel_reason');
                    }
                } else {
                    $this->session->set_flashdata('item', array('message' => 'Invalid Reason ID.', 'class' => 'error'));
                    redirect('admin/cancel_reason');
                }
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }






    public function edit_user()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $query = $this->db->query("
                                SELECT id, name 
                                FROM city 
                                WHERE status = 1 
                                GROUP BY name 
                                ORDER BY name ASC
                            ");


                $data['cities'] = $query->result_array();

                $this->load->view('admin-edit-userdetails', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    // public function updateuser()
    // {
    //     $data = $_POST;
    //     unset($data['Save']);
    //     // $data['password'] = md5($this->input->post('password'));
    //     if (!empty($_FILES["user_image"]["tmp_name"])) {
    //         $uploads_dir2 = './upload/customer_profiles';
    //         $tmp_name2 = $_FILES["user_image"]["tmp_name"];
    //         $temp2 = explode(".", $_FILES["user_image"]["name"]);
    //         $user_image = 'user_image' . time() . '.' . end($temp2);
    //         $data['user_image'] = $user_image;
    //         move_uploaded_file($tmp_name2, "$uploads_dir2/$user_image");
    //     }

    //     $result = $this->home->edituser($data);
    //     if ($result == 1) {
    //         $this->session->set_flashdata('message_name', 'Updated Successfully');
    //         redirect('admin/userlist');
    //     } else if ($result == 0) {
    //         $this->session->set_flashdata('message_name1', 'server Error');
    //         redirect('admin/edit_user?id2=' . $data['id']);
    //     }
    // }

    public function updateuser()
    {
        $data = $_POST;
        unset($data['Save']);

        $id = (int) $this->input->post('id');
        $problem = $this->account_form->error('userdetails', $data, $id);
        if ($problem !== '') {
            $this->session->set_flashdata('message_name1', $problem);
            redirect('admin/edit_user?id2=' . $id);
        }

        $uploads_dir = './upload/customer_profiles';

        if (!is_dir($uploads_dir)) {
            mkdir($uploads_dir, 0755, true);
        }

        function uploadImage($input_name, $prefix, $uploads_dir)
        {
            if (!empty($_FILES[$input_name]["tmp_name"])) {
                $tmp_name = $_FILES[$input_name]["tmp_name"];
                $ext = pathinfo($_FILES[$input_name]["name"], PATHINFO_EXTENSION);
                $unique_name = $prefix . '_' . uniqid() . '.' . $ext;

                if (move_uploaded_file($tmp_name, "$uploads_dir/$unique_name")) {
                    return $unique_name;
                }
            }
            return null;
        }

        // Update Profile Image
        if ($img = uploadImage("user_image", "user_image", $uploads_dir)) {
            $data['user_image'] = $img;
        }

        // Update License Front Image
        // if ($img = uploadImage("license_front_image", "license_front", $uploads_dir)) {
        //     $data['license_front_image'] = $img;
        // }

        // Update License Back Image
        // if ($img = uploadImage("license_back_image", "license_back", $uploads_dir)) {
        //     $data['license_back_image'] = $img;
        // }

        // Update the user in the database
        $result = $this->home->edituser($data);

        if ($result == 1) {
            $this->session->set_flashdata('message_name', 'Updated Successfully');
            redirect('admin/userlist');
        } else if ($result == 0) {
            $this->session->set_flashdata('message_name1', 'Server Error');
            redirect('admin/edit_user?id2=' . $data['id']);
        }
    }



    public function edit_point()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access") || ($this->session->userdata('role-admin') == 'subadmin')) {
                $this->load->view('edit-point');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function update_point()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        unset($data['Save']);
        $point = $this->home->pointupdate($data);
        // print_r($res);
        echo $point;
    }
    public function edit_airport()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('edit-airport');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function edit_hourly()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('edit-hourly');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function edit_outstation()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('edit-outstation');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function promocode()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('add-promocode');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }


    // public function insert_promocode()
    // {

    //     if (empty($_POST['user_id'])) {

    //         $this->session->set_flashdata('message', 'User Id  Required');
    //         redirect('admin/promocode');
    //     } else {

    //         $tags = $_POST['user_id'];
    //         $user_id = implode(",", $tags);

    //         $data = array(
    //             'promocode' => $this->input->post('promocode'),
    //             'type' => $this->input->post('type'),
    //             'amount' => $this->input->post('amount'),
    //             'no_users' => $this->input->post('no_users'),
    //             'startdate' => $this->input->post('startdate'),
    //             'enddate' => $this->input->post('enddate'),
    //             'status' => $this->input->post('status'),
    //             'message' => $this->input->post('message'),
    //             'min_order_amount' => $this->input->post('min_order_amount'),
    //             'max_order_amount' => $this->input->post('max_order_amount'),
    //             'vehicle_type' => $this->input->post('vehicle_type'),
    //             'user_id' => $user_id,
    //         );

    //         if ((strtotime($_POST['startdate'])) > (strtotime($_POST['enddate']))) {
    //             echo "end date is Must be greater than Start date !";
    //         } else {
    //             unset($data['Save']);
    //             $prom = $this->home->pormoadd($data);
    //             $this->session->set_flashdata('message_name', 'Insert successfully');
    //             redirect('admin/view_promocode');
    //         }
    //     }
    // }


    public function insert_promocode()
    {
        $data = $this->promo_form('admin/promocode');
        $this->home->pormoadd($data);
        $this->session->set_flashdata('success_req', 'Promocode added successfully');
        redirect('admin/view_promocode');
    }

    /**
     * Checks the add and edit form of a promo code. Goes back to the form with a message when something is wrong.
     */
    private function promo_form($back, $id = 0)
    {
        $data = array();
        foreach (array('promocode', 'type', 'amount', 'no_users', 'startdate', 'enddate', 'status', 'message', 'min_order_amount', 'max_order_amount') as $field) {
            $data[$field] = trim((string) $this->input->post($field));
        }
        $customers = array();
        foreach ((array) $this->input->post('user_id') as $customer) {
            if ($customer === 'all' || (int) $customer > 0) {
                $customers[] = $customer === 'all' ? 'all' : (int) $customer;
            }
        }
        $data['user_id'] = implode(',', $customers);
        $is_date = function ($text) {
            $date = DateTime::createFromFormat('Y-m-d', $text);
            return $date && $date->format('Y-m-d') === $text;
        };
        $whole = function ($text) {
            return ctype_digit($text) && $text > 0;
        };
        $money = function ($text) {
            return is_numeric($text) && $text >= 0;
        };

        $problem = '';
        if ($data['promocode'] === '' || mb_strlen($data['promocode'], 'UTF-8') > 50) {
            $problem = 'Please enter a promo code of up to 50 characters.';
        } elseif (!$customers) {
            $problem = 'Please choose the customers, or "all".';
        } elseif (!$whole($data['no_users'])) {
            $problem = 'Please enter how often the code can be used (1 or more).';
        } elseif (!in_array($data['type'], array('Fixed', 'Percentage'), true)) {
            $problem = 'Please choose the type.';
        } elseif (!$money($data['amount']) || $data['amount'] <= 0) {
            $problem = 'The amount must be more than 0.';
        } elseif ($data['type'] === 'Percentage' && $data['amount'] > 100) {
            $problem = 'A percentage cannot be more than 100.';
        } elseif (!$money($data['min_order_amount']) || ($data['max_order_amount'] !== '' && !$money($data['max_order_amount']))) {
            $problem = 'Please enter the minimum booking amount; the maximum can stay empty.';
        } elseif ((float) $data['max_order_amount'] > 0 && $data['max_order_amount'] < $data['min_order_amount']) {
            $problem = 'The maximum booking amount is lower than the minimum.';
        } elseif (!$is_date($data['startdate']) || !$is_date($data['enddate'])) {
            $problem = 'Please enter the start and end date.';
        } elseif ($data['startdate'] > $data['enddate']) {
            $problem = 'End date must be greater than start date!';
        } elseif (!in_array($data['status'], array('0', '1'), true)) {
            $problem = 'Please choose the status.';
        } elseif ($data['message'] === '' || mb_strlen($data['message'], 'UTF-8') > 255) {
            $problem = 'Please enter a message of up to 255 characters.';
        } elseif ($data['status'] === '1' && $this->db->where('promocode', $data['promocode'])->where('id !=', (int) $id)->where('status', 1)
                ->where('startdate <=', $data['enddate'])->where('enddate >=', $data['startdate'])->count_all_results('promocode') > 0) {
            $problem = 'There is already an active promo code with this name in the same period.';
        }
        if ($problem !== '') {
            $this->session->set_flashdata('error', $problem);
            redirect($back);
        }

        return $data;
    }


    public function view_promocode()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('view-promocode', array('list' => $this->admin_list->run('promocodes')));
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function promo_delete()
    {
        // A code that customers have used stays, so their bookings and the usage numbers can still be explained
        $promo = $this->db->where('id', (int) $this->input->post('id'))->get('promocode')->row_array();
        if (!$promo) {
            echo 'This promo code does not exist any more.';
        } elseif ((int) $promo['used_count'] > 0 || $this->db->where('promo_code', $promo['promocode'])->count_all_results('bookingdetails') > 0) {
            echo 'This promo code has been used, so it cannot be deleted. Set it to Inactive instead.';
        } else {
            echo $this->home->deleteprom(array('id' => (int) $promo['id'])) ? 1 : 'Error';
        }
    }
    public function edit_promocode()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('edit-promocode');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function update_promocode()
    {
        $id = (int) $this->input->post('id');
        $data = $this->promo_form('admin/edit_promocode?idp=' . $id, $id);
        if (in_array($this->input->post('vehicle_type'), array('1', '2'), true)) {
            $data['vehicle_type'] = $this->input->post('vehicle_type');
        }
        $this->home->promoupdate($data, $id);
        $this->session->set_flashdata('success_req', 'Promocode updated successfully');
        redirect('admin/view_promocode');
    }
    public function taxi_details()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('add-taxi-details');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function insert_taxi()
    {
        $data = $_POST;
        //echo $data['value'];exit;
        $taxi = $this->home->taxiadd($data);
        // print_r($res);
        echo $taxi;
    }
    public function taxi_view()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('view-cab-details');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function booking_type()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('booking_type');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function edit_taxi($id = "")
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('edit-cab-details');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function edit_hourly_setup($id = "")
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('edit_hourly_setup');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function edit_city_setup($id = "")
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $data['cities'] = $this->home->get_cities();

                $this->load->view('edit_city_setup', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function update_taxi()
    {
        $data = $_POST;
        unset($data['Save']);
        $result = $this->home->updatetaxi($data);
        if ($result == 1) {
            $this->session->set_flashdata('message', array(
                'message' => 'Deleted Successfully',
                'class' => 'success',
            ));
            redirect(base_url() . 'admin/add_taxi');
        } else {
            $this->session->set_flashdata('message', array(
                'message' => "You don't have permission to access.",
                'class' => 'danger',
            ));
            redirect(base_url() . 'admin/add_taxi');
        }
    }

    public function update_hourly_setup()
    {

        $data = $_POST;

        unset($data['Save']);

        if (isset($_POST['hours']) && !empty($_POST['hours'])) {
            $hours_data = [];
            foreach ($_POST['hours'] as $inKey => $hours) {
                $hours_data[$inKey]['hours'] = $hours;
                $hours_data[$inKey]['fixed_amount'] = $_POST['fixed_amount'][$inKey];
                $hours_data[$inKey]['fixed_km'] = $_POST['fixed_km'][$inKey];
            }
        }

        if (!empty($hours_data)) {
            $data['hours_data'] = json_encode($hours_data);
        }
        $result = $this->home->update_hourly_setup($data);
        if ($result == 1) {
            $this->session->set_flashdata('message', array(
                'message' => 'Deleted Successfully',
                'class' => 'success',
            ));
            redirect(base_url() . 'admin/fair_hourly_based');
        } else {
            $this->session->set_flashdata('message', array(
                'message' => "You don't have permission to access.",
                'class' => 'danger',
            ));
            redirect(base_url() . 'admin/fair_hourly_based');
        }
    }

    public function update_city_Setup()
    {
        $data = $_POST;
        unset($data['Save']);
        $result = $this->home->update_city_Setup($data);
        if ($result == 1) {
            $this->session->set_flashdata('message', array(
                'message' => 'Deleted Successfully',
                'class' => 'success',
            ));
            redirect(base_url() . 'admin/city_to_city');
        } else {
            $this->session->set_flashdata('message', array(
                'message' => "You don't have permission to access.",
                'class' => 'danger',
            ));
            redirect(base_url() . 'admin/city_to_city');
        }
    }


    public function support_message()
    {
        $this->load->view('support_message', array('list' => $this->admin_list->run('support')));
    }




    public function sos_alerts()
    {

        $this->db->select('sos_emergency_numbers.*, city.name');
        $this->db->join('city', 'city.id = sos_emergency_numbers.city_id', 'left');
        $data['numbers_list'] = $this->db->get('sos_emergency_numbers')->result_array();

        $data['cities'] = $this->db->get('city')->result_array();

        $data['list'] = $this->admin_list->run('sos');
        $this->load->view('sos_alerts', $data);
    }

    


    public function delete_emergency_number($city_id)
    {
        $this->db->where('city_id', $city_id);
        if ($this->db->delete('sos_emergency_numbers')) {
            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status' => 'success',
                    'message' => 'Emergency numbers deleted successfully!'
                ]));
        } else {
            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status' => 'error',
                    'message' => 'Failed to delete emergency numbers.'
                ]));
        }
    }



    public function get_emergency_number_by_city($city_id)
    {
        $this->db->where('city_id', $city_id);
        $number = $this->db->get('sos_emergency_numbers')->row_array();

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($number));
    }


    /**
     * AJAX: Get active alerts for map with proper data structure
     */
    public function get_active_alerts_map()
    {

        $active_alerts = $this->home->get_active_alerts(100);
        $stats = $this->home->get_sos_stats();

        $processed_alerts = [];
        foreach ($active_alerts as $alert) {
            $processed_alerts[] = [
                'id' => $alert['id'],
                'user_id' => $alert['user_id'],
                'user_type' => $alert['user_type'],
                'user_name' => $alert['user_name'] ?? 'Unknown User',
                'user_phone' => $alert['user_phone'] ?? 'N/A',
                'trip_id' => $alert['trip_id'],
                'latitude' => $alert['latitude'],
                'longitude' => $alert['longitude'],
                'location_address' => $alert['location_address'],
                'triggered_at' => $alert['triggered_at'],
                'status' => $alert['status'],
                'pickup_address' => $alert['pickup_address'],
                'dropoff_address' => $alert['dropoff_address'],
                'fare' => $alert['fare']
            ];
        }

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'status' => 'success',
                'data' => [
                    'alerts' => $processed_alerts,
                    'stats' => $stats
                ]
            ]));
    }



    public function update_emergency_numbers()
    {

        $data = [
            'police_number' => $this->input->post('police_number'),
            'city_id' => $this->input->post('city_id'),
            'ambulance_number' => $this->input->post('ambulance_number'),
            'fire_number' => $this->input->post('fire_number'),
            'updated_by' => $this->session->userdata('admin_id')
        ];

        // The apps dial these numbers in an emergency
        foreach (array('police_number' => 'police', 'ambulance_number' => 'ambulance', 'fire_number' => 'fire') as $field => $name) {
            $data[$field] = is_string($data[$field]) ? preg_replace('/[\s-]+/', '', trim($data[$field], ' ')) : '';
            if (!preg_match('/^\d{3,12}$/D', $data[$field]) || strpos((string) $this->input->post($field), '-') === 0) {
                $this->output
                    ->set_content_type('application/json')
                    ->set_output(json_encode([
                        'status' => 'error',
                        'message' => 'Please enter a ' . $name . ' number of 3 to 12 digits.'
                    ]));
                return;
            }
        }

        if ($this->home->update_emergency_numbers($data)) {
            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status' => 'success',
                    'message' => 'Emergency numbers updated successfully'
                ]));
        } else {
            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status' => 'error',
                    'message' => 'Failed to update emergency numbers'
                ]));
        }
    }




    public function delete_taxi()

    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $user = $this->home->delcabdetails($data);
        // print_r($res);
        echo $user;
    }


    public function change_password()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {

            $this->load->view('change-password');
        } else {
            redirect('admin/index');
        }
    }
    public function check_password()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $pass = $this->home->updatepass($data);
        // print_r($res);
        echo $pass;
    }
    public function taxi_airport()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('view-cab-airport');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function taxi_details_air()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('add-taxi-air');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function edit_airport_taxi()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('edit-taxi-air');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function taxi_hourly()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('view-cab-hourly');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function taxi_details_hourly()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('add-taxi-hourly');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function edit_hourly_taxi()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('edit-taxi-hourly');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function taxi_details_outstation()
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $template['package'] = $this->home->getoutstation();
                $template['allcar'] = $this->home->getcarall();

                $template['fetch_car'] = $this->home->getCarType();

                //var_dump($template['package']);exit;
                $this->load->view('add_round_trip_package', $template);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function taxi_outstation()
    {

        $template['taxi_data'] = $this->home->getOustationTaxiDetails();
        //var_dump($template['taxi_data']);exit;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('view-cab-outstation', $template);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function edit_outstation_taxi()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('edit-taxi-outstation');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function add_driver()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('add-driver-details');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function insert_driver()
    {
        $data = $_POST;
        //echo $data['value'];exit;
        unset($data['Save']);

        $problem = $this->account_form->error('driver_details', $data);
        if ($problem !== '') {
            $this->session->set_flashdata('message_name1', $problem);
            redirect('admin/add_driver');
        }

        //print_r($_FILES);

        if (!empty($_FILES["driving_license"]["tmp_name"])) {
            $uploads_dir2 = './upload/customer_profiles';
            $tmp_name2 = $_FILES["driving_license"]["tmp_name"];
            $temp2 = explode(".", $_FILES["driving_license"]["name"]);
            $driving_license = 'driving_license' . time() . '.' . end($temp2);
            $data['driving_licence_photo'] = $driving_license;
            move_uploaded_file($tmp_name2, "$uploads_dir2/$driving_license");
        }

        if (!empty($_FILES["driving_licence_photo_back"]["tmp_name"])) {
            $uploads_dir2 = './upload/customer_profiles';
            $tmp_name2 = $_FILES["driving_licence_photo_back"]["tmp_name"];
            $temp2 = explode(".", $_FILES["driving_licence_photo_back"]["name"]);
            $driving_licence_photo_back = 'driving_licence_photo_back' . time() . '.' . end($temp2);
            $data['driving_licence_photo_back'] = $driving_licence_photo_back;
            move_uploaded_file($tmp_name2, "$uploads_dir2/$driving_licence_photo_back");
        }

        if (!empty($_FILES["police_verification_document"]["tmp_name"])) {
            $uploads_dir2 = './upload/customer_profiles';
            $tmp_name2 = $_FILES["police_verification_document"]["tmp_name"];
            $temp2 = explode(".", $_FILES["police_verification_document"]["name"]);
            $police_verification_document = 'police_verification_document' . time() . '.' . end($temp2);
            $data['police_verification_document'] = $police_verification_document;
            move_uploaded_file($tmp_name2, "$uploads_dir2/$police_verification_document");
        }

        if (!empty($_FILES["aadhar_card_b"]["tmp_name"])) {
            $uploads_dir2 = './upload/customer_profiles';
            $tmp_name2 = $_FILES["aadhar_card_b"]["tmp_name"];
            $temp2 = explode(".", $_FILES["aadhar_card_b"]["name"]);
            $driving_license = 'aadhar_card_b' . time() . '.' . end($temp2);
            $data['aadhar_card_b'] = $driving_license;
            move_uploaded_file($tmp_name2, "$uploads_dir2/$driving_license");
        }
        if (!empty($_FILES["aadhar_card_f"]["tmp_name"])) {
            $uploads_dir2 = './upload/customer_profiles';
            $tmp_name2 = $_FILES["aadhar_card_f"]["tmp_name"];
            $temp2 = explode(".", $_FILES["aadhar_card_f"]["name"]);
            $driving_license = 'aadhar_card_f' . time() . '.' . end($temp2);
            $data['aadhar_card_f'] = $driving_license;
            move_uploaded_file($tmp_name2, "$uploads_dir2/$driving_license");
        }

        if (!empty($_FILES["user_image"]["tmp_name"])) {
            $uploads_dir2 = './upload/customer_profiles';
            $tmp_name2 = $_FILES["user_image"]["tmp_name"];
            $temp2 = explode(".", $_FILES["user_image"]["name"]);
            $user_image = 'user_image' . time() . '.' . end($temp2);
            $data['user_image'] = $user_image;
            move_uploaded_file($tmp_name2, "$uploads_dir2/$user_image");
        }

        if (!empty($_FILES["bank_chaque"]["tmp_name"])) {
            $uploads_dir2 = './upload/customer_profiles';
            $tmp_name2 = $_FILES["bank_chaque"]["tmp_name"];
            $temp2 = explode(".", $_FILES["bank_chaque"]["name"]);
            $bank_chaque = 'bank_chaque' . time() . '.' . end($temp2);
            $data['bank_chaque'] = $bank_chaque;
            move_uploaded_file($tmp_name2, "$uploads_dir2/$bank_chaque");
        }

        if (!empty($_FILES["aadhar_card"]["tmp_name"])) {
            $uploads_dir2 = './upload/customer_profiles';
            $tmp_name2 = $_FILES["aadhar_card"]["tmp_name"];
            $temp2 = explode(".", $_FILES["aadhar_card"]["name"]);
            $aadhar_card = 'aadhar_card' . time() . '.' . end($temp2);
            $data['aadhar_card'] = $aadhar_card;
            move_uploaded_file($tmp_name2, "$uploads_dir2/$aadhar_card");
        }

        if (!empty($_FILES["vehicle_insureance"]["tmp_name"])) {
            $uploads_dir2 = './upload/customer_profiles';
            $tmp_name2 = $_FILES["vehicle_insureance"]["tmp_name"];
            $temp2 = explode(".", $_FILES["vehicle_insureance"]["name"]);
            $vehicle_insureance = 'vehicle_insureance' . time() . '.' . end($temp2);
            $data['insurance'] = $vehicle_insureance;
            move_uploaded_file($tmp_name2, "$uploads_dir2/$vehicle_insureance");
        }

        if (!empty($_FILES["vehicle_image"]["tmp_name"])) {
            $uploads_dir2 = './upload/customer_profiles';
            $tmp_name2 = $_FILES["vehicle_image"]["tmp_name"];
            $temp2 = explode(".", $_FILES["vehicle_image"]["name"]);
            $vehical_imege = 'vehicle_image' . time() . '.' . end($temp2);
            $data['vehical_imege'] = $vehical_imege;
            move_uploaded_file($tmp_name2, "$uploads_dir2/$vehical_imege");
        }

        // if (!empty($_FILES["pan_card"]["tmp_name"])) {
        //     $uploads_dir2 = './upload/customer_profiles';
        //     $tmp_name2 = $_FILES["pan_card"]["tmp_name"];
        //     $temp2 = explode(".", $_FILES["pan_card"]["name"]);
        //     $pan_card = 'pan_card' . time() . '.' . end($temp2);
        //     $data['pan_card'] = $pan_card;
        //     move_uploaded_file($tmp_name2, "$uploads_dir2/$pan_card");
        // }

        $taxi = $this->home->driveradd($data);


        $phone = $data['phone'];

        // only a driver that was really added gets the joining bonus
        $drivers_data = ($taxi == 1) ? $this->db->where('phone', $phone)->get('driver_details')->row() : null;
        if ($drivers_data && $drivers_data->joining_inc_bounus == 0) {
            $car_type = $drivers_data->car_type;


            $query_user = $this->db->where('is_active', 1)->where('vehicle_type', (string) $car_type)->get('joining_bonus');
            $setting_data = $query_user->row();

            if (!empty($setting_data)) {
                $days = $setting_data->start_date;
                $driver_date = date("Y-m-d");
                $date_cur_plus = date(
                    "Y-m-d",
                    strtotime($driver_date . " + $days days")
                );

                $amount = $setting_data->amount;
                $trips = $setting_data->trips;

                $inc_add = [
                    "start_date" => $driver_date,
                    "end_date" => $date_cur_plus,
                    "amount" => $amount,
                    "trips" => $trips,
                    "driver_id" => $drivers_data->id,
                    "type" => 1,
                    // "vehicle_type" => "$car_type",
                    "is_active" => "1",
                ];

                $this->db->insert("incentive_add", $inc_add);

                $driver_date = date("Y-m-d");

                $driver_data = [
                    "online_ofline" => "1",
                    "bounus_end_date" => $date_cur_plus,
                    "bounus_amount" => $amount,
                    "joining_inc_bounus" => "1",
                    "incentive_date" => $driver_date,
                ];
                $this->db->where("phone", $phone);
                $this->db->update("driver_details", $driver_data);
            }
        } else if ($drivers_data) {
            $this->db->where('id', $drivers_data->id)->update('driver_details', array('online_ofline' => '1'));
        }

        if ($taxi == 1) {
            $this->session->set_flashdata('message_name', 'Registration Successfully');

            redirect('admin/view_driver');
        } else if ($taxi == 3) {
            $this->session->set_flashdata('message_name1', 'Mobile No. Already Exists');

            redirect('admin/add_driver');
        } else {
            $this->session->set_flashdata('message_name1', 'Server Error');

            redirect('admin/add_driver');
        }
    }
    public function view_driver()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('view-driver-details', array('list' => $this->admin_list->run('drivers')));
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function view_online_driver()
    {
        $this->require_page_access();

        $this->load->view('view-online-driver', array('list' => $this->admin_list->run('online_drivers')));
    }



    // public function view_driver_id_booking()
    // {
    //     //$data=$_POST;
    //     if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
    //         $permission = $this->permission();
    //         if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
    //             $this->load->view('view-booking-by-driverid');
    //         } else {
    //             redirect('admin/not_admin');
    //         }
    //     } else {
    //         redirect('admin/index');
    //     }
    // }

    public function view_driver_id_booking()
    {
        $this->require_page_access();

        $this->load->view('view-booking-by-driverid', array('list' => $this->admin_list->run('bookings', array('driver' => (int) $this->input->get('iddriver')))));
    }

    public function view_user_id_booking()
    {
        $this->require_page_access();

        $this->load->view('view-booking-by-userid', array('list' => $this->admin_list->run('bookings', array('customer' => (int) $this->input->get('iduser')))));
    }

    public function view_driver_status()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->db->query(
                    "UPDATE driver_details SET profile_read_status='1', created_at=created_at WHERE profile_read_status IS NULL OR profile_read_status!='1'"
                );

                $this->load->view('view-driver-details_status', array('list' => $this->admin_list->run('rejected_drivers')));
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function view_earning_driver($id = '', $param = '')
    {

        $new = str_replace('%20', ' ', $param);

        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $today_orders['list'] = $this->home->get_driver_earning_list($id, $new);

                $this->load->view('view-driver-earning-details', $today_orders);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function view_cash_details($id = '', $param = '')
    {

        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $today_orders['list'] = $this->home->get_driver_earning_list($id);

                $this->load->view('view-driver-earning-details', $today_orders);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function view_incentive_details($id = '', $param = '')
    {

        $new = str_replace('%20', ' ', $param);

        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $today_orders['list'] = $this->home->get_incentive_details($id, $new);

                $this->load->view('view-driver-earning-details1', $today_orders);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function view_refral_details($id = '')
    {

        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $today_orders['list'] = $this->home->get_reffral_details($id);

                $this->load->view('view-driver-earning-details2', $today_orders);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }


    // public function view_all_refral_history()
    // {
    //     if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
    //         $permission = $this->permission();

    //         if ($this->session->userdata('role-admin') == 'admin' || $permission == "access") {

    //             $data['list'] = $this->home->get_all_reffral_history();
    //             $data['reffer'] = $this->db
    //                 ->get_where('refferal_setting', ['type' => 'User'])
    //                 ->row();

    //             $this->load->view('user_refferal_list', $data);
    //         } else {
    //             redirect('admin/not_admin');
    //         }
    //     } else {
    //         redirect('admin/index');
    //     }
    // }


    public function view_all_refral_history($type = 'User')
    {
        $this->require_page_access();

        $type = strtolower($type) === 'driver' ? 'Driver' : 'User';
        $this->load->view('user_refferal_list', array(
            'list' => $this->admin_list->run('referrals', array('type' => $type)),
            'reffer' => $this->db->get_where('refferal_setting', array('type' => $type))->row(),
            'type' => $type,
        ));
    }


    public function view_all_driver_refral_history()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();

            if ($this->session->userdata('role-admin') == 'admin' || $permission == "access") {

                $data['list'] = $this->home->get_all_driver_reffral_history();
                $data['reffer'] = $this->db
                    ->get_where('refferal_setting', ['type' => 'Driver'])
                    ->row();

                $this->load->view('driver_refferal_list', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function documents()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('driver-document');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function view_message()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('view_driver');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function update_driver_document()
    {
        $data = $_POST;
        unset($data['Save']);
        if ($data['is_verified'] == 2) {
            $result = $this->db->query("update driver_document set is_verified=2,rejected_reason=? where driver_document_id=?", array($data['rejected_reason'], $data['driver_document_id']));
        } elseif ($data['is_verified'] == 1) {
            $result = $this->db->query("update driver_document set is_verified=1 where driver_document_id=?", array($data['driver_document_id']));
        }
        $driver_verified = array();
        $driver_verified = $this->db->query("select * from driver_document where driver_id=? and is_verified in(0,2) ", array($data['driver_id']))->result_array();
        if (isset($driver_verified) && $driver_verified != null) {
            $this->db->query("update  driver_details set is_verified=0 where id=?", array($data['driver_id']));
        } else {
            $this->db->query("update  driver_details set is_verified=1 where id=?", array($data['driver_id']));
        }
        echo $result;
    }
    public function edit_driver()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('edit-driver');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function update_driver()
    {
        $data = $_POST;
        $id = (int) $this->input->post('id');
        $problem = $this->account_form->error('driver_details', $data, $id);
        if ($problem !== '') {
            $this->session->set_flashdata('message_name1', $problem);
            redirect('admin/edit_driver?iddriver=' . $id);
        }

        // print_r($data);exit;
        // echo $data['value'];exit;

        if (!empty($_FILES["driving_license"]["tmp_name"])) {
            $uploads_dir2 = './upload/customer_profiles';
            $tmp_name2 = $_FILES["driving_license"]["tmp_name"];
            $temp2 = explode(".", $_FILES["driving_license"]["name"]);
            $driving_license = 'driving_license' . time() . '.' . end($temp2);
            $data['driving_licence_photo'] = $driving_license;
            move_uploaded_file($tmp_name2, "$uploads_dir2/$driving_license");
        }

        if (!empty($_FILES["driving_licence_photo_back"]["tmp_name"])) {
            $uploads_dir2 = './upload/customer_profiles';
            $tmp_name2 = $_FILES["driving_licence_photo_back"]["tmp_name"];
            $temp2 = explode(".", $_FILES["driving_licence_photo_back"]["name"]);
            $driving_licence_photo_back = 'driving_licence_photo_back' . time() . '.' . end($temp2);
            $data['driving_licence_photo_back'] = $driving_licence_photo_back;
            move_uploaded_file($tmp_name2, "$uploads_dir2/$driving_licence_photo_back");
        }

        if (!empty($_FILES["police_verification_document"]["tmp_name"])) {
            $uploads_dir2 = './upload/customer_profiles';
            $tmp_name2 = $_FILES["police_verification_document"]["tmp_name"];
            $temp2 = explode(".", $_FILES["police_verification_document"]["name"]);
            $police_verification_document = 'police_verification_document' . time() . '.' . end($temp2);
            $data['police_verification_document'] = $police_verification_document;
            move_uploaded_file($tmp_name2, "$uploads_dir2/$police_verification_document");
        }

        if (!empty($_FILES["user_image"]["tmp_name"])) {
            $uploads_dir2 = './upload/customer_profiles';
            $tmp_name2 = $_FILES["user_image"]["tmp_name"];
            $temp2 = explode(".", $_FILES["user_image"]["name"]);
            $user_image = 'user_image' . time() . '.' . end($temp2);
            $data['user_image'] = $user_image;
            move_uploaded_file($tmp_name2, "$uploads_dir2/$user_image");
        }

        if (!empty($_FILES["insurance"]["tmp_name"])) {
            $uploads_dir2 = './upload/customer_profiles';
            $tmp_name2 = $_FILES["insurance"]["tmp_name"];
            $temp2 = explode(".", $_FILES["insurance"]["name"]);
            $insurance = 'insurance' . time() . '.' . end($temp2);
            $data['insurance'] = $insurance;
            move_uploaded_file($tmp_name2, "$uploads_dir2/$insurance");
        }

        if (!empty($_FILES["aadhar_card_f"]["tmp_name"])) {
            $uploads_dir2 = './upload/customer_profiles';
            $tmp_name2 = $_FILES["aadhar_card_f"]["tmp_name"];
            $temp2 = explode(".", $_FILES["aadhar_card_f"]["name"]);
            $aadhar_card = 'aadhar_card_f' . time() . '.' . end($temp2);
            // $data['aadhar_card'] = $aadhar_card;
            $data['aadhar_card_f'] = $aadhar_card;
            move_uploaded_file($tmp_name2, "$uploads_dir2/$aadhar_card");
        }
        if (!empty($_FILES["aadhar_card_b"]["tmp_name"])) {
            $uploads_dir2 = './upload/customer_profiles';
            $tmp_name2 = $_FILES["aadhar_card_b"]["tmp_name"];
            $temp2 = explode(".", $_FILES["aadhar_card_b"]["name"]);
            $aadhar_card = 'aadhar_card_b' . time() . '.' . end($temp2);
            // $data['aadhar_card'] = $aadhar_card;
            $data['aadhar_card_b'] = $aadhar_card;
            move_uploaded_file($tmp_name2, "$uploads_dir2/$aadhar_card");
        }

        if (!empty($_FILES["vehical_imege"]["tmp_name"])) {
            $uploads_dir2 = './upload/customer_profiles';
            $tmp_name2 = $_FILES["vehical_imege"]["tmp_name"];
            $temp2 = explode(".", $_FILES["vehical_imege"]["name"]);
            $vehical_imege = 'vehical_imege' . time() . '.' . end($temp2);
            $data['vehical_imege'] = $vehical_imege;
            move_uploaded_file($tmp_name2, "$uploads_dir2/$vehical_imege");
        }

        if (!empty($_FILES["pan_card"]["tmp_name"])) {
            $uploads_dir2 = './upload/customer_profiles';
            $tmp_name2 = $_FILES["pan_card"]["tmp_name"];
            $temp2 = explode(".", $_FILES["pan_card"]["name"]);
            $pan_card = 'pan_card' . time() . '.' . end($temp2);
            $data['pan_card'] = $pan_card;
            move_uploaded_file($tmp_name2, "$uploads_dir2/$pan_card");
        }

        if (!empty($_FILES["bank_chaque"]["tmp_name"])) {
            $uploads_dir2 = './upload/customer_profiles';
            $tmp_name2 = $_FILES["bank_chaque"]["tmp_name"];
            $temp2 = explode(".", $_FILES["bank_chaque"]["name"]);
            $bank_chaque = 'bank_chaque' . time() . '.' . end($temp2);
            $data['bank_chaque'] = $bank_chaque;
            move_uploaded_file($tmp_name2, "$uploads_dir2/$bank_chaque");
        }

        unset($data['Save']);

        $taxi = $this->home->updatedriver($data);
        if ($taxi == 1) {
            $this->session->set_flashdata('message_name', 'Driver Profile Update Successfully');

            redirect('admin/view_driver');
        } else if ($taxi == 0) {
            $this->session->set_flashdata('message_name1', 'Server Error');

            redirect('admin/edit_driver?iddriver=' . $_POST['id']);
        }
    }
    public function delete_driver()
    {
        $data = $_POST;
        $id = $this->uri->segment(3);
        //print_r($data);exit;
        //echo $data['value'];exit;
        $user = $this->home->deletedriver($data, $id);
        // print_r($res);
        // $this->session->set_flashdata('item', array(
        //     'message' => 'Deleted Successfully',
        //     'class' => 'error'
        // ));
        if ($user == 1) {
            $this->session->set_flashdata('message_name', 'Deleted Successfully');
        } else {
            $this->session->set_flashdata('message_name1', $user == 2 ? 'Not deleted: this driver has rides or wallet entries. Block the driver instead.' : 'Not deleted. Please try again.');
        }
        redirect('admin/view_driver');

        // echo $user;
    }
    public function delete_inc()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $user = $this->home->deleteinc($data);
        // print_r($res);
        // echo $user;
        // $this->session->set_flashdata('item', array(
        //     'message' => 'Deleted Successfully',
        //     'class' => 'error'
        // ));
        $this->session->set_flashdata('message_name', 'Deleted Successfully');
        // redirect('admin/incent_list');
        redirect('admin/incent_list');
    }
    public function delete_inc_joi()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $user = $this->home->delete_inc_joi($data);
        // print_r($res);
        echo $user;
    }
    public function delete_car_model()
    {
        $data = $_POST;
        $id = $this->uri->segment(3);
        //print_r($data);die;
        // Rides keep pointing to their vehicle; "Inactive" takes it out of use
        $rides = $this->db->where('vehicle_id', (int) $id)->count_all_results('bookingdetails');
        if ($rides > 0) {
            $this->session->set_flashdata('message_name1', 'This vehicle is used by ' . $rides . ' booking' . ($rides == 1 ? '' : 's') . ', so it was not deleted. Set it to Inactive instead.');
            redirect('admin/cab_model');
        }
        $user = $this->db->delete('car_model', array('id' => $id));

        $this->session->set_flashdata('item', array(
            'message' => 'Deleted Successfully',
            'class' => 'error',
        ));
        $this->session->set_flashdata('message_name', 'Deleted Successfully');
        redirect('admin/cab_model');

        // echo $user;
    }
    public function add_settings()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('add-settings', array(
                    'error' => '',
                ));
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function upload()
    {
        $data = $_POST;



        if ($_FILES['logo']['name']) {

            $config = $this->set_upload_options();
            //load the upload library
            $this->load->library('upload');

            $this->upload->overwrite = true;
            $this->upload->initialize($config);
            echo "<pre>";

            $imgInfo = getimagesize($_FILES["logo"]["tmp_name"]);

            $extension = image_type_to_extension($imgInfo[2]);
            if ($extension != '.png') {
                $this->session->set_flashdata('item', array(
                    'message' => 'select only png image types',
                    'class' => 'error',
                ));

                $d = $this->session->flashdata('item');

                redirect('admin/add_settings');
            } else {

                if (!$this->upload->do_upload('logo')) {

                    $this->session->set_flashdata('item', array(
                        'message' => $this->upload->display_errors('logo'),
                        'class' => 'error',
                    ));

                    $d = $this->session->flashdata('item');

                    redirect('admin/add_settings');
                } else {

                    //print_r($_FILES["logo"]); die();
                    $data2 = array(
                        'upload_data' => $this->upload->data('logo'),
                    );

                    $data['logo'] = $config['upload_path'] . "/logo.png";
                    //echo $data['logo']; die();
                }
            }
        }
        if ($_FILES['favicon']['name']) {
            $config = $this->set_upload_favicon();
            //load the upload library
            $this->load->library('upload');
            $this->upload->initialize($config);

            if (!$this->upload->do_upload('favicon')) {
                $this->session->set_flashdata('item', array(
                    'message' => $this->upload->display_errors('favicon'),
                    'class' => 'error',
                ));

                $d = $this->session->flashdata('item');

                redirect('admin/add_settings');
            } else {
                $this->upload->overwrite = true;
                $data1 = array(
                    'upload_datas' => $this->upload->data('favicon'),
                );

                $data['favicon'] = $config['upload_path'] . "/" . $data1['upload_datas']['file_name'];
            }
        }
        if (!$this->session->flashdata('item')) {
            $taxi = $this->home->settings($data);
        } else {

            $d = $this->session->flashdata('item');
            redirect('admin/add_settings');
        }
    }


    public function upload_trip_type()
    {
        $data = $this->input->post();
        $id = isset($data['id']) ? $data['id'] : null;

        if (!empty($_FILES['image']['name'])) {
            $config = $this->set_upload_options();
            $config['file_name'] = 'trip_' . time();
            $this->load->library('upload', $config);
            $this->upload->initialize($config);

            $imgInfo = getimagesize($_FILES["image"]["tmp_name"]);
            $extension = image_type_to_extension($imgInfo[2]);
            if ($extension !== '.png') {
                $this->session->set_flashdata('item', [
                    'message' => 'Please select only PNG image types.',
                    'class'   => 'error',
                ]);
                redirect('admin/add_trip_type');
            }

            // Attempt upload
            if (!$this->upload->do_upload('image')) {
                $this->session->set_flashdata('item', [
                    'message' => $this->upload->display_errors('', ''),
                    'class'   => 'error',
                ]);
                redirect('admin/add_trip_type');
            } else {
                $upload_data = $this->upload->data();
                $data['image'] = 'upload/' . $upload_data['file_name'];
            }
        } else if (!$id) {
            $this->session->set_flashdata('item', [
                'message' => 'Image is required.',
                'class'   => 'error',
            ]);
            redirect('admin/add_trip_type');
        }

        if (!$this->session->flashdata('item')) {
            $this->home->trip_type($data);
        } else {
            redirect('admin/add_trip_type');
        }
    }


    public function edit_trip_type($id)
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {


                $trip_type =  $this->db->where('id', $id)->get('trip_types')->row();


                if ($trip_type) {
                    $data['trip_type'] = $trip_type;
                    $this->load->view('trip-type_edit', $data);
                } else {
                    $this->session->set_flashdata('item', array(
                        'message' => 'Trip type not found',
                        'class'   => 'error'
                    ));
                    redirect('admin/add_trip_type');
                }
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }




    public function add_trip_type()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('trip-type', array(
                    'error' => '',
                    'row'   => null,
                    'list'  => $this->admin_list->run('trip_types')
                ));
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }


    public function set_upload_options()
    {
        $config['file_name'] = 'logo';
        $config['upload_path'] = 'upload';
        $config['allowed_types'] = 'png';

        $config['maintain_ratio'] = true;

        $config['overwrite'] = 'TRUE';
        return $config;
    }
    public function set_upload_favicon()
    {
        $config['file_name'] = 'favicon';
        $config['upload_path'] = 'upload';
        $config['allowed_types'] = '*';

        $config['maintain_ratio'] = true;

        $config['overwrite'] = 'TRUE';
        return $config;
    }
    public function userdashboard()
    {

        $this->load->view('dashboard1');
    }

    /**
     * Open SOS alerts and support chats whose last message is not from the admin team. Only reads, never changes anything.
     * null for roles which cannot open these two pages (page 49, the same condition as in the menu).
     */
    private function open_support_counts()
    {
        if ($this->session->userdata('role-admin') != 'admin' && !in_array('49', explode(',', (string) $this->session->userdata('permission')))) {
            return array('open_sos' => null, 'unanswered_chats' => null);
        }

        // the same chats as in the list of Chat support with the filter "Unanswered"
        $support = $this->config->item('support', 'admin_lists');
        $chats = $this->db->query('SELECT COUNT(*) AS c FROM ' . $support['from'] . ' WHERE ' . $support['where'] . ' AND ' . $support['filters']['answer']['options']['open'][1])->row()->c;

        return array(
            'open_sos' => (int) $this->db->where('status', 'triggered')->count_all_results('sos_alerts'),
            'unanswered_chats' => (int) $chats,
        );
    }

    /**
     * The figures of the dashboard. The filters (booking date and city) change everything about bookings and money;
     * the number of accounts, the online drivers, the open SOS alerts and chats and "today" are always the current ones.
     */
    private function build_dashboard_payload()
    {
        $today = date('Y-m-d');
        $filter = array('from' => '', 'to' => '', 'city' => '');
        $filter_error = '';
        foreach (array('from', 'to') as $name) {
            $value = trim((string) $this->input->get($name));
            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                $filter[$name] = $value;
            } elseif ($value !== '') {
                $filter_error = 'The date is not valid and was not used.';
            }
        }
        if ($filter['from'] !== '' && $filter['to'] !== '' && $filter['from'] > $filter['to']) {
            $filter['from'] = $filter['to'] = '';
            $filter_error = 'The "from" date is after the "to" date. The dates were not used.';
        }
        $cities = array();
        foreach ($this->db->query("SELECT LOWER(TRIM(city_name)) AS id, MAX(TRIM(city_name)) AS label FROM bookingdetails WHERE TRIM(city_name) <> '' GROUP BY LOWER(TRIM(city_name)) ORDER BY label")->result_array() as $row) {
            $cities[$row['id']] = $row['label'];
        }
        $city = strtolower(trim((string) $this->input->get('city')));
        if ($city !== '' && isset($cities[$city])) {
            $filter['city'] = $city;
        } elseif ($city !== '') {
            $filter_error = 'This city has no bookings. The city was not used.';
        }

        $states = booking_state_totals($this->db, $filter['from'], $filter['to'], $filter['city']);
        $today_states = booking_state_totals($this->db, $today, $today, $filter['city']);

        $where = array(booking_state_sql('b') . " = 'completed'");
        $binds = array();
        if ($filter['city'] !== '') {
            $where[] = 'LOWER(TRIM(b.city_name)) = ?';
            $binds[] = $filter['city'];
        }
        // the last 7 days, or the days of the filter (at most the last 60 of them)
        $chart_to = $filter['to'] !== '' ? $filter['to'] : $today;
        $chart_from = date('Y-m-d', strtotime($chart_to . ' -6 days'));
        if ($filter['from'] !== '') {
            $chart_from = max($filter['from'], date('Y-m-d', strtotime($chart_to . ' -59 days')));
        }
        $per_day = array();
        $rows = $this->db->query('SELECT b.created_date AS day, SUM(b.admin_commision) AS total FROM bookingdetails b WHERE ' . implode(' AND ', $where)
            . ' AND b.created_date >= ? AND b.created_date <= ? GROUP BY b.created_date', array_merge($binds, array($chart_from, $chart_to)))->result_array();
        foreach ($rows as $row) {
            $per_day[$row['day']] = (float) $row['total'];
        }
        $earnings_chart = array();
        for ($day = $chart_from; $day <= $chart_to; $day = date('Y-m-d', strtotime($day . ' +1 day'))) {
            $earnings_chart[] = array('date' => date('d M', strtotime($day)), 'amount' => round(isset($per_day[$day]) ? $per_day[$day] : 0, 2));
        }

        $where = array('1 = 1');
        $binds = array();
        foreach (array('from' => 'b.created_date >= ?', 'to' => 'b.created_date <= ?', 'city' => 'LOWER(TRIM(b.city_name)) = ?') as $name => $sql) {
            if ($filter[$name] !== '') {
                $where[] = $sql;
                $binds[] = $filter[$name];
            }
        }
        $booking_types = $this->db->query("SELECT COALESCE(t.type, 'Not set') AS booking_type, COUNT(*) AS count FROM bookingdetails b LEFT JOIN trip_types t ON t.id = b.trip_id
            WHERE " . implode(' AND ', $where) . ' GROUP BY t.id, t.type ORDER BY count DESC', $binds)->result_array();
        foreach ($booking_types as &$type) {
            $type['booking_type'] = trim(preg_replace('/\s+/', ' ', $type['booking_type']));
        }
        unset($type);

        $online_drivers = (int) $this->db->query('SELECT COUNT(*) AS c FROM driver_details WHERE online_ofline = 1 AND (reject IS NULL OR reject <> 1)')->row()->c;

        $live_drivers = $this->db->query("
            SELECT dd.id as driver_id, dd.user_name, dd.phone, dd.latitude, dd.longitude,
                   COALESCE(dl.last_location_update, dd.created_at, '-') as last_location_update
            FROM driver_details dd
            LEFT JOIN driver_login dl ON dl.driver_details_id = dd.id
            WHERE dd.online_ofline = 1 AND (dd.reject IS NULL OR dd.reject <> 1)
            ORDER BY dd.id DESC
        ")->result_array();

        return array(
            'filter' => $filter,
            'filter_error' => $filter_error,
            'cities' => $cities,
            'total_users' => (int) $this->db->count_all('userdetails'),
            'total_drivers' => (int) $this->db->count_all('driver_details'),
            'total_bookings' => array_sum(array_column($states, 'bookings')),
            'active_bookings' => $states['ongoing']['bookings'],
            'total_earnings' => $states['completed']['commission'],
            'today_earnings' => $today_states['completed']['commission'],
            'review_earnings' => $states['disputed']['commission'],
            'pending_payments' => (int) $this->db->where('status', 0)->count_all_results('send_widraw'),
            'online_drivers' => $online_drivers,
            'booking_status' => array(
                'pending' => $states['pending']['bookings'],
                'ongoing' => $states['ongoing']['bookings'],
                'completed' => $states['completed']['bookings'],
                'cancelled' => $states['cancelled']['bookings'],
                'disputed' => $states['disputed']['bookings'],
            ),
            'earnings_chart' => $earnings_chart,
            'booking_types' => $booking_types,
            'live_drivers' => $live_drivers,
        ) + $this->open_support_counts();
    }

    public function get_dashboard_data()
    {
        if (!$this->session->userdata('username-admin') && !$this->input->cookie('username-admin', false)) {
            $this->output->set_status_header(401);
            $this->output->set_content_type('application/json')->set_output(json_encode(array('error' => 'Unauthorized')));
            return;
        }

        $this->output->set_content_type('application/json')->set_output(json_encode($this->build_dashboard_payload()));
    }

    public function dashboard()
    {
        // The ride reminders are sent by the command api/index.php ride_reminders run
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($this->session->userdata('role-admin') == 'subadmin') || ($this->session->userdata('role-admin') == 'driver') || ($permission == "access")) {

                $data = $this->build_dashboard_payload();
                $this->load->view('dashbord', $data);
            } else {
                redirect('admin/userdashboard');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function insert_role()
    {
        $data = $_POST;
        //echo $data['value'];exit;
        $role = $this->home->roleadd($data);
        // print_r($res);
        echo $role;
    }

    public function role_delete()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $delete = $this->home->deleterole($data);
        // print_r($res);
        echo $delete;
    }

    public function update_role()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $role = $this->home->updaterole($data);
        // print_r($res);
        echo $role;
    }

    // public function update_privacy_policy()
    // {
    //     $data['key'] = $_POST['key'];
    //     $data['value'] = $_POST['description'];

    //     $role = $this->home->update_policy($data);
    //     $this->session->set_flashdata('message_true', 'Update Successfully.');
    //     redirect('admin/edit_privacy_policy?idp=' . $role);
    // }

    public function update_privacy_policy()
{
    if ($this->input->post('privacy_policy') === false || $this->input->post('driver_privacy_policy') === false) {
        redirect('admin/edit_privacy_policy');
    }

    // Customer Privacy Policy
    $data1['key'] = 'privacy-policy';
    $data1['value'] = $this->input->post('privacy_policy');

    $this->home->update_policy($data1);

    // Driver Privacy Policy
    $data2['key'] = 'driver-privacy-policy';
    $data2['value'] = $this->input->post('driver_privacy_policy');

    $this->home->update_policy($data2);

    $this->session->set_flashdata('message_true', 'Policies Updated Successfully.');
    redirect('admin/edit_privacy_policy');
}
    public function add_role()
    {
        $data = $_POST;
        // print_r($data);exit;
        //echo $data['value'];exit;
        $role = $this->home->addrole($data);
        // print_r($res);
        echo $role;
    }
    public function not_admin()
    {
        // Also the page for every unknown address: visitors without a login do not get the menu of the panel
        if (!$this->session->userdata('username-admin')) {
            show_404('', false);
        }
        $this->output->set_status_header(strtolower((string) $this->uri->segment(2)) == 'not_admin' ? 403 : 404);
        $this->load->view('admin-404');
    }
    public function role_management()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('role-management');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function apprve_disapprove_sta()
    {

        // print_r($_POST);die;
        // $status=$_POST['status'];
        $ids = (int) $this->input->get_post('driver_id');
        $data = $this->db->query("UPDATE driver_details SET profile_status='1' WHERE id = " . $ids);

        if ($data) {

            $sql_driver = "Select * from driver_details where id=$ids";
            $query_driver = $this->db->query($sql_driver);
            $driver_data = $query_driver->row();

            $user_name = $driver_data->user_name;
            $phone = $driver_data->phone;

            $user_name = $driver_data->user_name;
            $phone = $driver_data->phone;
            $fcm_ids = $driver_data->device_id;

            $msg = "Hello $user_name ! Your Profile Approved";
            $fcmMsg = array(
                'title' => $msg,
                'body' => $msg,

                'android' => array(
                    'channelId' => 'high_importance_channel',

                ),
            );
            $this->send_notification_new($fcmMsg, $fcm_ids, $driver_data);

            $returnData = array('isSuccess' => true);
        } else {

            $returnData = array('isSuccess' => false);
        }

        echo json_encode($returnData, JSON_HEX_TAG);
    }

    public function permission()
    {
        //$data=$_POST;
        $permission = "";

        if (($this->session->userdata('permission'))) {
            $ff = $this->router->fetch_method();
            $pm = $this->db->query("SELECT * FROM  pages WHERE pages='$ff'");

            if ($pm->num_rows == 1) {
                $upm = $pm->row('p_id');
                $id = explode(',', $this->session->userdata('permission'));
                if (in_array($upm, $id)) {
                    $permission = "access";
                } else {
                    $permission = "failed";
                    //redirect('admin/not_admin');
                }
            } else {
                $permission = "failed";
            }
        }
        return $permission;
    }

    public function backened_user()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('backend-user-lists');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function delete_backend()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $user = $this->home->delete_backend_user($data);
        // print_r($res);
        echo $user;
    }
    public function edit_bakend_user()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('backend-edit-userdetails');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function add_backend_user()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('backend-add-userdetails');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function insert_backend_user()
    {
        $data = $_POST;
        //echo $data['value'];exit;
        $res = $this->home->user_backend_insert($data);
        // print_r($res);
        echo $res;
    }
    public function update_backend_user()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        unset($data['Save']);
        $user = $this->home->edit_backend_user($data);
        // print_r($res);
        echo $user;
    }
    public function view_airmanage()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('airport-details');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function view_package()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('package-details');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function edit_air_manage()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('edit-air-manage');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function edit_package()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('edit-package');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function delete_air_manage()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $user = $this->home->delete_air($data);
        // print_r($res);
        echo $user;
    }
    public function delete_package()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $user = $this->home->delete_package($data);
        // print_r($res);
        echo $user;
    }
    public function add_airmanage()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('add-airmanage');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function add_package()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('add-package');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function update_airmanage()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        unset($data['Save']);
        $pt = $this->home->airmanage_update($data);
        // print_r($res);
        echo $pt;
    }
    public function update_package()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        unset($data['Save']);
        $pt = $this->home->package_update($data);
        // print_r($res);
        echo $pt;
    }
    public function places_add()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('add-places');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function insert_places()
    {
        $data = $_POST;
        //echo $data['value'];exit;
        unset($data['Save']);
        $res = $this->home->places_insert($data);
        // print_r($res);
        echo $res;
    }
    public function view_places()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('view-places');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function view_incetive_eligible()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('view-eligilbe_list');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function view_incetive_eligible_joi()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('view-eligilbe_list_joi');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function view_incetive_pending()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('view-pending_list');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function view_incetive_pending_joi()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('view-pending-list-join');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function delete_places()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $user = $this->home->deleteplaces($data);
        // print_r($res);
        echo $user;
    }
    public function update_places()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        unset($data['Save']);
        $role = $this->home->updateplace($data);
        // print_r($res);
        echo $role;
    }

    public function update_places1()
    {
        $data = $_POST;
        print_r($data);
        exit;
        //echo $data['value'];exit;
        unset($data['Save']);
        $role = $this->home->updateplace($data);
        // print_r($res);
        echo $role;
    }

    public function update_rule()
    {

        $data = $_POST;
        // print_r($data);exit;
        //echo $data['value'];exit;
        unset($data['Save']);
        $role = $this->home->updaterule($data);
        // print_r($res);

        if ($role) {
            $this->session->set_flashdata('message_true', 'Update Successfully');

            redirect('admin/edit_rules?idp=' . $_POST['id']);
        } else {
            $this->session->set_flashdata('message_false', 'Server Error');

            redirect('admin/edit_rules?idp=' . $_POST['id']);
        }
    }

    public function update_policy()
    {

        $data = $_POST;
        // print_r($data);exit;
        //echo $data['value'];exit;
        unset($data['Save']);
        $role = $this->home->update_policy($data);
        // print_r($res);

        if ($role) {
            $this->session->set_flashdata('message_true', 'Update Successfully');

            redirect('admin/edit_privacy_policy?idp=' . $_POST['id']);
        } else {
            $this->session->set_flashdata('message_false', 'Server Error');

            redirect('admin/edit_privacy_policy?idp=' . $_POST['id']);
        }
    }

    public function update_terms()
    {

        $data = $_POST;

        unset($data['Save']);
        $role = $this->home->update_terms($data);

        if ($role) {
            $this->session->set_flashdata('message_true', 'Update Successfully');

            redirect('admin/edit_term_condition?idp=' . $_POST['key']);
        } else {
            $this->session->set_flashdata('message_false', 'Server Error');

            redirect('admin/edit_term_condition?idp=' . $_POST['key']);
        }
    }

    public function update_license()
    {

        $data = $_POST;
        // print_r($data);exit;
        //echo $data['value'];exit;
        unset($data['Save']);
        $role = $this->home->update_license($data);
        // print_r($res);

        if ($role) {
            $this->session->set_flashdata('message_true', 'Update Successfully');

            redirect('admin/software_license?idp=' . $_POST['id']);
        } else {
            $this->session->set_flashdata('message_false', 'Server Error');

            redirect('admin/software_license?idp=' . $_POST['id']);
        }
    }

    public function edit_places()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('edit-places');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function add_reason()
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('add-reason');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function edit_rules()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('edit-rule');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function edit_privacy_policy()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('edit_privacy_policy');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function terms_and_conditions()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('terms_and_conditions');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    // public function edit_terms_and_conditions()
    // {
    //     $data['key'] = $_POST['key'];
    //     $data['value'] = $_POST['description'];

    //     $role = $this->home->update_terms_and_conditions($data);

    //     $this->session->set_flashdata('message_true', 'Update Successfully.');
    //     redirect('admin/terms_and_conditions?idp=' . $role);
    // }

    public function edit_terms_and_conditions()
{
    if ($this->input->post('customer_terms') === false || $this->input->post('driver_terms') === false) {
        redirect('admin/terms_and_conditions');
    }

    // Customer Terms
    $data1['key'] = 'terms-nd-conditions';
    $data1['value'] = $this->input->post('customer_terms');

    $this->home->update_terms_and_conditions($data1);

    // Driver Terms
    $data2['key'] = 'driver-terms-nd-conditions';
    $data2['value'] = $this->input->post('driver_terms');

    $this->home->update_terms_and_conditions($data2);

    $this->session->set_flashdata('message_true', 'Terms Updated Successfully.');
    redirect('admin/terms_and_conditions');
}

    public function edit_term_condition()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('edit_terms');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function software_license()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('software_license.php');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function auto_places()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('auto-places');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function insert_airmanag()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $role = $this->home->insertairport($data);
        // print_r($res);
        echo $role;
    }
    public function insert_package()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $role = $this->home->insertpackage($data);
        // print_r($res);
        echo $role;
    }
    public function searchs_p()
    {

        $this->load->view('spoint');
    }
    public function bookingstatus()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $status = $this->home->status_update($data);

        echo $status;
    }
    public function pointdriver()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('admin-point-driver');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function airportdriver()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('admin-airport-driver');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function hourlydriver()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('admin-hourly-driver');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function outdriver()
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('admin-out-driver');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function addpoint($id = "")
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('admin-add-point');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function add_taxi()
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('add-taxi');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function fair_hourly_based()
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('fair_hourly_based');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function city_to_city()
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $data['city'] = $this->home->get_cities();

                $this->load->view('city_to_city', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function admin_book()
    {
        $data = $_POST;

        $status = $this->home->book_admin($data);

        echo $status;
    }
    public function upload1()
    {
        $data = $_POST;
        $delete = $this->home->insta($data);
    }
    public function addair()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('admin-add-air');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function addhourly()
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('admin-add-hourly');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function addout()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('admin-add-out');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function view_page()
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('admin-view-static');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function view_language()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('view-language');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function edit_language()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('edit-language');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function update_language_set()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $pt = $this->home->languagesetupdate($data);
        // print_r($res);
        echo $pt;
    }

    public function add_language()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('add-language');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function insert_language()
    {
        $data = $_POST;

        $role = $this->home->insertlanguage($data);

        echo $role;
    }
    public function upload_blog()
    {
        $data = $_POST;

        $role = $this->home->blog_upload($data);

        echo $role;
    }

    public function add_select_language()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('add-select-language');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function insert_addnew_languages()
    {
        $data = $_POST;
        //echo $data['value'];exit;
        $taxi = $this->home->languagesadd($data);
        // print_r($res);
        echo $taxi;
    }

    public function languages_delete()
    {
        $data = $_POST;

        $user = $this->home->delete_langauge($data);

        echo $user;
    }
    public function add_page()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('admin-add-static');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function add_banner()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('admin-add-banner');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function set_upload_baner()
    {
        $config['file_name'] = 'banner-inner';
        $config['upload_path'] = 'assets/images/images';
        $config['allowed_types'] = 'png';

        $config['maintain_ratio'] = true;

        $config['overwrite'] = 'TRUE';
        return $config;
    }
    public function set_upload_car()
    {
        $config['file_name'] = 'car';
        $config['upload_path'] = 'assets/images/images';
        $config['allowed_types'] = 'png';

        $config['maintain_ratio'] = true;

        $config['overwrite'] = 'TRUE';
        return $config;
    }
    public function banner()
    {
        $data = $_POST;

        if (isset($_FILES['blog_content']['name'])) {

            $config = $this->set_upload_baner();
            $this->load->library('upload');
            $this->upload->initialize($config);

            $imgInfo = getimagesize($_FILES["blog_content"]["tmp_name"]);
            $extension = image_type_to_extension($imgInfo[2]);
            if ($extension != '.png') {
                $this->session->set_flashdata('item', array(
                    'message' => 'select only png image types',
                    'class' => 'error',
                ));

                $d = $this->session->flashdata('item');

                redirect('admin/add_banner');
            } else if (($imgInfo[0] != 361) && ($imgInfo[1] != 403)) {
                $this->session->set_flashdata('item', array(
                    'message' => 'select images of 361/403 size(baner1)',
                    'class' => 'error',
                ));

                $d = $this->session->flashdata('item');

                redirect('admin/add_banner');
            } else {
                if (!$this->upload->do_upload('blog_content')) {

                    $this->session->set_flashdata('item', array(
                        'message' => $this->upload->display_errors('blog_content'),
                        'class' => 'error',
                    ));

                    $d = $this->session->flashdata('item');

                    redirect('admin/add_banner');
                } else {
                    $data2 = array(
                        'upload_data' => $this->upload->data('blog_content'),
                    );

                    echo $data['blog_content'] = $config['upload_path'] . "/banner-inner.png";
                }
            }
        }
        if (isset($_FILES['baner_car']['name'])) {
            $config = $this->set_upload_car();

            $this->load->library('upload');

            $this->upload->initialize($config);
            $imgInfo = getimagesize($_FILES["baner_car"]["tmp_name"]);
            $extension = image_type_to_extension($imgInfo[2]);
            if ($extension != '.png') {
                $this->session->set_flashdata('item', array(
                    'message' => 'select only png image types',
                    'class' => 'error',
                ));

                $d = $this->session->flashdata('item');

                redirect('admin/add_banner');
            } else if (($imgInfo[0] != 466) && ($imgInfo[1] != 264)) {
                $this->session->set_flashdata('item', array(
                    'message' => 'select images of 466/264 size(banercar)',
                    'class' => 'error',
                ));

                $d = $this->session->flashdata('item');

                redirect('admin/add_banner');
            } else {
                if (!$this->upload->do_upload('baner_car')) {

                    $this->session->set_flashdata('item', array(
                        'message' => $this->upload->display_errors('favicon'),
                        'class' => 'error',
                    ));

                    $d = $this->session->flashdata('item');

                    redirect('admin/add_banner');
                } else {
                    $this->upload->overwrite = true;
                    $data1 = array(
                        'upload_datas' => $this->upload->data('baner_car'),
                    );
                    echo $data['baner_car'] = $config['upload_path'] . "/car.png";
                }
            }
        }
        if (!$this->session->flashdata('item')) {

            $taxi = $this->home->baners($data);
        } else {

            $d = $this->session->flashdata('item');
            redirect('admin/add_banner');
        }
    }
    public function add_pages()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('add-pages');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function insert_page()
    {
        $data = $_POST;

        $role = $this->home->page_insert($data);

        echo $role;
    }
    public function view_pages()
    {
        $this->load->view('view-pages');
    }
    public function delete_pages()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $user = $this->home->deletepages($data);
        // print_r($res);
        echo $user;
    }
    public function edit_pages()
    {
        $this->load->view('edit-pages');
    }
    public function update_pages()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $user = $this->home->pages_updates($data);
        // print_r($res);
        echo $user;
    }
    public function wallet_list()
    {

        $this->load->view('wallet_lists');
    }
    public function select_driver()
    {
        $data = $_POST;

        $paypal = $this->home->driver_assign_auto($data);

        echo $paypal;
    }
    public function callback_list()
    {

        $this->load->view('callback_lists');
    }
    public function approval_driver()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $user = $this->home->driver_approvel($data);
        // print_r($res);
        echo $user;
    }
    public function callback_delete()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $user = $this->home->delete_callback($data);
        // print_r($res);
        echo $user;
    }
    public function rating()
    {
        $data = $_POST;
        $user = $this->home->rate_driver($data);
        if ($user == true) {
            $this->load->view('rating');
        }
    }

    /* Language change code for mobile apps Edited <<*/

    public function languageChageForDriverApp()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                //$this->load->helper('language_helper');
                $this->db->select('language_name');
                $query = $this->db->get('app_languages');
                $allLanguages = $query->result_array();

                if (isset($allLanguages[0]['language_name'])) {
                    $currentlanguage = $allLanguages[0]['language_name'];
                }

                $viewData['allLanguages'] = $allLanguages;
                //$viewData['languageMeta']=$languageMeta;

                $this->load->view('view-appLanguage', $viewData);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function showStoredLanguage()
    {
        $request = $this->input->post();
        $currentlanguage = $request['fetchLanguage'];

        $app = $request['app'];
        if ($app == 'user') {
            $table = 'user_app_language';
        } else {
            $table = 'app_languages';
        }

        $this->db->select('language_meta');
        $this->db->where('language_name', $currentlanguage);
        $query = $this->db->get($table);
        $languageMeta = $query->row();
        $languageMeta = json_decode($languageMeta->language_meta, true);
        //var_dump($languageMeta);
        print json_encode($languageMeta);
    }

    public function saveNewLanguage()
    {
        $request = $this->input->post();
        $newLanguage = $request['newLanguage'];
        // $this->load->helper('language_helper');
        // $getArray=getLanguageForDriverApp();
        // $getArray=json_encode($getArray);
        $app = $request['app'];
        if ($app == 'user') {
            $table = 'user_app_language';
        } else {
            $table = 'app_languages';
        }

        $this->db->select("count(*) as count");
        $this->db->where("language_name", $newLanguage);
        $this->db->from($table);
        $count = $this->db->get()->row();
        if ($count->count > 0) {
            $this->db->where("language_name", language_name);
            $result = $this->db->update('language_name', $newLanguage);
        } else {
            $ins = array(
                'language_name' => $newLanguage,
                'language_meta' => '',
                'status' => '0',
            );
            $result = $this->db->insert($table, $ins);
        }
        if ($result) {
            echo 1;
        } else {
            echo 0;
        }
    }

    public function saveDriverApplang()
    {
        ob_start();
        $request = $this->input->post();

        $hidden_lang = $request['hidden_lang'];
        $languageMeta = json_encode($request);

        $data = array(
            'language_meta' => $languageMeta,
        );
        $this->db->where('language_name', $hidden_lang);
        $result = $this->db->update('app_languages', $data);
        redirect(base_url() . 'admin/languageChageForDriverApp');
    }

    public function deleteAppLanguage()
    {
        $request = $this->input->post();
        $id = $request['id'];
        $this->db->where('id', $id);
        $del = $this->db->delete('app_languages');
        if ($del) {
            echo 1;
        } else {
            echo 0;
        }
    }

    //////////////////////////////////////////////////////////////////////////////////////////////////////////

    public function languageChageForUserApp()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                //$this->load->helper('language_helper');
                $this->db->select('language_name');
                $query = $this->db->get('user_app_language');
                $allLanguages = $query->result_array();

                if (isset($allLanguages[0]['language_name'])) {
                    $currentlanguage = $allLanguages[0]['language_name'];
                }

                $viewData['allLanguages'] = $allLanguages;
                //$viewData['languageMeta']=$languageMeta;

                $this->load->view('view-userAppLanguage', $viewData);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function saveUserApplang()
    {
        ob_start();
        $request = $this->input->post();

        $hidden_lang = $request['hidden_lang'];
        $languageMeta = json_encode($request);
        $data = array(
            'language_meta' => $languageMeta,
        );
        $this->db->where('language_name', $hidden_lang);
        $result = $this->db->update('user_app_language', $data);
        redirect(base_url() . 'admin/languageChageForUserApp');
    }

    public function deleteUserAppLanguage()
    {
        $request = $this->input->post();
        $id = $request['id'];
        $this->db->where('id', $id);
        $del = $this->db->delete('user_app_language');
        if ($del) {
            echo 1;
        } else {
            echo 0;
        }
    }

    public function setAppDefaultLanguage()
    {
        $request = $this->input->post();
        $language = $request['language'];
        $app = $request['app'];
        if ($app == 'user') {
            $table = 'user_app_language';
        } else {
            $table = 'app_languages';
        }

        $data = array(
            'status' => '0',
        );
        $this->db->where('status', '1');
        $result = $this->db->update($table, $data);

        if ($result) {
            $data = array(
                'status' => '1',
            );
            $this->db->where('language_name', $language);
            $setLanguage = $this->db->update($table, $data);
        }
        if ($setLanguage) {
            echo 1;
        } else {
            echo 0;
        }
    }

    /* Language change code for mobile apps Edited >>*/

    public function view_cartype()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $template['page'] = "admin-cars";
                $template['page_title'] = "View car category";
                $template['data'] = "View car category";
                if (!empty($_POST)) {
                    if (isset($_POST)) {
                        $data = $_POST;
                        $this->home->insert_car($data);
                        $this->session->set_flashdata('message', array(
                            'message' => 'car type added successfully ',
                            'class' => 'success',
                        ));
                        redirect(base_URL() . 'Welcome/view_practice');
                    }
                }

                $template['law'] = $this->home->get_car();
                $this->load->view('template', $template);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function edit_cardetails()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $template['page'] = 'admin-edit-cars';
                $template['page_title'] = 'Edit car type';
                $id = $this->uri->segment(3);
                $template['data'] = $this->home->get_single_car($id);
                if (!empty($template['data'])) {
                    if ($_POST) {
                        $data = $_POST;

                        $result = $this->home->edit_cartype($data, $id);
                        $this->session->set_flashdata('message', array(
                            'message' => 'Edit Car Type Updated successfully',
                            'class' => 'success',
                        ));
                        redirect(base_url() . 'admin/cartype');
                    }
                } else {
                    $this->session->set_flashdata('message', array(
                        'message' => "You don't have permission to access.",
                        'class' => 'danger',
                    ));
                    redirect(base_url() . 'admin/view_cartype');
                }
                $this->load->view('template', $template);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function delete_cardetails()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $id = $this->uri->segment(3);

                $result = $this->home->car_delete($id);

                if ($result == "success") {
                    $this->session->set_flashdata('message', array(
                        'message' => 'Deleted Successfully',
                        'class' => 'success',
                    ));
                    redirect(base_url() . 'admin/view_cartype');
                } else {
                    $this->session->set_flashdata('message', array(
                        'message' => "You don't have permission to access.",
                        'class' => 'danger',
                    ));
                    redirect(base_url() . 'admin/view_cartype');
                }
                //if($this->session->userdata('super_admin') == 1){
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    /* NAJEELA- CAR PAGE
    ########################################################
    --------------------------------------------------------*/
    public function car()
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('add_car', array(
                    'error' => '',
                ));
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function cab_model()
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $template['car_details'] = $this->home->getAllCarmodel();
                $template['list'] = $this->admin_list->run('vehicles');
                $this->load->view('cab_model', $template);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function incent_list()
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();

            if (($this->session->userdata('role-admin') == 'admin')) {

                //$template['car_details'] = $this->home->get_incetive_list();

                $this->load->view('incentive_list');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    // The first customers and drivers whose name or phone number fits, for "Specific Users". Those without a name come last.
    private function find_people($text)
    {
        $like = '%' . str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), mb_substr($text, 0, 100)) . '%';
        return array(
            'passenger' => $this->db->query("SELECT id, username AS name, mobile AS phone FROM userdetails WHERE username LIKE ? OR mobile LIKE ? ORDER BY IFNULL(username, '') = '', username, id LIMIT 20", array($like, $like))->result_array(),
            'driver' => $this->db->query("SELECT id, user_name AS name, phone FROM driver_details WHERE user_name LIKE ? OR phone LIKE ? ORDER BY IFNULL(user_name, '') = '', user_name, id LIMIT 20", array($like, $like))->result_array(),
        );
    }

    public function notification()
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();

            if (($this->session->userdata('role-admin') == 'admin')) {

                if (is_string($this->input->get('people'))) {
                    header('Content-Type: application/json');
                    exit(json_encode($this->find_people(trim($this->input->get('people')))));
                }

                $this->load->view('notification', array('list' => $this->admin_list->run('notifications')));
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    /* Add CAR
    ########################################################
    --------------------------------------------------------*/
    public function add_car()
    {

        if ($_POST) {
            $data = $this->input->post();
            if (isset($_FILES['car_image'])) {
                $config = $this->set_car_upload_options();
                $path = $_FILES['car_image']['name'];
                $ext = pathinfo($path, PATHINFO_EXTENSION);
                $new_name = time() . "." . $ext;
                $config['file_name'] = $new_name;
                $this->upload->initialize($config);

                if (!$this->upload->do_upload('car_image')) {

                    unset($data['car_image']);
                    $this->session->set_flashdata('item', array(
                        'message' => 'Please upload only gif, png,jpg images',
                        'class' => 'danger',
                    ));
                    $d = $this->session->flashdata('item');
                    redirect(base_url() . 'admin/car');
                } else {
                    $upload_data = $this->upload->data();
                    $data['car_image'] = base_url() . $config['upload_path'] . "/" . $upload_data['file_name'];
                }
            }

            $result = $this->home->add_car($data);
            if ($result === "exist") {

                $this->session->set_flashdata('item', array(
                    'message' => 'Car Type Already Exist',
                    'class' => 'error',
                ));
                $d = $d = $this->session->flashdata('item');
                redirect(base_url() . 'admin/car');
            } else {
                $this->session->set_flashdata('item', array(
                    'message' => 'Added Successfully',
                    'class' => 'success',
                ));

                $d = $this->session->flashdata('item');
            }
            redirect(base_url() . 'admin/view_car');
        }
    }

    public function add_cabmodel()
    {
        if ($_POST) {
            $data = $this->input->post();
        }

        if (!is_string($this->input->post('per_hour_charges')) || !preg_match('/^\d{1,6}$/D', trim($this->input->post('per_hour_charges')))) {
            $this->session->set_flashdata('message_name1', 'Please enter the price per hour as a whole number of 0 or more.');
            redirect(base_url() . 'admin/cab_model');
        }

        if (!empty($_FILES["car_image"]["tmp_name"])) {
            $uploads_dir2 = './upload/customer_profiles';

            $tmp_name2 = $_FILES["car_image"]["tmp_name"];

            $temp2 = explode(".", $_FILES["car_image"]["name"]);
            $car_image = 'car_image' . time() . '.' . end($temp2);

            $data['car_image'] = $car_image;

            if (move_uploaded_file($tmp_name2, "$uploads_dir2/$car_image")) {
            } else {
                $this->session->set_flashdata('message_name1', 'File upload failed.');
                redirect(base_url() . 'admin/cab_model');
            }
        }

        $result = $this->home->add_cab_model($data);

        if ($result == 3) {
            $this->session->set_flashdata('message_name1', 'Car Model Already Exists');
        } else if ($result == 1) {
            $this->session->set_flashdata('message_name', 'Added Successfully');
        } else if ($result == 0) {
            $this->session->set_flashdata('message_name1', 'Server Error');
        }

        redirect(base_url() . 'admin/cab_model');
    }


    public function add_cab_details()
    {

        if ($_POST) {
            $data = $this->input->post();
        }

        $this->db->select("*");
        $this->db->where("cartype", $_POST['cartype']);
        $this->db->from('cabdetails');
        $data = $this->db->get()->row();

        if (!empty($data)) {
            $this->session->set_flashdata('message_name', 'Already Exits');
        } else {

            // print_r($_POST);die();
            $result = $this->home->add_new_cab($_POST);
            if ($result == 1) {
                $this->session->set_flashdata('message_name', 'Added Successfully');
            } else {

                $this->session->set_flashdata('message_name1', 'Server Error');
            }
        }
        redirect(base_url() . 'admin/add_taxi');
    }

    public function add_hour_setup()
    {

        $this->db->select("*");
        $this->db->where("cartype", $_POST['cartype']);
        $this->db->where("car_categories", $_POST['car_categories']);
        $this->db->from('houly_setup');
        $data = $this->db->get()->row();

        if (!empty($data)) {
            $this->session->set_flashdata('message_name', 'Already Exits');
        } else {
            if ($_POST) {
                $data = $this->input->post();
            }

            if (isset($_POST['hours']) && !empty($_POST['hours'])) {
                $hours_data = [];
                foreach ($_POST['hours'] as $inKey => $hours) {
                    $hours_data[$inKey]['hours'] = $hours;
                    $hours_data[$inKey]['fixed_amount'] = $_POST['fixed_amount'][$inKey];
                    $hours_data[$inKey]['fixed_km'] = $_POST['fixed_km'][$inKey];
                }
            }

            if (!empty($hours_data)) {
                $data['hours_data'] = json_encode($hours_data);
            }

            $result = $this->home->add_hourly_setup($data);

            if ($result == 1) {
                $this->session->set_flashdata('message_name', 'Added Successfully');
            } else {

                $this->session->set_flashdata('message_name1', 'Server Error');
            }

            redirect(base_url() . 'admin/fair_hourly_based');
        }
    }

    public function add_city_setup()
    {

        $this->db->select("*");
        $this->db->where("pic_location", $_POST['pick_city']);
        $this->db->where("drop_location", $_POST['drop_city']);
        $this->db->from('city_setup');
        $data = $this->db->get()->row();

        if (!empty($data)) {
            $this->session->set_flashdata('message_name', 'Already Exits');
        } else {

            if ($_POST) {
                $data = $this->input->post();
                unset($data['Save']);
            }

            $result = $this->home->add_city_setup($data);

            if ($result == 1) {
                $this->session->set_flashdata('message_name', 'Added Successfully');
            } else {
                $this->session->set_flashdata('message_name1', 'Server Error');
            }
        }

        redirect(base_url() . 'admin/city_to_city');
    }

    public function add_incentive()
    {
        if (empty($_POST['driver_id'])) {

            $this->session->set_flashdata('message_name', 'Driver Is Required');
            redirect('admin/incent_list');
        } else {

            if ($_POST) {
                $data = $this->input->post();
            }

            $start_date = $data['start_date'];
            $vehicle_type = $data['vehicle_type'];
            $end_date = $data['end_date'];

            if ($start_date > $end_date) {
                // $this->session->set_flashdata('item', array(
                //     'message' => 'Date Is Not Valid',
                //     'class' => 'error'
                // ));
                // $d = $this->session->flashdata('item');
                $this->session->set_flashdata('message_name', 'Date Is Not Valid');
                redirect('admin/incent_list');
            } else {
                $sql = "select * from incentive_add where ((start_date <= ? and end_date >= ?) or (start_date < ? and end_date > ? and start_date < ? and end_date < ?)) and type=0 and vehicle_type=?";
                $query = $this->db->query($sql, array($start_date, $end_date, $start_date, $start_date, $end_date, $end_date, $vehicle_type));
                $inc_data = $query->result_array();

                if (empty($inc_data)) {
                    $result = $this->home->add_incentive($data);

                    for ($i = 0; $i < count($data['driver_id']); $i++) {

                        $sql_driver = "Select * from driver_details where id=" . (int) $data['driver_id'][$i];
                        $query_driver = $this->db->query($sql_driver);
                        $driver_data = $query_driver->row();

                        $user_name = $driver_data->user_name;
                        $phone = $driver_data->phone;
                        $fcm_ids = $driver_data->device_id;
                        $msg = "Hello $user_name ! Incentive Added Successfully";
                        $fcmMsg = array(
                            'title' => $msg,
                            'body' => $msg,
                            'android' => array(
                                'channelId' => 'high_importance_channel',
                            ),
                        );
                        $this->send_notification_new($fcmMsg, $fcm_ids, $driver_data);
                    }

                    // print_r($this->db->last_query());die;
                    if ($result == 1) {
                        // $this->session->set_flashdata('item', array(
                        //     'message' => ' Added Successfully',
                        //     'class' => 'success'
                        // ));
                        // $d = $d = $this->session->flashdata('item');
                        $this->session->set_flashdata('message_name', 'Added Successfully');
                        redirect('admin/incent_list');
                    } else {

                        $this->session->set_flashdata('message_name', 'Server Error');

                        // $this->session->set_flashdata('item', array(
                        //     'message' => 'Server Error',
                        //     'class' => 'error'
                        // ));
                        // $d = $this->session->flashdata('item');
                        redirect('admin/incent_list');
                    }
                } else {
                    // $this->session->set_flashdata('item', array(
                    //     'message' => 'Already Added Incentive In This Date',
                    //     'class' => 'error'
                    // ));
                    $this->session->set_flashdata('message_name', 'Already Added Incentive In This Date');

                    redirect('admin/incent_list');
                }
            }
        }
    }

    public function add_join_incentive()
    {

        if ($_POST) {
            $data = $this->input->post();
        }
        $start_date = $data['start_date'];
        $end_date = $data['end_date'];
        $sql = "select * from joining_bonus where ((start_date <= ? and end_date >= ?) or (start_date < ? and end_date > ? and start_date < ? and end_date < ?))";
        $query = $this->db->query($sql, array($start_date, $end_date, $start_date, $start_date, $end_date, $end_date));
        $inc_data = $query->result_array();

        if (empty($inc_data)) {

            $result = $this->home->add_join_incentive($data);
            if ($result == 1) {

                $this->session->set_flashdata('item', array(
                    'message' => ' Added Successfully',
                    'class' => 'success',
                ));
                $d = $d = $this->session->flashdata('item');
                redirect('admin/joining_incentive');
            } else {
                $this->session->set_flashdata('item', array(
                    'message' => 'Server Error',
                    'class' => 'error',
                ));

                $d = $this->session->flashdata('item');
                redirect('admin/joining_incentive');
            }
        } else {

            $this->session->set_flashdata('item', array(
                'message' => 'Already Added Incentive In This Date',
                'class' => 'error',
            ));

            $d = $this->session->flashdata('item');
            redirect('admin/joining_incentive');
        }
    }

    public function send_notification()
    {
        if (!$this->input->post()) {
            $this->session->set_flashdata('item', array(
                'message' => 'No data submitted',
                'class' => 'danger',
            ));
            redirect('admin/notification');
        }

        $data = $this->input->post();
        $send_to = $data['send_to'];
        if ($send_to === 'specific' && empty($data['specific_users'])) {
            $this->session->set_flashdata('item', array('message' => 'Not sent: please select at least one user.', 'class' => 'danger'));
            redirect('admin/notification');
        }
        $title = $data['title'];
        $message = $data['message'];

        $recipients = [];
        $driver_ids = [];
        $user_ids = [];



        try {
            switch ($send_to) {
                case 'all':
                    $passengers = $this->db->query("
                    SELECT id, username as name, mobile as phone, device_id, 'passenger' as user_type 
                    FROM userdetails 
                    WHERE device_id IS NOT NULL AND device_id != ''
                ")->result_array();

                    $drivers = $this->db->query("
                    SELECT id, user_name as name, phone, device_id, 'driver' as user_type 
                    FROM driver_details 
                    WHERE device_id IS NOT NULL AND device_id != ''
                ")->result_array();

                    $recipients = array_merge($passengers, $drivers);
                    break;

                case 'passengers':
                    $recipients = $this->db->query("
                    SELECT id, username as name, mobile as phone, device_id, 'passenger' as user_type 
                    FROM userdetails 
                    WHERE device_id IS NOT NULL AND device_id != ''
                ")->result_array();
                    break;

                case 'drivers':
                    $recipients = $this->db->query("
                    SELECT id, user_name as name, phone, device_id, 'driver' as user_type 
                    FROM driver_details 
                    WHERE device_id IS NOT NULL AND device_id != ''
                ")->result_array();
                    break;

                case 'specific':
                    if (!empty($data['specific_users'])) {
                        $specific_users = $data['specific_users'];
                        $passenger_ids = [];
                        $driver_ids_specific = [];

                        foreach ($specific_users as $user) {
                            list($type, $id) = explode('_', $user . '_');
                            $id = (int) $id;
                            if ($type === 'passenger') {
                                $passenger_ids[] = $id;
                            } elseif ($type === 'driver') {
                                $driver_ids_specific[] = $id;
                            }
                        }

                        if (!empty($passenger_ids)) {
                            $passenger_ids_str = implode(',', $passenger_ids);
                            $passengers = $this->db->query("
                            SELECT id, username as name, mobile as phone, device_id, 'passenger' as user_type 
                            FROM userdetails 
                            WHERE id IN ($passenger_ids_str) 
                            AND device_id IS NOT NULL AND device_id != ''
                        ")->result_array();
                            $recipients = array_merge($recipients, $passengers);
                        }

                        if (!empty($driver_ids_specific)) {
                            $driver_ids_str = implode(',', $driver_ids_specific);
                            $drivers = $this->db->query("
                            SELECT id, user_name as name, phone, device_id, 'driver' as user_type 
                            FROM driver_details 
                            WHERE id IN ($driver_ids_str) 
                            AND device_id IS NOT NULL AND device_id != ''
                        ")->result_array();
                            $recipients = array_merge($recipients, $drivers);
                        }
                    }
                    break;
            }


            foreach ($recipients as $recipient) {
                if ($recipient['user_type'] === 'driver') {
                    $driver_ids[] = $recipient['id'];
                } elseif ($recipient['user_type'] === 'passenger') {
                    $user_ids[] = $recipient['id'];
                }
            }

            $sent_count = 0;
            $failed_count = 0;

            foreach ($recipients as $recipient) {
                if (!empty($recipient['device_id'])) {

                    $fcmid = [$recipient['device_id']];
                    $fcmMsg = array(
                        'title' => $title,
                        'body' => $message,
                        'type' => 'admin_notification',
                        'sound_check' => 'true',

                    );
                    $response = $this->send_notification_new1($fcmMsg, $fcmid, []);
                    if (is_array($response) && !isset($response['error']) && !isset($response[0]['error'])) {
                        $sent_count++;
                    } else {
                        $failed_count++;
                    }
                } else {
                    $failed_count++;
                }
            }

            $notification_data = [
                'title' => $title,
                'message' => $message,
                'send_to' => $send_to,
                'driver_id' => !empty($driver_ids) ? implode(',', $driver_ids) : '0',
                'user_id' => !empty($user_ids) ? implode(',', $user_ids) : '0',
                'user_type' => isset($recipient) ? $recipient['user_type'] : '',
                'address' => 'Admin Notification',
                'booking_id' => 0,
                'read_unread' => 0,
                'delete_status' => 0,
                'added_notify_date' => date('Y-m-d H:i:s'),
                'noti_id' => 0,
                'assigned_by' => 1
            ];



            $this->db->insert('notification_message', $notification_data);

            $message = "Notification sent successfully!<br>";
            $message .= "Total Recipients: " . count($recipients) . "<br>";
            $message .= "Drivers: " . count($driver_ids) . "<br>";
            $message .= "Passengers: " . count($user_ids) . "<br>";
            $message .= "Successfully Sent: $sent_count<br>";
            $message .= "Failed: $failed_count";

            $this->session->set_flashdata('item', array(
                'message' => $message,
                'class' => 'success',
            ));
        } catch (Exception $e) {
            $this->session->set_flashdata('item', array(
                'message' => 'Error sending notification: ' . $e->getMessage(),
                'class' => 'danger',
            ));
        }

        redirect('admin/notification');
    }

    public function testNotification()
    {
        $token = [(string) $this->input->post('device_id')];
        $fcmMsg = array(
            'title' => 'test',
            'body' => 'heyy there',
            'type' => 'admin_notification',
            'sound_check' => 'true',
        );

        $response = $this->send_notification_new1($fcmMsg, $token, []);
    }

    public function send_notification1($fcmMsg, $registrationIDs_chunks)
    {
        return push_notification($fcmMsg, $registrationIDs_chunks);
    }

    public function edit_incentive()
    {

        if ($_POST) {
            $data = $this->input->post();
        }
        unset($data['submit']);

        if (empty($data['id']) || empty($data['driver_id'])) {
            $this->session->set_flashdata('message_name1', 'Driver Is Required');
            redirect('admin/incent_list');
        }

        $result = $this->home->edit_incentive($data);

        for ($i = 0; $i < count($data['driver_id']); $i++) {

            $sql_driver = "Select * from driver_details where id=" . (int) $data['driver_id'][$i];
            $query_driver = $this->db->query($sql_driver);
            $driver_data = $query_driver->row();

            $user_name = $driver_data->user_name;
            $phone = $driver_data->phone;
            $fcm_ids = $driver_data->device_id;
            $msg = "Hello $user_name ! Incentive Added Successfully";
            $fcmMsg = array(
                'title' => $msg,
                'body' => $msg,
                'android' => array(
                    'channelId' => 'high_importance_channel',
                ),
            );
            $this->send_notification_new($fcmMsg, $fcm_ids, $driver_data);
        }

        //echo  $this->db->last_query();die;
        if ($result === 1) {

            $this->session->set_flashdata('message_name', 'Update Successfully');
            redirect('admin/incent_list');
        } else {
            $this->session->set_flashdata('message_name1', 'Server Error');
            redirect('admin/incent_list');
        }
    }

    public function edit_incentive_joi()
    {

        if ($_POST) {
            $data = $this->input->post();
        }
        unset($data['submit']);

        $result = $this->home->edit_incentive_joi($data);
        //echo  $this->db->last_query();die;
        if ($result === 1) {

            $this->session->set_flashdata('item', array(
                'message' => 'Update Successfully',
                'class' => 'success',
            ));
            $d = $d = $this->session->flashdata('item');
            redirect('admin/joining_incentive');
        } else {
            $this->session->set_flashdata('item', array(
                'message' => 'Server Error',
                'class' => 'error',
            ));

            $d = $this->session->flashdata('item');
            redirect('admin/joining_incentive');
        }
    }

    public function edit_incentive_joi_user()
    {

        if ($_POST) {
            $data = $this->input->post();
        }
        unset($data['submit']);

        $result = $this->home->edit_incentive_joi_user($data);
        //echo  $this->db->last_query();die;
        if ($result === 1) {

            $this->session->set_flashdata('item', array(
                'message' => 'Update Successfully',
                'class' => 'success',
            ));
            $d = $d = $this->session->flashdata('item');
            redirect('admin/joining_incentive_user');
        } else {
            $this->session->set_flashdata('item', array(
                'message' => 'Server Error',
                'class' => 'error',
            ));

            $d = $this->session->flashdata('item');
            redirect('admin/joining_incentive_user');
        }
    }

    public function edits_inc($id = "")
    {
        $sql = "Select * from incentive_add where id=" . (int) $id;
        $query = $this->db->query($sql);
        $template['inc'] = $query->row_array();
        $this->load->view('edit_incentive', $template);
    }
    public function edits_inc_joi($id = "")
    {
        $sql = "Select * from joining_bonus where id=" . (int) $id;
        $query = $this->db->query($sql);
        $template['inc'] = $query->row_array();
        $this->load->view('edits_inc_joi', $template);
    }

    public function edits_inc_joi_user($id = "")
    {
        $sql = "Select * from joining_bonus_user where id=" . (int) $id;
        $query = $this->db->query($sql);
        $template['inc'] = $query->row_array();
        $this->load->view('edits_inc_joi_user', $template);
    }

    //upload an image options
    private function set_car_upload_options()
    {

        $config = array();
        $config['upload_path'] = 'assets/upload/car';
        $config['allowed_types'] = 'gif|jpg|png|jpeg';
        $config['max_size'] = '';
        $config['overwrite'] = false;

        return $config;
    }

    /* VIEW CAR DETAILS
    ########################################################
    --------------------------------------------------------*/
    public function view_car()
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $template['car_details'] = $this->home->getAllCarDetails();
                $this->load->view('view_car', $template);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    /* CAR EDIT VIEW
    ########################################################
    --------------------------------------------------------*/
    public function edit_car()
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();

            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $id = $this->uri->segment(3);
                $template['edit_car_details'] = $this->home->getEditCarDetails($id);
                $this->load->view('car_edit', $template);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function edit_model()

    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();

            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $id = $this->uri->segment(3);
                $template['edit_car_details'] = $this->home->getEditCarDetails($id);
                $this->load->view('car_modeledit.php', $template);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }



    /* EDIT CAR DETAILS
    ########################################################
    --------------------------------------------------------*/
    public function edit_car_details()
    {
        if ($this->input->post()) {

            $id = $this->input->post('id');

            if (!is_string($this->input->post('per_hour_charges')) || !preg_match('/^\d{1,6}$/D', trim($this->input->post('per_hour_charges')))) {
                $this->session->set_flashdata('message_name1', 'Please enter the price per hour as a whole number of 0 or more.');
                redirect(base_url() . 'admin/cab_model');
            }

            $existing_car = $this->db->get_where('car_model', ['id' => $id])->row();

            $car_model = trim($this->input->post('car_model'));
            $is_minioutstation = $this->input->post('is_minioutstation');
            $transmission_type = $this->input->post('transmission_type');

            $data = array(
                'car_model'         => $car_model,
                'per_hour_charges'  => $this->input->post('per_hour_charges'),
                'is_minioutstation' => $is_minioutstation,
                'transmission_type' => $transmission_type,
            );

            $this->db->where('LOWER(TRIM(car_model)) =', strtolower($car_model));
            $this->db->where('is_minioutstation', $is_minioutstation);
            $this->db->where('transmission_type', $transmission_type);
            $this->db->where('id !=', $id);

            $duplicate_car = $this->db->get('car_model')->row();


            if ($duplicate_car) {
                $this->session->set_flashdata('message_name1', 'Vehicle with this trip type already exists.');
                redirect(base_url('admin/cab_model'));
                return;
            }

            if (!empty($_FILES['car_image']['name'])) {

                $uploads_dir = './upload/customer_profiles';
                $tmp_name = $_FILES["car_image"]["tmp_name"];
                $ext = pathinfo($_FILES["car_image"]["name"], PATHINFO_EXTENSION);
                $car_image = 'car_image_' . time() . '.' . $ext;
                $upload_path = $uploads_dir . '/' . $car_image;

                if (move_uploaded_file($tmp_name, $upload_path)) {

                    if (!empty($existing_car->car_image) && file_exists($uploads_dir . '/' . $existing_car->car_image)) {
                        unlink($uploads_dir . '/' . $existing_car->car_image);
                    }

                    $data['car_image'] = $car_image;
                }
            }

            $this->db->where('id', $id);
            $result = $this->db->update('car_model', $data);

            if ($result) {
                $this->session->set_flashdata('message_name', 'Updated Successfully');
            } else {
                $this->session->set_flashdata('message_name1', 'Error Occurred');
            }

            redirect(base_url('admin/cab_model'));
        }
    }



    /* DELETE CAR
    ########################################################
    --------------------------------------------------------*/
    public function car_delete()
    {

        $data = $_POST;
        $res = $this->home->deletecar($data);
        echo $res;
    }

    /* CALCULATE POINT TO POINT DISTANCE
    ########################################################
    --------------------------------------------------------*/
    public function getDistance()
    {

        $data = $_POST;
        $pick_lat = $data['pickup_lat'];
        $pick_lng = $data['pickup_lng'];
        $drop_lat = $data['drop_lat'];
        $drop_lng = $data['drop_lng'];

        $jsonResults = file_get_contents("https://maps.googleapis.com/maps/api/distancematrix/json?units=imperial&origins=$pick_lat,$pick_lng&destinations=$drop_lat,$drop_lng&key=AIzaSyCHc-JbPT5Fn-dGubkSs31cHjpxAc04JOA");
        $json_decode = json_decode($jsonResults);
        $distance = ceil(($json_decode->rows[0]->elements[0]->distance->value) / 1000);
        $duration = round(($json_decode->rows[0]->elements[0]->duration->value) / 60);
        $results['distance'] = $distance;

        echo $distance;
    }

    /* CALCULATE TOTAL AMOUNT and FETCH ASSIGNED DRIVER
    ########################################################
    --------------------------------------------------------*/
    public function calcTotalAmount()
    {

        $data = $_POST;
        $value = array();
        $res = $this->home->calcTotalAmount($data);
        $value['driver'] = $this->home->getAssignedDriver($data);
        $total_km = $data['total_km'];
        $initial_km = $res->intialkm;
        $standard_rate = $res->standardrate;
        $initial_rate = $res->intailrate;
        if ($total_km > $initial_km) {
            $first_eqn = ($total_km - $initial_km) * $standard_rate;
            $value['amount'] = $first_eqn + $initial_rate;
            //  print_r($value['amount']);die;
        } else {
            $value['amount'] = $standard_rate;
        }
        print json_encode($value);
    }

    /* GET AIRPORT VALUES
    ########################################################
    --------------------------------------------------------*/
    public function getAirportValues()
    {

        $data = $_POST;
        $res = $this->home->getAirportValues($data);
        $value = array(
            'lat' => $res->lat,
            'lon' => $res->lon,
        );
        print json_encode($value);
    }

    /* CALCULATE AIRPORT DISTANCE
    ########################################################
    --------------------------------------------------------*/
    public function getAirportDistance()
    {

        $data = $_POST;

        $drop_lat = $data['drop_lat'];
        $drop_lng = $data['drop_lng'];
        $pick_lat = $data['arport_lat'];
        $pick_lng = $data['arport_lng'];

        $jsonResults = file_get_contents("https://maps.googleapis.com/maps/api/distancematrix/json?units=imperial&origins=$pick_lat,$pick_lng&destinations=$drop_lat,$drop_lng&key=AIzaSyCHc-JbPT5Fn-dGubkSs31cHjpxAc04JOA");
        $json_decode = json_decode($jsonResults);
        $distance = ceil(($json_decode->rows[0]->elements[0]->distance->value) / 1000);
        $duration = round(($json_decode->rows[0]->elements[0]->duration->value) / 60);

        echo $distance;
    }

    /* ADD PACKAGE
    ########################################################
    --------------------------------------------------------*/
    public function add_round_package()
    {

        $this->load->view('add_package');
    }

    /* ADD ROUND TRIP PACKAGE
    ########################################################
    --------------------------------------------------------*/
    public function round_package_add()
    {

        $data = $_POST;
        $res1 = $this->home->getRoundPackageone($data);
        if (!$res1) {
            $res = $this->home->roundPackageAdd($data);
            if ($res) {

                $this->session->set_flashdata('message', array(
                    'message' => 'Added Successfully',
                    'class' => 'success',
                ));
            } else {

                $this->session->set_flashdata('message', array(
                    'message' => 'Error Occured',
                    'class' => 'danger',
                ));
            }

            redirect(base_url() . 'admin/view_round_package');
        } else {
            $this->session->set_flashdata('message', array(
                'message' => 'Already Existing package',
                'class' => 'danger',
            ));
        }
        redirect(base_url() . 'admin/add_round_package');
    }

    /* VIEW ROUND - TRIP PACKAGE
    ########################################################
    --------------------------------------------------------*/
    public function view_round_package()
    {

        $template['package'] = $this->home->getRoundPackage();
        $this->load->view('view_round_package', $template);
    }

    /* EDIT VIEW ROUND - TRIP PACKAGE
    ########################################################
    --------------------------------------------------------*/
    public function edit_view_round_car()
    {

        $id = $this->uri->segment(3);
        $template['edit_package'] = $this->home->edit_view_round_car($id);
        $this->load->view('edit_view_round_package', $template);
    }

    /* EDIT ROUND - TRIP PACKAGE
    ########################################################
    --------------------------------------------------------*/
    public function round_package_edit()
    {

        $data = $_POST;
        $id = $this->uri->segment(3);
        $res = $this->home->round_package_edit($data, $id);
        if ($res) {

            $this->session->set_flashdata('message', array(
                'message' => 'Updated Successfully',
                'class' => 'success',
            ));
        } else {

            $this->session->set_flashdata('message', array(
                'message' => 'Error Occured',
                'class' => 'danger',
            ));
        }
        redirect(base_url() . 'admin/view_round_package');
    }

    /* DELETE ROUND TRIP PACKAGE
    ########################################################
    --------------------------------------------------------*/
    public function round_package_delete()
    {

        $data = $_POST;
        $res = $this->home->round_package_delete($data);
        echo $res;
    }

    /* ADD OUTSTATION PACKAGE
    ########################################################
    --------------------------------------------------------*/
    public function outstation_add_package()
    {

        $data = $_POST;
        $res = $this->home->outstation_add_package($data);

        // var_dump($res);
        // die();
        if ($res == "success") {

            $this->session->set_flashdata('message', array(
                'message' => 'Updated Successfully',
                'class' => 'success',
            ));
        } else {

            $this->session->set_flashdata('message', array(
                'message' => 'Already Exist The Car or Package ',
                'class' => 'success',
            ));
        }
        redirect(base_url() . 'admin/taxi_details_outstation');
    }
    public function driverlist()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($this->session->userdata('role-admin') == 'subadmin') || ($permission == "access")) {
                $this->load->view('view-driver-online-details');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function mindicator()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $template['mindicator'] = $this->home->getAllmindicator();
                $this->load->view('mindicator_list', $template);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function mindicator_delete()
    {
        $data = $_POST;
        $res = $this->home->mindicator_delete($data['id']);
        echo $res;
    }
    public function addmindicator()
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('add_mindicator', array(
                    'error' => '',
                ));
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function import()
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('import_excel', array(
                    'error' => '',
                ));
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }
    public function importdata()
    {
        if (!empty($_FILES['import_file']['size']) && is_uploaded_file($_FILES['import_file']['tmp_name'])) {
            $done = $this->home->import_drivers($_FILES['import_file']['tmp_name']);
            $this->session->set_flashdata('item', 'done');
            $this->session->set_flashdata('error_false', $done['added'] . ' added, ' . $done['updated'] . ' updated, ' . $done['skipped'] . ' skipped');
        }
        redirect("admin/import");
    }

    // public function export()
    // {
    //     $driver = $this->db->query("Select * from driver_details")->result();
    //     $export = array();
    //     $export[] = array(
    //         'Id',
    //         'Name',
    //         'Username',
    //         'Password',
    //         'MobileNo',
    //         'Email',
    //         'Vehicle Number',
    //         'License Number',
    //         'Vehicle Rc Number',
    //         'Vehicle Insurance Number',
    //         'Car Type',
    //     );
    //     header("Pragma: public");
    //     header("Expires: 0");
    //     header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
    //     header("Content-Type: application/force-download");
    //     header("Content-Type: application/octet-stream");
    //     header("Content-Type: application/download");
    //     header("Content-Disposition: attachment;filename=cabservices" . time() . ".csv");
    //     header("Content-Transfer-Encoding: binary");

    //     $df = fopen("php://output", 'w');
    //     /*  array_walk($driver, function($row) use ($df) {
    //     fputcsv($df, $row);
    //     });*/

    //     $i = 1;
    //     foreach ($driver as $row) {

    //         $export[] = array(
    //             'id' => $i,
    //             'name' => $row->name,
    //             'username' => $row->username,
    //             'password' => $row->password,
    //             'phone' => $row->phone,
    //             'email' => $row->email,
    //             'car_no' => $row->car_no,
    //             'license_no' => $row->license_no,
    //             'rc_no' => $row->rc_no,
    //             'insurance_no' => $row->insurance_no,
    //             'cartype' => $row->car_type,
    //         );
    //         $i++;
    //     }
    //     array_walk($export, function ($rows) use ($df) {
    //         fputcsv($df, $rows);
    //     });
    //     fclose($df);
    // }

    public function export()
    {
        $this->load->library('export_handler');
        
        $headers = array(
            'Id',
            'Name',
            'Username',
            'Password',
            'Mobile No',
            'Email',
            'Vehicle Number',
            'License Number',
            'RC Number',
            'Insurance Number',
            'Car Type',
        );

        $query = "SELECT id, name, user_name, '' AS password, phone, email, car_no, license_no, '' AS rc_no, insurance_no, car_type FROM driver_details ORDER BY id DESC";
        
        $this->export_handler->stream_csv($query, 'driver_export', $headers);
    }

    public function invoice()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            if (($this->session->userdata('role-admin') == 'admin') || ($this->session->userdata('role-admin') == 'subadmin')) {
                $data = array();
                $data['bookingdetails'] = $this->home->invoice(array('id' => (int) $this->input->get('id')));
                if (empty($data['bookingdetails'])) {
                    redirect('admin/dashboard');
                }
                // print_r($this->db->last_query());die;
                $data['company_data'] = $this->home->getSettings($_GET);

                // echo'<pre>';print_r($data);die;
                $this->load->view('admin_invoice', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function user_refferal_detail()
    {

        $sql = "Select * from userdetails where friends_code !=''  order by id desc";
        $query = $this->db->query($sql);
        $data['friends_code'] = $query->result_array();

        $this->load->view('user_refferal_report', $data);
    }

    public function driver_refferal_detail()
    {

        /*$sql="Select * from driver_details where friends_code !='' order by id desc";
        $query = $this->db->query($sql);
        $data['friends_code']= $query->result_array();
         */

        $this->load->view('driver_refferal_report');
    }

    public function driver_refferal_detail_eligible_list()
    {

        $sql = "Select * from driver_details where friends_code !='' order by id desc";
        $query = $this->db->query($sql);
        $data['friends_code'] = $query->result_array();

        $this->load->view('driver_refferal_report_eligible', $data);
    }
    public function driver_refferal_detail_pending_list()
    {

        $sql = "Select * from driver_details where friends_code !='' order by id desc";
        $query = $this->db->query($sql);
        $data['friends_code'] = $query->result_array();

        $this->load->view('driver_refferal_report_panding', $data);
    }

    public function user_refferal_details_eligible()
    {

        $sql = "Select * from userdetails where friends_code !='' order by id desc";
        $query = $this->db->query($sql);
        $data['friends_code'] = $query->result_array();

        $this->load->view('user_refferal_details_eligible', $data);
    }
    public function user_refferal_details_pending()
    {

        $sql = "Select * from driver_details where friends_code !='' order by id desc";
        $query = $this->db->query($sql);
        $data['friends_code'] = $query->result_array();

        $this->load->view('user_refferal_details_pending', $data);
    }

    public function update_refferal_setting()
    {

        $data = $_POST;
        // print_r($data);exit;
        //echo $data['value'];exit;
        unset($data['submit']);
        $pt = $this->home->refferal_setting_update($data);

        if ($pt == 1) {

            $this->session->set_flashdata('error_false', 'Update Successfully');
        } else {

            $this->session->set_flashdata('error_true', 'Some Time Error Try Again');
        }
        redirect(base_url() . 'admin/driver_refferal_detail');
    }
    public function update_refferal_setting_user()
    {

        $data = $_POST;

        unset($data['submit']);
        $pt = $this->home->refferal_setting_update_user($data);

        if ($pt == 1) {

            $this->session->set_flashdata('error_false', 'Update Successfully');
        } else {

            $this->session->set_flashdata('error_true', 'Some Time Error Try Again');
        }
        redirect(base_url() . 'admin/user_refferal_detail');
    }


    public function refferal_setting_update()
    {
        $id = $this->input->post('id');
        $data = [
            'refferal_amount' => $this->input->post('refferal_amount', true),
            'reffer_amount' => $this->input->post('reffer_amount', true),
            'minimum_booking_reffer' => $this->input->post('minimum_booking_reffer', true),
            'no_person' => $this->input->post('no_person', true),
            'is_enabled' => $this->input->post('is_enabled', true),
            'type' => $this->input->post('type', true),
        ];

        if (
            is_numeric($data['refferal_amount']) && is_numeric($data['reffer_amount']) &&
            is_numeric($data['minimum_booking_reffer']) && is_numeric($data['no_person'])
        ) {
            $update = $this->home->refferal_setting_update_user($id, $data);

            if ($update) {
                $this->session->set_flashdata('error_false', 'Referral settings updated successfully.');
            } else {
                $this->session->set_flashdata('error_true', 'No changes made or update failed.');
            }
        } else {
            $this->session->set_flashdata('error_true', 'Invalid input values.');
        }


        redirect(base_url('admin/view_all_refral_history/'.$this->input->post('type', true)));
    }


    /**
     * The status buttons post the table and column they change: accept only the ones used by the pages.
     */
    private function status_change_allowed()
    {
        $allowed = array(
            'booking_type' => 'status',
            'car_model' => 'status',
            'city' => 'status',
            'joining_bonus_user' => 'status',
            'driver_details' => 'is_active',
            'incentive_add' => 'is_active',
            'joining_bonus' => 'is_active',
            'surge_charge' => 'is_active',
        );
        $table = (string) $this->input->post('table');
        $id_field = $this->input->post('idField') ? trim($this->input->post('idField')) : 'id';

        return isset($allowed[$table]) && $allowed[$table] === trim((string) $this->input->post('field')) && $id_field === 'id';
    }

    public function updateStatus()
    {

        if (!$this->status_change_allowed()) {
            echo json_encode(array('isSuccess' => false));
            return;
        }

        $returnData = false;

        $userId = $this->input->post('ids');

        $IdField = $this->input->post('idField') ? $this->input->post('idField') : "id";

        $userStatus = $this->input->post('status');

        $table = $this->input->post('table');

        $field = $this->input->post('field');

        if ((!empty($userId)) && (!empty($table))) {

            if ($userStatus == '1') {

                $status = '0';
            } else {

                $status = '1';
            }

            $upWhere = array($IdField => $userId);

            $updateData = array(trim($field) => $status);

            $this->home->updateRowWhere($table, $upWhere, $updateData);

            $returnData = array('isSuccess' => true);
        } else {

            $returnData = array('isSuccess' => false);
        }

        echo json_encode($returnData, JSON_HEX_TAG);
    }

    public function updateStatus1()
    {

        if (!$this->status_change_allowed()) {
            echo json_encode(array('isSuccess' => false));
            return;
        }

        $returnData = false;

        $userId = $this->input->post('ids');

        $IdField = $this->input->post('idField') ? $this->input->post('idField') : "id";

        $userStatus = $this->input->post('status');

        $table = $this->input->post('table');

        $field = $this->input->post('field');

        $driver_data = ($table == 'driver_details') ? $this->db->get_where('driver_details', array('id' => $userId))->row() : null;

        if (!empty($driver_data)) {
            $status = ($userStatus == '0') ? 'Approved' : 'Disapproved';
            $message = 'Your Account Is ' . $status;
            $msg = "Hello " . $driver_data->user_name . " ! $message";

            $fcmMsg = array(
                'title' => $status,
                'body' => $msg,
                'android' => array(
                    'channelId' => 'high_importance_channel',
                ),
            );
            $this->send_notification_new($fcmMsg, $driver_data->device_id, $driver_data);

            date_default_timezone_set("Asia/Calcutta");
            $notify_data = array(
                'title' => 'Profile ' . $status,
                'added_notify_date' => date("Y-m-d H:i:s"),
                'message' => $message,
                'driver_id' => $userId,
                'delete_status' => '0',
            );
            $this->db->insert('notification_message', $notify_data);
        }

        if ((!empty($userId)) && (!empty($table))) {

            if ($userStatus == '1') {

                $status = '0';
            } else {

                $status = '1';
            }

            $upWhere = array($IdField => $userId);

            $updateData = array(trim($field) => $status);

            $this->home->updateRowWhere($table, $upWhere, $updateData);
            //echo $this->db->last_query();die;
            $returnData = array('isSuccess' => true);

            if ($table == "driver_details") {

                $updateData_new = array("new_driver" => 0);
                $this->home->updateRowWhere($table, $upWhere, $updateData_new);
            }
        } else {

            $returnData = array('isSuccess' => false);
        }

        echo json_encode($returnData, JSON_HEX_TAG);
    }

    // public function updateStatus2()
    // {

    //     $returnData = false;

    //     $userId = $this->input->post('ids');

    //     $IdField = $this->input->post('idField') ? $this->input->post('idField') : "id";

    //     $userStatus = $this->input->post('status');

    //     $table = $this->input->post('table');

    //     $field = $this->input->post('field');

    //     $sql_driver = "Select * from driver_details where id=$userId";
    //     $query_driver = $this->db->query($sql_driver);
    //     $driver_data = $query_driver->row();

    //     if ($userStatus == '0') {
    //         $status = 'Approved';
    //     } else {
    //         $status = 'DIapproved';
    //     }
    //     $user_name = $driver_data->user_name;
    //     $phone = $driver_data->phone;
    //     $fcm_ids = $driver_data->device_id;
    //     $message = 'Your Account Is ' . $status;
    //     $msg = "Hello $user_name ! $message";

    //     $fcmMsg = array(
    //         'title' => 'Approved',
    //         'body' => $msg,
    //         'android' => array(
    //             'channelId' => 'high_importance_channel',
    //         ),
    //     );
    //     $this->send_notification_new($fcmMsg, $fcm_ids, $driver_data);
    //     date_default_timezone_set("Asia/Calcutta");
    //     $notify_data = array(
    //         'title' => 'Profile Approved',
    //         'added_notify_date' => date("Y-m-d H:i:s"),
    //         'message' => $message,
    //         'driver_id' => $userId,
    //         'delete_status' => '0',
    //     );
    //     $this->db->insert('notification_message', $notify_data);

    //     if ((!empty($userId)) && (!empty($table))) {

    //         if ($userStatus == '1') {

    //             $status = '0';
    //         } else {

    //             $status = '1';
    //         }

    //         $upWhere = array($IdField => $userId);

    //         // $updateData = array(trim($field) => $status, 'profile_status' => '1');
    //         $updateData = array(trim($field) => $status, 'is_active' => '1');

    //         $this->home->updateRowWhere($table, $upWhere, $updateData);
    //         //echo $this->db->last_query();die;
    //         $returnData = array('isSuccess' => true);

    //         if ($table == "driver_details") {

    //             $updateData_new = array("new_driver" => 0);
    //             $this->home->updateRowWhere($table, $upWhere, $updateData_new);
    //         }
    //     } else {

    //         $returnData = array('isSuccess' => false);
    //     }

    //     echo json_encode($returnData);
    // }

    public function updateStatus2()
    {
        if (!$this->status_change_allowed()) {
            echo json_encode(array('isSuccess' => false));
            return;
        }

        $returnData = false;

        $userId     = $this->input->post('ids', true);
        $IdField    = $this->input->post('idField', true) ?: "id";
        $userStatus = $this->input->post('status', true); // current status
        $table      = $this->input->post('table', true);
        $field      = $this->input->post('field', true);

        // Validate inputs
        if (empty($userId) || empty($table)) {
            echo json_encode(['isSuccess' => false]);
            return;
        }

        // Get driver data safely
        $driver_data = ($table == 'driver_details') ? $this->db->get_where('driver_details', ['id' => $userId])->row() : null;
        $new_status  = ($userStatus == '1') ? '0' : '1'; // toggle

        if ($driver_data) {
            $status_label = ($new_status == '1') ? 'Approved' : 'Disapproved';

            $user_name = $driver_data->user_name;
            $fcm_ids   = $driver_data->device_id;

            $message = "Your Account is $status_label";
            $msg     = "Hello $user_name! $message";

            $fcmMsg = [
                'title'   => 'Profile ' . $status_label,
                'body'    => $msg,
                'android' => ['channelId' => 'high_importance_channel']
            ];

            // Send FCM notification
            $this->send_notification_new($fcmMsg, $fcm_ids, $driver_data);

            // Log the notification
            $this->db->insert('notification_message', [
                'title'             => 'Profile ' . $status_label,
                'added_notify_date' => date("Y-m-d H:i:s"),
                'message'           => $message,
                'driver_id'         => $userId,
                'delete_status'     => '0',
            ]);
        }

        // Update database record
        $updateData = [
            trim($field) => $new_status,
            'is_active'  => $new_status // assuming is_active is what you're toggling
        ];

        $this->home->updateRowWhere($table, [$IdField => $userId], $updateData);

        // Update new_driver flag if table is driver_details
        if ($table == "driver_details") {
            $this->home->updateRowWhere($table, [$IdField => $userId], ["new_driver" => 0]);
        }

        $returnData = ['isSuccess' => true];
        echo json_encode($returnData, JSON_HEX_TAG);
    }



    public function updateStatus_ins()
    {

        if (!$this->status_change_allowed()) {
            echo json_encode(array('isSuccess' => false));
            return;
        }

        $returnData = false;

        $userId = $this->input->post('ids');

        $IdField = $this->input->post('idField') ? $this->input->post('idField') : "id";

        $userStatus = $this->input->post('status');

        $table = $this->input->post('table');

        $field = $this->input->post('field');

        if ((!empty($userId)) && (!empty($table))) {

            if ($userStatus == '1') {

                $status = '0';
            } else {

                $status = '1';
            }

            $upWhere = array($IdField => $userId);

            $updateData = array(trim($field) => $status);

            $this->home->updateRowWhere($table, $upWhere, $updateData);
            //echo $this->db->last_query();die;
            $returnData = array('isSuccess' => true);
        } else {

            $returnData = array('isSuccess' => false);
        }

        echo json_encode($returnData, JSON_HEX_TAG);
    }

    public function updateStatus12()
    {

        if (!$this->status_change_allowed()) {
            echo json_encode(array('isSuccess' => false));
            return;
        }

        $returnData = false;

        $userId = $this->input->post('ids');

        $IdField = $this->input->post('idField') ? $this->input->post('idField') : "id";

        $userStatus = $this->input->post('status');

        $table = $this->input->post('table');

        $field = $this->input->post('field');

        if ((!empty($userId)) && (!empty($table))) {

            if ($userStatus == '1') {

                $status = '0';
            } else {

                $status = '1';
            }

            $upWhere = array($IdField => $userId);

            $updateData = array(trim($field) => $status);

            $this->home->updateRowWhere($table, $upWhere, $updateData);
            //echo $this->db->last_query();die;
            $returnData = array('isSuccess' => true);
        } else {

            $returnData = array('isSuccess' => false);
        }

        echo json_encode($returnData, JSON_HEX_TAG);
    }

    public function getCategory($level1)
    {

        $category_id = $level1;

        $result = $this->db->query('SELECT * FROM `car_model` WHERE car_type_id = ?', array($category_id))->result_array();
        //print_r($this->db->last_query());die;

        echo json_encode($result, JSON_HEX_TAG);
    }

    /**
     * A posted report date as Y-m-d, or an empty string.
     */
    private function date_filter($name)
    {
        $date = (string) $this->input->post($name);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : '';
    }

    public function cash_payment()
    {

        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $from = $this->date_filter("from");
                $to = $this->date_filter("to");
                $driver_id = (int) $this->input->post("driver_id");

                $search = '';
                if (!empty($this->input->post("search"))) {
                    $search = $this->input->post("search");
                }

                // print_r($search);die;
                $data["search"] = $search;
                $data["from"] = $from;
                $data["to"] = $to;

                $todate = date("Y-m-d");

                if ($search == '1') {
                    $today_orders = $this->home->get_cash_payment(" bookingdetails.created_date = '" . $todate . "' and ", $driver_id);

                    // print_r($today_orders);die;
                } elseif ($search == '2') {
                    $today_orders = $this->home->get_cash_payment("  MONTH(bookingdetails.created_date) = MONTH(NOW()) and", $driver_id);
                    //  print_r($this->db->last_query());die;
                } elseif ($search == '3') {
                    $today_orders = $this->home->get_cash_payment("YEARWEEK(bookingdetails.created_date) = YEARWEEK(NOW()) and", $driver_id);
                } elseif ($search == '4') {
                    $today_orders = $this->home->get_cash_payment(" bookingdetails.created_date >= '" . $from . "' AND bookingdetails.created_date <= '" . $to . "' and ", $driver_id);
                } else {
                    $today_orders = $this->home->get_cash_payment("", $driver_id);
                    // print_r($this->db->last_query());die;

                }
                //     $sql="Select * from  bookingdetails  join driver_details on driver_details.id =bookingdetails.assigned_for where  bookingdetails.transaction='Cash' and  bookingdetails.accept_reject='3'";

                //     $query = $this->db->query($sql);
                //           $data['list']= $query->result_array();

                // $sql="Select count(bookingdetails.id) as total_ride,sum(amount) as total_amount from  bookingdetails join driver_details on driver_details.id =bookingdetails.assigned_for where bookingdetails.transaction='Cash' and bookingdetails.accept_reject='3'  ";
                // $query = $this->db->query($sql);
                // $data['total_amount']= $query->row();

                $data["list"] = $today_orders;

                $this->load->view('view_cash_payment', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function online_payment()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $from = $this->date_filter("from");
                $to = $this->date_filter("to");
                $driver_id = (int) $this->input->post("driver_id");
                $search = '';
                if (!empty($this->input->post("search"))) {
                    $search = $this->input->post("search");
                }

                // print_r($search);die;
                $data["search"] = $search;
                $data["from"] = $from;
                $data["to"] = $to;

                $todate = date("Y-m-d");

                if ($search == '1') {
                    $today_orders = $this->home->get_online_payment("  bookingdetails.created_date = '" . $todate . "' and ", $driver_id);

                    // print_r($today_orders);die;
                } elseif ($search == '2') {
                    $today_orders = $this->home->get_online_payment("  MONTH(bookingdetails.created_date) = MONTH(NOW()) and ", $driver_id);
                    //  print_r($this->db->last_query());die;
                } elseif ($search == '3') {
                    $today_orders = $this->home->get_online_payment(" YEARWEEK(bookingdetails.created_date) = YEARWEEK(NOW()) and", $driver_id);
                } elseif ($search == '4') {
                    $today_orders = $this->home->get_online_payment("  bookingdetails.created_date >= '" . $from . "' AND bookingdetails.created_date <= '" . $to . "'  and", $driver_id);
                } else {
                    $today_orders = $this->home->get_online_payment("", $driver_id);
                }
                $data["list"] = $today_orders;

                $this->load->view('view_online_payment', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function incentive_list()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $from = $this->date_filter("from");
                $to = $this->date_filter("to");
                $driver_id = (int) $this->input->post("driver_id");
                $search = '';
                if (!empty($this->input->post("search"))) {
                    $search = $this->input->post("search");
                }

                // print_r($search);die;
                $data["search"] = $search;
                $data["from"] = $from;
                $data["to"] = $to;

                $todate = date("Y-m-d");

                if ($search == '1') {
                    $today_orders = $this->home->get_incentive_list("  wallet_transaction.date_added = '" . $todate . "' and ", $driver_id);

                    // print_r($today_orders);die;
                } elseif ($search == '2') {
                    $today_orders = $this->home->get_incentive_list("  MONTH(wallet_transaction.date_added) = MONTH(NOW()) and ", $driver_id);
                    //  print_r($this->db->last_query());die;
                } elseif ($search == '3') {
                    $today_orders = $this->home->get_incentive_list(" YEARWEEK(wallet_transaction.date_added) = YEARWEEK(NOW()) and", $driver_id);
                } elseif ($search == '4') {
                    $today_orders = $this->home->get_incentive_list("  wallet_transaction.date_added >= '" . $from . "' AND wallet_transaction.date_added <= '" . $to . "'  and", $driver_id);
                } else {
                    $today_orders = $this->home->get_incentive_list("", $driver_id);
                }
                $data["list"] = $today_orders;

                $this->load->view('incent_data_list', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function joining_bonus_list()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $from = $this->date_filter("from");
                $to = $this->date_filter("to");
                $driver_id = (int) $this->input->post("driver_id");
                $search = '';
                if (!empty($this->input->post("search"))) {
                    $search = $this->input->post("search");
                }

                // print_r($search);die;
                $data["search"] = $search;
                $data["from"] = $from;
                $data["to"] = $to;

                $todate = date("Y-m-d");

                if ($search == '1') {
                    $today_orders = $this->home->get_joining_list("  wallet_transaction.date_added = '" . $todate . "' and ", $driver_id);

                    // print_r($today_orders);die;
                } elseif ($search == '2') {
                    $today_orders = $this->home->get_joining_list("  MONTH(wallet_transaction.date_added) = MONTH(NOW()) and ", $driver_id);
                    //  print_r($this->db->last_query());die;
                } elseif ($search == '3') {
                    $today_orders = $this->home->get_joining_list(" YEARWEEK(wallet_transaction.date_added) = YEARWEEK(NOW()) and", $driver_id);
                } elseif ($search == '4') {
                    $today_orders = $this->home->get_joining_list("  wallet_transaction.date_added >= '" . $from . "' AND wallet_transaction.date_added <= '" . $to . "'  and", $driver_id);
                } else {
                    $today_orders = $this->home->get_joining_list("", $driver_id);
                }
                $data["list"] = $today_orders;

                $this->load->view('incent_data_list', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function joining_incentive()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('joining_incentive');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function referral_earned_list()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $driver_id = (int) $this->input->post("driver_id");
                $from = $this->date_filter("from");
                $to = $this->date_filter("to");
                $search = '';
                if (!empty($this->input->post("search"))) {
                    $search = $this->input->post("search");
                }

                // print_r($search);die;
                $data["search"] = $search;
                $data["from"] = $from;
                $data["to"] = $to;

                $todate = date("Y-m-d");

                if ($search == '1') {
                    $today_orders = $this->home->get_refferal("  wallet_transaction.date_added = '" . $todate . "' and ", $driver_id);

                    // print_r($today_orders);die;
                } elseif ($search == '2') {
                    $today_orders = $this->home->get_refferal("  MONTH(wallet_transaction.date_added) = MONTH(NOW()) and ", $driver_id);
                    //  print_r($this->db->last_query());die;
                } elseif ($search == '3') {
                    $today_orders = $this->home->get_refferal(" YEARWEEK(wallet_transaction.date_added) = YEARWEEK(NOW()) and", $driver_id);
                } elseif ($search == '4') {
                    $today_orders = $this->home->get_refferal("  wallet_transaction.date_added >= '" . $from . "' AND wallet_transaction.date_added <= '" . $to . "'  and", $driver_id);
                } else {
                    $today_orders = $this->home->get_refferal("", $driver_id);
                }
                $data["list"] = $today_orders;

                $this->load->view('refferal_list', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function payout()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $from = $this->date_filter("from");
                $driver_id = (int) $this->input->post("driver_id");
                $to = $this->date_filter("to");
                $search = '';
                if (!empty($this->input->post("search"))) {
                    $search = $this->input->post("search");
                }

                //  print_r($driver_id);die;
                $data["search"] = $search;
                $data["from"] = $from;
                $data["to"] = $to;

                $todate = date("Y-m-d");
                $driver_filter = $driver_id ? " assigned_for=" . $driver_id . " and" : "";

                if ($search == '1') {

                    $today_orders = $this->home->get_driver_all_earning(" bookingdetails.created_date = '" . $todate . "' and" . $driver_filter);

                    // print_r($this->db->last_query);die;
                    // print_r($today_orders);die;
                } elseif ($search == '2') {
                    $today_orders = $this->home->get_driver_all_earning("  MONTH(bookingdetails.created_date) = MONTH(NOW()) and" . $driver_filter);
                    //  print_r($this->db->last_query());die;
                } elseif ($search == '3') {
                    $today_orders = $this->home->get_driver_all_earning(" YEARWEEK(bookingdetails.created_date) = YEARWEEK(NOW()) and" . $driver_filter);
                } elseif ($search == '4') {
                    $today_orders = $this->home->get_driver_all_earning("  bookingdetails.created_date >= '" . $from . "' AND bookingdetails.created_date <= '" . $to . "' and" . $driver_filter);
                } else {
                    $today_orders = $this->home->get_driver_all_earning($driver_filter);
                }

                $data["list"] = $today_orders;

                $data['driver_list'] = $this->home->get_driver_all_earning();




                //  $data['driver_list1'] = $this->home->get_driver_all_earning();

                $data['action_token'] = $this->action_token();
                $this->load->view('payout', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function get_earning_list($param = '')
    {

        // to removes all whitespaces

        $new = str_replace('%20', ' ', $param);

        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $today_orders = $this->home->get_all_payout_data($new);

                $data["list"] = $today_orders;

                $data['new'] = $new;

                $this->load->view('payout_list', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function new_order()
    {

        $sql = "Select * from driver_details where profile_status=0 and profile_read_status !=1";
        $query = $this->db->query($sql);
        $data = $query->result_array();
        if (count($data) > 0) {
            echo count($data);
        } else {

            echo 0;
        }
    }

    public function send_notification_new($fcmMsg, $registrationIDs_chunks, $data_book)
    {
        if (empty($registrationIDs_chunks)) {
            return null;
        }
        return push_notification($fcmMsg, $registrationIDs_chunks, $data_book);
    }

    public function send_notification_new1($fcmMsg, $registrationIDs, $data = [], $android = [])
    {
        return push_notification($fcmMsg, $registrationIDs, $data);
    }


    public function searchs()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                // $query1 = $this->db->query("SELECT * FROM  surge_charge order by id desc");
                // $data = $query1->result_array();
                // foreach($data as $notification) {
                //     $rad = $notification['radius'];
                //     $lat = $notification['lat'];
                //     $lng = $notification['lang'];
                //     $vehicle_type = $notification['vehicle_type'];
                //     if($notification['is_active'] == 1) {
                //         if($notification['notify_all'] == 1) {
                //             $sql = "SELECT *, distance FROM(SELECT    *, ( 3959 * acos ( cos ( radians($lat) ) * cos( radians( latitude ) ) * cos( radians( longitude ) - radians($lng) ) + sin ( radians($lat) ) * sin( radians( latitude ) ) )) AS distance FROM driver_details) tmp WHERE   is_active = 1 AND car_type = $vehicle_type having tmp.distance <= $rad ORDER by distance";
                //         } else {
                //             $sql = "SELECT *, distance FROM(SELECT    *, ( 3959 * acos ( cos ( radians($lat) ) * cos( radians( latitude ) ) * cos( radians( longitude ) - radians($lng) ) + sin ( radians($lat) ) * sin( radians( latitude ) ) )) AS distance FROM driver_details) tmp WHERE   is_active = 1 AND car_type = $vehicle_type having tmp.distance <= $rad ORDER by distance";
                //         }
                //         $query = $this->db->query($sql);

                //         $driver =  $query->result();

                //         foreach($driver as $driver1) {
                //             $fcm_ids = $driver1->device_id;
                //             $message="Surge Active";
                //             $msg = "Hello $driver1->user_name ! $message";
                //             $fcmMsg = array(
                //                 'title' => $msg,
                //                 'body' => $msg,
                //                 'android' => array(
                //                     'channelId' => 'high_importance_channel',
                //                 ),
                //             );
                //             $this->send_notification_new($fcmMsg, $fcm_ids, $driver1);
                //         }
                //     }
                // }
                $this->load->view('searchs_p');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function review_rating()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('review_rating', array('list' => $this->admin_list->run('reviews')));
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }


    public function driver_earnings()
    {
        $this->require_page_access();
        $this->load->view('driver_earnings', array('list' => $this->admin_list->run('driver_earnings')));
    }

    public function admin_commission()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('admin_commission', array('list' => $this->admin_list->run('commission'), 'totals' => booking_state_totals($this->db)));
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function insert_search()
    {
        $data = $_POST;

        $start_time = $this->input->post('start_time');

        $end_time = $this->input->post('end_time');

        // $end_time1 = echo(strtotime($end_time));

        if ($start_time > $end_time) {

            $this->session->set_flashdata('message_name', 'Please Set Proper Time');
            redirect('admin/searchs');
        } else {
            $data['is_active'] = 1;
            $data['tue_status'] = 'Open';
            $data['created_date '] = date("Y-m-d H:i:s");
            unset($data['Save']);
            $res = $this->home->searchinsert($data);
            $this->session->set_flashdata('message_name1', 'Surge Added Succesfully');
            redirect('admin/searchs');
        }
    }

    public function edit_search()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $this->load->view('edit-search');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function updatesearch()
    {
        $data = $_POST;
        unset($data['Save']);
        // print_r($_POST);die;
        //$data['password'] = md5($this->input->post('password'));
        $user = $this->home->editsearch($data);
        //  echo $this->db->last_Query();die;
        //print_r($data);
        redirect('admin/searchs');
    }

    public function search_delete()
    {
        $data = $_POST;
        //print_r($data);exit;
        //echo $data['value'];exit;
        $delete = $this->home->deletesearch($data);
        // print_r($res);
        $this->session->set_flashdata('message_name', 'Surge Delete Succesfully');
        redirect('admin/searchs');
    }

    public function searchinsert($data)
    {
        $amount = $data['amount'];
        // $area = $data['area'];
        $location = $data['location'];
        $start_time = $data['start_time'];
        $end_time = $data['end_time'];

        //$this->db->where('title'= $title,'description'=$description);
        $this->db->insert('search', $data);
    }

    public function editsearch($data)
    {
        $id = $data['id'];
        $amount = $data['amount'];
        $location = $data['location'];
        $start_time = $data['start_time'];
        $end_time = $data['end_time'];

        $this->db->where('id', $id);
        $this->db->update('search', $data);
    }

    public function deletesearch($data)
    {

        $id = $data['id'];

        $this->db->where('id', $id);

        if ($this->db->delete('search')) {

            echo 1;
        } else {

            echo 0;
        }
    }

    public function Payment($id = '')
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $data['res'] = $this->home->get_driver_detatils($id);
                $this->load->view('add-payment', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function view_payment_details($id = '')
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                // $data['driver_list'] = $this->home->get_driver_all_earning();
                $data['userdetails'] = $this->home->get_driver_detatils_transaction($id);
                //print_r($this->db->last_query());die;
                $this->load->view('view_payment_details', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function send_payment($id = '')
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $driver_id = (int) $_POST['driver_id'];
                $query_wallet_book = $this->db->query("SELECT * FROM transaction WHERE driver_id= $driver_id Order by  id desc");

                $driver_data = $query_wallet_book->row_array();

                $todate = date("Y-m-d");
                $transfer_date = @$driver_data['last_transfer_date'];

                if (empty($transfer_date)) {
                    $transfer_date = $todate;
                } else {
                    $last_date = date('Y-m-d ', strtotime($transfer_date . ' +1 day'));
                    $transfer_date = $last_date . '-' . $todate;
                }

                date_default_timezone_set("Asia/Calcutta");
                $time = date('H:i:s');

                $data = array(
                    'driver_name' => $_POST['driver_name'],
                    'driver_id' => $_POST['driver_id'],
                    'account_number' => $_POST['account_number'],
                    'bank_name' => $_POST['bank_name'],
                    'driver_phone' => $_POST['driver_phone'],
                    'ifsc_code' => $_POST['ifsc_code'],
                    't_amount' => $_POST['t_amount'],
                    'amount' => $_POST['amount'],
                    'transfer_data' => $transfer_date,
                    'time' => $time,
                    'status' => 1,
                    'time' => $time,
                );

                $amount = $this->input->post('t_amount');

                if ($amount == 0) {

                    $this->session->set_flashdata('message_name1', 'Amount Not be less than 1');

                    redirect('admin/payout');
                } else {

                    $this->db->insert('transaction', $data);

                    $query_wallet_book = $this->db->query("SELECT * FROM wallet_transaction WHERE driver_id= $driver_id order by wallet_id desc limit 1");

                    $wallet_book_total = $query_wallet_book->row_array();
                    $total_balance_book = 0;
                    if (!empty($wallet_book_total)) {
                        $total_balance_book = $wallet_book_total['total_balance'];
                    }
                    $total_book_amo = $total_balance_book;
                    $total_book_amo = (float) $total_balance_book - (float) $_POST['t_amount'];
                    $driver_name = $_POST['driver_name'];
                    $amo = $_POST['t_amount'];
                    $userData = array(
                        'driver_id' => $driver_id,
                        'balance' => $_POST['t_amount'],
                        'Note' => "Admin Payout Amount $amo Driver $driver_name",

                        'total_balance' => $total_book_amo,
                        'time' => $time,
                        'admin_pay' => 1,
                        'date_added' => date("Y-m-d"),
                        'incentive_status' => '0',
                        'refferal_status' => '0',
                        'incentive_id' => '0',
                        'incentive_bounus_status' => '0',
                        'booking_trip' => '0',
                    );

                    $insert = $this->db->insert("wallet_transaction", $userData);

                    $t_amount = $_POST['t_amount'];
                    $amount = $_POST['amount'];

                    $final_amount = $amount - $t_amount;
                    $data_array = array('driver_balance' => $final_amount);
                    $this->db->where('id', $_POST['driver_id']);
                    $this->db->update('driver_details', $data_array);

                    if (!empty($_POST['pending'])) {
                        $id = (int) $_POST['tid'];
                        $query_wallet_book1 = $this->db->query("SELECT * FROM last_transation WHERE id= $id order by id desc limit 1");

                        $wallet_book_total = $query_wallet_book1->row_array();

                        $admin_paid_driver = $wallet_book_total['admin_paid_driver'];
                        $total_due_driver = $wallet_book_total['total_due_driver'];
                        $data_array = array(
                            'total_due_driver' => $total_due_driver - $_POST['t_amount'],
                            'admin_paid_driver' => $admin_paid_driver + $_POST['t_amount'],

                        );

                        $this->db->where('id', $id);
                        $this->db->update('last_transation', $data_array);

                        $query_wallet_book1 = $this->db->query("SELECT * FROM last_transation WHERE id= $id order by id desc limit 1");

                        $wallet_book_total = $query_wallet_book1->row_array();
                        $total_due_driver1 = $wallet_book_total['total_due_driver'];

                        if ($total_due_driver1 == '0') {
                            $data_array = array(
                                'payment_status' => '1',

                            );

                            $this->db->where('id', $id);
                            $this->db->update('last_transation', $data_array);
                        }
                    }

                    $sql_driver = "Select * from driver_details where id=$driver_id";
                    $query_driver = $this->db->query($sql_driver);
                    $driver_data = $query_driver->row();
                    $user_name = $driver_data->user_name;
                    $phone = $driver_data->phone;
                    $fcm_ids = $driver_data->device_id;
                    $msg = "Hello $user_name ! Payment Transferred Successfully";
                    $fcmMsg = array(
                        'title' => $msg,
                        'body' => $msg,
                        'android' => array(
                            'channelId' => 'high_importance_channel',
                        ),
                    );
                    $this->send_notification_new($fcmMsg, $fcm_ids, $driver_data);
                    $notify_data = array(
                        'title' => 'Payment Transfer',
                        'message' => $msg,
                        'driver_id' => $driver_id,
                    );
                    $this->db->insert('notification_message', $notify_data);
                    if (!empty($_POST['pending'])) {
                        redirect('admin/weekly_payout');
                    } else {
                        redirect('admin/payout');
                    }
                }
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function transaction_history($id = '')
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $data['res'] = $this->home->get_driver_detatils1();
                $this->load->view('payout1', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }


    public function user_transaction_history($id = '')
    {
        $this->require_page_access();

        $fixed = $id !== '' ? array('customer' => (int) $id) : array();
        $this->load->view('transaction_history', array('list' => $this->admin_list->run('transactions', $fixed)));
    }


    public function delete_taxies($id = "")
    {
        $data = $_POST;
        $user = $this->home->delete_taxies($id);
        redirect('admin/add_taxi');
    }

    public function delete_city_setup($id = "")
    {
        $data = $_POST;
        $user = $this->home->delete_city_setup($id);
        redirect('admin/city_to_city');
    }

    public function delete_hourly($id = "")
    {
        $data = $_POST;
        $user = $this->home->delete_hourly($id);
        redirect('admin/fair_hourly_based');
    }

    public function send_notification_approve()
    {
        $message = $_POST['message'];
        $ids = (int) $_POST['driver_id'];
        $data = $this->db->query("UPDATE driver_details SET profile_status='2' WHERE id = " . $ids);

        $sql_driver = "Select * from driver_details where id=$ids";
        $query_driver = $this->db->query($sql_driver);
        $driver_data = $query_driver->row();
        $user_name = $driver_data->user_name;
        $phone = $driver_data->phone;
        $fcm_ids = $driver_data->device_id;
        $message = $message;
        $msg = "Hello $user_name ! $message";
        $fcmMsg = array(
            'title' => $msg,
            'body' => $msg,
            'android' => array(
                'channelId' => 'high_importance_channel',
            ),
        );
        $this->send_notification_new($fcmMsg, $fcm_ids, $driver_data);
        $notify_data = array(
            'title' => 'Profile Reject',
            'message' => $msg,
            'driver_id' => $ids,
        );
        $this->db->insert('notification_message', $notify_data);
        redirect('admin/view_driver_status');
    }

    public function schedule($id = "")
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                $data = [];
                if ($id) {
                    $data['edit'] = $this->db->query('SELECT * FROM `schedules` WHERE `id` =' . (int) $id)->row_array();
                }

                $this->load->view('schedule', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function update_schedule($id = "")
    {
        $data = $_POST;

        $taxi = $this->home->addSchedule($data, $id);
        if ($taxi == 1) {
            $this->session->set_flashdata('message', array(
                'message' => 'Deleted Successfully',
                'class' => 'success',
            ));
            redirect(base_url() . 'admin/schedule');
        } else {
            $this->session->set_flashdata('message', array(
                'message' => "You don't have permission to access.",
                'class' => 'danger',
            ));
        }
        redirect(base_url() . 'admin/schedule');
    }

    public function delete_schedule($id = "")
    {
        if ($this->home->deleteSchedule($id)) {
            $this->session->set_flashdata('message', array(
                'message' => 'Deleted Successfully',
                'class' => 'success',
            ));
            redirect('admin/schedule');
        } else {
            $this->session->set_flashdata('message', array(
                'message' => "You don't have permission to access.",
                'class' => 'danger',
            ));
            redirect('admin/schedule');
        }
    }

    public function get_driver_lists()
    {
        $vehicle_type = $this->input->get('vehicle_type');
        $lists = $this->home->getDrivers(['driver_details.car_type' => $vehicle_type, 'wallet_transaction.incentive_bounus_status' => '1']);
        echo json_encode($lists, JSON_HEX_TAG);
    }

    public function rental_booking()
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $sql = "select driver_details.*,bookingdetails.*,driver_details.id as driver_id from bookingdetails join driver_details on driver_details.id=bookingdetails.assigned_for where   pickup_date='" . date('Y-m-d') . "' and booking_type='Rental Booking' order by bookingdetails.id desc";
                $query = $this->db->query($sql);
                $boookings = $query->result();

                foreach ($boookings as $book) {



                    date_default_timezone_set("Asia/Calcutta");

                    $pickup_time = $book->start_time;

                    $current_time = date("H:i");

                    $time1 = new DateTime($pickup_time);
                    $time2 = new DateTime($current_time);
                    $timediff = $time1->diff($time2);

                    $hour = $timediff->format('%h');


                    $date1 = date('H:i', strtotime('-15 minutes' . $pickup_time));

                    $date2 = date('H:i', strtotime('-30 minutes' . $pickup_time));

                    $date3 = date('H:i', strtotime('-45 minutes' . $pickup_time));

                    $date4 = date('H:i', strtotime('-1 hour' . $pickup_time));


                    if ($current_time == $date1 || $current_time == $date2 || $current_time == $date3 || $current_time == $date4) {

                        $sql_driver = "Select * from userdetails where id=$book->user_id";

                        $query_driver = $this->db->query($sql_driver);
                        $user_data = $query_driver->row();

                        $user_id = $user_data->id;
                        $fcm_ids = $user_data->device_id;
                        $name = $user_data->username;
                        $title = "Ride Start $pickup_time ";
                        $msg = "Hello $name Ride Start $pickup_time";
                        $fcmMsg = [
                            "title" => $title,
                            "body" => $msg,
                            "sound" => "test.mp3",

                            "android" => [
                                "channelId" => "high_importance_channel",
                                "importance" => "high",
                                "priority" => "high",
                            ],
                        ];

                        $this->send_notification_new($fcmMsg, $fcm_ids, $user_data);

                        $sql_driver = "Select * from driver_details where id=$book->driver_id";
                        $query_driver = $this->db->query($sql_driver);
                        $driver_data = $query_driver->row();

                        // print_r($driver_data);die;
                        $driver_id = $driver_data->id;
                        $fcm_ids = $driver_data->device_id;
                        $name1 = $driver_data->user_name;
                        $title = "Ride Start $pickup_time ";
                        $msg = "Hello $name1 Ride Start $pickup_time";
                        $fcmMsg = [
                            "title" => $title,
                            "body" => $msg,
                            "sound" => "test.mp3",

                            "android" => [
                                "channelId" => "high_importance_channel",
                                "importance" => "high",
                                "priority" => "high",
                            ],
                        ];

                        //   $noti = [
                        //       "title" => $title,
                        //       "message" => $msg,
                        //       "driver_id" => @$driver_id,

                        //   ];
                        //   $this->db->insert("notification_message", $noti);
                        $this->send_notification_new($fcmMsg, $fcm_ids, $driver_data);
                    }
                }
                $this->load->view('admin_rantal_booking');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function intercity_booking()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('admin-intercity_booking');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function sharing_type()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('sharing_type');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function edit_shareIng_charge($id = "")
    {
        $sql = "Select * from sharing_charge where id=" . (int) $id;
        $query = $this->db->query($sql);
        $template['inc'] = $query->row_array();
        $this->load->view('edit_shareIng_charge', $template);
    }

    public function update_charge()
    {

        if ($_POST) {
            $data = $this->input->post();
        }
        unset($data['submit']);

        $result = $this->home->update_charge($data);
        //echo  $this->db->last_query();die;
        if ($result === 1) {

            $this->session->set_flashdata('item', array(
                'message' => 'Update Successfully',
                'class' => 'success',
            ));
            $d = $d = $this->session->flashdata('item');
            redirect('admin/sharing_type');
        } else {
            $this->session->set_flashdata('item', array(
                'message' => 'Server Error',
                'class' => 'error',
            ));

            $d = $this->session->flashdata('item');
            redirect('admin/sharing_type');
        }
    }

    public function view_map($id = "")
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $this->data['vendors'] = $this->db->select('*')->where('driver_details.is_active', '1')->where('driver_details.online_ofline', '1')->where('driver_details.device_id !=', '')->group_by('driver_details.id')->get('driver_details')->result_array();

            $this->data['id'] = $id;
            $this->load->view('view_map', $this->data);
        } else {
            redirect('admin/index');
        }
        // $this->load->view('admin/pages/' . TABLES . 'view-map');
    }

    public function payment_request()
    {
        $this->require_page_access();

        $this->load->view('payment_request', array(
            'list' => $this->admin_list->run('withdrawals'),
            'action_token' => $this->action_token(),
        ));
    }

    /**
     * A pending withdrawal request with its account, or a redirect when it was already processed.
     * Customer requests carry user_id, driver requests carry driver_id.
     */
    private function pending_withdrawal($id)
    {
        $request = $this->db->where('id', (int) $id)->where('status', '0')->get('send_widraw')->row_array();
        $is_user = !empty($request) && empty($request['driver_id']);
        $account = array();
        if (!empty($request)) {
            $account = $is_user
                ? $this->db->select('id, username as user_name, device_id, wallet_amount')->where('id', $request['user_id'])->get('userdetails')->row_array()
                : $this->db->select('id, user_name, device_id, wallet_amount')->where('id', $request['driver_id'])->get('driver_details')->row_array();
        }

        if (empty($account)) {
            $this->session->set_flashdata('item', array(
                'message' => 'This payment request was already processed.',
                'class' => 'error',
            ));
            redirect('admin/payment_request');
        }

        return array('amount' => $request['amount'], 'account' => $account, 'key' => $is_user ? 'user_id' : 'driver_id', 'table' => $is_user ? 'userdetails' : 'driver_details');
    }

    /**
     * Closes a request only while it is still pending, so a double click cannot process it twice.
     */
    private function close_withdrawal($id, $data)
    {
        // added_date is ON UPDATE CURRENT_TIMESTAMP: keep the date of the request
        $this->db->set('added_date', 'added_date', false);
        $this->db->where('id', (int) $id)->where('status', '0')->update('send_widraw', $data);
        if ($this->db->affected_rows() == 0) {
            $this->db->trans_complete();
            $this->pending_withdrawal($id);
        }

        return true;
    }

    /**
     * Wallet entry with the same fields as the request entry of the API: "balance" is the wallet after it.
     */
    private function add_withdrawal_entry($request, $note, $sign, $cr_dr = null)
    {
        date_default_timezone_set("Asia/Calcutta");
        $now = date('Y-m-d H:i:s');

        $this->db->insert('wallet_transaction', array(
            $request['key'] => $request['account']['id'],
            'balance' => $this->db->select('wallet_amount')->where('id', $request['account']['id'])->get($request['table'])->row('wallet_amount'),
            'txn_amount' => $request['amount'],
            'cr_dr' => $cr_dr,
            'sign' => $sign,
            'txn_date' => $now,
            'date_modified' => $now,
            'Note' => $note,
            'incentive_status' => 0,
            'booking_trip' => 0,
            'admin_pay' => 0,
            'incentive_bounus_status' => 0,
            'time' => substr($now, 11),
            'date_added' => substr($now, 0, 10),
        ));
    }

    public function payment_request_approved($id, $driver_id = '')
    {
        $this->require_action_post('admin/payment_request');
        $request = $this->pending_withdrawal($id);

        $data = array(
            'status' => '1',
        );

        $res = $this->close_withdrawal($id, $data);



        $fcm_ids[] = $request["account"]["device_id"];
        $name = $request["account"]["user_name"];
        $title = "Withdrawal Request";
        $msg = "Hello $name Your Withdrawal Request Approved";
        $fcmMsg = [
            "title" => $title,
            "body" => $msg,
            "type" => 'payment request',
            "sound" => "test.mp3",
            // "android" => [
            //     "channelId" => "high_importance_channel",
            //     "importance" => "high",
            //     "priority" => "high",
            // ],
        ];

        $noti = [
            "title" => $title,
            "message" => $msg,
            $request["key"] => $request["account"]["id"],

        ];
        $this->db->insert("notification_message", $noti);

        $yo = $this->send_notification_new1($fcmMsg, $fcm_ids, []);






        // the money was already debited when the driver sent the request, so no cr_dr here
        $this->add_withdrawal_entry($request, 'Withdrawal Request Approved by Admin', '-');
        if ($res) {
            $this->session->set_flashdata('item', array(
                'message' => 'Payment Request Approved',
                'class' => 'success',
            ));
            $d = $d = $this->session->flashdata('item');
            redirect('admin/payment_request');
        }
        echo json_encode($response, JSON_HEX_TAG);
        exit();
    }

    public function payment_request_disapproved($id, $driver_id = '')
    {
        $this->require_action_post('admin/payment_request');

        $request = $this->pending_withdrawal($id);
        $amount = $request['amount'];

        $data = array(
            'status' => '2',
        );

        $this->db->trans_start();
        $res = $this->close_withdrawal($id, $data);
        $this->db->query("UPDATE " . $request['table'] . " SET wallet_amount = ROUND(COALESCE(wallet_amount, 0) + ?, 2) WHERE id = ?", array($amount, $request['account']['id']));
        $this->add_withdrawal_entry($request, 'Withdrawal Request Disapproved by Admin', '+', '+1');
        $this->db->trans_complete();

        $fcm_ids = $request["account"]["device_id"];
        $name = $request["account"]["user_name"];
        $title = "Withdrawal Request";
        $msg = "Hello $name Your Withdrawal Request Disapproved";
        $fcmMsg = [
            "title" => $title,
            "body" => $msg,
            "sound" => "test.mp3",

            "android" => [
                "channelId" => "high_importance_channel",
                "importance" => "high",
                "priority" => "high",
            ],
        ];

        $noti = [
            "title" => $title,
            "message" => $msg,
            $request["key"] => $request["account"]["id"],

        ];
        $this->db->insert("notification_message", $noti);
        $this->send_notification_new($fcmMsg, $fcm_ids, $data);


        if ($res) {
            $this->session->set_flashdata('item', array(
                'message' => 'Payment Request Disapproved',
                'class' => 'success',
            ));
            $d = $d = $this->session->flashdata('item');
            redirect('admin/payment_request');
        }
        echo json_encode($response, JSON_HEX_TAG);
        exit();
    }

    // public function send_reply()
    // {


    //     $id = $this->input->post('id');
    //     $name = $this->input->post('name');
    //     $email = $this->input->post('email');
    //     $message = $this->input->post('reply_message');

    //     $contact_details = $this->db->where('id', $id)->get('contact_details')->row_array();

    //     $message_with_history = $contact_details['reply_message'] != "" ? $contact_details['reply_message'] . '|' . $message : $message;
    //     $this->db->set('reply_message', $message_with_history)->where('id', $id)->update('contact_details');



    //     $user = $this->db->select('id, device_id')->where('email', $email)->get('userdetails')->row_array();
    //     $driver = $this->db->select('id, device_id')->where('email', $email)->get('driver_details')->row_array();

    //     if (!empty($user)) {
    //         $fcm_ids = $user['device_id'];
    //     }

    //     if (!empty($driver)) {
    //         $fcm_ids = $driver['device_id'];
    //     }

    //     $title = "Feedback reply";
    //     $msg = "Hello $name, " . $message;
    //     $fcmMsg = [
    //         "title" => $title,
    //         "body" => $msg,
    //         "sound" => "test.mp3",
    //         "sound_check" => "true",
    //         "type" => "feedback_reply",
    //         "android" => [
    //             "channelId" => "high_importance_channel",
    //             "importance" => "high",
    //             "priority" => "high",

    //         ],
    //     ];

    //     $noti = [
    //         "title" => $title,
    //         "message" => $msg,
    //         "driver_id" => isset($user['id']) ? $user['id'] : $driver['id'],
    //     ];
    //     $this->db->insert("notification_message", $noti);

    //     $this->send_notification_new1($fcmMsg, $fcm_ids, []);

    //     $this->session->set_flashdata('item', array(
    //         'message' => 'Reply sent success',
    //         'class' => 'success',
    //     ));
    //     redirect('admin/support_message');
    // }

    // public function send_reply()
    // {
    //     $id = $this->input->post('id');
    //     $name = $this->input->post('name');
    //     $email = $this->input->post('email');
    //     $message = $this->input->post('reply_message');
    //     $user_type = $this->input->post('user_type', true) ?: 'user';

    //     if (empty($id) || empty($name) || empty($email) || empty($message)) {
    //         $this->output
    //             ->set_content_type('application/json')
    //             ->set_output(json_encode([
    //                 'success' => false,
    //                 'message' => 'All fields are required'
    //             ]));
    //         return;
    //     }

    //     try {
    //         $this->db->trans_start();

    //         $reply_data = [
    //             'contact_id' => $id,
    //             'reply_message' => $message,
    //             'replied_by' => $this->session->userdata('admin_id'),
    //             'user_type' => 'admin',
    //             'created_at' => date('Y-m-d H:i:s')
    //         ];
    //         $this->db->insert('contact_replies', $reply_data);

    //         $fcm_ids = null;
    //         $user_id = null;

    //         if ($user_type == 'user') {
    //             $user = $this->db->select('id, device_id')->where('email', $email)->get('userdetails')->row_array();
    //             if (!empty($user)) {
    //                 $fcm_ids = $user['device_id'];
    //                 $user_id = $user['id'];
    //             }
    //         } else if ($user_type == 'driver') {
    //             $driver = $this->db->select('id, device_id')->where('email', $email)->get('driver_details')->row_array();
    //             if (!empty($driver)) {
    //                 $fcm_ids = $driver['device_id'];
    //                 $user_id = $driver['id'];
    //             }
    //         }

    //         $title = "Feedback reply";
    //         $msg = "Hello $name, " . $message;
    //         $fcmMsg = [
    //             "title" => $title,
    //             "body" => $msg,
    //             "sound" => "test.mp3",
    //             "sound_check" => "true",
    //             "type" => "feedback_reply",

    //         ];

    //         $noti = [
    //             'title'     => $title ?? 'Notification',
    //             'message'   => $msg ?? '',
    //             'user_id'   => $user_id ?? null,
    //             'driver_id' => $driver['id'] ?? null,
    //         ];

    //         $this->db->insert("notification_message", $noti);

    //         if (!empty($fcm_ids)) {
    //             $this->send_notification_new1($fcmMsg, $fcm_ids, []);
    //         }

    //         $this->db->trans_complete();

    //         if ($this->db->trans_status() === FALSE) {
    //             throw new Exception('Database transaction failed');
    //         }

    //         $this->output
    //             ->set_content_type('application/json')
    //             ->set_output(json_encode([
    //                 'success' => true,
    //                 'message' => 'Reply sent successfully'
    //             ]));
    //     } catch (Exception $e) {
    //         $this->output
    //             ->set_content_type('application/json')
    //             ->set_output(json_encode([
    //                 'success' => false,
    //                 'message' => 'Error: ' . $e->getMessage()
    //             ]));
    //     }
    // }

    public function send_reply()
    {
        // Prevent any output before JSON
        ob_clean();

        $id = $this->input->post('id');
        $name = $this->input->post('name');
        $email = $this->input->post('email');
        $message = $this->input->post('reply_message');
        $user_type = $this->input->post('user_type', true) ?: 'user';

        if (empty($id) || empty($name) || empty($email) || empty($message)) {
            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'success' => false,
                    'message' => 'All fields are required'
                ]));
            return;
        }

        try {
            $this->db->trans_start();

            $reply_data = [
                'contact_id' => $id,
                'reply_message' => $message,
                'replied_by' => $this->session->userdata('admin_id'),
                'user_type' => 'admin',
                'created_at' => date('Y-m-d H:i:s')
            ];
            $this->db->insert('contact_replies', $reply_data);

            $fcm_ids = [];
            $user_id = null;
            $driver_id = null;

            if ($user_type == 'user') {
                $user = $this->db->where('email', $email)->get('userdetails')->row_array();
                if (!empty($user)) {
                    $fcm_ids[] = $user['device_id'];
                    $user_id = $user['id'];
                }
            } else if ($user_type == 'driver') {
                $driver = $this->db->where('email', $email)->get('driver_details')->row_array();
                if (!empty($driver)) {
                    $fcm_ids[] = $driver['device_id'];
                    $driver_id = $driver['id'];
                }
            }

            $title = "Feedback reply";
            $msg = "Hello $name, " . $message;
            $fcmMsg = [
                "title" => $title,
                "body" => $msg,
                "sound" => "test.mp3",
                "sound_check" => "true",
                "type" => "feedback_reply",
            ];

            $noti = [
                'title'     => $title ?? 'Notification',
                'message'   => $msg ?? '',
                'user_id'   => $user_id ?? null,
                'driver_id' => $driver_id ?? null,
            ];

            $this->db->insert("notification_message", $noti);


            if (!empty($fcm_ids)) {
                // Make sure this method exists and doesn't output anything
                // if (method_exists($this, 'send_notification_new1')) {
                //     $this->send_notification_new1($fcmMsg, $fcm_ids, []);
                // }
                // if (method_exists($this, 'send_notification_new1')) {
                $test = $this->send_notification_new1($fcmMsg, $fcm_ids, []);


                // }
            }

            $this->db->trans_complete();

            if ($this->db->trans_status() === FALSE) {
                throw new Exception('Database transaction failed');
            }

            // Clear any output and send clean JSON
            ob_clean();
            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'success' => true,
                    'message' => 'Reply sent successfully'
                ]));
        } catch (Exception $e) {
            $this->db->trans_rollback();
            ob_clean();
            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'success' => false,
                    'message' => 'Error: ' . $e->getMessage()
                ]));
        }
    }

    // public function get_conversation($contact_id)
    // {
    //     $contact = $this->db->where('id', $contact_id)->get('contact_details')->row_array();

    //     $replies = $this->db->where('contact_id', $contact_id)
    //         ->order_by('created_at', 'ASC')
    //         ->get('contact_replies')
    //         ->result_array();

    //     if (empty($replies) && !empty($contact['reply_message'])) {
    //         $old_replies = explode('|', $contact['reply_message']);
    //         $replies = [];
    //         foreach ($old_replies as $reply) {
    //             if (!empty(trim($reply))) {
    //                 $replies[] = [
    //                     'reply_message' => trim($reply),
    //                     'created_at' => $contact['created_at']
    //                 ];
    //             }
    //         }
    //     }

    //     $this->output
    //         ->set_content_type('application/json')
    //         ->set_output(json_encode([
    //             'success' => true,
    //             'data' => [
    //                 'original' => $contact,
    //                 'replies' => $replies
    //             ]
    //         ]));
    // }


    public function get_conversation($contact_id)
    {
        $contact = $this->db
            ->where('id', $contact_id)
            ->where("(booking_id IS NULL OR booking_id = '' OR booking_id = 0)")
            ->get('contact_details')
            ->row_array();



        if (!$contact) {
            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'success' => false,
                    'message' => 'Conversation not found'
                ]));
            return;
        }

        $replies = $this->db->where('contact_id', $contact_id)
            ->where("(booking_id IS NULL OR booking_id = '' OR booking_id = 0)")
            ->order_by('created_at', 'ASC')
            ->get('contact_replies')
            ->result_array();

        if (empty($replies) && !empty($contact['reply_message'])) {
            $old_replies = explode('|', $contact['reply_message']);
            $replies = [];
            foreach ($old_replies as $index => $reply) {
                if (!empty(trim($reply))) {
                    $replies[] = [
                        'id' => $index + 1,
                        'reply_message' => trim($reply),
                        'user_type' => 'admin',
                        'created_at' => $contact['created_at']
                    ];
                }
            }
        }

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'success' => true,
                'data' => [
                    'original' => $contact,
                    'replies' => $replies
                ]
            ]));
    }


    public function refresh_chat_list()
    {
        $this->load->view('partials/support_items', array('list' => $this->admin_list->run('support')));
    }



    public function first_reject()
    {

        $message = $_POST['message'];
        $ids = (int) $_POST['driver_id'];
        //$data=$this->db->query("UPDATE driver_details SET profile_status='2' WHERE id = " .$ids );

        $sql_driver = "Select * from driver_details where id=$ids";
        $query_driver = $this->db->query($sql_driver);
        $driver_data = $query_driver->row();

        $user_name = $driver_data->user_name;
        $phone = $driver_data->phone;
        $fcm_ids = $driver_data->device_id;
        $message = $message;
        $msg = "Hello $user_name ! $message";
        $fcmMsg = array(
            'title' => 'Profile Reject',
            'body' => $msg,
            'android' => array(
                'channelId' => 'high_importance_channel',
            ),
        );

        $this->send_notification_new($fcmMsg, $fcm_ids, $driver_data);
        date_default_timezone_set("Asia/Calcutta");

        $data = array('is_active' => '1', 'reject' => '1', 'profile_status' => '2');

        $this->db->where('id', $ids);
        $this->db->update('driver_details', $data);

        $date = date('Y-m-d H:i:s');
        $notify_data = array(
            'title' => 'Profile Reject',
            'message' => $msg,
            'driver_id' => $ids,
            'added_notify_date' => $date,
            'noti_id' => '1',
        );
        $this->db->insert('notification_message', $notify_data);
        redirect('admin/view_driver');
    }

    public function joining_incentive_user()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $this->load->view('promo_bouns');
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function city($id = '')
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();

            if (($this->session->userdata('role-admin') == 'admin')) {
                $data['car_details'] = $this->home->getAllCarmodel();

                $data['city'] = $this->home->get_city($id);



                $data['list'] = $this->admin_list->run('cities');
                $this->load->view('city_list', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }


    public function pricing($id = '')
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();

            if (($this->session->userdata('role-admin') == 'admin')) {

                $data['city'] = $this->home->get_pricing($id);
                //  print_r($data['city']);die;
                $this->load->view('pricing_list', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function edit_pricing($id = '')
    {
        // print_r($_POST);die;
        $id = $_GET['edit_id'];
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();

            if (($this->session->userdata('role-admin') == 'admin')) {

                $data['city'] = $this->home->get_pricing($id);
                //  print_r($data['city']);die;
                $this->load->view('edit_pricing_list', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    // public function add_city()
    // {
    //     if (empty($_POST['name'])) {

    //         $this->session->set_flashdata('message_name', 'Name is Required');
    //         redirect('admin/city');
    //     } else {

    //         if (!empty($_POST['id'])) {

    //             $data = array('name' => $_POST['name'], 'status' => '1');

    //             $this->db->where('id', $_POST['id']);
    //             $result = $this->db->update('city', $data);

    //             if ($result == 1) {

    //                 $this->session->set_flashdata('message_name', 'Added Successfully');
    //                 redirect('admin/city');
    //             } else {

    //                 $this->session->set_flashdata('message_name', 'Server Error');

    //                 redirect('admin/city');
    //             }
    //         } else {
    //             if ($_POST) {
    //                 $data = $this->input->post();
    //             }

    //             $data = array('name' => $_POST['name'], 'status' => '1');

    //             $result = $this->db->insert('city', $data);

    //             if ($result == 1) {

    //                 $this->session->set_flashdata('message_name', 'Added Successfully');
    //                 redirect('admin/city');
    //             } else {

    //                 $this->session->set_flashdata('message_name', 'Server Error');

    //                 redirect('admin/city');
    //             }
    //         }
    //     }
    // }

    //  public function add_city()
    // {
    //     $city_name = trim(strtolower($_POST['name'] ?? ''));
    //     $city_id   = $_POST['id'] ?? null;



    //     if (empty($city_name)) {
    //         $this->session->set_flashdata('message_name', 'City name is required');
    //         redirect('admin/city');
    //         return;
    //     }

    //     $this->db->from('city');
    //     $this->db->where('LOWER(name)', $city_name);
    //     $this->db->where('status', '1');

    //     if (!empty($city_id)) {
    //         $this->db->where('id !=', $city_id);
    //     }

    //     $existing_city = $this->db->get()->row();



    //     if ($existing_city) {
    //         $this->session->set_flashdata(
    //             'message_name',
    //             'City "' . ucfirst($city_name) . '" already exists!'
    //         );
    //         redirect('admin/city');
    //         return;
    //     }

    //     $data = [
    //         'name'          => ucfirst($city_name),
    //         'hourly_rate'   => $_POST['hourly_rate'] ?? 0,
    //         'overtime_rate' => $_POST['overtime_rate'] ?? 0,
    //         'night_rate'    => $_POST['night_rate'] ?? 0,
    //         'status'        => '1'
    //     ];

    //     if (!empty($city_id)) {
    //         $this->db->where('id', $city_id);
    //         $result = $this->db->update('city', $data);
    //         $message = 'City updated successfully!';
    //     } else {
    //         $result = $this->db->insert('city', $data);
    //         $message = 'City added successfully!';
    //     }

    //     if ($result) {
    //         $this->session->set_flashdata('message_name', $message);
    //     } else {
    //         $this->session->set_flashdata('message_name', 'Server error, please try again.');
    //     }

    //     redirect('admin/city');
    // }
    public function add_city()
    {
        $city_name    = trim(strtolower($_POST['name'] ?? ''));
        $city_id      = $_POST['id'] ?? null;
        $car_model_id = $_POST['car_model'] ?? null;

        if (empty($city_name)) {
            $this->session->set_flashdata('message_name1', 'City name is required');
            redirect('admin/city');
            return;
        }

        if (empty($car_model_id)) {
            $this->session->set_flashdata('message_name1', 'Vehicle is required');
            redirect('admin/city');
            return;
        }


        $problem = '';
        foreach (array('hourly_rate' => 'hourly rate', 'overtime_rate' => 'overtime rate', 'night_rate' => 'night rate', 'per_km_charge' => 'per KM charge') as $field => $label) {
            $rate = trim((string) $this->input->post($field));
            if ($rate !== '' && (!is_numeric($rate) || $rate < 0 || $rate > 100000)) {
                $problem = 'Please enter a valid ' . $label . '.';
            }
        }
        if ($this->db->where('id', (int) $car_model_id)->count_all_results('car_model') == 0) {
            $problem = 'Vehicle is required';
        }
        if ($problem !== '') {
            $this->session->set_flashdata('message_name1', $problem);
            redirect('admin/city');
            return;
        }

        $this->db->from('city');
        $this->db->where('LOWER(TRIM(name))', $city_name);
        $this->db->where('car_model_id', $car_model_id);
        $this->db->where('status', '1');

        if (!empty($city_id)) {
            $this->db->where('id !=', $city_id);
        }

        $existing_city = $this->db->get()->row();

        if ($existing_city) {
            $this->session->set_flashdata(
                'message_name1',
                'City "' . ucfirst($city_name) . '" with selected Vehicle and Trip Type already exists!'
            );
            redirect('admin/city');
            return;
        }


        $data = [
            'name'          => ucfirst($city_name),
            'car_model_id'  => $car_model_id,
            'hourly_rate'   => $_POST['hourly_rate'] ?? 0,
            'overtime_rate' => $_POST['overtime_rate'] ?? 0,
            'night_rate'    => $_POST['night_rate'] ?? 0,
            'per_km_rate'    => $_POST['per_km_charge'] ?? 0
        ];

        if (!empty($city_id)) {
            $this->db->where('id', $city_id);
            $result  = $this->db->update('city', $data);
            $message = 'Updated successfully!';
        } else {
            $data['status'] = '1';
            $result  = $this->db->insert('city', $data);
            $message = 'Added successfully!';
        }

        if ($result) {
            $this->session->set_flashdata('message_name', $message);
        } else {
            $this->session->set_flashdata('message_name', 'Server error, please try again.');
        }

        redirect('admin/city');
    }




    public function assign_driver()
    {
        $booking_id  = $this->input->post('booking_id');
        $driver_id  = $this->input->post('driver_id');

        if (empty($booking_id) || empty($driver_id)) {
            redirect('admin/pointview');
        }

        date_default_timezone_set("Asia/Calcutta");
        // same state as when the driver accepts the ride in the app
        $data = [
            'accept_reject' => 1,
            'assigned_for' => $driver_id,
            'driver_id' => $driver_id,
            'date_added' => date('Y-m-d H:i:s')
        ];
        // Same rules as when the driver accepts in the app (api/application/models/Ride_rules_model.php)
        $this->db->trans_begin();
        $problem = $this->driver_cannot_take_ride($driver_id, $booking_id);
        if ($problem === '') {
            $this->db->where('id', $booking_id)->where_in('accept_reject', [0, 5])
                ->where_not_in('status', ['Cancelled', 'complete'])->update('bookingdetails', $data);
            if ($this->db->affected_rows() == 0) {
                $problem = 'This ride has already been accepted, completed or cancelled.';
            }
        }
        if ($problem === '') {
            $this->db->where(['booking_id' => $booking_id, "delete_status" => 0])->update('notification_message', ["delete_status" => 1, "assigned_by" => 1, 'driver_id' => $driver_id]);
        }
        if ($problem !== '' || $this->db->trans_status() === false) {
            $this->db->trans_rollback();
            $this->session->set_flashdata('assign_error', $problem !== '' ? $problem : 'Server Error');
        } else {
            $this->db->trans_commit();
        }
        redirect($_SERVER['HTTP_REFERER']);
    }

    // Returns why the driver cannot be given a ride, or '' when they can. Call inside a transaction.
    private function driver_cannot_take_ride($driver_id, $booking_id)
    {
        $driver = $this->db->query("SELECT is_active, is_block, reject, profile_status, is_verified, driving_expire FROM driver_details WHERE id = ? FOR UPDATE", [(int) $driver_id])->row_array();
        if (empty($driver)) {
            return 'Driver not found.';
        }
        // Approving a rejected profile sets profile_status to 1 but leaves reject at 1
        $rejected = $driver['profile_status'] == 2 || ($driver['reject'] == 1 && $driver['profile_status'] != 1);
        if ($driver['is_active'] != 1 || $driver['is_block'] == 1 || $rejected) {
            return 'This driver is inactive, blocked or rejected.';
        }
        if ($driver['driving_expire'] > '1900-01-01' && $driver['driving_expire'] < date('Y-m-d')) {
            return 'The driving licence of this driver has expired.';
        }
        // Ride_rules_model::LICENCE_TO_CHECK of the API
        if ($driver['is_verified'] == 2) {
            return 'This driver has renewed an expired driving licence. Please compare the date with the photo and set "Is Verified" to Yes first.';
        }
        $ride = $this->db->query("SELECT drop_date FROM bookingdetails WHERE id = ?", [(int) $booking_id])->row_array();
        if ($driver['driving_expire'] > '1900-01-01' && $ride && $driver['driving_expire'] < (string) $ride['drop_date']) {
            return 'The driving licence of this driver expires before the end of this ride.';
        }
        $active = $this->db->query("SELECT id FROM bookingdetails WHERE assigned_for = ? AND accept_reject IN (1, 6) AND status NOT IN ('Cancelled', 'complete') LIMIT 1", [(string) (int) $driver_id])->row_array();
        if (!empty($active)) {
            return 'This driver already has an active ride (Booking ID ' . $active['id'] . ').';
        }
        return '';
    }
    public function add_price()
    {
        // print_r($_POST);die;
        if (empty($_POST['title'])) {

            $this->session->set_flashdata('message_name', 'Title is Required');
            redirect('admin/pricing');
        } elseif (empty($_POST['price'])) {
            $this->session->set_flashdata('message_name', 'Price is Required');
            redirect('admin/pricing');
        } else {

            if (!empty($_POST['id'])) {

                $data = array(
                    'title' => $_POST['title'],
                    'price' => $_POST['price'],

                );

                $this->db->where('id', $_POST['id']);
                $result = $this->db->update('pricing', $data);

                // print_r($this->db->last_query());die;
                if ($result == 1) {

                    $this->session->set_flashdata('message_name', 'Added Successfully');
                    redirect('admin/pricing');
                } else {

                    $this->session->set_flashdata('message_name', 'Server Error');

                    redirect('admin/pricing');
                }
            } else {
                if ($_POST) {
                    $data = $this->input->post();
                }

                $data = array(
                    'title' => $_POST['title'],
                    'price' => $_POST['price'],

                );

                $result = $this->db->insert('pricing', $data);

                // $result = $this->home->add_city($data);

                // print_r($this->db->last_query());die;
                if ($result == 1) {

                    $this->session->set_flashdata('Price', 'Added Successfully');
                    redirect('admin/pricing');
                } else {

                    $this->session->set_flashdata('Price', 'Server Error');

                    redirect('admin/pricing');
                }
            }
        }
    }


    public function delete_city($id = '')
    {

        // Rates that bookings or customers refer to stay; "Inactive" takes them out of use
        $city = $this->db->where('id', (int) $id)->get('city')->row_array();
        if (!$city) {
            $this->session->set_flashdata('message_name1', 'This city does not exist any more.');
            redirect('admin/city');
        }
        $used = $this->db->query(
            "SELECT (SELECT COUNT(*) FROM bookingdetails WHERE city_id = ? OR (LOWER(TRIM(city_name)) = LOWER(TRIM(?)) AND vehicle_id = ?)) AS bookings,
                (SELECT COUNT(*) FROM userdetails WHERE city_id = ?) AS customers",
            array((int) $id, $city['name'], (string) $city['car_model_id'], (string) (int) $id)
        )->row_array();
        if ($used['bookings'] > 0 || $used['customers'] > 0) {
            $this->session->set_flashdata('message_name1', $city['name'] . ' (ID ' . (int) $id . ') is used by ' . (int) $used['bookings'] . ' bookings and ' . (int) $used['customers'] . ' customers, so it was not deleted. Set it to Inactive instead.');
            redirect('admin/city');
        }

        $this->db->where('id', (int) $id);
        $result = $this->db->delete('city');
        if ($result == 1) {

            $this->session->set_flashdata('message_name', 'Delete Successfully');
            redirect('admin/city');
        } else {

            $this->session->set_flashdata('message_name', 'Server Error');

            redirect('admin/city');
        }
    }

    public function delete_price($id = '')
    {

        $this->db->where('id', $id);
        $result = $this->db->delete('pricing');
        if ($result == 1) {

            $this->session->set_flashdata('message_name', 'Delete Successfully');
            redirect('admin/pricing');
        } else {

            $this->session->set_flashdata('message_name', 'Server Error');

            redirect('admin/pricing');
        }
    }

    public function weekly_pay_out()
    {
        $this->require_action_post('admin/payout');
        if ($this->db->like('crated_at', date('Y-m-d'), 'after')->count_all_results('last_transation') > 0) {
            $this->session->set_flashdata('message_name1', 'The weekly payout was already recorded today.');
            redirect('admin/payout');
        }

        $driver_id = (isset($_POST['driver_id']) && !empty($_POST['driver_id'])) ? $_POST['driver_id'] : "0";
        $total_cash = (isset($_POST['total_cash']) && !empty($_POST['total_cash'])) ? $_POST['total_cash'] : "0";
        $total_online = (isset($_POST['total_online']) && !empty($_POST['total_online'])) ? $_POST['total_online'] : "0";
        $refferal_amount = (isset($_POST['refferal_amount']) && !empty($_POST['refferal_amount'])) ? $_POST['refferal_amount'] : "0";
        $joining_bonus = (isset($_POST['joining_bonus']) && !empty($_POST['joining_bonus'])) ? $_POST['joining_bonus'] : "0";
        $incentive_bonus = (isset($_POST['incentive_bonus']) && !empty($_POST['incentive_bonus'])) ? $_POST['incentive_bonus'] : "0";
        $admin_cash_commision = (isset($_POST['admin_cash_commision']) && !empty($_POST['admin_cash_commision'])) ? $_POST['admin_cash_commision'] : "0";
        $admin_online_commission = (isset($_POST['admin_online_commission']) && !empty($_POST['admin_online_commission'])) ? $_POST['admin_online_commission'] : "0";
        $total_commission = (isset($_POST['total_commission']) && !empty($_POST['total_commission'])) ? $_POST['total_commission'] : "0";

        $admin_paid_driver = (isset($_POST['admin_paid_driver']) && !empty($_POST['admin_paid_driver'])) ? $_POST['admin_paid_driver'] : "0";
        $total_due_driver = (isset($_POST['total_due_driver']) && !empty($_POST['total_due_driver'])) ? $_POST['total_due_driver'] : "0";

        // for ($i=0; $i <count($driver_id); $i++) {

        foreach ($driver_id as $key => $value) {

            $driver_id = $value;
            $total_cash = $_POST['total_cash'][$key];
            $total_online = $_POST['total_online'][$key];
            $refferal_amount = $_POST['refferal_amount'][$key];
            $joining_bonus = $_POST['joining_bonus'][$key];
            $incentive_bonus = $_POST['incentive_bonus'][$key];
            $admin_cash_commision = $_POST['admin_cash_commision'][$key];
            $admin_online_commission = $_POST['admin_online_commission'][$key];
            $total_commission = $_POST['total_commission'][$key];
            $total_promo_bonus = $_POST['total_promo_bonus'][$key];

            $admin_paid_driver = $_POST['admin_paid_driver'][$key];
            $total_due_driver = $_POST['total_due_driver'][$key];
            $first_date = $_POST['first_date'][$key];
            $last_date = $_POST['last_date'][$key];

            if ($total_due_driver == '0') {
                $payment_status = '1';
            } else {
                $payment_status = '0';
            }

            $data = array(
                'driver_id' => $driver_id,
                'cash_payment' => $total_cash,
                'online_payment' => (isset($total_online) && !empty($total_online)) ? $total_online : "0",
                'refferal_amount' => (isset($refferal_amount) && !empty($refferal_amount)) ? $refferal_amount : "0",
                'joining_bonus' => (isset($joining_bonus) && !empty($joining_bonus)) ? $joining_bonus : "0",
                'incentive_bonus' => (isset($incentive_bonus) && !empty($incentive_bonus)) ? $incentive_bonus : "0",
                'admin_commision_by_cash' => (isset($admin_cash_commision) && !empty($admin_cash_commision)) ? $admin_cash_commision : "0",
                'admin_commission_by_online' => (isset($admin_online_commission) && !empty($admin_online_commission)) ? $admin_online_commission : "0",
                'total_commision' => (isset($total_commission) && !empty($total_commission)) ? $total_commission : "0",
                'total_promo_bonus' => (isset($total_promo_bonus) && !empty($total_promo_bonus)) ? $total_promo_bonus : "0",
                'admin_paid_driver' => (isset($admin_paid_driver) && !empty($admin_paid_driver)) ? $admin_paid_driver : "0",
                'total_due_driver' => (isset($total_due_driver) && !empty($total_due_driver)) ? $total_due_driver : "0",
                'payment_status' => (isset($payment_status) && !empty($payment_status)) ? $payment_status : "0",
                'first_date' => (isset($first_date) && !empty($first_date)) ? $first_date : "0",
                'last_date' => (isset($last_date) && !empty($last_date)) ? $last_date : "0",
                'day' => date("l"),
            );

            $this->db->insert('last_transation', $data);
            # code...
        }

        redirect('admin/payout');
    }

    public function check_last_transaction()
    {
        $day = date('l');
        $date = date('Y-m-d');

        $resp = $this->db->where('day', $day)->like('crated_at', $date)->get('last_transation')->row_array();

        if (!empty($resp)) {
            $response = ['status' => true];
        } else {
            $response = ['status' => false];
        }
        echo json_encode($response, JSON_HEX_TAG);
        exit;
    }

    public function weekly_payout()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $from = $this->date_filter("from");
                $driver_id = (int) $this->input->post("driver_id");
                $to = $this->date_filter("to");
                $search = '';
                if (!empty($this->input->post("search"))) {
                    $search = $this->input->post("search");
                }

                //  print_r($driver_id);die;
                $data["search"] = $search;
                $data["from"] = $from;
                $data["to"] = $to;

                $todate = date("Y-m-d");
                $driver_filter = $driver_id ? " assigned_for=" . $driver_id . " and" : "";

                if ($search == '1') {

                    $today_orders = $this->home->get_driver_all_earning(" bookingdetails.created_date = '" . $todate . "' and" . $driver_filter);

                    // print_r($this->db->last_query);die;
                    // print_r($today_orders);die;
                } elseif ($search == '2') {
                    $today_orders = $this->home->get_driver_all_earning("  MONTH(bookingdetails.created_date) = MONTH(NOW()) and" . $driver_filter);
                    //  print_r($this->db->last_query());die;
                } elseif ($search == '3') {
                    $today_orders = $this->home->get_driver_all_earning(" YEARWEEK(bookingdetails.created_date) = YEARWEEK(NOW()) and" . $driver_filter);
                } elseif ($search == '4') {
                    $today_orders = $this->home->get_driver_all_earning("  bookingdetails.created_date >= '" . $from . "' AND bookingdetails.created_date <= '" . $to . "' and" . $driver_filter);
                } else {
                    $today_orders = $this->home->get_driver_all_earning($driver_filter);
                }

                $data["list"] = $today_orders;

                $data['driver_list'] = $this->home->get_all_pending_records();

                //  $data['driver_list1'] = $this->home->get_driver_all_earning();

                $this->load->view('weekly_payout', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function weekly_payout_complete()
    {
        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $from = $this->date_filter("from");
                $driver_id = (int) $this->input->post("driver_id");

                $to = $this->date_filter("to");
                $search = '';
                if (!empty($this->input->post("search"))) {
                    $search = $this->input->post("search");
                }


                $data["search"] = $search;
                $data["from"] = $from;
                $data["to"] = $to;

                $todate = date("Y-m-d");

                if (!empty($driver_id)) {

                    $data['driver_list'] = $this->home->get_all_complete_records("last_transation.driver_id='" . $driver_id . "' and");

                    $data['driver_list1'] = $this->home->get_all_complete_records();

                    // print_r($this->db->last_query());die;

                    //  = $this->home->get_all_complete_records();

                } else {
                    $data['driver_list1'] = $this->home->get_all_complete_records();
                    $data['driver_list'] = $this->home->get_all_complete_records();
                }
                // $data["list"] = $today_orders;


                //  $data['driver_list1'] = $this->home->get_driver_all_earning();

                $this->load->view('weekly_payout_complete', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }


    public function weekly_payout_complete_by_driver($driver_id = '')
    {

        //$data=$_POST;
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $from = $this->input->post("from");


                $to = $this->input->post("to");
                $search = '';
                $data["search"] = $search;
                if (!empty($this->input->post("search"))) {
                    $search = $this->input->post("search");
                }


                $todate = date("Y-m-d");

                $data['driver_list1'] = $this->home->get_all_complete_records1("last_transation.driver_id='" . $driver_id . "' and");

                $data['driver_list'] = $this->home->get_all_complete_records1("last_transation.driver_id='" . $driver_id . "' and");


                // $data["list"] = $today_orders;


                //  $data['driver_list1'] = $this->home->get_driver_all_earning();

                $this->load->view('weekly_payout_complete_by_driver', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    public function Payment_pending($id = '')
    {

        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {

                $data['res'] = $this->home->get_driver_detatils($id);
                $data['pending'] = '1';

                $this->load->view('add-payment', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }

    // The same limit as for a top-up in the driver app
    const MAX_RECHARGE = 50000;

    /**
     * Adds money to a driver wallet and writes its wallet entry, both or neither.
     * Returns an empty string, or the reason why nothing was added.
     */
    private function add_admin_recharge($driver_id, $amount, $token)
    {
        if (!is_string($amount) || !preg_match('/^\d{1,7}(\.\d{1,2})?$/D', $amount) || (float) $amount <= 0) {
            return 'Invalid amount. Please enter more than 0, with at most two decimals.';
        }
        if ((float) $amount > self::MAX_RECHARGE) {
            return 'One recharge can be up to Rs ' . number_format(self::MAX_RECHARGE) . '. No money was added.';
        }
        if (!is_string($driver_id) || !preg_match('/^[1-9]\d{0,9}$/D', $driver_id)) {
            return 'Driver not found. No money was added.';
        }
        if (!is_string($token) || !preg_match('/^[0-9a-f]{32}$/D', $token)) {
            return 'This page is out of date. No money was added. Please try again.';
        }

        // Who is logged in comes from the PHP session on the server, set in Model_admin::login(). The
        // CodeIgniter session is only a signed browser cookie, so it must match and is not enough alone.
        $admin = $this->db->query("SELECT id FROM adminlogin WHERE id = ? AND BINARY username = ? AND role = ?", array(
            isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : 0,
            (string) $this->session->userdata('username-admin'),
            (string) $this->session->userdata('role-admin'),
        ))->row();
        if (empty($admin)) {
            return 'Your login could not be confirmed. No money was added. Please log out, log in again and retry.';
        }

        $txn_id = 'ADMIN_' . $token;
        $error = '';
        // a failed query must reach the rollback below instead of ending on the database error page
        $db_debug = $this->db->db_debug;
        $this->db->db_debug = false;
        $this->db->trans_begin();

        try {
            // The lock makes a second request for this driver wait here, so it sees the entry of the first one.
            $driver = $this->db->query("SELECT id FROM driver_details WHERE id = ? FOR UPDATE", array($driver_id));
            if (!$driver) {
                throw new Exception('driver not read');
            }

            if ($driver->num_rows() == 0) {
                $error = 'Driver not found. No money was added.';
            } else {
                $entry = $this->db->query("SELECT wallet_id FROM wallet_transaction WHERE txn_id = ? LIMIT 1", array($txn_id));
                if (!$entry) {
                    throw new Exception('entries not read');
                }
                if ($entry->num_rows() > 0) {
                    $error = 'This recharge was already added. It was not added a second time.';
                }
            }

            if ($error === '') {
                // Four decimals: older balances have them and must not be rounded by a recharge.
                $this->db->query("UPDATE driver_details SET wallet_amount = ROUND(COALESCE(wallet_amount, 0) + ?, 4) WHERE id = ?", array($amount, $driver_id));
                if ($this->db->affected_rows() !== 1) {
                    throw new Exception('balance not updated');
                }

                // the driver app reads the balance from the latest wallet entry (same fields as the API recharge)
                date_default_timezone_set("Asia/Calcutta");
                $now = date('Y-m-d H:i:s');
                $added = $this->db->insert('wallet_transaction', array(
                    'driver_id' => (int) $driver_id,
                    'txn_id' => $txn_id,
                    'txn_amount' => (float) $amount,
                    'cr_dr' => '+1',
                    'sign' => '+',
                    'status' => 'completed',
                    'gateway_name' => 'RECHARGE',
                    'balance' => $this->db->select('wallet_amount')->where('id', (int) $driver_id)->get('driver_details')->row('wallet_amount'),
                    'txn_date' => $now,
                    'date_modified' => $now,
                    'Note' => 'Wallet Recharged by Admin',
                    // only the ID: the driver app receives this field
                    'description' => 'Admin ID ' . (int) $admin->id,
                    'date_added' => substr($now, 0, 10),
                ));
                if (!$added || $this->db->affected_rows() !== 1) {
                    throw new Exception('entry not written');
                }
            }
        } catch (Throwable $e) {
            error_log('[ADMIN_RECHARGE] rolled back: ' . $e->getMessage());
            $error = 'The recharge could not be saved. No money was added.';
        }

        try {
            if ($error === '') {
                $this->db->trans_commit();
                if ($this->db->_error_number() != 0) {
                    throw new Exception('commit not confirmed');
                }
            } else {
                $this->db->trans_rollback();
            }
        } catch (Throwable $e) {
            // connection lost: the database undoes an unfinished transaction itself
            error_log('[ADMIN_RECHARGE] ' . $e->getMessage());
            if ($error === '') {
                $error = 'The recharge could not be confirmed. Please check the balance before you try again.';
            }
        }
        $this->db->db_debug = $db_debug;

        return $error;
    }

    public function driver_wallet_recharge()
    {
        if ($this->session->userdata('username-admin') || $this->input->cookie('username-admin', false)) {
            $permission = $this->permission();
            if (($this->session->userdata('role-admin') == 'admin') || ($permission == "access")) {
                
                if ($this->input->post('recharge_wallet')) {
                    $error = $this->add_admin_recharge($this->input->post('driver_id'), $this->input->post('amount'), $this->input->post('recharge_token'));

                    if ($error === '') {
                        $this->session->set_flashdata('success', 'Wallet recharged successfully!');
                    } else {
                        $this->session->set_flashdata('error', $error);
                    }

                    redirect('admin/driver_wallet_recharge');
                }
                
                $data['drivers'] = $this->db->query("SELECT id, user_name, phone, wallet_amount FROM driver_details ORDER BY CAST(wallet_amount AS DECIMAL(10,2)) ASC")->result();
                // one number per opened page: the same form sent twice is credited once
                $data['max_recharge'] = self::MAX_RECHARGE;
                $data['recharge_token'] = bin2hex(random_bytes(16));

                $this->load->view('driver_wallet_recharge', $data);
            } else {
                redirect('admin/not_admin');
            }
        } else {
            redirect('admin/index');
        }
    }


    /**
     * Export admin commission data as PDF (server-side generation)
     * Handles large datasets with pagination to avoid timeout
     */
    public function export_admin_commission_pdf()
    {
        // kept for old links: the report is made by the list itself, with the filters of the URL
        redirect('admin/admin_commission?' . http_build_query(array('export' => 'html') + $_GET));
    }

    /**
     * Export user transaction history as PDF (server-side generation)
     * Handles large datasets with pagination to avoid timeout
     */
    public function export_user_transaction_history_pdf()
    {
        redirect('admin/user_transaction_history?' . http_build_query(array('export' => 'html') + $_GET));
    }
}

/* End of file welcome.php */
/* Location: ./application/controllers/welcome.php */
