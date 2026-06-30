<?php
// Admin Group Management

$PageVariables['PageTitle'] = 'Group Management';

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 25;
$offset = ($page - 1) * $perPage;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$groups = array();
$totalGroups = 0;

try {
	if ($search !== '') {
		$searchParam = '%' . $search . '%';
		$countStmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM friends_groups WHERE name LIKE :search OR url LIKE :search2");
		$countStmt->bindParam(':search', $searchParam, PDO::PARAM_STR);
		$countStmt->bindParam(':search2', $searchParam, PDO::PARAM_STR);
		$countStmt->execute();
		$totalGroups = $countStmt->fetch(PDO::FETCH_ASSOC)['cnt'];

		$stmt = $pdo->prepare("SELECT g.*, (SELECT COUNT(*) FROM friends_group_members gm WHERE gm.GroupID = g.UniqueID AND (gm.relation = 1 OR gm.relation = 3)) as member_count FROM friends_groups g WHERE g.name LIKE :search OR g.url LIKE :search2 ORDER BY g.UniqueID ASC LIMIT :offset, :perpage");
		$stmt->bindParam(':search', $searchParam, PDO::PARAM_STR);
		$stmt->bindParam(':search2', $searchParam, PDO::PARAM_STR);
		$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
		$stmt->bindParam(':perpage', $perPage, PDO::PARAM_INT);
		$stmt->execute();
	} else {
		$totalGroups = getTableRowCount('friends_groups');

		$stmt = $pdo->prepare("SELECT g.*, (SELECT COUNT(*) FROM friends_group_members gm WHERE gm.GroupID = g.UniqueID AND (gm.relation = 1 OR gm.relation = 3)) as member_count FROM friends_groups g ORDER BY g.UniqueID ASC LIMIT :offset, :perpage");
		$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
		$stmt->bindParam(':perpage', $perPage, PDO::PARAM_INT);
		$stmt->execute();
	}

	$groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Error fetching groups: ' . $e->getMessage());
}

$totalPages = ceil($totalGroups / $perPage);
$PageVariables['Groups'] = $groups;
$PageVariables['TotalGroups'] = $totalGroups;
$PageVariables['CurrentPage'] = $page;
$PageVariables['TotalPages'] = $totalPages;
$PageVariables['SearchQuery'] = $search;
$PageVariables['Paginator'] = buildPaginator($page, $totalPages, '/admin/groups?search=' . urlencode($search));

echo $twig->render('admin/admin_groups.html.twig', $PageVariables);
?>
