<?php
// Admin Dashboard Widgets API

$PageVariables['PageTitle'] = 'Dashboard Widgets';

// Auto-create widgets table
try {
	$stmt = $pdo->query("SHOW TABLES LIKE 'community_admin_widgets'");
	if ($stmt->rowCount() == 0) {
		$pdo->exec("
CREATE TABLE `community_admin_widgets` (
  `UniqueID` int(11) NOT NULL AUTO_INCREMENT,
  `WidgetKey` varchar(100) NOT NULL,
  `WidgetTitle` varchar(200) NOT NULL,
  `WidgetType` varchar(50) NOT NULL DEFAULT 'stats',
  `WidgetQuery` text DEFAULT NULL,
  `WidgetConfig` text DEFAULT NULL,
  `SortOrder` int(11) NOT NULL DEFAULT 0,
  `IsActive` tinyint(1) NOT NULL DEFAULT 1,
  `CreatedBy` int(11) DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`UniqueID`),
  UNIQUE KEY `WidgetKey` (`WidgetKey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;");

		// Insert default widgets
		$pdo->exec("INSERT INTO `community_admin_widgets` (`WidgetKey`, `WidgetTitle`, `WidgetType`, `WidgetQuery`, `WidgetConfig`, `SortOrder`) VALUES
			('new_users_today', 'New Users Today', 'counter', 'SELECT COUNT(*) as value FROM userregistry WHERE CreationTime >= CURDATE()', '{\"icon\": \"user\", \"color\": \"green\"}', 1),
			('active_sessions', 'Active Sessions', 'counter', 'SELECT COUNT(*) as value FROM friends_registry WHERE status > 0', '{\"icon\": \"session\", \"color\": \"blue\"}', 2),
			('comments_today', 'Comments Today', 'counter', 'SELECT COUNT(*) as value FROM community_profile_comments WHERE Date >= CURDATE()', '{\"icon\": \"comment\", \"color\": \"yellow\"}', 3),
			('top_games', 'Top Games (7 days)', 'table', 'SELECT sa.Name as label, COUNT(*) as value FROM friends_play_history fph JOIN steamapplications sa ON fph.AppID = sa.AppID WHERE fph.start_datetime >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY fph.AppID ORDER BY value DESC LIMIT 5', '{\"columns\": [\"Game\", \"Sessions\"]}', 4),
			('recent_bans', 'Recent Bans', 'list', 'SELECT fr.nickname as label, al.CreatedAt as subtitle FROM community_admin_log al LEFT JOIN friends_registry fr ON CAST(al.TargetID AS UNSIGNED) = fr.accountID WHERE al.ActionType = ''user_ban'' ORDER BY al.CreatedAt DESC LIMIT 5', '{\"emptyText\": \"No recent bans\"}', 5),
			('storage_breakdown', 'Storage Overview', 'custom', NULL, '{\"handler\": \"storage_breakdown\"}', 6);");
	}
} catch (PDOException $e) {
	error_log('Cannot create community_admin_widgets table: ' . $e->getMessage());
}

// Handle POST: create new widget
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_widget'])) {
	$widgetKey = isset($_POST['widget_key']) ? preg_replace('/[^a-z0-9_]/', '', strtolower(trim($_POST['widget_key']))) : '';
	$widgetTitle = isset($_POST['widget_title']) ? trim($_POST['widget_title']) : '';
	$widgetType = isset($_POST['widget_type']) ? trim($_POST['widget_type']) : 'counter';
	$widgetQuery = isset($_POST['widget_query']) ? trim($_POST['widget_query']) : '';
	$widgetConfig = isset($_POST['widget_config']) ? trim($_POST['widget_config']) : '{}';
	$sortOrder = isset($_POST['sort_order']) ? (int)$_POST['sort_order'] : 0;

	if ($widgetKey !== '' && $widgetTitle !== '') {
		// Security: only allow SELECT queries
		if ($widgetQuery !== '' && !preg_match('/^\s*SELECT\s/i', $widgetQuery)) {
			$PageVariables['Error'] = 'Widget query must be a SELECT statement.';
		} elseif ($widgetQuery !== '' && preg_match('/\b(INSERT|UPDATE|DELETE|DROP|ALTER|CREATE|TRUNCATE|EXEC|EXECUTE)\b/i', $widgetQuery)) {
			$PageVariables['Error'] = 'Widget query contains disallowed keywords.';
		} else {
			try {
				$stmt = $pdo->prepare("INSERT INTO community_admin_widgets (WidgetKey, WidgetTitle, WidgetType, WidgetQuery, WidgetConfig, SortOrder, CreatedBy) VALUES (:key, :title, :type, :query, :config, :sort, :uid)");
				$stmt->bindParam(':key', $widgetKey, PDO::PARAM_STR);
				$stmt->bindParam(':title', $widgetTitle, PDO::PARAM_STR);
				$stmt->bindParam(':type', $widgetType, PDO::PARAM_STR);
				$stmt->bindParam(':query', $widgetQuery, PDO::PARAM_STR);
				$stmt->bindParam(':config', $widgetConfig, PDO::PARAM_STR);
				$stmt->bindParam(':sort', $sortOrder, PDO::PARAM_INT);
				$stmt->bindParam(':uid', $_SESSION['my_userid'], PDO::PARAM_INT);
				$stmt->execute();

				logAdminAction($_SESSION['my_userid'], 'widget_create', 'widget', $widgetKey, 'Created widget: ' . $widgetTitle);
				header('Location: ' . $BasePath . '/admin/widgets?saved=1');
				exit;
			} catch (PDOException $e) {
				$PageVariables['Error'] = 'Error creating widget: ' . ($e->getCode() == 23000 ? 'Widget key already exists.' : 'Database error.');
			}
		}
	} else {
		$PageVariables['Error'] = 'Widget key and title are required.';
	}
}

// Handle POST: toggle widget active/inactive
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_widget'])) {
	$widgetID = isset($_POST['widget_id']) ? (int)$_POST['widget_id'] : 0;
	if ($widgetID > 0) {
		try {
			$stmt = $pdo->prepare("UPDATE community_admin_widgets SET IsActive = IF(IsActive = 1, 0, 1) WHERE UniqueID = :id");
			$stmt->bindParam(':id', $widgetID, PDO::PARAM_INT);
			$stmt->execute();

			logAdminAction($_SESSION['my_userid'], 'widget_toggle', 'widget', $widgetID, 'Toggled widget visibility');
			header('Location: ' . $BasePath . '/admin/widgets?toggled=1');
			exit;
		} catch (PDOException $e) {
			error_log('Error toggling widget: ' . $e->getMessage());
		}
	}
}

// Handle POST: delete widget
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_widget'])) {
	$widgetID = isset($_POST['widget_id']) ? (int)$_POST['widget_id'] : 0;
	if ($widgetID > 0) {
		try {
			$stmt = $pdo->prepare("DELETE FROM community_admin_widgets WHERE UniqueID = :id");
			$stmt->bindParam(':id', $widgetID, PDO::PARAM_INT);
			$stmt->execute();

			logAdminAction($_SESSION['my_userid'], 'widget_delete', 'widget', $widgetID, 'Deleted widget');
			header('Location: ' . $BasePath . '/admin/widgets?deleted=1');
			exit;
		} catch (PDOException $e) {
			error_log('Error deleting widget: ' . $e->getMessage());
		}
	}
}

// Fetch all widgets
$widgets = array();
try {
	$stmt = $pdo->query("SELECT * FROM community_admin_widgets ORDER BY SortOrder ASC, UniqueID ASC");
	$widgets = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Error fetching widgets: ' . $e->getMessage());
}

// Execute active widget queries to preview data
foreach ($widgets as &$widget) {
	$widget['data'] = null;
	if ($widget['IsActive'] && $widget['WidgetQuery'] !== null && $widget['WidgetQuery'] !== '') {
		try {
			$stmt = $pdo->query($widget['WidgetQuery']);
			$widget['data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
		} catch (PDOException $e) {
			$widget['data'] = null;
			$widget['error'] = 'Query error: ' . $e->getMessage();
		}
	}

	// Handle custom widget types
	if ($widget['IsActive'] && $widget['WidgetType'] === 'custom') {
		$config = json_decode($widget['WidgetConfig'], true);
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
					$widget['data'] = array(
						array('label' => 'Avatar Storage', 'value' => formatBytes($avatarSize)),
						array('label' => 'PHP Memory Limit', 'value' => ini_get('memory_limit')),
						array('label' => 'Upload Max Size', 'value' => ini_get('upload_max_filesize'))
					);
					break;
			}
		}
	}
}
unset($widget);

$PageVariables['Widgets'] = $widgets;
$PageVariables['Saved'] = isset($_GET['saved']);
$PageVariables['Toggled'] = isset($_GET['toggled']);
$PageVariables['Deleted'] = isset($_GET['deleted']);

echo $twig->render('admin/admin_widgets.html.twig', $PageVariables);
?>
