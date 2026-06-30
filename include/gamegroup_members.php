<?php
// Game Group Members

$currentPage = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
$perPage = 50;
$offset = ($currentPage - 1) * $perPage;

$totalMembers = 0;
$members = array();

try {
	$stmtCount = $pdo->prepare("SELECT COUNT(*) as cnt FROM friends_group_members WHERE GroupID = :gid AND (relation = 1 OR relation = 3)");
	$stmtCount->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmtCount->execute();
	$totalMembers = $stmtCount->fetch(PDO::FETCH_ASSOC)['cnt'];

	$stmt = $pdo->prepare("
		SELECT fgm.friendRegistryID, fgm.relation, fr.nickname, fr.status, fr.currently_playing
		FROM friends_group_members fgm
		LEFT JOIN friends_registry fr ON fgm.friendRegistryID = fr.accountID
		WHERE fgm.GroupID = :gid AND (fgm.relation = 1 OR fgm.relation = 3)
		ORDER BY fgm.relation ASC, fr.status DESC, fr.nickname ASC
		LIMIT :limit OFFSET :offset
	");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
	$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
	$stmt->execute();
	$memberRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

	foreach ($memberRows as $row) {
		$member = array();
		$member['accountID'] = $row['friendRegistryID'];
		$member['steamid'] = accountIdToSteamID64($row['friendRegistryID']);
		$member['nickname'] = isset($row['nickname']) ? $row['nickname'] : 'Unknown';
		$member['status'] = isset($row['status']) ? $row['status'] : 0;
		$member['currently_playing'] = $row['currently_playing'];
		$member['is_officer'] = ($row['relation'] == 1);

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
	error_log('Error fetching game group members: ' . $e->getMessage());
}

$totalPages = max(1, ceil($totalMembers / $perPage));

$PageVariables['PageTitle'] = $groupData['name'] . ' :: Members';
$PageVariables['Members'] = $members;
$PageVariables['TotalMembers'] = $totalMembers;
$PageVariables['CurrentPage'] = $currentPage;
$PageVariables['TotalPages'] = $totalPages;
$PageVariables['PerPage'] = $perPage;

echo $twig->render('group_members.html.twig', $PageVariables);
?>
