<?php
// Admin Comment Queue - All recent comments

$PageVariables['PageTitle'] = 'Comment Queue';

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 30;
$offset = ($page - 1) * $perPage;

$comments = array();
$totalComments = getTableRowCount('community_profile_comments');

try {
	$stmt = $pdo->prepare("SELECT c.UniqueID, c.UserID, c.ProfileID, c.Date, c.Comment, fr.nickname as AuthorName, fr2.nickname as ProfileName FROM community_profile_comments c LEFT JOIN friends_registry fr ON c.UserID = fr.accountID LEFT JOIN community_profile cp ON c.ProfileID = cp.UniqueID LEFT JOIN friends_registry fr2 ON cp.friendRegistryID = fr2.accountID ORDER BY c.UniqueID DESC LIMIT :offset, :perpage");
	$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
	$stmt->bindParam(':perpage', $perPage, PDO::PARAM_INT);
	$stmt->execute();
	$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

	foreach ($comments as &$c) {
		$c['AuthorSteamID'] = accountIdToSteamID64($c['UserID']);
	}
	unset($c);
} catch (PDOException $e) {
	error_log('Error fetching comments: ' . $e->getMessage());
}

$totalPages = ceil($totalComments / $perPage);
$PageVariables['Comments'] = $comments;
$PageVariables['TotalComments'] = $totalComments;
$PageVariables['CurrentPage'] = $page;
$PageVariables['TotalPages'] = $totalPages;
$PageVariables['Paginator'] = buildPaginator($page, $totalPages, '/admin/comments?');

echo $twig->render('admin/admin_comments.html.twig', $PageVariables);
?>
