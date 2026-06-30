<?php
// Create Event handler
// Included from group.php when action=createevent

if (!$isGroupAdmin) {
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/events');
	exit;
}

$eventTypes = array(
	'OtherEvent' => 'Other',
	'ChatEvent' => 'Chat Event',
	'SportsEvent' => 'Sports Event',
	'MeetingEvent' => 'Meeting',
	'MusicAndArtsEvent' => 'Music & Arts',
	'PartyEvent' => 'Party',
	'SpecialCauseEvent' => 'Special Cause',
	'TripEvent' => 'Trip',
);

$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$eventName = isset($_POST['eventName']) ? trim($_POST['eventName']) : '';
	$eventType = isset($_POST['eventType']) ? $_POST['eventType'] : 'OtherEvent';
	$description = isset($_POST['description']) ? trim($_POST['description']) : '';
	$timeChoice = isset($_POST['timeChoice']) ? $_POST['timeChoice'] : 'now';

	// Validate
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
		$eMonth = isset($_POST['eventMonth']) ? intval($_POST['eventMonth']) : 1;
		$eDay = isset($_POST['eventDay']) ? intval($_POST['eventDay']) : 1;
		$eYear = isset($_POST['eventYear']) ? intval($_POST['eventYear']) : intval(date('Y'));
		$eHour = isset($_POST['eventHour']) ? intval($_POST['eventHour']) : 12;
		$eMinute = isset($_POST['eventMinute']) ? intval($_POST['eventMinute']) : 0;
		$eAmPm = isset($_POST['eventAmPm']) ? $_POST['eventAmPm'] : 'PM';

		// Convert 12-hour to 24-hour
		if ($eAmPm === 'AM' && $eHour == 12) $eHour = 0;
		if ($eAmPm === 'PM' && $eHour != 12) $eHour += 12;

		$startDateTime = sprintf('%04d-%02d-%02d %02d:%02d:00', $eYear, $eMonth, $eDay, $eHour, $eMinute);
	} else {
		$startDateTime = date('Y-m-d H:i:s');
	}

	$icon = 'eventIcon_' . $eventType . '.jpg';

	if (empty($errors)) {
		try {
			$stmt = $pdo->prepare("
				INSERT INTO community_group_events (GroupID, EventName, EventType, Description, Icon, StartDateTime, CreatedBy)
				VALUES (:gid, :name, :type, :desc, :icon, :start, :creator)
			");
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->bindParam(':name', $eventName, PDO::PARAM_STR);
			$stmt->bindParam(':type', $eventType, PDO::PARAM_STR);
			$stmt->bindParam(':desc', $description, PDO::PARAM_STR);
			$stmt->bindParam(':icon', $icon, PDO::PARAM_STR);
			$stmt->bindParam(':start', $startDateTime, PDO::PARAM_STR);
			$stmt->bindParam(':creator', $_SESSION['my_userid'], PDO::PARAM_INT);
			$stmt->execute();
			logGroupHistory($groupID, 8, $_SESSION['my_userid'], null, $eventName);
			recordBlotterEvent($_SESSION['my_userid'], 'scheduledevent', $groupID, $groupData['name'], array('groupUrl' => $groupUrlSlug, 'title' => $eventName));

			header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/events');
			exit;
		} catch (PDOException $e) {
			error_log('Error creating group event: ' . $e->getMessage());
			$errors[] = 'An error occurred while creating the event. Please try again.';
		}
	}
}

$PageVariables['PageTitle'] = 'Group :: ' . $groupData['name'] . ' :: Create Event';
$PageVariables['EventTypes'] = $eventTypes;
$PageVariables['Errors'] = $errors;
$PageVariables['CurrentMonth'] = intval(date('n'));
$PageVariables['CurrentDay'] = intval(date('j'));
$PageVariables['CurrentYear'] = intval(date('Y'));

echo $twig->render('group_createevent.html.twig', $PageVariables);
?>
