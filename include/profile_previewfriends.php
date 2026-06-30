<?php
// Get a list of friends to show on the profile front.
$ProfileFriends = Profile_GetFriendsOf_Limited($ProfileUserID);
$FriendsArray = array();

$PreviewFriends = array();

foreach ($ProfileFriends as $friend) {
	$mydata = UserFriendRegistry($friend['friendsaccountID']);
	if (!isset($mydata))
	{
		// Dont have a profile yet somehow. Gotta do some extra shit here and assume offline.
		$mydata = UserInfoFromID($friend['friendsaccountID']);
		
		if (!isset($mydata))
		{
			// Phantom friend wtf.
			continue;
		}
		// Now we use basic login username as their display name. fake all the other info.
		$FriendsArray[] = array(
			"UniqueID" => null,
			"accountID" => $mydata['UniqueID'],
			"nickname" => $mydata['UniqueUserName'],
			"status" => 0,
			"primary_clanID" => null,
			"primary_groupID" => null,
			"currently_playing" => null,
			"last_login" => null,
			"last_logoff" => null
			);
	}
	else
	{
		$FriendsArray[] = $mydata;
	}
}
function compareStatus($a, $b) {
    if ($a['status'] == $b['status']) {
        return 0;
    }
    return ($a['status'] > $b['status']) ? -1 : 1;
}

// Sorting the array
usort($FriendsArray, 'compareStatus');


/*
	global $UserAvatars;
	global $UserNicknames;
	global $UserStatus;
	global $default_avatar;
*/
foreach ($FriendsArray as $friend) {
	$new = array();
	
	$new['steamid'] = accountIdToSteamID64($friend['accountID']);
	
	if (isset($UserAvatars[$friend['accountID']]))
	{
		$new['avatar'] = $UserAvatars[$friend['accountID']];
	}
	else
	{
		$friend_avatar = UserAvatar($friend['accountID']);
		
		if (!isset($friend_avatar) || $friend_avatar == '')
		{
			$friend_avatar = $default_avatar;
		}
		
		$friend_avatar_folder = substr($friend_avatar, 0, 2) . '/';
		$new['avatar'] = $friend_avatar_folder . $friend_avatar;
		
		// cache to avoid db queries if they left comments.
		$UserAvatars[$friend['accountID']] = $new['avatar'];
	}
	
	// TODO: more details later, 2008/2009 can show the game being played and last online date.
	// For now we do the 2007 approach as it is less taxing on the database.
	$new['status'] = $friend['status'];
	$new['nickname'] = $friend['nickname'];
	
	if (isset($friend['last_logoff']))
	{
		$date = DateTime::createFromFormat('Y-m-d H:i:s', $friend['last_logoff']);
		$new['last_online'] = getLastOnlineText($date->getTimestamp());
	}
	elseif (isset($friend['last_login']))
	{
		$date = DateTime::createFromFormat('Y-m-d H:i:s', $friend['last_login']);
		$new['last_online'] = getLastOnlineText($date->getTimestamp());
	}
	else
	{
		// worst fallback is to lie.
		$new['last_online'] = getLastOnlineText(time());
	}
	
	$PreviewFriends[] = $new;
}

// TODO: the friends counter is a liar.
$PageVariables['PreviewFriends'] = $PreviewFriends;
$PageVariables['TotalFriends'] = Profile_TotalFriends($ProfileUserID);
?>