<?php

namespace Maxima\JudgesChat;

use Bitrix\Main\Entity\DataManager;

class MessageTable extends DataManager
{
	public static function getTableName()
	{
		return 'm_maxima_protocol_chat_message';
	}

	public static function getMap()
	{
		return [
			'ID' => [
				'data_type' => 'integer',
				'primary' => true,
				'autocomplete' => true,
			],
			'PROTOCOL_ID' => [
				'data_type' => 'integer',
				'required' => true,
			],
			'REQUEST_ID' => [
				'data_type' => 'integer',
				'required' => true,
			],
			'AUTHOR_ID' => [
				'data_type' => 'integer',
				'required' => true,
			],
			'MESSAGE' => [
				'data_type' => 'text',
				'required' => true,
			],
			'DATE_CREATE' => [
				'data_type' => 'datetime',
				'required' => true,
			],
		];
	}
}
