<?php
// Group Announcements list handler
// Included from group.php when action=announcements

require_once($RootPath . '/include/bbcode.php');

$perPage = 10;
$page = isset($_GET['P']) ? max(1, intval($_GET['P'])) : 1;
$offset = ($page - 1) * $perPage;

// Count total announcements
$totalAnnouncements = 0;
try {
	$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM community_group_announcements WHERE GroupID = :gid");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$totalAnnouncements = intval($stmt->fetch(PDO::FETCH_ASSOC)['cnt']);
} catch (PDOException $e) {
	error_log('Error counting group announcements: ' . $e->getMessage());
}

$totalPages = max(1, ceil($totalAnnouncements / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

// Fetch announcements
$announcements = array();
try {
	$stmt = $pdo->prepare("
		SELECT a.*, fr.nickname as AuthorName
		FROM community_group_announcements a
		LEFT JOIN friends_registry fr ON a.PostedBy = fr.accountID
		WHERE a.GroupID = :gid
		ORDER BY a.PublishDateTime DESC
		LIMIT :lim OFFSET :off
	");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->bindParam(':lim', $perPage, PDO::PARAM_INT);
	$stmt->bindParam(':off', $offset, PDO::PARAM_INT);
	$stmt->execute();
	$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

	$index = 0;
	foreach ($rows as $row) {
		$dt = new DateTime($row['PublishDateTime']);

		// Create plain text truncation for body preview (max 256 chars)
		$plainText = strip_tags($row['Description']);
		$needsMore = (strlen($plainText) > 256);
		if ($needsMore) {
			$truncated = substr($plainText, 0, 256) . '...';
		} else {
			$truncated = $plainText;
		}

		$announcements[] = array(
			'UniqueID' => $row['UniqueID'],
			'Title' => $row['Title'],
			'AuthorName' => isset($row['AuthorName']) ? $row['AuthorName'] : 'Unknown',
			'AuthorSteamID' => accountIdToSteamID64($row['PostedBy']),
			'PostedBy' => $row['PostedBy'],
			'PublishDateTime' => $row['PublishDateTime'],
			'dateText' => $dt->format('h:iA') . ' on ' . $dt->format('F j, Y'),
			'BodyTruncated' => htmlspecialchars($truncated, ENT_QUOTES, 'UTF-8'),
			'NeedsMore' => $needsMore,
			'IsExpanded' => ($index === 0 && $page === 1),
		);
		$index++;
	}
} catch (PDOException $e) {
	error_log('Error fetching group announcements: ' . $e->getMessage());
}

// Build pagination data
$showFrom = $totalAnnouncements > 0 ? $offset + 1 : 0;
$showTo = min($offset + $perPage, $totalAnnouncements);

$paginationPages = array();
for ($p = 1; $p <= $totalPages; $p++) {
	$paginationPages[] = array(
		'number' => $p,
		'isCurrent' => ($p === $page),
	);
}

$PageVariables['PageTitle'] = 'Group Announcements :: ' . $groupData['name'];
$PageVariables['Announcements'] = $announcements;
$PageVariables['TotalAnnouncements'] = $totalAnnouncements;
$PageVariables['CurrentPage'] = $page;
$PageVariables['TotalPages'] = $totalPages;
$PageVariables['ShowFrom'] = $showFrom;
$PageVariables['ShowTo'] = $showTo;
$PageVariables['PaginationPages'] = $paginationPages;

echo $twig->render('group_announcements.html.twig', $PageVariables);
?>
