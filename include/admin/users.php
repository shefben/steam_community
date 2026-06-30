<?php
// Admin User Management

$PageVariables['PageTitle'] = 'User Management';

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 25;
$offset = ($page - 1) * $perPage;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$users = array();
$totalUsers = 0;

try {
	if ($search !== '') {
		// Search mode
		$searchParam = '%' . $search . '%';
		$countStmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM userregistry u LEFT JOIN friends_registry fr ON u.UniqueID = fr.accountID WHERE u.UniqueUserName LIKE :search OR fr.nickname LIKE :search2 OR u.Email LIKE :search3");
		$countStmt->bindParam(':search', $searchParam, PDO::PARAM_STR);
		$countStmt->bindParam(':search2', $searchParam, PDO::PARAM_STR);
		$countStmt->bindParam(':search3', $searchParam, PDO::PARAM_STR);
		$countStmt->execute();
		$totalUsers = $countStmt->fetch(PDO::FETCH_ASSOC)['cnt'];

		$stmt = $pdo->prepare("SELECT u.UniqueID, u.UniqueUserName, u.Email, u.IsBanned, u.AccountCreationTime, fr.nickname, fr.status, fr.last_login, cp.avatarID FROM userregistry u LEFT JOIN friends_registry fr ON u.UniqueID = fr.accountID LEFT JOIN community_profile cp ON u.UniqueID = cp.friendRegistryID WHERE u.UniqueUserName LIKE :search OR fr.nickname LIKE :search2 OR u.Email LIKE :search3 ORDER BY u.UniqueID ASC LIMIT :offset, :perpage");
		$stmt->bindParam(':search', $searchParam, PDO::PARAM_STR);
		$stmt->bindParam(':search2', $searchParam, PDO::PARAM_STR);
		$stmt->bindParam(':search3', $searchParam, PDO::PARAM_STR);
		$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
		$stmt->bindParam(':perpage', $perPage, PDO::PARAM_INT);
		$stmt->execute();
	} else {
		$totalUsers = getTableRowCount('userregistry');

		$stmt = $pdo->prepare("SELECT u.UniqueID, u.UniqueUserName, u.Email, u.IsBanned, u.AccountCreationTime, fr.nickname, fr.status, fr.last_login, cp.avatarID FROM userregistry u LEFT JOIN friends_registry fr ON u.UniqueID = fr.accountID LEFT JOIN community_profile cp ON u.UniqueID = cp.friendRegistryID ORDER BY u.UniqueID ASC LIMIT :offset, :perpage");
		$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
		$stmt->bindParam(':perpage', $perPage, PDO::PARAM_INT);
		$stmt->execute();
	}

	$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

	// Process avatar paths
	foreach ($users as &$user) {
		if (!empty($user['avatarID'])) {
			$user['AvatarPath'] = substr($user['avatarID'], 0, 2) . '/' . $user['avatarID'];
		} else {
			$user['AvatarPath'] = substr($default_avatar, 0, 2) . '/' . $default_avatar;
		}
		$user['SteamID64'] = accountIdToSteamID64($user['UniqueID']);
	}
	unset($user);

} catch (PDOException $e) {
	error_log('Error fetching users: ' . $e->getMessage());
}

$totalPages = ceil($totalUsers / $perPage);
$PageVariables['Users'] = $users;
$PageVariables['TotalUsers'] = $totalUsers;
$PageVariables['CurrentPage'] = $page;
$PageVariables['TotalPages'] = $totalPages;
$PageVariables['SearchQuery'] = $search;
$PageVariables['Paginator'] = buildPaginator($page, $totalPages, '/admin/users?search=' . urlencode($search));

echo $twig->render('admin/admin_users.html.twig', $PageVariables);
?>
