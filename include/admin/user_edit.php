<?php
// Admin User Edit

require_once($RootPath . '/include/countries.php');

$PageVariables['PageTitle'] = 'Edit User';

$userID = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($userID <= 0) {
	header('Location: ' . $BasePath . '/admin/users');
	exit;
}

// Handle POST update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_profile'])) {
	$updateData = array();

	$fields = array('real_name', 'headLine', 'summary', 'profile_url', 'country', 'state', 'city',
		'website_title1', 'website_url1', 'website_title2', 'website_url2', 'website_title3', 'website_url3',
		'profile_visibility', 'comment_permissions');

	foreach ($fields as $field) {
		if (isset($_POST[$field])) {
			$updateData[$field] = $_POST[$field];
		}
	}

	// Update nickname in friends_registry
	if (isset($_POST['nickname']) && $_POST['nickname'] !== '') {
		try {
			$stmt = $pdo->prepare("UPDATE friends_registry SET nickname = :nick WHERE accountID = :uid");
			$stmt->bindParam(':nick', $_POST['nickname'], PDO::PARAM_STR);
			$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
			$stmt->execute();
		} catch (PDOException $e) {
			error_log('Error updating nickname: ' . $e->getMessage());
		}
	}

	if (!empty($updateData)) {
		updateProfile($userID, $updateData);
		logAdminAction($_SESSION['my_userid'], 'user_edit', 'user', $userID, 'Updated profile fields: ' . implode(', ', array_keys($updateData)));
	}

	header('Location: ' . $BasePath . '/admin/user_edit?id=' . $userID . '&saved=1');
	exit;
}

// Fetch user data
$userData = UserInfoFromID($userID);
$profileData = GetProfileData($userID);
$friendData = UserFriendRegistry($userID);

if (!$userData) {
	header('Location: ' . $BasePath . '/admin/users?error=notfound');
	exit;
}

$avatarPath = '';
if ($profileData && !empty($profileData['avatarID'])) {
	$avatarPath = substr($profileData['avatarID'], 0, 2) . '/' . $profileData['avatarID'];
} else {
	$avatarPath = substr($default_avatar, 0, 2) . '/' . $default_avatar;
}

$PageVariables['UserData'] = $userData;
$PageVariables['ProfileData'] = $profileData;
$PageVariables['FriendData'] = $friendData;
$PageVariables['EditUserID'] = $userID;
$PageVariables['EditSteamID64'] = accountIdToSteamID64($userID);
$PageVariables['AvatarPath'] = $avatarPath;
$PageVariables['Saved'] = isset($_GET['saved']);
$PageVariables['Countries'] = $country_code;

echo $twig->render('admin/admin_user_edit.html.twig', $PageVariables);
?>
