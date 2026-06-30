<?php
// Do not allow internet explorer to cache this. We want the page to run for real.
header("Expires: Tue, 01 Jan 2000 00:00:00 GMT"); // Date in the past
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT"); // Always modified
header("Cache-Control: no-store, no-cache, must-revalidate"); // HTTP/1.1
header("Cache-Control: post-check=0, pre-check=0", false); // HTTP/1.1
header("Pragma: no-cache"); // HTTP/1.0

// Are we a supported steam client? (THIS MUST REMAIN HERE)
$userAgent = strtolower($_SERVER['HTTP_USER_AGENT']);
if ((isset($_GET['client']) && $_GET['client'] == 1) ? true : (strlen(strstr($userAgent,"steam")) > 0 || strlen(strstr($userAgent,"valve")) > 0)) { $_SESSION['steamclient'] = true; }

// Now the important shit.
require_once(dirname(__DIR__) . '/include/global.php');

// Don't waste time if disabled.
if ($DisableAutoLogin) {
	session_destroy(); // Avoid remembering sessions. (this would be bad if we wiped db for example.)
	session_start();
	die();
}

if (isset($_SESSION['IsLoggedIn']) && $_SESSION['IsLoggedIn'] == true)
{
	// Already logged in.
	session_destroy();
	session_start();
}

// Lock session file because we wanna be logged in first.
//session_write_close();

if (!isset($_GET['steamid']))
{
	// Can't do shit if the user is fucking with this url.
	error_log('Failed to start community session because no steamid was passed.');
	die();
}

$accountID = 0;

try {
    $accountID = steamID64ToAccountId($_GET['steamid']);
} catch (Exception $e) {
    error_log('Failed to get userid from steamid: ' . $_GET['steamid']);
	die();
}


$UserDoesExist = UserExists($accountID);

if (!$UserDoesExist)
{
	// User dont exist.
	error_log('tried to start session for non-existent user: ' . $_GET['steamid']);
	die();
}

$Success = false;
// validate one time password
if ($UseOneTime)
{
	if (!isset($_GET['onetimepassword']))
	{
		// Cannot login without a password.
		session_destroy();
		die();
	}
	else
	{
		$ProfileData = GetProfileData($accountID);
		
		if (!isset($ProfileData))
		{
			// Cannot validate without a password.
			session_destroy();
			die();
		}
		else
		{
			if ($_GET['onetimepassword'] == $ProfileData['onetime_pass'])
			{
				$Success = true;
			}
			elseif ($_GET['onetimepassword'] == substr($ProfileData['onetime_pass'], 1)) // Literally here for overflow reasons :S
			{
				$Success = true;
			}
			else
			{
				$Success = false;
			}
		}
	}
}
else
{
	// no password needed come on in. :P
	$Success = true;
}

if ($Success == false)
{
	session_destroy();
	die();
}

$info = UserInfoFromID($accountID);

$_SESSION['IsLoggedIn'] = true;
$_SESSION['my_steamid'] = $_GET['steamid'];
$_SESSION['my_userid'] = $accountID;
$_SESSION['my_uniqueid'] = $info['UniqueID'];
$_SESSION['my_username'] = $info['UniqueUserName'];
$_SESSION['my_creationtime'] = $info['AccountCreationTime'];
$_SESSION['my_email'] = $info['AccountEmailAddress'];
$_SESSION['IsBanned'] = $info['Banned'];
$_SESSION['my_subs'] = $info['DerivedSubscribedAppsRecord'];

// Left over from v1?
$temp_nick = explode('@', $_SESSION['my_email'])[0];
internal_func_createprofile($accountID, $temp_nick);

// We do re-attempt to create the friendsregistry in create profile but this shouldnt happen if the record already exists.
$info2 = UserFriendRegistry($accountID);

if (isset($info2))
{
	// This information is pretty valuable.
	$_SESSION['nickname'] = $info2['nickname'];
	$_SESSION['status'] = $info2['status'];
	$_SESSION['primary_clanID'] = $info2['primary_clanID'];
	$_SESSION['primary_groupID'] = $info2['primary_groupID'];
	$_SESSION['currently_playing'] = $info2['currently_playing'];
	$_SESSION['last_login'] = $info2['last_login'];
}

// Log IP address for admin tracking
try {
	require_once($RootPath . '/include/admin/admin_functions.php');
	logIPAddress($accountID, 'client_login');
} catch (Exception $e) {
	// Non-critical, don't break login flow
}
?>