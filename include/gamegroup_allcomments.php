<?php
// Game Group All Comments

$currentPage = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
$perPage = 20;
$offset = ($currentPage - 1) * $perPage;

$totalComments = 0;
$comments = array();

try {
	$stmtCount = $pdo->prepare("SELECT COUNT(*) as cnt FROM community_group_comments WHERE GroupID = :gid");
	$stmtCount->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmtCount->execute();
	$totalComments = $stmtCount->fetch(PDO::FETCH_ASSOC)['cnt'];

	$stmt = $pdo->prepare("
		SELECT UniqueID, UserID, GroupID, `Date`, Comment
		FROM community_group_comments
		WHERE GroupID = :gid
		ORDER BY UniqueID DESC
		LIMIT :limit OFFSET :offset
	");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
	$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
	$stmt->execute();
	$commentRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
	error_log('Error getting game group comments: ' . $e->getMessage());
}

$totalPages = max(1, ceil($totalComments / $perPage));

$PageVariables['PageTitle'] = $groupData['name'] . ' :: Comments';
$PageVariables['Comments'] = $comments;
$PageVariables['TotalComments'] = $totalComments;
$PageVariables['CurrentPage'] = $currentPage;
$PageVariables['TotalPages'] = $totalPages;

echo $twig->render('group_allcomments.html.twig', $PageVariables);
?>
