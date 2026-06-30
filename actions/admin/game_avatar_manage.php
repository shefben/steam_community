<?php
require_once(dirname(__DIR__, 2) . '/include/global.php');
require_once($RootPath . '/include/admin/admin_auth.php');
require_once($RootPath . '/include/admin/admin_functions.php');

if (!isAdmin()) {
	die('Access denied');
}

$action = isset($_POST['action']) ? $_POST['action'] : '';
$groupID = isset($_POST['group_id']) ? (int)$_POST['group_id'] : 0;

switch ($action) {
	case 'upload':
		if ($groupID <= 0 || !isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
			header('Location: ' . $BasePath . '/admin/game_avatars?group=' . $groupID);
			exit;
		}

		$fileTmpPath = $_FILES['avatar']['tmp_name'];
		$fileType = mime_content_type($fileTmpPath);

		$allowedTypes = array('image/jpeg', 'image/png', 'image/gif', 'image/bmp', 'image/webp');
		if (!in_array($fileType, $allowedTypes)) {
			header('Location: ' . $BasePath . '/admin/game_avatars?group=' . $groupID);
			exit;
		}

		// Load image
		switch ($fileType) {
			case 'image/jpeg': $image = imagecreatefromjpeg($fileTmpPath); break;
			case 'image/png': $image = imagecreatefrompng($fileTmpPath); break;
			case 'image/gif': $image = imagecreatefromgif($fileTmpPath); break;
			case 'image/bmp': $image = imagecreatefrombmp($fileTmpPath); break;
			case 'image/webp': $image = imagecreatefromwebp($fileTmpPath); break;
			default: header('Location: ' . $BasePath . '/admin/game_avatars?group=' . $groupID); exit;
		}

		if (!$image) {
			header('Location: ' . $BasePath . '/admin/game_avatars?group=' . $groupID);
			exit;
		}

		$sizes = array('' => 32, '_medium' => 64, '_full' => 184);
		$avatarHash = null;

		foreach ($sizes as $suffix => $size) {
			list($origW, $origH) = getimagesize($fileTmpPath);
			$resized = imagecreatetruecolor($size, $size);
			imagecopyresampled($resized, $image, 0, 0, 0, 0, $size, $size, $origW, $origH);

			if ($suffix === '') {
				// Generate hash from the small version
				ob_start();
				imagejpeg($resized, null, 90);
				$data = ob_get_contents();
				ob_end_clean();
				$avatarHash = sha1($data);

				$folder = $RootPath . '/assets/ugc/avatars/' . substr($avatarHash, 0, 2) . '/';
				if (!is_dir($folder)) {
					mkdir($folder, 0777, true);
				}
				imagejpeg($resized, $folder . $avatarHash . '.jpg', 90);
			} else {
				$folder = $RootPath . '/assets/ugc/avatars/' . substr($avatarHash, 0, 2) . '/';
				imagejpeg($resized, $folder . $avatarHash . $suffix . '.jpg', 85);
			}
			imagedestroy($resized);
		}
		imagedestroy($image);

		// Get next sort order
		$sortOrder = 0;
		try {
			$stmt = $pdo->prepare("SELECT MAX(SortOrder) as mx FROM community_game_group_avatars WHERE GroupID = :gid");
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->execute();
			$row = $stmt->fetch(PDO::FETCH_ASSOC);
			$sortOrder = $row['mx'] !== null ? $row['mx'] + 1 : 0;
		} catch (PDOException $e) {}

		// Insert record
		try {
			$stmt = $pdo->prepare("INSERT INTO community_game_group_avatars (GroupID, AvatarHash, SortOrder, AddedBy) VALUES (:gid, :hash, :sort, :admin)");
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->bindParam(':hash', $avatarHash, PDO::PARAM_STR);
			$stmt->bindParam(':sort', $sortOrder, PDO::PARAM_INT);
			$stmt->bindParam(':admin', $_SESSION['my_userid'], PDO::PARAM_INT);
			$stmt->execute();
			logAdminAction($_SESSION['my_userid'], 'game_avatar_upload', 'group', $groupID, 'Uploaded avatar: ' . $avatarHash);
		} catch (PDOException $e) {
			error_log('Error inserting game avatar: ' . $e->getMessage());
		}

		header('Location: ' . $BasePath . '/admin/game_avatars?group=' . $groupID);
		exit;

	case 'delete':
		$avatarID = isset($_POST['avatar_id']) ? (int)$_POST['avatar_id'] : 0;
		if ($avatarID > 0) {
			try {
				// Get hash before deleting
				$stmt = $pdo->prepare("SELECT AvatarHash FROM community_game_group_avatars WHERE UniqueID = :id");
				$stmt->bindParam(':id', $avatarID, PDO::PARAM_INT);
				$stmt->execute();
				$row = $stmt->fetch(PDO::FETCH_ASSOC);

				$stmt = $pdo->prepare("DELETE FROM community_game_group_avatars WHERE UniqueID = :id");
				$stmt->bindParam(':id', $avatarID, PDO::PARAM_INT);
				$stmt->execute();

				if ($row) {
					logAdminAction($_SESSION['my_userid'], 'game_avatar_delete', 'group', $groupID, 'Deleted avatar: ' . $row['AvatarHash']);
				}
			} catch (PDOException $e) {
				error_log('Error deleting game avatar: ' . $e->getMessage());
			}
		}
		header('Location: ' . $BasePath . '/admin/game_avatars?group=' . $groupID);
		exit;

	default:
		header('Location: ' . $BasePath . '/admin/game_avatars');
		exit;
}
?>
