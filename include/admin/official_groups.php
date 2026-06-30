<?php
// Admin Official Group Management

$PageVariables['PageTitle'] = 'Official Groups';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$ogAction = isset($_POST['og_action']) ? $_POST['og_action'] : '';

	try {
		switch ($ogAction) {
			case 'toggle_official':
				$gid = isset($_POST['group_id']) ? (int)$_POST['group_id'] : 0;
				$newState = isset($_POST['new_state']) ? (int)$_POST['new_state'] : 0;
				if ($gid > 0) {
					$stmt = $pdo->prepare("UPDATE friends_groups SET is_official = :state WHERE UniqueID = :gid");
					$stmt->bindParam(':state', $newState, PDO::PARAM_INT);
					$stmt->bindParam(':gid', $gid, PDO::PARAM_INT);
					$stmt->execute();
					logAdminAction($_SESSION['my_userid'], $newState ? 'group_set_official' : 'group_remove_official', 'group', $gid, $newState ? 'Set group as official' : 'Removed official status');
				}
				break;

			case 'update_game':
				$gid = isset($_POST['group_id']) ? (int)$_POST['group_id'] : 0;
				$appid = isset($_POST['game_appid']) ? (int)$_POST['game_appid'] : 0;
				$logoHash = isset($_POST['game_logo_hash']) ? trim($_POST['game_logo_hash']) : '';
				if ($gid > 0) {
					$stmt = $pdo->prepare("UPDATE friends_groups SET game_appid = :appid, game_logo_hash = :logo WHERE UniqueID = :gid");
					$stmt->bindParam(':appid', $appid, PDO::PARAM_INT);
					$stmt->bindParam(':logo', $logoHash, PDO::PARAM_STR);
					$stmt->bindParam(':gid', $gid, PDO::PARAM_INT);
					$stmt->execute();
					logAdminAction($_SESSION['my_userid'], 'group_update_game', 'group', $gid, 'Updated game AppID=' . $appid);
				}
				break;

			case 'create_official':
				$name = isset($_POST['name']) ? trim($_POST['name']) : '';
				$abbreviation = isset($_POST['abbreviation']) ? trim($_POST['abbreviation']) : '';
				$url = isset($_POST['url']) ? trim($_POST['url']) : '';
				$appid = isset($_POST['game_appid']) ? (int)$_POST['game_appid'] : 0;
				$logoHash = isset($_POST['game_logo_hash']) ? trim($_POST['game_logo_hash']) : '';

				if ($name !== '') {
					$ownerID = $_SESSION['my_userid'];
					$stmt = $pdo->prepare("INSERT INTO friends_groups (name, abbreviated_name, url, is_official, is_public, game_appid, game_logo_hash, owner_accountID, creationdate) VALUES (:name, :abbr, :url, 1, 1, :appid, :logo, :owner, NOW())");
					$stmt->bindParam(':name', $name, PDO::PARAM_STR);
					$stmt->bindParam(':abbr', $abbreviation, PDO::PARAM_STR);
					$stmt->bindParam(':url', $url, PDO::PARAM_STR);
					$stmt->bindParam(':appid', $appid, PDO::PARAM_INT);
					$stmt->bindParam(':logo', $logoHash, PDO::PARAM_STR);
					$stmt->bindParam(':owner', $ownerID, PDO::PARAM_INT);
					$stmt->execute();
					$newGID = $pdo->lastInsertId();

					// Add owner as member
					$stmt2 = $pdo->prepare("INSERT INTO friends_group_members (GroupID, friendRegistryID, relation) VALUES (:gid, :uid, 1)");
					$stmt2->bindParam(':gid', $newGID, PDO::PARAM_INT);
					$stmt2->bindParam(':uid', $ownerID, PDO::PARAM_INT);
					$stmt2->execute();

					logAdminAction($_SESSION['my_userid'], 'group_create_official', 'group', $newGID, 'Created official group: ' . $name);
				}
				break;
		}
	} catch (PDOException $e) {
		error_log('Error in official groups: ' . $e->getMessage());
	}

	header('Location: ' . $BasePath . '/admin/official_groups');
	exit;
}

// Get all official groups
$officialGroups = array();
try {
	$stmt = $pdo->query("
		SELECT fg.*, COUNT(DISTINCT fgm.friendRegistryID) as member_count
		FROM friends_groups fg
		LEFT JOIN friends_group_members fgm ON fg.UniqueID = fgm.GroupID AND (fgm.relation = 1 OR fgm.relation = 3)
		WHERE fg.is_official = 1
		GROUP BY fg.UniqueID
		ORDER BY fg.name ASC
	");
	$officialGroups = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Error fetching official groups: ' . $e->getMessage());
}

$PageVariables['OfficialGroups'] = $officialGroups;

echo $twig->render('admin/official_groups.html.twig', $PageVariables);
?>
