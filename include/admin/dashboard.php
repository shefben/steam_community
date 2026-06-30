<?php
// Admin Dashboard

$PageVariables['PageTitle'] = 'Admin Dashboard';

// Stats
$totalUsers = getTableRowCount('userregistry');
$totalGroups = getTableRowCount('friends_groups');
$totalComments = getTableRowCount('community_profile_comments');
$onlineUsers = 0;

try {
	$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM friends_registry WHERE status > 0");
	$onlineUsers = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
} catch (PDOException $e) {}

$totalAnnouncements = 0;
try {
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_group_announcements'");
	if ($stmt->rowCount() > 0) {
		$totalAnnouncements = getTableRowCount('community_group_announcements');
	}
} catch (PDOException $e) {}

$totalEvents = 0;
try {
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_group_events'");
	if ($stmt->rowCount() > 0) {
		$totalEvents = getTableRowCount('community_group_events');
	}
} catch (PDOException $e) {}

$totalBanned = 0;
try {
	$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM userregistry WHERE IsBanned = 1");
	$totalBanned = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
} catch (PDOException $e) {}

$PageVariables['Stats'] = array(
	'TotalUsers' => $totalUsers,
	'OnlineUsers' => $onlineUsers,
	'TotalGroups' => $totalGroups,
	'TotalComments' => $totalComments,
	'TotalAnnouncements' => $totalAnnouncements,
	'TotalEvents' => $totalEvents,
	'TotalBanned' => $totalBanned
);

// Recent admin actions
$PageVariables['RecentActions'] = getRecentAdminActions(15);

// Dashboard widgets
$PageVariables['Widgets'] = getDashboardWidgets();

// System health
$phpVersion = phpversion();
$dbStatus = !$DatabaseFailed;

$avatarDiskUsage = 0;
$avatarDir = $RootPath . '/assets/ugc/avatars/';
if (is_dir($avatarDir)) {
	$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($avatarDir));
	foreach ($iterator as $file) {
		if ($file->isFile()) {
			$avatarDiskUsage += $file->getSize();
		}
	}
}

$PageVariables['Health'] = array(
	'PHPVersion' => $phpVersion,
	'DBStatus' => $dbStatus,
	'AvatarDiskUsage' => formatBytes($avatarDiskUsage),
	'DBHost' => $host,
	'DBName' => $dbname
);

echo $twig->render('admin/admin_dashboard.html.twig', $PageVariables);
?>
