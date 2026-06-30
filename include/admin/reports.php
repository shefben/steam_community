<?php
// Admin Reports - Abuse reports from /actions/ReportAbuse

$PageVariables['PageTitle'] = 'Report Queue';

// Auto-create reports table if missing
try {
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_abuse_reports'");
	if ($stmt->rowCount() == 0) {
		$pdo->exec("
CREATE TABLE `community_abuse_reports` (
  `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
  `ReporterUserID` int(11) NOT NULL,
  `PageType` varchar(50) NOT NULL,
  `TypeID` varchar(100) NOT NULL,
  `AbuseType` varchar(100) DEFAULT NULL,
  `AbuseDescription` text DEFAULT NULL,
  `Status` tinyint NOT NULL DEFAULT 0,
  `ReviewedBy` int(11) DEFAULT NULL,
  `ReviewedAt` datetime DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`UniqueID`),
  KEY `idx_status` (`Status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");
	}
} catch (PDOException $e) {
	error_log('Cannot create reports table: ' . $e->getMessage());
}

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 30;
$offset = ($page - 1) * $perPage;
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

$reports = array();
$totalReports = 0;

try {
	$whereClause = '';
	if ($filter === 'pending') $whereClause = 'WHERE r.Status = 0';
	elseif ($filter === 'reviewed') $whereClause = 'WHERE r.Status = 1';
	elseif ($filter === 'resolved') $whereClause = 'WHERE r.Status = 2';

	$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM community_abuse_reports r $whereClause");
	$totalReports = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];

	$stmt2 = $pdo->prepare("SELECT r.*, fr.nickname as ReporterName FROM community_abuse_reports r LEFT JOIN friends_registry fr ON r.ReporterUserID = fr.accountID $whereClause ORDER BY r.CreatedAt DESC LIMIT :offset, :perpage");
	$stmt2->bindParam(':offset', $offset, PDO::PARAM_INT);
	$stmt2->bindParam(':perpage', $perPage, PDO::PARAM_INT);
	$stmt2->execute();
	$reports = $stmt2->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Error fetching reports: ' . $e->getMessage());
}

// Handle status change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_id']) && isset($_POST['new_status'])) {
	$reportID = (int)$_POST['report_id'];
	$newStatus = (int)$_POST['new_status'];

	try {
		$stmt = $pdo->prepare("UPDATE community_abuse_reports SET Status = :status, ReviewedBy = :uid, ReviewedAt = NOW() WHERE UniqueID = :rid");
		$stmt->bindParam(':status', $newStatus, PDO::PARAM_INT);
		$stmt->bindParam(':uid', $_SESSION['my_userid'], PDO::PARAM_INT);
		$stmt->bindParam(':rid', $reportID, PDO::PARAM_INT);
		$stmt->execute();
		logAdminAction($_SESSION['my_userid'], 'report_update', 'report', $reportID, 'Changed status to ' . $newStatus);
	} catch (PDOException $e) {
		error_log('Error updating report: ' . $e->getMessage());
	}

	header('Location: ' . $BasePath . '/admin/reports?filter=' . $filter);
	exit;
}

$totalPages = ceil($totalReports / $perPage);
$PageVariables['Reports'] = $reports;
$PageVariables['TotalReports'] = $totalReports;
$PageVariables['CurrentPage'] = $page;
$PageVariables['TotalPages'] = $totalPages;
$PageVariables['Filter'] = $filter;
$PageVariables['Paginator'] = buildPaginator($page, $totalPages, '/admin/reports?filter=' . $filter);

echo $twig->render('admin/admin_reports.html.twig', $PageVariables);
?>
