<?php

$FriendsList = array();

// We cant use a cache to speed up here.
// each friend should be different and not the same.
foreach (Profile_GetFriendsOf($ProfileUserID) as $item)
{
	$new = array();
	$new['playing'] = false;
	
	$itemID = $item['friendsaccountID'];
	$data = UserFriendRegistry($itemID);
	$avatarhash = UserAvatar($itemID);
	
	if (!isset($avatarhash) || $avatarhash == '')
	{
		// default.
		$new['avatar'] = substr($default_avatar, 0, 2) . '/' . $default_avatar;
	}
	else
	{
		$new['avatar'] = substr($avatarhash, 0, 2) . '/' . $avatarhash;
	}

	if (!isset($data))
	{
		// uh oh. lets try login name instead..
		$new['status'] = 0;
		$fallback = UserInfoFromID($itemID);
		
		if (!isset($fallback))
		{
			$new['nickname'] = "Unknown Steam User";
		}
		else
		{
			$new['nickname'] = $fallback['UniqueUserName'];
		}
		$new['last_online'] = getLastOnlineText(time());
	}
	else
	{
		$new['steamid'] = accountIdToSteamID64($itemID);
		$new['nickname'] = $data['nickname'];
		$new['status'] = $data['status'];
		if (isset($data['last_logoff']))
		{
			$date = DateTime::createFromFormat('Y-m-d H:i:s', $data['last_logoff']);
			$new['last_online'] = getLastOnlineText($date->getTimestamp());
		}
		elseif (isset($data['last_login']))
		{
			$date = DateTime::createFromFormat('Y-m-d H:i:s', $data['last_login']);
			$new['last_online'] = getLastOnlineText($date->getTimestamp());
		}
		else
		{
			// worst fallback is to lie.
			$new['last_online'] = getLastOnlineText(time());
		}
	}
	
	$FriendsList[] = $new;
}
$PageVariables['FriendsList'] = $FriendsList;
?>