<?php
// Get pending friend invitations
// relationship=2 means pending invite FROM friendsaccountID TO friendRegistryID
$PendingFriendInvites = array();
$PendingGroupInvites = array();

try {
	$stmt = $pdo->prepare("SELECT * FROM friends_friendslist WHERE friendRegistryID = :myID AND relationship = 2");
	$stmt->bindParam(':myID', $ProfileUserID, PDO::PARAM_INT);
	$stmt->execute();
	$friendInviteRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

	foreach ($friendInviteRows as $row) {
		$inviterID = $row['friendsaccountID'];
		$inviterRegistry = UserFriendRegistry($inviterID);
		$inviterProfile = GetProfileData($inviterID);

		$invite = array();
		$invite['accountID'] = $inviterID;
		$invite['steamid'] = accountIdToSteamID64($inviterID);

		if (isset($inviterRegistry)) {
			$invite['nickname'] = $inviterRegistry['nickname'];
		} else {
			$inviterInfo = UserInfoFromID($inviterID);
			$invite['nickname'] = isset($inviterInfo) ? $inviterInfo['UniqueUserName'] : 'Unknown User';
		}

		// Get avatar
		if (isset($inviterProfile) && isset($inviterProfile['avatarID']) && $inviterProfile['avatarID'] != '') {
			$invite['avatar'] = substr($inviterProfile['avatarID'], 0, 2) . '/' . $inviterProfile['avatarID'];
		} else {
			$invite['avatar'] = substr($default_avatar, 0, 2) . '/' . $default_avatar;
		}

		// Count friends in common
		$commonFriends = 0;
		$commonGroups = 0;

		try {
			$stmtCommon = $pdo->prepare("
				SELECT COUNT(*) as cnt FROM friends_friendslist a
				INNER JOIN friends_friendslist b ON a.friendsaccountID = b.friendsaccountID
				WHERE a.friendRegistryID = :myID AND b.friendRegistryID = :theirID
				AND a.relationship = 3 AND b.relationship = 3
			");
			$stmtCommon->bindParam(':myID', $ProfileUserID, PDO::PARAM_INT);
			$stmtCommon->bindParam(':theirID', $inviterID, PDO::PARAM_INT);
			$stmtCommon->execute();
			$commonResult = $stmtCommon->fetch(PDO::FETCH_ASSOC);
			$commonFriends = $commonResult['cnt'];
		} catch (PDOException $e) {
			error_log('Error getting common friends: ' . $e->getMessage());
		}

		$invite['common_friends'] = $commonFriends;

		// Generate common text
		if ($commonFriends == 0 && $commonGroups == 0) {
			$invite['common_text'] = 'No friends or groups in common';
		} else {
			$parts = array();
			if ($commonFriends > 0) {
				$parts[] = $commonFriends . ' friend' . ($commonFriends > 1 ? 's' : '');
			}
			if ($commonGroups > 0) {
				$parts[] = $commonGroups . ' group' . ($commonGroups > 1 ? 's' : '');
			}
			$invite['common_text'] = implode(' and ', $parts) . ' in common';
		}

		$PendingFriendInvites[] = $invite;
	}
} catch (PDOException $e) {
	error_log('Error getting friend invites: ' . $e->getMessage());
}

// Get pending group invitations
// relation=2 means pending invite
try {
	$stmt = $pdo->prepare("SELECT * FROM friends_group_members WHERE friendRegistryID = :myID AND relation = 2");
	$stmt->bindParam(':myID', $ProfileUserID, PDO::PARAM_INT);
	$stmt->execute();
	$groupInviteRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

	foreach ($groupInviteRows as $row) {
		$groupID = $row['GroupID'];

		$invite = array();
		$invite['groupID'] = $groupID;

		// Get group info from friends_groups
		try {
			$stmtGroup = $pdo->prepare("SELECT * FROM friends_groups WHERE UniqueID = :groupID");
			$stmtGroup->bindParam(':groupID', $groupID, PDO::PARAM_INT);
			$stmtGroup->execute();
			$groupData = $stmtGroup->fetch(PDO::FETCH_ASSOC);

			if ($groupData) {
				$invite['name'] = $groupData['name'];
				$invite['url'] = isset($groupData['url']) ? $groupData['url'] : '';
				$invite['abbreviated_name'] = isset($groupData['abbreviated_name']) ? $groupData['abbreviated_name'] : '';
				$invite['is_public'] = isset($groupData['is_public']) ? $groupData['is_public'] : 1;

				if (isset($groupData['avatar']) && $groupData['avatar'] != '') {
					$invite['avatar'] = substr($groupData['avatar'], 0, 2) . '/' . $groupData['avatar'];
				} else {
					$invite['avatar'] = substr($default_avatar, 0, 2) . '/' . $default_avatar;
				}
			} else {
				$invite['name'] = 'Unknown Group';
				$invite['url'] = '';
				$invite['abbreviated_name'] = '';
				$invite['is_public'] = 1;
				$invite['avatar'] = substr($default_avatar, 0, 2) . '/' . $default_avatar;
			}
		} catch (PDOException $e) {
			error_log('Error getting group info: ' . $e->getMessage());
			$invite['name'] = 'Unknown Group';
			$invite['url'] = '';
			$invite['abbreviated_name'] = '';
			$invite['is_public'] = 1;
			$invite['avatar'] = substr($default_avatar, 0, 2) . '/' . $default_avatar;
		}

		// Count total members and stats in group
		try {
			$stmtStats = $pdo->prepare("
				SELECT
					COUNT(DISTINCT gm.friendRegistryID) as member_count,
					COUNT(DISTINCT CASE WHEN fr.status >= 2 THEN gm.friendRegistryID END) as ingame_count,
					COUNT(DISTINCT CASE WHEN fr.status > 0 THEN gm.friendRegistryID END) as online_count
				FROM friends_group_members gm
				LEFT JOIN friends_registry fr ON gm.friendRegistryID = fr.accountID
				WHERE gm.GroupID = :groupID AND (gm.relation = 3 OR gm.relation = 1)
			");
			$stmtStats->bindParam(':groupID', $groupID, PDO::PARAM_INT);
			$stmtStats->execute();
			$statsResult = $stmtStats->fetch(PDO::FETCH_ASSOC);
			$invite['member_count'] = $statsResult['member_count'];
			$invite['ingame_count'] = $statsResult['ingame_count'];
			$invite['online_count'] = $statsResult['online_count'];
		} catch (PDOException $e) {
			$invite['member_count'] = 0;
			$invite['ingame_count'] = 0;
			$invite['online_count'] = 0;
		}

		// Get chatting count from chatrooms_registry
		try {
			if (isset($groupData) && isset($groupData['associated_chatid']) && $groupData['associated_chatid'] > 0) {
				$stmtChat = $pdo->prepare("SELECT COALESCE(current_usercount, 0) as chatting_count FROM chatrooms_registry WHERE UniqueID = :chatID");
				$stmtChat->bindParam(':chatID', $groupData['associated_chatid'], PDO::PARAM_INT);
				$stmtChat->execute();
				$chatResult = $stmtChat->fetch(PDO::FETCH_ASSOC);
				$invite['chatting_count'] = $chatResult ? $chatResult['chatting_count'] : 0;
			} else {
				$invite['chatting_count'] = 0;
			}
		} catch (PDOException $e) {
			$invite['chatting_count'] = 0;
		}

		// Count friends in this group
		try {
			$stmtFriends = $pdo->prepare("
				SELECT COUNT(*) as cnt FROM friends_group_members gm
				INNER JOIN friends_friendslist fl ON gm.friendRegistryID = fl.friendsaccountID
				WHERE gm.GroupID = :groupID AND (gm.relation = 3 OR gm.relation = 1)
				AND fl.friendRegistryID = :myID AND fl.relationship = 3
			");
			$stmtFriends->bindParam(':groupID', $groupID, PDO::PARAM_INT);
			$stmtFriends->bindParam(':myID', $ProfileUserID, PDO::PARAM_INT);
			$stmtFriends->execute();
			$friendsResult = $stmtFriends->fetch(PDO::FETCH_ASSOC);
			$invite['friends_in_group'] = $friendsResult['cnt'];
		} catch (PDOException $e) {
			$invite['friends_in_group'] = 0;
		}

		// Get who invited (from inviterfriendRegistryID column)
		if (isset($row['inviterfriendRegistryID']) && $row['inviterfriendRegistryID'] > 0) {
			$inviterRegistry = UserFriendRegistry($row['inviterfriendRegistryID']);
			if (isset($inviterRegistry)) {
				$invite['invited_by_name'] = $inviterRegistry['nickname'];
				$invite['invited_by_steamid'] = accountIdToSteamID64($row['inviterfriendRegistryID']);
			} else {
				$invite['invited_by_name'] = null;
				$invite['invited_by_steamid'] = null;
			}
		} else {
			$invite['invited_by_name'] = null;
			$invite['invited_by_steamid'] = null;
		}

		$PendingGroupInvites[] = $invite;
	}
} catch (PDOException $e) {
	error_log('Error getting group invites: ' . $e->getMessage());
}

$TotalInvites = count($PendingFriendInvites) + count($PendingGroupInvites);

$PageVariables['PendingFriendInvites'] = $PendingFriendInvites;
$PageVariables['PendingGroupInvites'] = $PendingGroupInvites;
$PageVariables['TotalFriendInvites'] = count($PendingFriendInvites);
$PageVariables['TotalGroupInvites'] = count($PendingGroupInvites);
$PageVariables['TotalInvites'] = $TotalInvites;
?>
