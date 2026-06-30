<?php

// I really fucking hate this.
function getCallingFile() {
    $backtrace = debug_backtrace();
    return $backtrace[0]['file'];
}

if (defined('NOT_IMPLEMENTED_ERR'))
{
// Get the current file name
$current_file = basename(__FILE__);
$caller = getCallingFile();

$error_message = "[$current_file::$caller] is not implemented yet!";
$error_message .= "  -  GET: " . print_r($_GET, true);
$error_message .= "  -  GET END";
$error_message .= "  -  POST: " . print_r($_POST, true);
$error_message .= "  -  POST END";
$error_message .= "  -  SESSION: " . print_r($_SESSION, true);
$error_message .= "  -  SESSION END";
$error_message .= "  -  COOKIE: " . print_r($_COOKIE, true);
$error_message .= "  -  COOKIE END";

// Log the error message
error_log($error_message);	
}
?>