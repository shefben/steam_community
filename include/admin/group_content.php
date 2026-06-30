<?php
// Admin Group Content - Announcements and Events for a specific group

$PageVariables['PageTitle'] = 'Group Content';

$groupID = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($groupID <= 0) {
	header('Location: ' . $BasePath . '/admin/groups');
	exit;
}

// Fetch group
try {
	$stmt = $pdo->prepare("SELECT * FROM friends_groups WHERE UniqueID = :gid");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$groupData = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	$groupData = null;
}

if (!$groupData) {
	header('Location: ' . $BasePath . '/admin/groups');
	exit;
}

// Announcements
$announcements = array();
try {
	$stmt = $pdo->prepare("SELECT a.*, fr.nickname as AuthorName FROM community_group_announcements a LEFT JOIN friends_registry fr ON a.PostedBy = fr.accountID WHERE a.GroupID = :gid ORDER BY a.PublishDateTime DESC");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Events
$events = array();
try {
	$stmt = $pdo->prepare("SELECT e.*, fr.nickname as CreatorName FROM community_group_events e LEFT JOIN friends_registry fr ON e.CreatedBy = fr.accountID WHERE e.GroupID = :gid ORDER BY e.StartDateTime DESC");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$events = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Group comments
$groupComments = array();
try {
	$stmt = $pdo->prepare("SELECT c.*, fr.nickname as AuthorName FROM community_group_comments c LEFT JOIN friends_registry fr ON c.UserID = fr.accountID WHERE c.GroupID = :gid ORDER BY c.UniqueID DESC LIMIT 50");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$groupComments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

$PageVariables['GroupData'] = $groupData;
$PageVariables['GroupID'] = $groupID;
$PageVariables['Announcements'] = $announcements;
$PageVariables['Events'] = $events;
$PageVariables['GroupComments'] = $groupComments;

echo $twig->render('admin/admin_group_content.html.twig', $PageVariables);
?>
