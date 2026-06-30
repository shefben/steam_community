<?php
// Admin Group Moderation - Lock/Close groups

$PageVariables['PageTitle'] = 'Group Moderation';

$groupID = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($groupID <= 0) {
	header('Location: ' . $BasePath . '/admin/groups');
	exit;
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$modAction = isset($_POST['mod_action']) ? $_POST['mod_action'] : '';
	$reason = isset($_POST['reason']) ? trim($_POST['reason']) : '';

	try {
		switch ($modAction) {
			case 'lock':
				$stmt = $pdo->prepare("UPDATE friends_groups SET is_locked = 1 WHERE UniqueID = :gid");
				$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
				$stmt->execute();
				logAdminAction($_SESSION['my_userid'], 'group_lock', 'group', $groupID, 'Locked group');
				break;
			case 'unlock':
				$stmt = $pdo->prepare("UPDATE friends_groups SET is_locked = 0 WHERE UniqueID = :gid");
				$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
				$stmt->execute();
				logAdminAction($_SESSION['my_userid'], 'group_unlock', 'group', $groupID, 'Unlocked group');
				break;
			case 'close':
				$stmt = $pdo->prepare("UPDATE friends_groups SET is_closed = 1, closed_reason = :reason WHERE UniqueID = :gid");
				$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
				$stmt->bindParam(':reason', $reason, PDO::PARAM_STR);
				$stmt->execute();
				logAdminAction($_SESSION['my_userid'], 'group_close', 'group', $groupID, 'Closed group: ' . $reason);
				break;
			case 'reopen':
				$stmt = $pdo->prepare("UPDATE friends_groups SET is_closed = 0, closed_reason = NULL WHERE UniqueID = :gid");
				$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
				$stmt->execute();
				logAdminAction($_SESSION['my_userid'], 'group_reopen', 'group', $groupID, 'Reopened group');
				break;
		}
	} catch (PDOException $e) {
		error_log('Error in group moderation: ' . $e->getMessage());
	}

	header('Location: ' . $BasePath . '/admin/group_moderation?id=' . $groupID);
	exit;
}

// Get group data
try {
	$stmt = $pdo->prepare("SELECT * FROM friends_groups WHERE UniqueID = :gid");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$groupData = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Error fetching group: ' . $e->getMessage());
	$groupData = null;
}

if (!$groupData) {
	header('Location: ' . $BasePath . '/admin/groups');
	exit;
}

$PageVariables['EditGroupID'] = $groupID;
$PageVariables['GroupData'] = $groupData;
$PageVariables['GroupName'] = $groupData['name'];
$PageVariables['IsLocked'] = isset($groupData['is_locked']) ? (int)$groupData['is_locked'] : 0;
$PageVariables['IsClosed'] = isset($groupData['is_closed']) ? (int)$groupData['is_closed'] : 0;
$PageVariables['ClosedReason'] = isset($groupData['closed_reason']) ? $groupData['closed_reason'] : '';

echo $twig->render('admin/group_moderation.html.twig', $PageVariables);
?>
