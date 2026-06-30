<?php
require_once(dirname(__DIR__) . '/include/global.php');
require_once($RootPath . '/include/global_profile.php');

// ===== Auto-create admin tables =====

// community_administrators
try {
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_administrators'");
	if ($stmt->rowCount() == 0) {
		$pdo->exec("
CREATE TABLE `community_administrators` (
  `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
  `UserID` int(11) NOT NULL,
  `Role` tinyint NOT NULL DEFAULT 2,
  `AddedBy` int(11) DEFAULT NULL,
  `AddedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `LastLogin` datetime DEFAULT NULL,
  `IsActive` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`UniqueID`),
  UNIQUE KEY `UserID` (`UserID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");
	}
} catch (PDOException $e) {
	error_log('Cannot create community_administrators table: ' . $e->getMessage());
}

// community_site_settings
try {
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_site_settings'");
	if ($stmt->rowCount() == 0) {
		$pdo->exec("
CREATE TABLE `community_site_settings` (
  `SettingKey` varchar(100) NOT NULL,
  `SettingValue` text NOT NULL,
  `SettingType` varchar(20) NOT NULL DEFAULT 'string',
  `Category` varchar(50) NOT NULL DEFAULT 'general',
  `Description` varchar(255) DEFAULT '',
  `UpdatedBy` int(11) DEFAULT NULL,
  `UpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`SettingKey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");

		// Insert default settings
		$pdo->exec("
INSERT INTO `community_site_settings` (`SettingKey`, `SettingValue`, `SettingType`, `Category`, `Description`) VALUES
('site_name', 'Steam Community', 'string', 'general', 'The name of the site displayed in headers'),
('maintenance_mode', '0', 'bool', 'general', 'Enable maintenance mode to block non-admin access'),
('registration_enabled', '1', 'bool', 'general', 'Allow new user registrations'),
('disable_auto_login', '0', 'bool', 'security', 'Disable seamless client login'),
('use_onetime', '1', 'bool', 'security', 'Require one-time password for client sessions'),
('public_api_enabled', '1', 'bool', 'security', 'Enable public API endpoints'),
('group_creation_enabled', '1', 'bool', 'general', 'Allow users to create new groups'),
('profile_comments_enabled', '1', 'bool', 'general', 'Allow profile comments site-wide'),
('active_theme', 'skin_1', 'string', 'theme', 'Currently active CSS theme directory');");
	}
} catch (PDOException $e) {
	error_log('Cannot create community_site_settings table: ' . $e->getMessage());
}

// community_admin_log
try {
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_admin_log'");
	if ($stmt->rowCount() == 0) {
		$pdo->exec("
CREATE TABLE `community_admin_log` (
  `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
  `AdminUserID` int(11) NOT NULL,
  `ActionType` varchar(50) NOT NULL,
  `TargetType` varchar(50) DEFAULT NULL,
  `TargetID` varchar(100) DEFAULT NULL,
  `Details` text DEFAULT NULL,
  `IPAddress` varchar(45) DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`UniqueID`),
  KEY `idx_admin` (`AdminUserID`),
  KEY `idx_action` (`ActionType`),
  KEY `idx_created` (`CreatedAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");
	}
} catch (PDOException $e) {
	error_log('Cannot create community_admin_log table: ' . $e->getMessage());
}

// community_themes
try {
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_themes'");
	if ($stmt->rowCount() == 0) {
		$pdo->exec("
CREATE TABLE `community_themes` (
  `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
  `ThemeName` varchar(100) NOT NULL,
  `DirectoryName` varchar(100) NOT NULL,
  `Description` text DEFAULT NULL,
  `IsActive` tinyint(1) NOT NULL DEFAULT 0,
  `CreatedBy` int(11) DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`UniqueID`),
  UNIQUE KEY `DirectoryName` (`DirectoryName`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");

		// Register default themes
		$pdo->exec("INSERT INTO `community_themes` (`ThemeName`, `DirectoryName`, `Description`, `IsActive`) VALUES
			('2008-2010 Classic', 'skin_1', 'The 2008-2010 Steam Community dark theme — wider layout, green accents, no-underline links.', 1),
			('2007 Classic', 'skin_2007', 'The original 2007 Steam Community theme — narrower layout, blue-grey background, underlined links.', 0);");
	} else {
		// Migration: remove skin_2008, rename skin_1 to 2008-2010 Classic
		$pdo->exec("DELETE FROM `community_themes` WHERE `DirectoryName` = 'skin_2008'");
		$pdo->exec("UPDATE `community_themes` SET `ThemeName` = '2008-2010 Classic', `Description` = 'The 2008-2010 Steam Community dark theme — wider layout, green accents, no-underline links.' WHERE `DirectoryName` = 'skin_1' AND `ThemeName` = '2009 Classic'");
		$pdo->exec("UPDATE `community_themes` SET `Description` = 'The original 2007 Steam Community theme — narrower layout, blue-grey background, underlined links.' WHERE `DirectoryName` = 'skin_2007' AND `ThemeName` = '2007 Classic'");
	}
} catch (PDOException $e) {
	error_log('Cannot create community_themes table: ' . $e->getMessage());
}

// community_game_group_avatars
try {
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_game_group_avatars'");
	if ($stmt->rowCount() == 0) {
		$pdo->exec("
CREATE TABLE `community_game_group_avatars` (
  `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
  `GroupID` int(11) NOT NULL,
  `AvatarHash` varchar(40) NOT NULL,
  `SortOrder` int(11) NOT NULL DEFAULT 0,
  `AddedBy` int(11) DEFAULT NULL,
  `AddedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`UniqueID`),
  KEY `idx_group` (`GroupID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");
	}
} catch (PDOException $e) {
	error_log('Cannot create community_game_group_avatars table: ' . $e->getMessage());
}

// community_game_group_art
try {
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_game_group_art'");
	if ($stmt->rowCount() == 0) {
		$pdo->exec("
CREATE TABLE `community_game_group_art` (
  `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
  `GroupID` int(11) NOT NULL,
  `ImageHash` varchar(40) NOT NULL,
  `AppID` int(11) NOT NULL DEFAULT 0,
  `SortOrder` int(11) NOT NULL DEFAULT 0,
  `AddedBy` int(11) DEFAULT NULL,
  `AddedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`UniqueID`),
  KEY `idx_group` (`GroupID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");
	}
} catch (PDOException $e) {
	error_log('Cannot create community_game_group_art table: ' . $e->getMessage());
}

// Schema migration: add is_locked, is_closed, closed_reason to friends_groups
try {
	$stmt = $pdo->query("SHOW COLUMNS FROM friends_groups LIKE 'is_locked'");
	if ($stmt->rowCount() == 0) {
		$pdo->exec("ALTER TABLE friends_groups ADD COLUMN `is_locked` TINYINT(1) NOT NULL DEFAULT 0");
		$pdo->exec("ALTER TABLE friends_groups ADD COLUMN `is_closed` TINYINT(1) NOT NULL DEFAULT 0");
		$pdo->exec("ALTER TABLE friends_groups ADD COLUMN `closed_reason` TEXT DEFAULT NULL");
		$pdo->exec("ALTER TABLE friends_groups ADD COLUMN `game_appid` INT DEFAULT NULL");
		$pdo->exec("ALTER TABLE friends_groups ADD COLUMN `game_logo_hash` VARCHAR(40) DEFAULT NULL");
	}
} catch (PDOException $e) {
	error_log('Cannot alter friends_groups table: ' . $e->getMessage());
}

// Schema migration: add is_locked, is_closed, closed_reason to community_profile
try {
	$stmt = $pdo->query("SHOW COLUMNS FROM community_profile LIKE 'is_locked'");
	if ($stmt->rowCount() == 0) {
		$pdo->exec("ALTER TABLE community_profile ADD COLUMN `is_locked` TINYINT(1) NOT NULL DEFAULT 0");
		$pdo->exec("ALTER TABLE community_profile ADD COLUMN `is_closed` TINYINT(1) NOT NULL DEFAULT 0");
		$pdo->exec("ALTER TABLE community_profile ADD COLUMN `closed_reason` TEXT DEFAULT NULL");
	}
} catch (PDOException $e) {
	error_log('Cannot alter community_profile table: ' . $e->getMessage());
}

// ===== Auth includes =====
require_once($RootPath . '/include/admin/admin_auth.php');
require_once($RootPath . '/include/admin/admin_functions.php');

// ===== Admin bootstrap: auto-promote first logged-in user if no admins exist =====
$adminCount = 0;
try {
$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM community_administrators");
$adminCount = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
} catch (PDOException $e) {
error_log('Error counting admins: ' . $e->getMessage());
}

if ($adminCount == 0) {
if ($IsLoggedIn && isset($_SESSION['my_userid'])) {
 // Auto-promote this user to SuperAdmin
 try {
 $stmt = $pdo->prepare("INSERT INTO community_administrators (UserID, Role, AddedBy, LastLogin) VALUES (:uid, 1, NULL, NOW())");
 $stmt->bindParam(':uid', $_SESSION['my_userid'], PDO::PARAM_INT);
 $stmt->execute();
 logAdminAction($_SESSION['my_userid'], 'admin_bootstrap', 'user', $_SESSION['my_userid'], 'First user auto-promoted to SuperAdmin');
 } catch (PDOException $e) {
 error_log('Error bootstrapping admin: ' . $e->getMessage());
 }
} else {
 // Not logged in, show message
 $PageVariables = array();
 $PageVariables['IsLoggedIn'] = false;
 $PageVariables['PageTitle'] = 'Admin Panel - Login Required';
 $PageVariables['AdminMessage'] = 'You must be logged in to access the admin panel. The first logged-in user will be automatically promoted to Super Administrator.';
 echo $twig->render('admin/admin_login_required.html.twig', $PageVariables);
 exit;
}
}

// ===== Access check =====
if (!$IsLoggedIn) {
	$PageVariables = array();
	$PageVariables['IsLoggedIn'] = false;
	$PageVariables['PageTitle'] = 'Admin Panel - Login Required';
	$PageVariables['AdminMessage'] = 'You must be logged in to access the admin panel.';
	echo $twig->render('admin/admin_login_required.html.twig', $PageVariables);
	exit;
}

if (!isAdmin()) {
	$PageVariables = array();
	$PageVariables['IsLoggedIn'] = $IsLoggedIn;
	$PageVariables['MySteamID'] = $MyID;
	$PageVariables['PageTitle'] = 'Admin Panel - Access Denied';
	$PageVariables['AdminMessage'] = 'You do not have permission to access the admin panel.';
	echo $twig->render('admin/admin_access_denied.html.twig', $PageVariables);
	exit;
}

// Update last login
try {
	$stmt = $pdo->prepare("UPDATE community_administrators SET LastLogin = NOW() WHERE UserID = :uid");
	$stmt->bindParam(':uid', $_SESSION['my_userid'], PDO::PARAM_INT);
	$stmt->execute();
} catch (PDOException $e) {
	error_log('Error updating admin last login: ' . $e->getMessage());
}

// ===== Action dispatch =====
$action = isset($_GET['action']) ? $_GET['action'] : 'dashboard';
$subaction = isset($_GET['subaction']) ? $_GET['subaction'] : '';

// Common page variables
$PageVariables = array();
$PageVariables['IsLoggedIn'] = $IsLoggedIn;
$PageVariables['MySteamID'] = $MyID;
$PageVariables['MyUserID'] = isset($_SESSION['my_userid']) ? $_SESSION['my_userid'] : 0;
$PageVariables['AdminRole'] = getAdminRole();
$PageVariables['AdminRoleName'] = getAdminRoleName();
$PageVariables['IsSuperAdmin'] = isSuperAdmin();
$PageVariables['CurrentAction'] = $action;
$PageVariables['CurrentSubAction'] = $subaction;

// Get admin's nickname for display
$adminNickname = 'Admin';
$adminFR = UserFriendRegistry($_SESSION['my_userid']);
if ($adminFR) {
	$adminNickname = $adminFR['nickname'];
}
$PageVariables['AdminNickname'] = $adminNickname;

switch ($action) {
	case 'dashboard':
		require($RootPath . '/include/admin/dashboard.php');
		break;
	case 'users':
		require($RootPath . '/include/admin/users.php');
		break;
	case 'user_edit':
		require($RootPath . '/include/admin/user_edit.php');
		break;
	case 'user_ban':
		require($RootPath . '/include/admin/user_ban.php');
		break;
	case 'user_comments':
		require($RootPath . '/include/admin/user_comments.php');
		break;
	case 'user_stats':
		require($RootPath . '/include/admin/user_stats.php');
		break;
	case 'groups':
		require($RootPath . '/include/admin/groups.php');
		break;
	case 'group_edit':
		require($RootPath . '/include/admin/group_edit.php');
		break;
	case 'group_members':
		require($RootPath . '/include/admin/group_members.php');
		break;
	case 'group_content':
		require($RootPath . '/include/admin/group_content.php');
		break;
	case 'group_delete':
		require($RootPath . '/include/admin/group_delete.php');
		break;
	case 'comments':
		require($RootPath . '/include/admin/comments.php');
		break;
	case 'announcements':
		require($RootPath . '/include/admin/announcements.php');
		break;
	case 'events':
		require($RootPath . '/include/admin/events.php');
		break;
	case 'reports':
		require($RootPath . '/include/admin/reports.php');
		break;
	case 'settings':
		require($RootPath . '/include/admin/settings.php');
		break;
	case 'settings_database':
		require($RootPath . '/include/admin/settings_database.php');
		break;
	case 'settings_features':
		require($RootPath . '/include/admin/settings_features.php');
		break;
	case 'admins':
		require($RootPath . '/include/admin/admins.php');
		break;
	case 'admin_add':
		require($RootPath . '/include/admin/admin_add.php');
		break;
	case 'admin_roles':
		require($RootPath . '/include/admin/admin_roles.php');
		break;
	case 'audit_log':
		require($RootPath . '/include/admin/audit_log.php');
		break;
	case 'audit_export':
		require($RootPath . '/include/admin/audit_export.php');
		break;
	case 'themes':
		require($RootPath . '/include/admin/themes.php');
		break;
	case 'theme_switch':
		require($RootPath . '/include/admin/theme_switch.php');
		break;
	case 'theme_register':
		require($RootPath . '/include/admin/theme_register.php');
		break;
	case 'statistics':
		require($RootPath . '/include/admin/statistics.php');
		break;
	case 'ip_logging':
		require($RootPath . '/include/admin/ip_logging.php');
		break;
	case 'maintenance_scheduler':
		require($RootPath . '/include/admin/maintenance_scheduler.php');
		break;
	case 'widgets':
		require($RootPath . '/include/admin/widgets.php');
		break;
	case 'user_moderation':
		require($RootPath . '/include/admin/user_moderation.php');
		break;
	case 'group_moderation':
		require($RootPath . '/include/admin/group_moderation.php');
		break;
	case 'official_groups':
		require($RootPath . '/include/admin/official_groups.php');
		break;
	case 'game_avatars':
		require($RootPath . '/include/admin/game_avatars.php');
		break;
	case 'game_art':
		require($RootPath . '/include/admin/game_art.php');
		break;
	default:
		require($RootPath . '/include/admin/dashboard.php');
		break;
}
?>
