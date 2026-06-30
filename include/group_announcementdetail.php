<?php
// Announcement detail handler
// Included from group.php when action=announcementdetail

require_once($RootPath . '/include/bbcode.php');

$gid = isset($_GET['gid']) ? $_GET['gid'] : '';

if ($gid === '') {
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/announcements');
	exit;
}

$announcement = null;
try {
	$stmt = $pdo->prepare("
		SELECT a.*, fr.nickname as AuthorName
		FROM community_group_announcements a
		LEFT JOIN friends_registry fr ON a.PostedBy = fr.accountID
		WHERE a.UniqueID = :uid AND a.GroupID = :gid
	");
	$stmt->bindParam(':uid', $gid, PDO::PARAM_STR);
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$row = $stmt->fetch(PDO::FETCH_ASSOC);

	if ($row) {
		$dt = new DateTime($row['PublishDateTime']);
		$announcement = array(
			'UniqueID' => $row['UniqueID'],
			'Title' => $row['Title'],
			'AuthorName' => isset($row['AuthorName']) ? $row['AuthorName'] : 'Unknown',
			'AuthorSteamID' => accountIdToSteamID64($row['PostedBy']),
			'PostedBy' => $row['PostedBy'],
			'dateText' => $dt->format('h:iA') . ' on ' . $dt->format('F j, Y'),
			'BodyFull' => parseBBCode($row['Description']),
		);
	}
} catch (PDOException $e) {
	error_log('Error fetching announcement detail: ' . $e->getMessage());
}

if (!$announcement) {
	header('Location: ' . $BasePath . '/error.php?error=3');
	exit;
}

$PageVariables['PageTitle'] = 'Group Announcements :: ' . $groupData['name'];
$PageVariables['Announcement'] = $announcement;

echo $twig->render('group_announcementdetail.html.twig', $PageVariables);
?>
