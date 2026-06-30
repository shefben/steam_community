<?php
// Game Group Game Art Gallery

$artworks = array();
try {
	$stmt = $pdo->prepare("SELECT * FROM community_game_group_art WHERE GroupID = :gid ORDER BY SortOrder ASC, UniqueID ASC");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$artworks = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Error fetching game art: ' . $e->getMessage());
}

$PageVariables['PageTitle'] = $groupData['name'] . ' :: Game Art';
$PageVariables['Artworks'] = $artworks;

echo $twig->render('gamegroup_gameart.html.twig', $PageVariables);
?>
