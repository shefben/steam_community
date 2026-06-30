
var groupSpamTimer;
function updateGroup(go)
{
	if(go == 1)
	{
		groupList = document.getElementById('primaryGroup');
		addClass( 'primaryGroup', 'disabled' );
		currentDisabled['primaryGroup'] = true;
		groupList.blur();
		activeGroup = groupList.options[groupList.selectedIndex].value;
		createQuery(baseEditUrl + "&type=groupDetails&groupId="+activeGroup, receiveGroupDetails);
	}
	else
	{
		//pause before requesting group info so people can scroll through the list without pausing at each entry to do a request
		if(groupSpamTimer)
		{
			clearTimeout(groupSpamTimer);
		}
		groupSpamTimer = setTimeout("updateGroup(1)", 100);
	}
}

var currentVals = new Array();
var currentDisabled = new Array();
var pendingInitialState = '';
var pendingInitialCity = '';
var initializingLocation = false;
function setupEditors()
{
	var tags = new Array('input','textarea','select');
	for(y=0;y<tags.length;y++)
	{
		inputs = document.getElementsByTagName(tags[y]);
		for(x=0;x<inputs.length;x++)
		{
			i = inputs[x];
			thisClass = ' '+i.className+' ';
			if(thisClass.indexOf(' dynInput ') != -1 && (i.type == 'text' || tags[y] == 'textarea' || tags[y] == 'select'))
			{
				if(tags[y] == 'select')
				{
					currentVals[i.id] = i.selectedIndex;
					if(i.id == 'country' || i.id == 'state' || i.id == 'city')
					{
						// country/state/city are interlinked, they use their own check/update handler
						addEvent(i, 'change', updateLocation, false);
						addEvent(i, 'keypress', updateLocation, false);
					}
					else 
					{
						addEvent(i, 'change', checkField, false);
						if(i.id == 'primaryGroup')
						{
							addEvent(i, 'change', updateGroup, false);
						}
					}
				}
				else
				{
					currentVals[i.id] = i.value;
					addEvent(i, 'keyup', checkField, false);
				}
				currentDisabled[i.id] = false;
				addEvent(i, 'focus', checkAllowInput, false);
				// if there's an individual save button, attach save handler and hide button
				if(i.id.indexOf('weblink_') != -1)
				{
					thisWLink = i.id.substr(8,1);
					saveButton = document.getElementById('save_weblink_'+thisWLink);
				}
				else
				{
					saveButton = document.getElementById('save_'+i.id);
				}
				if(saveButton)
				{
					addEvent(saveButton, 'click', saveField, false);
					if(!inClient || (tags[y] != 'input' && tags[y] != 'textarea'))
					{
						if ( saveButton.id != 'save_primaryGroup' || !forcePrimarySaveButton )
						{
							saveButton.style.visibility = 'hidden';
						}
					}
				}
			}
		}
	}
	initLocationSelections();
}

var saveBatches = new Array();
saveBatches['mainData'] = new Array(
	'personaName',
	'real_name',
	'headline',
	'summary'
);

function batchSave(batchList)
{
	thisList = saveBatches[batchList];
	for(x=0;x<thisList.length;x++)
	{
		saveField(false, thisList[x]);
	}
}

function saveLocation(e)
{
	el = window.event ? window.event.srcElement : e ? e.target : null;
	if(el)
	{
		el.value = 'Saving..';
		el.className = el.className.replace( /dynSave/, 'dynSaveDisabled' );
		countryList = document.getElementById('country');
		stateList = document.getElementById('state');
		cityList = document.getElementById('city');
		pushUrl = baseEditUrl + "&type=locationSave";
		if(document.getElementById('cityContainer').style.display != 'none' && cityList.selectedIndex > 0)
		{
			pushUrl += "&city=" + encodeURIComponent(cityList.options[cityList.selectedIndex].value);
		}
		if(document.getElementById('stateContainer').style.display != 'none' && stateList.selectedIndex > 0)
		{
			pushUrl += "&state=" + encodeURIComponent(stateList.options[stateList.selectedIndex].value);
		}
		pushUrl += "&country=" + encodeURIComponent(countryList.options[countryList.selectedIndex].value);
		addClass( 'country', 'disabled' );
		addClass( 'state', 'disabled' );
		addClass( 'city', 'disabled' );
		locationInteract('disable');
		createQuery(pushUrl, receiveLocationSave);
	}
}

function receiveLocationSave()
{
	if(req.readyState == 4)
	{
		if(req.status == 200)
		{
			response = req.responseXML.documentElement;
			updateInProgress = false;
			locationInteract('enable');
			results = response.getElementsByTagName('results')[0].firstChild.nodeValue;
			cityList = document.getElementById('city');
			stateList = document.getElementById('state');
			countryList = document.getElementById('country');
			removeClass( 'city', 'disabled' );
			removeClass( 'state', 'disabled' );
			removeClass( 'country', 'disabled' );
			if(results == "OK")
			{
				saveButton.style.visibility = 'hidden';
				newCountry = response.getElementsByTagName('country')[0].firstChild.nodeValue;
				newState = response.getElementsByTagName('state')[0].firstChild.nodeValue;
				newCity = response.getElementsByTagName('city')[0].firstChild.nodeValue;

				cityList.selectedIndex = 0;
				for(x = 0; x < cityList.options.length; x++)
				{
					if(cityList.options[x].value == newCity)
					{
						cityList.selectedIndex = x;
						break;
					}
				}
				removeClass( 'city', 'changed' );
				
				stateList.selectedIndex = 0;
				for(x = 0; x < stateList.options.length; x++)
				{
					if(stateList.options[x].value == newState)
					{
						stateList.selectedIndex = x;
						break;
					}
				}
				removeClass( 'state', 'changed' );

				countryList.selectedIndex = 0;
				for(x = 0; x < countryList.options.length; x++)
				{
					if(countryList.options[x].value == newCountry)
					{
						countryList.selectedIndex = x;
						break;
					}
				}
				removeClass( 'country', 'changed' );

				currentVals['country'] = countryList.selectedIndex;
				currentVals['state'] = stateList.selectedIndex;
				currentVals['city'] = cityList.selectedIndex;
			}
			else
			{
				alert( "There was an error saving your changes.\\n\\nError:\\n&quot;+results+&quot;\\n\\nPlease address the error and try again." );
				if ( cityList.selectedIndex != currentVals['city'] )
					addClass( 'city', 'changed' );
				if ( stateList.selectedIndex == currentVals['state'] )
					addClass( 'state', 'changed' );
				if ( countryList.selectedIndex == currentVals['country'] )
					addClass( 'country', 'changed' );
			}
		}
	}
}

function validateFields()
{
	bOk = true;
	if ( document.getElementById( 'personaName' ) && document.getElementById( 'personaName' ).value.length < 2 )
	{
		alert( 'Your Profile Name must be at least 2 characters long.' );
		bOk = false;
	}
	if ( document.getElementById( 'headline' ) && document.getElementById( 'headline' ).value.length > 255 )
	{
		alert( 'There is a maximum length of 255 characters for headlines. Please shorten it and try again.' );
		bOk = false;
	}
	if ( document.getElementById( 'summary' ) && document.getElementById( 'summary' ).value.length > 3000 )
	{
		alert( 'There is a maximum length of 3000 characters for summaries. Please shorten it and try again.' );
		bOk = false;
	}
	for( x=1; x <= 3; x++ )
	{
		if ( document.getElementById( 'weblink_' + x + '_title' ) && document.getElementById( 'weblink_' + x + '_title' ).value.length > 128 )
		{
			alert( 'Website link titles can only be 128 characters in length' );
			bOk = false;
		}
		if ( document.getElementById( 'weblink_' + x + '_url' ) && document.getElementById( 'weblink_' + x + '_url' ).value.length > 128 )
		{
			alert( 'Website URLs can only be 128 characters in length' );
			bOk = false;
		}
	}
	if ( bOk )
	{
		document.getElementById( 'editForm' ).submit();
	}
}

function saveField(e, fId)
{
	if(!fId)
	{
		el = window.event ? window.event.srcElement : e ? e.target : null;
	}
	else
	{
		el = false;
	}
	if(el || fId)
	{
		if(!fId)
		{
			// id should be save_<associated field id>
			fieldId = el.id.substr(5);
		}
		else
		{
			fieldId = fId;
		}
		dataField = document.getElementById(fieldId);
		if(currentDisabled[dataField.id])
		{
			return false;
		}
		if(dataField)
		{
			if(!fId)
			{
				el.value = 'Saving..';
				el.className = el.className.replace( /dynSave/, 'dynSaveDisabled' );
			}
			currentDisabled[dataField.id] = true;
			addClass( dataField.id, 'disabled' );
			dataField.blur();
			if(dataField.tagName == 'SELECT')
			{
				newContent = dataField.options[dataField.selectedIndex].value;
			}
			else
			{
				newContent = dataField.value;
			}
			createQuery(baseEditUrl + "&type=profile&fieldId="+fieldId+"&newContent="+encodeURIComponent(newContent), receiveFieldSave);
		}
	}
}

function receiveFieldSave()
{
	if(req.readyState == 4)
	{
		if(req.status == 200)
		{
			response = req.responseXML.documentElement;
			fieldId = response.getElementsByTagName('fieldId')[0].firstChild.nodeValue;
			results = response.getElementsByTagName('results')[0].firstChild.nodeValue;
			updateInProgress = false;

				dataField = document.getElementById(fieldId);
				dataField.disabled = false;
				saveButton = document.getElementById('save_'+fieldId);
				if(saveButton)
				{
					saveButton.value = 'Save';
					saveButton.className = saveButton.className.replace( /dynSaveDisabled/, 'dynSave' );
				}
				if(results == "OK")
				{
					newContent = response.getElementsByTagName('newContent')[0].firstChild.nodeValue;
					if(dataField.tagName == 'SELECT')
					{
						for(x=0;x<dataField.options.length;x++)
						{
							if(dataField.options[x].value == newContent)
							{
								dataField.selectedIndex = x;
								currentVals[fieldId] = x;
								break;
							}
						}
					}
					else
					{
						dataField.value = newContent;
						currentVals[fieldId] = dataField.value;
					}
					removeClass( fieldId, 'changed' );
					removeClass( fieldId, 'disabled' );
					if(saveButton)
					{
						if(!inClient || (dataField.tagName != 'INPUT' && dataField.tagName != 'TEXTAREA'))
						{
							saveButton.style.visibility = 'hidden';
						}
					}
				}
				else
				{
					alert( "There was an error saving your changes.\\n\\nError:\\n&quot;+results+&quot;\\n\\nPlease address the error and try again." );
					addClass( dataField.id, 'changed' );
				}
				updateInProgress = false;
				currentDisabled[fieldId] = false;
		}
	}
}

function receiveGroupDetails()
{
	if(req.readyState == 4)
	{
		if(req.status == 200)
		{
			response = req.responseXML.documentElement;
			updateInProgress = false;
			results = response.getElementsByTagName('results')[0].firstChild.nodeValue;
			if(results == "OK")
			{
				groupId = response.getElementsByTagName('groupId')[0].firstChild.nodeValue;
				newGroupLink = response.getElementsByTagName('groupLink')[0].firstChild.nodeValue;
				newGroupName = response.getElementsByTagName('groupName')[0].firstChild.nodeValue;
				newGroupAbbreviation = response.getElementsByTagName('groupAbbreviation')[0].firstChild.nodeValue;
				newGroupAvatar = response.getElementsByTagName('groupAvatar')[0].firstChild.nodeValue;
				
				document.getElementById('primaryGroupAvatarImage').src = newGroupAvatar;
				document.getElementById('groupLink').innerHTML = '<a href="'+newGroupLink+'">View '+newGroupName+'\'s profile</a>';
				
				groupList = document.getElementById('primaryGroup');
				removeClass( 'primaryGroup', 'disabled' );
				if(groupList.selectedIndex == currentVals['primaryGroup'] ) 
				{
					removeClass( 'primaryGroup', 'changed' );
				}
				else
				{
					addClass( 'primaryGroup', 'changed' );
				}
			}
			else
			{
				alert( "There was an error with your group selection.\\n\\nError:\\n&quot;+results+&quot;\\n\\nPlease address the error and try again." );
			}
			currentDisabled['primaryGroup'] = false;
			groupList.focus();
		}
	}
}

function locationInteract(toggle)
{
	if(toggle == 'disable')
	{
		currentDisabled['country'] = true;
		currentDisabled['state'] = true;
		currentDisabled['city'] = true;
		document.getElementById('country').blur();
		document.getElementById('state').blur();
		document.getElementById('city').blur();
	}
	else if(toggle == 'enable')
	{
		currentDisabled['country'] = false;
		currentDisabled['state'] = false;
		currentDisabled['city'] = false;
	}
}
	
function receiveLocations()
{
	if(req.readyState == 4)
	{
		updateInProgress = false;
		locationInteract('enable');

		if(req.status == 200)
		{
			data = getResponseJson(req);
			if(!data || data.ok != true)
			{
				return;
			}
			countryList = document.getElementById('country');
			stateList = document.getElementById('state');
			cityList = document.getElementById('city');
			document.getElementById('stateContainer').style.display = '';
			document.getElementById('cityContainer').style.display = '';

			if(data.changeType == 'country')
			{
				populateStateList(stateList, data.states);
				populateCityList(cityList, data.cities);

				if(pendingInitialState)
				{
					selectOptionByValue(stateList, pendingInitialState);
				}

				if(pendingInitialState && stateList.selectedIndex > 0)
				{
					locationInteract('disable');
					requestLocationUpdate(countryList.options[countryList.selectedIndex].value, stateList.options[stateList.selectedIndex].value);
					return;
				}

				if(pendingInitialCity)
				{
					selectOptionByValue(cityList, pendingInitialCity);
				}
			}
			else if(data.changeType == 'state')
			{
				populateCityList(cityList, data.cities);

				if(pendingInitialCity)
				{
					selectOptionByValue(cityList, pendingInitialCity);
				}
			}

			if(initializingLocation)
			{
				currentVals['country'] = countryList.selectedIndex;
				currentVals['state'] = stateList.selectedIndex;
				currentVals['city'] = cityList.selectedIndex;
				initializingLocation = false;
				pendingInitialState = '';
				pendingInitialCity = '';
			}
		}
	}
}
					
function clearList(listEl)
{
	while(listEl.firstChild != undefined)
	{
		listEl.removeChild(listEl.firstChild);
	}
}

function ensureDefaultOption(listEl, label)
{
	if(listEl.options.length == 0)
	{
		thisOpt = document.createElement('option');
		thisOpt.appendChild(document.createTextNode(label));
		thisOpt.setAttribute('value', '');
		listEl.appendChild(thisOpt);
	}
}

function populateStateList(listEl, states)
{
	clearList(listEl);
	ensureDefaultOption(listEl, '(Do not display)');
	if(!states)
	{
		return;
	}
	for(x=0;x<states.length;x++)
	{
		thisOpt = document.createElement('option');
		thisOpt.appendChild(document.createTextNode(states[x].name));
		thisOpt.setAttribute('value', states[x].code);
		listEl.appendChild(thisOpt);
	}
}

function populateCityList(listEl, cities)
{
	clearList(listEl);
	ensureDefaultOption(listEl, '(Do not display)');
	if(!cities)
	{
		return;
	}
	for(x=0;x<cities.length;x++)
	{
		thisOpt = document.createElement('option');
		thisOpt.appendChild(document.createTextNode(cities[x].name));
		thisOpt.setAttribute('value', cities[x].name);
		listEl.appendChild(thisOpt);
	}
}

function selectOptionByValue(listEl, value)
{
	for(x=0;x<listEl.options.length;x++)
	{
		if(listEl.options[x].value == value)
		{
			listEl.selectedIndex = x;
			return true;
		}
	}
	return false;
}

function getResponseJson(req)
{
	if(!req.responseText)
	{
		return null;
	}
	try
	{
		return JSON.parse(req.responseText);
	}
	catch(err)
	{
		return null;
	}
}

function getHiddenValue(id)
{
	el = document.getElementById(id);
	return el ? el.value : '';
}

function requestLocationUpdate(country, state)
{
	pushUrl = baseEditUrl + "&type=locationUpdate&country=" + encodeURIComponent(country);
	if(state)
	{
		pushUrl += "&state=" + encodeURIComponent(state);
	}
	createQuery(pushUrl, receiveLocations);
}

function initLocationSelections()
{
	countryList = document.getElementById('country');
	stateList = document.getElementById('state');
	cityList = document.getElementById('city');

	if(!countryList || !stateList || !cityList)
	{
		return;
	}

	ensureDefaultOption(stateList, '(Do not display)');
	ensureDefaultOption(cityList, '(Do not display)');

	pendingInitialState = getHiddenValue('current_state');
	pendingInitialCity = getHiddenValue('current_city');
	initialCountry = getHiddenValue('current_country');
	if(!initialCountry && countryList.options.length > 0)
	{
		initialCountry = countryList.options[countryList.selectedIndex].value;
	}

	if(initialCountry)
	{
		document.getElementById('stateContainer').style.display = '';
		document.getElementById('cityContainer').style.display = '';
		initializingLocation = true;
		locationInteract('disable');
		requestLocationUpdate(initialCountry, '');
	}
	else
	{
		document.getElementById('stateContainer').style.display = 'none';
		document.getElementById('cityContainer').style.display = 'none';
	}
}
			
function checkAllowInput(e)
{
	el = window.event ? window.event.srcElement : e ? e.target : null;
	if(el)
	{
		if(currentDisabled[el.id])
		{
			el.blur();
		}
	}
}	

function updateLocation(e)
{
	el = window.event ? window.event.srcElement : e ? e.target : null;
	if(el)
	{
		eCountry = document.getElementById('country');
		eCountryC = (eCountry.selectedIndex != currentVals['country']) ? true : false;
		eState = document.getElementById('state');
		eStateC = (eState.selectedIndex != currentVals['state']) ? true : false;
		eCity = document.getElementById('city');
		eCityC = (eCity.selectedIndex != currentVals['city']) ? true : false;

		cVal = el.selectedIndex;
		if(el.id == 'country')
		{
			initializingLocation = false;
			pendingInitialState = '';
			pendingInitialCity = '';

			var selectedCountry = eCountry.options[eCountry.selectedIndex].value;

			// change of country field fired this event
			if(eCountryC)
			{
				// country has changed from original, set city and state to nothin
				eState.selectedIndex = 0;
				eCity.selectedIndex = 0;
				// set styles to changed
				addClass( 'country', 'changed' );
				addClass( 'state', 'changed' );
				addClass( 'city', 'changed' );
			}
			else
			{
				// country just got changed back to its original
				removeClass( 'country', 'changed' );
			}

			if(selectedCountry == '')
			{
				// "(Do not display)" selected - hide state/city, clear their lists
				document.getElementById('stateContainer').style.display = 'none';
				document.getElementById('cityContainer').style.display = 'none';
				clearList(eState);
				ensureDefaultOption(eState, '(Do not display)');
				clearList(eCity);
				ensureDefaultOption(eCity, '(Do not display)');
			}
			else
			{
				// Real country selected - show containers and fetch states/cities
				document.getElementById('stateContainer').style.display = '';
				document.getElementById('cityContainer').style.display = '';
				locationInteract('disable');
				requestLocationUpdate(selectedCountry, '');
			}
		}
		else if(el.id == 'state')
		{
			initializingLocation = false;
			pendingInitialState = '';
			pendingInitialCity = '';
			// change of state field fired this event
			if(eCountryC || eStateC)
			{
				// country or state are changed, so city gets set to nothin
				eCity.selectedIndex = 0;
				addClass( 'state', 'changed' );
				addClass( 'city', 'changed' );
			}
			else
			{
				// state is returning to its original value (dependent on country also being its original value)
				removeClass( 'state', 'changed' );
			}
			if(eState.selectedIndex == 0)
			{
				clearList(eCity);
				ensureDefaultOption(eCity, '(Do not display)');
			}
			else
			{
				// go get our cities
				locationInteract('disable');
				requestLocationUpdate(eCountry.options[eCountry.selectedIndex].value, eState.options[eState.selectedIndex].value);
			}
		}
		else // id must be 'city'
		{
			if(eCountryC || eStateC || eCityC)
			{
				addClass( 'city', 'changed' );
			}
			else
			{
				removeClass( 'city', 'changed' );
			}
		}

	}
}
function checkField(e)
{
	el = window.event ? window.event.srcElement : e ? e.target : null;
	if(el)
	{
		if(el.tagName == 'SELECT')
		{
			cVal = el.selectedIndex;
		}
		else
		{
			cVal = el.value;
		}
		changed = false;
		if(el.id.indexOf('weblink_') != -1)
		{
			thisWLink = el.id.substr(8,1);
			wtitle = document.getElementById('weblink_'+thisWLink+'_title');
			wurl = document.getElementById('weblink_'+thisWLink+'_url');
			if(wtitle.value != currentVals['weblink_'+thisWLink+'_title'] || wurl.value != currentVals['weblink_'+thisWLink+'_url'])
			{
				changed = true;
			}
			saveButton = document.getElementById('save_weblink_'+thisWLink);
		}
		else
		{
			if(cVal != currentVals[el.id])
			{
				changed = true;
			}
			saveButton = document.getElementById('save_'+el.id);
		}
		if(changed)
		{
			// content has changed, show individual save button if there is one
			addClass( el.id, 'changed' );
			if(saveButton)
			{
				saveButton.style.visibility = 'visible';
			}
		}
		else
		{
			// content has not changed, hide save button if there is one
			removeClass( el.id, 'changed' );
			if(!inClient && saveButton)
			{
				saveButton.style.visibility = 'hidden';
			}
		}
	}
}

function addWeblink()
{
	elLink2 = document.getElementById('weblink_2_title_block');
	elLink3 = document.getElementById('weblink_3_title_block');
	if(elLink2.style.display == 'none')
	{
		elLink2.style.display = 'block';
		document.getElementById('weblink_2_url_block').style.display = 'block';
	}
	else if(elLink3.style.display == 'none')
	{
		elLink3.style.display = 'block';
		document.getElementById('weblink_3_url_block').style.display = 'block';
		document.getElementById('addWebsite').style.display = 'none';
	}
}

function removeClass( elID, cName )
{
	el = document.getElementById( elID );
	el.className = el.className.replace( cName, '' );
	if ( el.className == ' ' )
	{
		el.className = '';
	}
}

function addClass( elID, cName )
{
	el = document.getElementById( elID );
	tmpClass = ' ' + el.className + ' ';
	if ( tmpClass.indexOf( cName ) != -1 )
	{
		return; // already has specified class
	}
	if ( el.className == '' )
	{
		el.className = cName;
	}
	else
	{
		el.className += ' ' + cName;
	}
}


addEvent(window, "load", setupEditors, false);
