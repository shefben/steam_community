<?php
// If you are the future dev working on this. I know you hate me. it is okay. ssshhhhh everything will be okay.

// Cache these instead of spamming the database.
// store these to array as UniqueID => value.
$UserAvatars = array();
$UserStatus = array();
$UserNicknames = array();

// Caches useful stuff.
// made this a function cause i do this a fuck ton.. gotta now replace all the duplicate code..
function WarmUserCache($ProfileUserID)
{
	global $default_avatar;
	global $UserAvatars;
	global $UserNicknames;
	global $UserStatus;
	
	$ProfileData = GetProfileData($ProfileUserID);
	$ProfileFriendRegistry = UserFriendRegistry($ProfileUserID);
	
	// This shit is really wrong and needs a rewrite.
	if (isset($ProfileFriendRegistry))
	{
		if (!isset($ProfileData['avatarID']) || $ProfileData['avatarID'] == '')
		{
			$UserAvatars[$ProfileUserID] = substr($default_avatar, 0, 2) . '/' . $default_avatar;
		}
		else
		{
			$UserAvatars[$ProfileUserID] = substr($ProfileData['avatarID'], 0, 2) . '/' . $ProfileData['avatarID'];
		}
		$UserNicknames[$ProfileUserID] = $ProfileFriendRegistry['nickname'];
		$UserStatus[$ProfileUserID] = $ProfileFriendRegistry['status'];
		
	}
	else
	{
		// fallback values.
		if (isset($ProfileData))
		{
			// we at least have an avatar.
			$UserAvatars[$ProfileUserID] = substr($ProfileData['avatarID'], 0, 2) . '/' . $ProfileData['avatarID'];
		}
		else
		{
			$UserAvatars[$ProfileUserID] = substr($default_avatar, 0, 2) . '/' . $default_avatar;
		}
		$UserNicknames[$ProfileUserID] = $ProfileRegistryData['UniqueUserName'];
		$UserStatus[$ProfileUserID] = 0;
	}
}

// This is stupid but it works so.
function getLastOnlineText($timestamp) {
    $current_time = time();
    $time_difference = $current_time - $timestamp;
    $seconds = $time_difference;
    $minutes = round($seconds / 60);
    $hours = round($minutes / 60);
    $days = round($hours / 24);
    $weeks = round($days / 7);
    $months = round($days / 30);
    $years = round($days / 365);
    
    if ($seconds <= 60) {
        return "Last Online: " . $seconds . " secs ago";
    } elseif ($minutes <= 60) {
        return "Last Online: " . $minutes . " mins ago";
    } elseif ($hours <= 24) {
        return "Last Online: " . $hours . " hrs, " . ($minutes % 60) . " mins ago";
    } elseif ($days <= 7) {
        return "Last Online: " . $days . " days ago";
    } elseif ($weeks <= 4) {
        return "Last Online: " . $weeks . " weeks ago";
    } elseif ($months <= 12) {
        return "Last Online: " . $months . " months ago";
    } else {
        return "Last Online: " . $years . " years ago";
    }
}

function GenerateMemberSince($dateString)
{
	// Create a DateTime object from the string
	$date = DateTime::createFromFormat('m/d/Y H:i:s', $dateString);

	// Check if the date was created successfully
	if ($date === false) {
		return 'Not Avaliable.';
	}

	// Format the date to the desired output
	return $date->format('F j, Y');
}

function updateProfile($userID, $data) {
    
	global $pdo;
	
	// List of allowed fields to update
    $allowedFields = [
        'real_name', 'headLine', 'summary', 'profile_url',
        'country', 'state', 'city', 'website_title1', 'website_url1', 'website_title2',
        'website_url2', 'website_title3', 'website_url3', 'avatarID',
        'profile_visibility', 'comment_permissions', 'onetime_pass', 'welcome'
    ];

    // Initialize the fields and values for the update statement
    $fields = [];
    $values = [];

    // Build the query dynamically
    foreach ($data as $key => $value) {
        if (in_array($key, $allowedFields)) {
            $fields[] = "$key = ?";
            $values[] = $value;
        }
    }

    // If no valid fields are provided, return false
    if (empty($fields)) {
        return false;
    }

    // Add the userID to the values array
    $values[] = $userID;

    // Construct the SQL statement
    $sql = "UPDATE community_profile SET " . implode(", ", $fields) . " WHERE friendRegistryID = ?";

    try {
        // Prepare the statement
        $stmt = $pdo->prepare($sql);
        // Execute the statement
        $stmt->execute($values);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

function Profile_PlayingData($friendRegistryID)
{
	global $pdo;
	try {
    // Prepare the SQL query
    $sql = "
        SELECT * 
        FROM `friends_play_history`
        WHERE `friendRegistryID` = :friendRegistryID
        ORDER BY `start_datetime` DESC
        LIMIT 1
    ";

    // Prepare the statement
    $stmt = $pdo->prepare($sql);

    // Bind the parameter
    $stmt->bindParam(':friendRegistryID', $friendRegistryID, PDO::PARAM_INT);

    // Execute the query
    $stmt->execute();

    // Fetch the result
    $newestEntry = $stmt->fetch(PDO::FETCH_ASSOC);

    // Check if a row was returned
    if ($newestEntry) {
        // Output or process the result
        return $newestEntry;
    } else {
        return null;
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
}

function Profile_TotalFriends($friendRegistryID) {
    global $pdo;

    try {
        // SQL query to select records with the specified friendRegistryID and relationship = 3
        $sql = "SELECT COUNT(*) AS count
                FROM `friends_friendslist`
                WHERE `friendRegistryID` = :friendRegistryID AND `relationship` = 3;";

        // Prepare the SQL statement
        $stmt = $pdo->prepare($sql);

        // Bind the friendRegistryID parameter
        $stmt->bindParam(':friendRegistryID', $friendRegistryID, PDO::PARAM_INT);

        // Execute the statement
        $stmt->execute();

        // Fetch the count of matching rows
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        // Return the count value
        return $result['count'];
    } catch (PDOException $e) {
        error_log('Cannot get steam user friends right now, see line below for error.');
        error_log($e->getMessage());

        return 0;
    }
}


function Profile_GetFriendsOf($friendRegistryID) {
    global $pdo;

	try {
    // SQL query to select records with the specified friendRegistryID and relationship = 3
    $sql = "SELECT * FROM `friends_friendslist` WHERE `friendRegistryID` = :friendRegistryID AND `relationship` = 3";

    // Prepare the SQL statement
    $stmt = $pdo->prepare($sql);

    // Bind the friendRegistryID parameter
    $stmt->bindParam(':friendRegistryID', $friendRegistryID, PDO::PARAM_INT);

    // Execute the statement
    $stmt->execute();

    // Fetch all matching rows
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return $results;
	} catch (PDOException $e) {
		error_log('Cannot get steam user friends right now, see line below for error.');
		error_log($e->getMessage());
		
		return null;
	}
}

function Profile_GetFriendsOf_Limited($friendRegistryID) {
    global $pdo;
	global $MaxDisplayComments;

	try {
    // SQL query to select records with the specified friendRegistryID and relationship = 3
	$sql = "SELECT * FROM `friends_friendslist` WHERE `friendRegistryID` = :friendRegistryID AND `relationship` = 3 LIMIT 6";
	

    // Prepare the SQL statement
    $stmt = $pdo->prepare($sql);

    // Bind the friendRegistryID parameter
    $stmt->bindParam(':friendRegistryID', $friendRegistryID, PDO::PARAM_INT);

    // Execute the statement
    $stmt->execute();

    // Fetch all matching rows
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return $results;
	} catch (PDOException $e) {
		error_log('Cannot get steam user friends right now, see line below for error.');
		error_log($e->getMessage());
		
		return null;
	}
}


function GetCommentsPreview($profileID) {
    global $pdo;

    // Prepare the SQL statement
    $stmt = $pdo->prepare("
        SELECT UniqueID, UserID, ProfileID, `Date`, Comment
        FROM community_profile_comments
        WHERE ProfileID = :profileID
        ORDER BY `UniqueID` DESC
        LIMIT 6
    ");

    // Bind the parameter
    $stmt->bindParam(':profileID', $profileID, PDO::PARAM_INT);

    // Execute the statement
    $stmt->execute();

    // Fetch all results
    $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return $comments;
}

// In v1 this was not a function... I must of been stupid a few weeks ago.
function GetTotalCommentsCount($ProfileID)
{
	global $pdo;
	
	$stmt = $pdo->prepare("
		SELECT COUNT(*)
		FROM community_profile_comments
		WHERE ProfileID = :profileID");

	$stmt->bindParam(':profileID', $ProfileID, PDO::PARAM_INT);
	$stmt->execute();
	$count = $stmt->fetchColumn();
	$CommentsCount = null;

	if (!isset($count))
	{
		$CommentsCount = 0;
	}
	else
	{
		$CommentsCount = $count;
	}
	
	return $CommentsCount;
}

function BuildComments($TargetProfileID)
{
	global $UserAvatars;
	global $UserNicknames;
	global $UserStatus;
	global $default_avatar;
	
	$TheComments = GetCommentsPreview($TargetProfileID);

	$output = array();

	if (count($TheComments) > 0)
	{
		// time to get relevant information and cache info that may get reused.
		foreach ($TheComments as $comment) {
			$new = array();
			$new['steamid'] = accountIdToSteamID64($comment['UserID']);
			$new['commentid'] = $comment['UniqueID'];
			if ( isset($UserNicknames[$comment['UserID']]) && isset($UserStatus[$comment['UserID']]) && isset($UserAvatars[$comment['UserID']]) )
			{
				$new['avatar'] = $UserAvatars[$comment['UserID']];
				$new['nickname'] = $UserNicknames[$comment['UserID']];
				$new['status'] = $UserStatus[$comment['UserID']];
			}
			else
			{
				$commenterdata = UserFriendRegistry($comment['UserID']);
				
				if (isset($commenterdata))
				{
					$commenteravatar = UserAvatar($comment['UserID']);
					
					if (!isset($commenteravatar) || $commenteravatar == '')
					{
						$commenteravatar = $default_avatar;
					}
					
					$cavatar_folder = substr($commenteravatar, 0, 2) . '/';
					$CommenterAvatarPath = $cavatar_folder . $commenteravatar;
					
					$new['avatar'] = $CommenterAvatarPath;
					$new['nickname'] = $commenterdata['nickname'];
					$new['status'] = $commenterdata['status'];
					
					$UserAvatars[$comment['UserID']] = $CommenterAvatarPath;
					$UserNicknames[$comment['UserID']] = $commenterdata['nickname'];
					$UserStatus[$comment['UserID']] = $commenterdata['status'];
					
				}
				else
				{
					$fallbackdata = UserInfoFromID($comment['UserID']);
					
					$cavatar_folder = substr($default_avatar, 0, 2) . '/';
					$CommenterAvatarPath = $cavatar_folder . $default_avatar;
					
					if (!isset($fallbackdata))
					{
						// we was deleted but our comments are not.
						$new['avatar'] = $CommenterAvatarPath;
						$new['nickname'] = "Deleted User";
						$new['status'] = 0;
						
						$UserAvatars[$comment['UserID']] = $CommenterAvatarPath;
						$UserNicknames[$comment['UserID']] = "Deleted User";
						$UserStatus[$comment['UserID']] = $commenterdata['status'];
					}
					else
					{
						// Somehow we dont have our CM db entry. why?
						$new['avatar'] = $CommenterAvatarPath;
						$new['nickname'] = $fallbackdata['UniqueUserName'];
						$new['status'] = 0;
						
						$UserAvatars[$comment['UserID']] = $CommenterAvatarPath;
						$UserNicknames[$comment['UserID']] = $fallbackdata['UniqueUserName'];
						$UserStatus[$comment['UserID']] = 0;
					}
				}
			}
			
			$new['author'] = $comment['UserID'];
			$new['comment'] = $comment['Comment'];
			
			$tempdate = new DateTime($comment['Date']);
			$new['date'] = $tempdate->format("F j, Y @ g:ia");
			$output[] = $new;
		}
	}
	
	return $output;
}

function deleteCommentById($uniqueId) {
    global $pdo; // Use the global $pdo object
    
    try {
        $sql = "DELETE FROM community_profile_comments WHERE UniqueID = :uniqueId";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':uniqueId', $uniqueId, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            return true;
        } else {
            return false;
        }
    } catch (PDOException $e) {
        return false;
    }
}

function getCommentById($uniqueId) {
    global $pdo; // Use the global $pdo object
    
    try {
        $sql = "SELECT * FROM community_profile_comments WHERE UniqueID = :uniqueId";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':uniqueId', $uniqueId, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $comment = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($comment) {
                return $comment;
            } else {
                return null;
            }
        } else {
            return null;
        }
    } catch (PDOException $e) {
        return null;
    }
}
?>