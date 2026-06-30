<?php
require_once(dirname(__DIR__, 2) . '/include/global.php');
require_once($RootPath . '/include/admin/admin_auth.php');
require_once($RootPath . '/include/admin/admin_functions.php');

if (!isAdmin()) {
	die('Access denied');
}

$action = isset($_POST['action']) ? $_POST['action'] : '';
$groupID = isset($_POST['group_id']) ? (int)$_POST['group_id'] : 0;

// Ensure gameart directory exists
$artDir = $RootPath . '/assets/ugc/gameart/';
if (!is_dir($artDir)) {
	mkdir($artDir, 0777, true);
}

switch ($action) {
	case 'upload':
		if ($groupID <= 0 || !isset($_FILES['artwork']) || $_FILES['artwork']['error'] !== UPLOAD_ERR_OK) {
			header('Location: ' . $BasePath . '/admin/game_art?group=' . $groupID);
			exit;
		}

		$fileTmpPath = $_FILES['artwork']['tmp_name'];
		$fileType = mime_content_type($fileTmpPath);

		$allowedTypes = array('image/jpeg', 'image/png', 'image/gif', 'image/bmp', 'image/webp');
		if (!in_array($fileType, $allowedTypes)) {
			header('Location: ' . $BasePath . '/admin/game_art?group=' . $groupID);
			exit;
		}

		// Load image
		switch ($fileType) {
			case 'image/jpeg': $image = imagecreatefromjpeg($fileTmpPath); break;
			case 'image/png': $image = imagecreatefrompng($fileTmpPath); break;
			case 'image/gif': $image = imagecreatefromgif($fileTmpPath); break;
			case 'image/bmp': $image = imagecreatefrombmp($fileTmpPath); break;
			case 'image/webp': $image = imagecreatefromwebp($fileTmpPath); break;
			default: header('Location: ' . $BasePath . '/admin/game_art?group=' . $groupID); exit;
		}

		if (!$image) {
			header('Location: ' . $BasePath . '/admin/game_art?group=' . $groupID);
			exit;
		}

		$imageHash = sha1_file($fileTmpPath);

		// Save full-size image
		$origW = imagesx($image);
		$origH = imagesy($image);
		imagejpeg($image, $artDir . $imageHash . '.jpg', 90);

		// Create thumbnail (max 200x150, maintain aspect)
		$thumbW = 200;
		$thumbH = 150;
		$ratio = min($thumbW / $origW, $thumbH / $origH);
		$newW = (int)($origW * $ratio);
		$newH = (int)($origH * $ratio);
		$thumb = imagecreatetruecolor($newW, $newH);
		imagecopyresampled($thumb, $image, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
		imagejpeg($thumb, $artDir . $imageHash . '_thumb.jpg', 85);
		imagedestroy($thumb);
		imagedestroy($image);

		// Get game AppID for the group
		$appID = 0;
		try {
			$stmt = $pdo->prepare("SELECT game_appid FROM friends_groups WHERE UniqueID = :gid");
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->execute();
			$gRow = $stmt->fetch(PDO::FETCH_ASSOC);
			if ($gRow) $appID = (int)$gRow['game_appid'];
		} catch (PDOException $e) {}

		// Get next sort order
		$sortOrder = 0;
		try {
			$stmt = $pdo->prepare("SELECT MAX(SortOrder) as mx FROM community_game_group_art WHERE GroupID = :gid");
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->execute();
			$row = $stmt->fetch(PDO::FETCH_ASSOC);
			$sortOrder = $row['mx'] !== null ? $row['mx'] + 1 : 0;
		} catch (PDOException $e) {}

		// Insert record
		try {
			$stmt = $pdo->prepare("INSERT INTO community_game_group_art (GroupID, ImageHash, AppID, SortOrder, AddedBy) VALUES (:gid, :hash, :appid, :sort, :admin)");
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->bindParam(':hash', $imageHash, PDO::PARAM_STR);
			$stmt->bindParam(':appid', $appID, PDO::PARAM_INT);
			$stmt->bindParam(':sort', $sortOrder, PDO::PARAM_INT);
			$stmt->bindParam(':admin', $_SESSION['my_userid'], PDO::PARAM_INT);
			$stmt->execute();
			logAdminAction($_SESSION['my_userid'], 'game_art_upload', 'group', $groupID, 'Uploaded art: ' . $imageHash);
		} catch (PDOException $e) {
			error_log('Error inserting game art: ' . $e->getMessage());
		}

		header('Location: ' . $BasePath . '/admin/game_art?group=' . $groupID);
		exit;

	case 'delete':
		$artID = isset($_POST['art_id']) ? (int)$_POST['art_id'] : 0;
		if ($artID > 0) {
			try {
				$stmt = $pdo->prepare("SELECT ImageHash FROM community_game_group_art WHERE UniqueID = :id");
				$stmt->bindParam(':id', $artID, PDO::PARAM_INT);
				$stmt->execute();
				$row = $stmt->fetch(PDO::FETCH_ASSOC);

				$stmt = $pdo->prepare("DELETE FROM community_game_group_art WHERE UniqueID = :id");
				$stmt->bindParam(':id', $artID, PDO::PARAM_INT);
				$stmt->execute();

				if ($row) {
					// Delete files
					$hash = $row['ImageHash'];
					@unlink($artDir . $hash . '.jpg');
					@unlink($artDir . $hash . '_thumb.jpg');
					logAdminAction($_SESSION['my_userid'], 'game_art_delete', 'group', $groupID, 'Deleted art: ' . $hash);
				}
			} catch (PDOException $e) {
				error_log('Error deleting game art: ' . $e->getMessage());
			}
		}
		header('Location: ' . $BasePath . '/admin/game_art?group=' . $groupID);
		exit;

	default:
		header('Location: ' . $BasePath . '/admin/game_art');
		exit;
}
?>
