<?php
// Admin Database Configuration

$PageVariables['PageTitle'] = 'Database Configuration';

// DB info (read-only, password masked)
$PageVariables['DBHost'] = $host;
$PageVariables['DBName'] = $dbname;
$PageVariables['DBUser'] = $username;
$PageVariables['DBPass'] = str_repeat('*', min(strlen($password), 16));

// Table info
$tables = array();
try {
	$stmt = $pdo->query("SHOW TABLE STATUS");
	$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

	foreach ($rows as $row) {
		$tables[] = array(
			'Name' => $row['Name'],
			'Engine' => $row['Engine'],
			'Rows' => $row['Rows'],
			'DataLength' => formatBytes($row['Data_length']),
			'IndexLength' => formatBytes($row['Index_length']),
			'TotalSize' => formatBytes($row['Data_length'] + $row['Index_length']),
			'AutoIncrement' => $row['Auto_increment'],
			'Collation' => $row['Collation'],
			'CreateTime' => $row['Create_time'],
			'UpdateTime' => $row['Update_time']
		);
	}
} catch (PDOException $e) {
	error_log('Error getting table info: ' . $e->getMessage());
}

// Total DB size
$totalSize = 0;
try {
	$stmt = $pdo->prepare("SELECT SUM(data_length + index_length) as total FROM information_schema.tables WHERE table_schema = :dbname");
	$stmt->bindParam(':dbname', $dbname, PDO::PARAM_STR);
	$stmt->execute();
	$result = $stmt->fetch(PDO::FETCH_ASSOC);
	$totalSize = $result['total'];
} catch (PDOException $e) {}

$PageVariables['Tables'] = $tables;
$PageVariables['TotalDBSize'] = formatBytes($totalSize);
$PageVariables['TableCount'] = count($tables);

// MySQL version
try {
	$version = $pdo->query("SELECT VERSION()")->fetchColumn();
	$PageVariables['MySQLVersion'] = $version;
} catch (PDOException $e) {
	$PageVariables['MySQLVersion'] = 'Unknown';
}

echo $twig->render('admin/admin_settings_database.html.twig', $PageVariables);
?>
