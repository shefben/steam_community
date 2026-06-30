<?php
// Admin Role Management

requireSuperAdmin();
$PageVariables['PageTitle'] = 'Manage Role';

$userID = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($userID <= 0 || $userID == $_SESSION['my_userid']) {
	header('Location: ' . $BasePath . '/admin/admins');
	exit;
}

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['role'])) {
	$newRole = (int)$_POST['role'];
	if ($newRole >= 1 && $newRole <= 3) {
		try {
			$stmt = $pdo->prepare("UPDATE community_administrators SET Role = :role WHERE UserID = :uid");
			$stmt->bindParam(':role', $newRole, PDO::PARAM_INT);
			$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
			$stmt->execute();
			logAdminAction($_SESSION['my_userid'], 'admin_role_change', 'user', $userID, 'Changed role to: ' . getAdminRoleName($newRole));
		} catch (PDOException $e) {
			error_log('Error changing admin role: ' . $e->getMessage());
		}
	}
	header('Location: ' . $BasePath . '/admin/admins');
	exit;
}

// Fetch current admin info
try {
	$stmt = $pdo->prepare("SELECT ca.*, fr.nickname, u.UniqueUserName FROM community_administrators ca LEFT JOIN friends_registry fr ON ca.UserID = fr.accountID LEFT JOIN userregistry u ON ca.UserID = u.UniqueID WHERE ca.UserID = :uid");
	$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
	$stmt->execute();
	$adminData = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	$adminData = null;
}

if (!$adminData) {
	header('Location: ' . $BasePath . '/admin/admins');
	exit;
}

$PageVariables['AdminData'] = $adminData;
$PageVariables['EditUserID'] = $userID;

echo $twig->render('admin/admin_roles.html.twig', $PageVariables);
?>
