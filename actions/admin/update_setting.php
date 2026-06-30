<?php
require_once(dirname(__DIR__, 2) . '/include/global.php');
require_once($RootPath . '/include/admin/admin_auth.php');
require_once($RootPath . '/include/admin/admin_functions.php');

header('Content-Type: application/json');

if (!isAdmin()) {
	echo json_encode(array('success' => false, 'message' => 'Access denied'));
	exit;
}

$key = isset($_POST['key']) ? trim($_POST['key']) : '';
$value = isset($_POST['value']) ? $_POST['value'] : '';

if ($key === '') {
	echo json_encode(array('success' => false, 'message' => 'Invalid setting key'));
	exit;
}

if (setSetting($key, $value, $_SESSION['my_userid'])) {
	logAdminAction($_SESSION['my_userid'], 'setting_change', 'setting', $key, 'Changed to: ' . substr($value, 0, 100));
	echo json_encode(array('success' => true, 'message' => 'Setting updated.'));
} else {
	echo json_encode(array('success' => false, 'message' => 'Failed to update setting.'));
}
?>
