<?php
// Admin Events - All events across groups

$PageVariables['PageTitle'] = 'Event Moderation';

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 30;
$offset = ($page - 1) * $perPage;

$events = array();
$totalEvents = 0;

try {
	$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM community_group_events");
	$totalEvents = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];

	$stmt2 = $pdo->prepare("SELECT e.*, g.name as GroupName, fr.nickname as CreatorName FROM community_group_events e LEFT JOIN friends_groups g ON e.GroupID = g.UniqueID LEFT JOIN friends_registry fr ON e.CreatedBy = fr.accountID ORDER BY e.StartDateTime DESC LIMIT :offset, :perpage");
	$stmt2->bindParam(':offset', $offset, PDO::PARAM_INT);
	$stmt2->bindParam(':perpage', $perPage, PDO::PARAM_INT);
	$stmt2->execute();
	$events = $stmt2->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Error fetching events: ' . $e->getMessage());
}

$totalPages = ceil($totalEvents / $perPage);
$PageVariables['Events'] = $events;
$PageVariables['TotalEvents'] = $totalEvents;
$PageVariables['CurrentPage'] = $page;
$PageVariables['TotalPages'] = $totalPages;
$PageVariables['Paginator'] = buildPaginator($page, $totalPages, '/admin/events?');

echo $twig->render('admin/admin_events.html.twig', $PageVariables);
?>
