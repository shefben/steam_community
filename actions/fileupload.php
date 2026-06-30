<?php
require_once(dirname(__DIR__) . '/include/global.php');
//type=player_avatar_image&sId=&bgColor=262627

function resizeAndCropImage($filename, $image, $target_width, $target_height) {
    list($orig_width, $orig_height) = getimagesize($filename);

    $orig_aspect = $orig_width / $orig_height;
    $target_aspect = $target_width / $target_height;

    if ($orig_aspect >= $target_aspect) {
        // If original image is wider than target aspect ratio
        $new_height = $target_height;
        $new_width = (int)($target_height * $orig_aspect);
    } else {
        // If original image is taller than target aspect ratio
        $new_width = $target_width;
        $new_height = (int)($target_width / $orig_aspect);
    }

    // Create a new true color image with the new dimensions
    $image_p = imagecreatetruecolor($new_width, $new_height);
    
    // Create the original image
    //$image = imagecreatefromjpeg($filename); // change this line for different image types

    // Copy and resize part of the original image with resampling
    imagecopyresampled($image_p, $image, 0, 0, 0, 0, $new_width, $new_height, $orig_width, $orig_height);

    // Create a new true color image for the final cropped output
    $final_image = imagecreatetruecolor($target_width, $target_height);

    // Calculate the coordinates to center the cropped area
    $crop_x = intval( ($new_width - $target_width) / 2 );
    $crop_y = intval( ($new_height - $target_height) / 2 );

    // Copy the center part of the resized image to the final image
    imagecopy($final_image, $image_p, 0, 0, $crop_x, $crop_y, $target_width, $target_height);

    // Sharpen the final image to counteract any blurriness from resizing
    $sharpen_matrix = [
        [-1, -1, -1],
        [-1, 16, -1],
        [-1, -1, -1]
    ];
    $divisor = 8;
    $offset = 0;
    imageconvolution($final_image, $sharpen_matrix, $divisor, $offset);

    // Free up memory
    imagedestroy($image_p);
    imagedestroy($image);

    // Return the final cropped and sharpened image resource
    return $final_image;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

$uploadType = isset($_POST['type']) ? $_POST['type'] : 'player_avatar_image';
$isGroupUpload = ($uploadType === 'group_avatar_image');

if ($isGroupUpload) {
	// Group avatar upload - sId is GroupID
	if (!isset($_POST['sId']) || !is_numeric($_POST['sId'])) {
		die('Bad or missing Group ID');
	}
	if (!isset($_SESSION['IsLoggedIn']) || !$_SESSION['IsLoggedIn']) {
		die('Not logged in');
	}
	$groupID = intval($_POST['sId']);
} else {
	// Player avatar upload - sId is SteamID
	if (isset($_POST['sId'])) {
		if (!is_numeric($_POST['sId']))
		{
			// Invalid input.
			die('Bad or missing Steam ID');
		}

		$MyID = null;

		if (isset($_SESSION['my_steamid']))
		{
			$MyID = $_SESSION['my_steamid'];
		}

		if ($_POST['sId'] != $MyID)
		{
			die('Bad or missing Steam ID');
		}
	}
}
	
    // Define the allowed file types
    $allowedMimeTypes = [
        'image/jpeg' => 'jpg',
		'image/jpeg' => 'jpeg',
        'image/png' => 'png',
		
		'image/bmp' => 'bmp',
		'image/x-ms-bmp' => 'bmp',
		
		'image/webp' => 'webp',
		'image/avif' => 'avif',
		'image/gif' => 'gif'
		// tga support requires imagick extension. so lets forget it for bens sanity.
		//'image/tga' => 'tga',
		//'image/x-tga' => 'tga'
		
    ];

    $uploadDir = $RootPath . '/assets/ugc/avatars/'; // Directory to save the uploaded files
    $maxFileSize = (1000000*5); // Maximum file size in bytes (150 KB) (originally set to 153600 by valve) I set it to 5 megabytes max.

    $file = $_FILES['avatar'];
    $fileName = basename($file['name']);
    $fileSize = $file['size'];
    $fileTmpPath = $file['tmp_name'];
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        echo 'Error during file upload.';
        exit;
    }

    // Check file size
    if ($fileSize > $maxFileSize) {
        echo 'File size exceeds the limit of 150 KB.';
        exit;
    }

	$file_sha1 = sha1_file($fileTmpPath);
	$file_sha1_folder = substr($file_sha1, 0, 2);
    $fileType = mime_content_type($fileTmpPath); // Get the MIME type of the file


    // Validate file type
    if (!array_key_exists($fileType, $allowedMimeTypes)) {
        echo 'Invalid file type. '.$fileType;
        exit;
    }

    // Load the image based on the file type
    switch ($fileType) {
        case 'image/jpeg':
            $image = imagecreatefromjpeg($fileTmpPath);
            break;
        case 'image/png':
            $image = imagecreatefrompng($fileTmpPath);
            break;
		case 'image/gif':
			$image = imagecreatefromgif($fileTmpPath);
			break;
		// below here are supported by newer php versions.
		case 'image/bmp':
		case 'image/x-ms-bmp':
			if (version_compare(PHP_VERSION, '7.2.0', '>='))
			{
				$image = imagecreatefrombmp($fileTmpPath);
				break;
			}
		case 'image/webp':
			if (version_compare(PHP_VERSION, '5.4.0', '>='))
			{
				$image = imagecreatefromwebp($fileTmpPath);
				break;
			}
		case 'image/avif':
			if (version_compare(PHP_VERSION, '8.1.0', '>='))
			{
				$image = imagecreatefromavif($fileTmpPath);
				break;
			}
		/*case 'image/tga':
		case 'image/x-tga':
			if (version_compare(PHP_VERSION, '7.4.0', '>='))
			{
				$image = imagecreatefromtga($fileTmpPath);
				break;
			}
		*/
		default:
			error_log('unsupported avatar image type, see mime type on line below');
			error_log($fileType);
            echo 'Unsupported file type.'.$fileType;
            exit;
    }

    if ($image === false) {
        echo 'Failed to load the image.';
        exit;
    }

    $sizes = [
		'' => 32,
        '_medium' => 64,
		'_full' => 184,
    ];

    // Generate different versions of the image
    foreach ($sizes as $sizeName => $size) {
        // Create a new blank image
        $newImage = resizeAndCropImage($fileTmpPath, $image, $size, $size);

		if ($size == $sizes[''])
		{
			// Ugly capture hack begin for alex :P
			ob_start();
			
			// Save the resized image as a JPEG file
			if (!imagejpeg($newImage, null, 90)) {
				echo 'Failed to save the resized image.';
				exit;
			}
			
			$imageData = ob_get_contents();
			
			$file_sha1 = sha1($imageData);
			$file_sha1_folder = substr($file_sha1, 0, 2);
			
			// Make the folder.
			$uploadDir = $uploadDir . '/' . $file_sha1_folder . '/';
	
			if (!is_dir($uploadDir)) {
				mkdir($uploadDir, 0777, true);
			}
			
			// Don't output the image.
			ob_end_clean();
			
			// Define the new file path
			$newFileName = $file_sha1 . $sizeName . '.jpg';
			$newFilePath = $uploadDir . $newFileName;
			
			// Apply overlay effect.
			
			$overlayImage = imagecreatefrompng($RootPath . "/assets/ugc/avatars/avatar_dimmer.png");
			
			// Get the dimensions of the overlay image
			$overlayWidth = imagesx($overlayImage);
			$overlayHeight = imagesy($overlayImage);

			// Define the position where the overlay should be placed on the base image
			$overlayX = 0; // Adjust as needed
			$overlayY = 0; // Adjust as needed

			// Enable blending mode on the base image to handle the transparency of the overlay
			imagealphablending($newImage, true);

			// Copy the overlay onto the base image
			imagecopy($newImage, $overlayImage, $overlayX, $overlayY, 0, 0, $overlayWidth, $overlayHeight);
			
			
			// Now we actually save it. Because above we output it as bytes so we can generate a hash.
			if (!imagejpeg($newImage, $newFilePath, 90)) {
				echo 'Failed to save the resized image.';
				exit;
			}
			
			// Free up memory
			imagedestroy($overlayImage);
			imagedestroy($newImage);
		}
		else
		{
			// Define the new file path
			$newFileName = $file_sha1 . $sizeName . '.jpg';
			$newFilePath = $uploadDir . $newFileName;

			$quality = 80;

			// Save the resized image as a JPEG file
			if (!imagejpeg($newImage, $newFilePath, $quality)) {
				echo 'Failed to save the resized image.';
				exit;
			}

			// Free up memory
			imagedestroy($newImage);
		}
	}

    // Free up memory
    imagedestroy($image);

	// Now we just gotta update the database record.

	try {
		$newAvatarID = $file_sha1;

		if ($isGroupUpload) {
			// Update group avatar
			$sql = "UPDATE friends_groups SET avatar = :avatarID WHERE UniqueID = :groupID";
			$stmt = $pdo->prepare($sql);
			$stmt->bindParam(':avatarID', $newAvatarID, PDO::PARAM_STR);
			$stmt->bindParam(':groupID', $groupID, PDO::PARAM_INT);
			$stmt->execute();
		} else {
			// Update player avatar
			$friendRegistryID = steamID64ToAccountId($MyID);
			$sql = "UPDATE community_profile SET avatarID = :avatarID WHERE friendRegistryID = :friendRegistryID";
			$stmt = $pdo->prepare($sql);
			$stmt->bindParam(':avatarID', $newAvatarID, PDO::PARAM_STR);
			$stmt->bindParam(':friendRegistryID', $friendRegistryID, PDO::PARAM_INT);
			$stmt->execute();
		}
} catch (PDOException $e) {
	// Handle any errors
	echo "Database error.";
	error_log('Error updating avatar. see line below.');
	error_log($e->getMessage());
	exit;
}

  $avatarPrefix = substr($newAvatarID, 0, 2);
  $avatarBase = $BasePath . '/steamcommunity/public/images/avatars/' . $avatarPrefix . '/' . $newAvatarID;
  $avatarResponse = array(
    'hash' => $newAvatarID,
    'prefix' => $avatarPrefix,
    'icon' => $avatarBase . '.jpg',
    'medium' => $avatarBase . '_medium.jpg',
    'full' => $avatarBase . '_full.jpg',
  );
?><!DOCTYPE html>
<html>
<head>
<title>Image Uploader</title>
<script type="text/javascript">
var avatarUploadResult = <?php echo json_encode($avatarResponse); ?>;
if (window.parent && window.parent !== window && typeof window.parent.OnAvatarUploaded == 'function') {
	window.parent.OnAvatarUploaded(avatarUploadResult);
}
</script>
</head>
<body>File uploaded successfully.</body>
</html><?php
}
elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
$type = '';
$sId = '';
$bgColor = '262627';

// Get url parameters.

if (isset($_GET['type'])) {
	$type = $_GET['type'];

	if ($type != 'player_avatar_image' && $type != 'group_avatar_image')
	{
		die('Invalid type.');
	}
}
else
{
	die('Missing url parameter.');
}

$isGroupUpload = ($type === 'group_avatar_image');

if ($isGroupUpload) {
	// Group avatar - sId is GroupID
	if (!isset($_GET['sId']) || !is_numeric($_GET['sId'])) {
		die('Bad or missing Group ID');
	}
	if (!isset($_SESSION['IsLoggedIn']) || !$_SESSION['IsLoggedIn']) {
		die('Not logged in');
	}
	$sId = $_GET['sId'];
} else {
	// Player avatar - sId is SteamID
	if (isset($_GET['sId'])) {
		if (!is_numeric($_GET['sId']))
		{
			// Invalid input.
			die('Bad or missing Steam ID');
		}

		$MyID = null;

		if (isset($_SESSION['my_steamid']))
		{
			$MyID = $_SESSION['my_steamid'];
		}

		if ($_GET['sId'] != $MyID)
		{
			die('Bad or missing Steam ID');
		}
		$sId = $_GET['sId'];
	}
	else
	{
		die('Bad or missing Steam ID');
	}
}
if (isset($_GET['bgColor']))
{
	if (strlen($_GET['bgColor']) <= 6 && is_numeric($_GET['bgColor']))
	{
		$bgColor = $_GET['bgColor'];
	}
	else
	{
		$bgColor = '262627';
	}
}
else
{
	$bgColor = '262627';
}
?><!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html>
<head>
<link rel="shortcut icon" href="<?php echo $BasePath; ?>/favicon.ico" type="image/x-icon" />
<title>Image Uploader</title>
<style type="text/css">
body {
	font-family:Verdana, Helvetica, sans-serif;
	font-size:11px;
	padding:0;
	margin:0;
	background-color:#<?php echo $bgColor; ?>;
	color:#ffffff;
}
form {
	margin:0;
	margin-bottom:3px;
	padding:0;
}
INPUT {
	background-color:#1d1d1d;
	color:#e1e1e1;
 	border: 1px #707070 solid;
}
#submitBTN {
	margin-left:6px;
	color:#8bc53f;
}
a,a:visited,a:hover,a:active {
	color:#ff0000;
}
.disabledMsg {
	color:#ff0000;
	font-style:italics;
}
</style>
</head>
<body>
<form enctype="multipart/form-data" method="POST"><input type="hidden" name="MAX_FILE_SIZE" value="153600" />
<input type="hidden" name="type" value="<?php echo htmlspecialchars($type); ?>" /><input type="hidden" name="sId" value="<?php echo htmlspecialchars($sId); ?>" /><input type="hidden" name="doSub" value="1" />
<input type="file" name="avatar" size="16" /><input id="submitBTN" input type="submit" value="Upload" /></form>
</body>
</html>
<?php } else
{
	die('Unsupported request.');
}
?>
