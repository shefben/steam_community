<?php
// Redirect to the audit_export handler
require_once(dirname(__DIR__, 2) . '/include/global.php');
require_once($RootPath . '/include/admin/admin_auth.php');
require_once($RootPath . '/include/admin/admin_functions.php');

if (!isAdmin()) {
	header('HTTP/1.1 403 Forbidden');
	echo 'Access denied';
	exit;
}

require($RootPath . '/include/admin/audit_export.php');
?>
