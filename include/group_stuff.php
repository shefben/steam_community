<?php
// Group helper functions
// Provides utility functions for group operations

/**
 * Auto-create the community_group_history table if it doesn't exist.
 * Called once per request if group_stuff.php is loaded.
 */
function ensureGroupHistoryTable() {
	global $pdo;
	static $checked = false;
	if ($checked) return;
	$checked = true;
	
	try {
		$stmt = $pdo->query("SHOW TABLES LIKE 'community_group_history'");
		if ($stmt->rowCount() == 0) {
			$pdo->exec("
CREATE TABLE `community_group_history` (
  `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
  `GroupID` int(11) NOT NULL,
  `ActionType` int(11) NOT NULL,
  `UserID` int(11) NOT NULL,
  `TargetUserID` int(11) DEFAULT NULL,
  `Details` text DEFAULT NULL,
  `Date` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`UniqueID`),
  KEY `idx_group_date` (`GroupID`, `Date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");
		}
	} catch (PDOException $e) {
		error_log('Cannot create group history table: ' . $e->getMessage());
	}
}

// Run table check on include
ensureGroupHistoryTable();

/**
 * Log a group history event.
 *
 * ActionType values (matching Steam's icon naming):
 *   1  = New Member (joined)
 *   2  = Member Left
 *   3  = Member Kicked
 *   4  = Member Banned
 *   5  = Member Unbanned
 *   6  = Officer Added
 *   7  = Invite Sent
 *   8  = New Event
 *   9  = Event Edited
 *   10 = Event Deleted
 *   11 = Comment Added
 *   12 = New Announcement
 *   13 = Announcement Edited
 *   14 = Announcement Deleted
 *   15 = POTW Change
 *   16 = Web Links Change
 *   17 = Profile Change
 *   18 = Group Created
 *   19 = Permissions Change
 *   20 = Officer Removed
 *
 * @param int $groupID
 * @param int $actionType
 * @param int $userID - who performed the action
 * @param int|null $targetUserID - who was affected (optional)
 * @param string|null $details - additional info (optional)
 */
function logGroupHistory($groupID, $actionType, $userID, $targetUserID = null, $details = null) {
	global $pdo;
	
	try {
		$stmt = $pdo->prepare("
			INSERT INTO community_group_history (GroupID, ActionType, UserID, TargetUserID, Details)
			VALUES (:gid, :action, :uid, :target, :details)
		");
		$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
		$stmt->bindParam(':action', $actionType, PDO::PARAM_INT);
		$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
		$stmt->bindParam(':target', $targetUserID, PDO::PARAM_INT);
		$stmt->bindParam(':details', $details, PDO::PARAM_STR);
		$stmt->execute();
	} catch (PDOException $e) {
		error_log('Error logging group history: ' . $e->getMessage());
	}
}

/**
 * Get the history action type label for display.
 */
function getHistoryActionLabel($actionType) {
	$labels = array(
		1 => 'New Member',
		2 => 'Member Left',
		3 => 'Member Kicked',
		4 => 'Member Banned',
		5 => 'Member Unbanned',
		6 => 'Officer Added',
		7 => 'Invite Sent',
		8 => 'New Event',
		9 => 'Event Edited',
		10 => 'Event Deleted',
		11 => 'Comment Added',
		12 => 'New Announcement',
		13 => 'Announcement Edited',
		14 => 'Announcement Deleted',
		15 => 'POTW Change',
		16 => 'Web Links Change',
		17 => 'Profile Change',
		18 => 'Group Created',
		19 => 'Permissions Change',
		20 => 'Officer Removed',
	);
	return isset($labels[$actionType]) ? $labels[$actionType] : 'Unknown';
}

/**
 * Get the history icon filename for display.
 * Icons alternate between normal and 'b' variant for alternating rows.
 */
function getHistoryActionIcon($actionType, $isAlt = false) {
	$suffix = $isAlt ? 'b' : '';
	// Map actionTypes to the icon numbers Steam uses
	$iconMap = array(
		1 => '1',    // New Member
		2 => '2',    // Member Left
		3 => '3',    // Member Kicked
		4 => '4',    // Member Banned
		5 => '5',    // Member Unbanned
		6 => '6',    // Officer Added
		7 => '7',    // Invite Sent
		8 => '8',    // New Event
		9 => '8',    // Event Edited (same icon as new event)
		10 => '8',   // Event Deleted
		11 => '11',  // Comment Added
		12 => '12',  // New Announcement
		13 => '12',  // Announcement Edited
		14 => '12',  // Announcement Deleted
		15 => '15',  // POTW Change
		16 => '16',  // Web Links Change
		17 => '17',  // Profile Change
		18 => '1',   // Group Created (same icon as new member)
		19 => '17',  // Permissions Change
		20 => '6',   // Officer Removed
	);
	$iconNum = isset($iconMap[$actionType]) ? $iconMap[$actionType] : '1';
	return 'HistoryAction' . $iconNum . $suffix . '.gif';
}

/**
 * Check if user is an officer (relation=1) of the group.
 */
function isGroupOfficer($groupID, $userID) {
	global $pdo;
	try {
		$stmt = $pdo->prepare("SELECT relation FROM friends_group_members WHERE GroupID = :gid AND friendRegistryID = :uid AND relation = 1");
		$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
		$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
		$stmt->execute();
		return $stmt->rowCount() > 0;
	} catch (PDOException $e) {
		return false;
	}
}

/**
 * Generate pagination HTML for group pages.
 * Returns the paginator string with links.
 */
function groupPaginator($currentPage, $totalPages, $baseUrl) {
	if ($totalPages <= 1) {
		return '1';
	}
	
	$output = '';
	$range = 2;
	
	if ($currentPage >= 4) {
		$output .= '<a href="' . $baseUrl . '?P=1">1</a> ';
	}
	
	if ($currentPage > ($range + 2)) {
		$output .= ' ...';
	}
	
	for ($i = max(1, $currentPage - $range); $i <= min($totalPages, $currentPage + $range); $i++) {
		if ($i == $currentPage) {
			$output .= ' ' . $i . ' ';
		} else {
			$output .= '<a href="' . $baseUrl . '?P=' . $i . '">' . $i . '</a> ';
		}
	}
	
	if ($currentPage < ($totalPages - $range - 1)) {
		$output .= '... ';
	}
	
	if ($currentPage < $totalPages && ($currentPage + 1) < $totalPages && ($currentPage + $range) != $totalPages) {
		$output .= '<a href="' . $baseUrl . '?P=' . $totalPages . '">' . $totalPages . '</a>';
	}
	
	return $output;
}
?>
