<?php
require_once(dirname(__DIR__) . '/include/global.php');

if (!$IsLoggedIn)
{
	header('Location: ' . $BasePath . '/');
	exit;
}

require_once($RootPath . '/include/global_profile.php');
require_once($RootPath . '/include/global_blotter.php');
require_once($RootPath . '/include/countries.php');
require_once($RootPath . '/include/group_stuff.php');

$step = isset($_GET['step']) ? intval($_GET['step']) : 0;

// Handle AJAX availability check
if (isset($_GET['checkAvail']))
{
	header('Content-Type: application/json; charset=UTF-8');

	$field = isset($_GET['field']) ? $_GET['field'] : '';
	$value = isset($_GET['value']) ? trim($_GET['value']) : '';

	if ($value === '')
	{
		echo json_encode(array('available' => false, 'message' => 'Value cannot be empty.'));
		exit;
	}

	$columnMap = array(
		'groupName' => 'name',
		'abbreviation' => 'abbreviated_name',
		'groupLink' => 'url',
	);

	if (!isset($columnMap[$field]))
	{
		echo json_encode(array('available' => false, 'message' => 'Invalid field.'));
		exit;
	}

	$column = $columnMap[$field];

	try {
		$stmt = $pdo->prepare("SELECT COUNT(*) FROM friends_groups WHERE `$column` = :val");
		$stmt->bindParam(':val', $value, PDO::PARAM_STR);
		$stmt->execute();
		$count = $stmt->fetchColumn();
		$available = ($count == 0);
	} catch (PDOException $e) {
		error_log('Availability check error: ' . $e->getMessage());
		echo json_encode(array('available' => false, 'message' => 'Database error.'));
		exit;
	}

	echo json_encode(array('available' => $available));
	exit;
}

// Step 2 POST: Save group profile edits
if ($step == 2 && $_SERVER['REQUEST_METHOD'] === 'POST')
{
	$groupId = isset($_GET['x']) ? intval($_GET['x']) : 0;

	if ($groupId <= 0)
	{
		header('Location: ' . $BasePath . '/actions/GroupCreate');
		exit;
	}

	// Verify ownership
	$friendRegistryID = steamID64ToAccountId($_SESSION['my_steamid']);
	$stmt = $pdo->prepare("SELECT UniqueID, url FROM friends_groups WHERE UniqueID = :gid AND owner_accountID = :ownerID");
	$stmt->bindParam(':gid', $groupId, PDO::PARAM_INT);
	$stmt->bindParam(':ownerID', $friendRegistryID, PDO::PARAM_INT);
	$stmt->execute();
	$group = $stmt->fetch(PDO::FETCH_ASSOC);

	if (!$group)
	{
		header('Location: ' . $BasePath . '/actions/GroupCreate');
		exit;
	}

	$AllowedHtml = '<b><i><u><marquee>';
	$updateData = array();

	if (isset($_POST['abbreviation'])) { $updateData['abbreviated_name'] = strip_tags($_POST['abbreviation']); }
	if (isset($_POST['headline'])) { $updateData['headLine'] = strip_tags($_POST['headline'], $AllowedHtml); }
	if (isset($_POST['summary'])) { $updateData['summary'] = strip_tags($_POST['summary'], $AllowedHtml); }
	if (isset($_POST['customURL'])) { $updateData['url'] = strip_tags($_POST['customURL']); }
	if (isset($_POST['country'])) { $updateData['country'] = strip_tags($_POST['country']); }
	if (isset($_POST['state'])) { $updateData['state'] = strip_tags($_POST['state']); }
	if (isset($_POST['city'])) { $updateData['city'] = strip_tags($_POST['city']); }

	if (isset($_POST['weblink_1_title'])) { $updateData['website_title1'] = strip_tags($_POST['weblink_1_title']); }
	if (isset($_POST['weblink_1_url'])) { $updateData['website_url1'] = strip_tags($_POST['weblink_1_url']); }
	if (isset($_POST['weblink_2_title'])) { $updateData['website_title2'] = strip_tags($_POST['weblink_2_title']); }
	if (isset($_POST['weblink_2_url'])) { $updateData['website_url2'] = strip_tags($_POST['weblink_2_url']); }
	if (isset($_POST['weblink_3_title'])) { $updateData['website_title3'] = strip_tags($_POST['weblink_3_title']); }
	if (isset($_POST['weblink_3_url'])) { $updateData['website_url3'] = strip_tags($_POST['weblink_3_url']); }

	if (!empty($updateData))
	{
		$setParts = array();
		$params = array(':gid' => $groupId);
		foreach ($updateData as $col => $val)
		{
			$setParts[] = "`$col` = :$col";
			$params[":$col"] = $val;
		}

		$sql = "UPDATE friends_groups SET " . implode(', ', $setParts) . " WHERE UniqueID = :gid";
		$stmt = $pdo->prepare($sql);
		$stmt->execute($params);
	}

	// Redirect to group profile
	$groupUrl = isset($_POST['customURL']) && $_POST['customURL'] !== '' ? strip_tags($_POST['customURL']) : $group['url'];
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrl) . '/');
	exit;
}

// Step 1 POST: Create the group and redirect to step 2
if ($step == 1 && $_SERVER['REQUEST_METHOD'] === 'POST')
{
	$groupName = isset($_POST['groupName']) ? trim($_POST['groupName']) : '';
	$abbreviation = isset($_POST['abbreviation']) ? trim($_POST['abbreviation']) : '';
	$groupLink = isset($_POST['groupLink']) ? trim($_POST['groupLink']) : '';
	$bIsPublic = isset($_POST['bIsPublic']) ? 1 : 0;

	if ($groupName === '' || $abbreviation === '' || $groupLink === '')
	{
		header('Location: ' . $BasePath . '/actions/GroupCreate');
		exit;
	}

	// Re-verify availability
	$stmt = $pdo->prepare("SELECT COUNT(*) FROM friends_groups WHERE name = :name OR abbreviated_name = :abbr OR url = :url");
	$stmt->bindParam(':name', $groupName, PDO::PARAM_STR);
	$stmt->bindParam(':abbr', $abbreviation, PDO::PARAM_STR);
	$stmt->bindParam(':url', $groupLink, PDO::PARAM_STR);
	$stmt->execute();

	if ($stmt->fetchColumn() > 0)
	{
		header('Location: ' . $BasePath . '/actions/GroupCreate?error=taken');
		exit;
	}

	$friendRegistryID = steamID64ToAccountId($_SESSION['my_steamid']);

	try {
		$pdo->beginTransaction();

		// Insert the group
		$stmt = $pdo->prepare("INSERT INTO friends_groups (owner_accountID, name, abbreviated_name, url, is_public, creationdate) VALUES (:owner, :name, :abbr, :url, :public, NOW())");
		$stmt->bindParam(':owner', $friendRegistryID, PDO::PARAM_INT);
		$stmt->bindParam(':name', $groupName, PDO::PARAM_STR);
		$stmt->bindParam(':abbr', $abbreviation, PDO::PARAM_STR);
		$stmt->bindParam(':url', $groupLink, PDO::PARAM_STR);
		$stmt->bindParam(':public', $bIsPublic, PDO::PARAM_INT);
		$stmt->execute();

		$groupId = $pdo->lastInsertId();

		// Add owner as member with relation = 1 (owner)
		$relation = 1;
		$stmt = $pdo->prepare("INSERT INTO friends_group_members (GroupID, friendRegistryID, relation) VALUES (:gid, :frid, :rel)");
		$stmt->bindParam(':gid', $groupId, PDO::PARAM_INT);
		$stmt->bindParam(':frid', $friendRegistryID, PDO::PARAM_INT);
		$stmt->bindParam(':rel', $relation, PDO::PARAM_INT);
		$stmt->execute();

		$stmt = $pdo->prepare("UPDATE friends_registry SET primary_groupID = :gid WHERE accountID = :frid AND (primary_groupID IS NULL OR primary_groupID = 0)");
		$stmt->bindParam(':gid', $groupId, PDO::PARAM_INT);
		$stmt->bindParam(':frid', $friendRegistryID, PDO::PARAM_INT);
		$stmt->execute();

		$pdo->commit();

		// Log history
		logGroupHistory($groupId, 18, $friendRegistryID, null, $groupName);
		logGroupHistory($groupId, 1, $friendRegistryID);

		// Record blotter event for group creation
		recordBlotterEvent($friendRegistryID, 'createsgroup', $groupId, $groupName, array('groupUrl' => $groupLink));

		// Redirect to step 2 with all params
		header('Location: ' . $BasePath . '/actions/GroupCreate?step=2'
			. '&groupName=' . urlencode($groupName)
			. '&abbreviation=' . urlencode($abbreviation)
			. '&groupLink=' . urlencode($groupLink)
			. '&bIsPublic=' . $bIsPublic
			. '&x=' . $groupId);
		exit;
	} catch (PDOException $e) {
		$pdo->rollBack();
		error_log('Group creation error: ' . $e->getMessage());
		header('Location: ' . $BasePath . '/actions/GroupCreate?error=db');
		exit;
	}
}

// Render pages based on step
$PageVariables['IsLoggedIn'] = $IsLoggedIn;
$PageVariables['ProfileSteamID'] = isset($_SESSION['my_steamid']) ? $_SESSION['my_steamid'] : '';

if ($step == 0)
{
	// Step 0: Create group form
	$PageVariables['PageTitle'] = 'Create a Group';
	$PageVariables['Error'] = isset($_GET['error']) ? $_GET['error'] : '';

	echo $twig->render('group_create.html.twig', $PageVariables);
}
elseif ($step == 1)
{
	// Step 1: Confirmation page
	$PageVariables['PageTitle'] = 'Create a Group';
	$PageVariables['groupName'] = isset($_GET['groupName']) ? $_GET['groupName'] : '';
	$PageVariables['abbreviation'] = isset($_GET['abbreviation']) ? $_GET['abbreviation'] : '';
	$PageVariables['groupLink'] = isset($_GET['groupLink']) ? $_GET['groupLink'] : '';
	$PageVariables['bIsPublic'] = isset($_GET['bIsPublic']) ? $_GET['bIsPublic'] : '0';

	echo $twig->render('group_create_step1.html.twig', $PageVariables);
}
elseif ($step == 2)
{
	// Step 2: Group admin/edit page
	$groupId = isset($_GET['x']) ? intval($_GET['x']) : 0;

	if ($groupId <= 0)
	{
		header('Location: ' . $BasePath . '/actions/GroupCreate');
		exit;
	}

	// Fetch group data and verify ownership
	$friendRegistryID = steamID64ToAccountId($_SESSION['my_steamid']);
	$stmt = $pdo->prepare("SELECT * FROM friends_groups WHERE UniqueID = :gid AND owner_accountID = :ownerID");
	$stmt->bindParam(':gid', $groupId, PDO::PARAM_INT);
	$stmt->bindParam(':ownerID', $friendRegistryID, PDO::PARAM_INT);
	$stmt->execute();
	$groupData = $stmt->fetch(PDO::FETCH_ASSOC);

	if (!$groupData)
	{
		header('Location: ' . $BasePath . '/actions/GroupCreate');
		exit;
	}

	$PageVariables['PageTitle'] = 'Group Admin';
	$PageVariables['GroupData'] = $groupData;
	$PageVariables['GroupID'] = $groupId;
	$PageVariables['Countries'] = $country_code;
	$PageVariables['groupName'] = isset($_GET['groupName']) ? $_GET['groupName'] : '';
	$PageVariables['abbreviation'] = isset($_GET['abbreviation']) ? $_GET['abbreviation'] : '';
	$PageVariables['groupLink'] = isset($_GET['groupLink']) ? $_GET['groupLink'] : '';
	$PageVariables['bIsPublic'] = isset($_GET['bIsPublic']) ? $_GET['bIsPublic'] : '0';

	// Avatar URLs
	$avatarHash = isset($groupData['avatar']) && $groupData['avatar'] !== '' ? $groupData['avatar'] : $default_avatar;
	$avatarPrefix = substr($avatarHash, 0, 2);
	$PageVariables['AvatarFull'] = $BasePath . '/steamcommunity/public/images/avatars/' . $avatarPrefix . '/' . $avatarHash . '_full.jpg';
	$PageVariables['AvatarMedium'] = $BasePath . '/steamcommunity/public/images/avatars/' . $avatarPrefix . '/' . $avatarHash . '_medium.jpg';
	$PageVariables['AvatarIcon'] = $BasePath . '/steamcommunity/public/images/avatars/' . $avatarPrefix . '/' . $avatarHash . '.jpg';

	$PageVariables['PageTabs'] = array(
		array('State' => true, 'ID' => 'profileTab', 'Text' => 'Profile', 'Link' => ''),
	);

	echo $twig->render('group_create_step2.html.twig', $PageVariables);
}
