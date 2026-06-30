<?php
// Group Members list handler
// Included from group.php when action=members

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
	error_log('Error counting group members: ' . $e->getMessage());
}

$totalPages = max(1, ceil($totalMembers / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

// Fetch members with status info
$memberList = array();
try {
	$stmt = $pdo->prepare("
		SELECT fgm.friendRegistryID, fgm.relation, fr.nickname, fr.status, fr.currently_playing, fr.last_login, fr.last_logoff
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

		$memberList[] = $m;
	}
} catch (PDOException $e) {
	error_log('Error fetching group members: ' . $e->getMessage());
}

$showFrom = $totalMembers > 0 ? $offset + 1 : 0;
$showTo = min($offset + $perPage, $totalMembers);

$PageVariables['PageTitle'] = 'Member List :: ' . $groupData['name'];
$PageVariables['MemberList'] = $memberList;
$PageVariables['TotalMembers'] = $totalMembers;
$PageVariables['CurrentPage'] = $page;
$PageVariables['TotalPages'] = $totalPages;
$PageVariables['ShowFrom'] = $showFrom;
$PageVariables['ShowTo'] = $showTo;
$PageVariables['Paginator'] = groupPaginator($page, $totalPages, '/groups/' . urlencode($groupUrlSlug) . '/members');

echo $twig->render('group_members.html.twig', $PageVariables);
?>
