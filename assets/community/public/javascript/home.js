var _____WB$wombat$assign$function_____ = function(name) {return (self._wb_wombat && self._wb_wombat.local_init && self._wb_wombat.local_init(name)) || self[name]; };
if (!self.__WB_pmw) { self.__WB_pmw = function(obj) { this.__WB_source = obj; return this; } }
{
  let window = _____WB$wombat$assign$function_____("window");
  let self = _____WB$wombat$assign$function_____("self");
  let document = _____WB$wombat$assign$function_____("document");
  let location = _____WB$wombat$assign$function_____("location");
  let top = _____WB$wombat$assign$function_____("top");
  let parent = _____WB$wombat$assign$function_____("parent");
  let frames = _____WB$wombat$assign$function_____("frames");
  let opener = _____WB$wombat$assign$function_____("opener");


function setLoginFocus()
{
	focalbox = document.getElementById('steamAccountName');
	if ( focalbox )
	{
		focalbox.focus();
	}
}


addEvent( window, 'load', setLoginFocus, false );


var iRefreshes = 0;
function RefreshCaptcha()
{
	// Adding count to prevent caching
	URL = captchaRefreshURL + '?count=' + iRefreshes++;
	createQuery( URL, ReceiveCaptchaRefreshData );
}


function ReceiveCaptchaRefreshData()
{
	if ( req.readyState == 4 )
	{
		if ( req.status == 200 )
		{
			gid = req.responseText;
			if ( gid != -1 ) 
			{
				iSwapFullURL( 'captchaImg', captchaImgURL+'?gid='+gid );
			}
			document.getElementById('captchagid').value = gid;
		}
		// annoying global in our ajax functions, which prevents new ajax calls until
		// reset...
		updateInProgress = false;
	}
}


}
/*
     FILE ARCHIVED ON 00:34:37 Jan 02, 2010 AND RETRIEVED FROM THE
     INTERNET ARCHIVE ON 22:53:15 Apr 30, 2024.
     JAVASCRIPT APPENDED BY WAYBACK MACHINE, COPYRIGHT INTERNET ARCHIVE.

     ALL OTHER CONTENT MAY ALSO BE PROTECTED BY COPYRIGHT (17 U.S.C.
     SECTION 108(a)(3)).
*/
/*
playback timings (ms):
  captures_list: 0.63
  exclusion.robots: 0.079
  exclusion.robots.policy: 0.069
  cdx.remote: 0.055
  esindex: 0.009
  LoadShardBlock: 422.544 (3)
  PetaboxLoader3.datanode: 446.778 (4)
  load_resource: 93.476
  PetaboxLoader3.resolve: 60.367
*/