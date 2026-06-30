// Group Events Calendar AJAX functions
// Uses Prototype.js Ajax.Request

function calChangeMonth(calId, month, year) {
	new Ajax.Request(getEventURL, {
		method: 'get',
		parameters: {
			type: 'month',
			gid: groupID,
			month: month,
			year: year
		},
		onSuccess: function(transport) {
			try {
				var data = transport.responseText.evalJSON();
				if (data.success) {
					updateCalendarDisplay(data);
					updateEventListing(data.events);
					calCurrentFocus.month = data.month;
					calCurrentFocus.year = data.year;
				}
			} catch(e) {
				// JSON parse error
			}
		}
	});
}

function getDayEvents(dateStr) {
	new Ajax.Request(getEventURL, {
		method: 'get',
		parameters: {
			type: 'day',
			gid: groupID,
			date: dateStr
		},
		onSuccess: function(transport) {
			try {
				var data = transport.responseText.evalJSON();
				if (data.success) {
					updateEventListing(data.events);
					// Update summary text
					var summary = $('eventCountSummary');
					if (summary) {
						if (data.events.length == 0) {
							summary.innerHTML = 'No events on ' + data.dateDisplay + '.';
						} else if (data.events.length == 1) {
							summary.innerHTML = '1 event on ' + data.dateDisplay + '.';
						} else {
							summary.innerHTML = data.events.length + ' events on ' + data.dateDisplay + '.';
						}
					}
				}
			} catch(e) {
				// JSON parse error
			}
		}
	});
}

function updateCalendarDisplay(data) {
	// Update month name
	var monthNameEl = $('calMonthName');
	if (monthNameEl) {
		monthNameEl.innerHTML = data.monthName + ' ' + data.year;
	}

	// Rebuild calendar table
	var table = $('calendarTable');
	if (!table) return;

	// Remove all rows except the header
	var rows = table.getElementsByTagName('tr');
	while (rows.length > 1) {
		table.deleteRow(rows.length - 1);
	}

	// Build new day cells
	var days = data.days;
	var row = null;
	for (var i = 0; i < days.length; i++) {
		if (i % 7 == 0) {
			row = table.insertRow(-1);
			row.className = 'days';
		}
		var cell = row.insertCell(-1);
		cell.className = days[i].cssClass;

		if (days[i].date && days[i].date != '') {
			var link = document.createElement('a');
			link.href = 'javascript:void(0)';
			link.onclick = (function(d) {
				return function() { getDayEvents(d); };
			})(days[i].date);
			link.innerHTML = days[i].day;
			cell.appendChild(link);
		} else {
			cell.innerHTML = days[i].day;
		}
	}

	// Update month nav arrows
	var monthRow = $('monthRow');
	if (monthRow) {
		var links = monthRow.getElementsByTagName('a');
		if (links.length >= 2) {
			links[0].onclick = function() { calChangeMonth('cal', data.prevMonth, data.prevYear); };
			links[1].onclick = function() { calChangeMonth('cal', data.nextMonth, data.nextYear); };
		}
	}

	// Update event count summary
	var summary = $('eventCountSummary');
	if (summary) {
		if (data.eventCount == 0) {
			summary.innerHTML = 'There are no events scheduled for ' + data.monthName + ' ' + data.year + '.';
		} else if (data.eventCount == 1) {
			summary.innerHTML = 'There is 1 event scheduled for ' + data.monthName + ' ' + data.year + '.';
		} else {
			summary.innerHTML = 'There are ' + data.eventCount + ' events scheduled for ' + data.monthName + ' ' + data.year + '.';
		}
	}
}

function updateEventListing(events) {
	var listing = $('eventListing');
	if (!listing) return;

	listing.innerHTML = '';

	if (events.length == 0) {
		var div = document.createElement('div');
		div.className = 'noEventsMessage';
		div.innerHTML = 'No events found.';
		listing.appendChild(div);
		return;
	}

	for (var i = 0; i < events.length; i++) {
		var ev = events[i];

		var block = document.createElement('div');
		block.className = 'eventBlock';

		var leftBlock = document.createElement('div');
		leftBlock.className = 'eventLeftBlock';
		leftBlock.innerHTML = '&nbsp;';
		block.appendChild(leftBlock);

		var iconBlock = document.createElement('div');
		iconBlock.className = 'eventBlockIcon';
		iconBlock.innerHTML = '<img src="' + (typeof BASE_PATH !== 'undefined' ? BASE_PATH : '') + '/public/images/skin_1/eventIcon_' + ev.eventType + '.jpg" width="32" height="32" border="0" />';
		block.appendChild(iconBlock);

		var p = document.createElement('p');
		p.innerHTML = '<a class="linkTitle" href="' + (typeof BASE_PATH !== 'undefined' ? BASE_PATH : '') + '/groups/' + groupUrl + '/events">' + ev.eventName.escapeHTML() + '</a><br />' +
			'<span class="eventSmallText">' + ev.dateText.escapeHTML() + '</span>';
		block.appendChild(p);

		listing.appendChild(block);
	}
}
