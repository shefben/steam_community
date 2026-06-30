<?php
// todo: some kind of preprocessing here?

if ($IsMyProfile)
{
	$CurrentPageType = 3;
}

$avatar_hash = $profile['avatarID'];

if (!isset($avatar_hash) || $avatar_hash == null)
{
	$avatar_hash = $default_avatar;
	$avatar_folder = substr($avatar_hash, 0, 2) . '/';
}
else
{
	$avatar_folder = substr($avatar_hash, 0, 2) . '/';
}

function GenerateMemberSince($dateString)
{
	// Create a DateTime object from the string
	$date = DateTime::createFromFormat('m/d/Y H:i:s', $dateString);

	// Check if the date was created successfully
	if ($date === false) {
		return 'Not Avaliable.';
	}

	// Format the date to the desired output
	return $date->format('F j, Y');
}

// This is stupid but it works so.
function getLastOnlineText($timestamp) {
    $current_time = time();
    $time_difference = $current_time - $timestamp;
    $seconds = $time_difference;
    $minutes = round($seconds / 60);
    $hours = round($minutes / 60);
    $days = round($hours / 24);
    $weeks = round($days / 7);
    $months = round($days / 30);
    $years = round($days / 365);
    
    if ($seconds <= 60) {
        return "Last Online: " . $seconds . " secs ago";
    } elseif ($minutes <= 60) {
        return "Last Online: " . $minutes . " mins ago";
    } elseif ($hours <= 24) {
        return "Last Online: " . $hours . " hrs, " . ($minutes % 60) . " mins ago";
    } elseif ($days <= 7) {
        return "Last Online: " . $days . " days ago";
    } elseif ($weeks <= 4) {
        return "Last Online: " . $weeks . " weeks ago";
    } elseif ($months <= 12) {
        return "Last Online: " . $months . " months ago";
    } else {
        return "Last Online: " . $years . " years ago";
    }
}


// Huge array. only require it when needed.
require_once($RootPath . '/include/countries.php');
?><!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<META http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<title>Steam Community :: ID :: <?php echo $profile_data2['nickname']; ?></title>
<link rel="shortcut icon" href="<?php echo $BasePath; ?>/favicon.ico" type="image/x-icon" />
<link rel="stylesheet" type="text/css" href="<?php echo $BasePath; ?>/public/css/skin_1/global.css" />
<link rel="stylesheet" type="text/css" href="<?php echo $BasePath; ?>/public/css/skin_1/profile.css" />
<link rel="stylesheet" type="text/css" href="<?php echo $BasePath; ?>/public/css/skin_1/header.css" />
<script type="text/javascript" language="javascript" src="<?php echo $BasePath; ?>/public/javascript/global.js"></script>
<script type="text/javascript" language="javascript" src="<?php echo $BasePath; ?>/public/javascript/modal.js"></script>
<script type="text/javascript" language="javascript" src="<?php echo $BasePath; ?>/public/javascript/profile_functions.js"></script>
<script language="javascript" src="<?php echo $BasePath; ?>/public/javascript/comment_functions.js"></script>
<script type="text/javascript" language="javascript">var avatar_base_url = "<?php echo $BasePath; ?>/steamcommunity/public/images/avatars/";</script>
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

<!-- profile status bit -->
			<div id="OnlineStatus">
			<div id="inCommon">
				<?php
$offlinedate = null;

if (isset($profile_data2['last_logoff']))
{
	$date = DateTime::createFromFormat('Y-m-d H:i:s', $profile_data2['last_logoff']);
	$offlinedate =  $date->getTimestamp();
}
elseif (isset($profile_data2['last_login']))
{
	$date = DateTime::createFromFormat('Y-m-d H:i:s', $profile_data2['last_login']);
	$offlinedate =  $date->getTimestamp();
}
else
{
	$offinedate = time();
}

switch ($profile_data2['status']) {
    case 0:
        echo '<p id="statusOfflineText">Last Online: ' . getLastOnlineText($offlinedate) . '</p>';
        break;
	case 3:
	case 2:
	case 1:
		echo '<div id="statusOnlineText"><img src="<?php echo $BasePath; ?>/public/images/skin_1/status_online.gif" width="102" height="14" border="0" /></div><br />';
		break;
	default:
		echo '<p id="statusOfflineText">Unimplemented status: '.$profile_data2['status'].'</p>';
		break;
}

?>


</div>
</div>
<!-- /profile status bit -->
<!-- actions section -->
<br /><?php if ($IsMyProfile) { ?>
			<div class="rightSectionHeader">Actions</div>
			<div id="rightActionBlock">
				<div class="actionItem">
					<div class="actionItemIcon"><a href="<?php echo $BasePath; ?>/id/user1/edit/edit.htm"><img src="<?php echo $BasePath; ?>/public/images/skin_1/iconEdit.gif" width="16" height="16" border="0" /></a></div>
					<a class="linkAction" href="<?php echo $BasePath; ?>/profiles/<?php echo $ProfileURL; ?>/edit">Edit my Profile</a>
				</div>
			</div>
			<div id="rightActionBlockFooter"><img src="<?php echo $BasePath; ?>/public/images/trans.gif" width="254" height="8" border="0" /></div><?php } else { ?>
			<div class="rightSectionHeader">Actions</div>
			<div id="rightActionBlock">
				<div class="actionItem">
					<div class="actionItemIcon"><a href="steam://friends/add/<?php echo $_GET['id']; ?>"><img src="<?php echo $BasePath; ?>/public/images/skin_1/iconAdd.gif" width="16" height="16" border="0" /></a></div>
					<a class="linkAction" href="steam://friends/add/<?php echo $_GET['id']; ?>">Add to your friends list</a>
				</div>
			</div><?php } ?>
<!-- /actions section -->

<!-- stats section -->
			<div class="rightSectionHeader">Gameplay Stats</div>
			<div class="rightStatsBlock">
				<div class="statsItem">
					<div class="statsItemName">Member since:</div>
					<?php
echo GenerateMemberSince($profile_data1['AccountCreationTime']);
?>				</div>
				<div class="rightGreyHR"><img src="<?php echo $BasePath; ?>/public/images/trans.gif" width="253" height="1" border="0" /></div>

				<div class="statsItem">
					<div class="statsItemName">Steam Rating:</div>
					69 - pretty gay				</div>
				

				<?php 
				//<div class="rightGreyHR"><img src="<?php echo $BasePath; ?>/public/images/trans.gif" width="253" height="1" border="0" /></div>
				// game hours shit here.
				?>
			</div>
			<div class="rightSectionFooter"><img src="<?php echo $BasePath; ?>/public/images/skin_1/rightColFootRibbon2.gif" width="254" height="2" border="0" /></div>
<!-- /stats section -->

<!-- friends section -->
			<div class="rightSectionHeader">Friends</div>
			<div class="rightSectionHolder">
<div id="friendBlocks">
			<p class="rightText"><a class="linkStandard" href="<?php echo $BasePath; ?>/actions/Search">You don't have any friends yet, lets find some.</a></p>
</div>			</div>
			<div class="rightSectionFooter"><img src="<?php echo $BasePath; ?>/public/images/skin_1/rightColFootRibbon.gif" width="254" height="2" border="0" /></div>

<!-- /friends section -->

		</div>
<!-- /right side contents -->

		<h2>Steam Profile</h2>
		<h1><?php echo $profile_data2['nickname']; ?></h1>
<!--		<div class="greyHR"><img src="<?php echo $BasePath; ?>/public/images/trans.gif" width="541" height="1" border="0" /></div> -->

<!-- profile section -->
		<div class="mainSectionHeader">Profile <span class="underscoreColor">_</span></div>

		<div id="profileBlock" class="clearfix">
			<div id="profileAvatar">
				<div class="avatarHolder_default"><div class="avatarFull"><img src="<?php echo $BasePath; ?>/public/images/avatars/<?php echo $avatar_folder . $avatar_hash; ?>_full.jpg" /></div></div>
			</div><?php if ($profile['headLine'] != '') { echo '			<h1>' . $profile['headLine'] . '</h1>'; }
if ($profile['real_name'] != '') { echo '			<h2>' . $profile['real_name'] . '</h2>'; }
if ($profile['country'] != '')
{
	// TODO: in the future support state and city stuff.
	echo '			<h2>';
	// Silence invalid entries. If the user changes this then not my fault its invalid.
	echo @$country_code[$profile['country']];
	
	if ($profile['state']) {
		echo ' ,' . $profile['state'];
	}
	
	if ($profile['city']) {
		echo ' ,' . $profile['city'];
	}
	
	echo '&nbsp; <img style="margin-bottom:-2px" src="<?php echo $BasePath; ?>/public/images/countryflags/' . strtolower($profile['country']) . '.gif" border="0" />';
	
	echo '</h2>';
}
if ($profile['summary'] != '')
{
	echo '<p class="sectionText">' . $profile['summary'] . '</p>';
}

for ($i = 1; $i < 4; $i++) {
    if ($profile['website_url'.$i] != '')
	{
		// Need to output the url.
		// but first do we have a title?
		if ($profile['website_title'.$i] != '')
		{
			echo '			<a class="linkBlue externalLink" href="' . $profile['website_url'.$i] . '" target="_blank">' . $profile['website_title'.$i] . '</a> <img src="<?php echo $BasePath; ?>/public/images/skin_1/iconExternalLink.gif" width="8" height="8" border="0">';
		}
		else
		{
			echo '			<a class="linkBlue externalLink" href="' . $profile['website_url'.$i] . '" target="_blank">' . $profile['website_url'.$i] . '</a> <img src="<?php echo $BasePath; ?>/public/images/skin_1/iconExternalLink.gif" width="8" height="8" border="0">';
		}
		echo '			<br>';
	}
}
?>
<!-- /profile section -->
		<br clear="left" />
<!-- comments section -->
		<div class="mainSectionHeader">Comments <span class="underscoreColor">_</span></div>
<?php if ($IsLoggedIn) {?>			<div class="commentNotes">
				<form class="smallForm" id="commentEditForm" name="commentEditForm" method="POST" onSubmit="return false"><input type="hidden" id="formSubURL" name="subURL" value="/id/user1/addcomment" /><input type="hidden" name="adding" value="1" />
				<textarea onkeyup="checkCommentInput()" onpaste="checkCommentInput()" onFocus="clearCommentInput()" onBlur="restoreCommentInput()" cols="70" rows="1" name="comment" id="commentInput">Post a comment here...</textarea>
				<div id="commentSave">
					<input type="image" id="imageSave" onMouseDown="javascript:validateCommentSubmit()" onMouseover="iSwap('imageSave','skin_1/buttonPost2Over.gif')" onMouseout="iSwap('imageSave','skin_1/buttonPost2.gif')" src="<?php echo $BasePath; ?>/public/images/skin_1/buttonPost2.gif" width="80" height="20" border="0" style="border:0;" alt="Save" />
				</div>
				</form>
			</div>
<?php } ?>
			<br />
<?php 
// Comments block here.
?>
			<br clear="left" />
			<?php
// <div class="commentNotes"><a href="<?php echo $BasePath; ?>/id/user1/allcomments/allcomments.htm">View all 2 comments</a></div>
// no comments / view x comments here
//echo '<div class="commentNotes">No comments.</div>'
?>
<!-- /comments section -->
		<br clear="left" />

<!-- groups section -->
		<div class="mainSectionHeader">Groups <span class="underscoreColor">_</span></div>
		<br clear="left" />
<!-- /groups section -->
		<br clear="left" />
		<br clear="left" />





	<br clear="all" />
	</div>
<!-- /main contents -->
</div>
</div>
<!-- footer -->
<div id="footer">
	<div id="footerLogo"><img src="<?php echo $BasePath; ?>/public/images/skin_1/footerLogo.gif" width="94" height="26" border="0" /></div>
	<div id="footerText">
		&copy; Valve Corporation. All rights reserved. All trademarks are property of their respective owners in the US and other countries. Some geospatial data on this website is provided by <a href="http://www.geonames.org/">geonames.org</a>.	</div>
</div>
<!-- /footer -->

</center>
</body>
</html>