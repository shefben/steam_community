<?php
require_once(dirname(__DIR__, 2) . '/include/global.php');
require_once($RootPath . '/include/admin/admin_auth.php');
require_once($RootPath . '/include/admin/admin_functions.php');

header('Content-Type: application/json');

if (!isAdmin()) {
	echo json_encode(array('success' => false, 'message' => 'Access denied'));
	exit;
}

$userIDs = isset($_POST['user_ids']) ? $_POST['user_ids'] : '';
$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($userIDs === '' || !in_array($action, array('ban', 'unban'))) {
	echo json_encode(array('success' => false, 'message' => 'Invalid parameters'));
	exit;
}

$ids = array_map('intval', explode(',', $userIDs));
$ids = array_filter($ids, function($id) { return $id > 0; });

if (empty($ids)) {
	echo json_encode(array('success' => false, 'message' => 'No valid user IDs'));
	exit;
}

$banValue = ($action === 'ban') ? 1 : 0;
$count = 0;

try {
	$placeholders = implode(',', array_fill(0, count($ids), '?'));
	$stmt = $pdo->prepare("UPDATE userregistry SET IsBanned = ? WHERE UniqueID IN ($placeholders)");
	$params = array_merge(array($banValue), $ids);
	$stmt->execute($params);
	$count = $stmt->rowCount();

	logAdminAction($_SESSION['my_userid'], 'bulk_' . $action, 'user', implode(',', $ids), "Bulk {$action}: $count users affected");
	echo json_encode(array('success' => true, 'message' => ucfirst($action) . 'ned ' . $count . ' user(s).'));
} catch (PDOException $e) {
	echo json_encode(array('success' => false, 'message' => 'Database error.'));
}
?>
