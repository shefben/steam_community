<?php
// Group All Comments handler
// Included from group.php when action=allcomments

$perPage = 50;
$page = isset($_GET['P']) ? max(1, intval($_GET['P'])) : 1;

// Count total comments
$totalComments = 0;
try {
	$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM community_group_comments WHERE GroupID = :gid");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$totalComments = intval($stmt->fetch(PDO::FETCH_ASSOC)['cnt']);
} catch (PDOException $e) {
	error_log('Error counting group comments: ' . $e->getMessage());
}

$totalPages = max(1, ceil($totalComments / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

// Fetch comments
$comments = array();
try {
	$stmt = $pdo->prepare("
		SELECT UniqueID, UserID, GroupID, `Date`, Comment
		FROM community_group_comments
		WHERE GroupID = :gid
		ORDER BY UniqueID DESC
		LIMIT :lim OFFSET :off
	");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->bindParam(':lim', $perPage, PDO::PARAM_INT);
	$stmt->bindParam(':off', $offset, PDO::PARAM_INT);
	$stmt->execute();
	$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

	foreach ($rows as $row) {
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
	error_log('Error fetching group comments: ' . $e->getMessage());
}

$showFrom = $totalComments > 0 ? $offset + 1 : 0;
$showTo = min($offset + $perPage, $totalComments);

// Avatar for top of page
$avatarHash = (isset($groupData['avatar']) && $groupData['avatar'] != '') ? $groupData['avatar'] : $default_avatar;
$avatarPrefix = substr($avatarHash, 0, 2);
$groupMediumAvatar = $BasePath . '/steamcommunity/public/images/avatars/' . $avatarPrefix . '/' . $avatarHash . '_medium.jpg';

$PageVariables['PageTitle'] = 'Comments :: ' . $groupData['name'];
$PageVariables['Comments'] = $comments;
$PageVariables['TotalComments'] = $totalComments;
$PageVariables['CurrentPage'] = $page;
$PageVariables['TotalPages'] = $totalPages;
$PageVariables['ShowFrom'] = $showFrom;
$PageVariables['ShowTo'] = $showTo;
$PageVariables['GroupMediumAvatar'] = $groupMediumAvatar;
$PageVariables['Paginator'] = groupPaginator($page, $totalPages, '/groups/' . urlencode($groupUrlSlug) . '/allcomments');

echo $twig->render('group_allcomments.html.twig', $PageVariables);
?>
