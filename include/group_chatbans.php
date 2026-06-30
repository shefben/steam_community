<?php
// Chat Ban Management handler
// Included from group.php when action=chatbans

if (!$isGroupAdmin) {
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/');
	exit;
}

require_once($RootPath . '/include/group_stuff.php');

// Handle unban POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['unban_id'])) {
	$unbanID = intval($_POST['unban_id']);
	if ($unbanID > 0) {
		try {
			$stmt = $pdo->prepare("DELETE FROM friends_group_members WHERE GroupID = :gid AND friendRegistryID = :uid AND relation = 4");
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->bindParam(':uid', $unbanID, PDO::PARAM_INT);
			$stmt->execute();
			if ($stmt->rowCount() > 0) {
				logGroupHistory($groupID, 5, $_SESSION['my_userid'], $unbanID);
			}
		} catch (PDOException $e) {
			error_log('Error unbanning user: ' . $e->getMessage());
		}
		header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/chatBanManage');
		exit;
	}
}

// Get banned users (relation=4)
$bannedUsers = array();
try {
	$stmt = $pdo->prepare("
		SELECT fgm.friendRegistryID, fr.nickname
		FROM friends_group_members fgm
		LEFT JOIN friends_registry fr ON fgm.friendRegistryID = fr.accountID
		WHERE fgm.GroupID = :gid AND fgm.relation = 4
		ORDER BY fr.nickname ASC
	");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$bannedUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

	foreach ($bannedUsers as &$bu) {
		$bu['steamid'] = accountIdToSteamID64($bu['friendRegistryID']);
		if (!isset($bu['nickname']) || $bu['nickname'] == '') {
			$bu['nickname'] = 'Unknown';
		}
	}
	unset($bu);
} catch (PDOException $e) {
	error_log('Error fetching banned users: ' . $e->getMessage());
}

$totalBanned = count($bannedUsers);

$PageVariables['PageTitle'] = 'Manage Chat Bans :: ' . $groupData['name'];
$PageVariables['BannedUsers'] = $bannedUsers;
$PageVariables['TotalBanned'] = $totalBanned;
$PageVariables['ActiveTab'] = 'chatbans';

echo $twig->render('group_chatbans.html.twig', $PageVariables);
?>
