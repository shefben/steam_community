<?php
require_once(__DIR__ . '/../include/global.php');

if (!$IsLoggedIn) {
	header('Location: ' . $BasePath . '/login.php');
	exit;
}

$myUserID = $_SESSION['my_userid'];
$groupID = isset($_POST['groupID']) ? intval($_POST['groupID']) : 0;
$inviteeSteamID = isset($_POST['invitee']) ? $_POST['invitee'] : '';

if ($groupID <= 0 || $inviteeSteamID == '') {
	header('Location: ' . $BasePath . '/error.php?error=0');
	exit;
}

// Convert invitee SteamID64 to account ID
$inviteeAccountID = steamID64ToAccountId($inviteeSteamID);

if ($inviteeAccountID <= 0) {
	header('Location: ' . $BasePath . '/error.php?error=0');
	exit;
}

try {
	// Verify the logged-in user is a member of this group
	$stmtCheck = $pdo->prepare("SELECT relation FROM friends_group_members WHERE friendRegistryID = :myID AND GroupID = :gid AND (relation = 3 OR relation = 1)");
	$stmtCheck->bindParam(':myID', $myUserID, PDO::PARAM_INT);
	$stmtCheck->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmtCheck->execute();

	if ($stmtCheck->rowCount() == 0) {
		header('Location: ' . $BasePath . '/error.php?error=0');
		exit;
	}

	// Check if the invitee is already a member or has a pending invite
	$stmtExists = $pdo->prepare("SELECT relation FROM friends_group_members WHERE friendRegistryID = :theirID AND GroupID = :gid");
	$stmtExists->bindParam(':theirID', $inviteeAccountID, PDO::PARAM_INT);
	$stmtExists->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmtExists->execute();

	if ($stmtExists->rowCount() > 0) {
		// Already a member or already invited — redirect back
		header('Location: ' . $BasePath . '/profiles/' . $inviteeSteamID);
		exit;
	}

	// Insert the invite (relation=2 means pending invite)
	$stmtInsert = $pdo->prepare("INSERT INTO friends_group_members (friendRegistryID, GroupID, relation, inviterfriendRegistryID) VALUES (:theirID, :gid, 2, :myID)");
	$stmtInsert->bindParam(':theirID', $inviteeAccountID, PDO::PARAM_INT);
	$stmtInsert->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmtInsert->bindParam(':myID', $myUserID, PDO::PARAM_INT);
	$stmtInsert->execute();

	header('Location: ' . $BasePath . '/profiles/' . $inviteeSteamID);
	exit;

} catch (PDOException $e) {
	error_log('Error sending group invite: ' . $e->getMessage());
	header('Location: ' . $BasePath . '/error.php?error=0');
	exit;
}
?>
