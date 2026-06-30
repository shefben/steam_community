<?php
// Group Events page handler
// Included from group.php when action=events

$now = new DateTime();
$month = isset($_GET['m']) ? intval($_GET['m']) : intval($now->format('n'));
$year = isset($_GET['y']) ? intval($_GET['y']) : intval($now->format('Y'));

// Clamp values
if ($month < 1 || $month > 12) $month = intval($now->format('n'));
if ($year < 2000 || $year > 2100) $year = intval($now->format('Y'));

$today = intval($now->format('j'));
$todayMonth = intval($now->format('n'));
$todayYear = intval($now->format('Y'));

// Calendar calculations
$firstDayOfMonth = mktime(0, 0, 0, $month, 1, $year);
$daysInMonth = intval(date('t', $firstDayOfMonth));
$firstDayOfWeek = intval(date('w', $firstDayOfMonth)); // 0=Sun, 6=Sat

// Previous month info for padding
$prevMonth = $month == 1 ? 12 : $month - 1;
$prevYear = $month == 1 ? $year - 1 : $year;
$daysInPrevMonth = intval(date('t', mktime(0, 0, 0, $prevMonth, 1, $prevYear)));

// Next month info
$nextMonth = $month == 12 ? 1 : $month + 1;
$nextYear = $month == 12 ? $year + 1 : $year;

$monthName = date('F', $firstDayOfMonth);

// Query events for this month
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
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->bindParam(':start', $monthStart, PDO::PARAM_STR);
	$stmt->bindParam(':end', $monthEnd, PDO::PARAM_STR);
	$stmt->execute();
	$eventRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

	foreach ($eventRows as $row) {
		$dt = new DateTime($row['StartDateTime']);
		$dayNum = intval($dt->format('j'));
		$daysWithEvents[$dayNum] = true;

		$events[] = array(
			'UniqueID' => $row['UniqueID'],
			'EventName' => $row['EventName'],
			'EventType' => $row['EventType'],
			'Description' => $row['Description'],
			'Icon' => $row['Icon'],
			'StartDateTime' => $row['StartDateTime'],
			'dateText' => $dt->format('F j, Y @ g:ia'),
			'dayOfMonth' => $dayNum,
			'AuthorName' => isset($row['AuthorName']) ? $row['AuthorName'] : 'Unknown',
		);
	}
} catch (PDOException $e) {
	error_log('Error fetching group events: ' . $e->getMessage());
}

// Build calendar days array
$calendarDays = array();

// Pad with previous month's trailing days
for ($i = $firstDayOfWeek - 1; $i >= 0; $i--) {
	$calendarDays[] = array(
		'day' => $daysInPrevMonth - $i,
		'class' => 'otherMonth',
		'date' => '',
	);
}

// Current month days
for ($d = 1; $d <= $daysInMonth; $d++) {
	$classes = array();
	$isToday = ($d == $today && $month == $todayMonth && $year == $todayYear);
	$isPast = false;

	$dayDate = mktime(0, 0, 0, $month, $d, $year);
	if ($dayDate < mktime(0, 0, 0, $todayMonth, $today, $todayYear)) {
		$isPast = true;
	}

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

	$calendarDays[] = array(
		'day' => $d,
		'class' => implode(' ', $classes),
		'date' => sprintf('%04d-%02d-%02d', $year, $month, $d),
	);
}

// Pad with next month's leading days
$totalCells = count($calendarDays);
$remainingCells = (7 - ($totalCells % 7)) % 7;
for ($d = 1; $d <= $remainingCells; $d++) {
	$calendarDays[] = array(
		'day' => $d,
		'class' => 'otherMonth',
		'date' => '',
	);
}

$eventCount = count($events);

$PageVariables['PageTitle'] = 'Group :: ' . $groupData['name'] . ' :: Events';
$PageVariables['CalendarMonth'] = $month;
$PageVariables['CalendarYear'] = $year;
$PageVariables['CalendarMonthName'] = $monthName;
$PageVariables['CalendarDays'] = $calendarDays;
$PageVariables['Events'] = $events;
$PageVariables['EventCount'] = $eventCount;
$PageVariables['PrevMonth'] = $prevMonth;
$PageVariables['PrevYear'] = $prevYear;
$PageVariables['NextMonth'] = $nextMonth;
$PageVariables['NextYear'] = $nextYear;
$PageVariables['Today'] = $today;
$PageVariables['DaysWithEvents'] = $daysWithEvents;

echo $twig->render('group_events.html.twig', $PageVariables);
?>
