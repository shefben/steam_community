<div id="headerBar"><?php
global $BasePath;
if (!isset($_SESSION['client']))
{
?>
	<div id="steamLogo"><img src="<?php echo $BasePath; ?>/public/images/header/steamLogo.jpg" width="105" height="54" border="0"/></div>
	<div id="steamText"><img src="<?php echo $BasePath; ?>/public/images/header/steamText.jpg" width="72" height="35" border="0"/></div>
	<div id="headerLinks">
		<div id="headerRight"> <?php if(!isset($_SESSION['IsLoggedIn'])) { ?>
			<a class="headerLink" href="<?php echo $BasePath; ?>/">Login</a> &nbsp;&nbsp;
<?php } else { ?>
			<a class="headerLink" href="<?php echo $BasePath; ?>/?action=doLogout">Logout</a> &nbsp;&nbsp; <?php } ?>
		</div>
		<p>
			<a class="headerLink" href="<?php echo $BasePath; ?>/">Home</a> &nbsp; | &nbsp;
			<a class="headerLink" href="<?php echo $BasePath; ?>/v/index.php?area=getsteamnow">What is Steam</a> &nbsp; | &nbsp;
			<span class="headerLinkActive">Community</span> &nbsp; | &nbsp;
			<a class="headerLink" href="<?php echo $BasePath; ?>/v/index.php?area=news">News</a> &nbsp; | &nbsp;
			<a class="headerLink" href="<?php echo $BasePath; ?>/">Cyber Caf&eacute;s</a> &nbsp; | &nbsp;
			<a class="headerLink" href="<?php echo $BasePath; ?>/v/index.php?area=forums">Forums</a> &nbsp; | &nbsp;
			<a class="headerLink" href="<?php echo $BasePath; ?>/">Support</a> &nbsp; | &nbsp;
			<a class="headerLink" href="<?php echo $BasePath; ?>/v/index.php?area=stats">Stats</a>
		</p>
	</div><?php } ?>
	<div id="subHeader">
		<div id="searchBox">
			<!-- Abuse reporter goes here -->
			<form method="GET" action="<?php echo $BasePath; ?>/actions/Search" accept-charset="UTF-8">
			<input id="searchInputBox" type="text" name="K" value="Search" onClick="if( this.value == 'Search' ) { this.value='' }" onFocus="if( this.value == 'Search' ) { this.value='' }" onBlur="if( this.value == '' ) { this.value='Search' }" />
			</form>
		</div>
		<!-- Logged in controls here -->
		<div class="subHeaderMargin">
<?php
// Only generate navigation if logged in.
if (isset($_SESSION['IsLoggedIn']))
{
	if (isset($CurrentPageType)){ @GenerateNavigation($CurrentPageType); }
	else { @GenerateNavigation(); }
}
?>
		</div>
	</div>
</div>