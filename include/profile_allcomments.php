<?php
require_once($RootPath . '/include/global_profile.php');

if ($ProfileIsMine)
{
	$CurrentPageType = 3;
}

$resultsPerPage = 50; // 50
$current_page = isset($_GET['P']) ? (int)$_GET['P'] : 1;
$offset = ($current_page - 1) * $resultsPerPage;

function PerformSearch()
{
	global $pdo;
	
	global $offset;
	global $resultsPerPage;
	global $ProfileID;
	
	//$searchTerm = $text;
	$sql_comments = "SELECT UniqueID, UserID, ProfileID, `Date`, Comment FROM community_profile_comments WHERE ProfileID = :profileID ORDER BY `UniqueID` DESC LIMIT :limit OFFSET :offset";
	
	$stmt_comments = $pdo->prepare($sql_comments);
	$stmt_comments->bindValue(':profileID', $ProfileID, PDO::PARAM_INT);
	$stmt_comments->bindValue(':limit', $resultsPerPage, PDO::PARAM_INT);
	$stmt_comments->bindValue(':offset', $offset, PDO::PARAM_INT);


	$stmt_comments->execute();
	
	return $stmt_comments->fetchAll(PDO::FETCH_ASSOC);
}

function GetPaginationInfo()
{
	global $pdo;
	global $resultsPerPage;
	global $ProfileID;
	
	$sql_count_comments = "SELECT COUNT(*) FROM community_profile_comments WHERE ProfileID = :profileID";

	$stmt_count_comments = $pdo->prepare($sql_count_comments);
	$stmt_count_comments->bindValue(':profileID', $ProfileID, PDO::PARAM_STR);
	$stmt_count_comments->execute();
	$total_comments_results = $stmt_count_comments->fetchColumn();

	$total_results = $total_comments_results;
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


$results = PerformSearch();
$paginator = GetPaginationInfo();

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
$PageVariables['Paginator'] = generatePaginator($current_page, $paginator['total_pages']);

$searchdata = array();
/*
	global $UserAvatars;
	global $UserNicknames;
	global $UserStatus;
	global $default_avatar;
*/
foreach ($results as $comment) {
	$commenter_steamid = accountIdToSteamID64($comment['UserID']);
	
	$new['steamid'] = $commenter_steamid;
	
	$new['online'] = false;
	$new['playing'] = false;
	
	if (isset($UserAvatars[$comment['UserID']]))
	{
		$new['avatar'] = $UserAvatars[$comment['UserID']];
	}
	else
	{
		$commenter_avatar = UserAvatar($comment['UserID']);
		if (isset($commenter_avatar) && $commenter_avatar != '')
		{
			$commenter_avatar = $commenter_avatar;
			
			$cavatar_folder = substr($commenter_avatar, 0, 2) . '/';
			$CommenterAvatarPath = $cavatar_folder . $commenter_avatar;
			$new['avatar'] = $CommenterAvatarPath;
			$UserAvatars[$comment['UserID']] = $CommenterAvatarPath;	
		}
		else
		{
			$commenter_avatar = $default_avatar;
			
			$cavatar_folder = substr($commenter_avatar, 0, 2) . '/';
			$CommenterAvatarPath = $cavatar_folder . $commenter_avatar;
			$new['avatar'] = $CommenterAvatarPath;
			$UserAvatars[$comment['UserID']] = $CommenterAvatarPath;	
		}
	}
	
	$current = UserFriendRegistry($comment['UserID']);
	
	if (!isset($current))
	{
		// fake the data for now because its not available..
		
		// try to at least get login name.
		$tempdata = UserInfoFromID($comment['UserID']);
		
		if (!isset($tempdata))
		{
			// god damn it. Deleted user?
			$UserNicknames[$comment['UserID']] = 'Unknown Steam User';
		}
		else
		{
			$UserNicknames[$comment['UserID']] = $tempdata['UniqueUserName'];
		}
		$UserStatus[$comment['UserID']] = 0;
	}
	else
	{
		$UserNicknames[$comment['UserID']] = $current['nickname'];
		$UserStatus[$comment['UserID']] = $current['status'];
	}
	
	// TODO: Are we playing a game?
	$new['author'] = $comment['UserID'];
	$new['nickname'] = $UserNicknames[$comment['UserID']];
	$new['status'] = $UserStatus[$comment['UserID']];
	$new['comment'] = $comment['Comment'];
	
	$tempdate = new DateTime($comment['Date']);
	$new['date'] = $tempdate->format("F j, Y @ g:ia");
	
	$new['commentid'] = $comment['UniqueID'];
	$searchdata[] = $new;
}

$PageVariables['searchdata'] = $searchdata;
?>