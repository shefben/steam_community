<?php
function escape_php_single_quote($value) {
	$value = str_replace('\\', '\\\\', $value);
	return str_replace('\'', '\\\'', $value);
}

function replace_assignment($contents, $varName, $value, $quoteValue) {
	$pattern = '/^\$' . preg_quote($varName, '/') . '\s*=\s*[^;]*;(\s*\/\/.*)?$/m';
	$replacementValue = $quoteValue ? "'" . escape_php_single_quote($value) . "'" : $value;
	$replacement = '$' . $varName . ' = ' . $replacementValue . ';$1';

	$updated = preg_replace($pattern, $replacement, $contents, 1);
	if ($updated === null) {
		return [false, $contents];
	}

	return [$updated !== $contents, $updated];
}

function read_assigned_string($contents, $varName, $fallback = '') {
	if (preg_match('/^\$' . preg_quote($varName, '/') . '\s*=\s*\'([^\']*)\';/m', $contents, $matches)) {
		return $matches[1];
	}

	return $fallback;
}

function read_timezone($contents, $fallback = 'Europe/London') {
	if (preg_match('/date_default_timezone_set\(\s*\'([^\']+)\'\s*\);/m', $contents, $matches)) {
		return $matches[1];
	}

	return $fallback;
}

function run_sql_file($pdo, $path, $isGzip = false) {
	if (!file_exists($path)) {
		return 'Missing SQL file: ' . $path;
	}

	$handle = $isGzip ? gzopen($path, 'rb') : fopen($path, 'rb');
	if (!$handle) {
		return 'Unable to open SQL file: ' . $path;
	}

	$statement = '';

	while (true) {
		$line = $isGzip ? gzgets($handle) : fgets($handle);
		if ($line === false) {
			break;
		}

		$trim = trim($line);
		if ($trim === '') {
			continue;
		}

		// Skip SQL line comments. /* ... */ blocks (including conditional /*! ... */
		// statements that toggle FOREIGN_KEY_CHECKS) are passed through to MySQL.
		if (strpos($trim, '--') === 0) {
			continue;
		}

		$statement .= $line;
		if (preg_match('/;\s*$/', $trim)) {
			$pdo->exec($statement);
			$statement = '';
		}
	}

	if (trim($statement) !== '') {
		$pdo->exec($statement);
	}

	if ($isGzip) {
		gzclose($handle);
	} else {
		fclose($handle);
	}

	return null;
}

function table_exists($pdo, $table) {
	$stmt = $pdo->prepare(
		'SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :name LIMIT 1'
	);
	$stmt->execute([':name' => $table]);
	return $stmt->fetchColumn() !== false;
}

function column_exists($pdo, $table, $column) {
$stmt = $pdo->prepare(
'SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :col LIMIT 1'
);
$stmt->execute([':table' => $table, ':col' => $column]);
return $stmt->fetchColumn() !== false;
}

function create_login_digest($password) {
$salt = random_bytes(8);
$digest = sha1(substr($salt, 0, 4) . $password . substr($salt, 4), true);

return [
'salt' => bin2hex($salt),
'digest' => substr(bin2hex($digest), 0, -8),
];
}

function insert_if_column_exists(&$columns, &$params, $pdo, $table, $column, $value) {
if (!column_exists($pdo, $table, $column)) {
 return;
}

$param = ':p' . count($params);
$columns[$column] = $param;
$params[$param] = $value;
}

function create_installer_admin($pdo, $adminUsername, $adminPassword) {
if (!table_exists($pdo, 'userregistry')) {
 return 'Missing userregistry table. Import the base server database before running the community installer.';
}
if (!table_exists($pdo, 'friends_registry')) {
 return 'Missing friends_registry table. Import the base community tables before running the installer.';
}
if (!table_exists($pdo, 'community_profile')) {
 return 'Missing community_profile table. Import community_tables.sql before running the installer.';
}

$stmt = $pdo->prepare('SELECT UniqueID FROM userregistry WHERE UniqueUserName = :username LIMIT 1');
$stmt->execute([':username' => $adminUsername]);
if ($stmt->fetchColumn() !== false) {
 return 'Admin username already exists. Choose a different admin username.';
}

$login = create_login_digest($adminPassword);
$email = $adminUsername . '@localhost';
$created = date('m/d/Y H:i:s');
$now = date('Y-m-d H:i:s');

try {
 $pdo->beginTransaction();

 $columns = [];
 $params = [];
 insert_if_column_exists($columns, $params, $pdo, 'userregistry', 'UniqueUserName', $adminUsername);
 insert_if_column_exists($columns, $params, $pdo, 'userregistry', 'Email', $email);
 insert_if_column_exists($columns, $params, $pdo, 'userregistry', 'AccountEmailAddress', $email);
 insert_if_column_exists($columns, $params, $pdo, 'userregistry', 'PassphraseSalt', $login['salt']);
 insert_if_column_exists($columns, $params, $pdo, 'userregistry', 'SaltedPassphraseDigest', $login['digest']);
 insert_if_column_exists($columns, $params, $pdo, 'userregistry', 'AccountCreationTime', $created);
 insert_if_column_exists($columns, $params, $pdo, 'userregistry', 'DerivedSubscribedAppsRecord', '');
 insert_if_column_exists($columns, $params, $pdo, 'userregistry', 'IsBanned', 0);
 insert_if_column_exists($columns, $params, $pdo, 'userregistry', 'Banned', 0);

 $required = ['UniqueUserName', 'PassphraseSalt', 'SaltedPassphraseDigest'];
 foreach ($required as $requiredColumn) {
 if (!isset($columns[$requiredColumn])) {
  try { $pdo->rollBack(); } catch (PDOException $ignored) {}
  return 'userregistry is missing required column ' . $requiredColumn . '.';
 }
 }

 $sql = 'INSERT INTO userregistry (`' . implode('`, `', array_keys($columns)) . '`) VALUES (' . implode(', ', array_values($columns)) . ')';
 $stmt = $pdo->prepare($sql);
 $stmt->execute($params);
 $adminUserID = (int)$pdo->lastInsertId();
 if ($adminUserID <= 0) {
 $stmt = $pdo->prepare('SELECT UniqueID FROM userregistry WHERE UniqueUserName = :username LIMIT 1');
 $stmt->execute([':username' => $adminUsername]);
 $adminUserID = (int)$stmt->fetchColumn();
 }
 if ($adminUserID <= 0) {
 try { $pdo->rollBack(); } catch (PDOException $ignored) {}
 return 'Unable to determine the new admin user ID.';
 }

 $stmt = $pdo->prepare('INSERT INTO friends_registry (accountID, nickname, status, last_login) VALUES (:uid, :nickname, 0, :last_login)');
 $stmt->execute([
 ':uid' => $adminUserID,
 ':nickname' => $adminUsername,
 ':last_login' => $now,
 ]);

 $steamID = account_id_to_steamid64($adminUserID);
 $stmt = $pdo->prepare("INSERT INTO community_profile (friendRegistryID, real_name, headLine, summary, profile_url, country, state, city, website_title1, website_url1, website_title2, website_url2, website_title3, website_url3, avatarID, profile_visibility, comment_permissions) VALUES (:uid, '', '', 'No information given.', :profile_url, '', '', '', '', '', '', '', '', '', '', 0, 0)");
 $stmt->execute([
 ':uid' => $adminUserID,
 ':profile_url' => (string)$steamID,
 ]);

 $stmt = $pdo->prepare('INSERT INTO community_administrators (UserID, Role, AddedBy, LastLogin, IsActive) VALUES (:uid, 1, NULL, NOW(), 1)');
 $stmt->execute([':uid' => $adminUserID]);

 $stmt = $pdo->prepare("INSERT INTO community_admin_log (AdminUserID, ActionType, TargetType, TargetID, Details, IPAddress) VALUES (:uid, 'installer_admin_create', 'user', :target, 'Installer-created Super Admin account', :ip)");
 $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
 $stmt->execute([
 ':uid' => $adminUserID,
 ':target' => (string)$adminUserID,
 ':ip' => $ip,
 ]);

 $pdo->commit();
 return null;
} catch (PDOException $e) {
 try { $pdo->rollBack(); } catch (PDOException $ignored) {}
 return 'Could not create installer admin: ' . $e->getMessage();
}
}

function account_id_to_steamid64($accountId) {
$universe = 1;
$accountType = 1;
$instance = 1;
$accountId = ($accountId * 2);
return ($universe << 56) | ($accountType << 52) | ($instance << 32) | $accountId;
}

function create_community_tables($pdo) {
$schemas = [
	'community_abuse_reports' => "CREATE TABLE IF NOT EXISTS `community_abuse_reports` (
 `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
 `ReporterUserID` int(11) NOT NULL,
 `PageType` varchar(50) NOT NULL,
 `TypeID` varchar(100) NOT NULL,
 `AbuseType` varchar(100) DEFAULT NULL,
 `AbuseDescription` text DEFAULT NULL,
 `Status` tinyint NOT NULL DEFAULT 0,
 `ReviewedBy` int(11) DEFAULT NULL,
 `ReviewedAt` datetime DEFAULT NULL,
 `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`UniqueID`),
 KEY `idx_status` (`Status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci",
	'community_admin_log' => "CREATE TABLE IF NOT EXISTS `community_admin_log` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci",
	'community_admin_widgets' => "CREATE TABLE IF NOT EXISTS `community_admin_widgets` (
 `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
 `WidgetKey` varchar(100) NOT NULL,
 `WidgetTitle` varchar(200) NOT NULL,
 `WidgetType` varchar(50) NOT NULL DEFAULT 'stats',
 `WidgetQuery` text DEFAULT NULL,
 `WidgetConfig` text DEFAULT NULL,
 `SortOrder` int(11) NOT NULL DEFAULT 0,
 `IsActive` tinyint(1) NOT NULL DEFAULT 1,
 `CreatedBy` int(11) DEFAULT NULL,
 `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`UniqueID`),
 UNIQUE KEY `WidgetKey` (`WidgetKey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci",
	'community_administrators' => "CREATE TABLE IF NOT EXISTS `community_administrators` (
 `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
 `UserID` int(11) NOT NULL,
 `Role` tinyint NOT NULL DEFAULT 2,
 `AddedBy` int(11) DEFAULT NULL,
 `AddedAt` timestamp NOT NULL DEFAULT current_timestamp(),
 `LastLogin` datetime DEFAULT NULL,
 `IsActive` tinyint(1) NOT NULL DEFAULT 1,
 PRIMARY KEY (`UniqueID`),
 UNIQUE KEY `UserID` (`UserID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci",
	'community_blotter_events' => "CREATE TABLE IF NOT EXISTS `community_blotter_events` (
 `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
 `UserID` int(11) NOT NULL,
 `EventType` varchar(50) NOT NULL,
 `TargetID` int(11) DEFAULT NULL,
 `TargetName` varchar(255) DEFAULT NULL,
 `ExtraData` text DEFAULT NULL,
 `Date` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`UniqueID`),
 KEY `idx_user_date` (`UserID`,`Date`),
 KEY `idx_eventtype` (`EventType`),
 KEY `idx_date` (`Date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci",
	'community_blotter_settings' => "CREATE TABLE IF NOT EXISTS `community_blotter_settings` (
 `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
 `UserID` int(11) NOT NULL,
 `friendadded` tinyint(1) NOT NULL DEFAULT 1,
 `achievementunlocked` tinyint(1) NOT NULL DEFAULT 1,
 `receivednewgame` tinyint(1) NOT NULL DEFAULT 1,
 `joinedgroup` tinyint(1) NOT NULL DEFAULT 1,
 `createsgroup` tinyint(1) NOT NULL DEFAULT 1,
 `addedgametowishlist` tinyint(1) NOT NULL DEFAULT 1,
 `recommendedgame` tinyint(1) NOT NULL DEFAULT 1,
 `screenshotpublished` tinyint(1) NOT NULL DEFAULT 1,
 `videopublished` tinyint(1) NOT NULL DEFAULT 1,
 `filefavorited` tinyint(1) NOT NULL DEFAULT 1,
 `postedannouncement` tinyint(1) NOT NULL DEFAULT 1,
 `scheduledevent` tinyint(1) NOT NULL DEFAULT 1,
 `selectednewpotw` tinyint(1) NOT NULL DEFAULT 1,
 `promotednewadmin` tinyint(1) NOT NULL DEFAULT 1,
 `receivesgroupcomment` tinyint(1) NOT NULL DEFAULT 1,
 `greenlightannouncement` tinyint(1) NOT NULL DEFAULT 1,
 `workshopannouncement` tinyint(1) NOT NULL DEFAULT 1,
 `followingpublishedugc` tinyint(1) NOT NULL DEFAULT 1,
 `taggedinscreenshot` tinyint(1) NOT NULL DEFAULT 1,
 PRIMARY KEY (`UniqueID`),
 UNIQUE KEY `idx_user` (`UserID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci",
	'community_externalauth' => "CREATE TABLE IF NOT EXISTS `community_externalauth` (
 `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
 `UserID` int(11) NOT NULL,
 `Hash` text NOT NULL,
 PRIMARY KEY (`UniqueID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci",
	'community_game_group_art' => "CREATE TABLE IF NOT EXISTS `community_game_group_art` (
 `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
 `GroupID` int(11) NOT NULL,
 `ImageHash` varchar(40) NOT NULL,
 `AppID` int(11) NOT NULL DEFAULT 0,
 `SortOrder` int(11) NOT NULL DEFAULT 0,
 `AddedBy` int(11) DEFAULT NULL,
 `AddedAt` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`UniqueID`),
 KEY `idx_group` (`GroupID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci",
	'community_game_group_avatars' => "CREATE TABLE IF NOT EXISTS `community_game_group_avatars` (
 `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
 `GroupID` int(11) NOT NULL,
 `AvatarHash` varchar(40) NOT NULL,
 `SortOrder` int(11) NOT NULL DEFAULT 0,
 `AddedBy` int(11) DEFAULT NULL,
 `AddedAt` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`UniqueID`),
 KEY `idx_group` (`GroupID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci",
	'community_group_announcements' => "CREATE TABLE IF NOT EXISTS `community_group_announcements` (
 `UniqueID` bigint(20) NOT NULL,
 `GroupID` int(11) NOT NULL,
 `Title` varchar(255) NOT NULL,
 `PostedBy` int(11) NOT NULL,
 `PublishDateTime` datetime NOT NULL DEFAULT current_timestamp(),
 `Description` text NOT NULL,
 PRIMARY KEY (`UniqueID`),
 KEY `idx_group_publish` (`GroupID`,`PublishDateTime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci",
	'community_group_comments' => "CREATE TABLE IF NOT EXISTS `community_group_comments` (
 `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
 `UserID` int(11) NOT NULL,
 `GroupID` int(11) NOT NULL,
 `Date` timestamp NOT NULL DEFAULT current_timestamp(),
 `Comment` text NOT NULL,
 PRIMARY KEY (`UniqueID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci",
	'community_group_events' => "CREATE TABLE IF NOT EXISTS `community_group_events` (
 `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
 `GroupID` int(11) NOT NULL,
 `EventName` varchar(255) NOT NULL,
 `EventType` varchar(50) NOT NULL DEFAULT 'OtherEvent',
 `Description` text NOT NULL,
 `Icon` varchar(255) NOT NULL,
 `StartDateTime` datetime NOT NULL,
 `CreatedBy` int(11) NOT NULL,
 `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`UniqueID`),
 KEY `idx_group_start` (`GroupID`,`StartDateTime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci",
	'community_group_history' => "CREATE TABLE IF NOT EXISTS `community_group_history` (
 `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
 `GroupID` int(11) NOT NULL,
 `ActionType` int(11) NOT NULL,
 `UserID` int(11) NOT NULL,
 `TargetUserID` int(11) DEFAULT NULL,
 `Details` text DEFAULT NULL,
 `Date` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`UniqueID`),
 KEY `idx_group_date` (`GroupID`,`Date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci",
	'community_ip_log' => "CREATE TABLE IF NOT EXISTS `community_ip_log` (
 `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
 `UserID` int(11) NOT NULL,
 `IPAddress` varchar(45) NOT NULL,
 `Action` varchar(50) NOT NULL DEFAULT 'login',
 `UserAgent` varchar(255) DEFAULT NULL,
 `Country` varchar(100) DEFAULT NULL,
 `City` varchar(100) DEFAULT NULL,
 `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`UniqueID`),
 KEY `idx_user` (`UserID`),
 KEY `idx_ip` (`IPAddress`),
 KEY `idx_created` (`CreatedAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci",
	'community_maintenance_schedule' => "CREATE TABLE IF NOT EXISTS `community_maintenance_schedule` (
 `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
 `StartDateTime` datetime NOT NULL,
 `EndDateTime` datetime DEFAULT NULL,
 `Reason` text DEFAULT NULL,
 `ShowCountdown` tinyint(1) NOT NULL DEFAULT 1,
 `IsActive` tinyint(1) NOT NULL DEFAULT 1,
 `CreatedBy` int(11) NOT NULL,
 `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`UniqueID`),
 KEY `idx_start` (`StartDateTime`),
 KEY `idx_active` (`IsActive`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci",
	'community_profile_comments' => "CREATE TABLE IF NOT EXISTS `community_profile_comments` (
 `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
 `UserID` int(11) NOT NULL,
 `ProfileID` int(11) NOT NULL,
 `Date` timestamp NOT NULL DEFAULT current_timestamp(),
 `Comment` text NOT NULL,
 PRIMARY KEY (`UniqueID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci",
	'community_site_settings' => "CREATE TABLE IF NOT EXISTS `community_site_settings` (
 `SettingKey` varchar(100) NOT NULL,
 `SettingValue` text NOT NULL,
 `SettingType` varchar(20) NOT NULL DEFAULT 'string',
 `Category` varchar(50) NOT NULL DEFAULT 'general',
 `Description` varchar(255) DEFAULT '',
 `UpdatedBy` int(11) DEFAULT NULL,
 `UpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
 PRIMARY KEY (`SettingKey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci",
	'community_themes' => "CREATE TABLE IF NOT EXISTS `community_themes` (
 `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
 `ThemeName` varchar(100) NOT NULL,
 `DirectoryName` varchar(100) NOT NULL,
 `Description` text DEFAULT NULL,
 `IsActive` tinyint(1) NOT NULL DEFAULT 0,
 `CreatedBy` int(11) DEFAULT NULL,
 `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
 PRIMARY KEY (`UniqueID`),
 UNIQUE KEY `DirectoryName` (`DirectoryName`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci",
	'community_violation_reports' => "CREATE TABLE IF NOT EXISTS `community_violation_reports` (
 `UniqueID` int NOT NULL AUTO_INCREMENT,
 `reportingUserID` varchar(64) DEFAULT NULL,
 `pageTypeReported` enum('Group','Player','Event') NOT NULL,
 `typeID` varchar(64) NOT NULL,
 `violationType` tinyint NOT NULL COMMENT '1=User misconduct, 2=Offensive imagery, 3=Offensive text',
 `problemDescription` text,
 `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (`UniqueID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];

foreach ($schemas as $table => $sql) {
	try {
		$pdo->exec($sql);
	} catch (PDOException $e) {
		return 'Could not create ' . $table . ': ' . $e->getMessage();
	}
}

return null;
}

function copy_l4d_avatar($srcDir, $hash) {
	$rootPath = __DIR__;
	$destDir = $rootPath . '/assets/ugc/avatars/' . substr($hash, 0, 2) . '/';
	if (!is_dir($destDir)) {
		if (!@mkdir($destDir, 0777, true) && !is_dir($destDir)) {
			return false;
		}
	}

	$copied = 0;
	$variants = ['', '_medium', '_full'];
	foreach ($variants as $suffix) {
		$src = $srcDir . $hash . $suffix . '.jpg';
		$dst = $destDir . $hash . $suffix . '.jpg';
		if (!file_exists($src)) {
			continue;
		}
		if (file_exists($dst)) {
			$copied++;
			continue;
		}
		if (@copy($src, $dst)) {
			$copied++;
		}
	}
	return $copied > 0;
}

// Seeds the Left 4 Dead official game group plus its 9 historical avatars so
// admins always have a non-empty example to inspect on /admin/official_groups
// and /admin/game_avatars. Idempotent: detects an existing L4D row by url or
// game_appid and bails out cleanly. Returns one of:
//   ['status' => 'skipped',  'reason' => '...']
//   ['status' => 'inserted', 'group_id' => N, 'avatars' => N]
//   ['status' => 'error',    'reason' => '...']
function seed_l4d_game_group($pdo) {
	$rootPath = __DIR__;
	$srcAvatarDir = $rootPath . '/steamcommunity/games/L4D/Avatar/List/index_files/';
	$srcGroupDir  = $rootPath . '/steamcommunity/games/L4D/index_files/';

	if (!table_exists($pdo, 'friends_groups')) {
		return ['status' => 'skipped', 'reason' => 'friends_groups table missing — apply community_tables.sql first'];
	}

	// The admin/* handlers add columns lazily; the installer needs them up front
	// so the L4D row can carry official/game metadata.
	$friendsGroupCols = [
		'is_locked'       => "ALTER TABLE friends_groups ADD COLUMN `is_locked` TINYINT(1) NOT NULL DEFAULT 0",
		'is_closed'       => "ALTER TABLE friends_groups ADD COLUMN `is_closed` TINYINT(1) NOT NULL DEFAULT 0",
		'closed_reason'   => "ALTER TABLE friends_groups ADD COLUMN `closed_reason` TEXT DEFAULT NULL",
		'game_appid'      => "ALTER TABLE friends_groups ADD COLUMN `game_appid` INT DEFAULT NULL",
		'game_logo_hash'  => "ALTER TABLE friends_groups ADD COLUMN `game_logo_hash` VARCHAR(40) DEFAULT NULL",
	];
	foreach ($friendsGroupCols as $col => $ddl) {
		if (!column_exists($pdo, 'friends_groups', $col)) {
			try { $pdo->exec($ddl); } catch (PDOException $e) {
				return ['status' => 'error', 'reason' => "Could not add friends_groups.$col: " . $e->getMessage()];
			}
		}
	}
	if (!column_exists($pdo, 'friends_groups', 'is_official')) {
		try {
			$pdo->exec("ALTER TABLE friends_groups ADD COLUMN `is_official` INT NULL");
		} catch (PDOException $e) {
			return ['status' => 'error', 'reason' => 'Could not add friends_groups.is_official: ' . $e->getMessage()];
		}
	}

	if (!table_exists($pdo, 'community_game_group_avatars')) {
		try {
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci");
		} catch (PDOException $e) {
			return ['status' => 'error', 'reason' => 'Could not create community_game_group_avatars: ' . $e->getMessage()];
		}
	}

	// Skip if the group already exists (matched by slug or AppID).
	try {
		$stmt = $pdo->prepare("SELECT UniqueID FROM friends_groups WHERE url = 'L4D' OR game_appid = 500 LIMIT 1");
		$stmt->execute();
		$existing = $stmt->fetchColumn();
		if ($existing) {
			return ['status' => 'skipped', 'reason' => 'L4D group already exists (UniqueID=' . (int)$existing . ')'];
		}
	} catch (PDOException $e) {
		return ['status' => 'error', 'reason' => 'Existence check failed: ' . $e->getMessage()];
	}

	// Avatar order is taken from the archived /games/L4D/Avatar/List page so the
	// preview indices line up with the historical URLs.
	$avatarHashes = [
		'4c76064be169987500e4c7e228aabe3e33e1df47',
		'23b206f86e40182f1ea67d0f2fe9cd2521cf1e18',
		'764e7f16c7b77bc188873549ec127479300cab8b',
		'b07d169af7a16c5aed2ebecd277815316c741328',
		'aec0a15b2b15ca6fe7d8ce1785967222128fa655',
		'15c102489bf707b4a137cad99785b866959a4d07',
		'4ce3a5f661069f644d2484f9fbc97748019dd9ee',
		'379ff26503dadbd84b5506cba0020d9167014af6',
		'd77792c435de67e629cafc26d82522a54c89a95b',
	];

	if (!is_dir($srcAvatarDir)) {
		return ['status' => 'error', 'reason' => 'Avatar source dir missing: ' . $srcAvatarDir];
	}

	$copiedAvatars = [];
	foreach ($avatarHashes as $hash) {
		if (copy_l4d_avatar($srcAvatarDir, $hash)) {
			$copiedAvatars[] = $hash;
		}
	}

	if (empty($copiedAvatars)) {
		return ['status' => 'error', 'reason' => 'No L4D avatar files could be copied — check filesystem permissions on assets/ugc/avatars'];
	}

	// The wide oggLogo banner. Stored under the avatar directory with a _full
	// suffix (matches gamegroup_profile.html.twig's <img> path).
	$gameLogoHash = '3b743dcdc0b8652248b7e15cbaac9397e7047e57';
	$logoSrc = $srcGroupDir . $gameLogoHash . '.jpg';
	if (file_exists($logoSrc)) {
		$logoDestDir = $rootPath . '/assets/ugc/avatars/' . substr($gameLogoHash, 0, 2) . '/';
		if (!is_dir($logoDestDir)) {
			@mkdir($logoDestDir, 0777, true);
		}
		// Same image used as both base and _full so either path resolves.
		@copy($logoSrc, $logoDestDir . $gameLogoHash . '.jpg');
		@copy($logoSrc, $logoDestDir . $gameLogoHash . '_full.jpg');
		// Drop the same logo into the per-app shared dir for the
		// main_official_groups card view.
		$appLogoDir = $rootPath . '/assets/shared/apps/500/';
		if (!is_dir($appLogoDir)) {
			@mkdir($appLogoDir, 0777, true);
		}
		@copy($logoSrc, $appLogoDir . $gameLogoHash . '.jpg');
	} else {
		// Logo file not present — leave game_logo_hash NULL rather than point
		// at a missing image.
		$gameLogoHash = null;
	}

	try {
		$pdo->beginTransaction();

		$summary = 'Left 4 Dead is a co-op action horror game that casts up to four players in an epic struggle for survival against swarming zombie hordes and terrifying mutant monsters. Created by Valve, creators of Counter-Strike, Team Fortress, and Half-Life.';

		$insertGroup = $pdo->prepare("
			INSERT INTO friends_groups
				(name, abbreviated_name, url, avatar, summary, headLine,
				 is_public, is_official, game_appid, game_logo_hash,
				 owner_accountID, creationdate)
			VALUES
				(:name, :abbr, :url, :avatar, :summary, :head,
				 1, 1, :appid, :logo,
				 NULL, NOW())
		");
		$primaryAvatar = $copiedAvatars[0];
		$insertGroup->execute([
			':name'    => 'Left 4 Dead',
			':abbr'    => 'L4D',
			':url'     => 'L4D',
			':avatar'  => $primaryAvatar,
			':summary' => $summary,
			':head'    => 'L4D!',
			':appid'   => 500,
			':logo'    => $gameLogoHash,
		]);
		$groupID = (int)$pdo->lastInsertId();

		$insertAvatar = $pdo->prepare("
			INSERT INTO community_game_group_avatars
				(GroupID, AvatarHash, SortOrder, AddedBy)
			VALUES
				(:gid, :hash, :sort, NULL)
		");
		$sort = 0;
		foreach ($copiedAvatars as $hash) {
			$insertAvatar->execute([
				':gid'  => $groupID,
				':hash' => $hash,
				':sort' => $sort++,
			]);
		}

		$pdo->commit();
		return ['status' => 'inserted', 'group_id' => $groupID, 'avatars' => count($copiedAvatars)];
	} catch (PDOException $e) {
		try { $pdo->rollBack(); } catch (PDOException $ignored) {}
		return ['status' => 'error', 'reason' => 'Insert failed: ' . $e->getMessage()];
	}
}

function table_has_rows($pdo, $table) {
	if (!table_exists($pdo, $table)) {
		return false;
	}
	$stmt = $pdo->query('SELECT 1 FROM `' . $table . '` LIMIT 1');
	return $stmt !== false && $stmt->fetchColumn() !== false;
}

function import_geo_sql($pdo) {
	if (!function_exists('gzopen')) {
		return 'Gzip support is missing. Enable zlib to import cities.sql.gz.';
	}

	$sqlDir = __DIR__ . '/sql/';

	// The geo dump references states/countries from cities and regions/subregions
	// from countries. regions/subregions are not shipped, and cities is defined
	// before its referents in schema.sql, so FK checks must be off for the import.
	$pdo->exec('SET FOREIGN_KEY_CHECKS=0');
	$pdo->exec('SET UNIQUE_CHECKS=0');

	try {
		// Only run schema.sql when at least one geo table is missing. The legacy
		// data files use DROP+CREATE, so we additionally skip any data file whose
		// table already holds rows to avoid wiping a populated install.
		$geoTables = ['countries', 'states', 'cities'];
		$schemaNeeded = false;
		foreach ($geoTables as $tbl) {
			if (!table_exists($pdo, $tbl)) {
				$schemaNeeded = true;
				break;
			}
		}

		if ($schemaNeeded) {
			$error = run_sql_file($pdo, $sqlDir . 'schema.sql', false);
			if ($error !== null) {
				return $error;
			}
		}

		$dataFiles = [
			['countries', $sqlDir . 'countries.sql', false],
			['states', $sqlDir . 'states.sql', false],
			['cities', $sqlDir . 'cities.sql.gz', true],
		];

		foreach ($dataFiles as $entry) {
			if (table_has_rows($pdo, $entry[0])) {
				continue;
			}
			$error = run_sql_file($pdo, $entry[1], $entry[2]);
			if ($error !== null) {
				return $error;
			}
		}
	} finally {
		try { $pdo->exec('SET FOREIGN_KEY_CHECKS=1'); } catch (PDOException $e) {}
		try { $pdo->exec('SET UNIQUE_CHECKS=1'); } catch (PDOException $e) {}
	}

	return null;
}

$errors = [];
$success = false;
$seedNotice = '';
$adminNotice = '';

$globalPath = __DIR__ . '/include/global.php';
if (!file_exists($globalPath)) {
	$errors[] = 'Missing include/global.php. Cannot save configuration.';
}

$globalContents = '';
$currentDbName = 'stmserver';
$currentTimezone = 'Europe/London';
$currentHost = 'localhost';
$currentPort = '3306';
$currentUser = '';
$currentPass = '';

if (!$errors) {
	$globalContents = file_get_contents($globalPath);
	if ($globalContents === false) {
		$errors[] = 'Unable to read include/global.php. Check file permissions.';
	} else {
		$currentDbName = read_assigned_string($globalContents, 'dbname', $currentDbName);
		$currentTimezone = read_timezone($globalContents, $currentTimezone);

		$existingHost = read_assigned_string($globalContents, 'host', '');
		if ($existingHost !== '') {
			$hostParts = explode(':', $existingHost, 2);
			$currentHost = $hostParts[0];
			if (count($hostParts) === 2 && $hostParts[1] !== '') {
				$currentPort = $hostParts[1];
			}
		}

		$currentUser = read_assigned_string($globalContents, 'username', $currentUser);
		$currentPass = read_assigned_string($globalContents, 'password', $currentPass);
	}
}

$timezoneOptions = DateTimeZone::listIdentifiers();

$defaults = [
	'db_ip' => $currentHost,
	'db_port' => $currentPort,
	'db_user' => $currentUser,
	'db_pass' => $currentPass,
	'timezone' => $currentTimezone,
	'disable_auto_login' => true,
	'use_one_time' => false,
'use_real_auth' => true,
'max_display_comments' => 6,
'custom_statuses' => false,
'admin_username' => '',
'admin_password' => '',
'admin_password_confirm' => '',
];

function posted_value($key, $fallback) {
	return isset($_POST[$key]) ? $_POST[$key] : $fallback;
}

$formValues = $defaults;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$formValues['db_ip'] = trim((string)posted_value('db_ip', ''));
	$formValues['db_port'] = trim((string)posted_value('db_port', ''));
	$formValues['db_user'] = trim((string)posted_value('db_user', ''));
	$formValues['db_pass'] = (string)posted_value('db_pass', '');
	$formValues['timezone'] = (string)posted_value('timezone', $defaults['timezone']);
	$formValues['disable_auto_login'] = isset($_POST['disable_auto_login']);
	$formValues['use_one_time'] = isset($_POST['use_one_time']);
	$formValues['use_real_auth'] = isset($_POST['use_real_auth']);
$formValues['custom_statuses'] = isset($_POST['custom_statuses']);
$formValues['max_display_comments'] = (int)posted_value('max_display_comments', $defaults['max_display_comments']);
$formValues['admin_username'] = trim((string)posted_value('admin_username', ''));
$formValues['admin_password'] = (string)posted_value('admin_password', '');
$formValues['admin_password_confirm'] = (string)posted_value('admin_password_confirm', '');
$adminRequested = $formValues['admin_username'] !== '' || $formValues['admin_password'] !== '' || $formValues['admin_password_confirm'] !== '';

if ($formValues['db_ip'] === '') {
 $errors[] = 'Database IP is required.';
}
	if ($formValues['db_port'] === '' || !ctype_digit($formValues['db_port'])) {
		$errors[] = 'Database port must be a number.';
	}
	if ($formValues['db_user'] === '') {
		$errors[] = 'Database username is required.';
	}
	if (!in_array($formValues['timezone'], $timezoneOptions, true)) {
		$errors[] = 'Invalid timezone selected.';
	}
if ($formValues['max_display_comments'] <= 0) {
 $formValues['max_display_comments'] = $defaults['max_display_comments'];
}
if ($adminRequested) {
if ($formValues['admin_username'] === '') {
 $errors[] = 'Admin username is required when creating an admin account.';
} elseif (!preg_match('/^[A-Za-z0-9_.-]{3,64}$/', $formValues['admin_username'])) {
 $errors[] = 'Admin username must be 3-64 characters and may only contain letters, numbers, underscores, periods, and hyphens.';
}
if ($formValues['admin_password'] === '') {
 $errors[] = 'Admin password is required when creating an admin account.';
} elseif (strlen($formValues['admin_password']) < 8) {
 $errors[] = 'Admin password must be at least 8 characters.';
}
if ($formValues['admin_password'] !== $formValues['admin_password_confirm']) {
 $errors[] = 'Admin password confirmation does not match.';
}
}

if (!$errors) {
		$dbHost = $formValues['db_ip'] . ':' . $formValues['db_port'];
		$updatedContents = $globalContents;

		list($changed, $updatedContents) = replace_assignment($updatedContents, 'host', $dbHost, true);
		list($changed, $updatedContents) = replace_assignment($updatedContents, 'username', $formValues['db_user'], true);
		list($changed, $updatedContents) = replace_assignment($updatedContents, 'password', $formValues['db_pass'], true);
		list($changed, $updatedContents) = replace_assignment($updatedContents, 'DisableAutoLogin', $formValues['disable_auto_login'] ? 'true' : 'false', false);
		list($changed, $updatedContents) = replace_assignment($updatedContents, 'UseOneTime', $formValues['use_one_time'] ? 'true' : 'false', false);
		list($changed, $updatedContents) = replace_assignment($updatedContents, 'UseRealAuth', $formValues['use_real_auth'] ? 'true' : 'false', false);
		list($changed, $updatedContents) = replace_assignment($updatedContents, 'MaxDisplayComments', (string)$formValues['max_display_comments'], false);
		list($changed, $updatedContents) = replace_assignment($updatedContents, 'CustomStatuses', $formValues['custom_statuses'] ? 'true' : 'false', false);

		$tzPattern = '/date_default_timezone_set\(\s*\'([^\']*)\'\s*\);/m';
		$updatedContents = preg_replace(
			$tzPattern,
			"date_default_timezone_set('" . escape_php_single_quote($formValues['timezone']) . "');",
			$updatedContents,
			1
		);

		if ($updatedContents === null) {
			$errors[] = 'Failed to update timezone in include/global.php.';
		} elseif (file_put_contents($globalPath, $updatedContents, LOCK_EX) === false) {
			$errors[] = 'Unable to write include/global.php. Check file permissions.';
		} else {
			try {
				set_time_limit(0);
				$pdo = new PDO(
					"mysql:host={$dbHost};dbname={$currentDbName}",
					$formValues['db_user'],
					$formValues['db_pass'],
					[PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
				);
				$importError = import_geo_sql($pdo);
				if ($importError !== null) {
					$errors[] = 'Config saved, but geodata import failed: ' . $importError;
  } else {
  $communitySchemaError = create_community_tables($pdo);
  if ($communitySchemaError !== null) {
   $errors[] = 'Community table install failed: ' . $communitySchemaError;
  }

 if ($communitySchemaError === null && $adminRequested) {
 $adminError = create_installer_admin($pdo, $formValues['admin_username'], $formValues['admin_password']);
 if ($adminError !== null) {
  $errors[] = $adminError;
 } else {
  $adminNotice = 'Admin account created.';
 }
 }

  // Seed the Left 4 Dead official game group + avatars so the
  // admin Game Avatars / Official Groups screens have a
  // working example out of the box.
  if ($communitySchemaError === null && count($errors) == 0) {
   $seedResult = seed_l4d_game_group($pdo);
						switch ($seedResult['status']) {
							case 'inserted':
								$seedNotice = 'Seeded Left 4 Dead default game group (UniqueID ' . (int)$seedResult['group_id'] . ') with ' . (int)$seedResult['avatars'] . ' avatars.';
								break;
							case 'skipped':
								$seedNotice = 'Skipped L4D game seed: ' . $seedResult['reason'] . '.';
								break;
							case 'error':
								$errors[] = 'L4D game seed failed: ' . $seedResult['reason'];
								break;
						}
					}

					$success = count($errors) == 0;
				}
			} catch (Exception $e) {
				$errors[] = 'Config saved, but geodata import failed: ' . $e->getMessage();
			}
		}
	}
}
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="UTF-8" />
	<title>Community Installer</title>
	<style>
		body { font-family: Arial, sans-serif; background: #f4f4f4; color: #1b1b1b; }
		.container { max-width: 720px; margin: 40px auto; background: #fff; padding: 24px; border: 1px solid #ccc; }
		h1 { margin-top: 0; font-size: 22px; }
		label { display: block; margin: 12px 0 6px; font-weight: bold; }
		input[type="text"], input[type="password"], input[type="number"], select { width: 100%; padding: 8px; }
		.checkbox { margin: 8px 0; }
		.checkbox label { display: inline; font-weight: normal; margin-left: 6px; }
		.error { color: #b30000; margin: 12px 0; }
		.success { color: #0b6b00; margin: 12px 0; }
		button { padding: 10px 16px; margin-top: 16px; }
		.note { font-size: 12px; color: #555; margin-top: 4px; }
	</style>
</head>
<body>
	<div class="container">
		<h1>Repository Installer</h1>

<?php if ($errors): ?>
		<div class="error">
<?php foreach ($errors as $error): ?>
			<div><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endforeach; ?>
		</div>
<?php endif; ?>

<?php if ($success): ?>
<div class="success">Configuration saved and geodata import completed.</div>
<?php endif; ?>

<?php if ($adminNotice !== ''): ?>
 <div class="success"><?php echo htmlspecialchars($adminNotice, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<?php if ($seedNotice !== ''): ?>
		<div class="success"><?php echo htmlspecialchars($seedNotice, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

		<form method="post" action="">
			<label for="db_ip">Database IP</label>
			<input type="text" id="db_ip" name="db_ip" value="<?php echo htmlspecialchars($formValues['db_ip'], ENT_QUOTES, 'UTF-8'); ?>" />

			<label for="db_port">Database Port</label>
			<input type="text" id="db_port" name="db_port" value="<?php echo htmlspecialchars($formValues['db_port'], ENT_QUOTES, 'UTF-8'); ?>" />

			<label for="db_user">Database Username</label>
			<input type="text" id="db_user" name="db_user" value="<?php echo htmlspecialchars($formValues['db_user'], ENT_QUOTES, 'UTF-8'); ?>" />

 <label for="db_pass">Database Password</label>
 <input type="password" id="db_pass" name="db_pass" value="<?php echo htmlspecialchars($formValues['db_pass'], ENT_QUOTES, 'UTF-8'); ?>" />

<h2>Admin Account</h2>
<div class="note">Optional. Fill this in to create a Super Admin account during install, or leave it blank to install without creating one.</div>

 <label for="admin_username">Admin Username</label>
 <input type="text" id="admin_username" name="admin_username" value="<?php echo htmlspecialchars($formValues['admin_username'], ENT_QUOTES, 'UTF-8'); ?>" />

 <label for="admin_password">Admin Password</label>
 <input type="password" id="admin_password" name="admin_password" value="" />

 <label for="admin_password_confirm">Confirm Admin Password</label>
 <input type="password" id="admin_password_confirm" name="admin_password_confirm" value="" />

 <label for="timezone">Timezone</label>
			<select id="timezone" name="timezone">
<?php foreach ($timezoneOptions as $tz): ?>
				<option value="<?php echo htmlspecialchars($tz, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $tz === $formValues['timezone'] ? ' selected' : ''; ?>>
					<?php echo htmlspecialchars($tz, ENT_QUOTES, 'UTF-8'); ?>
				</option>
<?php endforeach; ?>
			</select>

			<div class="checkbox">
				<input type="checkbox" id="disable_auto_login" name="disable_auto_login" <?php echo $formValues['disable_auto_login'] ? 'checked' : ''; ?> />
				<label for="disable_auto_login">Disable auto login ($DisableAutoLogin)</label>
			</div>

			<div class="checkbox">
				<input type="checkbox" id="use_one_time" name="use_one_time" <?php echo $formValues['use_one_time'] ? 'checked' : ''; ?> />
				<label for="use_one_time">Enable one-time passwords ($UseOneTime)</label>
			</div>

			<div class="checkbox">
				<input type="checkbox" id="use_real_auth" name="use_real_auth" <?php echo $formValues['use_real_auth'] ? 'checked' : ''; ?> />
				<label for="use_real_auth">Use real authentication ($UseRealAuth)</label>
			</div>

			<label for="max_display_comments">Maximum comments to display ($MaxDisplayComments)</label>
			<input type="number" id="max_display_comments" name="max_display_comments" value="<?php echo htmlspecialchars((string)$formValues['max_display_comments'], ENT_QUOTES, 'UTF-8'); ?>" />
			<div class="note">Defaults to 6 if left blank or invalid.</div>

			<div class="checkbox">
				<input type="checkbox" id="custom_statuses" name="custom_statuses" <?php echo $formValues['custom_statuses'] ? 'checked' : ''; ?> />
				<label for="custom_statuses">Display custom status ($CustomStatuses)</label>
			</div>

			<button type="submit">Save and Install</button>
		</form>
	</div>
</body>
</html>
