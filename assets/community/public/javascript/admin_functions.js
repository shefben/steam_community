// ===== Admin Panel JavaScript (Prototype.js) =====

// Notification system
function adminShowNotification(message, type) {
	var notif = $('adminNotification');
	if (!notif) return;

	notif.className = '';
	notif.addClassName('notif' + (type.charAt(0).toUpperCase() + type.slice(1)));
	notif.innerHTML = message;
	notif.show();

	// Auto-hide after 5 seconds
	setTimeout(function() {
		new Effect.Fade(notif, { duration: 0.5 });
	}, 5000);
}

// Confirmation modal
function adminConfirm(message, onConfirm) {
	var modal = $('adminModal');
	if (!modal) {
		// Create modal HTML
		var modalHtml = '<div id="adminModal">' +
			'<div id="adminModalContent">' +
			'<h3>Confirm Action</h3>' +
			'<p id="adminModalMessage"></p>' +
			'<div id="adminModalButtons">' +
			'<a href="#" class="adminBtn btnGreen" id="adminModalConfirm">Confirm</a> ' +
			'<a href="#" class="adminBtn" id="adminModalCancel">Cancel</a>' +
			'</div></div></div>';
		document.body.insert(modalHtml);
		modal = $('adminModal');
	}

	$('adminModalMessage').innerHTML = message;
	modal.show();

	$('adminModalConfirm').onclick = function(e) {
		e.preventDefault();
		modal.hide();
		if (onConfirm) onConfirm();
	};

	$('adminModalCancel').onclick = function(e) {
		e.preventDefault();
		modal.hide();
	};
}

// AJAX user search
function adminSearchUsers(query) {
	if (query.length < 2) return;

	new Ajax.Request((typeof BASE_PATH !== 'undefined' ? BASE_PATH : '') + '/actions/AdminSearchUsers', {
		method: 'get',
		parameters: { q: query },
		onSuccess: function(response) {
			var data = response.responseJSON;
			if (data && $('adminSearchResults')) {
				var html = '';
				if (data.users && data.users.length > 0) {
					data.users.each(function(user) {
						html += '<tr>';
						html += '<td>' + user.UniqueID + '</td>';
						html += '<td><a href="' + (typeof BASE_PATH !== 'undefined' ? BASE_PATH : '') + '/admin/user_edit?id=' + user.UniqueID + '">' + (user.nickname || user.UniqueUserName) + '</a></td>';
						html += '<td>' + (user.UniqueUserName || '') + '</td>';
						html += '<td>' + (user.Email || '') + '</td>';
						html += '<td>' + (user.IsBanned == 1 ? '<span class="adminBadge badgeRed">Banned</span>' : '<span class="adminBadge badgeGreen">Active</span>') + '</td>';
						html += '<td><a href="' + (typeof BASE_PATH !== 'undefined' ? BASE_PATH : '') + '/admin/user_edit?id=' + user.UniqueID + '" class="adminBtn btnSmall">Edit</a></td>';
						html += '</tr>';
					});
				} else {
					html = '<tr><td colspan="6" style="text-align:center;color:#888;">No users found.</td></tr>';
				}
				$('adminSearchResults').innerHTML = html;
			}
		},
		onFailure: function() {
			adminShowNotification('Search request failed.', 'error');
		}
	});
}

// AJAX group search
function adminSearchGroups(query) {
	if (query.length < 2) return;

	new Ajax.Request((typeof BASE_PATH !== 'undefined' ? BASE_PATH : '') + '/actions/AdminSearchGroups', {
		method: 'get',
		parameters: { q: query },
		onSuccess: function(response) {
			var data = response.responseJSON;
			if (data && $('adminGroupSearchResults')) {
				var html = '';
				if (data.groups && data.groups.length > 0) {
					data.groups.each(function(group) {
						html += '<tr>';
						html += '<td>' + group.UniqueID + '</td>';
						html += '<td><a href="' + (typeof BASE_PATH !== 'undefined' ? BASE_PATH : '') + '/admin/group_edit?id=' + group.UniqueID + '">' + group.name + '</a></td>';
						html += '<td>' + (group.url || '') + '</td>';
						html += '<td>' + (group.member_count || 0) + '</td>';
						html += '<td><a href="' + (typeof BASE_PATH !== 'undefined' ? BASE_PATH : '') + '/admin/group_edit?id=' + group.UniqueID + '" class="adminBtn btnSmall">Edit</a></td>';
						html += '</tr>';
					});
				} else {
					html = '<tr><td colspan="5" style="text-align:center;color:#888;">No groups found.</td></tr>';
				}
				$('adminGroupSearchResults').innerHTML = html;
			}
		},
		onFailure: function() {
			adminShowNotification('Group search failed.', 'error');
		}
	});
}

// Ban/unban user
function adminBanUser(userID, action) {
	var message = action == 'ban' ? 'Are you sure you want to ban this user?' : 'Are you sure you want to unban this user?';

	adminConfirm(message, function() {
		new Ajax.Request((typeof BASE_PATH !== 'undefined' ? BASE_PATH : '') + '/actions/AdminBanUser', {
			method: 'post',
			parameters: { user_id: userID, action: action },
			onSuccess: function(response) {
				var data = response.responseJSON;
				if (data && data.success) {
					adminShowNotification(data.message || 'Action completed.', 'success');
					// Reload after short delay
					setTimeout(function() { window.location.reload(); }, 1000);
				} else {
					adminShowNotification(data.message || 'Action failed.', 'error');
				}
			},
			onFailure: function() {
				adminShowNotification('Request failed.', 'error');
			}
		});
	});
}

// Delete comment
function adminDeleteComment(commentID, commentType) {
	adminConfirm('Are you sure you want to delete this comment?', function() {
		new Ajax.Request((typeof BASE_PATH !== 'undefined' ? BASE_PATH : '') + '/actions/AdminDeleteComment', {
			method: 'post',
			parameters: { comment_id: commentID, type: commentType || 'profile' },
			onSuccess: function(response) {
				var data = response.responseJSON;
				if (data && data.success) {
					adminShowNotification('Comment deleted.', 'success');
					// Remove row from table
					var row = $('comment_' + commentID);
					if (row) row.remove();
				} else {
					adminShowNotification(data.message || 'Failed to delete comment.', 'error');
				}
			},
			onFailure: function() {
				adminShowNotification('Request failed.', 'error');
			}
		});
	});
}

// Delete content (announcement/event)
function adminDeleteContent(contentID, contentType) {
	adminConfirm('Are you sure you want to delete this ' + contentType + '?', function() {
		new Ajax.Request((typeof BASE_PATH !== 'undefined' ? BASE_PATH : '') + '/actions/AdminDeleteContent', {
			method: 'post',
			parameters: { content_id: contentID, type: contentType },
			onSuccess: function(response) {
				var data = response.responseJSON;
				if (data && data.success) {
					adminShowNotification(contentType.charAt(0).toUpperCase() + contentType.slice(1) + ' deleted.', 'success');
					var row = $('content_' + contentID);
					if (row) row.remove();
				} else {
					adminShowNotification(data.message || 'Failed to delete content.', 'error');
				}
			},
			onFailure: function() {
				adminShowNotification('Request failed.', 'error');
			}
		});
	});
}

// Bulk user action
function adminBulkAction(action) {
	var checkboxes = $$('.adminUserCheckbox:checked');
	if (checkboxes.length == 0) {
		adminShowNotification('No users selected.', 'error');
		return;
	}

	var userIDs = checkboxes.map(function(cb) { return cb.value; });

	adminConfirm('Are you sure you want to ' + action + ' ' + userIDs.length + ' user(s)?', function() {
		new Ajax.Request((typeof BASE_PATH !== 'undefined' ? BASE_PATH : '') + '/actions/AdminBulkAction', {
			method: 'post',
			parameters: { user_ids: userIDs.join(','), action: action },
			onSuccess: function(response) {
				var data = response.responseJSON;
				if (data && data.success) {
					adminShowNotification(data.message || 'Bulk action completed.', 'success');
					setTimeout(function() { window.location.reload(); }, 1000);
				} else {
					adminShowNotification(data.message || 'Bulk action failed.', 'error');
				}
			},
			onFailure: function() {
				adminShowNotification('Request failed.', 'error');
			}
		});
	});
}

// Update setting via AJAX
function adminUpdateSetting(key, value) {
	new Ajax.Request((typeof BASE_PATH !== 'undefined' ? BASE_PATH : '') + '/actions/AdminUpdateSetting', {
		method: 'post',
		parameters: { key: key, value: value },
		onSuccess: function(response) {
			var data = response.responseJSON;
			if (data && data.success) {
				adminShowNotification('Setting updated.', 'success');
			} else {
				adminShowNotification(data.message || 'Failed to update setting.', 'error');
			}
		},
		onFailure: function() {
			adminShowNotification('Request failed.', 'error');
		}
	});
}

// Switch theme
function adminSwitchTheme(themeDir) {
	adminConfirm('Switch active theme to "' + themeDir + '"?', function() {
		new Ajax.Request((typeof BASE_PATH !== 'undefined' ? BASE_PATH : '') + '/actions/AdminSwitchTheme', {
			method: 'post',
			parameters: { directory: themeDir },
			onSuccess: function(response) {
				var data = response.responseJSON;
				if (data && data.success) {
					adminShowNotification('Theme switched successfully.', 'success');
					setTimeout(function() { window.location.reload(); }, 1500);
				} else {
					adminShowNotification(data.message || 'Failed to switch theme.', 'error');
				}
			},
			onFailure: function() {
				adminShowNotification('Request failed.', 'error');
			}
		});
	});
}

// Admin role change
function adminChangeRole(userID, newRole) {
	new Ajax.Request((typeof BASE_PATH !== 'undefined' ? BASE_PATH : '') + '/actions/AdminRole', {
		method: 'post',
		parameters: { user_id: userID, role: newRole },
		onSuccess: function(response) {
			var data = response.responseJSON;
			if (data && data.success) {
				adminShowNotification('Role updated.', 'success');
				setTimeout(function() { window.location.reload(); }, 1000);
			} else {
				adminShowNotification(data.message || 'Failed to update role.', 'error');
			}
		},
		onFailure: function() {
			adminShowNotification('Request failed.', 'error');
		}
	});
}

// Select all checkboxes
function adminSelectAll(checkbox) {
	var checkboxes = $$('.adminUserCheckbox');
	checkboxes.each(function(cb) {
		cb.checked = checkbox.checked;
	});
	adminUpdateBulkCount();
}

// Update bulk selection count
function adminUpdateBulkCount() {
	var count = $$('.adminUserCheckbox:checked').length;
	var el = $('adminBulkCount');
	if (el) {
		el.innerHTML = count + ' selected';
	}
}

// Search debounce
var adminSearchTimeout = null;
function adminSearchDebounce(callback, query, delay) {
	if (adminSearchTimeout) clearTimeout(adminSearchTimeout);
	adminSearchTimeout = setTimeout(function() {
		callback(query);
	}, delay || 300);
}
