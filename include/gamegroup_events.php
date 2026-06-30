<?php
// Game Group Events

$now = date('Y-m-d H:i:s');
$upcomingEvents = array();
$pastEvents = array();

try {
	// Upcoming
	$stmt = $pdo->prepare("SELECT * FROM community_group_events WHERE GroupID = :gid AND StartDateTime >= :now ORDER BY StartDateTime ASC");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->bindParam(':now', $now, PDO::PARAM_STR);
	$stmt->execute();
	$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
	foreach ($rows as $row) {
		$dt = new DateTime($row['StartDateTime']);
		$upcomingEvents[] = array(
			'UniqueID' => $row['UniqueID'],
			'EventName' => $row['EventName'],
			'EventType' => $row['EventType'],
			'Icon' => $row['Icon'],
			'dateText' => $dt->format('F j, Y @ g:ia'),
			'Description' => $row['Description'],
		);
	}

	// Past (last 10)
	$stmt2 = $pdo->prepare("SELECT * FROM community_group_events WHERE GroupID = :gid AND StartDateTime < :now ORDER BY StartDateTime DESC LIMIT 10");
	$stmt2->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt2->bindParam(':now', $now, PDO::PARAM_STR);
	$stmt2->execute();
	$rows2 = $stmt2->fetchAll(PDO::FETCH_ASSOC);
	foreach ($rows2 as $row) {
		$dt = new DateTime($row['StartDateTime']);
		$pastEvents[] = array(
			'UniqueID' => $row['UniqueID'],
			'EventName' => $row['EventName'],
			'EventType' => $row['EventType'],
			'Icon' => $row['Icon'],
			'dateText' => $dt->format('F j, Y @ g:ia'),
		);
	}
} catch (PDOException $e) {
	error_log('Error fetching game group events: ' . $e->getMessage());
}

$PageVariables['PageTitle'] = $groupData['name'] . ' :: Events';
$PageVariables['UpcomingEvents'] = $upcomingEvents;
$PageVariables['PastEvents'] = $pastEvents;

echo $twig->render('gamegroup_announcements.html.twig', array_merge($PageVariables, array('IsEventsPage' => true)));
?>
