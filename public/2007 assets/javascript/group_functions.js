function setupMemberTooltips()
{
	anchors = document.getElementsByTagName('a');
	for(x=0;x<anchors.length;x++)
	{
		thisClass = ' '+anchors[x].className+' ';
		if(thisClass.indexOf(' groupMemberLink ') != -1)
		{
			addEvent(anchors[x], 'mouseover', showMemberTooltip);
			addEvent(anchors[x], 'mouseout', tooltipDestroy);
		}
	}
}

function showMemberTooltip(e)
{
	var srcEl = window.event ? window.event.srcElement : e ? e.target : null;
	if(!srcEl)
	{
		return;
	}
	memberA = getGoodElement(srcEl, 'a', 'groupMemberLink', 0);
	if(!memberA)
	{
		return;
	}
	memberId = memberA.id.slice(7);
	if(rgGroupMembers[memberId])
	{
		thisTip = document.createElement('div');
		thisTip.className = 'groupMemberTooltip'+rgGroupMembers[memberId][1];
		nameText = document.createTextNode(rgGroupMembers[memberId][0]);
		nameSpan = document.createElement('span');
		nameSpan.className = 'groupMemberTooltipName';
		nameSpan.appendChild(nameText);
		thisTip.appendChild(nameSpan);
		thisTip.appendChild(document.createElement('br'));
		stateText = document.createTextNode(rgGroupMembers[memberId][1]);
		stateSpan = document.createElement('span');
		stateSpan.className = 'groupMemberTooltipState';
		stateSpan.appendChild(stateText);
		thisTip.appendChild(stateSpan);
		tooltipCreate(thisTip, e);
	}
}
	
function hiliteMember(type, hiLo)
{
	hiliteClass = 'iconHolder_default';
	if(type == 'chatting')
	{
		rgMemberList = rgChatting;
		if(hiLo == 'hi')
		{
			hiliteClass = 'iconHolder_online';
		}
	}
	else if(type == 'in-game')
	{
		rgMemberList = rgInGame;
		if(hiLo == 'hi')
		{
			hiliteClass = 'iconHolder_in-game';
		}
	}
	for(x=0;x<rgMemberList.length;x++)
	{
		thisHolder = document.getElementById('holder_'+rgMemberList[x]);
		thisHolder.className = hiliteClass;
	}
}

addEvent(window, "load", setupMemberTooltips, false);
