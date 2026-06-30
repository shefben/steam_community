<?php
// Admin Announcements - All announcements across groups

$PageVariables['PageTitle'] = 'Announcement Moderation';

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 30;
$offset = ($page - 1) * $perPage;

$announcements = array();
$totalAnn = 0;

try {
	$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM community_group_announcements");
	$totalAnn = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];

	$stmt2 = $pdo->prepare("SELECT a.*, g.name as GroupName, fr.nickname as AuthorName FROM community_group_announcements a LEFT JOIN friends_groups g ON a.GroupID = g.UniqueID LEFT JOIN friends_registry fr ON a.PostedBy = fr.accountID ORDER BY a.PublishDateTime DESC LIMIT :offset, :perpage");
	$stmt2->bindParam(':offset', $offset, PDO::PARAM_INT);
	$stmt2->bindParam(':perpage', $perPage, PDO::PARAM_INT);
	$stmt2->execute();
	$announcements = $stmt2->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Error fetching announcements: ' . $e->getMessage());
}

$totalPages = ceil($totalAnn / $perPage);
$PageVariables['Announcements'] = $announcements;
$PageVariables['TotalAnnouncements'] = $totalAnn;
$PageVariables['CurrentPage'] = $page;
$PageVariables['TotalPages'] = $totalPages;
$PageVariables['Paginator'] = buildPaginator($page, $totalPages, '/admin/announcements?');

echo $twig->render('admin/admin_announcements.html.twig', $PageVariables);
?>
