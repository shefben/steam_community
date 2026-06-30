<?php
// Admin User Ban/Unban (form-based fallback)

$PageVariables['PageTitle'] = 'Ban/Unban User';

$userID = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($userID <= 0) {
	header('Location: ' . $BasePath . '/admin/users');
	exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$banAction = isset($_POST['action']) ? $_POST['action'] : '';

	try {
		if ($banAction === 'ban') {
			$stmt = $pdo->prepare("UPDATE userregistry SET IsBanned = 1 WHERE UniqueID = :uid");
			$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
			$stmt->execute();
			logAdminAction($_SESSION['my_userid'], 'user_ban', 'user', $userID, 'Banned user');
		} elseif ($banAction === 'unban') {
			$stmt = $pdo->prepare("UPDATE userregistry SET IsBanned = 0 WHERE UniqueID = :uid");
			$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
			$stmt->execute();
			logAdminAction($_SESSION['my_userid'], 'user_unban', 'user', $userID, 'Unbanned user');
		}
	} catch (PDOException $e) {
		error_log('Error banning/unbanning user: ' . $e->getMessage());
	}

	header('Location: ' . $BasePath . '/admin/user_edit?id=' . $userID);
	exit;
}

$userData = UserInfoFromID($userID);
if (!$userData) {
	header('Location: ' . $BasePath . '/admin/users');
	exit;
}

$PageVariables['EditUserID'] = $userID;
$PageVariables['UserData'] = $userData;

echo $twig->render('admin/admin_user_ban.html.twig', $PageVariables);
?>
