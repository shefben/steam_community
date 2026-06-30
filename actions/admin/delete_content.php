<?php
require_once(dirname(__DIR__, 2) . '/include/global.php');
require_once($RootPath . '/include/admin/admin_auth.php');
require_once($RootPath . '/include/admin/admin_functions.php');

header('Content-Type: application/json');

if (!isAdmin()) {
	echo json_encode(array('success' => false, 'message' => 'Access denied'));
	exit;
}

$contentID = isset($_POST['content_id']) ? (int)$_POST['content_id'] : 0;
$type = isset($_POST['type']) ? $_POST['type'] : '';

if ($contentID <= 0 || !in_array($type, array('announcement', 'event'))) {
	echo json_encode(array('success' => false, 'message' => 'Invalid parameters'));
	exit;
}

try {
	if ($type === 'announcement') {
		$stmt = $pdo->prepare("DELETE FROM community_group_announcements WHERE UniqueID = :cid");
	} else {
		$stmt = $pdo->prepare("DELETE FROM community_group_events WHERE UniqueID = :cid");
	}
	$stmt->bindParam(':cid', $contentID, PDO::PARAM_INT);
	$stmt->execute();

	logAdminAction($_SESSION['my_userid'], $type . '_delete', $type, $contentID, 'Deleted ' . $type);
	echo json_encode(array('success' => true, 'message' => ucfirst($type) . ' deleted.'));
} catch (PDOException $e) {
	echo json_encode(array('success' => false, 'message' => 'Database error.'));
}
?>
