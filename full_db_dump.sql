-- Schema-only dump of community tables auto-created by community_php
-- Row data intentionally omitted.
SET FOREIGN_KEY_CHECKS=0;

DROP TABLE IF EXISTS `community_abuse_reports`;
CREATE TABLE `community_abuse_reports` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

DROP TABLE IF EXISTS `community_admin_log`;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

DROP TABLE IF EXISTS `community_admin_widgets`;
CREATE TABLE `community_admin_widgets` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

DROP TABLE IF EXISTS `community_administrators`;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

DROP TABLE IF EXISTS `community_blotter_events`;
CREATE TABLE `community_blotter_events` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

DROP TABLE IF EXISTS `community_blotter_settings`;
CREATE TABLE `community_blotter_settings` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

DROP TABLE IF EXISTS `community_externalauth`;
CREATE TABLE `community_externalauth` (
  `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
  `UserID` int(11) NOT NULL,
  `Hash` text NOT NULL,
  PRIMARY KEY (`UniqueID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

DROP TABLE IF EXISTS `community_game_group_art`;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

DROP TABLE IF EXISTS `community_game_group_avatars`;
CREATE TABLE `community_game_group_avatars` (
  `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
  `GroupID` int(11) NOT NULL,
  `AvatarHash` varchar(40) NOT NULL,
  `SortOrder` int(11) NOT NULL DEFAULT 0,
  `AddedBy` int(11) DEFAULT NULL,
  `AddedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`UniqueID`),
  KEY `idx_group` (`GroupID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

DROP TABLE IF EXISTS `community_group_announcements`;
CREATE TABLE `community_group_announcements` (
  `UniqueID` bigint(20) NOT NULL,
  `GroupID` int(11) NOT NULL,
  `Title` varchar(255) NOT NULL,
  `PostedBy` int(11) NOT NULL,
  `PublishDateTime` datetime NOT NULL DEFAULT current_timestamp(),
  `Description` text NOT NULL,
  PRIMARY KEY (`UniqueID`),
  KEY `idx_group_publish` (`GroupID`,`PublishDateTime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

DROP TABLE IF EXISTS `community_group_comments`;
CREATE TABLE `community_group_comments` (
  `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
  `UserID` int(11) NOT NULL,
  `GroupID` int(11) NOT NULL,
  `Date` timestamp NOT NULL DEFAULT current_timestamp(),
  `Comment` text NOT NULL,
  PRIMARY KEY (`UniqueID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

DROP TABLE IF EXISTS `community_group_events`;
CREATE TABLE `community_group_events` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

DROP TABLE IF EXISTS `community_group_history`;
CREATE TABLE `community_group_history` (
  `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
  `GroupID` int(11) NOT NULL,
  `ActionType` int(11) NOT NULL,
  `UserID` int(11) NOT NULL,
  `TargetUserID` int(11) DEFAULT NULL,
  `Details` text DEFAULT NULL,
  `Date` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`UniqueID`),
  KEY `idx_group_date` (`GroupID`,`Date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

DROP TABLE IF EXISTS `community_ip_log`;
CREATE TABLE `community_ip_log` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

DROP TABLE IF EXISTS `community_maintenance_schedule`;
CREATE TABLE `community_maintenance_schedule` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

DROP TABLE IF EXISTS `community_profile_comments`;
CREATE TABLE `community_profile_comments` (
  `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
  `UserID` int(11) NOT NULL,
  `ProfileID` int(11) NOT NULL,
  `Date` timestamp NOT NULL DEFAULT current_timestamp(),
  `Comment` text NOT NULL,
  PRIMARY KEY (`UniqueID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

DROP TABLE IF EXISTS `community_site_settings`;
CREATE TABLE `community_site_settings` (
  `SettingKey` varchar(100) NOT NULL,
  `SettingValue` text NOT NULL,
  `SettingType` varchar(20) NOT NULL DEFAULT 'string',
  `Category` varchar(50) NOT NULL DEFAULT 'general',
  `Description` varchar(255) DEFAULT '',
  `UpdatedBy` int(11) DEFAULT NULL,
  `UpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`SettingKey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

DROP TABLE IF EXISTS `community_themes`;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

DROP TABLE IF EXISTS `community_violation_reports`;
CREATE TABLE `community_violation_reports` (
  `UniqueID` int NOT NULL AUTO_INCREMENT,
  `reportingUserID` varchar(64) DEFAULT NULL,
  `pageTypeReported` enum('Group','Player','Event') NOT NULL,
  `typeID` varchar(64) NOT NULL,
  `violationType` tinyint NOT NULL COMMENT '1=User misconduct, 2=Offensive imagery, 3=Offensive text',
  `problemDescription` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`UniqueID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS=1;
