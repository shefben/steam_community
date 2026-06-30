<?php
// Create Announcement handler
// Included from group.php when action=createannouncement

if (!$isGroupAdmin) {
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/announcements');
	exit;
}

$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$title = isset($_POST['title']) ? trim($_POST['title']) : '';
	$description = isset($_POST['description']) ? trim($_POST['description']) : '';

	// Validate
	if ($title === '') {
		$errors[] = 'Title is required.';
	} elseif (strlen($title) > 255) {
		$title = substr($title, 0, 255);
	}

	if (strlen($description) > 10000) {
		$description = substr($description, 0, 10000);
	}

	if (empty($errors)) {
		// Generate GID-style unique ID
		$uniqueGID = intval(microtime(true) * 1000000) + mt_rand(100, 999);

		try {
			$stmt = $pdo->prepare("
				INSERT INTO community_group_announcements (UniqueID, GroupID, Title, PostedBy, Description)
				VALUES (:uid, :gid, :title, :poster, :desc)
			");
			$stmt->bindParam(':uid', $uniqueGID, PDO::PARAM_INT);
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->bindParam(':title', $title, PDO::PARAM_STR);
			$stmt->bindParam(':poster', $_SESSION['my_userid'], PDO::PARAM_INT);
			$stmt->bindParam(':desc', $description, PDO::PARAM_STR);
			$stmt->execute();
			logGroupHistory($groupID, 12, $_SESSION['my_userid'], null, $title);
			recordBlotterEvent($_SESSION['my_userid'], 'postedannouncement', $groupID, $groupData['name'], array('groupUrl' => $groupUrlSlug, 'title' => $title));

			header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/announcements/detail/' . $uniqueGID);
			exit;
		} catch (PDOException $e) {
			error_log('Error creating announcement: ' . $e->getMessage());
			$errors[] = 'An error occurred while posting the announcement. Please try again.';
		}
	}
}

$PageVariables['PageTitle'] = 'Group :: ' . $groupData['name'] . ' :: Post Announcement';
$PageVariables['Errors'] = $errors;

echo $twig->render('group_createannouncement.html.twig', $PageVariables);
?>
