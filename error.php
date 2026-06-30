<?php
require_once(__DIR__ . '/include/global.php');

function GetReason($code = 0)
{
	switch ($code) {
		case 420:
			return "Please restart Steam, cannot login as steamid 0.";
		case 3:
			return "The specified profile could not be found.";
		case 2:
			return "Invalid URL.";
		case 1:
			return "Database error, please try again later.";
		case 0:
			return "No error was provided, this is an error for the error page.";
		default:
			return "Unknown error occured!";
	}
}

$error_reason = "";
$TemplateName = 'error.html.twig';

if (!isset($_GET['error']) && isset($error))
{
	// we was included.
	$error_reason = GetReason($error);
}
elseif (isset($_GET['error']) && !isset($error))
{
	// Not included.
	$error_reason = GetReason($_GET['error']);
}
else
{
	$_GET['error'] = 0;
	$error_reason = GetReason($_GET['error']);
}

$PageVariables['error_reason'] = $error_reason;
die($twig->render($TemplateName, $PageVariables));
?>