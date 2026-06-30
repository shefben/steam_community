<?php
require_once(dirname(__DIR__, 2) . '/include/global.php');
require_once($RootPath . '/include/admin/admin_auth.php');
require_once($RootPath . '/include/admin/admin_functions.php');

header('Content-Type: application/json');

if (!isAdmin()) {
	echo json_encode(array('success' => false, 'message' => 'Access denied'));
	exit;
}

$dir = isset($_POST['directory']) ? preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['directory']) : '';

if ($dir === '') {
	echo json_encode(array('success' => false, 'message' => 'Invalid directory name'));
	exit;
}

$cssPath = $RootPath . '/assets/community/public/css/' . $dir;

if (!is_dir($cssPath) || !file_exists($cssPath . '/global.css')) {
	echo json_encode(array('success' => false, 'message' => 'Theme directory does not exist or is missing global.css.'));
	exit;
}

try {
	// Update database
	$pdo->exec("UPDATE community_themes SET IsActive = 0");
	$stmt = $pdo->prepare("UPDATE community_themes SET IsActive = 1 WHERE DirectoryName = :dir");
	$stmt->bindParam(':dir', $dir, PDO::PARAM_STR);
	$stmt->execute();

	// Update global.php
	$globalPath = $RootPath . '/include/global.php';
	replace_assignment($globalPath, 'ActiveTheme', $dir);

	// Update settings table
	setSetting('active_theme', $dir, $_SESSION['my_userid']);

	logAdminAction($_SESSION['my_userid'], 'theme_switch', 'theme', $dir, 'Switched to theme: ' . $dir);
	echo json_encode(array('success' => true, 'message' => 'Theme switched to ' . $dir));
} catch (PDOException $e) {
	echo json_encode(array('success' => false, 'message' => 'Database error.'));
}
?>
