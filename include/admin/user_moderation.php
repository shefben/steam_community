<?php
// Admin User Moderation - Lock/Close profiles

$PageVariables['PageTitle'] = 'User Moderation';

$userID = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($userID <= 0) {
	header('Location: ' . $BasePath . '/admin/users');
	exit;
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$modAction = isset($_POST['mod_action']) ? $_POST['mod_action'] : '';
	$reason = isset($_POST['reason']) ? trim($_POST['reason']) : '';

	try {
		switch ($modAction) {
			case 'lock':
				$stmt = $pdo->prepare("UPDATE community_profile SET is_locked = 1 WHERE friendRegistryID = :uid");
				$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
				$stmt->execute();
				logAdminAction($_SESSION['my_userid'], 'user_lock', 'user', $userID, 'Locked user profile');
				break;
			case 'unlock':
				$stmt = $pdo->prepare("UPDATE community_profile SET is_locked = 0 WHERE friendRegistryID = :uid");
				$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
				$stmt->execute();
				logAdminAction($_SESSION['my_userid'], 'user_unlock', 'user', $userID, 'Unlocked user profile');
				break;
			case 'close':
				$stmt = $pdo->prepare("UPDATE community_profile SET is_closed = 1, closed_reason = :reason WHERE friendRegistryID = :uid");
				$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
				$stmt->bindParam(':reason', $reason, PDO::PARAM_STR);
				$stmt->execute();
				logAdminAction($_SESSION['my_userid'], 'user_close', 'user', $userID, 'Closed user profile: ' . $reason);
				break;
			case 'reopen':
				$stmt = $pdo->prepare("UPDATE community_profile SET is_closed = 0, closed_reason = NULL WHERE friendRegistryID = :uid");
				$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
				$stmt->execute();
				logAdminAction($_SESSION['my_userid'], 'user_reopen', 'user', $userID, 'Reopened user profile');
				break;
		}
	} catch (PDOException $e) {
		error_log('Error in user moderation: ' . $e->getMessage());
	}

	header('Location: ' . $BasePath . '/admin/user_moderation?id=' . $userID);
	exit;
}

// Get user data
$userData = UserInfoFromID($userID);
if (!$userData) {
	header('Location: ' . $BasePath . '/admin/users');
	exit;
}

$friendData = UserFriendRegistry($userID);
$profileData = GetProfileData($userID);

$PageVariables['EditUserID'] = $userID;
$PageVariables['UserData'] = $userData;
$PageVariables['FriendData'] = $friendData;
$PageVariables['ProfileData'] = $profileData;
$PageVariables['IsLocked'] = isset($profileData['is_locked']) ? (int)$profileData['is_locked'] : 0;
$PageVariables['IsClosed'] = isset($profileData['is_closed']) ? (int)$profileData['is_closed'] : 0;
$PageVariables['ClosedReason'] = isset($profileData['closed_reason']) ? $profileData['closed_reason'] : '';
$PageVariables['UserSteamID'] = accountIdToSteamID64($userID);

echo $twig->render('admin/user_moderation.html.twig', $PageVariables);
?>
