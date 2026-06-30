<?php
// Admin Feature Toggles

$PageVariables['PageTitle'] = 'Feature Toggles';

$globalPhpPath = $RootPath . '/include/global.php';

// Handle POST update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_features'])) {
	$features = array(
		'DisableAutoLogin' => isset($_POST['DisableAutoLogin']) && $_POST['DisableAutoLogin'] === '1',
		'UseOneTime' => isset($_POST['UseOneTime']) && $_POST['UseOneTime'] === '1',
		'MaintenanceMode' => isset($_POST['MaintenanceMode']) && $_POST['MaintenanceMode'] === '1',
	);

	foreach ($features as $varName => $value) {
		replace_assignment($globalPhpPath, $varName, $value);
	}

	// Also update DB settings
	setSetting('disable_auto_login', $features['DisableAutoLogin'] ? '1' : '0', $_SESSION['my_userid']);
	setSetting('use_onetime', $features['UseOneTime'] ? '1' : '0', $_SESSION['my_userid']);
	setSetting('maintenance_mode', $features['MaintenanceMode'] ? '1' : '0', $_SESSION['my_userid']);

	logAdminAction($_SESSION['my_userid'], 'feature_toggle', 'setting', null, 'Updated feature toggles');
	header('Location: ' . $BasePath . '/admin/settings_features?saved=1');
	exit;
}

// Read current values from global.php
$currentValues = array();
$content = file_get_contents($globalPhpPath);

preg_match('/\$DisableAutoLogin\s*=\s*([^;]+);/', $content, $m);
$currentValues['DisableAutoLogin'] = isset($m[1]) ? (trim($m[1]) === 'true') : false;

preg_match('/\$UseOneTime\s*=\s*([^;]+);/', $content, $m);
$currentValues['UseOneTime'] = isset($m[1]) ? (trim($m[1]) === 'true') : true;

preg_match('/\$MaintenanceMode\s*=\s*([^;]+);/', $content, $m);
$currentValues['MaintenanceMode'] = isset($m[1]) ? (trim($m[1]) === 'true') : false;

$PageVariables['Features'] = $currentValues;
$PageVariables['Saved'] = isset($_GET['saved']);

echo $twig->render('admin/admin_settings_features.html.twig', $PageVariables);
?>
