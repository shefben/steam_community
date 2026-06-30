
var preloaded = false;
function preloadRollovers()
{
	imgs = new Array();
	for(x=0;x<preloads.length;x++)
	{
		imgs[x] = new Image;
		imgs[x].src = preloads[x];
	}
	preloaded = true;
}

function iSwap(iId, iSrc)
{
	if(preloaded)
	{
		imgEl = document.getElementById(iId);
		imgEl.src = iSrc;
	}
}

addEvent(window, "load", preloadRollovers, false);
