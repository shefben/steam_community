<?php
// AJAX API endpoint for group events calendar
// Returns JSON for calendar data

require_once(dirname(__DIR__) . '/include/global.php');

header('Content-Type: application/json');

$type = isset($_GET['type']) ? $_GET['type'] : '';
$gid = isset($_GET['gid']) ? intval($_GET['gid']) : 0;

if ($gid <= 0) {
	echo json_encode(array('success' => false, 'error' => 'Invalid group ID'));
	exit;
}

if ($type === 'month') {
	$month = isset($_GET['month']) ? intval($_GET['month']) : intval(date('n'));
	$year = isset($_GET['year']) ? intval($_GET['year']) : intval(date('Y'));

	if ($month < 1 || $month > 12) $month = intval(date('n'));
	if ($year < 2000 || $year > 2100) $year = intval(date('Y'));

	$now = new DateTime();
	$today = intval($now->format('j'));
	$todayMonth = intval($now->format('n'));
	$todayYear = intval($now->format('Y'));

	$firstDayOfMonth = mktime(0, 0, 0, $month, 1, $year);
	$daysInMonth = intval(date('t', $firstDayOfMonth));
	$firstDayOfWeek = intval(date('w', $firstDayOfMonth));

	$prevMonth = $month == 1 ? 12 : $month - 1;
	$prevYear = $month == 1 ? $year - 1 : $year;
	$daysInPrevMonth = intval(date('t', mktime(0, 0, 0, $prevMonth, 1, $prevYear)));

	$nextMonth = $month == 12 ? 1 : $month + 1;
	$nextYear = $month == 12 ? $year + 1 : $year;

	$monthName = date('F', $firstDayOfMonth);

	// Query events
	$events = array();
	$daysWithEvents = array();
	try {
		$monthStart = sprintf('%04d-%02d-01 00:00:00', $year, $month);
		$monthEnd = sprintf('%04d-%02d-%02d 23:59:59', $year, $month, $daysInMonth);

		$stmt = $pdo->prepare("
			SELECT e.*, fr.nickname as AuthorName
			FROM community_group_events e
			LEFT JOIN friends_registry fr ON e.CreatedBy = fr.accountID
			WHERE e.GroupID = :gid AND e.StartDateTime >= :start AND e.StartDateTime <= :end
			ORDER BY e.StartDateTime ASC
		");
		$stmt->bindParam(':gid', $gid, PDO::PARAM_INT);
		$stmt->bindParam(':start', $monthStart, PDO::PARAM_STR);
		$stmt->bindParam(':end', $monthEnd, PDO::PARAM_STR);
		$stmt->execute();
		$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

		foreach ($rows as $row) {
			$dt = new DateTime($row['StartDateTime']);
			$dayNum = intval($dt->format('j'));
			$daysWithEvents[$dayNum] = true;

			$events[] = array(
				'uniqueID' => $row['UniqueID'],
				'eventName' => $row['EventName'],
				'eventType' => $row['EventType'],
				'dateText' => $dt->format('F j, Y @ g:ia'),
				'dayOfMonth' => $dayNum,
			);
		}
	} catch (PDOException $e) {
		error_log('GroupEvents API error: ' . $e->getMessage());
	}

	// Build calendar days
	$calDays = array();

	for ($i = $firstDayOfWeek - 1; $i >= 0; $i--) {
		$calDays[] = array(
			'day' => $daysInPrevMonth - $i,
			'cssClass' => 'otherMonth',
			'date' => '',
		);
	}

	for ($d = 1; $d <= $daysInMonth; $d++) {
		$classes = array();
		$isToday = ($d == $today && $month == $todayMonth && $year == $todayYear);
		$dayDate = mktime(0, 0, 0, $month, $d, $year);
		$isPast = ($dayDate < mktime(0, 0, 0, $todayMonth, $today, $todayYear));

		if ($isToday) {
			$classes[] = 'isCurrent';
		} elseif ($isPast) {
			$classes[] = 'isExpired';
		}

		if (isset($daysWithEvents[$d])) {
			$classes[] = 'hasEvent';
		}

		if (empty($classes)) {
			$classes[] = 'noRollover';
		}

		$calDays[] = array(
			'day' => $d,
			'cssClass' => implode(' ', $classes),
			'date' => sprintf('%04d-%02d-%02d', $year, $month, $d),
		);
	}

	$totalCells = count($calDays);
	$remainingCells = (7 - ($totalCells % 7)) % 7;
	for ($d = 1; $d <= $remainingCells; $d++) {
		$calDays[] = array(
			'day' => $d,
			'cssClass' => 'otherMonth',
			'date' => '',
		);
	}

	echo json_encode(array(
		'success' => true,
		'month' => $month,
		'year' => $year,
		'monthName' => $monthName,
		'days' => $calDays,
		'events' => $events,
		'eventCount' => count($events),
		'daysWithEvents' => $daysWithEvents,
		'prevMonth' => $prevMonth,
		'prevYear' => $prevYear,
		'nextMonth' => $nextMonth,
		'nextYear' => $nextYear,
	));
	exit;

} elseif ($type === 'day') {
	$date = isset($_GET['date']) ? $_GET['date'] : '';

	// Validate date format YYYY-MM-DD
	if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
		echo json_encode(array('success' => false, 'error' => 'Invalid date format'));
		exit;
	}

	$dayStart = $date . ' 00:00:00';
	$dayEnd = $date . ' 23:59:59';

	$events = array();
	try {
		$stmt = $pdo->prepare("
			SELECT e.*, fr.nickname as AuthorName
			FROM community_group_events e
			LEFT JOIN friends_registry fr ON e.CreatedBy = fr.accountID
			WHERE e.GroupID = :gid AND e.StartDateTime >= :start AND e.StartDateTime <= :end
			ORDER BY e.StartDateTime ASC
		");
		$stmt->bindParam(':gid', $gid, PDO::PARAM_INT);
		$stmt->bindParam(':start', $dayStart, PDO::PARAM_STR);
		$stmt->bindParam(':end', $dayEnd, PDO::PARAM_STR);
		$stmt->execute();
		$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

		foreach ($rows as $row) {
			$dt = new DateTime($row['StartDateTime']);
			$events[] = array(
				'uniqueID' => $row['UniqueID'],
				'eventName' => $row['EventName'],
				'eventType' => $row['EventType'],
				'dateText' => $dt->format('F j, Y @ g:ia'),
				'dayOfMonth' => intval($dt->format('j')),
			);
		}
	} catch (PDOException $e) {
		error_log('GroupEvents API day error: ' . $e->getMessage());
	}

	$displayDate = new DateTime($date);

	echo json_encode(array(
		'success' => true,
		'events' => $events,
		'dateDisplay' => $displayDate->format('F j, Y'),
	));
	exit;

} else {
	echo json_encode(array('success' => false, 'error' => 'Invalid request type'));
	exit;
}
?>
