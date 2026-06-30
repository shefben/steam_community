<?php
// Admin Audit Log Viewer

$PageVariables['PageTitle'] = 'Audit Log';

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 50;
$offset = ($page - 1) * $perPage;

$filterAdmin = isset($_GET['admin_id']) ? (int)$_GET['admin_id'] : 0;
$filterAction = isset($_GET['action_type']) ? trim($_GET['action_type']) : '';
$filterTarget = isset($_GET['target_type']) ? trim($_GET['target_type']) : '';
$filterDateFrom = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
$filterDateTo = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';

$logs = array();
$totalLogs = 0;

try {
	$where = array();
	$params = array();

	if ($filterAdmin > 0) {
		$where[] = "al.AdminUserID = :admin_id";
		$params[':admin_id'] = $filterAdmin;
	}
	if ($filterAction !== '') {
		$where[] = "al.ActionType LIKE :action_type";
		$params[':action_type'] = '%' . $filterAction . '%';
	}
	if ($filterTarget !== '') {
		$where[] = "al.TargetType = :target_type";
		$params[':target_type'] = $filterTarget;
	}
	if ($filterDateFrom !== '') {
		$where[] = "al.CreatedAt >= :date_from";
		$params[':date_from'] = $filterDateFrom . ' 00:00:00';
	}
	if ($filterDateTo !== '') {
		$where[] = "al.CreatedAt <= :date_to";
		$params[':date_to'] = $filterDateTo . ' 23:59:59';
	}

	$whereSQL = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

	$countSQL = "SELECT COUNT(*) as cnt FROM community_admin_log al $whereSQL";
	$countStmt = $pdo->prepare($countSQL);
	foreach ($params as $k => $v) $countStmt->bindValue($k, $v);
	$countStmt->execute();
	$totalLogs = $countStmt->fetch(PDO::FETCH_ASSOC)['cnt'];

	$sql = "SELECT al.*, fr.nickname as AdminName FROM community_admin_log al LEFT JOIN friends_registry fr ON al.AdminUserID = fr.accountID $whereSQL ORDER BY al.CreatedAt DESC LIMIT :offset, :perpage";
	$stmt = $pdo->prepare($sql);
	foreach ($params as $k => $v) $stmt->bindValue($k, $v);
	$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
	$stmt->bindParam(':perpage', $perPage, PDO::PARAM_INT);
	$stmt->execute();
	$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Error fetching audit log: ' . $e->getMessage());
}

// Get unique action types for filter dropdown
$actionTypes = array();
try {
	$stmt = $pdo->query("SELECT DISTINCT ActionType FROM community_admin_log ORDER BY ActionType");
	$actionTypes = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {}

// Get unique admins for filter dropdown
$adminList = array();
try {
	$stmt = $pdo->query("SELECT DISTINCT al.AdminUserID, fr.nickname FROM community_admin_log al LEFT JOIN friends_registry fr ON al.AdminUserID = fr.accountID ORDER BY fr.nickname");
	$adminList = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

$totalPages = ceil($totalLogs / $perPage);

$filterString = 'admin_id=' . $filterAdmin . '&action_type=' . urlencode($filterAction) . '&target_type=' . urlencode($filterTarget) . '&date_from=' . urlencode($filterDateFrom) . '&date_to=' . urlencode($filterDateTo);

$PageVariables['Logs'] = $logs;
$PageVariables['TotalLogs'] = $totalLogs;
$PageVariables['CurrentPage'] = $page;
$PageVariables['TotalPages'] = $totalPages;
$PageVariables['Paginator'] = buildPaginator($page, $totalPages, '/admin/audit_log?' . $filterString);
$PageVariables['ActionTypes'] = $actionTypes;
$PageVariables['AdminList'] = $adminList;
$PageVariables['FilterAdmin'] = $filterAdmin;
$PageVariables['FilterAction'] = $filterAction;
$PageVariables['FilterTarget'] = $filterTarget;
$PageVariables['FilterDateFrom'] = $filterDateFrom;
$PageVariables['FilterDateTo'] = $filterDateTo;

echo $twig->render('admin/admin_audit_log.html.twig', $PageVariables);
?>
