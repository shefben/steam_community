<?php
require_once(__DIR__ . '/include/global.php');

$PageVariables = array();

// dummy values.
$PageVariables['total_ingame'] = 0;
$PageVariables['total_online'] = GetTotalOnlineUsers();
//

if (isset($_GET['error']))
{
	switch ($_GET['error']) {
		case 1:
			$PageVariables['error'] = "No account name set!";
			break;
		case 2:
			$PageVariables['error'] = "No password set!";
			break;
		case 3:
			$PageVariables['error'] = "Bad password.";
			break;
		case 4:
			$PageVariables['error'] = "Account not found.";
			break;
		case 5:
			$PageVariables['error'] = "Unknown error, try again later.";
			break;
		case 6:
			$PageVariables['error'] = "Account terminated by steam support.";
			break;
	}
}

$TemplateName = "welcome_loggedout.html.twig";

$PageVariables['IsLoggedIn'] = $IsLoggedIn;

// only used if logged in so silence any null warnings
$PageVariables['username'] = @$_SESSION['my_username'];
$PageVariables['steamid'] = @$_SESSION['my_steamid'];

echo $twig->render($TemplateName, $PageVariables);
?>