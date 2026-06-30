<?php
// Manage Members handler
// Included from group.php when action=membersmanage

if (!$isGroupAdmin) {
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/members');
	exit;
}

require_once($RootPath . '/include/group_stuff.php');

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$manageAction = isset($_POST['manage_action']) ? $_POST['manage_action'] : '';
	$targetID = isset($_POST['target_id']) ? intval($_POST['target_id']) : 0;

	if ($targetID > 0) {
		switch ($manageAction) {
			case 'kick':
				try {
					$stmt = $pdo->prepare("DELETE FROM friends_group_members WHERE GroupID = :gid AND friendRegistryID = :uid AND relation != 1");
					$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
					$stmt->bindParam(':uid', $targetID, PDO::PARAM_INT);
					$stmt->execute();
					if ($stmt->rowCount() > 0) {
						logGroupHistory($groupID, 3, $_SESSION['my_userid'], $targetID);
					}
				} catch (PDOException $e) {
					error_log('Error kicking member: ' . $e->getMessage());
				}
				break;

			case 'promote':
				try {
					$stmt = $pdo->prepare("UPDATE friends_group_members SET relation = 1 WHERE GroupID = :gid AND friendRegistryID = :uid");
					$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
					$stmt->bindParam(':uid', $targetID, PDO::PARAM_INT);
					$stmt->execute();
					logGroupHistory($groupID, 6, $_SESSION['my_userid'], $targetID);
					recordBlotterEvent($targetID, 'promotednewadmin', $groupID, $groupData['name'], array('groupUrl' => $groupUrlSlug));
				} catch (PDOException $e) {
					error_log('Error promoting member: ' . $e->getMessage());
				}
				break;

			case 'demote':
				// Don't demote the group owner
				if ($targetID != $groupData['owner_accountID']) {
					try {
						$stmt = $pdo->prepare("UPDATE friends_group_members SET relation = 3 WHERE GroupID = :gid AND friendRegistryID = :uid");
						$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
						$stmt->bindParam(':uid', $targetID, PDO::PARAM_INT);
						$stmt->execute();
						logGroupHistory($groupID, 20, $_SESSION['my_userid'], $targetID);
					} catch (PDOException $e) {
						error_log('Error demoting member: ' . $e->getMessage());
					}
				}
				break;
		}
		header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/membersManage');
		exit;
	}
}

$perPage = 50;
$page = isset($_GET['P']) ? max(1, intval($_GET['P'])) : 1;

// Count total members
$totalMembers = 0;
try {
	$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM friends_group_members WHERE GroupID = :gid AND (relation = 1 OR relation = 3)");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$totalMembers = intval($stmt->fetch(PDO::FETCH_ASSOC)['cnt']);
} catch (PDOException $e) {
	error_log('Error counting members: ' . $e->getMessage());
}

$totalPages = max(1, ceil($totalMembers / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

$memberList = array();
try {
	$stmt = $pdo->prepare("
		SELECT fgm.friendRegistryID, fgm.relation, fr.nickname, fr.status, fr.currently_playing
		FROM friends_group_members fgm
		LEFT JOIN friends_registry fr ON fgm.friendRegistryID = fr.accountID
		WHERE fgm.GroupID = :gid AND (fgm.relation = 1 OR fgm.relation = 3)
		ORDER BY fgm.relation ASC, fr.status DESC, fr.nickname ASC
		LIMIT :lim OFFSET :off
	");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->bindParam(':lim', $perPage, PDO::PARAM_INT);
	$stmt->bindParam(':off', $offset, PDO::PARAM_INT);
	$stmt->execute();
	$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

	$colCount = 0;
	foreach ($rows as $row) {
		$m = array();
		$m['accountID'] = $row['friendRegistryID'];
		$m['steamid'] = accountIdToSteamID64($row['friendRegistryID']);
		$m['nickname'] = isset($row['nickname']) ? $row['nickname'] : 'Unknown';
		$m['status'] = isset($row['status']) ? $row['status'] : 0;
		$m['isOfficer'] = ($row['relation'] == 1);
		$m['isOwner'] = ($row['friendRegistryID'] == $groupData['owner_accountID']);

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
		}

		$colCount++;
		$m['needsClear'] = ($colCount % 3 == 0);

		$memberList[] = $m;
	}
} catch (PDOException $e) {
	error_log('Error fetching members: ' . $e->getMessage());
}

$showFrom = $totalMembers > 0 ? $offset + 1 : 0;
$showTo = min($offset + $perPage, $totalMembers);

$PageVariables['PageTitle'] = 'Manage Members :: ' . $groupData['name'];
$PageVariables['MemberList'] = $memberList;
$PageVariables['TotalMembers'] = $totalMembers;
$PageVariables['ShowFrom'] = $showFrom;
$PageVariables['ShowTo'] = $showTo;
$PageVariables['Paginator'] = groupPaginator($page, $totalPages, '/groups/' . urlencode($groupUrlSlug) . '/membersManage');

echo $twig->render('group_membersmanage.html.twig', $PageVariables);
?>
