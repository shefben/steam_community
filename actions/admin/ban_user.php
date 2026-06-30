<?php
require_once(dirname(__DIR__, 2) . '/include/global.php');
require_once($RootPath . '/include/admin/admin_auth.php');
require_once($RootPath . '/include/admin/admin_functions.php');

header('Content-Type: application/json');

if (!isAdmin()) {
	echo json_encode(array('success' => false, 'message' => 'Access denied'));
	exit;
}

$userID = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($userID <= 0 || !in_array($action, array('ban', 'unban'))) {
	echo json_encode(array('success' => false, 'message' => 'Invalid parameters'));
	exit;
}

try {
	$banValue = ($action === 'ban') ? 1 : 0;
	$stmt = $pdo->prepare("UPDATE userregistry SET IsBanned = :ban WHERE UniqueID = :uid");
	$stmt->bindParam(':ban', $banValue, PDO::PARAM_INT);
	$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
	$stmt->execute();

	logAdminAction($_SESSION['my_userid'], 'user_' . $action, 'user', $userID, ucfirst($action) . 'ned user');
	echo json_encode(array('success' => true, 'message' => 'User ' . $action . 'ned successfully.'));
} catch (PDOException $e) {
	echo json_encode(array('success' => false, 'message' => 'Database error.'));
}
?>
