function leaveGroupPrompt( groupId, groupName )
{
	if ( window.confirm( 'You are about to leave the group: \n' + groupName + '\nAre you sure?' ) )
	{
		leaveURL = processURL + '?action=leaveGroup&groupId=' + groupId;
		location.href = leaveURL;
	}
}
function showFMPBlock( blockID, bShow )
{
	newdisplay = ( bShow ? 'block' : 'none' );
	d1 = document.getElementById( 'fmpArrow' + blockID );
	if ( d1 )
	{
		d1.style.display = newdisplay;
		d2 = document.getElementById( 'fmpPlayers' + blockID );
		if ( d2 )
		{
			d2.style.display = newdisplay;
		}
	}
}
function FriendAccept( friendID64, action )
{
	var postData = {
		"json": 1,
		"xml": 1,
		"action": "approvePending",
		"itype": "friend",
		"perform": action,
		"id": friendID64
	};
	createQuery2( processURL, ReceiveInviteProcessResponse, postData );
}

function GroupAccept( groupID64, action )
{
	var postData = {
		"json": 1,
		"xml": 1,
		"action": "approvePending",
		"itype": "group",
		"perform": action,
		"id": groupID64
	};
	createQuery2( processURL, ReceiveInviteProcessResponse, postData );
}

function GroupLeave( groupID64 )
{
	var postData = {
		"json": 1,
		"xml": 1,
		"action": "leaveGroup",
		"groupId": groupID64
	};
	createQuery2( processURL, ReceiveInviteProcessResponse, postData );
}

function ReceiveInviteProcessResponse()
{
	if ( req.readyState == 4 )
	{
		if ( req.status == 200 )
		{
			updateInProgress = false;
			var data = eval( '(' + req.responseText + ')' );
			if ( data.success )
			{
				el = document.getElementById( 'invite_' + data.id );
				if ( el )
				{
					el.style.display = 'none';
				}
				if ( data.itype == 'friend' )
				{
					pref = 'pinvites_';
					cplayerinvites--;
					newc = Math.max( 0, cplayerinvites );
				}
				else if ( data.itype == 'group' )
				{
					pref = 'ginvites_';
					cgroupinvites--;
					newc = Math.max( 0, cgroupinvites );
				}
				else if ( data.itype == 'kick' )
				{
					pref = 'kicks_';
					ckicks--;
					newc = Math.max( 0, ckicks );
				}
				newfullcount = cgroupinvites + cplayerinvites + ckicks;
				if ( newc == 1 )
				{
					document.getElementById( pref + 'plural' ).style.display = 'none';
					document.getElementById( pref + 'singular' ).style.display = 'inline';
				}
				else
				{
					document.getElementById( pref + 'singular' ).style.display = 'none';
					document.getElementById( pref + 'count' ).innerHTML = newc;
					document.getElementById( pref + 'plural' ).style.display = 'inline';
				}
				if ( newc == 0 && data.itype != 'kick' )
				{
					document.getElementById( pref + 'ignoreall' ).style.display = 'none';
				}
				bubble = document.getElementById( 'inviteBubble' );
				if ( newfullcount > 9 && newfullcount < 100 )
				{
					bubble.className = 'inviteBubble2';
				}
				else if ( newfullcount <= 9 )
				{
					bubble.className = 'inviteBubble1';
				}
				if ( newfullcount == 0 )
				{
					bubble.style.display = 'none';
				}
				bubble.innerHTML = newfullcount;
			}
		}
	}
}

addEvent(window, "load", setupFriendBlockHoverIE6, false);
