<?php
require_once(dirname(__DIR__, 2) . '/include/global.php');
require_once($RootPath . '/include/admin/admin_auth.php');

header('Content-Type: application/json');

if (!isAdmin()) {
	echo json_encode(array('error' => 'Access denied'));
	exit;
}

$query = isset($_GET['q']) ? trim($_GET['q']) : '';
if (strlen($query) < 2) {
	echo json_encode(array('groups' => array()));
	exit;
}

$searchParam = '%' . $query . '%';
$groups = array();

try {
	$stmt = $pdo->prepare("SELECT g.UniqueID, g.name, g.url, (SELECT COUNT(*) FROM friends_group_members gm WHERE gm.GroupID = g.UniqueID AND (gm.relation = 1 OR gm.relation = 3)) as member_count FROM friends_groups g WHERE g.name LIKE :q1 OR g.url LIKE :q2 ORDER BY g.UniqueID ASC LIMIT 20");
	$stmt->bindParam(':q1', $searchParam, PDO::PARAM_STR);
	$stmt->bindParam(':q2', $searchParam, PDO::PARAM_STR);
	$stmt->execute();
	$groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Admin group search error: ' . $e->getMessage());
}

echo json_encode(array('groups' => $groups));
?>
