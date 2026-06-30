<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "/www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<META http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<title>Steam Community :: Edit Profile</title>
<link rel="shortcut icon" href="<?php echo $BasePath; ?>/favicon.ico" type="image/x-icon" />
<link href="<?php echo $BasePath; ?>/public/css/skin_1/global.css?v=185539828" rel="stylesheet" type="text/css" />
<link href="<?php echo $BasePath; ?>/public/css/skin_1/profile_edit.css?v=1188492278" rel="stylesheet" type="text/css" />
<link href="<?php echo $BasePath; ?>/public/css/skin_1/header.css?v=2949346048" rel="stylesheet" type="text/css" />
<script type="text/javascript" src="<?php echo $BasePath; ?>/public/javascript/prototype-1.6.0.2.js?v=1634393543&l=portuguese"></script>
<script type="text/javascript" src="<?php echo $BasePath; ?>/public/javascript/scriptaculous/scriptaculous.js?v=2361208777&l=portuguese&load=effects,controls,slider"></script>
<script type="text/javascript" src="<?php echo $BasePath; ?>/public/javascript/global.js?v=3661003391&l=portuguese"></script>
<script type="text/javascript" src="<?php echo $BasePath; ?>/public/javascript/profile_edit_functions.js?v=3"></script>
<script type="text/javascript" src="<?php echo $BasePath; ?>/public/javascript/modal.js?v=1837892742&l=portuguese"></script>
<script language="javascript">
var baseEditUrl = "<?php echo $BasePath; ?>/actions/EditProcess?sId=(STEAMID)";
var favoriteGameModal_iframe_base = "<?php echo $BasePath; ?>/actions/FavoriteGameModal?sId=(STEAMID)&skin_id=1&favorite=";
var favoriteGameModal_iframe_src = favoriteGameModal_iframe_base + "";
var inClient = true;
var BASE_URL = "<?php echo $BasePath; ?>/";
var THIS_URL = "<?php echo $BasePath; ?>/id/user1/edit";
var forcePrimarySaveButton = 0;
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

		<h2>Edit Profile</h2>
		<h1 id="headerPersonaName">This page is static</h1>
		<div class="vbreak">&nbsp;</div>

		<div id="tabs">
			<div class="tab" id="profileTabOff">
				<div class="tabOffL"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpLeftDark.gif" width="2" height="2" border="0" /></div>
				<div class="tabOff"><a href="<?php echo $BasePath; ?>/profiles/<?php echo $ProfileURL; ?>/edit">Profile</a></div>
				<div class="tabOffR"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpRightDark.gif" width="2" height="2" border="0" /></div>
			</div>
			<div class="tab" id="groupsTabOn">
				<div class="tabOnL"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpLeft.gif" width="2" height="2" border="0" /></div>
				<div class="tabOn">Groups</div>
				<div class="tabOnR"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpRight.gif" width="2" height="2" border="0" /></div>
			</div>
			<div class="tab" id="settingsTabOff">
				<div class="tabOffL"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpLeftDark.gif" width="2" height="2" border="0" /></div>
				<div class="tabOff"><a href="<?php echo $BasePath; ?>/profiles/<?php echo $ProfileURL; ?>/edit/settings">Settings</a></div>
				<div class="tabOffR"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpRightDark.gif" width="2" height="2" border="0" /></div>
			</div>
		</div>

		<div class="formRow">
			<div class="formRowDesc"><span class="descArrow">&#187;</span> <span class="whiteText">Your primary group</span> is the one that will display most prominently on your profile page</div>
			<div class="formRowFields noPadding" style="padding-top:5px;">Testgroup1</div>
			<div class="formRowTitle">Primary Group:<br /><span class="titleSubtext"></span></div>
		</div>
		<div class="formRow">
			<div class="formRowDesc"><span class="whiteText">&nbsp;</span></div>
			<div class="formRowFields">
				<div id="primaryGroupAvatar">
					<div class="avatarHolder_default"><div class="avatarFull"><img id="primaryGroupAvatarImage" src="/media/steamcommunity/public/images/avatars/fe/fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb_full.jpg" /></div></div>
				</div>
				<span id="groupLink"><a class="linkStandard" href="<?php echo $BasePath; ?>/groups/maxdm">Visit Testgroup1's profile</a></span><br />
			</div>
			<div class="formRowTitle">&nbsp;<span class="titleSubtext"></span></div>
		</div>
		<br clear="both" />
		<br />
		<div class="formRow">
			<div class="formRowDesc"><span class="whiteText">&nbsp;</span></div>
			<div class="formRowFields">
				<a class="linkStandard" href="<?php echo $BasePath; ?>/actions/GroupList?onlyPublic=1">Browse Public groups to join</a>
			</div>
			<div class="formRowTitle">&nbsp;<span class="titleSubtext"></span></div>
		</div>
		<br clear="both" />

		<br clear="both" />
		<br />
		<br />
	</div>
<!-- /main contents -->
</div>
<!-- footer -->
<div id="footer">
	<div id="footerLogo"><img src="<?php echo $BasePath; ?>/public/images/skin_1/footerLogo.gif" width="94" height="26" border="0" /></div>
	<div id="footerText">
		&copy; 2009 Valve Corporation. All rights reserved. All trademarks are property of their respective owners in the US and other countries. Some geospatial data on this website is provided by <a href="http://www.geonames.org/">geonames.org</a>.	</div>
</div>
<!-- /footer -->


</center>
</body>
</html>
