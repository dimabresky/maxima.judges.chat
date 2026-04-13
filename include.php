<?php
defined('B_PROLOG_INCLUDED') || die();

use Bitrix\Main\Loader;

Loader::registerAutoLoadClasses('maxima.judges.chat', [
	'Maxima\JudgesChat\MessageTable' => 'lib/MessageTable.php',
	'Maxima\JudgesChat\JudgeChatHelper' => 'lib/JudgeChatHelper.php',
]);
