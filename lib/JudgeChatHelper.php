<?php

namespace Maxima\JudgesChat;

use CIBlockElement;
use CUser;
use Maxima\Models\SPJudesRelationsTable;

class JudgeChatHelper
{
	public const MAX_MESSAGE_LENGTH = 2000;

	public static function formatUserFio(int $userId): string
	{
		$res = CUser::GetByID($userId);
		if (!$res) {
			return '';
		}
		$user = $res->Fetch();
		if (!$user) {
			return '';
		}
		$parts = array_filter([
			trim((string) $user['LAST_NAME']),
			trim((string) $user['NAME']),
			trim((string) $user['SECOND_NAME']),
		]);
		$fio = implode(' ', $parts);
		if ($fio === '') {
			return (string) ($user['LOGIN'] ?? '');
		}
		return $fio;
	}

	public static function getJudgePosition(int $protocolId, int $userId): string
	{
		$row = SPJudesRelationsTable::getList([
			'filter' => [
				'=SP_ID' => $protocolId,
				'=JUDGE_ID' => $userId,
			],
			'select' => ['POSITION'],
			'limit' => 1,
		])->fetch();

		return $row ? (string) $row['POSITION'] : '';
	}

	public static function isJudgeOfProtocol(int $protocolId, int $userId): bool
	{
		$row = SPJudesRelationsTable::getList([
			'filter' => [
				'=SP_ID' => $protocolId,
				'=JUDGE_ID' => $userId,
			],
			'select' => ['ID'],
			'limit' => 1,
		])->fetch();

		return (bool) $row;
	}

	/** Заявка спортсмена (элемент инфоблока) привязана к данному стартовому протоколу (свойство PROTOCOL_ID). */
	public static function isRequestForProtocol(int $protocolId, int $requestId): bool
	{
		if ($protocolId <= 0 || $requestId <= 0) {
			return false;
		}

		$dbRes = CIBlockElement::GetByID($requestId);
		if (!$dbRes) {
			return false;
		}
		$el = $dbRes->GetNextElement();
		if (!$el) {
			return false;
		}
		$props = $el->GetProperties();
		$raw = $props['PROTOCOL_ID']['VALUE'] ?? null;
		if (is_array($raw)) {
			$raw = reset($raw);
		}
		$pid = (int) $raw;

		return $pid === $protocolId;
	}

	public static function sanitizeMessage(string $text): string
	{
		$text = trim(strip_tags($text));
		if (mb_strlen($text) > self::MAX_MESSAGE_LENGTH) {
			$text = mb_substr($text, 0, self::MAX_MESSAGE_LENGTH);
		}
		return $text;
	}
}
