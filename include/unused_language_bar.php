<div id="language_select" style="width: 100%; height: 55px; background-color: rgb(194, 100, 19); vertical-align: middle;" name="language_select">
	<table width="100%" cellspacing="0" cellpadding="0">
	<tbody>
		<tr height="55">
			<td width="119">
				<img align="left" src="<?php echo $BasePath; ?>/public/images//skin_1/worldMap.gif"/>
			</td>
			<td width="20"/>
			<td align="left">
				<form style="" action="">
				<span style="font-family: Verdana; color: rgb(34, 34, 34); font-size: 10px;">Select your preferred language.</span>
				<br/>
				<select class="language_select" onchange="submit();" name="language">
				<option value="" selected="1">- choose language -</option>
<?php
foreach ($Languages as $langCode => $language)
{
	echo("				<option value=\"{$langCode}\">{$language['name']}</option>");
}
?>
				</select>
				</form>
			</td>
		</tr>
	</tbody>
	</table>
</div>