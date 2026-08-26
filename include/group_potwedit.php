<?php
// Player of the Week Edit handler
// Included from group.php when action=potwedit

if (!$isGroupAdmin) {
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/');
	exit;
}

require_once($RootPath . '/include/group_stuff.php');

// Handle POST to set/remove POTW
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$potwAction = isset($_POST['potw_action']) ? $_POST['potw_action'] : '';
	$potwID = isset($_POST['potw_id']) ? intval($_POST['potw_id']) : 0;

	if ($potwAction === 'set' && $potwID > 0) {
		try {
			$stmt = $pdo->prepare("UPDATE friends_groups SET player_otw = :potw WHERE UniqueID = :gid");
			$stmt->bindParam(':potw', $potwID, PDO::PARAM_INT);
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->execute();
			logGroupHistory($groupID, 15, $_SESSION['my_userid'], $potwID);
			recordBlotterEvent($_SESSION['my_userid'], 'selectednewpotw', $groupID, $groupData['name'], array('groupUrl' => $groupUrlSlug));
		} catch (PDOException $e) {
			error_log('Error setting POTW: ' . $e->getMessage());
		}
	} elseif ($potwAction === 'remove') {
		try {
			$zero = 0;
			$stmt = $pdo->prepare("UPDATE friends_groups SET player_otw = :potw WHERE UniqueID = :gid");
			$stmt->bindParam(':potw', $zero, PDO::PARAM_INT);
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->execute();
			logGroupHistory($groupID, 15, $_SESSION['my_userid']);
		} catch (PDOException $e) {
			error_log('Error removing POTW: ' . $e->getMessage());
		}
	}
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/potwEdit');
	exit;
}

// Get all members
$memberList = array();
$currentPOTW = isset($groupData['player_otw']) ? intval($groupData['player_otw']) : 0;
$showFriendsOnly = (isset($_GET['friends']) && $_GET['friends'] == 1);

try {
	if ($showFriendsOnly) {
		$stmt = $pdo->prepare("
			SELECT fgm.friendRegistryID, fgm.relation, fr.nickname, fr.status, fr.currently_playing, fr.last_login, fr.last_logoff
			FROM friends_group_members fgm
			LEFT JOIN friends_registry fr ON fgm.friendRegistryID = fr.accountID
			JOIN friends_friendslist ff ON ff.friendsaccountID = fgm.friendRegistryID AND ff.friendRegistryID = :myid AND ff.relationship = 3
			WHERE fgm.GroupID = :gid AND (fgm.relation = 1 OR fgm.relation = 3)
			ORDER BY fr.status DESC, fr.nickname ASC
		");
		$stmt->bindParam(':myid', $_SESSION['my_userid'], PDO::PARAM_INT);
	} else {
		$stmt = $pdo->prepare("
			SELECT fgm.friendRegistryID, fgm.relation, fr.nickname, fr.status, fr.currently_playing, fr.last_login, fr.last_logoff
			FROM friends_group_members fgm
			LEFT JOIN friends_registry fr ON fgm.friendRegistryID = fr.accountID
			WHERE fgm.GroupID = :gid AND (fgm.relation = 1 OR fgm.relation = 3)
			ORDER BY fr.status DESC, fr.nickname ASC
		");
	}
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

	foreach ($rows as $row) {
		$m = array();
		$m['accountID'] = $row['friendRegistryID'];
		$m['steamid'] = accountIdToSteamID64($row['friendRegistryID']);
		$m['nickname'] = isset($row['nickname']) ? $row['nickname'] : 'Unknown';
		$m['isPOTW'] = ($row['friendRegistryID'] == $currentPOTW);

		WarmUserCache($row['friendRegistryID']);
		$m['avatar'] = $UserAvatars[$row['friendRegistryID']];

		if ($row['currently_playing'] !== null && $row['currently_playing'] > 0) {
			$m['status_class'] = 'in-game';
			$m['status_text'] = 'In-Game';
		} elseif ($row['status'] > 0) {
			$m['status_class'] = 'online';
			$m['status_text'] = 'Online';
		} else {
			$m['status_class'] = 'offline';
			$m['status_text'] = 'Offline';
			if (isset($row['last_logoff']) && $row['last_logoff'] != '') {
				$m['status_text'] = 'Last Online: ' . getLastOnlineText(strtotime($row['last_logoff']));
			} elseif (isset($row['last_login']) && $row['last_login'] != '') {
				$m['status_text'] = 'Last Online: ' . getLastOnlineText(strtotime($row['last_login']));
			}
		}

		$memberList[] = $m;
	}
} catch (PDOException $e) {
	error_log('Error fetching members for POTW: ' . $e->getMessage());
}

$totalMembers = count($memberList);

$PageVariables['PageTitle'] = 'Player of the Week :: ' . $groupData['name'];
$PageVariables['MemberList'] = $memberList;
$PageVariables['TotalMembers'] = $totalMembers;
$PageVariables['CurrentPOTW'] = $currentPOTW;
$PageVariables['ActiveTab'] = 'potw';
$PageVariables['ShowFriendsOnly'] = $showFriendsOnly;

echo $twig->render('group_potwedit.html.twig', $PageVariables);
?>

