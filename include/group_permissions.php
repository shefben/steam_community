<?php
// Group Permissions handler
// Included from group.php when action=permissions

if (!$isGroupAdmin) {
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/');
	exit;
}

require_once($RootPath . '/include/group_stuff.php');

$errors = array();
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	// Group status
	$groupStatus = isset($_POST['group_status']) ? $_POST['group_status'] : 'public';
	$isPublic = ($groupStatus === 'public') ? 1 : 0;

	// Permission values: 'all', 'officers', 'owner'
	$permFields = array(
		'perm_editprops', 'perm_makeofficer', 'perm_events', 'perm_announcements',
		'perm_potw', 'perm_invites', 'perm_kickmembers',
		'perm_chat_publicprivate', 'perm_chat_kick', 'perm_chat_ban', 'perm_chat_inviteguests',
		'perm_comments_add', 'perm_comments_delete'
	);

	$permValues = array();
	foreach ($permFields as $field) {
		$val = isset($_POST[$field]) ? $_POST[$field] : 'owner';
		if (!in_array($val, array('all', 'officers', 'owner'))) $val = 'owner';
		$permValues[$field] = $val;
	}

	try {
		// Build a simple JSON permissions string to store in the group
		$permJson = json_encode($permValues);

		$stmt = $pdo->prepare("UPDATE friends_groups SET is_public = :pub WHERE UniqueID = :gid");
		$stmt->bindParam(':pub', $isPublic, PDO::PARAM_INT);
		$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
		$stmt->execute();

		// Check if permissions column exists, add if not
		try {
			$stmt = $pdo->prepare("UPDATE friends_groups SET permissions = :perms WHERE UniqueID = :gid");
			$stmt->bindParam(':perms', $permJson, PDO::PARAM_STR);
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->execute();
		} catch (PDOException $e) {
			// Column might not exist, try to add it
			try {
				$pdo->exec("ALTER TABLE friends_groups ADD COLUMN permissions TEXT DEFAULT NULL");
				$stmt = $pdo->prepare("UPDATE friends_groups SET permissions = :perms WHERE UniqueID = :gid");
				$stmt->bindParam(':perms', $permJson, PDO::PARAM_STR);
				$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
				$stmt->execute();
			} catch (PDOException $e2) {
				error_log('Error adding permissions column: ' . $e2->getMessage());
			}
		}

		logGroupHistory($groupID, 19, $_SESSION['my_userid']);
		$success = true;

		// Reload data
		$stmt2 = $pdo->prepare("SELECT * FROM friends_groups WHERE UniqueID = :gid");
		$stmt2->bindParam(':gid', $groupID, PDO::PARAM_INT);
		$stmt2->execute();
		$groupData = $stmt2->fetch(PDO::FETCH_ASSOC);
		$PageVariables['GroupData'] = $groupData;
		$PageVariables['GroupIsPublic'] = $groupData['is_public'];
	} catch (PDOException $e) {
		error_log('Error saving permissions: ' . $e->getMessage());
		$errors[] = 'An error occurred while saving permissions.';
	}
}

// Load current permissions
$currentPerms = array();
if (isset($groupData['permissions']) && $groupData['permissions'] != '') {
	$currentPerms = json_decode($groupData['permissions'], true);
	if (!is_array($currentPerms)) $currentPerms = array();
}

// Defaults
$defaultPerms = array(
	'perm_editprops' => 'owner',
	'perm_makeofficer' => 'owner',
	'perm_events' => 'officers',
	'perm_announcements' => 'officers',
	'perm_potw' => 'officers',
	'perm_invites' => 'all',
	'perm_kickmembers' => 'owner',
	'perm_chat_publicprivate' => 'officers',
	'perm_chat_kick' => 'officers',
	'perm_chat_ban' => 'owner',
	'perm_chat_inviteguests' => 'all',
	'perm_comments_add' => 'all',
	'perm_comments_delete' => 'officers',
);

$permissions = array_merge($defaultPerms, $currentPerms);

$PageVariables['PageTitle'] = 'Permission Settings :: ' . $groupData['name'];
$PageVariables['Permissions'] = $permissions;
$PageVariables['Errors'] = $errors;
$PageVariables['Success'] = $success;
$PageVariables['ActiveTab'] = 'settings';

echo $twig->render('group_permissions.html.twig', $PageVariables);
?>
