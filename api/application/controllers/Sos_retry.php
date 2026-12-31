<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Sends failed SOS alerts again. Command line only, for a cron job each minute:
 *   php api/index.php sos_retry
 */
class Sos_retry extends CI_Controller
{
    public function index()
    {
        if (!is_cli()) {
            show_404();
        }
        $this->load->model('Sos_model');
        echo json_encode($this->Sos_model->retry_failed_deliveries()) . PHP_EOL;
    }
}
