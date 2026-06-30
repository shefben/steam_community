<?php
// Get groups the user belongs to (relation = 3 means member, relation = 1 means owner)
$UserGroups = array();
$PrimaryGroupID = null;
$PrimaryGroupData = null;

// Get the user's current primary group from friends_registry
if (isset($ProfileFriendRegistry['primary_groupID']) && $ProfileFriendRegistry['primary_groupID'] > 0) {
	$PrimaryGroupID = $ProfileFriendRegistry['primary_groupID'];
}

try {
	$stmt = $pdo->prepare("
	SELECT fg.UniqueID, fg.name, fg.abbreviated_name, fg.url, fg.avatar
	FROM friends_group_members fgm
	INNER JOIN friends_groups fg ON fgm.GroupID = fg.UniqueID
	WHERE fgm.friendRegistryID = :myID AND (fgm.relation = 3 OR fgm.relation = 1)
	ORDER BY fgm.UniqueID ASC
");
	$stmt->bindParam(':myID', $ProfileUserID, PDO::PARAM_INT);
	$stmt->execute();
	$UserGroups = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Error getting user groups: ' . $e->getMessage());
}

$TotalUserGroups = count($UserGroups);

// If user has groups but no primary group set, set the first group as primary
if ($TotalUserGroups > 0 && ($PrimaryGroupID === null || $PrimaryGroupID == 0)) {
	$PrimaryGroupID = $UserGroups[0]['UniqueID'];
	try {
		$stmtUpdate = $pdo->prepare("UPDATE friends_registry SET primary_groupID = :groupID WHERE accountID = :accountID");
		$stmtUpdate->bindParam(':groupID', $PrimaryGroupID, PDO::PARAM_INT);
		$stmtUpdate->bindParam(':accountID', $ProfileUserID, PDO::PARAM_INT);
		$stmtUpdate->execute();
	} catch (PDOException $e) {
		error_log('Error setting default primary group: ' . $e->getMessage());
	}
}

// Verify the primary group is still one the user belongs to
if ($PrimaryGroupID !== null && $TotalUserGroups > 0) {
	$found = false;
	foreach ($UserGroups as $group) {
		if ($group['UniqueID'] == $PrimaryGroupID) {
			$PrimaryGroupData = $group;
			$found = true;
			break;
		}
	}
	// If primary group is no longer valid, reset to first group
	if (!$found) {
		$PrimaryGroupID = $UserGroups[0]['UniqueID'];
		$PrimaryGroupData = $UserGroups[0];
		try {
			$stmtUpdate = $pdo->prepare("UPDATE friends_registry SET primary_groupID = :groupID WHERE accountID = :accountID");
			$stmtUpdate->bindParam(':groupID', $PrimaryGroupID, PDO::PARAM_INT);
			$stmtUpdate->bindParam(':accountID', $ProfileUserID, PDO::PARAM_INT);
			$stmtUpdate->execute();
		} catch (PDOException $e) {
			error_log('Error resetting primary group: ' . $e->getMessage());
		}
	}
}

// Build primary group avatar path
$PrimaryGroupAvatarPath = '';
if ($PrimaryGroupData !== null) {
	if (isset($PrimaryGroupData['avatar']) && $PrimaryGroupData['avatar'] != '') {
		$PrimaryGroupAvatarPath = $BasePath . '/steamcommunity/public/images/avatars/' . substr($PrimaryGroupData['avatar'], 0, 2) . '/' . $PrimaryGroupData['avatar'] . '_full.jpg';
	} else {
		$PrimaryGroupAvatarPath = $BasePath . '/steamcommunity/public/images/avatars/' . substr($default_avatar, 0, 2) . '/' . $default_avatar . '_full.jpg';
	}
}

$PageVariables['UserGroups'] = $UserGroups;
$PageVariables['TotalUserGroups'] = $TotalUserGroups;
$PageVariables['PrimaryGroupID'] = $PrimaryGroupID;
$PageVariables['PrimaryGroupData'] = $PrimaryGroupData;
$PageVariables['PrimaryGroupAvatarPath'] = $PrimaryGroupAvatarPath;
?>
