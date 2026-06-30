<?php
// Get groups the user belongs to (relation = 3 means member, relation = 1 means owner).
$PrimaryGroup = null;
$NonOfficialGroups = array();
$OfficialGroups = array();

$PrimaryGroupID = null;
if (isset($ProfileFriendRegistry['primary_groupID']) && $ProfileFriendRegistry['primary_groupID'] > 0) {
	$PrimaryGroupID = (int)$ProfileFriendRegistry['primary_groupID'];
}

function BuildProfileGroupData($row, $default_avatar, $ProfileUserID)
{
	$group = array();
	$group['groupID'] = (int)$row['UniqueID'];
	$group['name'] = $row['name'];
	$group['url'] = isset($row['url']) ? $row['url'] : '';
	$group['abbreviated_name'] = isset($row['abbreviated_name']) ? $row['abbreviated_name'] : '';
	$group['is_public'] = isset($row['is_public']) ? (int)$row['is_public'] : 1;
	$group['is_official'] = isset($row['is_official']) ? (int)$row['is_official'] : 0;
	$group['summary'] = isset($row['summary']) ? $row['summary'] : '';
	$group['member_count'] = isset($row['member_count']) ? (int)$row['member_count'] : 0;
	$group['online_count'] = isset($row['online_count']) ? (int)$row['online_count'] : 0;
	$group['ingame_count'] = isset($row['ingame_count']) ? (int)$row['ingame_count'] : 0;
	$group['chatting_count'] = isset($row['chatting_count']) ? (int)$row['chatting_count'] : 0;
	$group['associated_chatid'] = isset($row['associated_chatid']) ? $row['associated_chatid'] : '';
	$group['game_appid'] = isset($row['game_appid']) ? (int)$row['game_appid'] : 0;
	$group['game_logo_hash'] = isset($row['game_logo_hash']) ? $row['game_logo_hash'] : '';

	if (isset($row['avatar']) && $row['avatar'] != '') {
		$group['avatar'] = substr($row['avatar'], 0, 2) . '/' . $row['avatar'];
	} else {
		$group['avatar'] = substr($default_avatar, 0, 2) . '/' . $default_avatar;
	}

	$ownerID = isset($row['owner_accountID']) ? (int)$row['owner_accountID'] : 0;
	$relation = isset($row['relation']) ? (int)$row['relation'] : 0;
	$group['is_admin'] = ($relation == 1 || $ownerID == $ProfileUserID);

	return $group;
}

function SaveProfilePrimaryGroup($pdo, $ProfileUserID, $PrimaryGroupID)
{
	try {
		$stmtUpdate = $pdo->prepare("UPDATE friends_registry SET primary_groupID = :groupID WHERE accountID = :accountID");
		$stmtUpdate->bindParam(':groupID', $PrimaryGroupID, PDO::PARAM_INT);
		$stmtUpdate->bindParam(':accountID', $ProfileUserID, PDO::PARAM_INT);
		$stmtUpdate->execute();
	} catch (PDOException $e) {
		error_log('Error saving primary group: ' . $e->getMessage());
	}
}

try {
	$groupColumns = array();
	$stmtColumns = $pdo->query("SHOW COLUMNS FROM friends_groups");
	foreach ($stmtColumns->fetchAll(PDO::FETCH_ASSOC) as $column) {
		$groupColumns[$column['Field']] = true;
	}

	$isOfficialSelect = isset($groupColumns['is_official']) ? 'fg.is_official' : '0';
	$gameAppIDSelect = isset($groupColumns['game_appid']) ? 'fg.game_appid' : '0';
	$gameLogoHashSelect = isset($groupColumns['game_logo_hash']) ? 'fg.game_logo_hash' : "''";

	$stmt = $pdo->prepare("
		SELECT
			fg.UniqueID,
			fg.name,
			fg.abbreviated_name,
			fg.url,
			fg.avatar,
			fg.summary,
			fg.is_public,
			$isOfficialSelect as is_official,
			fg.owner_accountID,
			fg.associated_chatid,
			$gameAppIDSelect as game_appid,
			$gameLogoHashSelect as game_logo_hash,
			fgm.relation,
			COUNT(DISTINCT fgm2.friendRegistryID) as member_count,
			COUNT(DISTINCT CASE WHEN fr.status > 0 THEN fgm2.friendRegistryID END) as online_count,
			COUNT(DISTINCT CASE WHEN fr.status >= 2 THEN fgm2.friendRegistryID END) as ingame_count,
			COUNT(DISTINCT cm.friendRegistryID) as chatting_count
		FROM friends_group_members fgm
		INNER JOIN friends_groups fg ON fgm.GroupID = fg.UniqueID
		LEFT JOIN friends_group_members fgm2 ON fg.UniqueID = fgm2.GroupID AND (fgm2.relation = 3 OR fgm2.relation = 1)
		LEFT JOIN friends_registry fr ON fgm2.friendRegistryID = fr.accountID
		LEFT JOIN chatroom_members cm ON fg.associated_chatid = cm.chatRoomID
		WHERE fgm.friendRegistryID = :myID AND (fgm.relation = 3 OR fgm.relation = 1)
		GROUP BY fg.UniqueID
		ORDER BY fgm.UniqueID ASC
	");
	$stmt->bindParam(':myID', $ProfileUserID, PDO::PARAM_INT);
	$stmt->execute();
	$groupRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

	if (count($groupRows) > 0) {
		$hasPrimaryMembership = false;
		foreach ($groupRows as $row) {
			if ($PrimaryGroupID !== null && (int)$row['UniqueID'] == $PrimaryGroupID) {
				$hasPrimaryMembership = true;
				break;
			}
		}

		if ($PrimaryGroupID === null || $PrimaryGroupID == 0 || !$hasPrimaryMembership) {
			$PrimaryGroupID = (int)$groupRows[0]['UniqueID'];
			SaveProfilePrimaryGroup($pdo, $ProfileUserID, $PrimaryGroupID);
		}
	}

	foreach ($groupRows as $row) {
		$group = BuildProfileGroupData($row, $default_avatar, $ProfileUserID);

		if ((int)$row['UniqueID'] == $PrimaryGroupID) {
			$PrimaryGroup = $group;
		} elseif ((int)$row['is_official'] == 1) {
			$OfficialGroups[] = $group;
		} else {
			$NonOfficialGroups[] = $group;
		}
	}
} catch (PDOException $e) {
	error_log('Error getting groups: ' . $e->getMessage());
}

$TotalGroups = ($PrimaryGroup !== null ? 1 : 0) + count($NonOfficialGroups);
$TotalOfficialGroups = count($OfficialGroups);

$PageVariables['PrimaryGroup'] = $PrimaryGroup;
$PageVariables['NonOfficialGroups'] = $NonOfficialGroups;
$PageVariables['OfficialGroups'] = $OfficialGroups;
$PageVariables['TotalGroups'] = $TotalGroups;
$PageVariables['TotalOfficialGroups'] = $TotalOfficialGroups;
?>
