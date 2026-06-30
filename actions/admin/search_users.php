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
	echo json_encode(array('users' => array()));
	exit;
}

$searchParam = '%' . $query . '%';
$users = array();

try {
	$stmt = $pdo->prepare("SELECT u.UniqueID, u.UniqueUserName, u.Email, u.IsBanned, fr.nickname FROM userregistry u LEFT JOIN friends_registry fr ON u.UniqueID = fr.accountID WHERE u.UniqueUserName LIKE :q1 OR fr.nickname LIKE :q2 OR u.Email LIKE :q3 ORDER BY u.UniqueID ASC LIMIT 20");
	$stmt->bindParam(':q1', $searchParam, PDO::PARAM_STR);
	$stmt->bindParam(':q2', $searchParam, PDO::PARAM_STR);
	$stmt->bindParam(':q3', $searchParam, PDO::PARAM_STR);
	$stmt->execute();
	$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Admin user search error: ' . $e->getMessage());
}

echo json_encode(array('users' => $users));
?>
