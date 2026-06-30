<?php
// Admin Audit Log Export (CSV)

requireAdmin();

$filterAdmin = isset($_GET['admin_id']) ? (int)$_GET['admin_id'] : 0;
$filterAction = isset($_GET['action_type']) ? trim($_GET['action_type']) : '';
$filterTarget = isset($_GET['target_type']) ? trim($_GET['target_type']) : '';
$filterDateFrom = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
$filterDateTo = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';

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

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="audit_log_' . date('Y-m-d_His') . '.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, array('ID', 'AdminUserID', 'AdminName', 'ActionType', 'TargetType', 'TargetID', 'Details', 'IPAddress', 'CreatedAt'));

try {
	$sql = "SELECT al.*, fr.nickname as AdminName FROM community_admin_log al LEFT JOIN friends_registry fr ON al.AdminUserID = fr.accountID $whereSQL ORDER BY al.CreatedAt DESC";
	$stmt = $pdo->prepare($sql);
	foreach ($params as $k => $v) $stmt->bindValue($k, $v);
	$stmt->execute();

	while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
		fputcsv($output, array(
			$row['UniqueID'],
			$row['AdminUserID'],
			$row['AdminName'],
			$row['ActionType'],
			$row['TargetType'],
			$row['TargetID'],
			$row['Details'],
			$row['IPAddress'],
			$row['CreatedAt']
		));
	}
} catch (PDOException $e) {
	error_log('Error exporting audit log: ' . $e->getMessage());
}

fclose($output);
logAdminAction($_SESSION['my_userid'], 'audit_export', null, null, 'Exported audit log CSV');
exit;
?>
