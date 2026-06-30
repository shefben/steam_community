<?php
// Game Group Announcements

$currentPage = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
$perPage = 10;
$offset = ($currentPage - 1) * $perPage;

$announcements = array();
$totalAnnouncements = 0;

try {
	$stmtCount = $pdo->prepare("SELECT COUNT(*) as cnt FROM community_group_announcements WHERE GroupID = :gid");
	$stmtCount->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmtCount->execute();
	$totalAnnouncements = $stmtCount->fetch(PDO::FETCH_ASSOC)['cnt'];

	$stmt = $pdo->prepare("
		SELECT a.*, fr.nickname as AuthorName
		FROM community_group_announcements a
		LEFT JOIN friends_registry fr ON a.PostedBy = fr.accountID
		WHERE a.GroupID = :gid
		ORDER BY a.PublishDateTime DESC
		LIMIT :limit OFFSET :offset
	");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
	$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
	$stmt->execute();
	$annRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

	foreach ($annRows as $row) {
		$dt = new DateTime($row['PublishDateTime']);
		$announcements[] = array(
			'UniqueID' => $row['UniqueID'],
			'Title' => $row['Title'],
			'AuthorName' => isset($row['AuthorName']) ? $row['AuthorName'] : 'Unknown',
			'dateText' => $dt->format('F j, Y @ g:ia'),
			'Body' => $row['Description'],
		);
	}
} catch (PDOException $e) {
	error_log('Error fetching game group announcements: ' . $e->getMessage());
}

$totalPages = max(1, ceil($totalAnnouncements / $perPage));

$PageVariables['PageTitle'] = $groupData['name'] . ' :: Announcements';
$PageVariables['Announcements'] = $announcements;
$PageVariables['TotalAnnouncements'] = $totalAnnouncements;
$PageVariables['CurrentPage'] = $currentPage;
$PageVariables['TotalPages'] = $totalPages;

echo $twig->render('gamegroup_announcements.html.twig', $PageVariables);
?>
