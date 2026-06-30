<?php
// Event detail handler
// Included from group.php when action=eventdetail

$gid = isset($_GET['gid']) ? $_GET['gid'] : '';

if ($gid === '') {
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/events');
	exit;
}

$event = null;
try {
	$stmt = $pdo->prepare("
		SELECT e.*, fr.nickname as AuthorName
		FROM community_group_events e
		LEFT JOIN friends_registry fr ON e.CreatedBy = fr.accountID
		WHERE e.UniqueID = :uid AND e.GroupID = :gid
	");
	$stmt->bindParam(':uid', $gid, PDO::PARAM_INT);
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$row = $stmt->fetch(PDO::FETCH_ASSOC);

	if ($row) {
		$dt = new DateTime($row['StartDateTime']);
		$event = array(
			'UniqueID' => $row['UniqueID'],
			'EventName' => $row['EventName'],
			'EventType' => $row['EventType'],
			'Description' => $row['Description'],
			'Icon' => $row['Icon'],
			'dateText' => $dt->format('F j, Y @ g:ia'),
			'AuthorName' => isset($row['AuthorName']) ? $row['AuthorName'] : 'Unknown',
			'CreatedBy' => $row['CreatedBy'],
		);
	}
} catch (PDOException $e) {
	error_log('Error fetching event detail: ' . $e->getMessage());
}

if (!$event) {
	header('Location: ' . $BasePath . '/error.php?error=3');
	exit;
}

// Avatar for top of page
$avatarHash = (isset($groupData['avatar']) && $groupData['avatar'] != '') ? $groupData['avatar'] : $default_avatar;
$avatarPrefix = substr($avatarHash, 0, 2);
$groupMediumAvatar = $BasePath . '/steamcommunity/public/images/avatars/' . $avatarPrefix . '/' . $avatarHash . '_medium.jpg';

$PageVariables['PageTitle'] = 'Events :: ' . $groupData['name'];
$PageVariables['Event'] = $event;
$PageVariables['GroupMediumAvatar'] = $groupMediumAvatar;

echo $twig->render('group_eventdetail.html.twig', $PageVariables);
?>
