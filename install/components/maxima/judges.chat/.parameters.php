<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
	die();
}

$arComponentParameters = [
	'PROTOCOL_ID' => [
		'NAME' => GetMessage('MAXIMA_JUDGES_CHAT_PARAM_PROTOCOL_ID'),
		'TYPE' => 'STRING',
		'DEFAULT' => '',
	],
	'REQUEST_ID' => [
		'NAME' => GetMessage('MAXIMA_JUDGES_CHAT_PARAM_REQUEST_ID'),
		'TYPE' => 'STRING',
		'DEFAULT' => '',
	],
	'JUDGE_ID' => [
		'NAME' => GetMessage('MAXIMA_JUDGES_CHAT_PARAM_JUDGE_ID'),
		'TYPE' => 'STRING',
		'DEFAULT' => '0',
	],
];
