<?php
require_once(dirname(__DIR__) . '/include/global.php');

$PageVariables = array();
$PageVariables['PageTitle'] = "What is VAC?";
$TemplateName = "what_is_vac.html.twig";

echo $twig->render($TemplateName, $PageVariables);
?>