<?php
// Event Edit handler
// Included from group.php when action=eventedit

if (!$isGroupAdmin) {
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/events');
	exit;
}

require_once($RootPath . '/include/group_stuff.php');

$subAction = isset($_GET['action']) ? $_GET['action'] : '';
$eventID = isset($_GET['eventID']) ? intval($_GET['eventID']) : 0;

// Handle delete
if ($subAction === 'deleteEvent' && $eventID > 0) {
	try {
		$stmt = $pdo->prepare("SELECT EventName FROM community_group_events WHERE UniqueID = :eid AND GroupID = :gid");
		$stmt->bindParam(':eid', $eventID, PDO::PARAM_INT);
		$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
		$stmt->execute();
		$evtRow = $stmt->fetch(PDO::FETCH_ASSOC);

		if ($evtRow) {
			$stmt2 = $pdo->prepare("DELETE FROM community_group_events WHERE UniqueID = :eid AND GroupID = :gid");
			$stmt2->bindParam(':eid', $eventID, PDO::PARAM_INT);
			$stmt2->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt2->execute();

			logGroupHistory($groupID, 10, $_SESSION['my_userid'], null, $evtRow['EventName']);
		}
	} catch (PDOException $e) {
		error_log('Error deleting event: ' . $e->getMessage());
	}
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/events');
	exit;
}

// Fetch event for editing
$event = null;
if ($eventID > 0) {
	try {
		$stmt = $pdo->prepare("SELECT * FROM community_group_events WHERE UniqueID = :eid AND GroupID = :gid");
		$stmt->bindParam(':eid', $eventID, PDO::PARAM_INT);
		$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
		$stmt->execute();
		$event = $stmt->fetch(PDO::FETCH_ASSOC);
	} catch (PDOException $e) {
		error_log('Error fetching event for edit: ' . $e->getMessage());
	}
}

if (!$event) {
	// No event specified - show create event form instead
	require($RootPath . '/include/group_createevent.php');
	return;
}

$eventTypes = array(
	'OtherEvent' => 'A lil somethin somethin',
	'ChatEvent' => 'Chat',
	'GameEvent' => 'Play a Game',
	'BroadcastEvent' => 'Live Broadcast',
	'PartyEvent' => 'Party!',
	'MeetingEvent' => 'Important meeting',
	'SpecialCauseEvent' => 'Special cause (charity ball?)',
	'MusicAndArtsEvent' => 'Music or Art type thing',
	'SportsEvent' => 'Sporting endeavor',
	'TripEvent' => 'Out of town excursion',
);

$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$eventName = isset($_POST['eventName']) ? trim($_POST['eventName']) : '';
	$eventType = isset($_POST['eventType']) ? $_POST['eventType'] : 'OtherEvent';
	$description = isset($_POST['description']) ? trim($_POST['description']) : '';
	$timeChoice = isset($_POST['timeChoice']) ? $_POST['timeChoice'] : 'specific';

	if ($eventName === '') {
		$errors[] = 'Event name is required.';
	} elseif (strlen($eventName) > 255) {
		$eventName = substr($eventName, 0, 255);
	}

	if (!array_key_exists($eventType, $eventTypes)) {
		$eventType = 'OtherEvent';
	}

	if (strlen($description) > 5000) {
		$description = substr($description, 0, 5000);
	}

	// Parse start date/time
	if ($timeChoice === 'specific') {
		$startDate = isset($_POST['startDate']) ? $_POST['startDate'] : '';
		$startHour = isset($_POST['startHour']) ? intval($_POST['startHour']) : 12;
		$startMinute = isset($_POST['startMinute']) ? intval($_POST['startMinute']) : 0;
		$startAMPM = isset($_POST['startAMPM']) ? $_POST['startAMPM'] : 'PM';

		if ($startAMPM === 'AM' && $startHour == 12) $startHour = 0;
		if ($startAMPM === 'PM' && $startHour != 12) $startHour += 12;

		if (preg_match('/^(\d{2})\/(\d{2})\/(\d{2})$/', $startDate, $matches)) {
			$startDateTime = sprintf('20%02d-%02d-%02d %02d:%02d:00', $matches[3], $matches[1], $matches[2], $startHour, $startMinute);
		} else {
			$startDateTime = $event['StartDateTime'];
		}
	} elseif ($timeChoice === 'quick') {
		$quickTime = isset($_POST['eventQuickTime']) ? $_POST['eventQuickTime'] : 'now';
		switch ($quickTime) {
			case '5m':  $startDateTime = date('Y-m-d H:i:s', strtotime('+5 minutes')); break;
			case '15m': $startDateTime = date('Y-m-d H:i:s', strtotime('+15 minutes')); break;
			case '30m': $startDateTime = date('Y-m-d H:i:s', strtotime('+30 minutes')); break;
			case '1h':  $startDateTime = date('Y-m-d H:i:s', strtotime('+1 hour')); break;
			default:    $startDateTime = date('Y-m-d H:i:s'); break;
		}
	} else {
		$startDateTime = $event['StartDateTime'];
	}

	$icon = 'eventIcon_' . $eventType . '.jpg';

	if (empty($errors)) {
		try {
			$stmt = $pdo->prepare("
				UPDATE community_group_events SET
					EventName = :name, EventType = :type, Description = :desc,
					Icon = :icon, StartDateTime = :start
				WHERE UniqueID = :eid AND GroupID = :gid
			");
			$stmt->bindParam(':name', $eventName, PDO::PARAM_STR);
			$stmt->bindParam(':type', $eventType, PDO::PARAM_STR);
			$stmt->bindParam(':desc', $description, PDO::PARAM_STR);
			$stmt->bindParam(':icon', $icon, PDO::PARAM_STR);
			$stmt->bindParam(':start', $startDateTime, PDO::PARAM_STR);
			$stmt->bindParam(':eid', $eventID, PDO::PARAM_INT);
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->execute();

			logGroupHistory($groupID, 9, $_SESSION['my_userid'], null, $eventName);

			header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/events/' . $eventID);
			exit;
		} catch (PDOException $e) {
			error_log('Error updating event: ' . $e->getMessage());
			$errors[] = 'An error occurred while saving. Please try again.';
		}
	}
}

$PageVariables['PageTitle'] = 'Edit Event :: ' . $groupData['name'];
$PageVariables['Event'] = $event;
$PageVariables['EventTypes'] = $eventTypes;
$PageVariables['Errors'] = $errors;

echo $twig->render('group_eventedit.html.twig', $PageVariables);
?>
