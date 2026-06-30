<?php
// Admin Scheduled Maintenance Mode

$PageVariables['PageTitle'] = 'Maintenance Scheduler';

// Auto-create scheduled maintenance table
try {
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_maintenance_schedule'");
	if ($stmt->rowCount() == 0) {
		$pdo->exec("
CREATE TABLE `community_maintenance_schedule` (
  `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
  `StartDateTime` datetime NOT NULL,
  `EndDateTime` datetime DEFAULT NULL,
  `Reason` text DEFAULT NULL,
  `ShowCountdown` tinyint(1) NOT NULL DEFAULT 1,
  `IsActive` tinyint(1) NOT NULL DEFAULT 1,
  `CreatedBy` int(11) NOT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`UniqueID`),
  KEY `idx_start` (`StartDateTime`),
  KEY `idx_active` (`IsActive`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");
	}
} catch (PDOException $e) {
	error_log('Cannot create community_maintenance_schedule table: ' . $e->getMessage());
}

// Handle POST: create scheduled maintenance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['schedule_maintenance'])) {
	$startDate = isset($_POST['start_date']) ? trim($_POST['start_date']) : '';
	$startTime = isset($_POST['start_time']) ? trim($_POST['start_time']) : '00:00';
	$endDate = isset($_POST['end_date']) ? trim($_POST['end_date']) : '';
	$endTime = isset($_POST['end_time']) ? trim($_POST['end_time']) : '00:00';
	$reason = isset($_POST['reason']) ? trim($_POST['reason']) : '';
	$showCountdown = isset($_POST['show_countdown']) ? 1 : 0;

	if ($startDate !== '') {
		$startDateTime = $startDate . ' ' . $startTime . ':00';
		$endDateTime = $endDate !== '' ? $endDate . ' ' . $endTime . ':00' : null;

		try {
			$stmt = $pdo->prepare("INSERT INTO community_maintenance_schedule (StartDateTime, EndDateTime, Reason, ShowCountdown, CreatedBy) VALUES (:start, :end, :reason, :countdown, :uid)");
			$stmt->bindParam(':start', $startDateTime, PDO::PARAM_STR);
			$stmt->bindParam(':end', $endDateTime, PDO::PARAM_STR);
			$stmt->bindParam(':reason', $reason, PDO::PARAM_STR);
			$stmt->bindParam(':countdown', $showCountdown, PDO::PARAM_INT);
			$stmt->bindParam(':uid', $_SESSION['my_userid'], PDO::PARAM_INT);
			$stmt->execute();

			logAdminAction($_SESSION['my_userid'], 'maintenance_schedule', 'setting', null, 'Scheduled maintenance: ' . $startDateTime . ($endDateTime ? ' to ' . $endDateTime : ''));
			header('Location: ' . $BasePath . '/admin/maintenance_scheduler?saved=1');
			exit;
		} catch (PDOException $e) {
			error_log('Error scheduling maintenance: ' . $e->getMessage());
		}
	}
}

// Handle POST: cancel scheduled maintenance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_schedule'])) {
	$scheduleID = isset($_POST['schedule_id']) ? (int)$_POST['schedule_id'] : 0;
	if ($scheduleID > 0) {
		try {
			$stmt = $pdo->prepare("UPDATE community_maintenance_schedule SET IsActive = 0 WHERE UniqueID = :id");
			$stmt->bindParam(':id', $scheduleID, PDO::PARAM_INT);
			$stmt->execute();

			logAdminAction($_SESSION['my_userid'], 'maintenance_cancel', 'setting', $scheduleID, 'Cancelled scheduled maintenance');
			header('Location: ' . $BasePath . '/admin/maintenance_scheduler?cancelled=1');
			exit;
		} catch (PDOException $e) {
			error_log('Error cancelling schedule: ' . $e->getMessage());
		}
	}
}

// Handle POST: enable/disable maintenance now
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_maintenance'])) {
	$globalPhpPath = $RootPath . '/include/global.php';
	$currentMode = $MaintenanceMode;
	$newMode = !$currentMode;

	replace_assignment($globalPhpPath, 'MaintenanceMode', $newMode);
	setSetting('maintenance_mode', $newMode ? '1' : '0', $_SESSION['my_userid']);

	logAdminAction($_SESSION['my_userid'], 'maintenance_toggle', 'setting', null, ($newMode ? 'Enabled' : 'Disabled') . ' maintenance mode manually');
	header('Location: ' . $BasePath . '/admin/maintenance_scheduler?toggled=1');
	exit;
}

// Check and auto-enable/disable based on schedule
try {
	// Auto-enable: scheduled start has passed and maintenance not yet on
	$stmt = $pdo->query("SELECT * FROM community_maintenance_schedule WHERE IsActive = 1 AND StartDateTime <= NOW() AND (EndDateTime IS NULL OR EndDateTime > NOW()) ORDER BY StartDateTime ASC LIMIT 1");
	$activeSchedule = $stmt->fetch(PDO::FETCH_ASSOC);

	if ($activeSchedule && !$MaintenanceMode) {
		$globalPhpPath = $RootPath . '/include/global.php';
		replace_assignment($globalPhpPath, 'MaintenanceMode', true);
		setSetting('maintenance_mode', '1', null);
	}

	// Auto-disable: scheduled end has passed
	$stmt = $pdo->query("SELECT * FROM community_maintenance_schedule WHERE IsActive = 1 AND EndDateTime IS NOT NULL AND EndDateTime <= NOW() ORDER BY EndDateTime ASC");
	$expiredSchedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

	foreach ($expiredSchedules as $es) {
		$stmt2 = $pdo->prepare("UPDATE community_maintenance_schedule SET IsActive = 0 WHERE UniqueID = :id");
		$stmt2->bindParam(':id', $es['UniqueID'], PDO::PARAM_INT);
		$stmt2->execute();
	}

	// If no active schedule remains and maintenance was auto-enabled, disable it
	$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM community_maintenance_schedule WHERE IsActive = 1 AND StartDateTime <= NOW() AND (EndDateTime IS NULL OR EndDateTime > NOW())");
	$stillActive = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];

	if ($stillActive == 0 && count($expiredSchedules) > 0 && $MaintenanceMode) {
		$globalPhpPath = $RootPath . '/include/global.php';
		replace_assignment($globalPhpPath, 'MaintenanceMode', false);
		setSetting('maintenance_mode', '0', null);
	}
} catch (PDOException $e) {
	error_log('Error checking maintenance schedule: ' . $e->getMessage());
}

// Fetch upcoming and past schedules
$upcomingSchedules = array();
$pastSchedules = array();
try {
	$stmt = $pdo->query("SELECT ms.*, fr.nickname as CreatedByName FROM community_maintenance_schedule ms LEFT JOIN friends_registry fr ON ms.CreatedBy = fr.accountID WHERE ms.IsActive = 1 ORDER BY ms.StartDateTime ASC");
	$upcomingSchedules = $stmt->fetchAll(PDO::FETCH_ASSOC);

	$stmt = $pdo->query("SELECT ms.*, fr.nickname as CreatedByName FROM community_maintenance_schedule ms LEFT JOIN friends_registry fr ON ms.CreatedBy = fr.accountID WHERE ms.IsActive = 0 ORDER BY ms.StartDateTime DESC LIMIT 20");
	$pastSchedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Error fetching schedules: ' . $e->getMessage());
}

// Re-read current maintenance state
$currentMaintenance = false;
$content = file_get_contents($RootPath . '/include/global.php');
preg_match('/\$MaintenanceMode\s*=\s*([^;]+);/', $content, $m);
$currentMaintenance = isset($m[1]) ? (trim($m[1]) === 'true') : false;

$PageVariables['CurrentMaintenance'] = $currentMaintenance;
$PageVariables['UpcomingSchedules'] = $upcomingSchedules;
$PageVariables['PastSchedules'] = $pastSchedules;
$PageVariables['Saved'] = isset($_GET['saved']);
$PageVariables['Cancelled'] = isset($_GET['cancelled']);
$PageVariables['Toggled'] = isset($_GET['toggled']);

echo $twig->render('admin/admin_maintenance_scheduler.html.twig', $PageVariables);
?>
