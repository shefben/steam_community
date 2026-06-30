<?php
// Only accessible for our own profile so this is always 2.
$CurrentPageType = 2;
?><!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "/www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<META http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<title>Steam Community :: Control Panel :: <?php echo $_SESSION['nickname']; ?></title>
<link rel="shortcut icon" href="<?php echo $BasePath; ?>/favicon.ico" type="image/x-icon" />
<link rel="stylesheet" type="text/css" href="<?php echo $BasePath; ?>/public/css/skin_1/global.css" />
<link rel="stylesheet" type="text/css" href="<?php echo $BasePath; ?>/public/css/skin_1/profile_home.css" />
<link rel="stylesheet" type="text/css" href="<?php echo $BasePath; ?>/public/css/skin_1/header.css" />
<script type="text/javascript" language="javascript" src="<?php echo $BasePath; ?>/public/javascript/global.js"></script>
<script type="text/javascript" language="javascript" src="<?php echo $BasePath; ?>/public/javascript/profile_home_functions.js"></script>
<script type="text/javascript" language="javascript" src="<?php echo $BasePath; ?>/public/javascript/modal.js"></script>
<script type="text/javascript" language="javascript">
var processURL = '<?php echo $BasePath; ?>/id/User1/home_process';
var cgroupinvites = 1;
var cplayerinvites = 0;
var ckicks = 0;
</script>
</head>
<body>
<center>
<!-- header bar, contains info browsing user if logged in -->
<?php require_once($RootPath . '/include/header_factory.php'); ?>
<!-- /header bar -->
<div id="mainBody">
<!-- main contents -->
	<div id="mainContents" class="clearfix">
<!-- right side contents -->
		<div id="rightContents">
<!-- profile status -->
			<div id="profileStatus">Profile Status: <a href="<?php echo $BasePath; ?>/id/User1/edit/settings">Public</a></div>
<!-- actions section -->
			<div class="rightSectionHeader">Actions</div>
			<div id="rightActionBlock">
				<div class="actionItem">
					<div class="actionItemIcon"><a href="<?php echo $BasePath; ?>/profiles/<?php echo $ProfileURL; ?>/"><img src="<?php echo $BasePath; ?>/public/images/skin_1/iconView.gif" width="16" height="16" border="0" /></a></div>
					<a class="linkAction" href="<?php echo $BasePath; ?>/profiles/<?php echo $ProfileURL; ?>/">View my Profile</a>
				</div>
				<div class="actionItem">
					<div class="actionItemIcon"><a href="<?php echo $BasePath; ?>/profiles/<?php echo $ProfileURL; ?>/edit"><img src="<?php echo $BasePath; ?>/public/images/skin_1/iconEdit.gif" width="16" height="16" border="0" /></a></div>
					<a class="linkAction" href="<?php echo $BasePath; ?>/profiles/<?php echo $ProfileURL; ?>/edit">Edit my Profile</a>
				</div>
					</div>
			<div id="rightActionBlockFooter"><img src="<?php echo $BasePath; ?>/public/images/trans.gif" width="254" height="8" border="0" /></div>
<!-- /actions section -->

<!-- events section -->
			<div class="rightSectionHeader">Upcoming Events</div>
			<div class="rightStatsBlock">
				<div class="eventSubLinks">You have no events in the next 30 days</div>
				<div class="eventSubLinks">
					<a href="<?php echo $BasePath; ?>/id/User1/rss?type=events"><img id="eventRSSIcon" src="<?php echo $BasePath; ?>/public/images/skin_1/iconRSS_pad_top.gif" width="16" height="17" border="0" /></a> <a href="<?php echo $BasePath; ?>/id/User1/rss?type=events">Events RSS feed</a>
					<span class="infoBreak">&nbsp;&nbsp;|&nbsp;&nbsp;</span>
					<a href="<?php echo $BasePath; ?>/id/User1/events">View all events</a>
				</div>
			</div>
			<div class="rightSectionFooter"><img src="<?php echo $BasePath; ?>/public/images/skin_1/rightColFootRibbon2.gif" width="254" height="2" border="0" /></div>
<!-- /events section -->

<!-- friends section -->
<!-- friends section -->
			<div class="rightSectionHeader">Friends</div>
			<div class="rightSectionHolder">
<div id="friendBlocks">
				<div onClick="top.location.href='<?php echo $BasePath; ?>/id/User2'" class="friendBlock_in-game">
					<div class="friendBlockIcon">
						<div class="iconHolder_in-game"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/id/User2"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
					</div>
					<p><nobr><a style="overflow:hidden;" class="linkFriend_in-game" href="<?php echo $BasePath; ?>/id/User2">User2</a></nobr><br />
									<span class="friendSmallText">
						<span class="linkFriend_in-game">In-Game<br />(UNDEFINED GAME) - <a href="steam://connect/(IP):27015">Join</a>			</span>				</span></p>
			</div>
				<div onClick="top.location.href='<?php echo $BasePath; ?>/id/User3'" class="friendBlock_online">
					<div class="friendBlockIcon">
						<div class="iconHolder_online"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/profiles/User3"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
					</div>
					<p><nobr><a style="overflow:hidden;" class="linkFriend_online" href="<?php echo $BasePath; ?>/profiles/User3">User3</a></nobr><br />
									<span class="friendSmallText">
						Online											<br/>Friends since January 1, 1970				</span></p>
			</div>
				<div onClick="top.location.href='<?php echo $BasePath; ?>/id/User4'" class="friendBlock_offline">
					<div class="friendBlockIcon">
						<div class="iconHolder_offline"><div class="avatarIcon"><a href="/User4"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
					</div>
					<p><nobr><a style="overflow:hidden;" class="linkFriend_offline" href="/User4">User4</a></nobr><br />
									<span class="friendSmallText">
						Last Online: 6 hours ago											<br/>Friends since January 1, 1970				</span></p>
			</div>
				<div onClick="top.location.href='<?php echo $BasePath; ?>/id/User5'" class="friendBlock_online">
					<div class="friendBlockIcon">
						<div class="iconHolder_online"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/profiles/User5"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
					</div>
					<p><nobr><a style="overflow:hidden;" class="linkFriend_online" href="<?php echo $BasePath; ?>/profiles/User5">User5</a></nobr><br />
									<span class="friendSmallText">
						Online											<br/>Friends since January 1, 1970				</span></p>
			</div>
				<div onClick="top.location.href='<?php echo $BasePath; ?>/id/user6'" class="friendBlock_offline">
					<div class="friendBlockIcon">
						<div class="iconHolder_offline"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/id/user6"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
					</div>
					<p><nobr><a style="overflow:hidden;" class="linkFriend_offline" href="<?php echo $BasePath; ?>/id/user6">User6</a></nobr><br />
									<span class="friendSmallText">
						Last Online: 6 mins ago											<br/>Friends since  January 1, 1970				</span></p>
			</div>
				<div onClick="top.location.href='<?php echo $BasePath; ?>/id/user7'" class="friendBlock_in-game">
					<div class="friendBlockIcon">
						<div class="iconHolder_in-game"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/id/User7"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
					</div>
					<p><nobr><a style="overflow:hidden;" class="linkFriend_in-game" href="<?php echo $BasePath; ?>/id/User7">User7</a></nobr><br />
									<span class="friendSmallText">
						<span class="linkFriend_in-game">In-Game<br />(UNDEFINED GAME)		</span>				</span></p>
			</div>
			<p class="rightText"><a class="linkStandard" href="<?php echo $BasePath; ?>/id/User1/friends/friends.htm">Manage your 8 friends</a></p>
</div>			</div>
			<div class="rightSectionFooter"><img src="<?php echo $BasePath; ?>/public/images/skin_1/rightColFootRibbon.gif" width="254" height="2" border="0" /></div>

<!-- /friends section -->

<!-- stats section -->
			<div class="rightSectionHeader">Gameplay Stats</div>

			<div class="rightStatsBlock">
				<div class="statsItem">
					<div class="statsItemName">Member since:</div>
					January 1, 1970				</div>
				<div class="rightGreyHR"><img src="<?php echo $BasePath; ?>/public/images/trans.gif" width="253" height="1" border="0" /></div>

				<div class="statsItem">
					<div class="statsItemName">Steam Rating:</div>
					(EXAMPLE RATING 1-10)				</div>
				<div class="rightGreyHR"><img src="<?php echo $BasePath; ?>/public/images/trans.gif" width="253" height="1" border="0" /></div>

				<div class="statsItem">
					<div class="statsItemName">Playing time:</div>
					(EXAMPLE) hrs past 2 weeks				</div>


				<div class="rightGreyHR"><img src="<?php echo $BasePath; ?>/public/images/trans.gif" width="253" height="1" border="0" /></div>
				<div class="mostPlayedBlock">
					<div class="mostPlayedBlockIcon">
						<div class="iconHolder_default"><div class="avatarIcon"><a href="steam://store/(UNDEFINED APP ID)"><img src="/../media/steamcommunity/public/images/apps/70/95be6d131fc61f145797317ca437c9765f24b41c.jpg" /></a></div></div>
					</div>
					<div class="nowrap">(EXAMPLE GAME)</div>
					<span class="mostPlayedSmallText">(RECENT HOURS) hrs / (OVERALL) hrs</span>
				<div class="rightGreyHR"><img src="<?php echo $BasePath; ?>/public/images/trans.gif" width="253" height="1" border="0" /></div>
									</div>
				<div class="rightGreyHR"><img src="<?php echo $BasePath; ?>/public/images/trans.gif" width="253" height="1" border="0" /></div>
				<div id="moreGamesLink"><p><a class="linkStandard" href="<?php echo $BasePath; ?>/id/User1/games/games-tab-recent.htm">View all (GAME COUNT) games</a></p></div>
			</div>
			<div class="rightSectionFooter"><img src="<?php echo $BasePath; ?>/public/images/skin_1/rightColFootRibbon2.gif" width="254" height="2" border="0" /></div>
<!-- /stats section -->

<!-- friends stats section -->
			<div class="rightSectionHeader">Your friends' gameplay stats</div>

			<div class="rightStatsBlock">
				<div class="statsItem">
					<div class="statsItemName">Friend Avg</div>
					(UNDEFINED AVERAGE) hrs past 2 weeks				</div>

				<div class="rightGreyHR"><img src="<?php echo $BasePath; ?>/public/images/trans.gif" width="253" height="1" border="0" /></div>
				<div class="mostPlayedBlock" onMouseover="showFMPBlock(0, 1)" onMouseout="showFMPBlock(0, 0)">
					<div id="fmpArrow0" class="flyoutArrowRight"><img src="<?php echo $BasePath; ?>/public/images/skin_1/flyoutArrowRight.gif" width="7" height="12" border="0" /></div>
					<div id="fmpPlayers0" class="mostPlayedPlayers" style="width:141px">
						<div class="friendBlockIcon floatRight">
							<div class="iconHolder_offline"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/profiles/User6"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
						</div>
						<div class="friendBlockIcon floatRight">
							<div class="iconHolder_offline"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/profiles/User2"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
						</div>
						<div class="friendBlockIcon floatRight">
							<div class="iconHolder_offline"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/profiles/User7"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
						</div>
						<br clear="right" />
					</div>
					<div class="mostPlayedBlockIcon">
						<div class="iconHolder_default"><div class="avatarIcon"><a href="/store.steampowered.com/app/(UNDEFINED APPID)"><img src="/../media/steamcommunity/public/images/apps/240/3c7eb54d85e0317d8474858537bd2a26b85a64fa.jpg" /></a></div></div>
					</div>
					<div class="nowrap">(EXAMPLE GAME)</div>
					<span class="mostPlayedSmallText">(EXAMPLE) hrs</span><br />
					<a href="<?php echo $BasePath; ?>/id/User1/friendsthatplay/(UNDEFINED APPID)">View friends' activity</a>
				</div>
				<div class="rightGreyHR"><img src="<?php echo $BasePath; ?>/public/images/trans.gif" width="253" height="1" border="0" /></div>				<div class="mostPlayedBlock" onMouseover="showFMPBlock(1, 1)" onMouseout="showFMPBlock(1, 0)">
					<div id="fmpArrow1" class="flyoutArrowRight"><img src="<?php echo $BasePath; ?>/public/images/skin_1/flyoutArrowRight.gif" width="7" height="12" border="0" /></div>
					<div id="fmpPlayers1" class="mostPlayedPlayers" style="width:47px">
						<div class="friendBlockIcon floatRight">
							<div class="iconHolder_offline"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/profiles/User7"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
						</div>
						<br clear="right" />
					</div>
					<div class="mostPlayedBlockIcon">
						<div class="iconHolder_default"><div class="avatarIcon"><a href="/store.steampowered.com/app/(UNDEFINED APPID)"><img src="/../media/steamcommunity/public/images/apps/9880/f653476b0da7a996e8c3dd35d1b31b6c8b79caed.jpg" /></a></div></div>
					</div>
					<div class="nowrap">(EXAMPLE GAME)</div>
					<span class="mostPlayedSmallText">(EXAMPLE) hrs</span><br />
					<a href="<?php echo $BasePath; ?>/id/User1/friendsthatplay/(UNDEFINED APPID)">View friends' activity</a>
				</div>
				<div class="rightGreyHR"><img src="<?php echo $BasePath; ?>/public/images/trans.gif" width="253" height="1" border="0" /></div>				<div class="mostPlayedBlock" onMouseover="showFMPBlock(2, 1)" onMouseout="showFMPBlock(2, 0)">
					<div id="fmpArrow2" class="flyoutArrowRight"><img src="<?php echo $BasePath; ?>/public/images/skin_1/flyoutArrowRight.gif" width="7" height="12" border="0" /></div>
					<div id="fmpPlayers2" class="mostPlayedPlayers" style="width:141px">
						<div class="friendBlockIcon floatRight">
							<div class="iconHolder_online"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/profiles/User2"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
						</div>
						<div class="friendBlockIcon floatRight">
							<div class="iconHolder_offline"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/id/User6"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
						</div>
						<div class="friendBlockIcon floatRight">
							<div class="iconHolder_offline"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/id/User5"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
						</div>
						<br clear="right" />
					</div>
					<div class="mostPlayedBlockIcon">
						<div class="iconHolder_default"><div class="avatarIcon"><a href="/store.steampowered.com/app/(UNDEFINED APPID)"><img src="/../media/steamcommunity/public/images/apps/10/6b0312cda02f5f777efa2f3318c307ff9acafbb5.jpg" /></a></div></div>
					</div>
					<div class="nowrap">(EXAMPLE GAME)</div>
					<span class="mostPlayedSmallText">(EXAMPLE) hrs</span><br />
					<a href="<?php echo $BasePath; ?>/id/User1/friendsthatplay/(UNDEFINED APPID)">View friends' activity</a>
				</div>
				<div class="rightGreyHR"><img src="<?php echo $BasePath; ?>/public/images/trans.gif" width="253" height="1" border="0" /></div>				<div class="mostPlayedBlock" onMouseover="showFMPBlock(3, 1)" onMouseout="showFMPBlock(3, 0)">
					<div id="fmpArrow3" class="flyoutArrowRight"><img src="<?php echo $BasePath; ?>/public/images/skin_1/flyoutArrowRight.gif" width="7" height="12" border="0" /></div>
					<div id="fmpPlayers3" class="mostPlayedPlayers" style="width:47px">
						<div class="friendBlockIcon floatRight">
							<div class="iconHolder_offline"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/id/User7"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
						</div>
						<br clear="right" />
					</div>
					<div class="mostPlayedBlockIcon">
						<div class="iconHolder_default"><div class="avatarIcon"><a href="/store.steampowered.com/app/(UNDEFINED APPID)"><img src="/../media/steamcommunity/public/images/apps/440/e3f595a92552da3d664ad00277fad2107345f743.jpg" /></a></div></div>
					</div>
					<div class="nowrap">(EXAMPLE GAME)</div>
					<span class="mostPlayedSmallText">(EXAMPLE) hrs</span><br />
					<a href="<?php echo $BasePath; ?>/id/User1/friendsthatplay/(UNDEFINED APPID)">View friends' activity</a>
				</div>
				<div class="rightGreyHR"><img src="<?php echo $BasePath; ?>/public/images/trans.gif" width="253" height="1" border="0" /></div>				<div class="mostPlayedBlock" onMouseover="showFMPBlock(4, 1)" onMouseout="showFMPBlock(4, 0)">
					<div id="fmpArrow4" class="flyoutArrowRight"><img src="<?php echo $BasePath; ?>/public/images/skin_1/flyoutArrowRight.gif" width="7" height="12" border="0" /></div>
					<div id="fmpPlayers4" class="mostPlayedPlayers" style="width:47px">
						<div class="friendBlockIcon floatRight">
							<div class="iconHolder_offline"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/profiles/User6"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
						</div>
						<br clear="right" />
					</div>
					<div class="mostPlayedBlockIcon">
						<div class="iconHolder_default"><div class="avatarIcon"><a href="/store.steampowered.com/app/(UNDEFINED APPID)"><img src="/../media/steamcommunity/public/images/apps/17050/817f2b15026b4df5dcdf422ce7b95b69cd12b23c.jpg" /></a></div></div>
					</div>
					<div class="nowrap">(EXAMPLE GAME)</div>
					<span class="mostPlayedSmallText">(EXAMPLE) hrs</span><br />
					<a href="<?php echo $BasePath; ?>/id/User1/friendsthatplay/(UNDEFINED APPID)">View friends' activity</a>
				</div>
				<div class="rightGreyHR"><img src="<?php echo $BasePath; ?>/public/images/trans.gif" width="253" height="1" border="0" /></div>				<div class="mostPlayedBlock" onMouseover="showFMPBlock(5, 1)" onMouseout="showFMPBlock(5, 0)">
					<div id="fmpArrow5" class="flyoutArrowRight"><img src="<?php echo $BasePath; ?>/public/images/skin_1/flyoutArrowRight.gif" width="7" height="12" border="0" /></div>
					<div id="fmpPlayers5" class="mostPlayedPlayers" style="width:47px">
						<div class="friendBlockIcon floatRight">
							<div class="iconHolder_offline"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/id/User6"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
						</div>
						<br clear="right" />
					</div>
					<div class="mostPlayedBlockIcon">
						<div class="iconHolder_default"><div class="avatarIcon"><a href="/store.steampowered.com/app/(UNDEFINED APPID)"><img src="/../media/steamcommunity/public/images/apps/4000/d9101cbeddcc4ff06c7fa1936c3f381b0bbf2e92.jpg" /></a></div></div>
					</div>
					<div class="nowrap">(EXAMPLE GAME)</div>
					<span class="mostPlayedSmallText">(EXAMPLE) hrs</span><br />
					<a href="<?php echo $BasePath; ?>/id/User1/friendsthatplay/(UNDEFINED APPID)">View friends' activity</a>
				</div>
							</div>
			<div class="rightSectionFooter"><img src="<?php echo $BasePath; ?>/public/images/skin_1/rightColFootRibbon2.gif" width="254" height="2" border="0" /></div>
<!-- /friends stats section -->

		</div>
<!-- /right side contents -->

		<h2>Control Panel</h2>
		<h1><?php echo $_SESSION['nickname']; ?></h1>

		<div class="vbreak">&nbsp;</div>

		<div id="tabs">
			<div class="tab" id="overviewTabOn">
				<div class="tabOnL"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpLeft.gif" width="2" height="2" border="0" /></div>
				<div class="tabOn">Overview</div>
				<div class="tabOnR"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpRight.gif" width="2" height="2" border="0" /></div>
			</div>
			<div class="tab" id="invitesTabOff">
				<div class="inviteBubble1">4</div>
				<div class="tabOffL"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpLeftDark.gif" width="2" height="2" border="0" /></div>
				<div class="tabOff"><a href="./home-tab-invites.htm">Invites</a></div>
				<div class="tabOffR"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpRightDark.gif" width="2" height="2" border="0" /></div>
			</div>
			<div class="tab" id="groupsTabOff">
				<div class="tabOffL"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpLeftDark.gif" width="2" height="2" border="0" /></div>
				<div class="tabOff"><a href="./home-tab-groups.htm">Groups</a></div>
				<div class="tabOffR"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpRightDark.gif" width="2" height="2" border="0" /></div>
			</div>
		</div>


<!-- overview tab -->

<!-- Blotter section -->
		<div class="mainSectionHeader">Blotter</div>
		<p class="sectionText">
		<a class="linkAction" href="<?php echo $BasePath; ?>/id/User1/blotteredit">Blotter Settings</a>
		<span class="infoBreak2">&nbsp;&nbsp;|&nbsp;&nbsp;</span> <a class="linkAction" href="<?php echo $BasePath; ?>/id/User1/blotter?p=0">View all recent</a>
		<span class="infoBreak2">&nbsp;&nbsp;|&nbsp;&nbsp;</span> <a class="linkAction" href="<?php echo $BasePath; ?>/id/User1/myhistory/myhistory.htm">My history</a>
		<br/></p>
				<div class="blotterBlock">
					<div class="blotterDate">&nbsp;Today</div>
					<div class="blotterIcon"><img src="<?php echo $BasePath; ?>/public/images/skin_1/blotter_screenshotpublished.gif" width="24" height="24" border="0" /></div>
					<div class="blotterDesc">
													<div class="friendBlockIcon_offline">
								<div class="iconHolder_offline" style="float:left; margin-right: 4px;"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/id/User6"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
							</div>
											  		<a href="<?php echo $BasePath; ?>/id/User6">User6</a> published <a href="<?php echo $BasePath; ?>/id/User6/screenshots">2 screenshots</a> in <a href="/store.steampowered.com/app/(UNDEFINED APPID)">(EXAMPLE GAME NAME)</a>					</div>
				</div>
				<div class="blotterBlock">
					<div class="blotterDate">&nbsp;</div>
					<div class="blotterIcon"><img src="<?php echo $BasePath; ?>/public/images/skin_1/blotter_achievement.gif" width="24" height="24" border="0" /></div>
					<div class="blotterDesc">
													<div class="friendBlockIcon_offline">
								<div class="iconHolder_offline" style="float:left; margin-right: 4px;"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/id/User6"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
							</div>
											  		<a href="<?php echo $BasePath; ?>/id/User6">User6</a> achieved <a href="/store.steampowered.com/app/(UNDEFINED APPID)">(EXAMPLE GAME NAME)</a>: (EXAMPLE GAME ACHIEVEMENT)					</div>
				</div>
				<div class="blotterBlock">
					<div class="blotterDate">&nbsp;</div>
					<div class="blotterIcon"><img src="<?php echo $BasePath; ?>/public/images/skin_1/blotter_wishlist.gif" width="24" height="24" border="0" /></div>
					<div class="blotterDesc">
													<div class="friendBlockIcon_online">
								<div class="iconHolder_online" style="float:left; margin-right: 4px;"><div class="avatarIcon"><a href="/User4"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
							</div>
											  		<a href="/User4">User3</a> wants <a href="steam://store/(EXAMPLEGAMEID)">(EXAMPLE GAME NAME)</a> (see <a href="/User4/wishlist">wishlist</a>).					</div>
				</div>
				<div class="blotterBlock blotterBlockWithDate">
					<div class="blotterDate">&nbsp;Jan 28</div>
					<div class="blotterIcon"><img src="<?php echo $BasePath; ?>/public/images/skin_1/blotter_game.gif" width="24" height="24" border="0" /></div>
					<div class="blotterDesc">
													<div class="friendBlockIcon_online">
								<div class="iconHolder_online" style="float:left; margin-right: 4px;"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/id/User5"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
							</div>
											  		<a href="<?php echo $BasePath; ?>/id/User5">User5</a> now owns <a href="steam://store/(Example Game Id Bought 1)">(Example Game Id Bought 1)</a>, <a href="steam://store/(Example Game Id Bought 2)">(Example Game Bought 2)</a>, <a href="steam://store/(Example Game Id Bought 3)">(Example Game Bought 3)</a>, <a href="steam://store/(Example Game Id Bought 4)">(Example Game Bought 4)</a>.					</div>
				</div>
				<div class="blotterBlock">
					<div class="blotterDate">&nbsp;</div>
					<div class="blotterIcon"><img src="<?php echo $BasePath; ?>/public/images/skin_1/blotter_comment.gif" width="24" height="24" border="0" /></div>
					<div class="blotterDesc">
													<div class="friendBlockIcon_offline">
								<div class="iconHolder_offline" style="float:left; margin-right: 4px;"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/id/User4"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
							</div>
											  		<a href="<?php echo $BasePath; ?>/id/User4">User4</a> added a comment to <a href="<?php echo $BasePath; ?>/id/User4">your profile</a>.					</div>
				</div>
				<div class="blotterBlock">
					<div class="blotterDate">&nbsp;</div>
					<div class="blotterIcon"><img src="<?php echo $BasePath; ?>/public/images/skin_1/blotter_friend.gif" width="24" height="24" border="0" /></div>
					<div class="blotterDesc">
													<div class="friendBlockIcon_online">
								<div class="iconHolder_online" style="float:left; margin-right: 4px;"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/profiles/User3"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
							</div>
											  		<a href="<?php echo $BasePath; ?>/profiles/User3">User6</a> and <a href="<?php echo $BasePath; ?>/profiles/76561198048103893">RandomUser</a> are now friends.					</div>
				</div>
				<div class="blotterBlock">
					<div class="blotterDate">&nbsp;</div>
					<div class="blotterIcon"><img src="<?php echo $BasePath; ?>/public/images/skin_1/blotter_achievement.gif" width="24" height="24" border="0" /></div>
					<div class="blotterDesc">
													<div class="friendBlockIcon_in-game">
								<div class="iconHolder_in-game" style="float:left; margin-right: 4px;"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/profiles/User3"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
							</div>
											  		<a href="<?php echo $BasePath; ?>/profiles/User3">User2</a> achieved <a href="/store.steampowered.com/app/(UNDEFINED APPID)">(EXAMPLE ACHIEVEMENT GAME)</a>: (EXAMPLE ACHIEVEMENT), (EXAMPLE ACHIEVEMENT), (EXAMPLE ACHIEVEMENT), (EXAMPLE ACHIEVEMENT), (EXAMPLE ACHIEVEMENT), (EXAMPLE ACHIEVEMENT)					</div>
				</div>
				<div class="blotterBlock">
					<div class="blotterDate">&nbsp;</div>
					<div class="blotterIcon"><img src="<?php echo $BasePath; ?>/public/images/skin_1/blotter_screenshotpublished.gif" width="24" height="24" border="0" /></div>
					<div class="blotterDesc">
													<div class="friendBlockIcon_online">
								<div class="iconHolder_online" style="float:left; margin-right: 4px;"><div class="avatarIcon"><a href="<?php echo $BasePath; ?>/id/User2"><img src="/../media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb.jpg" /></a></div></div>
							</div>
											  		<a href="<?php echo $BasePath; ?>/id/User2">User2</a> published a <a href="<?php echo $BasePath; ?>/id/User6/screenshots">Screenshot</a> in <a href="/store.steampowered.com/app/(UNDEFINED APPID)">(EXAMPLE GAME NAME)</a>				</div>
				</div>
		<div class="blotterVbreak" />&nbsp;</div>
<!-- /Blotter section -->

<!-- /overview tab -->

	<br clear="all" />

	</div>
</div>
<!-- /main contents -->
<!-- footer -->
<div id="footer">
	<div id="footerLogo"><img src="<?php echo $BasePath; ?>/public/images/skin_1/footerLogo.gif" width="94" height="26" border="0" /></div>
	<div id="footerText">
		&copy; Valve Corporation. All rights reserved. All trademarks are property of their respective owners in the US and other countries. Some geospatial data on this website is provided by <a href="/www.geonames.org/">geonames.org</a>.	</div>
</div>
<!-- /footer -->

</center>



</body>
</html>
