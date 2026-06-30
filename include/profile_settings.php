<?php
// This page dont submit in client god damn it.
/*
array(3) {
  ["type"]=>
  string(15) "profileSettings"
  ["privacySetting"]=>
  string(6) "public"
  ["commentSetting"]=>
  string(13) "commentanyone"
}
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	echo var_dump($_POST);
}
?><!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/html4/loose.dtd">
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
var BASE_URL = "<?php echo $BasePath; ?>/profiles/<?php echo $ProfileURL; ?>/edit";
var THIS_URL = "<?php echo $BasePath; ?>/profiles/<?php echo $ProfileURL; ?>/edit/settings";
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
		<h1 id="headerPersonaName"><?php echo $_SESSION['nickname']; ?></h1>
		<div class="vbreak">&nbsp;</div>

		<div id="tabs">
			<div class="tab" id="profileTabOff">
				<div class="tabOffL"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpLeftDark.gif" width="2" height="2" border="0" /></div>
				<div class="tabOff"><a href="<?php echo $BasePath; ?>/profiles/<?php echo $ProfileURL; ?>/edit">Profile</a></div>
				<div class="tabOffR"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpRightDark.gif" width="2" height="2" border="0" /></div>
			</div>
			<div class="tab" id="groupsTabOff">
				<div class="tabOffL"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpLeftDark.gif" width="2" height="2" border="0" /></div>
				<div class="tabOff"><a href="<?php echo $BasePath; ?>/profiles/<?php echo $ProfileURL; ?>/edit/groups">Groups</div>
				<div class="tabOffR"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpRightDark.gif" width="2" height="2" border="0" /></div>
			</div>
			<div class="tab" id="settingsTabOn">
				<div class="tabOnL"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpLeftDark.gif" width="2" height="2" border="0" /></div>
				<div class="tabOn"><a href="<?php echo $BasePath; ?>/profiles/<?php echo $ProfileURL; ?>/edit/settings">Settings</a></div>
				<div class="tabOnR"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpRightDark.gif" width="2" height="2" border="0" /></div>
			</div>
		</div>

		<form class="smallForm" id="editForm" name="editForm" method="POST" action="<?php echo $BasePath; ?>/profiles/<?php echo $ProfileURL; ?>/edit/settings">
		<input type="hidden" name="type" value="profileSettings" />

		<div class="formRow">
			<div class="formRowDesc"><span class="descArrow">&#187;</span> You can choose whether your profile page is viewable to the public, only to other Steam users, only to your friends to friends of friends, or set it so only you can view it.</div>
			<div class="formRowFields">
				<div class="darkGrey">
				<input type="radio" class="inputRadio noPadding" name="privacySetting" value="private" <?php if ($profile['profile_visibility'] == 3) { echo "checked"; } ?>>
					<span class="lightGrey">Private</span> - Only you can view your profile page</div>
				<div class="darkGrey2">
				<input type="radio" class="inputRadio noPadding" name="privacySetting" value="friendsonly" <?php if ($profile['profile_visibility'] == 1) { echo "checked"; } ?>>
					<span class="lightGrey">Friends Only</span> - Only viewable by friends</div>
				<div class="darkGrey2">
				<input type="radio" class="inputRadio noPadding" name="privacySetting" value="public" <?php if ($profile['profile_visibility'] == 0) { echo "checked"; } ?>>
					<span class="lightGrey">Public</span> - Viewable by anyone on the World-Wide Web</div>
			</div>
			<div class="formRowTitle">Profile Status:<br /><span class="titleSubtext"></span></div>
		</div>
		<br clear="both" />
		<br />
		<br />
		<div class="formRow">
			<div class="formRowDesc"><span class="descArrow">&#187;</span> Choose who is allowed to leave comments on your profile page - anyone, only your friends, or only you.</div>
			<div class="formRowFields">
				<div class="darkGrey">
				<input type="radio" class="inputRadio noPadding" name="commentSetting" value="commentselfonly" <?php if ($profile['profile_visibility'] == 2) { echo "checked"; } ?>>
					<span class="lightGrey">Private</span> - No one can leave comments except for you.</div>
				<div class="darkGrey2">
				<input type="radio" class="inputRadio noPadding" name="commentSetting" value="commentfriendsonly" <?php if ($profile['profile_visibility'] == 1) { echo "checked"; } ?>>
					<span class="lightGrey">Friends Only</span> - Only your friends can leave comments.</div>
				<div class="darkGrey2">
				<input type="radio" class="inputRadio noPadding" name="commentSetting" value="commentanyone" <?php if ($profile['profile_visibility'] == 0) { echo "checked"; } ?>>
					<span class="lightGrey">Public</span> - Anyone can leave comments.</div>
			</div>
			<div class="formRowTitle">Comment Permissions:<br /><span class="titleSubtext"></span></div>
		</div>
		<br />
		<br />
		<br />
		<br />
		<div class="formRow">
			<div class="formRowDesc"><span class="whiteText">&nbsp;</span></div>
			<div class="formRowFields"><a href="javascript:submit_fix()" onMouseover="iSwap('saveImage','skin_1/buttonSaveOver.gif')" onMouseout="iSwap('saveImage','skin_1/buttonSave.gif')"><img id="saveImage" src="<?php echo $BasePath; ?>/public/images/skin_1/buttonSave.gif" width="104" height="25" border="0" /></a></div>
			<div class="formRowTitle">&nbsp;<span class="titleSubtext"></span></div>
		</div>

		</form>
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
<script>
function submit_fix()
{
	document.getElementById( 'editForm' ).submit();
}
</script>
</html>
