<?php
require_once(__DIR__ . '/include/global.php');
require_once($RootPath . '/include/countries.php');
require_once($RootPath . '/include/global_profile.php');
require_once($RootPath . '/include/group_stuff.php');
require_once($RootPath . '/include/global_blotter.php');

// Ensure group comments table exists
try {
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_group_comments'");
	if ($stmt->rowCount() == 0) {
		$pdo->exec("
CREATE TABLE `community_group_comments` (
  `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
  `UserID` int(11) NOT NULL,
  `GroupID` int(11) NOT NULL,
  `Date` timestamp NOT NULL DEFAULT current_timestamp(),
  `Comment` text NOT NULL,
  PRIMARY KEY (`UniqueID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");
	}
} catch (PDOException $e) {
	error_log('Cannot create group comments table: ' . $e->getMessage());
}

// Ensure group events table exists
try {
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_group_events'");
	if ($stmt->rowCount() == 0) {
		$pdo->exec("
CREATE TABLE `community_group_events` (
  `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
  `GroupID` int(11) NOT NULL,
  `EventName` varchar(255) NOT NULL,
  `EventType` varchar(50) NOT NULL DEFAULT 'OtherEvent',
  `Description` text NOT NULL,
  `Icon` varchar(255) NOT NULL,
  `StartDateTime` datetime NOT NULL,
  `CreatedBy` int(11) NOT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`UniqueID`),
  KEY `idx_group_start` (`GroupID`, `StartDateTime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");
	}
} catch (PDOException $e) {
	error_log('Cannot create group events table: ' . $e->getMessage());
}

// Ensure group announcements table exists
try {
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_group_announcements'");
	if ($stmt->rowCount() == 0) {
		$pdo->exec("
CREATE TABLE `community_group_announcements` (
  `UniqueID` bigint(20) NOT NULL,
  `GroupID` int(11) NOT NULL,
  `Title` varchar(255) NOT NULL,
  `PostedBy` int(11) NOT NULL,
  `PublishDateTime` datetime NOT NULL DEFAULT current_timestamp(),
  `Description` text NOT NULL,
  PRIMARY KEY (`UniqueID`),
  KEY `idx_group_publish` (`GroupID`, `PublishDateTime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");
	}
} catch (PDOException $e) {
	error_log('Cannot create group announcements table: ' . $e->getMessage());
}

// Ensure state/city columns exist on friends_groups
try {
	$cols = $pdo->query("SHOW COLUMNS FROM friends_groups LIKE 'state'")->rowCount();
	if ($cols == 0) {
		$pdo->exec("ALTER TABLE friends_groups ADD COLUMN `state` varchar(100) NOT NULL DEFAULT '' AFTER `country`");
		$pdo->exec("ALTER TABLE friends_groups ADD COLUMN `city` varchar(100) NOT NULL DEFAULT '' AFTER `state`");
	}
} catch (PDOException $e) {
	error_log('Cannot add state/city columns to friends_groups: ' . $e->getMessage());
}

$PageVariables = array();
$PageVariables['IsLoggedIn'] = $IsLoggedIn;
$PageVariables['MySteamID'] = $MyID;
$PageVariables['MyUserID'] = isset($_SESSION['my_userid']) ? $_SESSION['my_userid'] : 0;

if (!isset($_GET['url']) || $_GET['url'] === '')
{
	header('Location: ' . $BasePath . '/actions/GroupList');
	exit;
}

$groupUrl = $_GET['url'];
$action = isset($_GET['action']) ? $_GET['action'] : 'view';

// Look up the group by URL or UniqueID
$groupData = null;
try {
	$stmt = $pdo->prepare("SELECT * FROM friends_groups WHERE url = :url");
	$stmt->bindParam(':url', $groupUrl, PDO::PARAM_STR);
	$stmt->execute();
	$groupData = $stmt->fetch(PDO::FETCH_ASSOC);

	// Fallback: try by UniqueID if numeric
	if (!$groupData && is_numeric($groupUrl)) {
		$stmt2 = $pdo->prepare("SELECT * FROM friends_groups WHERE UniqueID = :id");
		$stmt2->bindParam(':id', $groupUrl, PDO::PARAM_INT);
		$stmt2->execute();
		$groupData = $stmt2->fetch(PDO::FETCH_ASSOC);
	}
} catch (PDOException $e) {
	error_log('Error fetching group: ' . $e->getMessage());
}

if (!$groupData)
{
	header('Location: ' . $BasePath . '/error.php?error=3');
	exit;
}

// Check if group is closed by admin
if (isset($groupData['is_closed']) && $groupData['is_closed'] == 1) {
	$PageVariables['PageTitle'] = 'Group Unavailable';
	$PageVariables['ClosedReason'] = isset($groupData['closed_reason']) ? $groupData['closed_reason'] : '';
	echo $twig->render('group_closed.html.twig', $PageVariables);
	exit;
}

$groupID = $groupData['UniqueID'];
$groupUrlSlug = $groupData['url'] ?: $groupID;

// Handle addcomment action (POST redirect, keep inline)
if ($action == 'addcomment' && $IsLoggedIn && $_SERVER['REQUEST_METHOD'] === 'POST')
{
	$commentText = isset($_POST['comment']) ? $_POST['comment'] : '';
	if ($commentText !== '' && (!isset($_SESSION['last_group_comment']) || $_SESSION['last_group_comment'] != sha1($commentText)))
	{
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
			recordBlotterEvent($_SESSION['my_userid'], 'receivesgroupcomment', $groupID, $groupData['name'], array('groupUrl' => $groupUrlSlug));
		} catch (PDOException $e) {
			error_log('Error adding group comment: ' . $e->getMessage());
		}
	}
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/');
	exit;
}

// Handle join group action
if ($action == 'join' && $IsLoggedIn && isset($_GET['sessionID']))
{
	$myAccountID = $_SESSION['my_userid'];
	// Check not already a member
	try {
		$stmt = $pdo->prepare("SELECT relation FROM friends_group_members WHERE GroupID = :gid AND friendRegistryID = :uid");
		$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
		$stmt->bindParam(':uid', $myAccountID, PDO::PARAM_INT);
		$stmt->execute();
		$existing = $stmt->fetch(PDO::FETCH_ASSOC);

		if (!$existing) {
			// Check if group is public
			$isPublic = isset($groupData['is_public']) ? $groupData['is_public'] : 1;
			if ($isPublic) {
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
		} elseif ($existing['relation'] == 4) {
			// Banned - cannot rejoin
		}
	} catch (PDOException $e) {
		error_log('Error joining group: ' . $e->getMessage());
	}
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/');
	exit;
}

// Handle leave group action
if ($action == 'leave' && $IsLoggedIn && $_SERVER['REQUEST_METHOD'] === 'POST')
{
	$myAccountID = $_SESSION['my_userid'];
	// Cannot leave if you are the owner
	if ($groupData['owner_accountID'] != $myAccountID) {
		try {
			$stmt = $pdo->prepare("DELETE FROM friends_group_members WHERE GroupID = :gid AND friendRegistryID = :uid");
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->bindParam(':uid', $myAccountID, PDO::PARAM_INT);
			$stmt->execute();
			logGroupHistory($groupID, 2, $myAccountID);
		} catch (PDOException $e) {
			error_log('Error leaving group: ' . $e->getMessage());
		}
	}
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/');
	exit;
}

// Handle delete comment action
if ($action == 'delcomment' && $IsLoggedIn && $_SERVER['REQUEST_METHOD'] === 'POST')
{
	$commentId = isset($_POST['commentid']) ? intval($_POST['commentid']) : 0;
	if ($commentId > 0) {
		try {
			// Check if user owns comment or is group admin
			$stmt = $pdo->prepare("SELECT UserID FROM community_group_comments WHERE UniqueID = :cid AND GroupID = :gid");
			$stmt->bindParam(':cid', $commentId, PDO::PARAM_INT);
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->execute();
			$comment = $stmt->fetch(PDO::FETCH_ASSOC);
			if ($comment && ($comment['UserID'] == $_SESSION['my_userid'] || $isGroupAdmin)) {
				$stmt = $pdo->prepare("DELETE FROM community_group_comments WHERE UniqueID = :cid AND GroupID = :gid");
				$stmt->bindParam(':cid', $commentId, PDO::PARAM_INT);
				$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
				$stmt->execute();
			}
		} catch (PDOException $e) {
			error_log('Error deleting group comment: ' . $e->getMessage());
		}
	}
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/');
	exit;
}

// ===== Common data needed by all page actions =====

// Avatar
if (isset($groupData['avatar']) && $groupData['avatar'] != '') {
	$avatarHash = $groupData['avatar'];
} else {
	$avatarHash = $default_avatar;
}
$avatarPrefix = substr($avatarHash, 0, 2);
$AvatarFull = $BasePath . '/steamcommunity/public/images/avatars/' . $avatarPrefix . '/' . $avatarHash . '_full.jpg';
$AvatarMedium = $BasePath . '/steamcommunity/public/images/avatars/' . $avatarPrefix . '/' . $avatarHash . '_medium.jpg';

// Check if logged-in user is admin/officer (relation=1 owner, or owner_accountID match)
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

// Common page variables shared across all actions
$PageVariables['GroupData'] = $groupData;
$PageVariables['GroupID'] = $groupID;
$PageVariables['GroupUrl'] = $groupUrlSlug;
$PageVariables['GroupName'] = $groupData['name'];
$PageVariables['GroupAbbreviation'] = isset($groupData['abbreviated_name']) ? $groupData['abbreviated_name'] : '';
$PageVariables['GroupHeadline'] = isset($groupData['headLine']) ? $groupData['headLine'] : '';
$PageVariables['GroupSummary'] = isset($groupData['summary']) ? $groupData['summary'] : '';
$PageVariables['GroupIsPublic'] = isset($groupData['is_public']) ? $groupData['is_public'] : 1;
$PageVariables['GroupIsOfficial'] = isset($groupData['is_official']) ? $groupData['is_official'] : 0;
$PageVariables['AvatarFull'] = $AvatarFull;
$PageVariables['AvatarMedium'] = $AvatarMedium;
$PageVariables['IsGroupAdmin'] = $isGroupAdmin;
$PageVariables['ProfileSteamID'] = isset($_SESSION['my_steamid']) ? $_SESSION['my_steamid'] : '';
$PageVariables['IsGroupMember'] = $isGroupMember;
$PageVariables['ChatID'] = isset($groupData['associated_chatid']) ? $groupData['associated_chatid'] : 0;

// ===== Action dispatch =====
switch ($action) {
	case 'events':
		require($RootPath . '/include/group_events.php');
		break;

	case 'createevent':
		require($RootPath . '/include/group_createevent.php');
		break;

	case 'announcements':
		require($RootPath . '/include/group_announcements.php');
		break;

	case 'createannouncement':
		require($RootPath . '/include/group_createannouncement.php');
		break;

	case 'announcementdetail':
		require($RootPath . '/include/group_announcementdetail.php');
		break;

	case 'editannouncement':
		require($RootPath . '/include/group_editannouncement.php');
		break;

	case 'deleteannouncement':
		if ($isGroupAdmin && isset($_GET['gid'])) {
			$announcementGID = intval($_GET['gid']);
			try {
				$stmt = $pdo->prepare("SELECT Title FROM community_group_announcements WHERE UniqueID = :uid AND GroupID = :gid");
				$stmt->bindParam(':uid', $announcementGID, PDO::PARAM_INT);
				$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
				$stmt->execute();
				$ann = $stmt->fetch(PDO::FETCH_ASSOC);
				if ($ann) {
					$stmt = $pdo->prepare("DELETE FROM community_group_announcements WHERE UniqueID = :uid AND GroupID = :gid");
					$stmt->bindParam(':uid', $announcementGID, PDO::PARAM_INT);
					$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
					$stmt->execute();
					logGroupHistory($groupID, 14, $_SESSION['my_userid'], null, $ann['Title']);
				}
			} catch (PDOException $e) {
				error_log('Error deleting announcement: ' . $e->getMessage());
			}
		}
		header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/announcements');
		exit;
		break;

	case 'members':
		require($RootPath . '/include/group_members.php');
		break;

	case 'allcomments':
		require($RootPath . '/include/group_allcomments.php');
		break;

	case 'history':
		require($RootPath . '/include/group_history.php');
		break;

	case 'rss':
		// Fetch announcements for RSS feed
		$rssAnnouncements = array();
		try {
			$stmt = $pdo->prepare("SELECT a.UniqueID, a.Title, a.Description, a.PublishDateTime, a.PostedBy, fr.steamID64
								   FROM community_group_announcements a
								   LEFT JOIN friends_registry fr ON a.PostedBy = fr.accountID
								   WHERE a.GroupID = :gid
								   ORDER BY a.PublishDateTime DESC
								   LIMIT 20");
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->execute();
			$rssAnnouncements = $stmt->fetchAll(PDO::FETCH_ASSOC);
		} catch (PDOException $e) {
			error_log('Error getting announcements for RSS: ' . $e->getMessage());
		}
		
		$PageVariables['RssAnnouncements'] = $rssAnnouncements;
		$PageVariables['BuildDate'] = gmdate('D, d M Y H:i:s O');
		
		header("Content-Type: application/rss+xml; charset=UTF-8");
		echo $twig->render('group_rss.xml.twig', $PageVariables);
		exit;

	case 'edit':
		// Check if group is locked by admin
		if (isset($groupData['is_locked']) && $groupData['is_locked'] == 1 && !function_exists('isAdmin')) {
			require_once($RootPath . '/include/admin/admin_auth.php');
		}
		if (isset($groupData['is_locked']) && $groupData['is_locked'] == 1) {
			if (!function_exists('isAdmin') || !isAdmin()) {
				header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/');
				exit;
			}
		}
		require($RootPath . '/include/group_edit.php');
		break;

	case 'friendsingroup':
		require($RootPath . '/include/group_friendsingroup.php');
		break;

	case 'eventdetail':
		require($RootPath . '/include/group_eventdetail.php');
		break;

	case 'eventedit':
		require($RootPath . '/include/group_eventedit.php');
		break;

	case 'membersmanage':
		require($RootPath . '/include/group_membersmanage.php');
		break;

	case 'permissions':
		require($RootPath . '/include/group_permissions.php');
		break;

	case 'chatbans':
		require($RootPath . '/include/group_chatbans.php');
		break;

	case 'potwedit':
		require($RootPath . '/include/group_potwedit.php');
		break;

	case 'settings':
		require($RootPath . '/include/group_settings.php');
		break;

	case 'view':
	default:
		// ===== Gather all data for the group profile page =====

		// Member stats
		$memberCount = 0;
		$ingameCount = 0;
		$onlineCount = 0;
		$chattingCount = 0;

		try {
			$stmt = $pdo->prepare("
				SELECT
					COUNT(DISTINCT fgm.friendRegistryID) as member_count,
					COUNT(DISTINCT CASE WHEN fr.currently_playing IS NOT NULL AND fr.currently_playing > 0 THEN fgm.friendRegistryID END) as ingame_count,
					COUNT(DISTINCT CASE WHEN fr.status > 0 THEN fgm.friendRegistryID END) as online_count
				FROM friends_group_members fgm
				LEFT JOIN friends_registry fr ON fgm.friendRegistryID = fr.accountID
				WHERE fgm.GroupID = :gid AND (fgm.relation = 3 OR fgm.relation = 1)
			");
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->execute();
			$stats = $stmt->fetch(PDO::FETCH_ASSOC);
			$memberCount = $stats['member_count'];
			$ingameCount = $stats['ingame_count'];
			$onlineCount = $stats['online_count'];
		} catch (PDOException $e) {
			error_log('Error getting group member stats: ' . $e->getMessage());
		}

		// Chatting count
		try {
			if (isset($groupData['associated_chatid']) && $groupData['associated_chatid'] > 0) {
				$stmt = $pdo->prepare("SELECT COALESCE(current_usercount, 0) as cnt FROM chatrooms_registry WHERE UniqueID = :chatID");
				$stmt->bindParam(':chatID', $groupData['associated_chatid'], PDO::PARAM_INT);
				$stmt->execute();
				$chatResult = $stmt->fetch(PDO::FETCH_ASSOC);
				$chattingCount = $chatResult ? $chatResult['cnt'] : 0;
			}
		} catch (PDOException $e) {
			$chattingCount = 0;
		}

		// Friends in group (if logged in)
		$friendsInGroup = 0;
		if ($IsLoggedIn) {
			try {
				$myAccountID = $_SESSION['my_userid'];
				$stmt = $pdo->prepare("
					SELECT COUNT(*) as cnt FROM friends_group_members gm
					INNER JOIN friends_friendslist fl ON gm.friendRegistryID = fl.friendsaccountID
					WHERE gm.GroupID = :gid AND (gm.relation = 3 OR gm.relation = 1)
					AND fl.friendRegistryID = :myID AND fl.relationship = 3
				");
				$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
				$stmt->bindParam(':myID', $myAccountID, PDO::PARAM_INT);
				$stmt->execute();
				$friendsInGroup = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
			} catch (PDOException $e) {
				$friendsInGroup = 0;
			}
		}

		// Get administrators (relation=1)
		$administrators = array();
		try {
			$stmt = $pdo->prepare("
				SELECT fgm.friendRegistryID, fr.nickname, fr.status, fr.currently_playing
				FROM friends_group_members fgm
				LEFT JOIN friends_registry fr ON fgm.friendRegistryID = fr.accountID
				WHERE fgm.GroupID = :gid AND fgm.relation = 1
				ORDER BY fr.status DESC, fr.nickname ASC
			");
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->execute();
			$adminRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

			foreach ($adminRows as $row) {
				$admin = array();
				$admin['accountID'] = $row['friendRegistryID'];
				$admin['steamid'] = accountIdToSteamID64($row['friendRegistryID']);
				$admin['nickname'] = isset($row['nickname']) ? $row['nickname'] : 'Unknown';
				$admin['status'] = isset($row['status']) ? $row['status'] : 0;
				$admin['currently_playing'] = $row['currently_playing'];

				// Avatar
				WarmUserCache($row['friendRegistryID']);
				$admin['avatar'] = $UserAvatars[$row['friendRegistryID']];

				// Status class
				if ($row['currently_playing'] !== null && $row['currently_playing'] > 0) {
					$admin['status_class'] = 'in-game';
				} elseif ($row['status'] > 0) {
					$admin['status_class'] = 'online';
				} else {
					$admin['status_class'] = 'default';
				}

				$administrators[] = $admin;
			}
		} catch (PDOException $e) {
			error_log('Error getting group admins: ' . $e->getMessage());
		}

		// Get regular members (relation=3), limit to preview
		$members = array();
		try {
			$stmt = $pdo->prepare("
				SELECT fgm.friendRegistryID, fr.nickname, fr.status, fr.currently_playing
				FROM friends_group_members fgm
				LEFT JOIN friends_registry fr ON fgm.friendRegistryID = fr.accountID
				WHERE fgm.GroupID = :gid AND fgm.relation = 3
				ORDER BY fr.status DESC, fr.nickname ASC
				LIMIT 24
			");
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->execute();
			$memberRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

			foreach ($memberRows as $row) {
				$member = array();
				$member['accountID'] = $row['friendRegistryID'];
				$member['steamid'] = accountIdToSteamID64($row['friendRegistryID']);
				$member['nickname'] = isset($row['nickname']) ? $row['nickname'] : 'Unknown';
				$member['status'] = isset($row['status']) ? $row['status'] : 0;
				$member['currently_playing'] = $row['currently_playing'];

				WarmUserCache($row['friendRegistryID']);
				$member['avatar'] = $UserAvatars[$row['friendRegistryID']];

				if ($row['currently_playing'] !== null && $row['currently_playing'] > 0) {
					$member['status_class'] = 'in-game';
				} elseif ($row['status'] > 0) {
					$member['status_class'] = 'online';
				} else {
					$member['status_class'] = 'default';
				}

				$members[] = $member;
			}
		} catch (PDOException $e) {
			error_log('Error getting group members: ' . $e->getMessage());
		}

		// Build JS member data for tooltip hover
		$jsMemberData = array();
		foreach ($administrators as $a) {
			$statusText = 'Offline';
			if ($a['currently_playing'] !== null && $a['currently_playing'] > 0) {
				$statusText = 'In-Game';
			} elseif ($a['status'] > 0) {
				$statusText = 'Online';
			}
			$jsMemberData[] = array('accountID' => $a['accountID'], 'nickname' => $a['nickname'], 'statusText' => $statusText);
		}
		foreach ($members as $m) {
			$statusText = 'Offline';
			if ($m['currently_playing'] !== null && $m['currently_playing'] > 0) {
				$statusText = 'In-Game';
			} elseif ($m['status'] > 0) {
				$statusText = 'Online';
			}
			$jsMemberData[] = array('accountID' => $m['accountID'], 'nickname' => $m['nickname'], 'statusText' => $statusText);
		}

		// Comments (latest 6)
		$comments = array();
		$totalComments = 0;
		try {
			$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM community_group_comments WHERE GroupID = :gid");
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->execute();
			$totalComments = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];

			$stmt2 = $pdo->prepare("
				SELECT UniqueID, UserID, GroupID, `Date`, Comment
				FROM community_group_comments
				WHERE GroupID = :gid
				ORDER BY UniqueID DESC
				LIMIT 6
			");
			$stmt2->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt2->execute();
			$commentRows = $stmt2->fetchAll(PDO::FETCH_ASSOC);

			foreach ($commentRows as $row) {
				$c = array();
				$c['commentid'] = $row['UniqueID'];
				$c['steamid'] = accountIdToSteamID64($row['UserID']);
				$c['author'] = $row['UserID'];

				WarmUserCache($row['UserID']);
				$c['avatar'] = $UserAvatars[$row['UserID']];
				$c['nickname'] = $UserNicknames[$row['UserID']];
				$c['status'] = $UserStatus[$row['UserID']];

				$tempdate = new DateTime($row['Date']);
				$c['date'] = $tempdate->format("F j, Y @ g:ia");
				$c['comment'] = $row['Comment'];

				$comments[] = $c;
			}
		} catch (PDOException $e) {
			error_log('Error getting group comments: ' . $e->getMessage());
		}

		// Country info
		$groupCountry = '';
		$groupCountryFlag = '';
		if (isset($groupData['country']) && $groupData['country'] != '') {
			if (isset($country_code[$groupData['country']])) {
				$groupCountry = $country_code[$groupData['country']];
				$groupCountryFlag = strtolower($groupData['country']);
			}
		}

		// Creation date
		$creationDate = '';
		if (isset($groupData['creationdate']) && $groupData['creationdate'] != '') {
			$date = new DateTime($groupData['creationdate']);
			$creationDate = $date->format('F j, Y');
		}

		// Website links
		$websites = array();
		for ($i = 1; $i <= 3; $i++) {
			$titleKey = 'website_title' . $i;
			$urlKey = 'website_url' . $i;
			if (isset($groupData[$titleKey]) && $groupData[$titleKey] != '' && isset($groupData[$urlKey]) && $groupData[$urlKey] != '') {
				$websites[] = array('title' => $groupData[$titleKey], 'url' => $groupData[$urlKey]);
			}
		}

		// Latest announcements (up to 2)
		$latestAnnouncements = array();
		try {
			$stmt = $pdo->prepare("
				SELECT a.*, fr.nickname as AuthorName
				FROM community_group_announcements a
				LEFT JOIN friends_registry fr ON a.PostedBy = fr.accountID
				WHERE a.GroupID = :gid
				ORDER BY a.PublishDateTime DESC
				LIMIT 2
			");
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->execute();
			$annRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

			foreach ($annRows as $row) {
				$dt = new DateTime($row['PublishDateTime']);
				$plainText = strip_tags($row['Description']);
				if (strlen($plainText) > 200) {
					$truncated = substr($plainText, 0, 200) . '...';
				} else {
					$truncated = $plainText;
				}

				$latestAnnouncements[] = array(
					'UniqueID' => $row['UniqueID'],
					'Title' => $row['Title'],
					'AuthorName' => isset($row['AuthorName']) ? $row['AuthorName'] : 'Unknown',
					'dateText' => $dt->format('F j, Y @ g:ia'),
					'BodyTruncated' => htmlspecialchars($truncated, ENT_QUOTES, 'UTF-8'),
				);
			}
		} catch (PDOException $e) {
			error_log('Error fetching latest announcements: ' . $e->getMessage());
		}

		// Upcoming events (next 2 weeks, limit 5)
		$upcomingEvents = array();
		try {
			$now = date('Y-m-d H:i:s');
			$twoWeeks = date('Y-m-d H:i:s', strtotime('+2 weeks'));

			$stmt = $pdo->prepare("
				SELECT * FROM community_group_events
				WHERE GroupID = :gid AND StartDateTime >= :now AND StartDateTime <= :end
				ORDER BY StartDateTime ASC
				LIMIT 5
			");
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->bindParam(':now', $now, PDO::PARAM_STR);
			$stmt->bindParam(':end', $twoWeeks, PDO::PARAM_STR);
			$stmt->execute();
			$evtRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

			foreach ($evtRows as $row) {
				$dt = new DateTime($row['StartDateTime']);
				$upcomingEvents[] = array(
					'UniqueID' => $row['UniqueID'],
					'EventName' => $row['EventName'],
					'EventType' => $row['EventType'],
					'Icon' => $row['Icon'],
					'dateText' => $dt->format('F j, Y @ g:ia'),
				);
			}
		} catch (PDOException $e) {
			error_log('Error fetching upcoming events: ' . $e->getMessage());
		}

		// Player of the Week data
		$potwData = null;
		if (isset($groupData['player_otw']) && $groupData['player_otw'] > 0) {
			$potwAccountID = intval($groupData['player_otw']);
			try {
				WarmUserCache($potwAccountID);
				$potwData = array(
					'accountID' => $potwAccountID,
					'steamid' => accountIdToSteamID64($potwAccountID),
					'nickname' => $UserNicknames[$potwAccountID],
					'avatar' => $UserAvatars[$potwAccountID],
					'status' => $UserStatus[$potwAccountID],
				);
			} catch (Exception $e) {
				error_log('Error fetching POTW data: ' . $e->getMessage());
			}
		}
		$PageVariables['POTWData'] = $potwData;

		// Pass all data to template
		$PageVariables['PageTitle'] = 'Group :: ' . $groupData['name'];
		$PageVariables['MemberCount'] = $memberCount;
		$PageVariables['InGameCount'] = $ingameCount;
		$PageVariables['OnlineCount'] = $onlineCount;
		$PageVariables['ChattingCount'] = $chattingCount;
		$PageVariables['FriendsInGroup'] = $friendsInGroup;
		$PageVariables['Administrators'] = $administrators;
		$PageVariables['Members'] = $members;
		$PageVariables['JSMemberData'] = $jsMemberData;
		$PageVariables['Comments'] = $comments;
		$PageVariables['TotalComments'] = $totalComments;
		$PageVariables['GroupCountry'] = $groupCountry;
		$PageVariables['GroupCountryFlag'] = $groupCountryFlag;
		$PageVariables['CreationDate'] = $creationDate;
		$PageVariables['Websites'] = $websites;
		$PageVariables['LatestAnnouncements'] = $latestAnnouncements;
		$PageVariables['UpcomingEvents'] = $upcomingEvents;

		echo $twig->render('group_profile.html.twig', $PageVariables);
		break;
}
?>
