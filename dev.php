<?php
require_once(__DIR__ . '/include/global.php');

$PageVariables = array();
$PageVariables['total_ingame'] = number_format(0);
$PageVariables['total_online'] = number_format(1);
$TemplateName = "profile_home.html.twig";


echo $twig->render($TemplateName, $PageVariables);
?>