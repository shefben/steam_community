<?PHP
if (!isset($_SESSION['IsLoggedIn']))
{
	$_GET['err'] = '3';
	require_once($RootPath . '/error.php');
	die();
}
elseif ($_SESSION['IsLoggedIn'] == false)
{
	$_GET['err'] = '3';
	require_once($RootPath . '/error.php');
	die();
}

$CurrentPageType = 1;
?><!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "/../www.w3.org/TR/html4/loose.dtd">
<html>
<head>
<META http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<title>Steam Community :: Welcome <?php echo $_SESSION['my_username']; ?>!</title>
<link rel="shortcut icon" href="<?php echo $BasePath; ?>/favicon.ico" type="image/x-icon" />
<link href="<?php echo $BasePath; ?>/public/css/skin_1/global.css?v=185539828" rel="stylesheet" type="text/css" />
<link href="<?php echo $BasePath; ?>/public/css/skin_1/welcome.css?v=1384827241" rel="stylesheet" type="text/css" />
<link href="<?php echo $BasePath; ?>/public/css/skin_1/header.css?v=2949346048" rel="stylesheet" type="text/css" />
<script type="text/javascript" src="<?php echo $BasePath; ?>/public/javascript/prototype-1.6.0.2.js?v=1634393543&l=portuguese"></script>
<script type="text/javascript" src="<?php echo $BasePath; ?>/public/javascript/scriptaculous/scriptaculous.js?v=2361208777&l=portuguese&load=effects,controls,slider"></script>
<script type="text/javascript" src="<?php echo $BasePath; ?>/public/javascript/global.js?v=3661003391&l=portuguese"></script>
<script type="text/javascript" src="<?php echo $BasePath; ?>/public/javascript/welcome.js?v=577310291&l=portuguese"></script>
<script type="text/javascript" src="<?php echo $BasePath; ?>/public/javascript/modal.js?v=1837892742&l=portuguese"></script>
<script language="javascript">
var preloads = new Array(
	'/public/images/skin_1/welcomeBtn_over.gif'
);
</script>
</head>
<body>
<center>
<!-- header bar, contains info browsing user if logged in -->
<?php require_once($RootPath . '/include/header_factory.php'); ?>
<!-- /header bar -->

<div class="full">
	<div id="hello">Hello <?PHP echo $_SESSION['my_username']; ?></div>
	<div id="subHead">Welcome to The Steam Community</div>
	<div id="rightTextContainer">
		<div id="info">
		<h1>
		&nbsp;		</h1>
		<p>Setup your profile, start a group and invite some friends!</p>
				<div class="Info_break"><img src="<?php echo $BasePath; ?>/public/images/skin_1/1px_welcome.gif" height="1"></div>
		<h1>First, click this attractive button.</h1>
		<div id="btn">
			<a href="<?php echo $BasePath; ?>/profiles/<?php echo $ProfileURL; ?>/edit?welcomed=1" onmouseout="iSwap('welcomeButton','/public/images/skin_1/welcomeBtn.gif')" onmouseover="iSwap('welcomeButton','/public/images/skin_1/welcomeBtn_over.gif')"><img src="<?php echo $BasePath; ?>/public/images/skin_1/welcomeBtn.gif" name="welcomeButton" width="283" height="37" border="0" id="welcomeButton" /></a>
			
		</div>
		<br />
		<div class="Info_break"><img src="<?php echo $BasePath; ?>/public/images//skin_1/1px_welcome.gif" height="1"></div>
		<h1>And then...</h1>
		<ul>
			<li>Create a personalized profile</li>
			<li>Easily play games with your friends</li>
			<li>Create & Join groups</li>
			<li>Use chat rooms, game lobbies and voice chat</li>
			<li>Access Steam from within any game</li>
			<li>Track gameplay stats</li> 
			<li>Calendar to schedule games</li>
		</ul>
		</div>
	</div>
<div id="description">
	<h1>Make a name for yourself. Get connected. Play.</h1>
	<p>
		Now you can stay connected to friends while you play. The Steam Community is your destination to check in with friends, see who's playing, start or join a game, or just hang out and chat. With more than 45 million Steam users worldwide, it's easy to meet new people and groups.	</p>
</div>
<br clear="all" />	
<div id="welcomeFooter"><img src="<?php echo $BasePath; ?>/public/images/skin_1/footer_logo_a.gif" border="0" height="26" width="94" /><span id="footerNotes">&copy; Valve Corporation. All rights reserved. All trademarks are property of their respective owners in the US and other countries.<br /></span></div>

</div>

</center>
</body>
</html>
