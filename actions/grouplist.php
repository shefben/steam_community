<?php
require_once(dirname(__DIR__) . '/include/global.php');

$PerPage = 50;

// Get parameters
$currentPage = isset($_GET['p']) ? max(1, intval($_GET['p'])) : 1;
$sortBy = isset($_GET['sortby']) ? strtolower($_GET['sortby']) : 'sortbymembers';
$onlyPublic = isset($_GET['onlyPublic']) ? intval($_GET['onlyPublic']) : 0;
$onlyOfficial = isset($_GET['ogg']) ? intval($_GET['ogg']) : 0;

// Validate sort - map sortby values to SQL ORDER BY clauses
$validSorts = array(
	'sortbymembers'  => 'member_count DESC',
	'sortbyname'     => 'fg.name ASC',
	'sortbychatting' => 'chatting_count DESC',
	'sortbyingame'   => 'ingame_count DESC',
	'sortbyonline'   => 'online_count DESC',
);
if (!isset($validSorts[$sortBy])) {
	$sortBy = 'sortbymembers';
}

// Build WHERE clauses
$whereParts = array();
if ($onlyPublic == 1) {
	$whereParts[] = 'fg.is_public = 1';
}
if ($onlyOfficial == 1) {
	$whereParts[] = 'fg.is_official = 1';
}
$whereClause = count($whereParts) > 0 ? 'WHERE ' . implode(' AND ', $whereParts) : '';

// Count total groups
try {
	$countSql = "SELECT COUNT(*) as total FROM friends_groups fg " . $whereClause;
	$stmtCount = $pdo->prepare($countSql);
	$stmtCount->execute();
	$totalGroups = $stmtCount->fetch(PDO::FETCH_ASSOC)['total'];
} catch (PDOException $e) {
	error_log('Error counting groups: ' . $e->getMessage());
	$totalGroups = 0;
}

$totalPages = max(1, ceil($totalGroups / $PerPage));
if ($currentPage > $totalPages) {
	$currentPage = $totalPages;
}
$offset = ($currentPage - 1) * $PerPage;

// Build ORDER BY
$orderBy = $validSorts[$sortBy];

// Fetch groups with all counts
$groups = array();
try {
	$groupColumns = array();
	$stmtColumns = $pdo->query("SHOW COLUMNS FROM friends_groups");
	foreach ($stmtColumns->fetchAll(PDO::FETCH_ASSOC) as $column) {
		$groupColumns[$column['Field']] = true;
	}
	$isOfficialSelect = isset($groupColumns['is_official']) ? 'fg.is_official' : '0';

	$sql = "
		SELECT
			fg.UniqueID,
			fg.name,
			fg.abbreviated_name,
			fg.url,
			fg.avatar,
			fg.is_public,
			$isOfficialSelect as is_official,
			fg.associated_chatid,
			COUNT(DISTINCT fgm.friendRegistryID) as member_count,
			COALESCE(cr.current_usercount, 0) as chatting_count,
			COUNT(DISTINCT CASE WHEN fr.status >= 2 THEN fgm.friendRegistryID END) as ingame_count,
			COUNT(DISTINCT CASE WHEN fr.status > 0 THEN fgm.friendRegistryID END) as online_count
		FROM friends_groups fg
		LEFT JOIN friends_group_members fgm ON fg.UniqueID = fgm.GroupID AND (fgm.relation = 3 OR fgm.relation = 1)
		LEFT JOIN friends_registry fr ON fgm.friendRegistryID = fr.accountID
		LEFT JOIN chatrooms_registry cr ON fg.associated_chatid = cr.UniqueID
		" . $whereClause . "
		GROUP BY fg.UniqueID
		ORDER BY " . $orderBy . "
		LIMIT :offset, :perpage
	";

	$stmt = $pdo->prepare($sql);
	$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
	$stmt->bindParam(':perpage', $PerPage, PDO::PARAM_INT);
	$stmt->execute();
	$groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Error fetching groups: ' . $e->getMessage());
}

// Build group data for template
$GroupList = array();
foreach ($groups as $group) {
	$item = array();
	$item['id'] = $group['UniqueID'];
	$item['name'] = $group['name'];
	$item['abbreviation'] = $group['abbreviated_name'];
	$item['url'] = $group['url'] ?: $group['UniqueID'];
	$item['is_public'] = $group['is_public'];
	$item['is_official'] = isset($group['is_official']) ? $group['is_official'] : 0;
	$item['member_count'] = $group['member_count'];
	$item['chatting_count'] = $group['chatting_count'];
	$item['ingame_count'] = $group['ingame_count'];
	$item['online_count'] = $group['online_count'];
	$item['chat_id'] = $group['associated_chatid'];

	// Build avatar path
	if (isset($group['avatar']) && $group['avatar'] != '') {
		$item['avatar'] = $BasePath . '/steamcommunity/public/images/avatars/' . substr($group['avatar'], 0, 2) . '/' . $group['avatar'] . '.jpg';
	} else {
		$item['avatar'] = $BasePath . '/steamcommunity/public/images/avatars/' . substr($default_avatar, 0, 2) . '/' . $default_avatar . '.jpg';
	}

	$GroupList[] = $item;
}

// Calculate display range
$rangeStart = $offset + 1;
$rangeEnd = min($offset + $PerPage, $totalGroups);

// Build pagination links
function generateGroupPaginator($currentPage, $totalPages, $sortBy, $onlyPublic, $onlyOfficial) {
	if ($totalPages <= 1) {
		return 'Page: 1';
	}

	global $BasePath;
	$baseUrl = $BasePath . '/actions/GroupList?';
	$params = 'onlyPublic=' . $onlyPublic . '&sortby=' . $sortBy . '&ogg=' . $onlyOfficial;

	$output = ' Page: ' . "\n";
	$range = 2;

	for ($i = 1; $i <= min($totalPages, $range + 1); $i++) {
		if ($i == $currentPage) {
			$output .= $i;
		} else {
			$output .= '<a href="' . $baseUrl . 'p=' . $i . '&amp;' . $params . '">' . $i . '</a>';
		}
		if ($i < min($totalPages, $range + 1)) {
			$output .= '&nbsp;|&nbsp;';
		}
	}

	if ($currentPage > $range + 1) {
		$output .= '&nbsp;...&nbsp;';
		if ($currentPage < $totalPages) {
			$output .= '<a href="' . $baseUrl . 'p=' . $currentPage . '&amp;' . $params . '">' . $currentPage . '</a>&nbsp;|&nbsp;';
		}
	}

	if ($totalPages > $range + 1) {
		$output .= '&nbsp;...&nbsp;';
		$output .= '<a href="' . $baseUrl . 'p=' . $totalPages . '&amp;' . $params . '">' . $totalPages . '</a>';
	}

	if ($currentPage < $totalPages) {
		$output .= '&nbsp;<a href="' . $baseUrl . 'p=' . ($currentPage + 1) . '&amp;' . $params . '">&gt;&gt;</a>';
	}

	return $output;
}

$Paginator = generateGroupPaginator($currentPage, $totalPages, $sortBy, $onlyPublic, $onlyOfficial);

$PageVariables = array();
$PageVariables['PageTitle'] = 'Browse groups';
$PageVariables['GroupList'] = $GroupList;
$PageVariables['TotalGroups'] = $totalGroups;
$PageVariables['CurrentPage'] = $currentPage;
$PageVariables['TotalPages'] = $totalPages;
$PageVariables['PerPage'] = $PerPage;
$PageVariables['SortBy'] = $sortBy;
$PageVariables['OnlyPublic'] = $onlyPublic;
$PageVariables['OnlyOfficial'] = $onlyOfficial;
$PageVariables['RangeStart'] = $rangeStart;
$PageVariables['RangeEnd'] = $rangeEnd;
$PageVariables['Paginator'] = $Paginator;
$PageVariables['IsLoggedIn'] = $IsLoggedIn;
$PageVariables['MySteamID'] = $MyID;

echo $twig->render('group_list.html.twig', $PageVariables);
?>
