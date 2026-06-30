<?php
require_once(dirname(__DIR__, 2) . '/include/global.php');
require_once($RootPath . '/include/admin/admin_auth.php');
require_once($RootPath . '/include/admin/admin_functions.php');

header('Content-Type: application/json');

if (!isAdmin()) {
	echo json_encode(array('success' => false, 'message' => 'Access denied'));
	exit;
}

$commentID = isset($_POST['comment_id']) ? (int)$_POST['comment_id'] : 0;
$type = isset($_POST['type']) ? $_POST['type'] : 'profile';

if ($commentID <= 0) {
	echo json_encode(array('success' => false, 'message' => 'Invalid comment ID'));
	exit;
}

try {
	if ($type === 'group') {
		$stmt = $pdo->prepare("DELETE FROM community_group_comments WHERE UniqueID = :cid");
	} else {
		$stmt = $pdo->prepare("DELETE FROM community_profile_comments WHERE UniqueID = :cid");
	}
	$stmt->bindParam(':cid', $commentID, PDO::PARAM_INT);
	$stmt->execute();

	logAdminAction($_SESSION['my_userid'], 'comment_delete', 'comment', $commentID, 'Deleted ' . $type . ' comment');
	echo json_encode(array('success' => true, 'message' => 'Comment deleted.'));
} catch (PDOException $e) {
	echo json_encode(array('success' => false, 'message' => 'Database error.'));
}
?>
