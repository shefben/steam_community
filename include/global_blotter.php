<?php
/**
 * Blotter event system - records and displays activity feed events.
 *
 * Event types and their blotter icons:
 *   friendadded           -> blotter_friend.gif
 *   achievementunlocked   -> blotter_achievement.gif
 *   receivednewgame       -> blotter_game.gif
 *   joinedgroup           -> blotter_group.gif
 *   createsgroup          -> blotter_group.gif
 *   addedgametowishlist   -> blotter_wishlist.gif
 *   recommendedgame       -> blotter_recommendation.gif
 *   screenshotpublished   -> blotter_screenshotpublished.gif
 *   videopublished        -> blotter_video.gif
 *   filefavorited         -> blotter_recommendation.gif
 *   postedannouncement    -> blotter_announcement.gif
 *   scheduledevent        -> blotter_announcement.gif
 *   selectednewpotw       -> blotter_potw.gif
 *   promotednewadmin      -> blotter_group.gif
 *   receivesgroupcomment  -> blotter_comment.gif
 *   comment               -> blotter_comment.gif
 *   greenlightannouncement-> blotter_announcement.gif
 *   workshopannouncement  -> blotter_announcement.gif
 *   followingpublishedugc -> blotter_recommendation.gif
 *   taggedinscreenshot    -> blotter_screenshotpublished.gif
 */

/**
 * Map event types to blotter icon filenames.
 */
function getBlotterIcon($eventType)
{
	$map = array(
		'friendadded'            => 'blotter_friend.gif',
		'achievementunlocked'    => 'blotter_achievement.gif',
		'receivednewgame'        => 'blotter_game.gif',
		'joinedgroup'            => 'blotter_group.gif',
		'createsgroup'           => 'blotter_group.gif',
		'addedgametowishlist'    => 'blotter_wishlist.gif',
		'recommendedgame'        => 'blotter_recommendation.gif',
		'screenshotpublished'    => 'blotter_screenshotpublished.gif',
		'videopublished'         => 'blotter_video.gif',
		'filefavorited'          => 'blotter_recommendation.gif',
		'postedannouncement'     => 'blotter_announcement.gif',
		'scheduledevent'         => 'blotter_announcement.gif',
		'selectednewpotw'        => 'blotter_potw.gif',
		'promotednewadmin'       => 'blotter_group.gif',
		'receivesgroupcomment'   => 'blotter_comment.gif',
		'comment'                => 'blotter_comment.gif',
		'greenlightannouncement' => 'blotter_announcement.gif',
		'workshopannouncement'   => 'blotter_announcement.gif',
		'followingpublishedugc'  => 'blotter_recommendation.gif',
		'taggedinscreenshot'     => 'blotter_screenshotpublished.gif',
	);
	return isset($map[$eventType]) ? $map[$eventType] : 'blotter_comment.gif';
}

/**
 * Record a blotter event.
 *
 * @param int    $userID    The user who performed the action (accountID)
 * @param string $eventType One of the defined event types
 * @param int    $targetID  Optional target (friendID, groupID, appID, etc.)
 * @param string $targetName Optional display name for the target
 * @param array  $extraData Optional extra data (will be JSON-encoded)
 */
function recordBlotterEvent($userID, $eventType, $targetID = null, $targetName = null, $extraData = null)
{
	global $pdo;

	try {
		$extraJson = ($extraData !== null) ? json_encode($extraData) : null;

		$stmt = $pdo->prepare("INSERT INTO community_blotter_events (UserID, EventType, TargetID, TargetName, ExtraData) VALUES (:uid, :type, :tid, :tname, :extra)");
		$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
		$stmt->bindParam(':type', $eventType, PDO::PARAM_STR);
		$stmt->bindParam(':tid', $targetID, PDO::PARAM_INT);
		$stmt->bindParam(':tname', $targetName, PDO::PARAM_STR);
		$stmt->bindParam(':extra', $extraJson, PDO::PARAM_STR);
		$stmt->execute();
	} catch (PDOException $e) {
		error_log('Error recording blotter event: ' . $e->getMessage());
	}
}

/**
 * Get the blotter settings for a user. Returns defaults (all enabled) if no row exists.
 */
function getBlotterSettings($userID)
{
	global $pdo;

	$defaults = array(
		'friendadded' => 1,
		'achievementunlocked' => 1,
		'receivednewgame' => 1,
		'joinedgroup' => 1,
		'createsgroup' => 1,
		'addedgametowishlist' => 1,
		'recommendedgame' => 1,
		'screenshotpublished' => 1,
		'videopublished' => 1,
		'filefavorited' => 1,
		'postedannouncement' => 1,
		'scheduledevent' => 1,
		'selectednewpotw' => 1,
		'promotednewadmin' => 1,
		'receivesgroupcomment' => 1,
		'greenlightannouncement' => 1,
		'workshopannouncement' => 1,
		'followingpublishedugc' => 1,
		'taggedinscreenshot' => 1,
	);

	try {
		$stmt = $pdo->prepare("SELECT * FROM community_blotter_settings WHERE UserID = :uid");
		$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
		$stmt->execute();
		$row = $stmt->fetch(PDO::FETCH_ASSOC);

		if ($row) {
			foreach ($defaults as $key => $val) {
				if (isset($row[$key])) {
					$defaults[$key] = intval($row[$key]);
				}
			}
		}
	} catch (PDOException $e) {
		error_log('Error fetching blotter settings: ' . $e->getMessage());
	}

	return $defaults;
}

/**
 * Save blotter settings for a user.
 */
function saveBlotterSettings($userID, $settings)
{
	global $pdo;

	$settingKeys = array(
		'friendadded', 'achievementunlocked', 'receivednewgame', 'joinedgroup',
		'createsgroup', 'addedgametowishlist', 'recommendedgame', 'screenshotpublished',
		'videopublished', 'filefavorited', 'postedannouncement', 'scheduledevent',
		'selectednewpotw', 'promotednewadmin', 'receivesgroupcomment',
		'greenlightannouncement', 'workshopannouncement', 'followingpublishedugc',
		'taggedinscreenshot',
	);

	try {
		// Check if row exists
		$stmt = $pdo->prepare("SELECT UniqueID FROM community_blotter_settings WHERE UserID = :uid");
		$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
		$stmt->execute();
		$exists = $stmt->fetch(PDO::FETCH_ASSOC);

		if ($exists) {
			$setParts = array();
			foreach ($settingKeys as $key) {
				$val = isset($settings[$key]) ? intval($settings[$key]) : 0;
				$setParts[] = "`$key` = " . $val;
			}
			$sql = "UPDATE community_blotter_settings SET " . implode(', ', $setParts) . " WHERE UserID = :uid";
			$stmt = $pdo->prepare($sql);
			$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
			$stmt->execute();
		} else {
			$cols = array('UserID');
			$vals = array(':uid');
			$params = array(':uid' => $userID);
			foreach ($settingKeys as $key) {
				$cols[] = "`$key`";
				$vals[] = ':' . $key;
				$params[':' . $key] = isset($settings[$key]) ? intval($settings[$key]) : 0;
			}
			$sql = "INSERT INTO community_blotter_settings (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ")";
			$stmt = $pdo->prepare($sql);
			foreach ($params as $k => $v) {
				$stmt->bindValue($k, $v, PDO::PARAM_INT);
			}
			$stmt->execute();
		}
	} catch (PDOException $e) {
		error_log('Error saving blotter settings: ' . $e->getMessage());
	}
}

/**
 * Build the list of event types that are enabled for filtering.
 */
function getEnabledEventTypes($settings)
{
	$enabled = array();
	foreach ($settings as $key => $val) {
		if ($val == 1) {
			$enabled[] = $key;
		}
	}
	// 'comment' type is controlled by 'receivesgroupcomment' setting
	// but we also show profile comments - always include 'comment' if receivesgroupcomment is enabled
	return $enabled;
}

/**
 * Get the friends list for a user (accountIDs only).
 */
function getBlotterFriendIDs($userID)
{
	global $pdo;
	$friends = array();

	try {
		$stmt = $pdo->prepare("SELECT friendsaccountID FROM friends_friendslist WHERE friendRegistryID = :uid AND relationship = 3");
		$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
		$stmt->execute();
		$friends = $stmt->fetchAll(PDO::FETCH_COLUMN);
	} catch (PDOException $e) {
		error_log('Error fetching friend IDs for blotter: ' . $e->getMessage());
	}

	return $friends;
}

/**
 * Get the group IDs for a user.
 */
function getBlotterGroupIDs($userID)
{
	global $pdo;
	$groups = array();

	try {
		$stmt = $pdo->prepare("SELECT GroupID FROM friends_group_members WHERE friendRegistryID = :uid AND (relation = 3 OR relation = 1)");
		$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
		$stmt->execute();
		$groups = $stmt->fetchAll(PDO::FETCH_COLUMN);
	} catch (PDOException $e) {
		error_log('Error fetching group IDs for blotter: ' . $e->getMessage());
	}

	return $groups;
}

/**
 * Get total count of blotter events for a user/mode.
 */
function getBlotterCount($profileID, $profileUserID = null, $mode = 'home')
{
	global $pdo;

	if ($profileUserID === null) {
		$profileUserID = $profileID;
	}

	$settings = getBlotterSettings($profileUserID);
	$enabledTypes = getEnabledEventTypes($settings);

	if (empty($enabledTypes)) {
		return 0;
	}

	$friendIDs = getBlotterFriendIDs($profileUserID);
	$groupIDs = getBlotterGroupIDs($profileUserID);

	$params = array();
	$conditions = array();
	$groupEventTypes = array('postedannouncement', 'scheduledevent', 'selectednewpotw', 'promotednewadmin', 'receivesgroupcomment');

	if ($mode == 'history') {
		$conditions[] = "UserID = :myid";
		$params[':myid'] = $profileUserID;
	} elseif ($mode == 'home') {
		$subConds = array();
		if (!empty($friendIDs)) {
			$placeholdersFriends = array();
			foreach ($friendIDs as $i => $fid) {
				$key = ':fid' . $i;
				$placeholdersFriends[] = $key;
				$params[$key] = $fid;
			}
			$subConds[] = "UserID IN (" . implode(',', $placeholdersFriends) . ")";
		}
		if (!empty($groupIDs)) {
			$placeholdersGroups = array();
			foreach ($groupIDs as $i => $gid) {
				$key = ':gid' . $i;
				$placeholdersGroups[] = $key;
				$params[$key] = $gid;
			}
			$typesIn = array();
			foreach ($groupEventTypes as $i => $t) {
				$key = ':gtype' . $i;
				$typesIn[] = $key;
				$params[$key] = $t;
			}
			$subConds[] = "(TargetID IN (" . implode(',', $placeholdersGroups) . ") AND EventType IN (" . implode(',', $typesIn) . "))";
		}
		if (!empty($subConds)) {
			$conditions[] = "(" . implode(' OR ', $subConds) . ")";
		} else {
			return 0;
		}
	} else {
		$subConds = array();
		$subConds[] = "UserID = :myid";
		$params[':myid'] = $profileUserID;
		if (!empty($friendIDs)) {
			$placeholdersFriends = array();
			foreach ($friendIDs as $i => $fid) {
				$key = ':fid' . $i;
				$placeholdersFriends[] = $key;
				$params[$key] = $fid;
			}
			$subConds[] = "UserID IN (" . implode(',', $placeholdersFriends) . ")";
		}
		if (!empty($groupIDs)) {
			$placeholdersGroups = array();
			foreach ($groupIDs as $i => $gid) {
				$key = ':gid' . $i;
				$placeholdersGroups[] = $key;
				$params[$key] = $gid;
			}
			$typesIn = array();
			foreach ($groupEventTypes as $i => $t) {
				$key = ':gtype' . $i;
				$typesIn[] = $key;
				$params[$key] = $t;
			}
			$subConds[] = "(TargetID IN (" . implode(',', $placeholdersGroups) . ") AND EventType IN (" . implode(',', $typesIn) . "))";
		}
		$conditions[] = "(" . implode(' OR ', $subConds) . ")";
	}

	$typesIn = array();
	foreach ($enabledTypes as $i => $type) {
		$key = ':type' . $i;
		$typesIn[] = $key;
		$params[$key] = $type;
	}
	$conditions[] = "EventType IN (" . implode(',', $typesIn) . ")";
	$conditions[] = "Date >= DATE_SUB(NOW(), INTERVAL 3 MONTH)";

	try {
		$sql = "SELECT COUNT(*) FROM community_blotter_events WHERE " . implode(' AND ', $conditions);
		$stmt = $pdo->prepare($sql);
		foreach ($params as $k => $v) {
			if (strpos($k, ':fid') === 0 || strpos($k, ':gid') === 0 || $k == ':myid') {
				$stmt->bindValue($k, $v, PDO::PARAM_INT);
			} else {
				$stmt->bindValue($k, $v, PDO::PARAM_STR);
			}
		}
		$stmt->execute();
		return (int)$stmt->fetchColumn();
	} catch (PDOException $e) {
		error_log('Error counting blotter events: ' . $e->getMessage());
		return 0;
	}
}

/**
 * Generate blotter data for various views.
 *
 * @param int    $profileID     The profile's UniqueID (for comments)
 * @param int    $profileUserID The logged-in user's accountID
 * @param string $mode          'home', 'recent', or 'history'
 * @param int    $limit         Max events per page
 * @param int    $offset        Offset for pagination
 * @return array Array of event data
 */
function BlotterGenerateData($profileID, $profileUserID = null, $mode = 'home', $limit = 30, $offset = 0)
{
	global $pdo, $BasePath, $UserAvatars, $UserNicknames, $UserStatus;

	if ($profileUserID === null) {
		$profileUserID = $profileID; // fallback
	}

	// Get user's blotter settings
	$settings = getBlotterSettings($profileUserID);
	$enabledTypes = getEnabledEventTypes($settings);

	if (empty($enabledTypes)) {
		return array();
	}

	$friendIDs = getBlotterFriendIDs($profileUserID);
	$groupIDs = getBlotterGroupIDs($profileUserID);

	$params = array();
	$conditions = array();

	// Group event types
	$groupEventTypes = array('postedannouncement', 'scheduledevent', 'selectednewpotw', 'promotednewadmin', 'receivesgroupcomment');

	if ($mode == 'history') {
		$conditions[] = "UserID = :myid";
		$params[':myid'] = $profileUserID;
	} elseif ($mode == 'home') {
		$subConds = array();
		if (!empty($friendIDs)) {
			$placeholdersFriends = array();
			foreach ($friendIDs as $i => $fid) {
				$key = ':fid' . $i;
				$placeholdersFriends[] = $key;
				$params[$key] = $fid;
			}
			$subConds[] = "UserID IN (" . implode(',', $placeholdersFriends) . ")";
		}
		if (!empty($groupIDs)) {
			$placeholdersGroups = array();
			foreach ($groupIDs as $i => $gid) {
				$key = ':gid' . $i;
				$placeholdersGroups[] = $key;
				$params[$key] = $gid;
			}
			$typesIn = array();
			foreach ($groupEventTypes as $i => $t) {
				$key = ':gtype' . $i;
				$typesIn[] = $key;
				$params[$key] = $t;
			}
			$subConds[] = "(TargetID IN (" . implode(',', $placeholdersGroups) . ") AND EventType IN (" . implode(',', $typesIn) . "))";
		}
		if (!empty($subConds)) {
			$conditions[] = "(" . implode(' OR ', $subConds) . ")";
		} else {
			return array(); // No friends, no groups, no home feed
		}
	} else { // mode == 'recent'
		$subConds = array();
		$subConds[] = "UserID = :myid";
		$params[':myid'] = $profileUserID;
		
		if (!empty($friendIDs)) {
			$placeholdersFriends = array();
			foreach ($friendIDs as $i => $fid) {
				$key = ':fid' . $i;
				$placeholdersFriends[] = $key;
				$params[$key] = $fid;
			}
			$subConds[] = "UserID IN (" . implode(',', $placeholdersFriends) . ")";
		}
		if (!empty($groupIDs)) {
			$placeholdersGroups = array();
			foreach ($groupIDs as $i => $gid) {
				$key = ':gid' . $i;
				$placeholdersGroups[] = $key;
				$params[$key] = $gid;
			}
			$typesIn = array();
			foreach ($groupEventTypes as $i => $t) {
				$key = ':gtype' . $i;
				$typesIn[] = $key;
				$params[$key] = $t;
			}
			$subConds[] = "(TargetID IN (" . implode(',', $placeholdersGroups) . ") AND EventType IN (" . implode(',', $typesIn) . "))";
		}
		$conditions[] = "(" . implode(' OR ', $subConds) . ")";
	}

	// Filter by enabled types
	$typesIn = array();
	foreach ($enabledTypes as $i => $type) {
		$key = ':type' . $i;
		$typesIn[] = $key;
		$params[$key] = $type;
	}
	$conditions[] = "EventType IN (" . implode(',', $typesIn) . ")";
	$conditions[] = "Date >= DATE_SUB(NOW(), INTERVAL 3 MONTH)";

	$sql = "SELECT * FROM community_blotter_events WHERE " . implode(' AND ', $conditions) . " ORDER BY Date DESC LIMIT $limit OFFSET $offset";

	$events = array();
	try {
		$stmt = $pdo->prepare($sql);
		foreach ($params as $k => $v) {
			if (strpos($k, ':fid') === 0 || strpos($k, ':gid') === 0 || $k == ':myid') {
				$stmt->bindValue($k, $v, PDO::PARAM_INT);
			} else {
				$stmt->bindValue($k, $v, PDO::PARAM_STR);
			}
		}
		$stmt->execute();
		$events = $stmt->fetchAll(PDO::FETCH_ASSOC);
	} catch (PDOException $e) {
		error_log('Error fetching blotter events: ' . $e->getMessage() . ' SQL: ' . $sql);
	}

	// Also handle profile comments if applicable
	if (($mode == 'home' || $mode == 'recent') && (in_array('receivesgroupcomment', $enabledTypes) || in_array('comment', $enabledTypes))) {
		try {
			$commentConds = array("ProfileID = :pid");
			$cparams = array(':pid' => $profileID);
			
			if ($mode == 'home' && !empty($friendIDs)) {
				$placeholdersFriends = array();
				foreach ($friendIDs as $i => $fid) {
					$key = ':cfid' . $i;
					$placeholdersFriends[] = $key;
					$cparams[$key] = $fid;
				}
				$commentConds[] = "UserID IN (" . implode(',', $placeholdersFriends) . ")";
			}
			
			$sqlC = "SELECT UserID, Comment, `Date` FROM community_profile_comments WHERE " . implode(' AND ', $commentConds) . " AND `Date` >= DATE_SUB(NOW(), INTERVAL 3 MONTH) ORDER BY `Date` DESC LIMIT $limit";
			$stmt = $pdo->prepare($sqlC);
			foreach ($cparams as $k => $v) {
				$stmt->bindValue($k, $v, PDO::PARAM_INT);
			}
			$stmt->execute();
			$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

			foreach ($comments as $c) {
				$events[] = array(
					'UniqueID' => 'comment_' . $c['Date'],
					'UserID' => $c['UserID'],
					'EventType' => 'comment',
					'TargetID' => $profileID,
					'TargetName' => null,
					'ExtraData' => null,
					'Date' => $c['Date'],
				);
			}
		} catch (PDOException $e) {
			error_log('Error fetching comment events: ' . $e->getMessage());
		}
	}

	// Sort and slice
	usort($events, function($a, $b) {
		return strcmp($b['Date'], $a['Date']);
	});
	$events = array_slice($events, 0, $limit);

	// Enrich
	$output = array();
	foreach ($events as $event) {
		$uid = $event['UserID'];

		if (!isset($UserAvatars[$uid])) {
			WarmUserCache($uid);
		}

		$avatar = isset($UserAvatars[$uid]) ? $UserAvatars[$uid] : '';
		$nickname = isset($UserNicknames[$uid]) ? $UserNicknames[$uid] : 'Unknown';
		$status = isset($UserStatus[$uid]) ? $UserStatus[$uid] : 0;

		$date = new DateTime($event['Date']);
		$now = new DateTime();
		$diff = $now->diff($date);

		if ($diff->days == 0) {
			$dateLabel = 'Today';
		} elseif ($diff->days == 1) {
			$dateLabel = 'Yesterday';
		} else {
			$dateLabel = $date->format('M j');
		}

		$extraData = null;
		if (!empty($event['ExtraData'])) {
			$extraData = json_decode($event['ExtraData'], true);
		}

		$output[] = array(
			'Type' => $event['EventType'],
			'DateLabel' => $dateLabel,
			'Date' => $event['Date'],
			'Icon' => getBlotterIcon($event['EventType']),
			'info' => array(
				'UserID' => $uid,
				'steamid' => accountIdToSteamID64($uid),
				'Avatar' => $avatar,
				'Nickname' => $nickname,
				'status' => $status,
				'TargetID' => $event['TargetID'],
				'TargetName' => $event['TargetName'],
				'ExtraData' => $extraData,
			),
		);
	}

	// Fetch Target Avatars
	foreach ($output as &$eventRef) {
		$type = $eventRef['Type'];
		$targetAvatar = 'fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb'; // default missing

		if (in_array($type, array('joinedgroup', 'createsgroup', 'postedannouncement', 'scheduledevent', 'selectednewpotw', 'promotednewadmin', 'receivesgroupcomment'))) {
			// Target is a group, fetch group avatar
			$gid = $eventRef['info']['TargetID'];
			if ($gid) {
				try {
					$stmt = $pdo->prepare("SELECT avatar FROM friends_groups WHERE UniqueID = :gid");
					$stmt->bindParam(':gid', $gid, PDO::PARAM_INT);
					$stmt->execute();
					$gAv = $stmt->fetchColumn();
					if ($gAv) {
						$targetAvatar = substr($gAv, 0, 2) . '/' . $gAv;
					}
				} catch (PDOException $e) {}
			}
		} elseif ($type == 'friendadded' && isset($eventRef['info']['ExtraData']['friendSteamID'])) {
			// Target is a user
			$fSteamId = $eventRef['info']['ExtraData']['friendSteamID'];
			$fid = steamID64ToAccountID($fSteamId);
			if ($fid) {
				if (!isset($UserAvatars[$fid])) {
					WarmUserCache($fid);
				}
				if (isset($UserAvatars[$fid])) {
					$targetAvatar = $UserAvatars[$fid];
				}
			}
		} elseif (in_array($type, array('comment')) && isset($eventRef['info']['TargetID'])) {
			// Target is a user profile
			$fid = $eventRef['info']['TargetID']; // profileID is essentially accountID here
			if (!isset($UserAvatars[$fid])) {
				WarmUserCache($fid);
			}
			if (isset($UserAvatars[$fid])) {
				$targetAvatar = $UserAvatars[$fid];
			}
		}
		$eventRef['info']['TargetAvatar'] = $targetAvatar;
	}
	unset($eventRef);

	return $output;
}

?>
