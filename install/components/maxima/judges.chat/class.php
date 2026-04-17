<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
	die();
}

use Bitrix\Main\Component\ParameterSigner;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Engine\ActionFilter;
use Bitrix\Main\Loader;
use Bitrix\Main\Security\Sign\BadSignatureException;
use Bitrix\Main\Type\DateTime;
use Maxima\JudgesChat\JudgeChatHelper;
use Maxima\JudgesChat\MessageTable;

class JudgesChatComponent extends CBitrixComponent implements Controllerable
{
	public function onPrepareComponentParams($arParams)
	{
		$arParams['PROTOCOL_ID'] = (int) ($arParams['PROTOCOL_ID'] ?? 0);
		$arParams['REQUEST_ID'] = (int) ($arParams['REQUEST_ID'] ?? 0);
		$arParams['JUDGE_ID'] = (int) ($arParams['JUDGE_ID'] ?? 0);

		return $arParams;
	}

	public function listKeysSignedParameters()
	{
		return ['PROTOCOL_ID', 'REQUEST_ID'];
	}

	public function configureActions()
	{
		$postOnly = [
			new ActionFilter\Authentication(),
			new ActionFilter\HttpMethod([ActionFilter\HttpMethod::METHOD_POST]),
			new ActionFilter\Csrf(),
		];

		return [
			'getMessages' => [
				'prefilters' => $postOnly,
			],
			'sendMessage' => [
				'prefilters' => $postOnly,
			],
		];
	}

	public function executeComponent()
	{
		if (!Loader::includeModule('maxima.judges.chat')) {
			return;
		}

		global $USER;
		if (!$USER->IsAuthorized()) {
			return;
		}

		$protocolId = $this->arParams['PROTOCOL_ID'];
		$requestId = $this->arParams['REQUEST_ID'];
		if ($protocolId <= 0 || $requestId <= 0) {
			return;
		}

		$currentUserId = (int) $USER->GetID();
		if (!JudgeChatHelper::isJudgeOfProtocol($protocolId, $currentUserId)) {
			return;
		}

		if (!JudgeChatHelper::isRequestForProtocol($protocolId, $requestId)) {
			return;
		}

		$this->arResult['PROTOCOL_ID'] = $protocolId;
		$this->arResult['REQUEST_ID'] = $requestId;
		$this->arResult['CURRENT_USER_ID'] = $currentUserId;
		$this->arResult['CHAT_UID'] = 'mjc' . str_replace('.', '', uniqid('', true));

		$this->includeComponentTemplate();
	}

	/** @return array<string, mixed> */
	private function getSignedActionParams(): array
	{
		$request = \Bitrix\Main\Context::getCurrent()->getRequest();
		$signed = $request->getPost('signedParameters');
		if ($signed === null || $signed === '') {
			$signed = $request->get('signedParameters');
		}
		if (!is_string($signed) || $signed === '') {
			return [];
		}
		try {
			return ParameterSigner::unsignParameters($this->getName(), $signed);
		} catch (BadSignatureException $e) {
			return [];
		}
	}

	public function getMessagesAction($history = false, $lastId = 0)
	{
		if (!Loader::includeModule('maxima.judges.chat')) {
			return ['success' => false, 'error' => 'module'];
		}

		global $USER;
		$params = $this->getSignedActionParams();
		$protocolId = (int) ($params['PROTOCOL_ID'] ?? 0);
		$requestId = (int) ($params['REQUEST_ID'] ?? 0);
		$userId = (int) $USER->GetID();

		if ($protocolId <= 0 || $requestId <= 0 || !$USER->IsAuthorized()) {
			return ['success' => false, 'error' => 'protocol'];
		}

		if (!JudgeChatHelper::isJudgeOfProtocol($protocolId, $userId)) {
			return ['success' => false, 'error' => 'access'];
		}

		if (!JudgeChatHelper::isRequestForProtocol($protocolId, $requestId)) {
			return ['success' => false, 'error' => 'access'];
		}

		$isHistory = ($history === true || $history === 'Y' || $history === 'y' || $history === 1 || $history === '1');
		$lastId = (int) $lastId;

		if ($isHistory) {
			$db = MessageTable::getList([
				'filter' => [
					'=PROTOCOL_ID' => $protocolId,
					'=REQUEST_ID' => $requestId,
				],
				'order' => ['ID' => 'DESC'],
				'limit' => 50,
			]);
			$rows = [];
			while ($row = $db->fetch()) {
				$rows[] = $row;
			}
			$rows = array_reverse($rows);
			$list = [];
			foreach ($rows as $row) {
				$list[] = $this->buildMessagePayload($row, $userId, $protocolId);
			}

			return ['success' => true, 'messages' => $list];
		}

		$db = MessageTable::getList([
			'filter' => [
				'=PROTOCOL_ID' => $protocolId,
				'=REQUEST_ID' => $requestId,
				'>ID' => $lastId,
			],
			'order' => ['ID' => 'ASC'],
			'limit' => 100,
		]);

		$list = [];
		while ($row = $db->fetch()) {
			$list[] = $this->buildMessagePayload($row, $userId, $protocolId);
		}

		return ['success' => true, 'messages' => $list];
	}

	public function sendMessageAction($message = '')
	{
		if (!Loader::includeModule('maxima.judges.chat')) {
			return ['success' => false, 'error' => 'module'];
		}

		global $USER;
		$params = $this->getSignedActionParams();
		$protocolId = (int) ($params['PROTOCOL_ID'] ?? 0);
		$requestId = (int) ($params['REQUEST_ID'] ?? 0);
		$userId = (int) $USER->GetID();

		if ($protocolId <= 0 || $requestId <= 0 || !$USER->IsAuthorized()) {
			return ['success' => false, 'error' => 'protocol'];
		}

		if (!JudgeChatHelper::isJudgeOfProtocol($protocolId, $userId)) {
			return ['success' => false, 'error' => 'access'];
		}

		if (!JudgeChatHelper::isRequestForProtocol($protocolId, $requestId)) {
			return ['success' => false, 'error' => 'access'];
		}

		$text = JudgeChatHelper::sanitizeMessage((string) $message);
		if ($text === '') {
			return ['success' => false, 'error' => 'empty'];
		}

		$last = MessageTable::getList([
			'filter' => [
				'=PROTOCOL_ID' => $protocolId,
				'=REQUEST_ID' => $requestId,
				'=AUTHOR_ID' => $userId,
			],
			'order' => ['ID' => 'DESC'],
			'limit' => 1,
		])->fetch();
		if ($last) {
			$dc = $last['DATE_CREATE'];
			if ($dc instanceof DateTime) {
				if ($dc->getTimestamp() > time() - 2) {
					return ['success' => false, 'error' => 'rate'];
				}
			}
		}

		$res = MessageTable::add([
			'PROTOCOL_ID' => $protocolId,
			'REQUEST_ID' => $requestId,
			'AUTHOR_ID' => $userId,
			'MESSAGE' => $text,
			'DATE_CREATE' => new DateTime(),
		]);

		if (!$res->isSuccess()) {
			return ['success' => false, 'error' => 'save'];
		}

		$id = (int) $res->getId();
		$row = MessageTable::getList([
			'filter' => ['=ID' => $id],
			'limit' => 1,
		])->fetch();
		if (!$row) {
			return ['success' => false, 'error' => 'load'];
		}

		return [
			'success' => true,
			'message' => $this->buildMessagePayload($row, $userId, $protocolId),
		];
	}

	/**
	 * @param array $row
	 */
	private function buildMessagePayload(array $row, int $currentUserId, int $protocolId): array
	{
		$authorId = (int) $row['AUTHOR_ID'];
		$dc = $row['DATE_CREATE'];
		$dateStr = '';
		if ($dc instanceof DateTime) {
			$dateStr = $dc->format('d.m.Y H:i');
		} elseif (is_string($dc) && $dc !== '') {
			$t = strtotime($dc);
			$dateStr = $t ? date('d.m.Y H:i', $t) : '';
		}

		return [
			'id' => (int) $row['ID'],
			'message' => (string) $row['MESSAGE'],
			'authorFio' => JudgeChatHelper::formatUserFio($authorId),
			'judgePosition' => JudgeChatHelper::getJudgePosition($protocolId, $authorId),
			'dateCreate' => $dateStr,
			'isOwn' => $authorId === $currentUserId,
		];
	}
}
