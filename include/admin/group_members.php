<?php
// Admin Group Members

$PageVariables['PageTitle'] = 'Group Members';

$groupID = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($groupID <= 0) {
	header('Location: ' . $BasePath . '/admin/groups');
	exit;
}

// Handle role change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['member_id']) && isset($_POST['new_relation'])) {
	$memberID = (int)$_POST['member_id'];
	$newRelation = (int)$_POST['new_relation'];

	try {
		$stmt = $pdo->prepare("UPDATE friends_group_members SET relation = :rel WHERE GroupID = :gid AND friendRegistryID = :mid");
		$stmt->bindParam(':rel', $newRelation, PDO::PARAM_INT);
		$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
		$stmt->bindParam(':mid', $memberID, PDO::PARAM_INT);
		$stmt->execute();
		logAdminAction($_SESSION['my_userid'], 'group_member_role', 'group', $groupID, "Changed member $memberID relation to $newRelation");
	} catch (PDOException $e) {
		error_log('Error changing group member role: ' . $e->getMessage());
	}

	header('Location: ' . $BasePath . '/admin/group_members?id=' . $groupID);
	exit;
}

// Handle remove
if (isset($_GET['remove'])) {
	$removeID = (int)$_GET['remove'];
	try {
		$stmt = $pdo->prepare("DELETE FROM friends_group_members WHERE GroupID = :gid AND friendRegistryID = :mid");
		$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
		$stmt->bindParam(':mid', $removeID, PDO::PARAM_INT);
		$stmt->execute();
		logAdminAction($_SESSION['my_userid'], 'group_member_remove', 'group', $groupID, "Removed member $removeID");
	} catch (PDOException $e) {
		error_log('Error removing group member: ' . $e->getMessage());
	}
	header('Location: ' . $BasePath . '/admin/group_members?id=' . $groupID);
	exit;
}

// Fetch group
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

// Fetch members
$members = array();
try {
	$stmt = $pdo->prepare("SELECT gm.friendRegistryID, gm.relation, fr.nickname, fr.status, u.UniqueUserName FROM friends_group_members gm LEFT JOIN friends_registry fr ON gm.friendRegistryID = fr.accountID LEFT JOIN userregistry u ON gm.friendRegistryID = u.UniqueID WHERE gm.GroupID = :gid ORDER BY gm.relation ASC, fr.nickname ASC");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

	foreach ($members as &$m) {
		$m['SteamID64'] = accountIdToSteamID64($m['friendRegistryID']);
		switch ($m['relation']) {
			case 1: $m['RelationName'] = 'Admin'; break;
			case 2: $m['RelationName'] = 'Invited'; break;
			case 3: $m['RelationName'] = 'Member'; break;
			default: $m['RelationName'] = 'Unknown (' . $m['relation'] . ')'; break;
		}
	}
	unset($m);
} catch (PDOException $e) {
	error_log('Error fetching group members: ' . $e->getMessage());
}

$PageVariables['GroupData'] = $groupData;
$PageVariables['GroupID'] = $groupID;
$PageVariables['Members'] = $members;

echo $twig->render('admin/admin_group_members.html.twig', $PageVariables);
?>
