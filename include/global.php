<?php
// Must always be first so that session stuff works.
session_start();

// ============= Configuration shit below =============\\

// Set this to your timezone for now I guess.
date_default_timezone_set('UTC');

// Don't touch this.
$default_avatar = 'fef49e7fa7e1997310d705b2a6158ff8dc1cdfeb';

$host = 'localhost:3336'; // Your database domain/ip
$dbname = 'stmserver'; // Your database name
$username = 'stmserver'; // Your database username
$password = 'Na3JsMdN'; // Your database password

// Disables seamless login, probably would keep this as true until ben fixes onetimepassword overflow bugs.  ( users will be greeted by a login page on start )
$DisableAutoLogin = true;

// This is used. Will refuse clients with incorrect passwords.
$UseOneTime = false;

// NOTUSED: Disable this if you experience trouble with logging into community seamlessly.
$UseRealAuth = true;

// NOTUSED: Maximum comments to show on profile before you have to click view all to see older.
$MaxDisplayComments = 6;

// Not implemented (Allows the site to show precise statuses instead of just online)
$CustomStatuses = false;

// Active theme directory name (under assets/community/public/css/)
$ActiveTheme = 'skin_1';

// Maintenance mode - when true, only admins can access the site
$MaintenanceMode = false;

// ============= Configuration shit above =============\\

// Default variables.
$IsLoggedIn = false;
$MyID = null;
$TemplateName = "";
$PageVariables = array();

if (isset($_SESSION['IsLoggedIn'])) { $IsLoggedIn = true; }


$userAgent = strtolower($_SERVER['HTTP_USER_AGENT']);
$IsClient = (isset($_GET['client']) && $_GET['client'] == 1) ? true : (strlen(strstr($userAgent,"valve")) > 0 || (strlen(strstr($userAgent,"steam")) > 0 ));
$RootPath = dirname(__DIR__);

// Auto-detect web base path (empty at webroot, "/community_php" in subdirectory)
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_FILENAME']));
$rootDir = str_replace('\\', '/', $RootPath);
$relativeScript = substr($scriptDir, strlen($rootDir));
$BasePath = rtrim(substr(dirname($scriptName), 0, strlen(dirname($scriptName)) - strlen($relativeScript)), '/');

if ($IsClient)
{
	$_SESSION['client'] = true;
}
else
{
	$_SESSION['client'] = false;
}

$DatabaseFailed = true;

try {
    // PDO connection
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    
    // Set PDO to throw exceptions on error
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
   $DatabaseFailed = false;
} catch (PDOException $e) {
    
	die($e->getMessage());
	// This is fucking horrible.
	// If this variable doesnt match we goto redirect hell.
	$DatabaseFailed = true;
}

require_once($RootPath . '/vendor/autoload.php'); // Adjust the path to your Composer autoload file

$loader = new \Twig\Loader\FilesystemLoader($RootPath . '/include/templates/');
$twig = new \Twig\Environment($loader);
$twig->addGlobal('ActiveTheme', $ActiveTheme);
$twig->addGlobal('BasePath', $BasePath);
$CurrentUserIsAdmin = false;
if ($IsLoggedIn && isset($_SESSION['my_userid'])) {
try {
 $stmtAdmin = $pdo->prepare("SELECT 1 FROM community_administrators WHERE UserID = :uid AND IsActive = 1 LIMIT 1");
 $stmtAdmin->bindParam(':uid', $_SESSION['my_userid'], PDO::PARAM_INT);
 $stmtAdmin->execute();
 $CurrentUserIsAdmin = $stmtAdmin->fetchColumn() !== false;
} catch (PDOException $e) {
 $CurrentUserIsAdmin = false;
}
}
$twig->addGlobal('CurrentUserIsAdmin', $CurrentUserIsAdmin);


// ============= shortcut functions ================\\

function accountIdToSteamID64($accountId) {
    $universe = 1;
    $accountType = 1;
    $instance = 1;
	
	// I really fucking hate this.
	$accountId = ($accountId*2);

    $steamID64 = ($universe << 56) | ($accountType << 52) | ($instance << 32) | $accountId;
    return $steamID64;
}

function steamID64ToAccountId($steamID64) {
    $accountId = $steamID64 & 0xFFFFFFFF;
	
	// Oh I really hate this.
    return ($accountId/2);
}

function sanitizeString($input) {
    // Convert from Latin-1 to UTF-8
    $utf8String = iconv('ISO-8859-1', 'UTF-8', $input);
    
    // Escape HTML special characters
    $sanitizedString = htmlspecialchars($utf8String, ENT_QUOTES, 'UTF-8');
    
    return $sanitizedString;
}

// I know this function is ugly
function GenerateNavigation($CurrentPageType = 0)
{
	global $BasePath;
	$pages = [
        1 => '			<a class="subHeaderLink" href="'.$BasePath.'/">The Steam Community</a> &nbsp; | &nbsp;',
        2 => '			<a class="subHeaderLink" href="'.$BasePath.'/profiles/'.$_SESSION['my_steamid'].'/home">My Control Panel</a> &nbsp; | &nbsp',
        3 => '			<a class="subHeaderLink" href="'.$BasePath.'/profiles/'.$_SESSION['my_steamid'].'">View my Profile</a>',
    ];
	
	$activated = [
        1 => '			<span class="subHeaderLinkActive">The Steam Community</span> &nbsp; | &nbsp;',
        2 => '			<span class="subHeaderLinkActive">My Control Panel</span> &nbsp; | &nbsp;',
        3 => '			<span class="subHeaderLinkActive">View my Profile</span>',
    ];
	
	if ($CurrentPageType == 0)
	{
		foreach ($pages as $TheType => $TheHtml) {
			echo $TheHtml;
		}
	}		
	else
	{
		foreach ($pages as $TheType => $TheHtml) {
			if ($TheType == $CurrentPageType)
			{
				echo $activated[$TheType];
			}
			else
			{
				echo $TheHtml;
			}
		}	
	}
}

// This shit is ugly but I didnt see a better way other than scraping / premaking stuff into database tables.
// works for now.
function App2ico($AppID) {
    global $RootPath, $BasePath;
    if (!isset($AppID)) {
        $AppID = "70";
    }

    // Define the directory path based on the AppID
    $dir = $RootPath . "/assets/shared/apps/$AppID/";

    // Check if the directory exists
    if (!is_dir($dir)) {
        return $BasePath . "/steamcommunity/public/images/apps/70/95be6d131fc61f145797317ca437c9765f24b41c.jpg";
    }

    // Initialize variables to store the smallest file details
    $smallestFile = null;
    $smallestFileSize = PHP_INT_MAX;

    // Open the directory
    if ($handle = opendir($dir)) {
        // Loop through the files in the directory
        while (false !== ($file = readdir($handle))) {
            // Check if the file is a JPG
            if (preg_match('/\.jpg$/i', $file)) {
                $filePath = $dir . $file;
                $fileSize = filesize($filePath);
                // Check if the current file is smaller than the previous smallest
                if ($fileSize < $smallestFileSize) {
                    $smallestFileSize = $fileSize;
                    $smallestFile = $file;
                }
            }
        }
        closedir($handle);
    } else {
		// return placeholder.
        return $BasePath . "/steamcommunity/public/images/apps/70/95be6d131fc61f145797317ca437c9765f24b41c.jpg";
    }

    // Return the smallest file found or an error message if none found
    if ($smallestFile) {
        return $BasePath . "/steamcommunity/public/images/apps/$AppID/$smallestFile";
    } else {
		// return placeholder.
        return $BasePath . "/steamcommunity/public/images/apps/70/95be6d131fc61f145797317ca437c9765f24b41c.jpg";
    }
}


function App2name($AppID = null) {
    global $pdo;

	if (!isset($AppID))
	{
		// Gets us out of an impossible situation.
		return "Unknown App";
	}

	try {
		$stmt = $pdo->prepare("SELECT Name FROM steamapplications WHERE AppID = :AppID");
		$stmt->bindParam(':AppID', $AppID, PDO::PARAM_INT);
		$stmt->execute();
    
		// Fetch the result
		$result = $stmt->fetch(PDO::FETCH_ASSOC);
    
		// Check if a name was found, return "Unknown App" if not
		if ($result && isset($result['Name'])) {
			return $result['Name'];
		} else {
			return "Unknown App (" . $AppID . ")";
		}
	} catch (PDOException $e) {
		error_log('Cannot figure out the name of steam app '.$AppID.', see line below for pdo error.');
		error_log($e->getMessage());
		
		return "Unknown App (" . $AppID . ")";
	}
}

function UserExists($uniqueID) {
	
	global $pdo;
	
	try {
		$stmt = $pdo->prepare("SELECT 1 FROM userregistry WHERE UniqueID = :uniqueID LIMIT 1");
		$stmt->bindParam(':uniqueID', $uniqueID, PDO::PARAM_INT);
		$stmt->execute();
	
		$user = $stmt->fetch();
		return $user !== false;
	} catch (PDOException $e) {
		error_log('PDOException in UserExists, see line below.');
		error_log($e->getMessage());
		
		return false;
	}
	
}

// Pass friendsregistry data to this and I will handle it hopefully.
function IsUserInGame($friendsregistry)
{
	global $pdo;
	
	if (!isset($friendsregistry) || !isset($friendsregistry['currently_playing']))
	{
		return false;
	}
	else
	{
		$sql = 'SELECT end_datetime FROM friends_play_history WHERE UniqueID = :uniqueID';
		$stmt = $pdo->prepare($sql);

		// Bind the uniqueID parameter to the query
		$stmt->bindParam(':uniqueID', $friendsregistry['accountID'], PDO::PARAM_INT);

		// Execute the query
		$stmt->execute();

		// Fetch the result
		$result = $stmt->fetch(PDO::FETCH_ASSOC);

		// if end_datetime is null then the session is still on-going.
		if ($result !== false && $result['end_datetime'] == null) {
			return true;
		} else {
			// Error case, no playing data found. lie about being online instead.
			return false;
		}	
	}
}

function UserAvatar($uniqueID)
{
	global $pdo;
	
	try {
		$sql = "SELECT `avatarID` FROM `community_profile` WHERE `friendRegistryID` = :userID";
		$stmt = $pdo->prepare($sql);
		$stmt->bindParam(':userID', $uniqueID, PDO::PARAM_INT);
		$stmt->execute();
		$result = $stmt->fetch(PDO::FETCH_ASSOC);
		return $result ? $result['avatarID'] : null;
	} catch (PDOException $e) {
		return null;
	}
}

function UserFriendRegistry($accountID) {
	global $pdo;
	
	try {
		$stmt = $pdo->prepare("SELECT * FROM friends_registry WHERE accountID = :accountID");
		$stmt->bindParam(':accountID', $accountID, PDO::PARAM_INT);
		$stmt->execute();

		$result = $stmt->fetch(PDO::FETCH_ASSOC);

		// Check if a result was found
		if ($result) {
			// Output the result
			return $result;
		} else {
			return null;
		}
	} catch (PDOException $e) {
		// Handle any errors
		error_log('PDOException in UserFriendRegistry, see line below.');
		error_log('Error: ' . $e->getMessage());
		return null;
	}
}

function UserInfoFromID($uniqueID) {
	
	global $pdo;
	
	try {
		// Prepare SQL statement
		$stmt = $pdo->prepare("SELECT * FROM userregistry WHERE UniqueID = :userid");
    
		// Bind parameter
		$userid = $uniqueID;
		$stmt->bindParam(':userid', $userid);
    
		// Execute the query
		$stmt->execute();
    
		// Fetch the result as an associative array
		$user = $stmt->fetch(PDO::FETCH_ASSOC);
	
		return $user;
	} catch (PDOException $e) {
		error_log('PDOException in UserInfoFromID, see line below.');
		error_log($e->getMessage());
	}
}

// Since latest committ this function is useless.
// Never call me you cunt.
function internal_func_createprofile($accountID, $nickname) {
	   global $pdo;
        // Prepare and execute the SELECT statement
       try {
 	    $stmt = $pdo->prepare("SELECT 1 FROM friends_registry WHERE accountID = :accountID");
        $stmt->execute([':accountID' => $accountID]);

        // Check if the accountID already exists
        if ($stmt->rowCount() == 0) {
            // Prepare the INSERT statement
            $insertStmt = $pdo->prepare("
                INSERT INTO friends_registry (
                    accountID, nickname, status, last_login
                ) VALUES (
                    :accountID, :nickname, :status, :last_login
                )
            ");
			$status = 0;
			$last_login = date('Y-m-d H:i:s');
            // Execute the INSERT statement
            $insertStmt->execute([
                ':accountID' => $accountID,
                ':nickname' => $nickname,
                ':status' => $status,
                ':last_login' => $last_login,
            ]);

            return true;
        } else {
            return true;
        }
	   }  catch (PDOException $e) {
			// This is bad.
			error_log('Failed to do initial profile creation database entry steps for user:' . $uniqueID);
			error_log($e->getMessage());
			return false;
	}
}

function GetProfileData($friendRegistryID) {
	global $pdo;
	
	try {
		$sql = "SELECT * FROM community_profile WHERE friendRegistryID = :friendRegistryID";
		$stmt = $pdo->prepare($sql);
		$stmt->bindParam(':friendRegistryID', $friendRegistryID, PDO::PARAM_INT);
		$stmt->execute();
    
		$result = $stmt->fetch(PDO::FETCH_ASSOC);
		return $result ? $result : null;
	}  catch (PDOException $e) {
		// This is bad.
		error_log('PDOException in GetProfileData, see line below.');
		error_log($e->getMessage());
		return null;
	}
}

function GetProfileDataURL($url) {
	
	global $pdo;
	
	try {
		$stmt = $pdo->prepare('SELECT * FROM community_profile WHERE profile_url = :profile_url');
		
		$stmt->bindParam(':profile_url', $url, PDO::PARAM_STR);
		$stmt->execute();
    
		$record = $stmt->fetch(PDO::FETCH_ASSOC);
		
		if ($record) {
			return $record;
		} else {
			return null;
		}
	}  catch (PDOException $e) {
		// This is bad.
		error_log('PDOException in GetProfileDataURL, see line below.');
		error_log($e->getMessage());
		return null;
	}
}

function CreateProfile($uniqueID) {
	
	global $pdo;
	
	try {
		// Defaults.
		$nickname = explode('@', $_SESSION['my_email'])[0];
		if (!internal_func_createprofile($uniqueID, $nickname))
		{
			// Means we failed to check friendsregistry table or create entry.
			return false;
		}
		$sql = "INSERT INTO community_profile (friendRegistryID, real_name, headline, summary, profile_url, country, state, city, website_title1, website_url1, website_title2, website_url2, website_title3, website_url3, avatarID, profile_visibility, comment_permissions) VALUES (:friendRegistryID, :real_name, :headline, :summary, :profile_url, :country, :state, :city, :website_title1, :website_url1, :website_title2, :website_url2, :website_title3, :website_url3, :avatarID, :profile_visibility, :comment_permissions)";
		$stmt = $pdo->prepare($sql);
    
		$myid = $uniqueID;
		$summ = "No information given.";
		$empty = "";
		$steamid = accountIdToSteamID64($myid);
		
		$zero = 0;
		
		$stmt->bindParam(':friendRegistryID', $myid, PDO::PARAM_INT);
		$stmt->bindParam(':real_name', $empty, PDO::PARAM_STR);
		$stmt->bindParam(':headline', $empty, PDO::PARAM_STR);
		$stmt->bindParam(':summary', $summ, PDO::PARAM_STR);
		$stmt->bindParam(':profile_url', $steamid, PDO::PARAM_STR);
		$stmt->bindParam(':country', $empty, PDO::PARAM_STR);
		$stmt->bindParam(':state', $empty, PDO::PARAM_STR);
		$stmt->bindParam(':city', $empty, PDO::PARAM_STR);
		$stmt->bindParam(':website_title1', $empty, PDO::PARAM_STR);
		$stmt->bindParam(':website_url1', $empty, PDO::PARAM_STR);
		$stmt->bindParam(':website_title2', $empty, PDO::PARAM_STR);
		$stmt->bindParam(':website_url2', $empty, PDO::PARAM_STR);
		$stmt->bindParam(':website_title3', $empty, PDO::PARAM_STR);
		$stmt->bindParam(':website_url3', $empty, PDO::PARAM_STR);
		$stmt->bindParam(':avatarID', $empty, PDO::PARAM_STR);
		
		$stmt->bindParam(':profile_visibility', $zero, PDO::PARAM_INT);
		$stmt->bindParam(':comment_permissions', $zero, PDO::PARAM_INT);
		
		$stmt->execute();
	} catch (PDOException $e) {
		// This is bad.
		error_log('Failed to create profile for user:' . $uniqueID);
		error_log($e->getMessage());
		return false;
	}
	return true;
}

function loginhandle_toaccountid($loginhandle)
{
	global $pdo;
	
	try {
		$stmt = $pdo->prepare("SELECT UniqueID FROM userregistry WHERE UniqueUserName = :uniqueUserName");
		$stmt->bindParam(':uniqueUserName', $loginhandle, PDO::PARAM_STR);
		$stmt->execute();
		$result = $stmt->fetch(PDO::FETCH_ASSOC);

		// Check if a result was found
		if ($result) {
			// Output the UniqueID
			return $result['UniqueID'];
		} else {
			return null;
		}
	} catch (PDOException $e) {
		return null;
	}
}

function GetTotalOnlineUsers() {
	global $pdo;

	try {
		$sql = "SELECT COUNT(*) AS total_count FROM friends_registry WHERE status > 0";

	$stmt = $pdo->prepare($sql);
	$stmt->execute();


	$result = $stmt->fetch(PDO::FETCH_ASSOC);

	if (is_numeric($result['total_count'])) { return $result['total_count']; } else { return 0; }
	} catch (PDOException $e) {
		return 0; // probably temp db issue.
	}
}

// Insert joke about this being bens only contribution to community (jk love you ben)
function check_user_information($username, $password) {
    global $pdo;
	
    try {
        $stmt = $pdo->prepare("SELECT * FROM UserRegistry WHERE UniqueUserName = :username LIMIT 1");
        $stmt->bindParam(':username', $username, PDO::PARAM_STR);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
		
        if (isset($user)) {
			
			// Unknown user (no records found)
			if ($user == false) { return 3; }
			
			$salt = hex2bin($user['PassphraseSalt']);
            $digest_hex = $user['SaltedPassphraseDigest'];

            $hashed_password = sha1(substr($salt, 0, 4) . $password . substr($salt, 4), true);
            $hashed_password_hex = bin2hex($hashed_password);

            if ($digest_hex === substr($hashed_password_hex, 0, -8)) {
                return 1;
            } else {
                return 2;
            }
        } else {
			// some php versions this can be null instead of false.
            return 3;
        }
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        return 4;
    }
}

if (isset($_SESSION['my_steamid']))
{
	$MyID = $_SESSION['my_steamid'];
	$IsLoggedIn = true;

}


if ($DatabaseFailed)
{
		$error = 0;
		require($RootPath . '/error.php');
		die();
}
?>
