<?php
defined('BASEPATH') or exit('No direct script access allowed');

/** Uploaded pictures get a random name: the folder is public, and the apps send names that can be guessed. */
class MY_Upload extends CI_Upload
{
    public $encrypt_name = TRUE;
}
