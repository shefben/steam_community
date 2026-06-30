<?php
// Game Group Profile View

// Member stats
$memberCount = 0;
$ingameCount = 0;
$onlineCount = 0;
$chattingCount = 0;

try {
	$stmt = $pdo->prepare("
		SELECT
			COUNT(DISTINCT fgm.friendRegistryID) as member_count,
			COUNT(DISTINCT CASE WHEN fr.currently_playing IS NOT NULL AND fr.currently_playing > 0 THEN fgm.friendRegistryID END) as ingame_count,
			COUNT(DISTINCT CASE WHEN fr.status > 0 THEN fgm.friendRegistryID END) as online_count
		FROM friends_group_members fgm
		LEFT JOIN friends_registry fr ON fgm.friendRegistryID = fr.accountID
		WHERE fgm.GroupID = :gid AND (fgm.relation = 3 OR fgm.relation = 1)
	");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$stats = $stmt->fetch(PDO::FETCH_ASSOC);
	$memberCount = $stats['member_count'];
	$ingameCount = $stats['ingame_count'];
	$onlineCount = $stats['online_count'];
} catch (PDOException $e) {
	error_log('Error getting game group member stats: ' . $e->getMessage());
}

// Chatting count
try {
	if (isset($groupData['associated_chatid']) && $groupData['associated_chatid'] > 0) {
		$stmt = $pdo->prepare("SELECT COALESCE(current_usercount, 0) as cnt FROM chatrooms_registry WHERE UniqueID = :chatID");
		$stmt->bindParam(':chatID', $groupData['associated_chatid'], PDO::PARAM_INT);
		$stmt->execute();
		$chatResult = $stmt->fetch(PDO::FETCH_ASSOC);
		$chattingCount = $chatResult ? $chatResult['cnt'] : 0;
	}
} catch (PDOException $e) {
	$chattingCount = 0;
}

// Game group avatars (preview - up to 5)
$gameAvatars = array();
$totalGameAvatars = 0;
try {
	$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM community_game_group_avatars WHERE GroupID = :gid");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$totalGameAvatars = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];

	$stmt2 = $pdo->prepare("SELECT * FROM community_game_group_avatars WHERE GroupID = :gid ORDER BY SortOrder ASC, UniqueID ASC LIMIT 5");
	$stmt2->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt2->execute();
	$gameAvatars = $stmt2->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Error fetching game avatars: ' . $e->getMessage());
}

// Game art (preview - up to 6)
$gameArt = array();
$totalGameArt = 0;
try {
	$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM community_game_group_art WHERE GroupID = :gid");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$totalGameArt = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];

	$stmt2 = $pdo->prepare("SELECT * FROM community_game_group_art WHERE GroupID = :gid ORDER BY SortOrder ASC, UniqueID ASC LIMIT 6");
	$stmt2->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt2->execute();
	$gameArt = $stmt2->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Error fetching game art: ' . $e->getMessage());
}

// Latest announcements (up to 5)
$latestAnnouncements = array();
try {
	$stmt = $pdo->prepare("
		SELECT a.*, fr.nickname as AuthorName
		FROM community_group_announcements a
		LEFT JOIN friends_registry fr ON a.PostedBy = fr.accountID
		WHERE a.GroupID = :gid
		ORDER BY a.PublishDateTime DESC
		LIMIT 5
	");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$annRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

	foreach ($annRows as $row) {
		$dt = new DateTime($row['PublishDateTime']);
		$plainText = strip_tags($row['Description']);
		if (strlen($plainText) > 200) {
			$truncated = substr($plainText, 0, 200) . '...';
		} else {
			$truncated = $plainText;
		}
		$latestAnnouncements[] = array(
			'UniqueID' => $row['UniqueID'],
			'Title' => $row['Title'],
			'AuthorName' => isset($row['AuthorName']) ? $row['AuthorName'] : 'Unknown',
			'dateText' => $dt->format('F j, Y @ g:ia'),
			'BodyTruncated' => htmlspecialchars($truncated, ENT_QUOTES, 'UTF-8'),
		);
	}
} catch (PDOException $e) {
	error_log('Error fetching game group announcements: ' . $e->getMessage());
}

// Upcoming events
$upcomingEvents = array();
$totalUpcomingEvents = 0;
try {
	$now = date('Y-m-d H:i:s');
	$twoWeeks = date('Y-m-d H:i:s', strtotime('+2 weeks'));

	$stmtCount = $pdo->prepare("SELECT COUNT(*) as cnt FROM community_group_events WHERE GroupID = :gid AND StartDateTime >= :now");
	$stmtCount->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmtCount->bindParam(':now', $now, PDO::PARAM_STR);
	$stmtCount->execute();
	$totalUpcomingEvents = $stmtCount->fetch(PDO::FETCH_ASSOC)['cnt'];

	$stmt = $pdo->prepare("
		SELECT * FROM community_group_events
		WHERE GroupID = :gid AND StartDateTime >= :now AND StartDateTime <= :end
		ORDER BY StartDateTime ASC
		LIMIT 5
	");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->bindParam(':now', $now, PDO::PARAM_STR);
	$stmt->bindParam(':end', $twoWeeks, PDO::PARAM_STR);
	$stmt->execute();
	$evtRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

	foreach ($evtRows as $row) {
		$dt = new DateTime($row['StartDateTime']);
		$upcomingEvents[] = array(
			'UniqueID' => $row['UniqueID'],
			'EventName' => $row['EventName'],
			'EventType' => $row['EventType'],
			'Icon' => $row['Icon'],
			'dateText' => $dt->format('F j, Y @ g:ia'),
		);
	}
} catch (PDOException $e) {
	error_log('Error fetching game group events: ' . $e->getMessage());
}

// Comments (latest 6)
$comments = array();
$totalComments = 0;
try {
	$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM community_group_comments WHERE GroupID = :gid");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$totalComments = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];

	$stmt2 = $pdo->prepare("
		SELECT UniqueID, UserID, GroupID, `Date`, Comment
		FROM community_group_comments
		WHERE GroupID = :gid
		ORDER BY UniqueID DESC
		LIMIT 6
	");
	$stmt2->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt2->execute();
	$commentRows = $stmt2->fetchAll(PDO::FETCH_ASSOC);

	foreach ($commentRows as $row) {
		$c = array();
		$c['commentid'] = $row['UniqueID'];
		$c['steamid'] = accountIdToSteamID64($row['UserID']);
		$c['author'] = $row['UserID'];
		WarmUserCache($row['UserID']);
		$c['avatar'] = $UserAvatars[$row['UserID']];
		$c['nickname'] = $UserNicknames[$row['UserID']];
		$c['status'] = $UserStatus[$row['UserID']];
		$tempdate = new DateTime($row['Date']);
		$c['date'] = $tempdate->format("F j, Y @ g:ia");
		$c['comment'] = $row['Comment'];
		$comments[] = $c;
	}
} catch (PDOException $e) {
	error_log('Error getting game group comments: ' . $e->getMessage());
}

// Website links
$websites = array();
for ($i = 1; $i <= 3; $i++) {
	$titleKey = 'website_title' . $i;
	$urlKey = 'website_url' . $i;
	if (isset($groupData[$titleKey]) && $groupData[$titleKey] != '' && isset($groupData[$urlKey]) && $groupData[$urlKey] != '') {
		$websites[] = array('title' => $groupData[$titleKey], 'url' => $groupData[$urlKey]);
	}
}

// Pass all data to template
$PageVariables['PageTitle'] = $groupData['name'];
$PageVariables['MemberCount'] = $memberCount;
$PageVariables['InGameCount'] = $ingameCount;
$PageVariables['OnlineCount'] = $onlineCount;
$PageVariables['ChattingCount'] = $chattingCount;
$PageVariables['GameAvatars'] = $gameAvatars;
$PageVariables['TotalGameAvatars'] = $totalGameAvatars;
$PageVariables['GameArt'] = $gameArt;
$PageVariables['TotalGameArt'] = $totalGameArt;
$PageVariables['LatestAnnouncements'] = $latestAnnouncements;
$PageVariables['UpcomingEvents'] = $upcomingEvents;
$PageVariables['TotalUpcomingEvents'] = $totalUpcomingEvents;
$PageVariables['Comments'] = $comments;
$PageVariables['TotalComments'] = $totalComments;
$PageVariables['Websites'] = $websites;

echo $twig->render('gamegroup_profile.html.twig', $PageVariables);
?>
