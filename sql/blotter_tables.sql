CREATE TABLE IF NOT EXISTS `community_blotter_events` (
  `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
  `UserID` int(11) NOT NULL,
  `EventType` varchar(64) NOT NULL,
  `TargetID` int(11) DEFAULT NULL,
  `TargetName` varchar(255) DEFAULT NULL,
  `ExtraData` text DEFAULT NULL,
  `Date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`UniqueID`),
  KEY `UserID` (`UserID`),
  KEY `EventType` (`EventType`),
  KEY `Date` (`Date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `community_blotter_settings` (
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
  UNIQUE KEY `UserID` (`UserID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
