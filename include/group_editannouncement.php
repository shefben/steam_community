<?php
// Edit Announcement handler
// Included from group.php when action=editannouncement

if (!$isGroupAdmin) {
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/announcements');
	exit;
}

require_once($RootPath . '/include/group_stuff.php');

$gid = isset($_GET['gid']) ? $_GET['gid'] : '';

if ($gid === '') {
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/announcements');
	exit;
}

// Fetch announcement
$announcement = null;
try {
	$stmt = $pdo->prepare("SELECT * FROM community_group_announcements WHERE UniqueID = :uid AND GroupID = :gid");
	$stmt->bindParam(':uid', $gid, PDO::PARAM_STR);
	$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
	$stmt->execute();
	$announcement = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
	error_log('Error fetching announcement for edit: ' . $e->getMessage());
}

if (!$announcement) {
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/announcements');
	exit;
}

$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$title = isset($_POST['title']) ? trim($_POST['title']) : '';
	$description = isset($_POST['description']) ? trim($_POST['description']) : '';

	if ($title === '') {
		$errors[] = 'Title is required.';
	} elseif (strlen($title) > 255) {
		$title = substr($title, 0, 255);
	}

	if (strlen($description) > 10000) {
		$description = substr($description, 0, 10000);
	}

	if (empty($errors)) {
		try {
			$stmt = $pdo->prepare("UPDATE community_group_announcements SET Title = :title, Description = :desc WHERE UniqueID = :uid AND GroupID = :gid");
			$stmt->bindParam(':title', $title, PDO::PARAM_STR);
			$stmt->bindParam(':desc', $description, PDO::PARAM_STR);
			$stmt->bindParam(':uid', $gid, PDO::PARAM_STR);
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->execute();

			logGroupHistory($groupID, 13, $_SESSION['my_userid'], null, $title);

			header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/announcements/detail/' . $gid);
			exit;
		} catch (PDOException $e) {
			error_log('Error updating announcement: ' . $e->getMessage());
			$errors[] = 'An error occurred while saving. Please try again.';
		}
	}
}

$PageVariables['PageTitle'] = 'Edit Announcement :: ' . $groupData['name'];
$PageVariables['Announcement'] = $announcement;
$PageVariables['Errors'] = $errors;

echo $twig->render('group_editannouncement.html.twig', $PageVariables);
?>
