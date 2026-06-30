<?php
// Game Group Avatar List

$avatars = array();
try {
	$stmt = $pdo->prepare("SELECT * FROM community_game_group_avatars WHERE GroupID = :gid ORDER BY SortOrder ASC, UniqueID ASC");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$avatars = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Error fetching game avatars: ' . $e->getMessage());
}

$PageVariables['PageTitle'] = $groupData['name'] . ' :: Avatars';
$PageVariables['Avatars'] = $avatars;

echo $twig->render('gamegroup_avatarlist.html.twig', $PageVariables);
?>
