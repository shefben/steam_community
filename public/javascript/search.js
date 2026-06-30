

function switchTarget( newTarget )
{
	url = 'http://steamcommunity.com/actions/Search?T=' + newTarget;
	curTerm = document.getElementById( 'searchFieldInput' ).value;
	url += '&K=' + escape( curTerm );
	location.href = url;
}

