<?php
require_once(dirname(__DIR__) . '/include/global.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	die('Not allowed.');
}

if (!isset($_POST['abuseID']) || !isset($_POST['contentType']) || !isset($_POST['pageType'])) {
	die('Missing required fields.');
}

$abuseID = strip_tags($_POST['abuseID']);
$pageType = strip_tags($_POST['pageType']);
$contentType = intval($_POST['contentType']);
$description = isset($_POST['abuseDescription']) ? strip_tags($_POST['abuseDescription']) : '';

// Validate page type
if (!in_array($pageType, array('Player', 'Group', 'Event'))) {
	die('Invalid page type.');
}

// Validate content type (1 = User misconduct, 2 = Offensive imagery, 3 = Offensive text)
if (!in_array($contentType, array(1, 2, 3, 4))) {
	die('Invalid violation type.');
}

// Get reporting user ID if logged in
$reportingUserID = null;
if ($IsLoggedIn && isset($_SESSION['my_steamid'])) {
	$reportingUserID = $_SESSION['my_steamid'];
}

try {
	$stmt = $pdo->prepare("INSERT INTO community_violation_reports (reportingUserID, pageTypeReported, typeID, violationType, problemDescription) VALUES (:reportingUserID, :pageType, :typeID, :violationType, :description)");
	$stmt->bindParam(':reportingUserID', $reportingUserID, $reportingUserID !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
	$stmt->bindParam(':pageType', $pageType, PDO::PARAM_STR);
	$stmt->bindParam(':typeID', $abuseID, PDO::PARAM_STR);
	$stmt->bindParam(':violationType', $contentType, PDO::PARAM_INT);
	$stmt->bindParam(':description', $description, PDO::PARAM_STR);
	$stmt->execute();
} catch (PDOException $e) {
	error_log('Error saving violation report: ' . $e->getMessage());
}

// Redirect back to the page they came from
$referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '/';
header('Location: ' . $referer);
exit;
?>
