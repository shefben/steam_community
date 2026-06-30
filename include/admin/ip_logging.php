<?php
// Admin IP Address Logging & Lookup

$PageVariables['PageTitle'] = 'IP Address Log';

// Auto-create IP log table
try {
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_ip_log'");
	if ($stmt->rowCount() == 0) {
		$pdo->exec("
CREATE TABLE `community_ip_log` (
  `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
  `UserID` int(11) NOT NULL,
  `IPAddress` varchar(45) NOT NULL,
  `Action` varchar(50) NOT NULL DEFAULT 'login',
  `UserAgent` varchar(255) DEFAULT NULL,
  `Country` varchar(100) DEFAULT NULL,
  `City` varchar(100) DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`UniqueID`),
  KEY `idx_user` (`UserID`),
  KEY `idx_ip` (`IPAddress`),
  KEY `idx_created` (`CreatedAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");
	}
} catch (PDOException $e) {
	error_log('Cannot create community_ip_log table: ' . $e->getMessage());
}

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 50;
$offset = ($page - 1) * $perPage;

$filterUser = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$filterIP = isset($_GET['ip']) ? trim($_GET['ip']) : '';
$filterAction = isset($_GET['action_type']) ? trim($_GET['action_type']) : '';
$filterDateFrom = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
$filterDateTo = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';

// Build query
$where = array();
$params = array();

if ($filterUser > 0) {
	$where[] = "il.UserID = :user_id";
	$params[':user_id'] = $filterUser;
}

if ($filterIP !== '') {
	$where[] = "il.IPAddress LIKE :ip";
	$params[':ip'] = '%' . $filterIP . '%';
}

if ($filterAction !== '') {
	$where[] = "il.Action = :action_type";
	$params[':action_type'] = $filterAction;
}

if ($filterDateFrom !== '') {
	$where[] = "il.CreatedAt >= :date_from";
	$params[':date_from'] = $filterDateFrom . ' 00:00:00';
}

if ($filterDateTo !== '') {
	$where[] = "il.CreatedAt <= :date_to";
	$params[':date_to'] = $filterDateTo . ' 23:59:59';
}

$whereSQL = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

// Count total
$totalRows = 0;
try {
	$countSQL = "SELECT COUNT(*) as cnt FROM community_ip_log il " . $whereSQL;
	$stmt = $pdo->prepare($countSQL);
	foreach ($params as $k => $v) {
		$stmt->bindValue($k, $v);
	}
	$stmt->execute();
	$totalRows = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
} catch (PDOException $e) {
	error_log('Error counting IP log: ' . $e->getMessage());
}

$totalPages = max(1, ceil($totalRows / $perPage));

// Fetch entries
$entries = array();
try {
	$sql = "SELECT il.*, fr.nickname, ur.UniqueUserName
			FROM community_ip_log il
			LEFT JOIN friends_registry fr ON il.UserID = fr.accountID
			LEFT JOIN userregistry ur ON il.UserID = ur.UniqueID
			" . $whereSQL . "
			ORDER BY il.CreatedAt DESC
			LIMIT :offset, :limit";
	$stmt = $pdo->prepare($sql);
	foreach ($params as $k => $v) {
		$stmt->bindValue($k, $v);
	}
	$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
	$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
	$stmt->execute();
	$entries = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Error fetching IP log: ' . $e->getMessage());
}

// Suspicious patterns: users with many different IPs or IPs used by many users
$suspiciousUsers = array();
$suspiciousIPs = array();
try {
	// Users with 5+ distinct IPs in last 7 days
	$stmt = $pdo->query("SELECT UserID, COUNT(DISTINCT IPAddress) as ip_count
						  FROM community_ip_log
						  WHERE CreatedAt >= DATE_SUB(NOW(), INTERVAL 7 DAY)
						  GROUP BY UserID
						  HAVING ip_count >= 5
						  ORDER BY ip_count DESC
						  LIMIT 10");
	$suspiciousUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

	// Enrich with nicknames
	foreach ($suspiciousUsers as &$su) {
		$su['nickname'] = getAdminName($su['UserID']);
	}
	unset($su);

	// IPs used by 3+ different users in last 7 days
	$stmt = $pdo->query("SELECT IPAddress, COUNT(DISTINCT UserID) as user_count
						  FROM community_ip_log
						  WHERE CreatedAt >= DATE_SUB(NOW(), INTERVAL 7 DAY)
						  GROUP BY IPAddress
						  HAVING user_count >= 3
						  ORDER BY user_count DESC
						  LIMIT 10");
	$suspiciousIPs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Error analyzing suspicious patterns: ' . $e->getMessage());
}

// Action types for filter dropdown
$actionTypes = array();
try {
	$stmt = $pdo->query("SELECT DISTINCT Action FROM community_ip_log ORDER BY Action");
	while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
		$actionTypes[] = $row['Action'];
	}
} catch (PDOException $e) {}

$baseUrl = '/admin/ip_logging?user_id=' . $filterUser . '&ip=' . urlencode($filterIP) . '&action_type=' . urlencode($filterAction) . '&date_from=' . urlencode($filterDateFrom) . '&date_to=' . urlencode($filterDateTo);

$PageVariables['Entries'] = $entries;
$PageVariables['TotalRows'] = $totalRows;
$PageVariables['CurrentPage'] = $page;
$PageVariables['TotalPages'] = $totalPages;
$PageVariables['Pages'] = buildPaginator($page, $totalPages, $baseUrl);
$PageVariables['FilterUser'] = $filterUser;
$PageVariables['FilterIP'] = $filterIP;
$PageVariables['FilterAction'] = $filterAction;
$PageVariables['FilterDateFrom'] = $filterDateFrom;
$PageVariables['FilterDateTo'] = $filterDateTo;
$PageVariables['ActionTypes'] = $actionTypes;
$PageVariables['SuspiciousUsers'] = $suspiciousUsers;
$PageVariables['SuspiciousIPs'] = $suspiciousIPs;

echo $twig->render('admin/admin_ip_logging.html.twig', $PageVariables);
?>
