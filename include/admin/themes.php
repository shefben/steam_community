<?php
// Admin Theme List

$PageVariables['PageTitle'] = 'Theme Management';

$themes = array();
try {
	$stmt = $pdo->query("SELECT * FROM community_themes ORDER BY IsActive DESC, ThemeName ASC");
	$themes = $stmt->fetchAll(PDO::FETCH_ASSOC);

	foreach ($themes as &$theme) {
		$cssDir = $RootPath . '/assets/community/public/css/' . $theme['DirectoryName'];
		$theme['DirExists'] = is_dir($cssDir);
		$theme['HasGlobalCSS'] = file_exists($cssDir . '/global.css');
		if ($theme['CreatedBy']) {
			$theme['CreatedByName'] = getAdminName($theme['CreatedBy']);
		} else {
			$theme['CreatedByName'] = 'System';
		}
	}
	unset($theme);
} catch (PDOException $e) {
	error_log('Error fetching themes: ' . $e->getMessage());
}

$PageVariables['Themes'] = $themes;
$PageVariables['ActiveTheme'] = $ActiveTheme;

echo $twig->render('admin/admin_themes.html.twig', $PageVariables);
?>
