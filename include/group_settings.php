<?php
// Group Settings handler
// Included from group.php when action=settings

if (!$isGroupAdmin) {
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/');
	exit;
}

// Settings is the same as permissions for the 2009 layout
// Redirect to permissions page
header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/permissions');
exit;
?>
