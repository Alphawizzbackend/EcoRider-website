<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');



class Wallet extends CI_Controller {



	public function __construct() {

		parent::__construct();

	}



	/**
	 * The old PayPal wallet top-up is closed. It never checked PayPal's answer, so a made-up
	 * request added wallet money without a payment. A closed start page means nobody can pay
	 * and then not get the money. The reference is logged so a real late payment can be found.
	 */
	private function closed()
	{
		$reference = $this->input->post('txn_id');
		$reference = is_string($reference) ? substr(preg_replace('/[^A-Za-z0-9_-]/', '', $reference), 0, 40) : '';
		error_log('[BLOCKED_PAYMENT_PAGE] Wallet/'.$this->router->fetch_method().' reference='.($reference === '' ? '-' : $reference));

		show_error('Adding wallet money on this website is closed. No money was added to a wallet. If you have already paid, please contact support with your payment reference.', 410, 'Wallet top-up is closed');
	}



	public function add_to_wallet($amount=null){

		$this->closed();

	}



	function success(){

		$this->closed();

	}



    function cancel(){

    	redirect(base_url());

    }



}