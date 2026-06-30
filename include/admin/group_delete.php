<?php
// Admin Group Delete - SuperAdmin only

requireSuperAdmin();
$PageVariables['PageTitle'] = 'Delete Group';

$groupID = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($groupID <= 0) {
	header('Location: ' . $BasePath . '/admin/groups');
	exit;
}

// Handle confirmed deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
	try {
		// Delete group members
		$stmt = $pdo->prepare("DELETE FROM friends_group_members WHERE GroupID = :gid");
		$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
		$stmt->execute();

		// Delete group comments
		$stmt = $pdo->prepare("DELETE FROM community_group_comments WHERE GroupID = :gid");
		$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
		$stmt->execute();

		// Delete group announcements
		$stmt = $pdo->prepare("DELETE FROM community_group_announcements WHERE GroupID = :gid");
		$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
		$stmt->execute();

		// Delete group events
		$stmt = $pdo->prepare("DELETE FROM community_group_events WHERE GroupID = :gid");
		$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
		$stmt->execute();

		// Delete the group itself
		$stmt = $pdo->prepare("DELETE FROM friends_groups WHERE UniqueID = :gid");
		$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
		$stmt->execute();

		logAdminAction($_SESSION['my_userid'], 'group_delete', 'group', $groupID, 'Deleted group and all related data');
		header('Location: ' . $BasePath . '/admin/groups?deleted=1');
		exit;
	} catch (PDOException $e) {
		error_log('Error deleting group: ' . $e->getMessage());
		$PageVariables['Error'] = 'Failed to delete group: ' . $e->getMessage();
	}
}

// Fetch group data
try {
	$stmt = $pdo->prepare("SELECT * FROM friends_groups WHERE UniqueID = :gid");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$groupData = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	$groupData = null;
}

if (!$groupData) {
	header('Location: ' . $BasePath . '/admin/groups');
	exit;
}

$PageVariables['GroupData'] = $groupData;
$PageVariables['GroupID'] = $groupID;

echo $twig->render('admin/admin_group_delete.html.twig', $PageVariables);
?>
