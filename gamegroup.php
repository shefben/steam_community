<?php
require_once(__DIR__ . '/include/global.php');
require_once($RootPath . '/include/countries.php');
require_once($RootPath . '/include/global_profile.php');
require_once($RootPath . '/include/group_stuff.php');
require_once($RootPath . '/include/global_blotter.php');

$PageVariables = array();
$PageVariables['IsLoggedIn'] = $IsLoggedIn;
$PageVariables['MySteamID'] = $MyID;
$PageVariables['MyUserID'] = isset($_SESSION['my_userid']) ? $_SESSION['my_userid'] : 0;

if (!isset($_GET['url']) || $_GET['url'] === '') {
	header('Location: ' . $BasePath . '/actions/GroupList?ogg=1');
	exit;
}

$groupUrl = $_GET['url'];
$action = isset($_GET['action']) ? $_GET['action'] : 'view';

// Look up the group by URL where is_official = 1
$groupData = null;
try {
	$stmt = $pdo->prepare("SELECT * FROM friends_groups WHERE url = :url AND is_official = 1");
	$stmt->bindParam(':url', $groupUrl, PDO::PARAM_STR);
	$stmt->execute();
	$groupData = $stmt->fetch(PDO::FETCH_ASSOC);

	// Fallback: try by UniqueID if numeric
	if (!$groupData && is_numeric($groupUrl)) {
		$stmt2 = $pdo->prepare("SELECT * FROM friends_groups WHERE UniqueID = :id AND is_official = 1");
		$stmt2->bindParam(':id', $groupUrl, PDO::PARAM_INT);
		$stmt2->execute();
		$groupData = $stmt2->fetch(PDO::FETCH_ASSOC);
	}
} catch (PDOException $e) {
	error_log('Error fetching game group: ' . $e->getMessage());
}

// Check if group is closed
if ($groupData && isset($groupData['is_closed']) && $groupData['is_closed'] == 1) {
	$PageVariables['PageTitle'] = 'Group Unavailable';
	$PageVariables['ClosedReason'] = isset($groupData['closed_reason']) ? $groupData['closed_reason'] : '';
	echo $twig->render('group_closed.html.twig', $PageVariables);
	exit;
}

if (!$groupData) {
	header('Location: ' . $BasePath . '/error.php?error=3');
	exit;
}

$groupID = $groupData['UniqueID'];
$groupUrlSlug = $groupData['url'] ?: $groupID;

// Avatar
if (isset($groupData['avatar']) && $groupData['avatar'] != '') {
	$avatarHash = $groupData['avatar'];
} else {
	$avatarHash = $default_avatar;
}
$avatarPrefix = substr($avatarHash, 0, 2);
$AvatarFull = $BasePath . '/steamcommunity/public/images/avatars/' . $avatarPrefix . '/' . $avatarHash . '_full.jpg';
$AvatarMedium = $BasePath . '/steamcommunity/public/images/avatars/' . $avatarPrefix . '/' . $avatarHash . '_medium.jpg';

// Check membership
$isGroupAdmin = false;
$isGroupMember = false;
if ($IsLoggedIn) {
	$myAccountID = $_SESSION['my_userid'];
	try {
		$stmt = $pdo->prepare("SELECT relation FROM friends_group_members WHERE GroupID = :gid AND friendRegistryID = :myID AND (relation = 1 OR relation = 3)");
		$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
		$stmt->bindParam(':myID', $myAccountID, PDO::PARAM_INT);
		$stmt->execute();
		$memberRow = $stmt->fetch(PDO::FETCH_ASSOC);
		if ($memberRow) {
			$isGroupMember = true;
			if ($memberRow['relation'] == 1 || $groupData['owner_accountID'] == $myAccountID) {
				$isGroupAdmin = true;
			}
		} elseif ($groupData['owner_accountID'] == $myAccountID) {
			$isGroupAdmin = true;
			$isGroupMember = true;
		}
	} catch (PDOException $e) {
		error_log('Error checking group membership: ' . $e->getMessage());
	}
}

// Handle join action
if ($action == 'join' && $IsLoggedIn && isset($_GET['sessionID'])) {
	$myAccountID = $_SESSION['my_userid'];
	try {
		$stmt = $pdo->prepare("SELECT relation FROM friends_group_members WHERE GroupID = :gid AND friendRegistryID = :uid");
		$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
		$stmt->bindParam(':uid', $myAccountID, PDO::PARAM_INT);
		$stmt->execute();
		$existing = $stmt->fetch(PDO::FETCH_ASSOC);
		if (!$existing) {
			$stmt = $pdo->prepare("INSERT INTO friends_group_members (GroupID, friendRegistryID, relation) VALUES (:gid, :uid, 3)");
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->bindParam(':uid', $myAccountID, PDO::PARAM_INT);
			$stmt->execute();

			$stmtPrimary = $pdo->prepare("UPDATE friends_registry SET primary_groupID = :gid WHERE accountID = :uid AND (primary_groupID IS NULL OR primary_groupID = 0)");
			$stmtPrimary->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmtPrimary->bindParam(':uid', $myAccountID, PDO::PARAM_INT);
			$stmtPrimary->execute();

			logGroupHistory($groupID, 1, $myAccountID);
			recordBlotterEvent($myAccountID, 'joinedgroup', $groupID, $groupData['name'], array('groupUrl' => $groupUrlSlug));
		}
	} catch (PDOException $e) {
		error_log('Error joining game group: ' . $e->getMessage());
	}
	header('Location: ' . $BasePath . '/games/' . urlencode($groupUrlSlug) . '/');
	exit;
}

// Handle leave action
if ($action == 'leave' && $IsLoggedIn && $_SERVER['REQUEST_METHOD'] === 'POST') {
	$myAccountID = $_SESSION['my_userid'];
	if ($groupData['owner_accountID'] != $myAccountID) {
		try {
			$stmt = $pdo->prepare("DELETE FROM friends_group_members WHERE GroupID = :gid AND friendRegistryID = :uid");
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->bindParam(':uid', $myAccountID, PDO::PARAM_INT);
			$stmt->execute();
			logGroupHistory($groupID, 2, $myAccountID);
		} catch (PDOException $e) {
			error_log('Error leaving game group: ' . $e->getMessage());
		}
	}
	header('Location: ' . $BasePath . '/games/' . urlencode($groupUrlSlug) . '/');
	exit;
}

// Handle add comment
if ($action == 'addcomment' && $IsLoggedIn && $_SERVER['REQUEST_METHOD'] === 'POST') {
	$commentText = isset($_POST['comment']) ? $_POST['comment'] : '';
	if ($commentText !== '' && (!isset($_SESSION['last_group_comment']) || $_SESSION['last_group_comment'] != sha1($commentText))) {
		if (strlen($commentText) > 1000) {
			$commentText = substr($commentText, 0, 1000);
		}
		try {
			$stmt = $pdo->prepare("INSERT INTO community_group_comments (UserID, GroupID, Comment) VALUES (:uid, :gid, :comment)");
			$stmt->bindParam(':uid', $_SESSION['my_userid'], PDO::PARAM_INT);
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->bindParam(':comment', $commentText, PDO::PARAM_STR);
			$stmt->execute();
			$_SESSION['last_group_comment'] = sha1($commentText);
			logGroupHistory($groupID, 11, $_SESSION['my_userid']);
		} catch (PDOException $e) {
			error_log('Error adding game group comment: ' . $e->getMessage());
		}
	}
	header('Location: ' . $BasePath . '/games/' . urlencode($groupUrlSlug) . '/');
	exit;
}

// Common page variables
$PageVariables['GroupData'] = $groupData;
$PageVariables['GroupID'] = $groupID;
$PageVariables['GroupUrl'] = $groupUrlSlug;
$PageVariables['GroupName'] = $groupData['name'];
$PageVariables['GroupAbbreviation'] = isset($groupData['abbreviated_name']) ? $groupData['abbreviated_name'] : '';
$PageVariables['GroupHeadline'] = isset($groupData['headLine']) ? $groupData['headLine'] : '';
$PageVariables['GroupSummary'] = isset($groupData['summary']) ? $groupData['summary'] : '';
$PageVariables['GroupIsPublic'] = isset($groupData['is_public']) ? $groupData['is_public'] : 1;
$PageVariables['GroupIsOfficial'] = 1;
$PageVariables['IsGameGroup'] = true;
$PageVariables['GameAppID'] = isset($groupData['game_appid']) ? (int)$groupData['game_appid'] : 0;
$PageVariables['GameLogoHash'] = isset($groupData['game_logo_hash']) ? $groupData['game_logo_hash'] : '';
$PageVariables['AvatarFull'] = $AvatarFull;
$PageVariables['AvatarMedium'] = $AvatarMedium;
$PageVariables['IsGroupAdmin'] = $isGroupAdmin;
$PageVariables['IsGroupMember'] = $isGroupMember;
$PageVariables['ChatID'] = isset($groupData['associated_chatid']) ? $groupData['associated_chatid'] : 0;

// Action dispatch
switch ($action) {
	case 'avatarlist':
		require($RootPath . '/include/gamegroup_avatarlist.php');
		break;
	case 'avatarpreview':
		require($RootPath . '/include/gamegroup_avatarpreview.php');
		break;
	case 'gameart':
		require($RootPath . '/include/gamegroup_gameart.php');
		break;
	case 'announcements':
		require($RootPath . '/include/gamegroup_announcements.php');
		break;
	case 'announcementdetail':
		require($RootPath . '/include/gamegroup_announcementdetail.php');
		break;
	case 'events':
		require($RootPath . '/include/gamegroup_events.php');
		break;
	case 'eventdetail':
		require($RootPath . '/include/gamegroup_eventdetail.php');
		break;
	case 'members':
		require($RootPath . '/include/gamegroup_members.php');
		break;
	case 'allcomments':
		require($RootPath . '/include/gamegroup_allcomments.php');
		break;
	case 'view':
	default:
		require($RootPath . '/include/gamegroup_view.php');
		break;
}
?>
