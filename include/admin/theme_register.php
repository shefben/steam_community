<?php
// Admin Theme Registration

$PageVariables['PageTitle'] = 'Register Theme';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_theme'])) {
	$themeName = trim($_POST['theme_name']);
	$dirName = preg_replace('/[^a-zA-Z0-9_-]/', '', trim($_POST['directory_name']));
	$description = trim($_POST['description']);

	$errors = array();
	if ($themeName === '') $errors[] = 'Theme name is required.';
	if ($dirName === '') $errors[] = 'Directory name is required.';

	$cssPath = $RootPath . '/assets/community/public/css/' . $dirName;

	if ($dirName !== '' && !is_dir($cssPath)) {
		// If duplicating an existing theme
		if (isset($_POST['duplicate_from']) && $_POST['duplicate_from'] !== '') {
			$srcDir = preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['duplicate_from']);
			$srcPath = $RootPath . '/assets/community/public/css/' . $srcDir;
			if (is_dir($srcPath)) {
				// Copy directory
				mkdir($cssPath, 0755, true);
				$iterator = new RecursiveIteratorIterator(
					new RecursiveDirectoryIterator($srcPath, RecursiveDirectoryIterator::SKIP_DOTS),
					RecursiveIteratorIterator::SELF_FIRST
				);
				foreach ($iterator as $item) {
					$target = $cssPath . '/' . $iterator->getSubPathName();
					if ($item->isDir()) {
						mkdir($target, 0755, true);
					} else {
						copy($item, $target);
					}
				}
			} else {
				$errors[] = 'Source theme directory does not exist.';
			}
		} else {
			$errors[] = 'Directory "' . $dirName . '" does not exist under assets/community/public/css/. Create the directory first or choose to duplicate an existing theme.';
		}
	}

	if (empty($errors) && is_dir($cssPath)) {
		if (!file_exists($cssPath . '/global.css')) {
			$errors[] = 'Directory exists but is missing global.css.';
		}
	}

	if (empty($errors)) {
		try {
			$stmt = $pdo->prepare("INSERT INTO community_themes (ThemeName, DirectoryName, Description, CreatedBy) VALUES (:name, :dir, :desc, :uid)");
			$stmt->bindParam(':name', $themeName, PDO::PARAM_STR);
			$stmt->bindParam(':dir', $dirName, PDO::PARAM_STR);
			$stmt->bindParam(':desc', $description, PDO::PARAM_STR);
			$stmt->bindParam(':uid', $_SESSION['my_userid'], PDO::PARAM_INT);
			$stmt->execute();
			logAdminAction($_SESSION['my_userid'], 'theme_register', 'theme', $dirName, 'Registered theme: ' . $themeName);
			header('Location: ' . $BasePath . '/admin/themes');
			exit;
		} catch (PDOException $e) {
			if (strpos($e->getMessage(), 'Duplicate') !== false) {
				$errors[] = 'A theme with that directory name already exists.';
			} else {
				$errors[] = 'Database error: ' . $e->getMessage();
			}
		}
	}

	$PageVariables['Errors'] = $errors;
	$PageVariables['FormName'] = $themeName;
	$PageVariables['FormDir'] = $dirName;
	$PageVariables['FormDesc'] = $description;
}

// Get existing themes for duplicate dropdown
$existingThemes = array();
try {
	$stmt = $pdo->query("SELECT DirectoryName, ThemeName FROM community_themes ORDER BY ThemeName");
	$existingThemes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

$PageVariables['ExistingThemes'] = $existingThemes;

echo $twig->render('admin/admin_theme_register.html.twig', $PageVariables);
?>
