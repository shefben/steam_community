<?php
header("Expires: Tue, 01 Jan 2000 00:00:00 GMT"); // Date in the past
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT"); // Always modified
header("Cache-Control: no-store, no-cache, must-revalidate"); // HTTP/1.1
header("Cache-Control: post-check=0, pre-check=0", false); // HTTP/1.1
header("Pragma: no-cache"); // HTTP/1.0

require_once(dirname(__DIR__) . '/include/global.php');

// THIS ISNT A REAL PAGE. This is purely to make the login be handled.
if (!isset($_POST['steamAccountName']))
{
	header('Location: ' . $BasePath . '/login.php?error=1');
	exit;
}
if (!isset($_POST['steamPassword']))
{
	header('Location: ' . $BasePath . '/login.php?error=2');
	exit;
}

$result = check_user_information($_POST['steamAccountName'], $_POST['steamPassword']);

if ($result == 1)
{
	// login
	if (isset($_SESSION['IsLoggedIn']) && $_SESSION['IsLoggedIn'] == true)
	{
		// Already logged in.
		session_destroy();
		session_start();
	}
	
	$accountID = loginhandle_toaccountid($_POST['steamAccountName']);
	
	if ($accountID == false)
	{
		// database error.
		header('Location: ' . $BasePath . '/login.php?error=5');
		exit;
	}
	else
	{
		// Time to get user data and create session.
		// copy and paste from init session php
		
		$info = UserInfoFromID($accountID);
		
		// Are we banned?
		if ($info['Banned'] == true)
		{
			session_destroy();
			header('Location: ' . $BasePath . '/login.php?error=6');
			exit;
		}

		$_SESSION['IsLoggedIn'] = true;
		$_SESSION['my_steamid'] = accountIdToSteamID64($accountID);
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
			logIPAddress($accountID, 'browser_login');
		} catch (Exception $e) {
			// Non-critical, don't break login flow
		}

		header('Location: ' . $BasePath . '/profiles/'.$_SESSION['my_steamid'].'/home');
		exit;
	}
}
elseif ($result == 2)
{
	// bad password.
	header('Location: ' . $BasePath . '/login.php?error=3');
	exit;
}
elseif ($result == 3)
{
	// unknown user.
	header('Location: ' . $BasePath . '/login.php?error=4');
	exit;
}
elseif ($result == 4)
{
	// database error
	header('Location: ' . $BasePath . '/login.php?error=5');
	exit;
}
?>