<?php
ob_start();
require_once(dirname(__DIR__) . '/include/global.php');
require_once($RootPath . '/include/global_blotter.php');

if (!$IsLoggedIn)
{
	ob_end_clean();
	header('Content-Type: application/json');
	echo json_encode(array('success' => false, 'error' => 'Not logged in'));
	exit;
}

$myAccountID = $_SESSION['my_userid'];

if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
	$action = isset($_POST['action']) ? $_POST['action'] : '';
	$itype = isset($_POST['itype']) ? $_POST['itype'] : '';
	$perform = isset($_POST['perform']) ? $_POST['perform'] : '';
	$id = isset($_POST['id']) ? $_POST['id'] : '';

	if ($action == 'approvePending')
	{
		if ($itype == 'friend')
		{
			$friendAccountID = intval($id);

			if ($perform == 'accept')
			{
				// Set the incoming invite to relationship 3 (friends)
				$stmt = $pdo->prepare("UPDATE friends_friendslist SET relationship = 3 WHERE friendRegistryID = :myID AND friendsaccountID = :friendID AND relationship = 2");
				$stmt->bindParam(':myID', $myAccountID, PDO::PARAM_INT);
				$stmt->bindParam(':friendID', $friendAccountID, PDO::PARAM_INT);
				$stmt->execute();

				// Also set the inverse entry to 3
				$stmt2 = $pdo->prepare("UPDATE friends_friendslist SET relationship = 3 WHERE friendRegistryID = :friendID AND friendsaccountID = :myID");
				$stmt2->bindParam(':friendID', $friendAccountID, PDO::PARAM_INT);
				$stmt2->bindParam(':myID', $myAccountID, PDO::PARAM_INT);
				$stmt2->execute();

				// Record blotter event for both users
				$friendSteamID = accountIdToSteamID64($friendAccountID);
				$mySteamID = accountIdToSteamID64($myAccountID);
				recordBlotterEvent($myAccountID, 'friendadded', $friendAccountID, null, array('friendSteamID' => $friendSteamID));
				recordBlotterEvent($friendAccountID, 'friendadded', $myAccountID, null, array('friendSteamID' => $mySteamID));
			}
			elseif ($perform == 'ignore')
			{
				// Delete the invite entry
				$stmt = $pdo->prepare("DELETE FROM friends_friendslist WHERE friendRegistryID = :myID AND friendsaccountID = :friendID AND relationship = 2");
				$stmt->bindParam(':myID', $myAccountID, PDO::PARAM_INT);
				$stmt->bindParam(':friendID', $friendAccountID, PDO::PARAM_INT);
				$stmt->execute();

				// Delete the inverse entry
				$stmt2 = $pdo->prepare("DELETE FROM friends_friendslist WHERE friendRegistryID = :friendID AND friendsaccountID = :myID");
				$stmt2->bindParam(':friendID', $friendAccountID, PDO::PARAM_INT);
				$stmt2->bindParam(':myID', $myAccountID, PDO::PARAM_INT);
				$stmt2->execute();
			}
			elseif ($perform == 'block')
			{
				// Set my entry to 5 (blocked)
				$stmt = $pdo->prepare("UPDATE friends_friendslist SET relationship = 5 WHERE friendRegistryID = :myID AND friendsaccountID = :friendID AND relationship = 2");
				$stmt->bindParam(':myID', $myAccountID, PDO::PARAM_INT);
				$stmt->bindParam(':friendID', $friendAccountID, PDO::PARAM_INT);
				$stmt->execute();

				// Set inverse to 6 (blocked by)
				$stmt2 = $pdo->prepare("UPDATE friends_friendslist SET relationship = 6 WHERE friendRegistryID = :friendID AND friendsaccountID = :myID");
				$stmt2->bindParam(':friendID', $friendAccountID, PDO::PARAM_INT);
				$stmt2->bindParam(':myID', $myAccountID, PDO::PARAM_INT);
				$stmt2->execute();
			}

			ob_end_clean();
			header('Content-Type: application/json');
			echo json_encode(array(
				'success' => true,
				'id' => '_' . $friendAccountID . '_',
				'itype' => 'friend',
				'perform' => $perform
			));
			exit;
		}
		elseif ($itype == 'group')
		{
			$groupID = intval($id);

			if ($perform == 'accept')
			{
				// Change relation from 2 (invited) to 3 (member)
				$stmt = $pdo->prepare("UPDATE friends_group_members SET relation = 3 WHERE friendRegistryID = :myID AND GroupID = :groupID AND relation = 2");
				$stmt->bindParam(':myID', $myAccountID, PDO::PARAM_INT);
				$stmt->bindParam(':groupID', $groupID, PDO::PARAM_INT);
				$stmt->execute();

				$stmtPrimary = $pdo->prepare("UPDATE friends_registry SET primary_groupID = :groupID WHERE accountID = :myID AND (primary_groupID IS NULL OR primary_groupID = 0)");
				$stmtPrimary->bindParam(':groupID', $groupID, PDO::PARAM_INT);
				$stmtPrimary->bindParam(':myID', $myAccountID, PDO::PARAM_INT);
				$stmtPrimary->execute();

				// Record blotter event for joining group
				$stmtGroup = $pdo->prepare("SELECT name, url FROM friends_groups WHERE UniqueID = :gid");
				$stmtGroup->bindParam(':gid', $groupID, PDO::PARAM_INT);
				$stmtGroup->execute();
				$groupInfo = $stmtGroup->fetch(PDO::FETCH_ASSOC);
				if ($groupInfo) {
					recordBlotterEvent($myAccountID, 'joinedgroup', $groupID, $groupInfo['name'], array('groupUrl' => $groupInfo['url']));
				}
			}
			elseif ($perform == 'ignore')
			{
				// Remove the entry
				$stmt = $pdo->prepare("DELETE FROM friends_group_members WHERE friendRegistryID = :myID AND GroupID = :groupID AND relation = 2");
				$stmt->bindParam(':myID', $myAccountID, PDO::PARAM_INT);
				$stmt->bindParam(':groupID', $groupID, PDO::PARAM_INT);
				$stmt->execute();
			}

			ob_end_clean();
			header('Content-Type: application/json');
			echo json_encode(array(
				'success' => true,
				'id' => '_' . $groupID . '_',
				'itype' => 'group',
				'perform' => $perform
			));
			exit;
		}
	}
	elseif ($action == 'leaveGroup')
	{
		$groupID = isset($_POST['groupId']) ? intval($_POST['groupId']) : 0;

		if ($groupID > 0)
		{
			$stmt = $pdo->prepare("DELETE FROM friends_group_members WHERE friendRegistryID = :myID AND GroupID = :groupID");
			$stmt->bindParam(':myID', $myAccountID, PDO::PARAM_INT);
			$stmt->bindParam(':groupID', $groupID, PDO::PARAM_INT);
			$stmt->execute();
		}

		ob_end_clean();
		header('Content-Type: application/json');
		echo json_encode(array(
			'success' => true,
			'id' => '_' . $groupID . '_',
			'itype' => 'group',
			'perform' => 'leave'
		));
		exit;
	}
}
elseif ($_SERVER['REQUEST_METHOD'] === 'GET')
{
	$action = isset($_GET['action']) ? $_GET['action'] : '';

	if ($action == 'leaveGroup')
	{
		$groupID = isset($_GET['groupId']) ? intval($_GET['groupId']) : 0;

		if ($groupID > 0)
		{
			$stmt = $pdo->prepare("DELETE FROM friends_group_members WHERE friendRegistryID = :myID AND GroupID = :groupID");
			$stmt->bindParam(':myID', $myAccountID, PDO::PARAM_INT);
			$stmt->bindParam(':groupID', $groupID, PDO::PARAM_INT);
			$stmt->execute();
		}

		ob_end_clean();
		header('Location: ' . $BasePath . '/profiles/' . $MyID . '/home/groups');
		exit;
	}
	elseif ($action == 'ignoreAll')
	{
		$type = isset($_GET['type']) ? $_GET['type'] : '';

		if ($type == 'friends')
		{
			// Delete inverse entries for each pending invite first
			$stmt = $pdo->prepare("SELECT friendsaccountID FROM friends_friendslist WHERE friendRegistryID = :myID AND relationship = 2");
			$stmt->bindParam(':myID', $myAccountID, PDO::PARAM_INT);
			$stmt->execute();
			$pendingFriends = $stmt->fetchAll(PDO::FETCH_COLUMN);

			foreach ($pendingFriends as $friendID) {
				$stmtDel = $pdo->prepare("DELETE FROM friends_friendslist WHERE friendRegistryID = :friendID AND friendsaccountID = :myID");
				$stmtDel->bindParam(':friendID', $friendID, PDO::PARAM_INT);
				$stmtDel->bindParam(':myID', $myAccountID, PDO::PARAM_INT);
				$stmtDel->execute();
			}

			// Delete all pending invites to me
			$stmtDelAll = $pdo->prepare("DELETE FROM friends_friendslist WHERE friendRegistryID = :myID AND relationship = 2");
			$stmtDelAll->bindParam(':myID', $myAccountID, PDO::PARAM_INT);
			$stmtDelAll->execute();
		}
		elseif ($type == 'groups')
		{
			$stmt = $pdo->prepare("DELETE FROM friends_group_members WHERE friendRegistryID = :myID AND relation = 2");
			$stmt->bindParam(':myID', $myAccountID, PDO::PARAM_INT);
			$stmt->execute();
		}

		ob_end_clean();
		header('Location: ' . $BasePath . '/profiles/' . $MyID . '/home/invites');
		exit;
	}
}

ob_end_clean();
header('Content-Type: application/json');
echo json_encode(array('success' => false, 'error' => 'Unknown action'));
exit;
?>
