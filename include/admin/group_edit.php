<?php
// Admin Group Edit
// Supports editing core fields, game-specific fields (AppID / logo hash), and
// uploading a group avatar (the single avatar shown on the group page itself,
// stored in friends_groups.avatar — separate from the per-game avatar set
// managed under /admin/game_avatars).

$PageVariables['PageTitle'] = 'Edit Group';

$groupID = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($groupID <= 0) {
	header('Location: ' . $BasePath . '/admin/groups');
	exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$op = isset($_POST['op']) ? $_POST['op'] : (isset($_POST['save_group']) ? 'save_group' : '');

	switch ($op) {
		case 'save_group':
			$fields = array();
			$values = array();

			$allowedFields = array(
				'name', 'url', 'summary', 'headLine', 'abbreviated_name',
				'country', 'is_public', 'is_official',
				'game_appid', 'game_logo_hash',
			);

			foreach ($allowedFields as $field) {
				if (array_key_exists($field, $_POST)) {
					$fields[] = "`$field` = ?";
					$values[] = $_POST[$field];
				}
			}

			if (!empty($fields)) {
				$values[] = $groupID;
				try {
					$sql = "UPDATE friends_groups SET " . implode(", ", $fields) . " WHERE UniqueID = ?";
					$stmt = $pdo->prepare($sql);
					$stmt->execute($values);
					logAdminAction($_SESSION['my_userid'], 'group_edit', 'group', $groupID, 'Updated group fields');
				} catch (PDOException $e) {
					error_log('Error updating group: ' . $e->getMessage());
				}
			}

			header('Location: ' . $BasePath . '/admin/group_edit?id=' . $groupID . '&saved=1');
			exit;

		case 'avatar_upload':
			if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
				header('Location: ' . $BasePath . '/admin/group_edit?id=' . $groupID . '&avatar_error=upload');
				exit;
			}

			$fileTmpPath = $_FILES['avatar']['tmp_name'];
			$fileType = mime_content_type($fileTmpPath);
			$allowedTypes = array('image/jpeg', 'image/png', 'image/gif', 'image/bmp', 'image/webp');
			if (!in_array($fileType, $allowedTypes, true)) {
				header('Location: ' . $BasePath . '/admin/group_edit?id=' . $groupID . '&avatar_error=type');
				exit;
			}

			switch ($fileType) {
				case 'image/jpeg': $image = imagecreatefromjpeg($fileTmpPath); break;
				case 'image/png':  $image = imagecreatefrompng($fileTmpPath); break;
				case 'image/gif':  $image = imagecreatefromgif($fileTmpPath); break;
				case 'image/bmp':  $image = function_exists('imagecreatefrombmp') ? imagecreatefrombmp($fileTmpPath) : false; break;
				case 'image/webp': $image = function_exists('imagecreatefromwebp') ? imagecreatefromwebp($fileTmpPath) : false; break;
				default: $image = false;
			}

			if (!$image) {
				header('Location: ' . $BasePath . '/admin/group_edit?id=' . $groupID . '&avatar_error=decode');
				exit;
			}

			list($origW, $origH) = getimagesize($fileTmpPath);
			$sizes = array('' => 32, '_medium' => 64, '_full' => 184);
			$avatarHash = null;

			foreach ($sizes as $suffix => $size) {
				$resized = imagecreatetruecolor($size, $size);
				imagecopyresampled($resized, $image, 0, 0, 0, 0, $size, $size, $origW, $origH);

				if ($suffix === '') {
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

			try {
				$stmt = $pdo->prepare("UPDATE friends_groups SET avatar = :hash WHERE UniqueID = :gid");
				$stmt->bindParam(':hash', $avatarHash, PDO::PARAM_STR);
				$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
				$stmt->execute();
				logAdminAction($_SESSION['my_userid'], 'group_avatar_change', 'group', $groupID, 'Set group avatar: ' . $avatarHash);
			} catch (PDOException $e) {
				error_log('Error updating group avatar: ' . $e->getMessage());
			}

			header('Location: ' . $BasePath . '/admin/group_edit?id=' . $groupID . '&avatar_saved=1');
			exit;
	}
}

// Fetch group data
try {
	$stmt = $pdo->prepare("SELECT * FROM friends_groups WHERE UniqueID = :gid");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$groupData = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	$groupData = null;
}

if (!$groupData) {
	header('Location: ' . $BasePath . '/admin/groups?error=notfound');
	exit;
}

$memberCount = 0;
try {
	$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM friends_group_members WHERE GroupID = :gid AND (relation = 1 OR relation = 3)");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$memberCount = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
} catch (PDOException $e) {}

$avatarCount = 0;
try {
	$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM community_game_group_avatars WHERE GroupID = :gid");
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$avatarCount = (int)$stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
} catch (PDOException $e) {}

$gameName = '';
if (!empty($groupData['game_appid'])) {
	$gameName = App2name((int)$groupData['game_appid']);
}

$PageVariables['GroupData'] = $groupData;
$PageVariables['GroupID'] = $groupID;
$PageVariables['MemberCount'] = $memberCount;
$PageVariables['AvatarCount'] = $avatarCount;
$PageVariables['GameName'] = $gameName;
$PageVariables['Saved'] = isset($_GET['saved']);
$PageVariables['AvatarSaved'] = isset($_GET['avatar_saved']);
$PageVariables['AvatarError'] = isset($_GET['avatar_error']) ? $_GET['avatar_error'] : '';
$PageVariables['DefaultAvatar'] = $default_avatar;

echo $twig->render('admin/admin_group_edit.html.twig', $PageVariables);
?>
