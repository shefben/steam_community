<?php
// Admin Theme Switch (form-based fallback)

$PageVariables['PageTitle'] = 'Switch Theme';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['directory'])) {
	$dir = preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['directory']);
	$cssPath = $RootPath . '/assets/community/public/css/' . $dir;

	if (is_dir($cssPath) && file_exists($cssPath . '/global.css')) {
		// Update database
		try {
			$pdo->exec("UPDATE community_themes SET IsActive = 0");
			$stmt = $pdo->prepare("UPDATE community_themes SET IsActive = 1 WHERE DirectoryName = :dir");
			$stmt->bindParam(':dir', $dir, PDO::PARAM_STR);
			$stmt->execute();
		} catch (PDOException $e) {
			error_log('Error switching theme in DB: ' . $e->getMessage());
		}

		// Update global.php
		$globalPath = $RootPath . '/include/global.php';
		replace_assignment($globalPath, 'ActiveTheme', $dir);

		// Update settings table
		setSetting('active_theme', $dir, $_SESSION['my_userid']);

		logAdminAction($_SESSION['my_userid'], 'theme_switch', 'theme', $dir, 'Switched active theme to ' . $dir);
		header('Location: ' . $BasePath . '/admin/themes');
		exit;
	} else {
		$PageVariables['Error'] = 'Theme directory does not exist or is missing global.css.';
	}
}

echo $twig->render('admin/admin_themes.html.twig', $PageVariables);
?>
