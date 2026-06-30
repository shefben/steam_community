<?php
// Admin User Statistics

$PageVariables['PageTitle'] = 'User Statistics';

$userID = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($userID <= 0) {
	header('Location: ' . $BasePath . '/admin/users');
	exit;
}

$userData = UserInfoFromID($userID);
$friendData = UserFriendRegistry($userID);
$profileData = GetProfileData($userID);

if (!$userData) {
	header('Location: ' . $BasePath . '/admin/users?error=notfound');
	exit;
}

$stats = array();

// Comment count (by user)
try {
	$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM community_profile_comments WHERE UserID = :uid");
	$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
	$stmt->execute();
	$stats['CommentsMade'] = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
} catch (PDOException $e) { $stats['CommentsMade'] = 0; }

// Comments received
if ($profileData) {
	try {
		$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM community_profile_comments WHERE ProfileID = :pid");
		$stmt->bindParam(':pid', $profileData['UniqueID'], PDO::PARAM_INT);
		$stmt->execute();
		$stats['CommentsReceived'] = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
	} catch (PDOException $e) { $stats['CommentsReceived'] = 0; }
} else {
	$stats['CommentsReceived'] = 0;
}

// Friends count
try {
	$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM friends_friendslist WHERE friendRegistryID = :uid AND relationship = 3");
	$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
	$stmt->execute();
	$stats['FriendCount'] = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
} catch (PDOException $e) { $stats['FriendCount'] = 0; }

// Group memberships
try {
	$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM friends_group_members WHERE friendRegistryID = :uid AND (relation = 1 OR relation = 3)");
	$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
	$stmt->execute();
	$stats['GroupCount'] = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
} catch (PDOException $e) { $stats['GroupCount'] = 0; }

// Play sessions
try {
	$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM friends_play_history WHERE friendRegistryID = :uid");
	$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
	$stmt->execute();
	$stats['PlaySessions'] = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
} catch (PDOException $e) { $stats['PlaySessions'] = 0; }

// Recent play history
$playHistory = array();
try {
	$stmt = $pdo->prepare("SELECT ph.*, sa.Name as GameName FROM friends_play_history ph LEFT JOIN steamapplications sa ON ph.appID = sa.AppID WHERE ph.friendRegistryID = :uid ORDER BY ph.start_datetime DESC LIMIT 10");
	$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
	$stmt->execute();
	$playHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Account age
$accountAge = 'Unknown';
if (isset($userData['AccountCreationTime']) && $userData['AccountCreationTime'] !== '') {
	$created = DateTime::createFromFormat('m/d/Y H:i:s', $userData['AccountCreationTime']);
	if ($created) {
		$diff = $created->diff(new DateTime());
		$accountAge = $diff->y . ' years, ' . $diff->m . ' months';
	}
}

$stats['AccountAge'] = $accountAge;

// Groups list
$userGroups = array();
try {
	$stmt = $pdo->prepare("SELECT gm.relation, g.name, g.UniqueID, g.url FROM friends_group_members gm INNER JOIN friends_groups g ON gm.GroupID = g.UniqueID WHERE gm.friendRegistryID = :uid AND (gm.relation = 1 OR gm.relation = 3) ORDER BY g.name");
	$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
	$stmt->execute();
	$userGroups = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

$PageVariables['EditUserID'] = $userID;
$PageVariables['UserData'] = $userData;
$PageVariables['FriendData'] = $friendData;
$PageVariables['UserName'] = $friendData ? $friendData['nickname'] : $userData['UniqueUserName'];
$PageVariables['Stats'] = $stats;
$PageVariables['PlayHistory'] = $playHistory;
$PageVariables['UserGroups'] = $userGroups;
$PageVariables['EditSteamID64'] = accountIdToSteamID64($userID);

echo $twig->render('admin/admin_user_stats.html.twig', $PageVariables);
?>
