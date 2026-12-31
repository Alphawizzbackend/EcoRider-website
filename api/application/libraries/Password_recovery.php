<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Forgot password for drivers and customers: send an OTP, check it, set the new password.
 * $model is Driver_auth_model or Customer_auth_model. The password is only changed with the one-time
 * token of step 2, never with an id, a mobile number or an email address alone.
 */
trait Password_recovery
{
    private function fail($message, $more = [])
    {
        $this->response(["status" => false, "message" => $message] + $more, REST_Controller::HTTP_OK);
    }

    // Forgot password, step 1. The answer is the same whether or not the account exists.
    private function recovery_send($model)
    {
        $this->load->model($model);
        $id = $this->$model->identifier($this->post("identifier", FALSE));
        if (!$id) {
            $this->fail("Please enter your registered email or mobile number.");
            return;
        }
        $channel = $this->$model->channel($id[0] === "email");
        if (!$channel || !$this->$model->ready()) {
            $this->fail(Driver_auth_model::UNAVAILABLE);
            return;
        }
        $account = $id[0] === "email" ? $this->$model->find_by_email($id[1]) : $this->$model->find_by_phone($id[1]);
        $code = $this->$model->new_code("reset", $id[1], $account ? $account->id : null);
        if (isset($code["error"])) {
            $this->fail($code["error"], isset($code["wait"]) ? ["wait" => $code["wait"]] : []);
            return;
        }
        $this->response(
            [
                "status" => true,
                "message" => "If this account is registered, an OTP was sent to its " . ($channel === "email" ? "email address." : "mobile number."),
                "resend_after" => (int) $this->config->item("driver_otp_cooldown"),
            ] + ($account ? $this->$model->test_otp($code["code"]) : []),
            REST_Controller::HTTP_OK
        );
        // Sent after the answer, so that the time it takes does not show that the account exists
        $this->after_answer(function () use ($model, $channel, $account, $code) {
            if ($account) {
                $this->$model->deliver($channel, $account, $code["code"]);
            }
        });
    }

    private function after_answer($job)
    {
        ignore_user_abort(true);
        if (!$this->config->item("compress_output") && !ini_get("zlib.output_compression")) {
            $this->output->set_header("Connection: close");
            $this->output->set_header("Content-Length: " . strlen($this->output->get_output()));
        }
        register_shutdown_function(function () use ($job) {
            if (function_exists("fastcgi_finish_request")) {
                fastcgi_finish_request();
            } elseif (function_exists("litespeed_finish_request")) {
                litespeed_finish_request();
            } else {
                while (ob_get_level() > 0) {
                    ob_end_flush();
                }
                flush();
            }
            $job();
        });
    }

    // Forgot password, step 2: a correct OTP gives a one-time token for step 3
    private function recovery_verify($model)
    {
        $this->load->model($model);
        $id = $this->$model->identifier($this->post("identifier", FALSE));
        $otp = trim((string) $this->post("otp", FALSE));
        if (!$id || $otp === "") {
            $this->fail("Please enter the OTP.");
            return;
        }
        if (!$this->$model->ready()) {
            $this->fail(Driver_auth_model::UNAVAILABLE);
            return;
        }
        $result = $this->$model->use_code("reset", $id[1], $otp);
        if (isset($result["error"])) {
            $this->fail($result["error"]);
            return;
        }
        $this->response(
            [
                "status" => true,
                "message" => "OTP verified. Please choose a new password.",
                "reset_token" => $this->$model->new_grant($result["row"]->id, 10),
            ],
            REST_Controller::HTTP_OK
        );
    }

    // Forgot password, step 3. Ends every session of the account.
    private function recovery_reset($model)
    {
        $this->load->model($model);
        if (!$this->$model->ready()) {
            $this->fail(Driver_auth_model::UNAVAILABLE);
            return;
        }
        $password = $this->post("password", FALSE);
        $grant = $this->$model->find_grant("reset", $this->post("reset_token", FALSE));
        $account = $grant ? $this->$model->find($grant->account_id) : null;
        if (!$account) {
            $this->fail("This password reset has expired. Please request a new OTP.", ["expired" => true]);
            return;
        }
        $error = $this->$model->password_error($password, trim((string) $account->email));
        if (!$error && $password !== $this->post("confirm_password", FALSE)) {
            $error = "Passwords do not match.";
        }
        if ($error) {
            $this->fail($error);
            return;
        }
        if (!$this->$model->use_grant($grant->id) || !$this->$model->change_password($account->id, $password)) {
            $this->fail(Driver_auth_model::UNAVAILABLE);
            return;
        }
        $this->response(["status" => true, "message" => "Your password was changed. Please log in."], REST_Controller::HTTP_OK);
    }
}
