<?php
require_once(dirname(__DIR__) . '/include/global.php');

$PageVariables = array();
$PageVariables['PageTitle'] = "What is a Game Ban?";
$TemplateName = "what_is_gameban.html.twig";

echo $twig->render($TemplateName, $PageVariables);
?>