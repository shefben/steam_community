<?php
// Admin Management - List

$PageVariables['PageTitle'] = 'Administrators';

$admins = array();
try {
	$stmt = $pdo->query("SELECT ca.*, fr.nickname, u.UniqueUserName, u.Email FROM community_administrators ca LEFT JOIN friends_registry fr ON ca.UserID = fr.accountID LEFT JOIN userregistry u ON ca.UserID = u.UniqueID ORDER BY ca.Role ASC, ca.AddedAt ASC");
	$admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

	foreach ($admins as &$admin) {
		$admin['RoleName'] = getAdminRoleName($admin['Role']);
		$admin['SteamID64'] = accountIdToSteamID64($admin['UserID']);
		if ($admin['AddedBy']) {
			$admin['AddedByName'] = getAdminName($admin['AddedBy']);
		} else {
			$admin['AddedByName'] = 'System (Bootstrap)';
		}
	}
	unset($admin);
} catch (PDOException $e) {
	error_log('Error fetching admins: ' . $e->getMessage());
}

$PageVariables['Admins'] = $admins;

echo $twig->render('admin/admin_admins.html.twig', $PageVariables);
?>
