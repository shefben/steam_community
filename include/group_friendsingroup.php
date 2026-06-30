<?php
// Friends In Group handler
// Included from group.php when action=friendsingroup

if (!$IsLoggedIn) {
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/');
	exit;
}

$myAccountID = $_SESSION['my_userid'];

// Get friends who are in this group
$friendsInGroup = array();
try {
	$stmt = $pdo->prepare("
		SELECT gm.friendRegistryID, gm.relation, fr.nickname, fr.status, fr.currently_playing, fr.last_login, fr.last_logoff
		FROM friends_group_members gm
		INNER JOIN friends_friendslist fl ON gm.friendRegistryID = fl.friendsaccountID
		LEFT JOIN friends_registry fr ON gm.friendRegistryID = fr.accountID
		WHERE gm.GroupID = :gid AND (gm.relation = 3 OR gm.relation = 1)
		AND fl.friendRegistryID = :myID AND fl.relationship = 3
		ORDER BY fr.status DESC, fr.nickname ASC
	");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->bindParam(':myID', $myAccountID, PDO::PARAM_INT);
	$stmt->execute();
	$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

	$colCount = 0;
	foreach ($rows as $row) {
		$m = array();
		$m['accountID'] = $row['friendRegistryID'];
		$m['steamid'] = accountIdToSteamID64($row['friendRegistryID']);
		$m['nickname'] = isset($row['nickname']) ? $row['nickname'] : 'Unknown';
		$m['status'] = isset($row['status']) ? $row['status'] : 0;
		$m['currently_playing'] = $row['currently_playing'];
		$m['isOfficer'] = ($row['relation'] == 1);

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

		$colCount++;
		$m['needsClear'] = ($colCount % 3 == 0);

		$friendsInGroup[] = $m;
	}
} catch (PDOException $e) {
	error_log('Error fetching friends in group: ' . $e->getMessage());
}

$totalFriends = count($friendsInGroup);

$PageVariables['PageTitle'] = 'Friends In Group :: ' . $groupData['name'];
$PageVariables['FriendsInGroup'] = $friendsInGroup;
$PageVariables['TotalFriends'] = $totalFriends;

echo $twig->render('group_friendsingroup.html.twig', $PageVariables);
?>
