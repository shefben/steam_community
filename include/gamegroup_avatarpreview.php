<?php
// Game Group Avatar Preview/Select.
// Renders a profile preview using the candidate avatar so the user can
// confirm before applying it. POST sets the avatar and redirects with a
// saved=1 marker so the success notice appears once.

$idx = isset($_GET['idx']) ? (int)$_GET['idx'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $IsLoggedIn && isset($_POST['set_avatar'])) {
	$hash = isset($_POST['avatar_hash']) ? trim($_POST['avatar_hash']) : '';
	if ($hash !== '' && preg_match('/^[a-f0-9]{40}$/i', $hash)) {
		// Confirm the hash actually belongs to this game group's avatar set
		// before applying it (don't trust the hidden field on its own).
		try {
			$stmtCheck = $pdo->prepare("SELECT 1 FROM community_game_group_avatars WHERE GroupID = :gid AND AvatarHash = :hash LIMIT 1");
			$stmtCheck->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmtCheck->bindParam(':hash', $hash, PDO::PARAM_STR);
			$stmtCheck->execute();
			if ($stmtCheck->fetch()) {
				$stmt = $pdo->prepare("UPDATE community_profile SET avatarID = :hash WHERE friendRegistryID = :uid");
				$stmt->bindParam(':hash', $hash, PDO::PARAM_STR);
				$stmt->bindParam(':uid', $_SESSION['my_userid'], PDO::PARAM_INT);
				$stmt->execute();
			}
		} catch (PDOException $e) {
			error_log('Error setting avatar: ' . $e->getMessage());
		}
	}
	header('Location: ' . $BasePath . '/games/' . urlencode($groupUrlSlug) . '/Avatar/Preview/' . $idx . '?saved=1');
	exit;
}

$avatars = array();
try {
	$stmt = $pdo->prepare("SELECT * FROM community_game_group_avatars WHERE GroupID = :gid ORDER BY SortOrder ASC, UniqueID ASC");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$avatars = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Error fetching game avatars: ' . $e->getMessage());
}

$selectedAvatar = isset($avatars[$idx]) ? $avatars[$idx] : null;

// Pull the viewer's profile info so the preview shows their actual nickname,
// real name, headline, summary, and country next to the new avatar.
$myNickname = '';
$myRealName = '';
$myHeadline = '';
$mySummary = '';
$myCountry = '';
if ($IsLoggedIn) {
	$myID = $_SESSION['my_userid'];
	$friendRegistry = UserFriendRegistry($myID);
	if ($friendRegistry && isset($friendRegistry['nickname'])) {
		$myNickname = $friendRegistry['nickname'];
	}
	$myProfile = GetProfileData($myID);
	if ($myProfile) {
		$myRealName = isset($myProfile['real_name']) ? $myProfile['real_name'] : '';
		$myHeadline = isset($myProfile['headLine']) ? $myProfile['headLine'] : '';
		$mySummary = isset($myProfile['summary']) ? $myProfile['summary'] : '';
		if (isset($myProfile['country']) && $myProfile['country'] !== '') {
			$myCountry = $myProfile['country'];
		}
	}
	if ($myNickname === '' && isset($_SESSION['nickname'])) {
		$myNickname = $_SESSION['nickname'];
	}
	if ($myNickname === '' && isset($_SESSION['my_username'])) {
		$myNickname = $_SESSION['my_username'];
	}
}

$PageVariables['PageTitle'] = $groupData['name'] . ' :: Avatar Preview';
$PageVariables['SelectedAvatar'] = $selectedAvatar;
$PageVariables['AvatarIndex'] = $idx;
$PageVariables['TotalAvatars'] = count($avatars);
$PageVariables['AvatarSaved'] = isset($_GET['saved']) && $_GET['saved'] == '1';
$PageVariables['MyNickname'] = $myNickname;
$PageVariables['MyRealName'] = $myRealName;
$PageVariables['MyHeadline'] = $myHeadline;
$PageVariables['MySummary'] = $mySummary;
$PageVariables['MyCountry'] = $myCountry;

echo $twig->render('gamegroup_avatarpreview.html.twig', $PageVariables);
?>
