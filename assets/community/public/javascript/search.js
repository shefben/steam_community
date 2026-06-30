

function switchTarget( newTarget )
{
	url = (typeof BASE_PATH !== 'undefined' ? BASE_PATH : '') + '/actions/Search?T=' + newTarget;
	curTerm = document.getElementById( 'searchFieldInput' ).value;
	url += '&K=' + escape( curTerm );
	location.href = url;
}

