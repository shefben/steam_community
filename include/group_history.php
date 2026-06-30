<?php
// Group History handler
// Included from group.php when action=history

$perPage = 50;
$page = isset($_GET['P']) ? max(1, intval($_GET['P'])) : 1;

// Count total history items
$totalItems = 0;
try {
	$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM community_group_history WHERE GroupID = :gid");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$totalItems = intval($stmt->fetch(PDO::FETCH_ASSOC)['cnt']);
} catch (PDOException $e) {
	error_log('Error counting group history: ' . $e->getMessage());
}

$totalPages = max(1, ceil($totalItems / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

// Fetch history items
$historyItems = array();
try {
	$stmt = $pdo->prepare("
		SELECT h.*, fr.nickname as UserName, fr2.nickname as TargetName
		FROM community_group_history h
		LEFT JOIN friends_registry fr ON h.UserID = fr.accountID
		LEFT JOIN friends_registry fr2 ON h.TargetUserID = fr2.accountID
		WHERE h.GroupID = :gid
		ORDER BY h.Date DESC
		LIMIT :lim OFFSET :off
	");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->bindParam(':lim', $perPage, PDO::PARAM_INT);
	$stmt->bindParam(':off', $offset, PDO::PARAM_INT);
	$stmt->execute();
	$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

	$index = 0;
	foreach ($rows as $row) {
		$item = array();
		$item['actionType'] = $row['ActionType'];
		$item['label'] = getHistoryActionLabel($row['ActionType']);
		$item['icon'] = getHistoryActionIcon($row['ActionType'], ($index % 2 == 1));
		$item['rowClass'] = ($index % 2 == 0) ? 'historyItem' : 'historyItemb';

		$item['userID'] = $row['UserID'];
		$item['userSteamID'] = accountIdToSteamID64($row['UserID']);
		$item['userName'] = isset($row['UserName']) ? $row['UserName'] : 'Unknown';

		$item['targetUserID'] = $row['TargetUserID'];
		if ($row['TargetUserID']) {
			$item['targetSteamID'] = accountIdToSteamID64($row['TargetUserID']);
			$item['targetName'] = isset($row['TargetName']) ? $row['TargetName'] : 'Unknown';
		}

		$item['details'] = $row['Details'];

		$dt = new DateTime($row['Date']);
		$item['date'] = $dt->format('M j @ g:ia');
		$item['dateYear'] = $dt->format('M j, Y');

		// Build description text
		$item['description'] = buildHistoryDescription($row['ActionType'], $item);

		$historyItems[] = $item;
		$index++;
	}
} catch (PDOException $e) {
	error_log('Error fetching group history: ' . $e->getMessage());
}

$showFrom = $totalItems > 0 ? $offset + 1 : 0;
$showTo = min($offset + $perPage, $totalItems);

$PageVariables['PageTitle'] = 'Group History :: ' . $groupData['name'];
$PageVariables['HistoryItems'] = $historyItems;
$PageVariables['TotalItems'] = $totalItems;
$PageVariables['CurrentPage'] = $page;
$PageVariables['TotalPages'] = $totalPages;
$PageVariables['ShowFrom'] = $showFrom;
$PageVariables['ShowTo'] = $showTo;
$PageVariables['Paginator'] = groupPaginator($page, $totalPages, '/groups/' . urlencode($groupUrlSlug) . '/history');

echo $twig->render('group_history.html.twig', $PageVariables);

/**
 * Build human-readable description for a history event.
 */
function buildHistoryDescription($actionType, $item) {
	$userLink = '<a href="<?php echo $BasePath; ?>/profiles/' . $item['userSteamID'] . '" class="whiteLink">' . htmlspecialchars($item['userName']) . '</a>';

	$targetLink = '';
	if (isset($item['targetSteamID'])) {
		$targetLink = '<a href="<?php echo $BasePath; ?>/profiles/' . $item['targetSteamID'] . '" class="whiteLink">' . htmlspecialchars($item['targetName']) . '</a>';
	}

	switch ($actionType) {
		case 1:  return $userLink . ' joined group';
		case 2:  return $userLink . ' left the group';
		case 3:  return $targetLink . ' was kicked by ' . $userLink;
		case 4:  return $targetLink . ' was banned by ' . $userLink;
		case 5:  return $targetLink . ' was unbanned by ' . $userLink;
		case 6:  return $targetLink . ' was made an officer by ' . $userLink;
		case 7:  return $targetLink . ' was sent an invitation by ' . $userLink;
		case 8:  return '"' . htmlspecialchars($item['details']) . '" event was created by ' . $userLink;
		case 9:  return 'event was edited by ' . $userLink;
		case 10: return 'event was deleted by ' . $userLink;
		case 11: return $userLink . ' posted a comment';
		case 12: return 'announcement was created by ' . $userLink;
		case 13: return 'announcement was edited by ' . $userLink;
		case 14: return 'announcement was deleted by ' . $userLink;
		case 15: return $userLink . ' changed the Player of the Week';
		case 16: return $userLink . ' changed web links';
		case 17: return $userLink . ' changed group details';
		case 18: return $userLink . ' created the group';
		case 19: return $userLink . ' changed group permissions';
		case 20: return $targetLink . ' was removed as officer by ' . $userLink;
		default: return $userLink . ' performed an action';
	}
}
?>
