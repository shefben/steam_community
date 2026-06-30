<?php
// Game Group Announcement Detail

$announcementID = isset($_GET['gid']) ? (int)$_GET['gid'] : 0;

$announcement = null;
try {
	$stmt = $pdo->prepare("
		SELECT a.*, fr.nickname as AuthorName
		FROM community_group_announcements a
		LEFT JOIN friends_registry fr ON a.PostedBy = fr.accountID
		WHERE a.UniqueID = :aid AND a.GroupID = :gid
	");
	$stmt->bindParam(':aid', $announcementID, PDO::PARAM_INT);
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$row = $stmt->fetch(PDO::FETCH_ASSOC);

	if ($row) {
		$dt = new DateTime($row['PublishDateTime']);
		$announcement = array(
			'UniqueID' => $row['UniqueID'],
			'Title' => $row['Title'],
			'AuthorName' => isset($row['AuthorName']) ? $row['AuthorName'] : 'Unknown',
			'dateText' => $dt->format('F j, Y @ g:ia'),
			'Body' => $row['Description'],
		);
	}
} catch (PDOException $e) {
	error_log('Error fetching announcement detail: ' . $e->getMessage());
}

if (!$announcement) {
	header('Location: ' . $BasePath . '/games/' . urlencode($groupUrlSlug) . '/announcements');
	exit;
}

$PageVariables['PageTitle'] = $announcement['Title'];
$PageVariables['Announcement'] = $announcement;

echo $twig->render('gamegroup_announcementdetail.html.twig', $PageVariables);
?>
