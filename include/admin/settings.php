<?php
// Admin Site Settings

$PageVariables['PageTitle'] = 'Site Settings';

// Handle POST update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
	$settingFields = array('site_name', 'maintenance_mode', 'registration_enabled', 'group_creation_enabled', 'profile_comments_enabled');

	foreach ($settingFields as $key) {
		if (isset($_POST[$key])) {
			setSetting($key, $_POST[$key], $_SESSION['my_userid']);
		}
	}

	logAdminAction($_SESSION['my_userid'], 'setting_change', 'setting', null, 'Updated site settings');
	header('Location: ' . $BasePath . '/admin/settings?saved=1');
	exit;
}

// Fetch all settings
$settings = array();
try {
	$stmt = $pdo->query("SELECT * FROM community_site_settings ORDER BY Category, SettingKey");
	$allSettings = $stmt->fetchAll(PDO::FETCH_ASSOC);

	foreach ($allSettings as $s) {
		$settings[$s['SettingKey']] = $s;
	}
} catch (PDOException $e) {
	error_log('Error fetching settings: ' . $e->getMessage());
}

$PageVariables['Settings'] = $settings;
$PageVariables['Saved'] = isset($_GET['saved']);

echo $twig->render('admin/admin_settings.html.twig', $PageVariables);
?>
