<?php
// Admin Statistics

$PageVariables['PageTitle'] = 'Statistics';

$stats = array();

// Users
$stats['TotalUsers'] = getTableRowCount('userregistry');
$stats['TotalProfiles'] = getTableRowCount('community_profile');

try {
	$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM friends_registry WHERE status > 0");
	$stats['OnlineUsers'] = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
} catch (PDOException $e) { $stats['OnlineUsers'] = 0; }

try {
	$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM userregistry WHERE IsBanned = 1");
	$stats['BannedUsers'] = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
} catch (PDOException $e) { $stats['BannedUsers'] = 0; }

// Groups
$stats['TotalGroups'] = getTableRowCount('friends_groups');

try {
	$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM friends_group_members WHERE relation = 1 OR relation = 3");
	$stats['TotalGroupMembers'] = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
} catch (PDOException $e) { $stats['TotalGroupMembers'] = 0; }

// Content
$stats['TotalProfileComments'] = getTableRowCount('community_profile_comments');

try {
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_group_comments'");
	$stats['TotalGroupComments'] = $stmt->rowCount() > 0 ? getTableRowCount('community_group_comments') : 0;
} catch (PDOException $e) { $stats['TotalGroupComments'] = 0; }

try {
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_group_announcements'");
	$stats['TotalAnnouncements'] = $stmt->rowCount() > 0 ? getTableRowCount('community_group_announcements') : 0;
} catch (PDOException $e) { $stats['TotalAnnouncements'] = 0; }

try {
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_group_events'");
	$stats['TotalEvents'] = $stmt->rowCount() > 0 ? getTableRowCount('community_group_events') : 0;
} catch (PDOException $e) { $stats['TotalEvents'] = 0; }

// Friends
try {
	$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM friends_friendslist WHERE relationship = 3");
	$stats['TotalFriendships'] = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
} catch (PDOException $e) { $stats['TotalFriendships'] = 0; }

// Play history
try {
	$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM friends_play_history");
	$stats['TotalPlaySessions'] = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
} catch (PDOException $e) { $stats['TotalPlaySessions'] = 0; }

// Games
$stats['TotalGames'] = getTableRowCount('steamapplications');

// Admin stats
$stats['TotalAdmins'] = getTableRowCount('community_administrators');
$stats['TotalAuditLogs'] = getTableRowCount('community_admin_log');

// Recent user registrations (last 7 days)
$recentUsers = array();
try {
	$stmt = $pdo->query("SELECT u.UniqueID, u.UniqueUserName, u.AccountCreationTime, fr.nickname FROM userregistry u LEFT JOIN friends_registry fr ON u.UniqueID = fr.accountID ORDER BY u.UniqueID DESC LIMIT 10");
	$recentUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

$PageVariables['Stats'] = $stats;
$PageVariables['RecentUsers'] = $recentUsers;

echo $twig->render('admin/admin_statistics.html.twig', $PageVariables);
?>
