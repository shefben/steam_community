<?php
// Group Edit Profile handler
// Included from group.php when action=edit

if (!$isGroupAdmin) {
	header('Location: ' . $BasePath . '/groups/' . urlencode($groupUrlSlug) . '/');
	exit;
}

require_once($RootPath . '/include/group_stuff.php');

$errors = array();
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$abbreviation = isset($_POST['abbreviation']) ? trim($_POST['abbreviation']) : '';
	$headline = isset($_POST['headline']) ? trim($_POST['headline']) : '';
	$summary = isset($_POST['summary']) ? trim($_POST['summary']) : '';
	$customURL = isset($_POST['customURL']) ? trim($_POST['customURL']) : '';
	$country = isset($_POST['country']) ? trim($_POST['country']) : '';
	$state = isset($_POST['state']) ? trim($_POST['state']) : '';
	$city = isset($_POST['city']) ? trim($_POST['city']) : '';

	// Sanitize
	if (strlen($abbreviation) > 32) $abbreviation = substr($abbreviation, 0, 32);
	if (strlen($headline) > 255) $headline = substr($headline, 0, 255);
	if (strlen($summary) > 5000) $summary = substr($summary, 0, 5000);
	if (strlen($customURL) > 100) $customURL = substr($customURL, 0, 100);

	// Validate custom URL
	if ($customURL !== '' && !preg_match('/^[A-Za-z0-9_-]+$/', $customURL)) {
		$errors[] = 'Custom URL can only contain letters, numbers, underscores and hyphens.';
	}

	// Check if custom URL is taken by another group
	if ($customURL !== '' && empty($errors)) {
		try {
			$stmt = $pdo->prepare("SELECT UniqueID FROM friends_groups WHERE url = :url AND UniqueID != :gid");
			$stmt->bindParam(':url', $customURL, PDO::PARAM_STR);
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->execute();
			if ($stmt->rowCount() > 0) {
				$errors[] = 'This custom URL is already in use by another group.';
			}
		} catch (PDOException $e) {
			error_log('Error checking custom URL: ' . $e->getMessage());
		}
	}

	// Website links
	$weblinks = array();
	for ($i = 1; $i <= 3; $i++) {
		$title = isset($_POST['weblink_' . $i . '_title']) ? trim($_POST['weblink_' . $i . '_title']) : '';
		$url = isset($_POST['weblink_' . $i . '_url']) ? trim($_POST['weblink_' . $i . '_url']) : '';
		$weblinks[$i] = array('title' => $title, 'url' => $url);
	}

	if (empty($errors)) {
		try {
			$stmt = $pdo->prepare("
				UPDATE friends_groups SET
					abbreviated_name = :abbr,
					headLine = :headline,
					summary = :summary,
					url = :url,
					country = :country,
					state = :state,
					city = :city,
					website_title1 = :wt1, website_url1 = :wu1,
					website_title2 = :wt2, website_url2 = :wu2,
					website_title3 = :wt3, website_url3 = :wu3
				WHERE UniqueID = :gid
			");
			$stmt->bindParam(':abbr', $abbreviation, PDO::PARAM_STR);
			$stmt->bindParam(':headline', $headline, PDO::PARAM_STR);
			$stmt->bindParam(':summary', $summary, PDO::PARAM_STR);
			$stmt->bindParam(':url', $customURL, PDO::PARAM_STR);
			$stmt->bindParam(':country', $country, PDO::PARAM_STR);
			$stmt->bindParam(':state', $state, PDO::PARAM_STR);
			$stmt->bindParam(':city', $city, PDO::PARAM_STR);
			$stmt->bindParam(':wt1', $weblinks[1]['title'], PDO::PARAM_STR);
			$stmt->bindParam(':wu1', $weblinks[1]['url'], PDO::PARAM_STR);
			$stmt->bindParam(':wt2', $weblinks[2]['title'], PDO::PARAM_STR);
			$stmt->bindParam(':wu2', $weblinks[2]['url'], PDO::PARAM_STR);
			$stmt->bindParam(':wt3', $weblinks[3]['title'], PDO::PARAM_STR);
			$stmt->bindParam(':wu3', $weblinks[3]['url'], PDO::PARAM_STR);
			$stmt->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt->execute();

			logGroupHistory($groupID, 17, $_SESSION['my_userid']);
			$success = true;

			// Refresh group data
			if ($customURL !== '' && $customURL !== $groupUrlSlug) {
				$groupUrlSlug = $customURL;
				$PageVariables['GroupUrl'] = $groupUrlSlug;
			}

			// Reload group data
			$stmt2 = $pdo->prepare("SELECT * FROM friends_groups WHERE UniqueID = :gid");
			$stmt2->bindParam(':gid', $groupID, PDO::PARAM_INT);
			$stmt2->execute();
			$groupData = $stmt2->fetch(PDO::FETCH_ASSOC);
			$PageVariables['GroupData'] = $groupData;
		} catch (PDOException $e) {
			error_log('Error updating group profile: ' . $e->getMessage());
			$errors[] = 'An error occurred while saving. Please try again.';
		}
	}
}

// Avatar for display
$avatarHash = (isset($groupData['avatar']) && $groupData['avatar'] != '') ? $groupData['avatar'] : $default_avatar;
$avatarPrefix = substr($avatarHash, 0, 2);

// Load countries
$countryOptions = array();
if (isset($country_code) && is_array($country_code)) {
	foreach ($country_code as $code => $name) {
		$countryOptions[] = array('code' => $code, 'name' => $name);
	}
}

$PageVariables['PageTitle'] = 'Group Admin :: ' . $groupData['name'];
$PageVariables['Errors'] = $errors;
$PageVariables['Success'] = $success;
$PageVariables['ActiveTab'] = 'profile';
$PageVariables['AvatarHash'] = $avatarHash;
$PageVariables['AvatarPrefix'] = $avatarPrefix;
$PageVariables['CountryOptions'] = $countryOptions;

echo $twig->render('group_edit.html.twig', $PageVariables);
?>
