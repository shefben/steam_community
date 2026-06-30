<?php
require_once(dirname(__DIR__) . '/include/global.php');

$PageVariables = array();
$TemplateName = "search_page.html.twig";

$SearchRequest = '';
$SearchType = 'A';

if (isset($_GET['K']))
{
	$SearchRequest = $_GET['K'];
}

if (isset($_GET['ST']))
{
	$SearchType = $_GET['ST'];
}

// Validate search type
if (!in_array($SearchType, array('A', 'P', 'G'))) {
	$SearchType = 'A';
}

// Build tab links preserving the search term
$tabBaseUrl = $BasePath . '/actions/Search?K=' . urlencode($SearchRequest);

$PageTabs = array();
$PageTabs[] = array("State" => ($SearchType == 'A'), "ID" => "allTab", "Text" => "All", "Link" => $tabBaseUrl . '&ST=A');
$PageTabs[] = array("State" => ($SearchType == 'P'), "ID" => "playersTab", "Text" => "Players", "Link" => $tabBaseUrl . '&ST=P');
$PageTabs[] = array("State" => ($SearchType == 'G'), "ID" => "groupsTab", "Text" => "Groups", "Link" => $tabBaseUrl . '&ST=G');
$PageVariables['PageTabs'] = $PageTabs;

$searchTerm = $SearchRequest;
$resultsPerPage = 51; // 50
$current_page = isset($_GET['P']) ? (int)$_GET['P'] : 1;
$offset = ($current_page - 1) * $resultsPerPage;

function PerformSearch($text, $searchType)
{
	global $pdo;

	global $offset;
	global $resultsPerPage;

	$searchTermWildcard = '%' . $text . '%';
	$results = array();

	// Search groups (A = all, G = groups only) — matches name, abbreviated_name, and url
	if ($searchType == 'A' || $searchType == 'G') {
		$sql_group = "SELECT 'group' as source, fg.UniqueID, fg.name, fg.abbreviated_name, fg.url, fg.avatar, fg.is_public, fg.is_official,
			COUNT(DISTINCT fgm.friendRegistryID) as member_count,
			COUNT(DISTINCT CASE WHEN fr.currently_playing IS NOT NULL AND fr.currently_playing > 0 THEN fgm.friendRegistryID END) as ingame_count,
			COUNT(DISTINCT CASE WHEN fr.status > 0 THEN fgm.friendRegistryID END) as online_count
			FROM friends_groups fg
			LEFT JOIN friends_group_members fgm ON fg.UniqueID = fgm.GroupID AND (fgm.relation = 3 OR fgm.relation = 1)
			LEFT JOIN friends_registry fr ON fgm.friendRegistryID = fr.accountID
			WHERE (fg.name LIKE :searchTerm OR fg.abbreviated_name LIKE :searchTerm2 OR fg.url LIKE :searchTerm3)
			GROUP BY fg.UniqueID
			LIMIT :limit OFFSET :offset";

		$stmt_group = $pdo->prepare($sql_group);
		$stmt_group->bindValue(':searchTerm', $searchTermWildcard, PDO::PARAM_STR);
		$stmt_group->bindValue(':searchTerm2', $searchTermWildcard, PDO::PARAM_STR);
		$stmt_group->bindValue(':searchTerm3', $searchTermWildcard, PDO::PARAM_STR);
		$stmt_group->bindValue(':limit', $resultsPerPage, PDO::PARAM_INT);
		$stmt_group->bindValue(':offset', $offset, PDO::PARAM_INT);
		$stmt_group->execute();
		$results = array_merge($results, $stmt_group->fetchAll(PDO::FETCH_ASSOC));
	}

	// Search players (A = all, P = players only)
	if ($searchType == 'A' || $searchType == 'P') {
		$sql_friend = "SELECT 'friend' as source, accountID, nickname AS name FROM friends_registry WHERE nickname LIKE :searchTerm LIMIT :limit OFFSET :offset";

		$stmt_friend = $pdo->prepare($sql_friend);
		$stmt_friend->bindValue(':searchTerm', $searchTermWildcard, PDO::PARAM_STR);
		$stmt_friend->bindValue(':limit', $resultsPerPage, PDO::PARAM_INT);
		$stmt_friend->bindValue(':offset', $offset, PDO::PARAM_INT);
		$stmt_friend->execute();
		$results = array_merge($results, $stmt_friend->fetchAll(PDO::FETCH_ASSOC));
	}

	return $results;
}

function GetPaginationInfo($text, $searchType)
{
	global $pdo;
	global $resultsPerPage;

	$searchTermWildcard = '%' . $text . '%';
	$total_results = 0;

	if ($searchType == 'A' || $searchType == 'G') {
		$stmt_count_group = $pdo->prepare("SELECT COUNT(*) FROM friends_groups WHERE (name LIKE :searchTerm OR abbreviated_name LIKE :searchTerm2 OR url LIKE :searchTerm3)");
		$stmt_count_group->bindValue(':searchTerm', $searchTermWildcard, PDO::PARAM_STR);
		$stmt_count_group->bindValue(':searchTerm2', $searchTermWildcard, PDO::PARAM_STR);
		$stmt_count_group->bindValue(':searchTerm3', $searchTermWildcard, PDO::PARAM_STR);
		$stmt_count_group->execute();
		$total_results += $stmt_count_group->fetchColumn();
	}

	if ($searchType == 'A' || $searchType == 'P') {
		$stmt_count_friend = $pdo->prepare("SELECT COUNT(*) FROM friends_registry WHERE nickname LIKE :searchTerm");
		$stmt_count_friend->bindValue(':searchTerm', $searchTermWildcard, PDO::PARAM_STR);
		$stmt_count_friend->execute();
		$total_results += $stmt_count_friend->fetchColumn();
	}

	$total_pages = ceil($total_results / $resultsPerPage);
	return [
        'total_results' => $total_results,
        'total_pages' => $total_pages,
    ];
}

function generatePaginator($currentPage, $totalPages) {

    if ($totalPages <= 1) {
        return 'Page: 1'; // No need to paginate if there is only one page
    }
	
	$output = '';
	
    $range = 2; // Range of pages to show around the current page

    // Show the first page.
    if ($currentPage >= 4) {
        $output .= '<a href="?P=1">1</a> ';
    }

    // Show ellipsis if current page is beyond the range
    if ($currentPage > ($range + 2)) {
        $output .= ' ...';
    }

    // Show pages within the range
    for ($i = max(1, $currentPage - $range); $i <= min($totalPages, $currentPage + $range); $i++) {
        if ($i == $currentPage) {
            $output .= ' ' . $i . ' ';
        } else {
            $output .= '<a href="?P=' . $i . '">' . $i . '</a> ';
        }
    }

    // Show ellipsis if current page is within range of the end
    if ($currentPage < ($totalPages - $range - 1)) {
        $output .= '... ';
    }

    // Show the last page (only if we have more than 2 pages)
    if ($currentPage < $totalPages && ($currentPage+1) < $totalPages && ($currentPage+$range) != $totalPages)  {
        $output .= '<a href="?P=' . $totalPages . '">' . $totalPages . '</a>';
    }


    return $output;
}

$results = null;
$paginator = null;

$results = PerformSearch($searchTerm, $SearchType);
$paginator = GetPaginationInfo($searchTerm, $SearchType);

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

$counter = 0;
$searchdata = array();
// default avatar so we dont have to keep doing this.
$placeholder_avatar = substr($default_avatar, 0, 2) . '/' . $default_avatar;
foreach ($results as $item) {
	
	// new object. Because we format it nicely for twig.
	$new = array();
		
	if ($item['source'] == 'friend')
	{
		// Processing a user.
		$new['type'] = "User";
		
		if ($counter == 1)
		{
			$new['dark'] = true;
			$counter = 0;
		}
		else
		{
			$new['dark'] = false;
		}
		
		
		$currentID = $item['accountID'];

		$ProfileData = GetProfileData($item['accountID']); // community_profile
		$ProfileUser = UserInfoFromID($item['accountID']); // user_registry
		$ProfileFriend = UserFriendRegistry($item['accountID']); //friend_registry
		
		// Defaults.
		$new['steamid'] = accountIdToSteamID64($item['accountID']);
		$new['online'] = false;
		$new['playing'] = false;
		$new['summary'] = "No information provided.";
		$new['welcome'] = false;
		
		// default avatar so we dont have to keep doing this.
		$new['avatar'] =  $placeholder_avatar;
		
		if (isset($ProfileData))
		{
			if ($ProfileData['welcome'] == 1)
			{
				$new['welcome'] = true;
			}
			
			if (isset($ProfileData['avatarID']) && $ProfileData['avatarID'] != '')
			{
				$new['avatar'] = substr($ProfileData['avatarID'], 0, 2) . '/' . $ProfileData['avatarID'];
			}
			
			if (isset($ProfileData['summary']) && $ProfileData['summary'] != '')
			{
				$new['summary'] = $ProfileData['summary'];
			}
			
			// Just need to grab our nickname and last online.
			if (isset($ProfileFriend))
			{
				$new['nickname'] = $ProfileFriend['nickname'];
				if (isset($ProfileFriend['last_logoff']))
				{
					$date = DateTime::createFromFormat('Y-m-d H:i:s', $ProfileFriend['last_logoff']);
					$offlinedate = $date->getTimestamp();
					$new['last_online'] = getLastOnlineText($offlinedate);
				}
				elseif (isset($ProfileFriend['last_login']))
				{
					// fallback to using last login date.
					$date = DateTime::createFromFormat('Y-m-d H:i:s', $ProfileFriend['last_login']);
					$offlinedate = $date->getTimestamp();
					$new['last_online'] = getLastOnlineText($offlinedate);
				}
				else
				{
					$offlinedate = time();
					$new['last_online'] = getLastOnlineText($offlinedate);
				}
			}
			elseif (isset($ProfileUser))
			{
				// Can only use our login name..
				$new['nickname'] = $ProfileUser['UniqueUserName'];
				$offlinedate = time();
				$new['last_online'] = getLastOnlineText($offlinedate);
			}
		}
		elseif (isset($ProfileFriend))
		{
			// We at least know our friend data.
			$new['nickname'] = $ProfileFriend['nickname'];
			if (isset($ProfileFriend['last_logoff']))
			{
				$date = DateTime::createFromFormat('Y-m-d H:i:s', $ProfileFriend['last_logoff']);
				$offlinedate = $date->getTimestamp();
				$new['last_online'] = getLastOnlineText($offlinedate);
			}
			elseif (isset($ProfileFriend['last_login']))
			{
				// fallback to using last login date.
				$date = DateTime::createFromFormat('Y-m-d H:i:s', $ProfileFriend['last_login']);
				$offlinedate = $date->getTimestamp();
				$new['last_online'] = getLastOnlineText($offlinedate);
			}
			else
			{
				$offlinedate = time();
				$new['last_online'] = getLastOnlineText($offlinedate);
			}
		}
		elseif (isset($ProfileUser))
		{
			// This situation is terrible. We only know our login name.
			$new['nickname'] = $ProfileUser['UniqueUserName'];
			$offlinedate = time();
			$new['last_online'] = getLastOnlineText($offlinedate);
		}
		else
		{
			// An entirely non-existent user that is somehow in search.. very bad should never actually happen.
		}
		
		// append to array
		$searchdata[] = $new;

	}
	elseif ($item['source'] == 'group')
	{
		// Processing a group.
		$new['type'] = "Group";
		$new['source'] = 'group';

		if ($counter == 1)
		{
			$new['dark'] = true;
			$counter = 0;
		}
		else
		{
			$new['dark'] = false;
		}

		$new['name'] = $item['name'];
		$new['abbreviation'] = $item['abbreviated_name'];
		$new['url'] = $item['url'] ?: $item['UniqueID'];
		$new['is_public'] = $item['is_public'];
		$new['is_official'] = isset($item['is_official']) ? $item['is_official'] : 0;
		$new['member_count'] = $item['member_count'];
		$new['online_count'] = isset($item['online_count']) ? $item['online_count'] : 0;
		$new['ingame_count'] = isset($item['ingame_count']) ? $item['ingame_count'] : 0;

		// Build avatar path
		if (isset($item['avatar']) && $item['avatar'] != '') {
			$new['avatar'] = substr($item['avatar'], 0, 2) . '/' . $item['avatar'];
		} else {
			$new['avatar'] = $placeholder_avatar;
		}

		$searchdata[] = $new;
	}
	$counter++;
}

$PageVariables['searchdata'] = $searchdata;
$PageVariables['SearchType'] = $SearchType;

$PageVariables['Paginator'] = generatePaginator($current_page, $paginator['total_pages']);

if ($offset == 0 && count($results) > 0)
{
	$PageVariables['offset_start'] = '1';
}
else
{
	$PageVariables['offset_start'] = $offset;
}

if (count($results) > 0)
{
	// calculate difference.
	$PageVariables['total_pageresults'] = $offset + count($results);
}
else
{
	$PageVariables['total_pageresults'] = count($results);	
}
$PageVariables['total_results'] = $paginator['total_results'];


echo $twig->render($TemplateName, $PageVariables);
?>