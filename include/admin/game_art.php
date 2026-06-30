<?php
// Admin Game Art Management

$PageVariables['PageTitle'] = 'Game Group Art';

$selectedGroup = isset($_GET['group']) ? (int)$_GET['group'] : 0;

// Get all official game groups for dropdown
$gameGroups = array();
try {
	$stmt = $pdo->query("SELECT UniqueID, name, url, game_appid FROM friends_groups WHERE is_official = 1 ORDER BY name ASC");
	$gameGroups = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Error fetching game groups: ' . $e->getMessage());
}

$PageVariables['GameGroups'] = $gameGroups;
$PageVariables['SelectedGroup'] = $selectedGroup;

// Get art for selected group
$artworks = array();
if ($selectedGroup > 0) {
	try {
		$stmt = $pdo->prepare("SELECT * FROM community_game_group_art WHERE GroupID = :gid ORDER BY SortOrder ASC, UniqueID ASC");
		$stmt->bindParam(':gid', $selectedGroup, PDO::PARAM_INT);
		$stmt->execute();
		$artworks = $stmt->fetchAll(PDO::FETCH_ASSOC);
	} catch (PDOException $e) {
		error_log('Error fetching game art: ' . $e->getMessage());
	}

	// Get group name
	try {
		$stmt = $pdo->prepare("SELECT name FROM friends_groups WHERE UniqueID = :gid");
		$stmt->bindParam(':gid', $selectedGroup, PDO::PARAM_INT);
		$stmt->execute();
		$gn = $stmt->fetch(PDO::FETCH_ASSOC);
		$PageVariables['SelectedGroupName'] = $gn ? $gn['name'] : '';
	} catch (PDOException $e) {
		$PageVariables['SelectedGroupName'] = '';
	}
}

$PageVariables['Artworks'] = $artworks;

echo $twig->render('admin/game_art.html.twig', $PageVariables);
?>
