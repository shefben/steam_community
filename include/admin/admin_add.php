<?php
// Admin Add/Remove

requireSuperAdmin();
$PageVariables['PageTitle'] = 'Add Administrator';

// Handle remove
if (isset($_GET['remove'])) {
	$removeID = (int)$_GET['remove'];
	if ($removeID != $_SESSION['my_userid']) {
		try {
			$stmt = $pdo->prepare("DELETE FROM community_administrators WHERE UserID = :uid");
			$stmt->bindParam(':uid', $removeID, PDO::PARAM_INT);
			$stmt->execute();
			logAdminAction($_SESSION['my_userid'], 'admin_remove', 'user', $removeID, 'Removed admin privileges');
		} catch (PDOException $e) {
			error_log('Error removing admin: ' . $e->getMessage());
		}
	}
	header('Location: ' . $BasePath . '/admin/admins');
	exit;
}

// Handle add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
	$newAdminID = (int)$_POST['user_id'];
	$role = isset($_POST['role']) ? (int)$_POST['role'] : 3;

	// Validate role range
	if ($role < 1 || $role > 3) $role = 3;

	// Check user exists
	if (UserExists($newAdminID)) {
		try {
			$stmt = $pdo->prepare("INSERT INTO community_administrators (UserID, Role, AddedBy) VALUES (:uid, :role, :addedby) ON DUPLICATE KEY UPDATE Role = :role2, IsActive = 1");
			$stmt->bindParam(':uid', $newAdminID, PDO::PARAM_INT);
			$stmt->bindParam(':role', $role, PDO::PARAM_INT);
			$stmt->bindParam(':addedby', $_SESSION['my_userid'], PDO::PARAM_INT);
			$stmt->bindParam(':role2', $role, PDO::PARAM_INT);
			$stmt->execute();
			logAdminAction($_SESSION['my_userid'], 'admin_add', 'user', $newAdminID, 'Granted admin role: ' . getAdminRoleName($role));
		} catch (PDOException $e) {
			error_log('Error adding admin: ' . $e->getMessage());
		}
		header('Location: ' . $BasePath . '/admin/admins');
		exit;
	} else {
		$PageVariables['Error'] = 'User not found with that ID.';
	}
}

// Search for user to add
$searchResults = array();
if (isset($_GET['search']) && $_GET['search'] !== '') {
	$search = '%' . trim($_GET['search']) . '%';
	try {
		$stmt = $pdo->prepare("SELECT u.UniqueID, u.UniqueUserName, fr.nickname FROM userregistry u LEFT JOIN friends_registry fr ON u.UniqueID = fr.accountID WHERE u.UniqueUserName LIKE :search OR fr.nickname LIKE :search2 LIMIT 20");
		$stmt->bindParam(':search', $search, PDO::PARAM_STR);
		$stmt->bindParam(':search2', $search, PDO::PARAM_STR);
		$stmt->execute();
		$searchResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
	} catch (PDOException $e) {}
}

$PageVariables['SearchResults'] = $searchResults;
$PageVariables['SearchQuery'] = isset($_GET['search']) ? $_GET['search'] : '';

echo $twig->render('admin/admin_admin_add.html.twig', $PageVariables);
?>
