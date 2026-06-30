<?php
ob_start(); // Buffer output to prevent stray whitespace from breaking XML responses
require_once(dirname(__DIR__) . '/include/global.php');

if (!$IsLoggedIn)
{
	ob_end_clean();
	die('You must be logged in to perform this action.');
}

require_once($RootPath . '/include/global_profile.php');
require_once($RootPath . '/include/countries.php');

// Check if profile is locked by admin
$myProfileData = GetProfileData($_SESSION['my_userid']);
if ($myProfileData && isset($myProfileData['is_locked']) && $myProfileData['is_locked'] == 1) {
	ob_end_clean();
	die('Your profile has been locked by an administrator and cannot be edited.');
}

function geo_fetch_states($countryCode) {
	global $pdo;

	$stmt = $pdo->prepare("SELECT iso2, name FROM states WHERE country_code = :cc ORDER BY name ASC");
	$stmt->bindParam(':cc', $countryCode, PDO::PARAM_STR);
	$stmt->execute();

	$states = array();
	foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
		if (!isset($row['iso2']) || $row['iso2'] === '') {
			continue;
		}
		$states[] = array('code' => $row['iso2'], 'name' => $row['name']);
	}

	return $states;
}

function geo_fetch_cities($countryCode, $stateCode = null) {
	global $pdo;

	if ($stateCode !== null && $stateCode !== '') {
		$stmt = $pdo->prepare("SELECT DISTINCT name FROM cities WHERE country_code = :cc AND state_code = :sc ORDER BY name ASC");
		$stmt->bindParam(':cc', $countryCode, PDO::PARAM_STR);
		$stmt->bindParam(':sc', $stateCode, PDO::PARAM_STR);
	} else {
		$stmt = $pdo->prepare("SELECT DISTINCT name FROM cities WHERE country_code = :cc ORDER BY name ASC");
		$stmt->bindParam(':cc', $countryCode, PDO::PARAM_STR);
	}

	$stmt->execute();

	$cities = array();
	foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
		$cities[] = array('name' => $row['name']);
	}

	return $cities;
}


//http://192.168.0.187/actions/EditProcess?sId=76561197960265748&type=locationUpdate&country=BH
// type=profileSave&personaName=asdasd&real_name=&headline=&summary=No+information+given.&customURL=76561197960265748&country=&state=&city=&weblink_1_title=&weblink_1_url=&weblink_2_title=&weblink_2_url=&weblink_3_title=&weblink_3_url=
if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
	if (!isset($_POST['type']))
	{
		if (!isset($_GET['type']))
		{
			die('Not allowed.');
		}
		else
		{
			$ReqType = strtolower($_GET['type']);
		}
	}
	else
	{
		switch ($_POST['type']) {
			case 'profileSave': //Future proof
				break;
			default:
				break;
		}

			$ReqType = strtolower($_POST['type']);
	}

	//die(print_r($_POST));

	if ($ReqType == 'profilesettings')
	{
		$ProfileUserID = $_SESSION['my_steamid'];
		$friendRegistryID = steamID64ToAccountId($ProfileUserID);

		$TheData = array();

		// Map privacy setting to integer
		if (isset($_POST['privacySetting']))
		{
			switch ($_POST['privacySetting']) {
				case 'public':
					$TheData['profile_visibility'] = 0;
					break;
				case 'friendsonly':
					$TheData['profile_visibility'] = 1;
					break;
				case 'private':
					$TheData['profile_visibility'] = 2;
					break;
			}
		}

		// Map comment setting to integer
		if (isset($_POST['commentSetting']))
		{
			switch ($_POST['commentSetting']) {
				case 'commentanyone':
					$TheData['comment_permissions'] = 0;
					break;
				case 'commentfriendsonly':
					$TheData['comment_permissions'] = 1;
					break;
				case 'commentselfonly':
					$TheData['comment_permissions'] = 2;
					break;
			}
		}

		if (updateProfile($friendRegistryID, $TheData))
		{
			header('Location: ' . $BasePath . '/profiles/'.$MyID.'/edit/settings');
			exit;
		}
		else
		{
			header('Location: ' . $BasePath . '/profiles/'.$MyID.'/edit/settings?error=100,');
			exit;
		}
	}
	elseif ($ReqType == 'profilesave')
	{
		$Failed = false;
		$Errors = array();
		// Update full profile.
		$ProfileUserID = $_SESSION['my_steamid'];


		// Quickly validate things.
		if (isset($_POST['personaName']) && strlen($_POST['personaName']) < 2)
		{
			$Failed = true;
			$Errors[] = 12;
		}

		if (isset($_POST['real_name']) && strlen($_POST['real_name']) > 30)
		{
			// This is a long name.
			$Failed = true;
			$Errors[] = 1;
		}

		if (isset($_POST['headline']) && strlen($_POST['headline']) > 255)
		{
			// Too long.
			$Failed = true;
			$Errors[] = 2;
		}

		if (isset($_POST['summary']) && strlen($_POST['summary']) > 3000)
		{
			$Failed = true;
			$Errors[] = 3;
		}
		$TheTest = GetProfileDataURL($_POST['customURL']);

		if (isset($_POST['customURL']) && isset($TheTest))
		{
			// if this url is already taken is it mine?
			if ($TheTest['friendRegistryID'] != $_SESSION['my_userid'])
			{
				// Taken by someone that does not have my id.
				$Failed =  true;
				$Errors[] = 4;
			}
		}

		if (isset($_POST['country']) && strlen($_POST['country']) > 2 || !isset($country_code[$_POST['country']]) )
		{
			$Failed = true;
			$Errors[] = 5;
		}



		// 128
		for ($i = 1; $i <= 3; $i++) {
			if (isset($_POST['weblink_'.$i.'_title']) && strlen($_POST['weblink_'.$i.'_title']) > 128)
			{
				$Failed = true;
				$Errors[] = 5 + $i;
			}
		}

		// Fail if variables are invalid.
		if ($Failed)
		{
			$temp = "";
			foreach ($Errors as $index => $value) {
				$temp = $temp . strval($value);
				if ($index !== array_key_last($Errors)) {
					$temp = $temp . ', ';
				}
			}
			header('Location: ' . $BasePath . '/profiles/'.$MyID.'/edit?error='.$temp);
			exit;
		}

		$friendRegistryID = steamID64ToAccountId($ProfileUserID);

		// Save Profile Name (personaName) to friends_registry.nickname
		if (isset($_POST['personaName']) && $_POST['personaName'] !== '')
		{
			$newNickname = strip_tags($_POST['personaName']);
			try {
				$stmt = $pdo->prepare("UPDATE `friends_registry` SET `nickname` = :nickname WHERE `accountID` = :accountID");
				$stmt->bindParam(':nickname', $newNickname, PDO::PARAM_STR);
				$stmt->bindParam(':accountID', $friendRegistryID, PDO::PARAM_INT);
				$stmt->execute();

				// Update session so the header reflects the change immediately
				$_SESSION['nickname'] = $newNickname;
			} catch (PDOException $e) {
				error_log('Failed to update nickname: ' . $e->getMessage());
			}
		}

		$TheData = array();

		$AllowedHtml = '<b><i><u><marquee>';

		// Here we set the variables.
		if (isset($_POST['real_name'])) { $TheData['real_name'] = strip_tags($_POST['real_name'], $AllowedHtml); }
		if (isset($_POST['headline'])) { $TheData['headLine'] = strip_tags($_POST['headline'], $AllowedHtml); }
		if (isset($_POST['summary'])) { $TheData['summary'] = strip_tags($_POST['summary'], $AllowedHtml); }
		if (isset($_POST['customURL'])) { $TheData['profile_url'] = strip_tags($_POST['customURL']); }
		if (isset($_POST['country'])) { $TheData['country'] = strip_tags($_POST['country']); }
		if (isset($_POST['state'])) { $TheData['state'] = strip_tags($_POST['state']); }
		if (isset($_POST['city'])) { $TheData['city'] = strip_tags($_POST['city']); }

		if (isset($_POST['weblink_1_title'])) { $TheData['website_title1'] = strip_tags($_POST['weblink_1_title']); }
		if (isset($_POST['weblink_1_url'])) { $TheData['website_url1'] = strip_tags($_POST['weblink_1_url']); }

		if (isset($_POST['weblink_2_title'])) { $TheData['website_title2'] = strip_tags($_POST['weblink_2_title']); }
		if (isset($_POST['weblink_2_url'])) { $TheData['website_url2'] = strip_tags($_POST['weblink_2_url']); }

		if (isset($_POST['weblink_3_title'])) { $TheData['website_title3'] = strip_tags($_POST['weblink_3_title']); }
		if (isset($_POST['weblink_3_url'])) { $TheData['website_url3'] = strip_tags($_POST['weblink_3_url']); }

		if (updateProfile($friendRegistryID, $TheData))
		{
			// TODO: Handle id vs profiles.
			header('Location: ' . $BasePath . '/profiles/'.$MyID.'/edit');
			exit;
		}
		else
		{
			header('Location: ' . $BasePath . '/profiles/'.$MyID.'/edit?error=100,');
			exit;
		}
	}
}
elseif ($_SERVER['REQUEST_METHOD'] === 'GET')
{
	if (!isset($_GET['type']))
	{
		die('Not allowed.');
	}
	else
	{
		switch ($_GET['type']) {
			case 'profileSave':
			case 'locationUpdate':
			case 'groupDetails':
			case 'profile':
				break;
			default:
				die('Not allowed.');
		}
	}

	$ReqType = strtolower($_GET['type']);

	if ($ReqType == 'locationupdate')
	{
		$sendJsonError = function($message) {
			if (ob_get_level()) ob_end_clean();
			header('Content-Type: application/json; charset=UTF-8');
			echo json_encode(array('ok' => false, 'error' => $message));
			exit;
		};

		if (!isset($_GET['sId'])) { $sendJsonError('missing or bad steamid.'); }

		if ($_GET['sId'] != $_SESSION['my_steamid']) { $sendJsonError('You do not have permission to perform this.'); }

		if (!isset($_GET['country']))
		{
			$sendJsonError('No country selected.');
		}

		if (!array_key_exists($_GET['country'], $country_code))
		{
			$sendJsonError('Invalid country');
		}

		$reqCountry = $_GET['country'];
		$reqState = isset($_GET['state']) ? trim($_GET['state']) : '';

		// Discard any stray output from includes
		if (ob_get_level()) ob_end_clean();
		ob_start();

		header('Content-Type: application/json; charset=UTF-8');

		$response = array(
			'ok' => true,
			'changeType' => ($reqState !== '' ? 'state' : 'country'),
			'states' => array(),
			'cities' => array(),
		);

		try {
			if ($reqState !== '')
			{
				$response['cities'] = geo_fetch_cities($reqCountry, $reqState);
			}
			else
			{
				$response['states'] = geo_fetch_states($reqCountry);
				if (count($response['states']) == 0)
				{
					$response['cities'] = geo_fetch_cities($reqCountry);
				}
			}
		} catch (Exception $e) {
			$response = array(
				'ok' => false,
				'error' => $e->getMessage(),
			);
		}

		ob_end_clean();
		echo json_encode($response);
		exit;
	}
	elseif ($ReqType == 'groupdetails')
	{
		// Fetch group details for primary group dropdown preview
		if (!isset($_GET['sId']) || $_GET['sId'] != $_SESSION['my_steamid']) {
			if (ob_get_level()) ob_end_clean();
			header('Content-Type: text/xml; charset=UTF-8');
			echo '<?xml version="1.0" encoding="UTF-8"?><response><results>Permission denied</results></response>';
			exit;
		}

		$groupId = isset($_GET['groupId']) ? intval($_GET['groupId']) : 0;

		if (ob_get_level()) ob_end_clean();
		header('Content-Type: text/xml; charset=UTF-8');

		if ($groupId <= 0) {
			echo '<?xml version="1.0" encoding="UTF-8"?><response><results>Invalid group</results></response>';
			exit;
		}

		try {
			$friendRegistryID = steamID64ToAccountId($_SESSION['my_steamid']);
			$stmtGroup = $pdo->prepare("
				SELECT fg.UniqueID, fg.name, fg.abbreviated_name, fg.url, fg.avatar
				FROM friends_groups fg
				INNER JOIN friends_group_members fgm ON fg.UniqueID = fgm.GroupID
				WHERE fg.UniqueID = :groupID AND fgm.friendRegistryID = :accountID AND (fgm.relation = 3 OR fgm.relation = 1)
			");
			$stmtGroup->bindParam(':groupID', $groupId, PDO::PARAM_INT);
			$stmtGroup->bindParam(':accountID', $friendRegistryID, PDO::PARAM_INT);
			$stmtGroup->execute();
			$groupData = $stmtGroup->fetch(PDO::FETCH_ASSOC);

			if (!$groupData) {
				echo '<?xml version="1.0" encoding="UTF-8"?><response><results>Invalid group</results></response>';
				exit;
			}

			$groupName = htmlspecialchars($groupData['name'], ENT_XML1, 'UTF-8');
			$groupAbbrev = htmlspecialchars($groupData['abbreviated_name'] ?: '', ENT_XML1, 'UTF-8');
			$groupUrl = htmlspecialchars($groupData['url'] ?: '', ENT_XML1, 'UTF-8');

			// Build avatar URL
			if (isset($groupData['avatar']) && $groupData['avatar'] != '') {
				$groupAvatar = $BasePath . '/steamcommunity/public/images/avatars/' . substr($groupData['avatar'], 0, 2) . '/' . $groupData['avatar'] . '_full.jpg';
			} else {
				global $default_avatar;
				$groupAvatar = $BasePath . '/steamcommunity/public/images/avatars/' . substr($default_avatar, 0, 2) . '/' . $default_avatar . '_full.jpg';
			}

			// Also save this as the new primary group
			$stmtSave = $pdo->prepare("UPDATE friends_registry SET primary_groupID = :groupID WHERE accountID = :accountID");
			$stmtSave->bindParam(':groupID', $groupId, PDO::PARAM_INT);
			$stmtSave->bindParam(':accountID', $friendRegistryID, PDO::PARAM_INT);
			$stmtSave->execute();

			echo '<?xml version="1.0" encoding="UTF-8"?>';
			echo '<response>';
			echo '<results>OK</results>';
			echo '<groupId>' . $groupId . '</groupId>';
			echo '<groupLink>/groups/' . $groupUrl . '</groupLink>';
			echo '<groupName>' . $groupName . '</groupName>';
			echo '<groupAbbreviation>' . $groupAbbrev . '</groupAbbreviation>';
			echo '<groupAvatar>' . htmlspecialchars($groupAvatar, ENT_XML1, 'UTF-8') . '</groupAvatar>';
			echo '</response>';
			exit;
		} catch (PDOException $e) {
			error_log('Error fetching group details: ' . $e->getMessage());
			echo '<?xml version="1.0" encoding="UTF-8"?><response><results>Database error</results></response>';
			exit;
		}
	}
	elseif ($ReqType == 'profile')
	{
		// Handle individual field saves via AJAX (saveField in profile_edit_functions.js)
		if (!isset($_GET['sId']) || $_GET['sId'] != $_SESSION['my_steamid']) {
			if (ob_get_level()) ob_end_clean();
			header('Content-Type: text/xml; charset=UTF-8');
			echo '<?xml version="1.0" encoding="UTF-8"?><response><results>Permission denied</results></response>';
			exit;
		}

		$fieldId = isset($_GET['fieldId']) ? $_GET['fieldId'] : '';
		$newContent = isset($_GET['newContent']) ? $_GET['newContent'] : '';

		if (ob_get_level()) ob_end_clean();
		header('Content-Type: text/xml; charset=UTF-8');

		$friendRegistryID = steamID64ToAccountId($_SESSION['my_steamid']);
		$result = 'OK';

		try {
			if ($fieldId == 'primaryGroup') {
				$groupId = intval($newContent);
				$stmtCheck = $pdo->prepare("SELECT 1 FROM friends_group_members WHERE GroupID = :groupID AND friendRegistryID = :accountID AND (relation = 3 OR relation = 1) LIMIT 1");
				$stmtCheck->bindParam(':groupID', $groupId, PDO::PARAM_INT);
				$stmtCheck->bindParam(':accountID', $friendRegistryID, PDO::PARAM_INT);
				$stmtCheck->execute();

				if ($stmtCheck->fetchColumn()) {
					$stmtSave = $pdo->prepare("UPDATE friends_registry SET primary_groupID = :groupID WHERE accountID = :accountID");
					$stmtSave->bindParam(':groupID', $groupId, PDO::PARAM_INT);
					$stmtSave->bindParam(':accountID', $friendRegistryID, PDO::PARAM_INT);
					$stmtSave->execute();
				} else {
					$result = 'Invalid group';
				}
			} else {
				$result = 'Unknown field';
			}
		} catch (PDOException $e) {
			error_log('Error saving field ' . $fieldId . ': ' . $e->getMessage());
			$result = 'Database error';
		}

		$safeFieldId = htmlspecialchars($fieldId, ENT_XML1, 'UTF-8');
		$safeContent = htmlspecialchars($newContent, ENT_XML1, 'UTF-8');

		echo '<?xml version="1.0" encoding="UTF-8"?>';
		echo '<response>';
		echo '<fieldId>' . $safeFieldId . '</fieldId>';
		echo '<results>' . $result . '</results>';
		echo '<newContent>' . $safeContent . '</newContent>';
		echo '</response>';
		exit;
	}
}
else
{
	die('Unsupported or not allowed.');
}
?>
