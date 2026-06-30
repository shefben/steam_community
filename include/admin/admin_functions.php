<?php
// Admin utility functions

function logAdminAction($adminUserID, $actionType, $targetType = null, $targetID = null, $details = null) {
	global $pdo;

	try {
		$ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null;
		$stmt = $pdo->prepare("INSERT INTO community_admin_log (AdminUserID, ActionType, TargetType, TargetID, Details, IPAddress) VALUES (:admin, :action, :ttype, :tid, :details, :ip)");
		$stmt->bindParam(':admin', $adminUserID, PDO::PARAM_INT);
		$stmt->bindParam(':action', $actionType, PDO::PARAM_STR);
		$stmt->bindParam(':ttype', $targetType, PDO::PARAM_STR);
		$stmt->bindParam(':tid', $targetID, PDO::PARAM_STR);
		$stmt->bindParam(':details', $details, PDO::PARAM_STR);
		$stmt->bindParam(':ip', $ip, PDO::PARAM_STR);
		$stmt->execute();
	} catch (PDOException $e) {
		error_log('Error logging admin action: ' . $e->getMessage());
	}
}

function getAdminName($userID) {
	global $pdo;

	try {
		$stmt = $pdo->prepare("SELECT nickname FROM friends_registry WHERE accountID = :uid");
		$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
		$stmt->execute();
		$result = $stmt->fetch(PDO::FETCH_ASSOC);
		if ($result) return $result['nickname'];

		// Fallback to username
		$stmt2 = $pdo->prepare("SELECT UniqueUserName FROM userregistry WHERE UniqueID = :uid");
		$stmt2->bindParam(':uid', $userID, PDO::PARAM_INT);
		$stmt2->execute();
		$result2 = $stmt2->fetch(PDO::FETCH_ASSOC);
		return $result2 ? $result2['UniqueUserName'] : 'Unknown';
	} catch (PDOException $e) {
		return 'Unknown';
	}
}

function buildPaginator($currentPage, $totalPages, $baseUrl) {
	$pages = array();

	if ($totalPages <= 1) return $pages;

	// Previous
	if ($currentPage > 1) {
		$pages[] = array('text' => '&laquo; Prev', 'url' => $baseUrl . '&page=' . ($currentPage - 1), 'active' => false);
	}

	// Page numbers
	$start = max(1, $currentPage - 3);
	$end = min($totalPages, $currentPage + 3);

	if ($start > 1) {
		$pages[] = array('text' => '1', 'url' => $baseUrl . '&page=1', 'active' => false);
		if ($start > 2) {
			$pages[] = array('text' => '...', 'url' => '', 'active' => false);
		}
	}

	for ($i = $start; $i <= $end; $i++) {
		$pages[] = array('text' => (string)$i, 'url' => $baseUrl . '&page=' . $i, 'active' => ($i == $currentPage));
	}

	if ($end < $totalPages) {
		if ($end < $totalPages - 1) {
			$pages[] = array('text' => '...', 'url' => '', 'active' => false);
		}
		$pages[] = array('text' => (string)$totalPages, 'url' => $baseUrl . '&page=' . $totalPages, 'active' => false);
	}

	// Next
	if ($currentPage < $totalPages) {
		$pages[] = array('text' => 'Next &raquo;', 'url' => $baseUrl . '&page=' . ($currentPage + 1), 'active' => false);
	}

	return $pages;
}

function getTableRowCount($tableName) {
	global $pdo;

	try {
		$stmt = $pdo->query("SELECT COUNT(*) as cnt FROM `" . preg_replace('/[^a-zA-Z0-9_]/', '', $tableName) . "`");
		$result = $stmt->fetch(PDO::FETCH_ASSOC);
		return (int)$result['cnt'];
	} catch (PDOException $e) {
		return 0;
	}
}

function getSetting($key, $default = '') {
	global $pdo;

	try {
		$stmt = $pdo->prepare("SELECT SettingValue, SettingType FROM community_site_settings WHERE SettingKey = :key");
		$stmt->bindParam(':key', $key, PDO::PARAM_STR);
		$stmt->execute();
		$result = $stmt->fetch(PDO::FETCH_ASSOC);

		if (!$result) return $default;

		switch ($result['SettingType']) {
			case 'int': return (int)$result['SettingValue'];
			case 'bool': return $result['SettingValue'] === '1' || $result['SettingValue'] === 'true';
			case 'json': return json_decode($result['SettingValue'], true);
			default: return $result['SettingValue'];
		}
	} catch (PDOException $e) {
		return $default;
	}
}

function setSetting($key, $value, $userID = null) {
	global $pdo;

	try {
		if (is_bool($value)) $value = $value ? '1' : '0';
		if (is_array($value)) $value = json_encode($value);

		$stmt = $pdo->prepare("UPDATE community_site_settings SET SettingValue = :val, UpdatedBy = :uid WHERE SettingKey = :key");
		$stmt->bindParam(':val', $value, PDO::PARAM_STR);
		$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
		$stmt->bindParam(':key', $key, PDO::PARAM_STR);
		$stmt->execute();
		return $stmt->rowCount() > 0;
	} catch (PDOException $e) {
		error_log('Error updating setting: ' . $e->getMessage());
		return false;
	}
}

function replace_assignment($filePath, $variableName, $newValue) {
	$content = file_get_contents($filePath);
	if ($content === false) return false;

	// Match patterns like $variable = 'value'; or $variable = true; or $variable = false;
	if (is_bool($newValue)) {
		$replacement = '$' . $variableName . ' = ' . ($newValue ? 'true' : 'false') . ';';
	} elseif (is_numeric($newValue)) {
		$replacement = '$' . $variableName . ' = ' . $newValue . ';';
	} else {
		$replacement = '$' . $variableName . ' = \'' . addslashes($newValue) . '\';';
	}

	$pattern = '/\$' . preg_quote($variableName, '/') . '\s*=\s*[^;]+;/';
	$newContent = preg_replace($pattern, $replacement, $content, 1, $count);

	if ($count > 0) {
		return file_put_contents($filePath, $newContent) !== false;
	}
	return false;
}

function formatBytes($bytes, $precision = 2) {
	$units = array('B', 'KB', 'MB', 'GB', 'TB');
	$bytes = max($bytes, 0);
	$pow = floor(($bytes ? log($bytes) : 0) / log(1024));
	$pow = min($pow, count($units) - 1);
	$bytes /= pow(1024, $pow);
	return round($bytes, $precision) . ' ' . $units[$pow];
}

function logIPAddress($userID, $action = 'login') {
	global $pdo;

	try {
		// Check table exists first
		$stmt = $pdo->query("SHOW TABLES LIKE 'community_ip_log'");
		if ($stmt->rowCount() == 0) return;

		$ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null;
		$ua = isset($_SERVER['HTTP_USER_AGENT']) ? substr($_SERVER['HTTP_USER_AGENT'], 0, 255) : null;

		// Attempt geo lookup from existing geodata tables
		$country = null;
		$city = null;
		if ($ip) {
			try {
				$ipLong = ip2long($ip);
				if ($ipLong !== false) {
					$stmt2 = $pdo->prepare("SELECT country_name, city_name FROM geodata_city_blocks b JOIN geodata_city_locations l ON b.geoname_id = l.geoname_id WHERE b.network_start <= :ip AND b.network_end >= :ip LIMIT 1");
					$stmt2->bindParam(':ip', $ipLong, PDO::PARAM_INT);
					$stmt2->execute();
					$geo = $stmt2->fetch(PDO::FETCH_ASSOC);
					if ($geo) {
						$country = $geo['country_name'];
						$city = $geo['city_name'];
					}
				}
			} catch (PDOException $e) {
				// Geodata tables may not exist, that's fine
			}
		}

		$stmt = $pdo->prepare("INSERT INTO community_ip_log (UserID, IPAddress, Action, UserAgent, Country, City) VALUES (:uid, :ip, :action, :ua, :country, :city)");
		$stmt->bindParam(':uid', $userID, PDO::PARAM_INT);
		$stmt->bindParam(':ip', $ip, PDO::PARAM_STR);
		$stmt->bindParam(':action', $action, PDO::PARAM_STR);
		$stmt->bindParam(':ua', $ua, PDO::PARAM_STR);
		$stmt->bindParam(':country', $country, PDO::PARAM_STR);
		$stmt->bindParam(':city', $city, PDO::PARAM_STR);
		$stmt->execute();
	} catch (PDOException $e) {
		error_log('Error logging IP: ' . $e->getMessage());
	}
}

function getDashboardWidgets() {
	global $pdo;

	$widgets = array();
	try {
		$stmt = $pdo->query("SHOW TABLES LIKE 'community_admin_widgets'");
		if ($stmt->rowCount() == 0) return $widgets;

		$stmt = $pdo->query("SELECT * FROM community_admin_widgets WHERE IsActive = 1 ORDER BY SortOrder ASC, UniqueID ASC");
		$widgets = $stmt->fetchAll(PDO::FETCH_ASSOC);

		// Execute queries
		foreach ($widgets as &$w) {
			$w['data'] = null;
			if ($w['WidgetQuery'] !== null && $w['WidgetQuery'] !== '') {
				try {
					$stmt2 = $pdo->query($w['WidgetQuery']);
					$w['data'] = $stmt2->fetchAll(PDO::FETCH_ASSOC);
				} catch (PDOException $e) {
					$w['data'] = null;
					$w['error'] = $e->getMessage();
				}
			}

			// Handle custom handlers
			if ($w['WidgetType'] === 'custom') {
				$config = json_decode($w['WidgetConfig'], true);
				if ($config && isset($config['handler'])) {
					switch ($config['handler']) {
						case 'storage_breakdown':
							$avatarDir = $RootPath . '/assets/ugc/avatars/';
							$avatarSize = 0;
							if (is_dir($avatarDir)) {
								$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($avatarDir));
								foreach ($iterator as $file) {
									if ($file->isFile()) $avatarSize += $file->getSize();
								}
							}
							$w['data'] = array(
								array('label' => 'Avatar Storage', 'value' => formatBytes($avatarSize)),
								array('label' => 'PHP Memory Limit', 'value' => ini_get('memory_limit')),
								array('label' => 'Upload Max Size', 'value' => ini_get('upload_max_filesize'))
							);
							break;
					}
				}
			}
		}
		unset($w);
	} catch (PDOException $e) {
		error_log('Error loading dashboard widgets: ' . $e->getMessage());
	}

	return $widgets;
}

function getRecentAdminActions($limit = 10) {
	global $pdo;

	try {
		$stmt = $pdo->prepare("SELECT al.*, fr.nickname as AdminName FROM community_admin_log al LEFT JOIN friends_registry fr ON al.AdminUserID = fr.accountID ORDER BY al.CreatedAt DESC LIMIT :lim");
		$stmt->bindParam(':lim', $limit, PDO::PARAM_INT);
		$stmt->execute();
		return $stmt->fetchAll(PDO::FETCH_ASSOC);
	} catch (PDOException $e) {
		return array();
	}
}
?>
