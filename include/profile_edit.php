<?php

// type=profileSave&personaName=asdasd&real_name=&headline=&summary=No+information+given.&customURL=76561197960265748&country=&state=&city=&weblink_1_title=&weblink_1_url=&weblink_2_title=&weblink_2_url=&weblink_3_title=&weblink_3_url=
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (!isset($_POST['type']))
	{
		die('Not allowed.');
	}
	else
	{
		switch ($_POST['type']) {
			case 'profileSave': //Future proof
				break;
			default:
				die('Not allowed.');
		}
	}
	
	$ReqType = strtolower($_POST['type']);
	
	if ($ReqType == 'profilesave')
	{
		// Update full profile.
		echo "profile-save: " . var_dump($_POST) . "<br>";
		
		$friendRegistryID = $ProfileUserID;
		
		$real_name = $profile['real_name'];
		$headline = $profile['headLine'];
		$summary = $profile['summary'];
		$profile_url = $profile['profile_url'];
		$country = $profile['country'];
		$state = $profile['state'];
		$city = $profile['city'];
		
		$website_title1 = $profile['website_title1'];
		$website_url1 = $profile['website_url1'];
		$website_title2 = $profile['website_title2'];
		$website_url2 = $profile['website_url2'];
		$website_title3 = $profile['website_title3'];
		$website_url3 = $profile['website_url3'];
		
		$avatarID = $profile['avatarID'];
		$profile_visibility = $profile['profile_visibility'];
		$comment_permissions = $profile['comment_permissions'];
		
		// FIXME: Need to validate values are not too long or short.
		
		if (isset($_POST['personaName'])) { die('Sorry this dont work.'); }
		if (isset($_POST['real_name'])) { $real_name = $_POST['real_name']; }
		if (isset($_POST['headline'])) { $headline = $_POST['headline']; }
		if (isset($_POST['summary'])) { $summary = $_POST['summary']; }
		if (isset($_POST['customURL'])) { $profile_url = $_POST['customURL']; }
		if (isset($_POST['country'])) { $country = $_POST['country']; }
		if (isset($_POST['state'])) { $state = $_POST['state']; }
		if (isset($_POST['city'])) { $city = $_POST['city']; }
		
		if (isset($_POST['weblink_1_title'])) { $website_title1 = $_POST['weblink_1_title']; }
		if (isset($_POST['weblink_1_url'])) { $website_url1 = $_POST['weblink_1_url']; }
		
		if (isset($_POST['weblink_2_title'])) { $website_title2 = $_POST['weblink_2_title']; }
		if (isset($_POST['weblink_2_url'])) { $website_url2 = $_POST['weblink_2_url']; }
		
		if (isset($_POST['weblink_3_title'])) { $website_title3 = $_POST['weblink_3_title']; }
		if (isset($_POST['weblink_3_url'])) { $website_url3 = $_POST['weblink_3_url']; }
		
		$sql = "UPDATE `community_profile` SET `real_name` = :real_name, `headLine` = :headLine, `summary` = :summary, `profile_url` = :profile_url, `country` = :country, `state` = :state, `city` = :city, `website_title1` = :website_title1, `website_url1` = :website_url1, `website_title2` = :website_title2, `website_url2` = :website_url2, `website_title3` = :website_title3, `website_url3` = :website_url3, `avatarID` = :avatarID, `profile_visibility` = :profile_visibility, `comment_permissions` = :comment_permissions WHERE `friendRegistryID` = :friendRegistryID;";
		$stmt = $pdo->prepare($sql);
		$stmt->bindParam(':friendRegistryID', $friendRegistryID, PDO::PARAM_INT);
		$stmt->bindParam(':real_name', $real_name, PDO::PARAM_STR);
		$stmt->bindParam(':headLine', $headline, PDO::PARAM_STR);
		$stmt->bindParam(':summary', $summary, PDO::PARAM_STR);
		$stmt->bindParam(':profile_url', $profile_url, PDO::PARAM_STR);
		
		$stmt->bindParam(':country', $country, PDO::PARAM_STR);
		$stmt->bindParam(':state', $state, PDO::PARAM_STR);
		$stmt->bindParam(':city', $city, PDO::PARAM_STR);
		
		$stmt->bindParam(':website_title1', $website_title1, PDO::PARAM_STR);
		$stmt->bindParam(':website_url1', $website_url1, PDO::PARAM_STR);
		$stmt->bindParam(':website_title2', $website_title2, PDO::PARAM_STR);
		$stmt->bindParam(':website_url2', $website_url2, PDO::PARAM_STR);
		$stmt->bindParam(':website_title3', $website_title3, PDO::PARAM_STR);
		$stmt->bindParam(':website_url3', $website_url3, PDO::PARAM_STR);
		
		$stmt->bindParam(':avatarID', $avatarID, PDO::PARAM_STR);
		$stmt->bindParam(':profile_visibility', $profile_visibility, PDO::PARAM_STR);
		$stmt->bindParam(':comment_permissions', $comment_permissions, PDO::PARAM_STR);
		
		$stmt->execute();
		
		
		// This is really sad.
		$profile = GetProfileData($ProfileUserID);
	}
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

$CurrentPageType = 2;

// Huge array. only require it when needed.
require_once($RootPath . '/include/countries.php');

?><!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<META http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<title>Steam Community :: Edit Profile</title>
<link rel="shortcut icon" href="<?php echo $BasePath; ?>/favicon.ico" type="image/x-icon" />
<link rel="stylesheet" type="text/css" href="<?php echo $BasePath; ?>/public/css/skin_1/global.css" />
<link rel="stylesheet" type="text/css" href="<?php echo $BasePath; ?>/public/css/skin_1/profile_edit.css" />
<link rel="stylesheet" type="text/css" href="<?php echo $BasePath; ?>/public/css/skin_1/header.css" />
<script language="javascript" src="<?php echo $BasePath; ?>/public/javascript/global.js"></script>
<script language="javascript" src="<?php echo $BasePath; ?>/public/javascript/profile_edit_functions.js?v=3"></script>
<script language="javascript" src="<?php echo $BasePath; ?>/public/javascript/modal.js"></script>
<script language="javascript">
var baseEditUrl = "<?php echo $BasePath; ?>/actions/EditProcess?sId=<?php echo $_SESSION['my_steamid']; ?>";
var favoriteGameModal_iframe_base = "<?php echo $BasePath; ?>/actions/FavoriteGameModal?sId=<?php echo $_SESSION['my_steamid']; ?>&skin_id=1&favorite=";
var favoriteGameModal_iframe_src = favoriteGameModal_iframe_base + "130";
var inClient = true;
var BASE_URL = "<?php echo $BasePath; ?>/";
var THIS_URL = "<?php echo $BasePath; ?>/profiles/<?php echo $ProfileURL; ?>/edit";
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
			<div class="tab" id="profileTabOn">
				<div class="tabOnL"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpLeft.gif" width="2" height="2" border="0" /></div>
				<div class="tabOn">Profile</div>
				<div class="tabOnR"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpRight.gif" width="2" height="2" border="0" /></div>
			</div>
			<div class="tab" id="groupsTabOff">
				<div class="tabOffL"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpLeftDark.gif" width="2" height="2" border="0" /></div>
				<div class="tabOff"><a href="<?php echo $BasePath; ?>/profiles/<?php echo $ProfileURL; ?>/edit/groups">Groups</a></div>
				<div class="tabOffR"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpRightDark.gif" width="2" height="2" border="0" /></div>
			</div>
			<div class="tab" id="settingsTabOff">
				<div class="tabOffL"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpLeftDark.gif" width="2" height="2" border="0" /></div>
				<div class="tabOff"><a href="<?php echo $BasePath; ?>/profiles/<?php echo $ProfileURL; ?>/edit/settings">Settings</a></div>
				<div class="tabOffR"><img src="<?php echo $BasePath; ?>/public/images/skin_1/greyCornerUpRightDark.gif" width="2" height="2" border="0" /></div>
			</div>
		</div>
		<form class="smallForm" id="editForm" name="editForm" method="POST" action="<?php echo $BasePath; ?>/profiles/<?php echo $ProfileURL; ?>/edit">

		<input type="hidden" name="type" value="profileSave" />
		<input type="hidden" id="current_country" value="<?php echo $profile['country']; ?>" />
		<input type="hidden" id="current_state" value="<?php echo $profile['state']; ?>" />
		<input type="hidden" id="current_city" value="<?php echo $profile['city']; ?>" />


		<!--<div class="formRow">
			<div class="formRowDesc"><span class="whiteText">&nbsp;</span></div>
			<div class="formRowFields"><input type="text" class="dynInput inputText" name="personaName" id="personaName" size="30" value="<?php echo $_SESSION['nickname']; ?>" /></div>
			<div class="formRowTitle">Profile Name:<br /><span class="titleSubtext"></span></div>
		</div>!-->
		<div class="formRow">
			<div class="formRowDesc"><span class="descArrow">&#187;</span> <span class="whiteText">Including</span> your real name can help your friends find you.</div>
			<div class="formRowFields"><input type="text" class="dynInput inputText" name="real_name" id="real_name" size="30" value="<?php echo $profile['real_name']; ?>" /></div>
			<div class="formRowTitle">Real Name:<br /><span class="titleSubtext"></span></div>
		</div>
		<div class="formRow">
			<div class="formRowDesc"><span class="whiteText">&nbsp;</span></div>
			<div class="formRowFields"><input type="text" class="dynInput inputText" name="headline" id="headline" size="30" value="<?php echo $profile['headLine']; ?>" /></div>
			<div class="formRowTitle">Headline:<br /><span class="titleSubtext"></span></div>
		</div>
		<div class="formRow">
			<div class="formRowDesc"><span class="descArrow">&#187;</span> <span class="whiteText">Tell the world</span> how awesome you are ... or that you really like cookies.</div>
			<div class="formRowFields"><textarea cols="30" rows="4" name="summary" id="summary" class="dynInput"><?php echo $profile['summary']; ?></textarea></div>
			<div class="formRowTitle">Summary:<br /><span class="titleSubtext"></span></div>
		</div>

		<br clear="all" />
		<div class="greyHR"><img src="<?php echo $BasePath; ?>/public/images/trans.gif" width="541" height="1" border="0" /></div>

		<div class="formRow">
			<div class="formRowDesc"><span class="descArrow">&#187;</span> <span class="whiteText">A custom URL</span> gives you an easy way to tell friends where to find your profile.</div>
			<div class="formRowFields noPadding">http://steamcommunity.com/profiles/<input type="text" class="dynInput inputText" name="customURL" id="customURL" value="<?php echo $profile['profile_url']; ?>" />/</div>
			<div class="formRowTitle">Custom URL:<br /><span class="titleSubtext"></span></div>
		</div>

		<div class="greyHR"><img src="<?php echo $BasePath; ?>/public/images/trans.gif" width="541" height="1" border="0" /></div>

		<div class="formRow">
			<div class="formRowDesc"><span class="descArrow">&#187;</span> <span class="whiteText">Choosing your location</span> is a great way to connect with other local players, groups and friends.</div>
			<div class="formRowFields">
			<select name="country" id="country" class="dynInput">
<?php
foreach ($country_code as $code => $name) {
	if ($code != $profile['country'])
	{
		echo '				<option value="'.$code.'">'.$name.'</option>'."\r\n";
	}
	else
	{
		echo '				<option value="'.$code.'"selected>'.$name.'</option>'."\r\n";
	}
}
?>
			</select>
			</div>
			<div class="formRowTitle">Country:<br /><span class="titleSubtext"></span></div>
		</div>

		<div class="formRow" id="stateContainer">
			<div class="formRowDesc"><span class="whiteText">&nbsp;</span></div>
			<div class="formRowFields">
			<select name="state" id="state" class="dynInput">
				<option value=""selected>(Do not display)</option>
			</select>
			</div>
			<div class="formRowTitle">State/Province:<br /><span class="titleSubtext"></span></div>
		</div>

		<div class="formRow" id="cityContainer">
			<div class="formRowDesc"><span class="whiteText">&nbsp;</span></div>
			<div class="formRowFields">
			<select name="city" id="city" class="dynInput">
				<option value="">(Do not display)</option>
			</select>
			</div>
			<div class="formRowTitle">City:<br /><span class="titleSubtext"></span></div>
		</div>

		<div class="greyHR"><img src="<?php echo $BasePath; ?>/public/images/trans.gif" width="541" height="1" border="0" /></div>

		<div class="formRow">
			<div class="formRowDesc">&nbsp;</div>
			<div class="formRowFields">
				<div id="avatarBlockFull"><img src="<?php echo $BasePath; ?>/public/images/avatars/<?php echo $avatar_folder . '/' . $avatar_hash; ?>_full.jpg" id="avatar_full_img" width="184" height="184" border="0" />
					<p class="avatarSizeDesc">184px</p>
				</div>
				<div id="avatarBlockMedium"><img src="<?php echo $BasePath; ?>/public/images/avatars/<?php echo $avatar_folder . '/' . $avatar_hash; ?>_medium.jpg" id="avatar_medium_img" width="64" height="64" border="0" />
					<p class="avatarSizeDesc">64px</p>
				</div>
				<div id="avatarBlockIcon"><img src="<?php echo $BasePath; ?>/public/images/avatars/<?php echo $avatar_folder . '/' . $avatar_hash; ?>.jpg" id="avatar_icon_img" width="32" height="32" border="0" />
					<p class="avatarSizeDesc">32px</p>
				</div>
			</div>
			<div class="formRowTitle noPadding">Avatar:<br /><span class="titleSubtext"></span></div>
		</div>
		<div class="formRow"><a name="avatar"></a>
			<div class="formRowDesc"><span class="whiteText">&nbsp;</span></div>
			<div class="formRowFields">
				<iframe id="avatarUploaderFrame" src="<?php echo $BasePath; ?>/actions/FileUploader?type=player_avatar_image&sId=<?php echo $_SESSION['my_steamid']; ?>&bgColor=262627" width="400" height="30" border="0" frameborder="no"></iframe>
				<br />
				Upload an image or <a href="<?php echo $BasePath; ?>/actions/GameAvatars/">choose from Official Game Avatars</a>.			</div>
			<div class="formRowTitle">&nbsp;<span class="titleSubtext"></span></div>
		</div>
		<div class="formRow">
			<div class="formRowDesc"><span class="whiteText">&nbsp;</span></div>

			<div class="formRowTitle">&nbsp;<span class="titleSubtext"></span></div>
		</div>

		<br clear="all" />
		<div class="greyHR"><img src="<?php echo $BasePath; ?>/public/images/trans.gif" width="541" height="1" border="0" /></div>

		<div class="formRow websiteTitle">
			<div class="formRowDesc"><span class="descArrow">&#187;</span> <span class="whiteText">Add links</span> to your favorite sites, profiles, or photos of your chia pet collection.  You can have 3 links.</div>
			<div class="formRowFields"><input type="text" class="dynInput" name="weblink_1_title" id="weblink_1_title" size="30" value="<?php echo $profile['website_title1']; ?>" /></div>
			<div class="formRowTitle">Website Title:<br /><span class="titleSubtext"></span></div>
		</div>
		<br clear="all" />
		<div class="formRow websiteLink">
			<div class="formRowDesc"><span class="whiteText">&nbsp;</span></div>
			<div class="formRowFields"><input type="text" class="dynInput" name="weblink_1_url" id="weblink_1_url" size="30" value="<?php echo $profile['website_url1']; ?>" /></div>
			<div class="formRowTitle">Website URL:<br /><span class="titleSubtext"></span></div>
		</div>

		<div class="formRow websiteTitle">
			<div class="formRowDesc"><span class="whiteText">&nbsp;</span></div>
			<div class="formRowFields"><input type="text" class="dynInput" name="weblink_2_title" id="weblink_2_title" size="30" value="<?php echo $profile['website_title2']; ?>" /></div>
			<div class="formRowTitle">Website Title:<br /><span class="titleSubtext"></span></div>
		</div>
		<br clear="all" />
		<div class="formRow websiteLink">
			<div class="formRowDesc"><span class="whiteText">&nbsp;</span></div>
			<div class="formRowFields"><input type="text" class="dynInput" name="weblink_2_url" id="weblink_2_url" size="30" value="<?php echo $profile['website_url2']; ?>" /></div>
			<div class="formRowTitle">Website URL:<br /><span class="titleSubtext"></span></div>
		</div>

		<div class="formRow websiteTitle">
			<div class="formRowDesc"><span class="whiteText">&nbsp;</span></div>
			<div class="formRowFields"><input type="text" class="dynInput" name="weblink_3_title" id="weblink_3_title" size="30" value="<?php echo $profile['website_title3']; ?>" /></div>
			<div class="formRowTitle">Website Title:<br /><span class="titleSubtext"></span></div>
		</div>
		<br clear="all" />
		<div class="formRow websiteLink">
			<div class="formRowDesc"><span class="whiteText">&nbsp;</span></div>
			<div class="formRowFields"><input type="text" class="dynInput" name="weblink_3_url" id="weblink_3_url" size="30" value="<?php echo $profile['website_url3']; ?>" /></div>
			<div class="formRowTitle">Website URL:<br /><span class="titleSubtext"></span></div>
		</div>

		<div class="greyHR"><img src="<?php echo $BasePath; ?>/public/images/trans.gif" width="541" height="1" border="0" /></div>

		<div class="formRow">
			<div class="formRowDesc"><span class="whiteText">&nbsp;</span></div>
			<div class="formRowFields"><a href="javascript:validateFields()" onMouseover="iSwap('saveImage','skin_1/buttonSaveOver.gif')" onMouseout="iSwap('saveImage','skin_1/buttonSave.gif')"><img id="saveImage" src="<?php echo $BasePath; ?>/public/images/skin_1/buttonSave.gif" width="104" height="25" border="0" /></a></div>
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
<script type="text/javascript">
        var iframe = document.getElementById('avatarUploaderFrame');
        var lastUrl = iframe.src;
        var specificText = "File uploaded successfully."; // Text to look for in the iframe

        function checkIframeContent() {
            try {
                var iframeDocument = iframe.contentDocument || iframe.contentWindow.document;
                if (iframeDocument.body.innerText.indexOf(specificText) !== -1) {
                    location.reload();
                }
            } catch (e) {}
        }

        setInterval(function() {
            checkIframeContent();
        }, 1500); // Check every second, adjust the interval as needed
</script>
</html>
