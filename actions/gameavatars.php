<?php
require_once(dirname(__DIR__) . '/include/global.php');
require_once($RootPath . '/include/global_profile.php');

// User-facing index: lists every official game group that has at least one
// avatar uploaded, with the first 4 avatar thumbnails per game and a
// "View all" link to /games/{slug}/Avatar/List

$PageVariables = array();
$PageVariables['IsLoggedIn'] = $IsLoggedIn;
$PageVariables['MySteamID'] = $MyID;
$PageVariables['PageTitle'] = 'Steam Community :: Change Avatar';

$gameGroups = array();

try {
	$stmt = $pdo->query("
		SELECT fg.UniqueID, fg.name, fg.url, fg.avatar, fg.game_appid,
			COUNT(ga.UniqueID) as avatar_count
		FROM friends_groups fg
		INNER JOIN community_game_group_avatars ga ON fg.UniqueID = ga.GroupID
		WHERE fg.is_official = 1 AND COALESCE(fg.is_closed, 0) = 0
		GROUP BY fg.UniqueID, fg.name, fg.url, fg.avatar, fg.game_appid
		ORDER BY fg.name ASC
	");
	$groupRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

	foreach ($groupRows as $group) {
		$g = array();
		$g['id'] = $group['UniqueID'];
		$g['name'] = $group['name'];
		$g['url'] = $group['url'] !== '' && $group['url'] !== null ? $group['url'] : $group['UniqueID'];
		$g['avatar_count'] = (int)$group['avatar_count'];
		$g['game_appid'] = $group['game_appid'];

		if (isset($group['avatar']) && $group['avatar'] != '') {
			$g['avatar'] = substr($group['avatar'], 0, 2) . '/' . $group['avatar'];
		} else {
			$g['avatar'] = substr($default_avatar, 0, 2) . '/' . $default_avatar;
		}

		// Fetch up to 4 thumbnails. We need the index of each avatar within
		// the group's full ordered list (matches the URL idx used by
		// /Avatar/Preview/{idx}). MySQL's ROW_NUMBER would be cleaner but is
		// 8.0+, so we compute the indexes in PHP.
		$stmtAv = $pdo->prepare("SELECT UniqueID, AvatarHash FROM community_game_group_avatars WHERE GroupID = :gid ORDER BY SortOrder ASC, UniqueID ASC");
		$stmtAv->bindParam(':gid', $group['UniqueID'], PDO::PARAM_INT);
		$stmtAv->execute();
		$allAvatars = $stmtAv->fetchAll(PDO::FETCH_ASSOC);

		$thumbs = array();
		foreach ($allAvatars as $idx => $av) {
			$thumbs[] = array(
				'idx' => $idx,
				'AvatarHash' => $av['AvatarHash'],
			);
			if (count($thumbs) >= 4) {
				break;
			}
		}
		$g['avatars'] = $thumbs;

		$gameGroups[] = $g;
	}
} catch (PDOException $e) {
	error_log('Error fetching game avatars page: ' . $e->getMessage());
}

$PageVariables['GameGroups'] = $gameGroups;

echo $twig->render('game_avatars_page.html.twig', $PageVariables);
?>
