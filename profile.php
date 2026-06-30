<?php
require_once(__DIR__ . '/include/global.php');
require_once($RootPath . '/include/countries.php');
require_once($RootPath . '/include/global_profile.php');

// Twig and important includes above.

$ProfileExists = false;

$ProfileID = null;
$ProfileSteamID = null;

$ProfileData = null;
$ProfileUserData = null;
$ProfileFriendRegistry = null;
$CurrentPageType = 0;
// Profile template html..
$TemplateName = 'profile_front.html.twig';

// Sidebar actions.
$ActionChoices = array();
//$ActionChoices[] = array("icon" => $BasePath . "/public/images/" . $ActiveTheme . "/iconEdit.gif", "text" => "Edit Alex's html", "link" => "action link");

if (!isset($ProfileUrlAlias))
{
	$ProfileUrlAlias = 'profiles';
}

if (isset($_GET['error']))
{
	$ErrorIDS = explode(', ', $_GET['error']); // Split the string into an array
	$TheErrors = "<ul>\n";

	foreach ($ErrorIDS as $index => $value) {
		switch ($value) {
			case 1:
				$TheErrors = $TheErrors."<li>Real name is too long, 30 characters allowed.</li>\n";
				break;
			case 2:
				$TheErrors = $TheErrors."<li>Headline is too long, 255 characters allowed.</li>\n";
				break;
			case 3:
				$TheErrors = $TheErrors."<li>Summary is too long, 3000 characters allowed.</li>\n";
				break;
			case 4:
				$TheErrors = $TheErrors."<li>Profile URL is already taken.</li>\n";
				break;
			case 5:
				$TheErrors = $TheErrors."<li>Unknown country.</li>\n";
				break;
			case 6:
			case 8:
			case 10:
				$TheErrors = $TheErrors."<li>Website title was too long.</li>\n";
				break;
			case 7:
			case 9:
			case 11:
				$TheErrors = $TheErrors."<li>Website URL was too long.</li>\n";
				break;
			case 12:
				$TheErrors = $TheErrors."<li>Profile Name must be at least 2 characters long.</li>\n";
				break;
			case 100:
				$TheErrors = $TheErrors."<li> Unable to update profile (Make sure you have a custom url set)</li>";
			default:
				$TheErrors = $TheErrors."<li>Unknown error id: ".strip_tags($value)."</li";
				break;
		}
	}
	$TheErrors = $TheErrors."</ul>\n";
	$PageVariables['PageError'] = $TheErrors;
}

// check profile id is set.
if (!isset($_GET['id']))
{
	$_GET['err'] = '1';
	include($RootPath . '/error.php');
	die();
}
//

// Is this a custom url?
if (!is_numeric($_GET['id']) && $_GET['id'] != '')
{
	// custom url we must do extra leg work here just so shit can work.
	// the sad reality is no one will ever know how much i bent over backwards for this. :(
	
	// TODO: implement this bullshit that alex wants so badly.. Its so much work for a small thing.
	// we need to ensure we change links between /profiles/ and /id/ when this is used..
	header('Location: ' . $BasePath . '/error.php?error=3');
	exit;
}
elseif (is_numeric($_GET['id']))
{
	// steamid.
	if ($_GET['id'] == '0')
	{
		$error = 420;
		include($RootPath . '/error.php');
		die();
	}
	
	$ProfileUserID = steamID64ToAccountId($_GET['id']);
	$ProfileSteamID = $_GET['id'];
	$ProfileData = GetProfileData($ProfileUserID);
	if (isset($ProfileData))
	{
		$ProfileID = $ProfileData['UniqueID'];
		$ProfileRegistryData = UserInfoFromID($ProfileUserID);
		$ProfileFriendRegistry = UserFriendRegistry($ProfileUserID);
	
		// Just in case for whatever reason this field doesnt get made.
		if (isset($ProfileFriendRegistry))
		{
			if (!isset($ProfileData['avatarID']) || $ProfileData['avatarID'] == '')
			{
				$UserAvatars[$ProfileUserID] = substr($default_avatar, 0, 2) . '/' . $default_avatar;
			}
			else
			{
				$UserAvatars[$ProfileUserID] = substr($ProfileData['avatarID'], 0, 2) . '/' . $ProfileData['avatarID'];
			}
			$UserNicknames[$ProfileUserID] = $ProfileFriendRegistry['nickname'];
			$UserStatus[$ProfileUserID] = $ProfileFriendRegistry['status'];
			
			if (isset($ProfileFriendRegistry['last_logoff']))
			{
				$date = DateTime::createFromFormat('Y-m-d H:i:s', $ProfileFriendRegistry['last_logoff']);
				$offlinedate =  $date->getTimestamp();
			}
			elseif (isset($ProfileFriendRegistry['last_login']))
			{
				$date = DateTime::createFromFormat('Y-m-d H:i:s', $ProfileFriendRegistry['last_login']);
				$offlinedate =  $date->getTimestamp();
			}
			else
			{
				$offinedate = time();
			}
			$ProfileLastOnline = getLastOnlineText($offlinedate);
		}
		else
		{
			// fallback values.
			$UserAvatars[$ProfileUserID] = $default_avatar;
			$UserNicknames[$ProfileUserID] = $ProfileRegistryData['UniqueUserName'];
			$UserStatus[$ProfileUserID] = 0;
			$ProfileLastOnline = getLastOnlineText(time());
		}

		$ProfileExists = true;
	}
	else
	{
		$ProfileExists = false;
	}
	
	$PageVariables['ProfileStatus'] = $UserStatus[$ProfileUserID];
	$PageVariables['ProfileSteamID'] = $ProfileSteamID;
}
else
{
	// It is not numeric or a string. How does this even happen?
	$_GET['err'] = '1';
	include($RootPath . '/error.php');
	die();
}



// quicky check this table exists.
try {
	// Custom community tables. Make sure they exist before doing anything
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_profile_comments'");
	$tableExists = $stmt->rowCount() > 0;
    
	// If the table doesn't exist, create it
	if (!$tableExists) {
		$pdo->exec("
CREATE TABLE `community_profile_comments` (
  `UniqueID` int(11) NOT NULL,
  `UserID` int(11) NOT NULL,
  `ProfileID` int(11) NOT NULL,
  `Date` timestamp NOT NULL DEFAULT current_timestamp(),
  `Comment` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;


ALTER TABLE `community_profile_comments`
  ADD PRIMARY KEY (`UniqueID`);

ALTER TABLE `community_profile_comments`
  MODIFY `UniqueID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;");
		}
	} catch (PDOException $e) {
		// Handle database connection error
		error_log('Cannot create profile comments table. '. $e->getMessage());
}

// Blotter events table
try {
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_blotter_events'");
	$tableExists = $stmt->rowCount() > 0;
	if (!$tableExists) {
		$pdo->exec("
CREATE TABLE `community_blotter_events` (
  `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
  `UserID` int(11) NOT NULL,
  `EventType` varchar(50) NOT NULL,
  `TargetID` int(11) DEFAULT NULL,
  `TargetName` varchar(255) DEFAULT NULL,
  `ExtraData` text DEFAULT NULL,
  `Date` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`UniqueID`),
  KEY `idx_user_date` (`UserID`, `Date`),
  KEY `idx_eventtype` (`EventType`),
  KEY `idx_date` (`Date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");
	}
} catch (PDOException $e) {
	error_log('Cannot create blotter events table. ' . $e->getMessage());
}

// Blotter settings table
try {
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_blotter_settings'");
	$tableExists = $stmt->rowCount() > 0;
	if (!$tableExists) {
		$pdo->exec("
CREATE TABLE `community_blotter_settings` (
  `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
  `UserID` int(11) NOT NULL,
  `friendadded` tinyint(1) NOT NULL DEFAULT 1,
  `achievementunlocked` tinyint(1) NOT NULL DEFAULT 1,
  `receivednewgame` tinyint(1) NOT NULL DEFAULT 1,
  `joinedgroup` tinyint(1) NOT NULL DEFAULT 1,
  `createsgroup` tinyint(1) NOT NULL DEFAULT 1,
  `addedgametowishlist` tinyint(1) NOT NULL DEFAULT 1,
  `recommendedgame` tinyint(1) NOT NULL DEFAULT 1,
  `screenshotpublished` tinyint(1) NOT NULL DEFAULT 1,
  `videopublished` tinyint(1) NOT NULL DEFAULT 1,
  `filefavorited` tinyint(1) NOT NULL DEFAULT 1,
  `postedannouncement` tinyint(1) NOT NULL DEFAULT 1,
  `scheduledevent` tinyint(1) NOT NULL DEFAULT 1,
  `selectednewpotw` tinyint(1) NOT NULL DEFAULT 1,
  `promotednewadmin` tinyint(1) NOT NULL DEFAULT 1,
  `receivesgroupcomment` tinyint(1) NOT NULL DEFAULT 1,
  `greenlightannouncement` tinyint(1) NOT NULL DEFAULT 1,
  `workshopannouncement` tinyint(1) NOT NULL DEFAULT 1,
  `followingpublishedugc` tinyint(1) NOT NULL DEFAULT 1,
  `taggedinscreenshot` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`UniqueID`),
  UNIQUE KEY `idx_user` (`UserID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");
	}
} catch (PDOException $e) {
	error_log('Cannot create blotter settings table. ' . $e->getMessage());
}

try {
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_externalauth'");
	$tableExists = $stmt->rowCount() > 0;
	
	if (!$tableExists) {
		$pdo->exec("
CREATE TABLE `stmserver`.`community_externalauth` (`UniqueID` INT NOT NULL AUTO_INCREMENT , `UserID` INT NOT NULL , `Hash` TEXT NOT NULL , PRIMARY KEY (`UniqueID`)) ENGINE = InnoDB;
");

	}
}
catch (PDOException $e) {
	error_log('Cannot create external auth table.. ' . $e->getMessage());
}


function GetEditSettings($ProfileFriendRegistry, $ProfileData, $section)
{
	$PageSettings = array();
	
	if ($section == 1)
	{
		// Profile Name (saved to friends_registry.nickname)
		$Setting1 = array();
		$Setting1[] = array("type" => "description", "name" => "", "value" => '<span class="descArrow">&#187;</span> <span class="whiteText">Your profile name</span> is how other players will see you.');
		$Setting1[] = array("type" => "input_text", "name" => "personaName", "value" => $ProfileFriendRegistry['nickname']);
		$Setting1[] = array("type" => "title", "name" => "", "value" => "Profile Name:");
		$PageSettings[] = $Setting1;

		// Real name.
		$Setting2 = array();
		$Setting2[] = array("type" => "description", "name" => "", "value" => '<span class="descArrow">&#187;</span> <span class="whiteText">Including</span> your real name can help your friends find you.');
		$Setting2[] = array("type" => "input_text", "name" => "real_name", "value" => $ProfileData['real_name']);
		$Setting2[] = array("type" => "title", "name" => "", "value" => "Real Name:");
		$PageSettings[] = $Setting2;
	
		// Headline
		$Setting3 = array();
		$Setting3[] = array("type" => "description", "name" => "", "value" => '<span class="whiteText">&nbsp;</span>');
		$Setting3[] = array("type" => "input_text", "name" => "headline", "value" => $ProfileData['headLine']);
		$Setting3[] = array("type" => "title", "name" => "", "value" => "Headline:");
		$PageSettings[] = $Setting3;

		// Summary
		$Setting4 = array();
		$Setting4[] = array("type" => "description", "name" => "", "value" => '<span class="descArrow">&#187;</span> <span class="whiteText">Tell the world</span> how awesome you are ... or that you really like cookies.');
		$Setting4[] = array("type" => "input_textarea", "name" => "summary", "value" => $ProfileData['summary']);
		$Setting4[] = array("type" => "title", "name" => "", "value" => "Summary:");
		$PageSettings[] = $Setting4;
	}
	elseif ($section == 2)
	{
		// Ugly but works for now.
		$Setting1 = array();
		$Setting1[] = array("type" => "custom", "name" => "", "value" => '			<div class="formRowDesc"><span class="descArrow">&#187;</span> <span class="whiteText">A custom URL</span> gives you an easy way to tell friends where to find your profile.</div>
			<div class="formRowFields noPadding">http://steamcommunity.com/id/<input type="text" class="dynInput inputText" name="customURL" id="customURL" value="'.$ProfileData['profile_url'].'" />/</div>
			<div class="formRowTitle">Custom URL:<br /><span class="titleSubtext"></span></div>');
		$PageSettings[] = $Setting1;
	}
	elseif ($section == 3)
	{
		global $country_code;

		$country_selections = array();

		foreach ($country_code as $code => $country) {
			if ($ProfileData['country'] == $code)
			{
				$country_selections[] = array('selected' => true, 'value' => $code, 'name' => $country);
			}
			else
			{
				$country_selections[] = array('selected' => false, 'value' => $code, 'name' => $country);
			}
		}

		$Setting1 = array();
		$Setting1[] = array("type" => "description", "name" => "", "value" => '<span class="descArrow">&#187;</span> <span class="whiteText">Choosing your location</span> is a great way to connect with other local players, groups and friends.');
		$Setting1[] = array("type" => "input_dropdown", "name" => "country", "value" => $country_selections);
		$Setting1[] = array("type" => "title", "name" => "", "value" => "Country:");
		$PageSettings[] = $Setting1;

		$state_selections = array();
		$state_selections[] = array('selected' => true, 'value' => "", 'name' => '(Do not display)');

		$city_selections = array();
		$city_selections[] = array('selected' => true, 'value' => "", 'name' => '(Do not display)');

		$Setting2 = array();
		$Setting2[] = array("type" => "description", "name" => "", "value" => '<span class="whiteText">&nbsp;</span>', "row_id" => "stateContainer");
		$Setting2[] = array("type" => "input_dropdown", "name" => "state", "value" => $state_selections);
		$Setting2[] = array("type" => "title", "name" => "", "value" => "State/Province:");
		$PageSettings[] = $Setting2;

		$Setting3 = array();
		$Setting3[] = array("type" => "description", "name" => "", "value" => '<span class="whiteText">&nbsp;</span>', "row_id" => "cityContainer");
		$Setting3[] = array("type" => "input_dropdown", "name" => "city", "value" => $city_selections);
		$Setting3[] = array("type" => "title", "name" => "", "value" => "City:");
		$PageSettings[] = $Setting3;
	}
	elseif ($section == 4)
	{
		$Setting1 = array();
		$Setting1[] = array("type" => "description", "name" => "", "value" => ' <span class="whiteText">Add links</span> to your favorite sites, profiles, or photos of your chia pet collection.  You can have 3 links.');
		$Setting1[] = array("type" => "input_text", "name" => "weblink_1_title", "value" => $ProfileData['website_title1']);
		$Setting1[] = array("type" => "title", "name" => "", "value" => "Website Title:");
		$PageSettings[] = $Setting1;
		
		$Setting2 = array();
		$Setting2[] = array("type" => "description", "name" => "", "value" => '<span class="whiteText">&nbsp;</span>');
		$Setting2[] = array("type" => "input_text", "name" => "weblink_1_url", "value" => $ProfileData['website_url1']);
		$Setting2[] = array("type" => "title", "name" => "", "value" => "Website Url:");
		
		
		// Website stuff would go here but I hardcoded it.
		
		
		$PageSettings[] = $Setting2;
	}
	
	//input_textarea
	return $PageSettings;
}

// Check if profile is closed by admin
if ($ProfileExists && isset($ProfileData['is_closed']) && $ProfileData['is_closed'] == 1) {
	$PageVariables = array();
	$PageVariables['IsLoggedIn'] = $IsLoggedIn;
	$PageVariables['MySteamID'] = $MyID;
	$PageVariables['PageTitle'] = 'Profile Unavailable';
	$PageVariables['ClosedReason'] = isset($ProfileData['closed_reason']) ? $ProfileData['closed_reason'] : '';
	echo $twig->render('profile_closed.html.twig', $PageVariables);
	exit;
}

if ($ProfileExists)
{
	$ProfileIsMine = ($ProfileSteamID == $MyID);
	
	if (!isset($_GET['action']))
	{
		$_GET['action'] = "view";
	}
	else
	{
		if ($_GET['action'] == 'addcomment')
		{
			// Add comment here
			if (!isset($_POST['comment']))
			{
				header('Location: ' . $BasePath . '/profiles/'.$ProfileSteamID.'/?');
				exit;
			}
			
			if (isset($_SESSION['last_comment']) && $_SESSION['last_comment'] == sha1($_POST['comment']) || $_POST['comment'] == '')
			{
				header('Location: ' . $BasePath . '/profiles/'.$ProfileSteamID.'/?');
				exit;
			}
			else
			{
				$addinguser = $_SESSION['my_userid'];
				$addingcomment = $_POST['comment'];
			
				if (strlen($addingcomment) > 1000) {
					// Truncate the string to 1000 characters
					$addingcomment = substr($addingcomment, 0, 1000);
				}
			
				// Prepare the SQL statement
				$sql = "INSERT INTO community_profile_comments (UserID, ProfileID, Comment) VALUES (:UserID, :ProfileID, :Comment)";
				$stmt = $pdo->prepare($sql);
			
				// Bind the parameters
				$stmt->bindParam(':UserID', $addinguser, PDO::PARAM_INT);
				$stmt->bindParam(':ProfileID', $ProfileID, PDO::PARAM_INT);
				$stmt->bindParam(':Comment', $addingcomment, PDO::PARAM_STR);

				// Execute the statement
				if ($stmt->execute()) {
					$_SESSION['last_comment'] = sha1($_POST['comment']);
					require_once($RootPath . '/include/global_blotter.php');
					recordBlotterEvent($addinguser, 'comment', $ProfileID, null, array('profileSteamID' => $ProfileSteamID));
					header('Location: ' . $BasePath . '/profiles/'.$ProfileSteamID.'/?');
					exit;
				} else {
					// TODO handle error later.
					header('Location: ' . $BasePath . '/profiles/'.$ProfileSteamID.'/?');
					exit;
				}
			}
		}
		elseif ($_GET['action'] == 'delcomment')
		{
			if (!isset($_GET['commentid']))
			{
				// fail.
				header('Location: ' . $BasePath . '/profiles/'.$ProfileSteamID.'/?');
				exit;
			}
			
			// is this profile mine? if so I can delete whatever I want.
			if ($ProfileIsMine)
			{
				deleteCommentById($_GET['commentid']);
			}
			else
			{
				// check if the comment is my own.
				$TheComment = getCommentById($_GET['commentid']);
				
				if (isset($TheComment) && $TheComment['UserID'] == $_SESSION['my_userid'])
				{
					deleteCommentById($_GET['commentid']);
				}
			}
		
			if (isset($_GET['t']))
			{
				// redirect to specific page.
				if ($_GET['t'] == 1)
				{
					header('Location: ' . $BasePath . '/profiles/'.$ProfileSteamID.'/?');
					exit;
				}
				elseif ($_GET['t'] == 2)
				{
					header('Location: ' . $BasePath . '/profiles/'.$ProfileSteamID.'/allcomments?');
					exit;
				}
				else
				{
					header('Location: ' . $BasePath . '/profiles/'.$ProfileSteamID.'/?');
					exit;
				}
			}
		}
	}
	
	$AvatarPath = "";
	
	if (!isset($ProfileData['avatarID']) || $ProfileData['avatarID'] == "")
	{
		$avatar_folder = substr($default_avatar, 0, 2) . '/';
		$AvatarPath = $avatar_folder . $default_avatar;
	}
	else
	{
		$avatar_folder = substr($ProfileData['avatarID'], 0, 2) . '/';
		$AvatarPath = $avatar_folder . $ProfileData['avatarID'];
	}
	
	$PageVariables['AvatarPath'] = $AvatarPath;
	
	if ($ProfileIsMine)
	{
		// Viewing my profile.
		if ($ProfileData['welcome'] == 0)
		{
			switch ($_GET['action']) {
				case "edit":
			
					$TemplateName = 'profile_edit.html.twig';
					$PageVariables['PageTitle'] = "editing your profile.";
				
					$PageTabs = array();
					$PageTabs[] = array("State" => true, "ID" => "profileTabOn", "Text" => "Profile", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/edit");
					$PageTabs[] = array("State" => false, "ID" => "groupsTabOff", "Text" => "Groups", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/edit/groups");
					$PageTabs[] = array("State" => false, "ID" => "settingsTabOff", "Text" => "Settings", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/edit/settings");
				
				
					$PageVariables['Section1_PageRows'] = GetEditSettings($ProfileFriendRegistry, $ProfileData, 1);
					$PageVariables['Section2_PageRows'] = GetEditSettings($ProfileFriendRegistry, $ProfileData, 2);
					$PageVariables['Section3_PageRows'] = GetEditSettings($ProfileFriendRegistry, $ProfileData, 3);
					$PageVariables['Section4_PageRows'] = GetEditSettings($ProfileFriendRegistry, $ProfileData, 4);
				
					for ($i = 1; $i < 4; $i++) {
						$PageVariables['WebLinkTitle'.$i] = $ProfileData['website_title'.$i];
						$PageVariables['WebLinkUrl'.$i] = $ProfileData['website_url'.$i];
					}
				
					$PageVariables['PageTabs'] = $PageTabs;
					$PageVariables['profile_username'] = $ProfileFriendRegistry['nickname'];
					$PageVariables['profile_country_code'] = $ProfileData['country'];
					$PageVariables['profile_state'] = $ProfileData['state'];
					$PageVariables['profile_city'] = $ProfileData['city'];
				
					// before we break attempt to unwelcome them.
					$NewData = array("welcome" => 1);
					updateProfile($ProfileUserID, $NewData);
				
					break;
				default:
					$TemplateName  = 'welcome.html.twig';
					$PageVariables['PageTitle'] = "Welcome to the community!";
					$PageVariables['login_name'] = $ProfileRegistryData['UniqueUserName'];
					break;
			}
		}
		else
		{
			switch ($_GET['action']) {
				case "edit":
			
					$TemplateName = 'profile_edit.html.twig';
					$PageVariables['PageTitle'] = 'Edit Profile';
				
					$PageTabs = array();
					$PageTabs[] = array("State" => true, "ID" => "profileTabOn", "Text" => "Profile", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/edit");
					$PageTabs[] = array("State" => false, "ID" => "groupsTabOff", "Text" => "Groups", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/edit/groups");
					$PageTabs[] = array("State" => false, "ID" => "settingsTabOff", "Text" => "Settings", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/edit/settings");
				
				
					$PageVariables['Section1_PageRows'] = GetEditSettings($ProfileFriendRegistry, $ProfileData, 1);
					$PageVariables['Section2_PageRows'] = GetEditSettings($ProfileFriendRegistry, $ProfileData, 2);
					$PageVariables['Section3_PageRows'] = GetEditSettings($ProfileFriendRegistry, $ProfileData, 3);
					$PageVariables['Section4_PageRows'] = GetEditSettings($ProfileFriendRegistry, $ProfileData, 4);
				
					for ($i = 1; $i < 4; $i++) {
						$PageVariables['WebLinkTitle'.$i] = $ProfileData['website_title'.$i];
						$PageVariables['WebLinkUrl'.$i] = $ProfileData['website_url'.$i];
					}
				
					$PageVariables['PageTabs'] = $PageTabs;
					$PageVariables['profile_username'] = $ProfileFriendRegistry['nickname'];
					$PageVariables['profile_country_code'] = $ProfileData['country'];
					$PageVariables['profile_state'] = $ProfileData['state'];
					$PageVariables['profile_city'] = $ProfileData['city'];
					$PageVariables['PageTitle'] = "editing your profile.";
					break;
				case "settings":
					$TemplateName = 'profile_settings.html.twig';
					$PageVariables['PageTitle'] = 'Edit Profile';

					$PageTabs = array();
					$PageTabs[] = array("State" => false, "ID" => "profileTabOff", "Text" => "Profile", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/edit");
					$PageTabs[] = array("State" => false, "ID" => "groupsTabOff", "Text" => "Groups", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/edit/groups");
					$PageTabs[] = array("State" => true, "ID" => "settingsTabOn", "Text" => "Settings", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/edit/settings");

					$PageVariables['PageTabs'] = $PageTabs;
					$PageVariables['profile_username'] = $ProfileFriendRegistry['nickname'];
					$PageVariables['profile_visibility'] = $ProfileData['profile_visibility'];
					$PageVariables['comment_permissions'] = $ProfileData['comment_permissions'];
					break;
				case "groups":
					$TemplateName = 'profile_edit_groups.html.twig';
					$PageVariables['PageTitle'] = 'Edit Profile';

					$PageTabs = array();
					$PageTabs[] = array("State" => false, "ID" => "profileTabOff", "Text" => "Profile", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/edit");
					$PageTabs[] = array("State" => true, "ID" => "groupsTabOn", "Text" => "Groups", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/edit/groups");
					$PageTabs[] = array("State" => false, "ID" => "settingsTabOff", "Text" => "Settings", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/edit/settings");

					$PageVariables['PageTabs'] = $PageTabs;
					$PageVariables['profile_username'] = $ProfileFriendRegistry['nickname'];

					require_once($RootPath . '/include/profile_edit_groups.php');
					break;
				case "allcomments":
					$TemplateName = 'profile_comments.html.twig';
					$PageVariables['PageTitle'] = "All comments.";
					$PageVariables['profile_username'] = $ProfileFriendRegistry['nickname'];
					require_once($RootPath . '/include/profile_allcomments.php');
					break;
				case "friends":
					$TemplateName = 'profile_friends.html.twig';
					$PageVariables['PageTitle'] = "Viewing all friends.";
					$PageVariables['profile_nickname'] = $ProfileFriendRegistry['nickname'];
					require_once($RootPath . '/include/profile_allfriends.php');
					break;
				case "home_invites":
					$TemplateName = 'profile_home_invites.html.twig';
					$PageVariables['PageTitle'] = "Control Panel :: " . $ProfileFriendRegistry['nickname'];

					$ActionChoices[] = array("icon" => $BasePath . "/public/images/" . $ActiveTheme . "/iconView.gif", "text" => "View my Profile", "link" => $BasePath . "/profiles/" . $ProfileSteamID, "link_class" => "linkAction");
					$ActionChoices[] = array("icon" => $BasePath . "/public/images/" . $ActiveTheme . "/iconEdit.gif", "text" => "Edit my Profile", "link" => $BasePath . "/profiles/" . $ProfileSteamID . '/edit', "link_class" => "linkAction");

					$PageVariables['profile_username'] = $ProfileFriendRegistry['nickname'];
					$PageVariables['profile_creationdate'] = GenerateMemberSince($ProfileRegistryData['AccountCreationTime']);
					$PageVariables['profile_steamrating'] = '0 - teh suck';

					require_once($RootPath . '/include/profile_previewfriends.php');
					require_once($RootPath . '/include/profile_home_invites.php');

					// Count total invites for the bubble
					$InviteBubbleCount = $PageVariables['TotalInvites'];

					$PageTabs = array();
					$PageTabs[] = array("State" => false, "ID" => "overviewTabOff", "Text" => "Overview", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/home");
					$PageTabs[] = array("State" => true, "ID" => "invitesTabOn", "Text" => "Invites", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/home/invites", "Bubble" => $InviteBubbleCount);
					$PageTabs[] = array("State" => false, "ID" => "groupsTabOff", "Text" => "Groups", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/home/groups");
					$PageVariables['PageTabs'] = $PageTabs;

					$CurrentPageType = 2;
					break;
				case "home_groups":
					$TemplateName = 'profile_home_groups.html.twig';
					$PageVariables['PageTitle'] = "Control Panel :: " . $ProfileFriendRegistry['nickname'];

					$ActionChoices[] = array("icon" => $BasePath . "/public/images/" . $ActiveTheme . "/iconView.gif", "text" => "View my Profile", "link" => $BasePath . "/profiles/" . $ProfileSteamID, "link_class" => "linkAction");
					$ActionChoices[] = array("icon" => $BasePath . "/public/images/" . $ActiveTheme . "/iconEdit.gif", "text" => "Edit my Profile", "link" => $BasePath . "/profiles/" . $ProfileSteamID . '/edit', "link_class" => "linkAction");

					$PageVariables['profile_username'] = $ProfileFriendRegistry['nickname'];
					$PageVariables['profile_creationdate'] = GenerateMemberSince($ProfileRegistryData['AccountCreationTime']);
					$PageVariables['profile_steamrating'] = '0 - teh suck';

					require_once($RootPath . '/include/profile_previewfriends.php');
					require_once($RootPath . '/include/profile_home_groups.php');

					// Count total invites for the bubble
					$InviteBubbleCount = 0;
					try {
						$stmtBubble = $pdo->prepare("SELECT COUNT(*) as cnt FROM friends_friendslist WHERE friendRegistryID = :myID AND relationship = 2");
						$stmtBubble->bindParam(':myID', $ProfileUserID, PDO::PARAM_INT);
						$stmtBubble->execute();
						$InviteBubbleCount += $stmtBubble->fetch(PDO::FETCH_ASSOC)['cnt'];

						$stmtBubble2 = $pdo->prepare("SELECT COUNT(*) as cnt FROM friends_group_members WHERE friendRegistryID = :myID AND relation = 2");
						$stmtBubble2->bindParam(':myID', $ProfileUserID, PDO::PARAM_INT);
						$stmtBubble2->execute();
						$InviteBubbleCount += $stmtBubble2->fetch(PDO::FETCH_ASSOC)['cnt'];
					} catch (PDOException $e) {
						error_log('Error counting invites: ' . $e->getMessage());
					}

					$PageTabs = array();
					$PageTabs[] = array("State" => false, "ID" => "overviewTabOff", "Text" => "Overview", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/home");
					$PageTabs[] = array("State" => false, "ID" => "invitesTabOff", "Text" => "Invites", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/home/invites", "Bubble" => $InviteBubbleCount);
					$PageTabs[] = array("State" => true, "ID" => "groupsTabOn", "Text" => "Groups", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/home/groups");
					$PageVariables['PageTabs'] = $PageTabs;

					$CurrentPageType = 2;
					break;
				case "blotteredit":
					$TemplateName = 'profile_blotteredit.html.twig';
					$PageVariables['PageTitle'] = "Blotter Settings :: " . $ProfileFriendRegistry['nickname'];

					$ActionChoices[] = array("icon" => $BasePath . "/public/images/" . $ActiveTheme . "/iconView.gif", "text" => "View my Profile", "link" => $BasePath . "/profiles/" . $ProfileSteamID, "link_class" => "linkAction");
					$ActionChoices[] = array("icon" => $BasePath . "/public/images/" . $ActiveTheme . "/iconEdit.gif", "text" => "Edit my Profile", "link" => $BasePath . "/profiles/" . $ProfileSteamID . '/edit', "link_class" => "linkAction");

					$PageVariables['profile_username'] = $ProfileFriendRegistry['nickname'];
					$PageVariables['profile_creationdate'] = GenerateMemberSince($ProfileRegistryData['AccountCreationTime']);
					$PageVariables['profile_steamrating'] = '0 - teh suck';

					require_once($RootPath . '/include/profile_previewfriends.php');
					require_once($RootPath . '/include/global_blotter.php');

					$PageVariables['Settings'] = getBlotterSettings($ProfileUserID);

					// Count total invites for the bubble
					$InviteBubbleCount = 0;
					try {
						$stmtBubble = $pdo->prepare("SELECT COUNT(*) as cnt FROM friends_friendslist WHERE friendRegistryID = :myID AND relationship = 2");
						$stmtBubble->bindParam(':myID', $ProfileUserID, PDO::PARAM_INT);
						$stmtBubble->execute();
						$InviteBubbleCount += $stmtBubble->fetch(PDO::FETCH_ASSOC)['cnt'];

						$stmtBubble2 = $pdo->prepare("SELECT COUNT(*) as cnt FROM friends_group_members WHERE friendRegistryID = :myID AND relation = 2");
						$stmtBubble2->bindParam(':myID', $ProfileUserID, PDO::PARAM_INT);
						$stmtBubble2->execute();
						$InviteBubbleCount += $stmtBubble2->fetch(PDO::FETCH_ASSOC)['cnt'];
					} catch (PDOException $e) {
						error_log('Error counting invites: ' . $e->getMessage());
					}

					$PageTabs = array();
					$PageTabs[] = array("State" => true, "ID" => "overviewTabOn", "Text" => "Overview", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/home");
					$PageTabs[] = array("State" => false, "ID" => "invitesTabOff", "Text" => "Invites", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/home/invites", "Bubble" => $InviteBubbleCount);
					$PageTabs[] = array("State" => false, "ID" => "groupsTabOff", "Text" => "Groups", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/home/groups");
					$PageVariables['PageTabs'] = $PageTabs;

					$CurrentPageType = 2;
					break;
				case "blotteredit_save":
					require_once($RootPath . '/include/global_blotter.php');

					if ($_SERVER['REQUEST_METHOD'] === 'POST') {
						$settingKeys = array(
							'friendadded', 'achievementunlocked', 'receivednewgame', 'joinedgroup',
							'createsgroup', 'addedgametowishlist', 'recommendedgame', 'screenshotpublished',
							'videopublished', 'filefavorited', 'postedannouncement', 'scheduledevent',
							'selectednewpotw', 'promotednewadmin', 'receivesgroupcomment',
							'greenlightannouncement', 'workshopannouncement', 'followingpublishedugc',
							'taggedinscreenshot',
						);
						$newSettings = array();
						foreach ($settingKeys as $key) {
							$newSettings[$key] = isset($_POST[$key]) ? intval($_POST[$key]) : 0;
						}
						saveBlotterSettings($ProfileUserID, $newSettings);
					}

					header('Location: ' . $BasePath . '/profiles/' . $ProfileSteamID . '/home');
					exit;
				case "blotter_recent":
				case "myhistory":
				case "home":
					$mode = 'home';
					if (isset($_GET['blotter'])) $mode = 'recent';
					if ($_GET['action'] == 'blotter_recent') $mode = 'recent'; // Keep for compatibility if needed
					if ($_GET['action'] == 'myhistory') $mode = 'history';

					$TemplateName = 'profile_home.html.twig';
					if ($mode == 'history') $TemplateName = 'profile_history.html.twig';
					
					$PageVariables['PageTitle'] = "Control Panel";
					if ($mode == 'recent') $PageVariables['PageTitle'] = "All Recent Activity";
					if ($mode == 'history') $PageVariables['PageTitle'] = "Profile History";

					$ActionChoices[] = array("icon" => $BasePath . "/public/images/" . $ActiveTheme . "/iconView.gif", "text" => "View my Profile", "link" => $BasePath . "/profiles/" . $ProfileSteamID, "link_class" => "linkAction");
					$ActionChoices[] = array("icon" => $BasePath . "/public/images/" . $ActiveTheme . "/iconEdit.gif", "text" => "Edit my Profile", "link" => $BasePath . "/profiles/" . $ProfileSteamID . '/edit', "link_class" => "linkAction");
					$ActionChoices[] = array("icon" => $BasePath . "/public/images/" . $ActiveTheme . "/iconView.gif", "text" => "View Screenshots (0)", "link" => $BasePath . "/profiles/" . $ProfileSteamID . '/screenshots', "link_class" => "linkAction", "logged_in_only" => true);
					$ActionChoices[] = array("icon" => $BasePath . "/public/images/" . $ActiveTheme . "/iconView.gif", "text" => "View Videos (0)", "link" => $BasePath . "/profiles/" . $ProfileSteamID . '/videos', "link_class" => "linkAction", "logged_in_only" => true);
					$ActionChoices[] = array("icon" => $BasePath . "/public/images/" . $ActiveTheme . "/iconView.gif", "text" => "View Inventory", "link" => $BasePath . "/profiles/" . $ProfileSteamID . '/inventory', "link_class" => "linkAction");
					$ActionChoices[] = array("icon" => $BasePath . "/public/images/" . $ActiveTheme . "/iconView.gif", "text" => "View Workshop Files", "link" => $BasePath . "/profiles/" . $ProfileSteamID . '/myworkshopfiles', "link_class" => "linkAction");

					$PageVariables['profile_username'] = $ProfileFriendRegistry['nickname'];
					$PageVariables['profile_creationdate'] = GenerateMemberSince($ProfileRegistryData['AccountCreationTime']);
					$PageVariables['profile_steamrating'] = '0 - teh suck';

					// automatically get friend info for sidebar.
					require_once($RootPath . '/include/profile_previewfriends.php');

					// Get upcoming events in the next 30 days from all user's groups
					$UpcomingEvents = array();
					$UpcomingEventCount = 0;
					try {
						$stmtEvents = $pdo->prepare("
							SELECT e.UniqueID, e.EventName, e.EventType, e.StartDateTime, e.GroupID,
								fg.name as GroupName, fg.url as GroupUrl
							FROM community_group_events e
							INNER JOIN friends_group_members fgm ON e.GroupID = fgm.GroupID
							INNER JOIN friends_groups fg ON e.GroupID = fg.UniqueID
							WHERE fgm.friendRegistryID = :myID AND (fgm.relation = 3 OR fgm.relation = 1)
							AND e.StartDateTime >= NOW()
							AND e.StartDateTime <= DATE_ADD(NOW(), INTERVAL 30 DAY)
							ORDER BY e.StartDateTime ASC
						");
						$stmtEvents->bindParam(':myID', $ProfileUserID, PDO::PARAM_INT);
						$stmtEvents->execute();
						$eventRows = $stmtEvents->fetchAll(PDO::FETCH_ASSOC);

						foreach ($eventRows as $erow) {
							$evt = array();
							$evt['uniqueID'] = $erow['UniqueID'];
							$evt['eventName'] = $erow['EventName'];
							$evt['eventType'] = isset($erow['EventType']) ? $erow['EventType'] : '';
							$evt['startDateTime'] = $erow['StartDateTime'];
							$evt['groupID'] = $erow['GroupID'];
							$evt['groupName'] = $erow['GroupName'];
							$evt['groupUrl'] = $erow['GroupUrl'];

							$dt = new DateTime($erow['StartDateTime']);
							$evt['dateDay'] = $dt->format('j');
							$evt['dateMonth'] = $dt->format('M');
							$evt['dateFormatted'] = $dt->format('M j, Y g:ia');

							$UpcomingEvents[] = $evt;
						}
						$UpcomingEventCount = count($UpcomingEvents);
					} catch (PDOException $e) {
						error_log('Error getting upcoming events: ' . $e->getMessage());
					}

					$PageVariables['UpcomingEvents'] = $UpcomingEvents;
					$PageVariables['UpcomingEventCount'] = $UpcomingEventCount;

					if ($ActiveTheme == 'skin_2007') {
						// 2007 theme: show invites, events, and groups on one page instead of blotter
						require_once($RootPath . '/include/profile_home_invites.php');
						require_once($RootPath . '/include/profile_home_groups.php');
					} else {

						// 2008+ theme: show blotter
						require_once($RootPath . '/include/global_blotter.php');
						
						$perPage = 30;
						$currentPage = isset($_GET['p']) ? max(0, intval($_GET['p'])) : 0;
						$offset = $currentPage * $perPage;

						$PageVariables['BlotterData'] = BlotterGenerateData($ProfileID, $ProfileUserID, $mode, $perPage, $offset);
						$PageVariables['BlotterMode'] = $mode;
						
						$totalEvents = getBlotterCount($ProfileID, $ProfileUserID, $mode);
						$PageVariables['TotalPages'] = ceil($totalEvents / $perPage);
						$PageVariables['CurrentPage'] = $currentPage;
						$PageVariables['TotalItems'] = $totalEvents;
						$PageVariables['StartItem'] = $offset + 1;
						$PageVariables['EndItem'] = min($offset + $perPage, $totalEvents);
					}


					// Count total invites for the bubble
					$InviteBubbleCount = 0;
					try {
						$stmtBubble = $pdo->prepare("SELECT COUNT(*) as cnt FROM friends_friendslist WHERE friendRegistryID = :myID AND relationship = 2");
						$stmtBubble->bindParam(':myID', $ProfileUserID, PDO::PARAM_INT);
						$stmtBubble->execute();
						$InviteBubbleCount += $stmtBubble->fetch(PDO::FETCH_ASSOC)['cnt'];

						$stmtBubble2 = $pdo->prepare("SELECT COUNT(*) as cnt FROM friends_group_members WHERE friendRegistryID = :myID AND relation = 2");
						$stmtBubble2->bindParam(':myID', $ProfileUserID, PDO::PARAM_INT);
						$stmtBubble2->execute();
						$InviteBubbleCount += $stmtBubble2->fetch(PDO::FETCH_ASSOC)['cnt'];
					} catch (PDOException $e) {
						error_log('Error counting invites: ' . $e->getMessage());
					}

					$PageTabs = array();
					$PageTabs[] = array("State" => true, "ID" => "overviewTabOn", "Text" => "Overview", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/home");
					$PageTabs[] = array("State" => false, "ID" => "invitesTabOff", "Text" => "Invites", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/home/invites", "Bubble" => $InviteBubbleCount);
					$PageTabs[] = array("State" => false, "ID" => "groupsTabOff", "Text" => "Groups", "Link" => $BasePath . "/profiles/" . $ProfileSteamID . "/home/groups");
					$PageVariables['PageTabs'] = $PageTabs;

					$CurrentPageType = 2;
					break;

				case "home2":
					$TemplateName = 'profile_home2.html.twig';
					$PageVariables['PageTitle'] = "Control Panel :: " . $ProfileFriendRegistry['nickname'];

					$ActionChoices[] = array("icon" => $BasePath . "/public/images/" . $ActiveTheme . "/iconView.gif", "text" => "View my Profile", "link" => $BasePath . "/profiles/" . $ProfileSteamID, "link_class" => "linkAction");
					$ActionChoices[] = array("icon" => $BasePath . "/public/images/" . $ActiveTheme . "/iconEdit.gif", "text" => "Edit my Profile", "link" => $BasePath . "/profiles/" . $ProfileSteamID . '/edit', "link_class" => "linkAction");

					$PageVariables['profile_username'] = $ProfileFriendRegistry['nickname'];
					$PageVariables['profile_creationdate'] = GenerateMemberSince($ProfileRegistryData['AccountCreationTime']);
					$PageVariables['profile_steamrating'] = '0 - teh suck';

					// Get friend info for sidebar.
					require_once($RootPath . '/include/profile_previewfriends.php');

					// Get groups the user belongs to.
					require_once($RootPath . '/include/profile_home_groups.php');

					// Get owned games from DerivedSubscribedAppsRecord.
					$OwnedGames = array();
					try {
						$stmtApps = $pdo->prepare("SELECT DerivedSubscribedAppsRecord FROM userregistry WHERE UniqueID = :uid");
						$stmtApps->bindParam(':uid', $ProfileUserID, PDO::PARAM_INT);
						$stmtApps->execute();
						$appsRow = $stmtApps->fetch(PDO::FETCH_ASSOC);

						if ($appsRow && !empty($appsRow['DerivedSubscribedAppsRecord'])) {
							$appIds = explode(',', $appsRow['DerivedSubscribedAppsRecord']);
							foreach ($appIds as $appId) {
								$appId = trim($appId);
								if (is_numeric($appId) && $appId > 0) {
									$game = array();
									$game['appid'] = $appId;
									$game['name'] = App2name($appId);
									$game['icon'] = App2ico($appId);
									$OwnedGames[] = $game;
								}
							}
						}
					} catch (PDOException $e) {
						error_log('Error getting owned games: ' . $e->getMessage());
					}

					// Sort games alphabetically by name.
					usort($OwnedGames, function($a, $b) {
						return strcasecmp($a['name'], $b['name']);
					});

					$PageVariables['OwnedGames'] = $OwnedGames;
					$PageVariables['TotalOwnedGames'] = count($OwnedGames);

					// Get recently played games from play history.
					$RecentGames = array();
					try {
						$stmtRecent = $pdo->prepare("
							SELECT fph.AppID, sa.Name, MAX(fph.start_datetime) as last_played,
								SUM(TIMESTAMPDIFF(MINUTE, fph.start_datetime, COALESCE(fph.end_datetime, NOW()))) as total_minutes
							FROM friends_play_history fph
							LEFT JOIN steamapplications sa ON fph.AppID = sa.AppID
							WHERE fph.friendRegistryID = :uid
							GROUP BY fph.AppID
							ORDER BY last_played DESC
							LIMIT 5
						");
						$stmtRecent->bindParam(':uid', $ProfileUserID, PDO::PARAM_INT);
						$stmtRecent->execute();
						$recentRows = $stmtRecent->fetchAll(PDO::FETCH_ASSOC);

						foreach ($recentRows as $row) {
							$game = array();
							$game['appid'] = $row['AppID'];
							$game['name'] = isset($row['Name']) ? $row['Name'] : App2name($row['AppID']);
							$game['icon'] = App2ico($row['AppID']);
							$hours = round($row['total_minutes'] / 60, 1);
							$game['hours'] = $hours;
							$RecentGames[] = $game;
						}
					} catch (PDOException $e) {
						error_log('Error getting recent games: ' . $e->getMessage());
					}

					$PageVariables['RecentGames'] = $RecentGames;

					$CurrentPageType = 2;
					break;
			default:
				$CurrentPageType = 3;
				$TemplateName  = 'profile_front.html.twig';
				$PageVariables['PageTitle'] = $ProfileFriendRegistry['nickname'];
				
				// provide profile data to template engine.
				foreach ($ProfileData as $key => $value) {
					switch ($key) {
						case "UniqueID":
						case "friendRegistryID":
						case "welcome":
						case "onetime_pass":
							break;
						default:
							$PageVariables[$key] = $value;
							break;;
					}
				}
				
				$ActionChoices[] = array("icon" => $BasePath . "/public/images/" . $ActiveTheme . "/iconEdit.gif", "text" => "Edit your profile", "link" => $BasePath . "/profiles/" . $ProfileSteamID . '/edit', "link_class" => "linkAction");
				
				$PageVariables['profile_country'] = $country_code[$ProfileData['country']];
				$PageVariables['profile_flag'] = strtolower($ProfileData['country']);
				$PageVariables['profile_username'] = $ProfileFriendRegistry['nickname'];
				$PageVariables['profile_creationdate'] = GenerateMemberSince($ProfileRegistryData['AccountCreationTime']);
				$PageVariables['profile_steamrating'] = '0 - teh suck';
				
				require_once($RootPath . '/include/profile_previewfriends.php');

				$PageVariables['ProfileWelcomed'] = true;
				$PageVariables['profile_comments'] = BuildComments($ProfileID);

				// I swear to god if this breaks for xjr I am actually going to kms
				$PageVariables['profile_totalcomments'] = GetTotalCommentsCount($ProfileID);

				// Load groups for profile view
				require_once($RootPath . '/include/profile_home_groups.php');
				break;
			}
		}
	}
	else
	{
		// Viewing someone elses profile.
		if ($ProfileData['welcome'] == 0)
		{
			$PageVariables['ProfileWelcomed'] = false;
			$ActionChoices[] = array("icon" => $BasePath . "/public/images/" . $ActiveTheme . "/iconAddFriend.gif", "text" => "Add to your friends list", "link" => "steam://friends/add/" . $ProfileSteamID, "link_class" => "linkAction");
			switch ($_GET['action']) {
				case "allcomments":
				case "friends":
				case "home":
				case "home2":
					header('Location: ' . $BasePath . '/login.php');
					exit;
			}
		}
		else
		{
			$PageVariables['ProfileWelcomed'] = true;
			// TODO: First check user status and if we are playing a game.
			switch ($_GET['action']) {
				case "allcomments":
					$TemplateName = 'profile_comments.html.twig';
					$PageVariables['PageTitle'] = "All comments.";
					$PageVariables['profile_username'] = $ProfileFriendRegistry['nickname'];	
					require_once($RootPath . '/include/profile_allcomments.php');
					break;
				case "friends":
					$TemplateName = 'profile_friends.html.twig';
					$PageVariables['PageTitle'] = "Viewing all friends.";
					$PageVariables['profile_nickname'] = $ProfileFriendRegistry['nickname'];
					require_once($RootPath . '/include/profile_allfriends.php');
					break;
				case "home":
				case "home2":
					header('Location: ' . $BasePath . '/login.php');
					exit;
				default:
					$TemplateName  = 'profile_front.html.twig';
					$PageVariables['PageTitle'] = $ProfileFriendRegistry['nickname'];
				
					// provide profile data to template engine.
					foreach ($ProfileData as $key => $value) {
						switch ($key) {
							case "UniqueID":
							case "friendRegistryID":
							case "welcome":
							case "onetime_pass":
								break;
							default:
								$PageVariables[$key] = $value;
								break;
						}
					}
				
					$PageVariables['profile_country'] = $country_code[$ProfileData['country']];
					$PageVariables['profile_flag'] = strtolower($ProfileData['country']);
					$PageVariables['profile_username'] = $ProfileFriendRegistry['nickname'];
					$PageVariables['profile_creationdate'] = GenerateMemberSince($ProfileRegistryData['AccountCreationTime']);
					$PageVariables['profile_steamrating'] = '0 - teh suck';
				
					$PageVariables['profile_comments'] = BuildComments($ProfileID);
				
					// Grab friends data.
					require_once($RootPath . '/include/profile_previewfriends.php');

					// I swear to god if this breaks for xjr I am actually going to kms
					$PageVariables['profile_totalcomments'] = GetTotalCommentsCount($ProfileID);

					// Load groups for profile view
					require_once($RootPath . '/include/profile_home_groups.php');
					break;
			}

			// Check if the logged-in user is friends with this profile
			$IsFriendWithProfile = false;
			if ($IsLoggedIn && isset($_SESSION['my_userid'])) {
				try {
					$stmtFriend = $pdo->prepare("SELECT relationship FROM friends_friendslist WHERE friendRegistryID = :myID AND friendsaccountID = :theirID AND relationship = 3");
					$stmtFriend->bindParam(':myID', $_SESSION['my_userid'], PDO::PARAM_INT);
					$stmtFriend->bindParam(':theirID', $ProfileUserID, PDO::PARAM_INT);
					$stmtFriend->execute();
					$IsFriendWithProfile = ($stmtFriend->rowCount() > 0);
				} catch (PDOException $e) {
					error_log('Error checking friendship: ' . $e->getMessage());
				}
			}

			if ($IsFriendWithProfile) {
				// Friend-specific actions

				// 1. Join game in progress (if friend is in-game)
				if (isset($ProfileFriendRegistry['currently_playing']) && $ProfileFriendRegistry['currently_playing'] > 0) {
					$ActionChoices[] = array(
						"icon" => $BasePath . "/public/images/" . $ActiveTheme . "/iconJoinGame.gif",
						"text" => "Join game in progress",
						"link" => "steam://joinlobby/" . $ProfileFriendRegistry['currently_playing'] . "//" . $ProfileSteamID,
						"link_class" => "linkActionInGame"
					);
				}

				// 2. Invite to join your group (if friend is not in all our groups)
				$MyGroupsForInvite = array();
				if ($IsLoggedIn && isset($_SESSION['my_userid'])) {
					try {
						$stmtMyGroups = $pdo->prepare("
							SELECT fg.UniqueID, fg.name, fg.url
							FROM friends_group_members fgm
							INNER JOIN friends_groups fg ON fgm.GroupID = fg.UniqueID
							WHERE fgm.friendRegistryID = :myID AND (fgm.relation = 3 OR fgm.relation = 1)
							AND fg.UniqueID NOT IN (
								SELECT GroupID FROM friends_group_members
								WHERE friendRegistryID = :theirID AND (relation = 3 OR relation = 1)
							)
							ORDER BY fg.name ASC
						");
						$stmtMyGroups->bindParam(':myID', $_SESSION['my_userid'], PDO::PARAM_INT);
						$stmtMyGroups->bindParam(':theirID', $ProfileUserID, PDO::PARAM_INT);
						$stmtMyGroups->execute();
						$MyGroupsForInvite = $stmtMyGroups->fetchAll(PDO::FETCH_ASSOC);
					} catch (PDOException $e) {
						error_log('Error getting groups for invite: ' . $e->getMessage());
					}
				}

				if (count($MyGroupsForInvite) > 0) {
					$ActionChoices[] = array(
						"icon" => $BasePath . "/public/images/" . $ActiveTheme . "/iconAddtoGroup.gif",
						"text" => "Invite to join your group",
						"link" => "javascript:showGroupInviteModal()",
						"link_class" => "linkAction"
					);
					$PageVariables['MyGroupsForInvite'] = $MyGroupsForInvite;
				}

				// 3. Send a message
				$ActionChoices[] = array(
					"icon" => $BasePath . "/public/images/" . $ActiveTheme . "/iconChat.gif",
					"text" => "Send a message",
					"link" => "steam://friends/message/" . $ProfileSteamID,
					"link_class" => "linkAction"
				);
			}

			$ActionChoices[] = array("icon" => $BasePath . "/public/images/" . $ActiveTheme . "/iconAddFriend.gif", "text" => "Add to your friends list", "link" => "steam://friends/add/" . $ProfileSteamID, "link_class" => "linkAction");
		}
	}
}
else
{
	header('Location: ' . $BasePath . '/error.php?error=3');
	exit;
}

// Are we vac banned?
try {
	$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM vacbans WHERE friendRegistryID = :friendRegistryID LIMIT 1");
	$stmt->bindParam(':friendRegistryID', $ProfileUserID, PDO::PARAM_INT);
	$stmt->execute();
	$result = $stmt->fetch(PDO::FETCH_ASSOC);

	$PageVariables['IsVacBanned'] = ($result['count'] == 1);
} catch (PDOException $e) {
	error_log("Database error: " . $e->getMessage());
	$PageVariables['IsVacBanned'] = false;
}


// Here we pass variables to twig.
$PageVariables['CurrentPageType'] = $CurrentPageType;
$PageVariables['IsLoggedIn'] = $IsLoggedIn;
$PageVariables['ActionChoices'] = $ActionChoices;
$PageVariables['MySteamID'] = $MyID;
$PageVariables['MyUserID'] = @$_SESSION['my_userid'];
$PageVariables['ProfileSteamID'] = $ProfileSteamID;
$PageVariables['ProfileAlias'] = $ProfileUrlAlias;
$PageVariables['ProfileIsMine'] = $ProfileIsMine;
$PageVariables['ProfileLastOnline'] = $ProfileLastOnline;

// Report Violation data for view profile pages (not edit/home pages)
if (!$ProfileIsMine && isset($_GET['action']) && in_array($_GET['action'], array('view', 'friends', 'allcomments', ''))) {
	$PageVariables['ReportPageType'] = 'Player';
	$PageVariables['ReportTypeID'] = $ProfileSteamID;
} elseif (!isset($_GET['action']) && !$ProfileIsMine) {
	$PageVariables['ReportPageType'] = 'Player';
	$PageVariables['ReportTypeID'] = $ProfileSteamID;
}
echo $twig->render($TemplateName, $PageVariables);
//echo var_dump(BuildComments($ProfileID));
?>
