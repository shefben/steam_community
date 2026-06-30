<?php
// Admin User Comments - View/delete comments for a specific user

$PageVariables['PageTitle'] = 'User Comments';

$userID = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($userID <= 0) {
	header('Location: ' . $BasePath . '/admin/users');
	exit;
}

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 30;
$offset = ($page - 1) * $perPage;

$userData = UserInfoFromID($userID);
$friendData = UserFriendRegistry($userID);

// Get comments BY this user
$commentsByUser = array();
$totalByUser = 0;
try {
	$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM community_profile_comments WHERE UserID = :uid");
	$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
	$stmt->execute();
	$totalByUser = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];

	$stmt2 = $pdo->prepare("SELECT c.*, fr.nickname as ProfileName FROM community_profile_comments c LEFT JOIN community_profile cp ON c.ProfileID = cp.UniqueID LEFT JOIN friends_registry fr ON cp.friendRegistryID = fr.accountID WHERE c.UserID = :uid ORDER BY c.UniqueID DESC LIMIT :offset, :perpage");
	$stmt2->bindParam(':uid', $userID, PDO::PARAM_INT);
	$stmt2->bindParam(':offset', $offset, PDO::PARAM_INT);
	$stmt2->bindParam(':perpage', $perPage, PDO::PARAM_INT);
	$stmt2->execute();
	$commentsByUser = $stmt2->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Error fetching user comments: ' . $e->getMessage());
}

// Get comments ON this user's profile
$profileData = GetProfileData($userID);
$commentsOnProfile = array();
$totalOnProfile = 0;
if ($profileData) {
	try {
		$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM community_profile_comments WHERE ProfileID = :pid");
		$stmt->bindParam(':pid', $profileData['UniqueID'], PDO::PARAM_INT);
		$stmt->execute();
		$totalOnProfile = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];

		$stmt2 = $pdo->prepare("SELECT c.*, fr.nickname as AuthorName FROM community_profile_comments c LEFT JOIN friends_registry fr ON c.UserID = fr.accountID WHERE c.ProfileID = :pid ORDER BY c.UniqueID DESC LIMIT 30");
		$stmt2->bindParam(':pid', $profileData['UniqueID'], PDO::PARAM_INT);
		$stmt2->execute();
		$commentsOnProfile = $stmt2->fetchAll(PDO::FETCH_ASSOC);
	} catch (PDOException $e) {}
}

$totalPages = ceil($totalByUser / $perPage);
$PageVariables['EditUserID'] = $userID;
$PageVariables['UserName'] = $friendData ? $friendData['nickname'] : ($userData ? $userData['UniqueUserName'] : 'User #' . $userID);
$PageVariables['CommentsByUser'] = $commentsByUser;
$PageVariables['TotalByUser'] = $totalByUser;
$PageVariables['CommentsOnProfile'] = $commentsOnProfile;
$PageVariables['TotalOnProfile'] = $totalOnProfile;
$PageVariables['CurrentPage'] = $page;
$PageVariables['TotalPages'] = $totalPages;
$PageVariables['Paginator'] = buildPaginator($page, $totalPages, '/admin/user_comments?id=' . $userID);

echo $twig->render('admin/admin_user_comments.html.twig', $PageVariables);
?>
