<?php
// Admin authentication helper functions

function getAdminRole($userID = null) {
	global $pdo;

	if ($userID === null) {
		if (!isset($_SESSION['my_userid'])) return 0;
		$userID = $_SESSION['my_userid'];
	}

	try {
		$stmt = $pdo->prepare("SELECT Role FROM community_administrators WHERE UserID = :uid AND IsActive = 1");
		$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
		$stmt->execute();
		$result = $stmt->fetch(PDO::FETCH_ASSOC);
		return $result ? (int)$result['Role'] : 0;
	} catch (PDOException $e) {
		error_log('Error getting admin role: ' . $e->getMessage());
		return 0;
	}
}

function getAdminRoleName($role = null) {
	if ($role === null) {
		$role = getAdminRole();
	}

	switch ($role) {
		case 1: return 'Super Admin';
		case 2: return 'Admin';
		case 3: return 'Moderator';
		default: return 'None';
	}
}

function isAdmin($userID = null) {
	$role = getAdminRole($userID);
	return $role >= 1 && $role <= 3;
}

function isSuperAdmin($userID = null) {
	return getAdminRole($userID) === 1;
}

function isModerator($userID = null) {
	$role = getAdminRole($userID);
	return $role >= 1 && $role <= 3;
}

function requireAdmin() {
	if (!isAdmin()) {
		header('Location: ' . $BasePath . '/admin/');
		exit;
	}
}

function requireSuperAdmin() {
	if (!isSuperAdmin()) {
		header('Location: ' . $BasePath . '/admin/?error=insufficient_permissions');
		exit;
	}
}
?>
