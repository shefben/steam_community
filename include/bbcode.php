<?php
function parseBBCode($text) {
	// Escape HTML first for XSS prevention
	$text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

	// BBCode replacements
	$search = array(
		'/\[b\](.*?)\[\/b\]/si',
		'/\[i\](.*?)\[\/i\]/si',
		'/\[u\](.*?)\[\/u\]/si',
		'/\[h1\](.*?)\[\/h1\]/si',
		'/\[url=(.*?)\](.*?)\[\/url\]/si',
		'/\[url\](.*?)\[\/url\]/si',
		'/\[img\](.*?)\[\/img\]/si',
		'/\[quote\](.*?)\[\/quote\]/si',
		'/\[code\](.*?)\[\/code\]/si',
		'/\[list\](.*?)\[\/list\]/si',
		'/\[\*\](.*?)(?=\[\*\]|\[\/list\]|$)/si',
	);

	$replace = array(
		'<b>$1</b>',
		'<i>$1</i>',
		'<u>$1</u>',
		'<h3>$1</h3>',
		'<a href="$1" class="linkStandard" target="_blank">$2</a>',
		'<a href="$1" class="linkStandard" target="_blank">$1</a>',
		'<img src="$1" alt="" style="max-width:100%;" />',
		'<blockquote class="bbcodeQuote">$1</blockquote>',
		'<pre class="bbcodeCode">$1</pre>',
		'<ul>$1</ul>',
		'<li>$1</li>',
	);

	$text = preg_replace($search, $replace, $text);

	// Convert newlines to <br>
	$text = nl2br($text);

	return $text;
}
?>
