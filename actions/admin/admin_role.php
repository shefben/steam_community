<?php
require_once(dirname(__DIR__, 2) . '/include/global.php');
require_once($RootPath . '/include/admin/admin_auth.php');
require_once($RootPath . '/include/admin/admin_functions.php');

header('Content-Type: application/json');

if (!isSuperAdmin()) {
	echo json_encode(array('success' => false, 'message' => 'Super Admin access required'));
	exit;
}

$userID = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
$role = isset($_POST['role']) ? (int)$_POST['role'] : 0;

if ($userID <= 0 || $role < 1 || $role > 3) {
	echo json_encode(array('success' => false, 'message' => 'Invalid parameters'));
	exit;
}

// Cannot change own role via AJAX
if ($userID == $_SESSION['my_userid']) {
	echo json_encode(array('success' => false, 'message' => 'Cannot change your own role via this endpoint'));
	exit;
}

try {
	$stmt = $pdo->prepare("UPDATE community_administrators SET Role = :role WHERE UserID = :uid");
	$stmt->bindParam(':role', $role, PDO::PARAM_INT);
	$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
	$stmt->execute();

	$roleName = '';
	switch ($role) {
		case 1: $roleName = 'Super Admin'; break;
		case 2: $roleName = 'Admin'; break;
		case 3: $roleName = 'Moderator'; break;
	}

	logAdminAction($_SESSION['my_userid'], 'admin_role_change', 'user', $userID, 'Changed role to ' . $roleName);
	echo json_encode(array('success' => true, 'message' => 'Role updated to ' . $roleName));
} catch (PDOException $e) {
	echo json_encode(array('success' => false, 'message' => 'Database error.'));
}
?>
