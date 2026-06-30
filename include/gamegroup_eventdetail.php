<?php
// Game Group Event Detail

$eventID = isset($_GET['gid']) ? (int)$_GET['gid'] : 0;

$event = null;
try {
	$stmt = $pdo->prepare("
		SELECT e.*, fr.nickname as CreatorName
		FROM community_group_events e
		LEFT JOIN friends_registry fr ON e.CreatedBy = fr.accountID
		WHERE e.UniqueID = :eid AND e.GroupID = :gid
	");
	$stmt->bindParam(':eid', $eventID, PDO::PARAM_INT);
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$row = $stmt->fetch(PDO::FETCH_ASSOC);

	if ($row) {
		$dt = new DateTime($row['StartDateTime']);
		$event = array(
			'UniqueID' => $row['UniqueID'],
			'EventName' => $row['EventName'],
			'EventType' => $row['EventType'],
			'Icon' => $row['Icon'],
			'dateText' => $dt->format('F j, Y @ g:ia'),
			'Description' => $row['Description'],
			'CreatorName' => isset($row['CreatorName']) ? $row['CreatorName'] : 'Unknown',
		);
	}
} catch (PDOException $e) {
	error_log('Error fetching event detail: ' . $e->getMessage());
}

if (!$event) {
	header('Location: ' . $BasePath . '/games/' . urlencode($groupUrlSlug) . '/events');
	exit;
}

$PageVariables['PageTitle'] = $event['EventName'];
$PageVariables['Event'] = $event;

echo $twig->render('gamegroup_announcementdetail.html.twig', array_merge($PageVariables, array('IsEventDetail' => true)));
?>
