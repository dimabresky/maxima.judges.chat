<?php

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;

Loc::loadMessages(__FILE__);

class maxima_judges_chat extends CModule
{
	public function __construct()
	{
		$arModuleVersion = [];
		include __DIR__ . '/version.php';
		if (is_array($arModuleVersion) && array_key_exists('VERSION', $arModuleVersion)) {
			$this->MODULE_VERSION = $arModuleVersion['VERSION'];
			$this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
		}

		$this->MODULE_ID = 'maxima.judges.chat';
		$this->MODULE_NAME = Loc::getMessage('MAXIMA_JUDGES_CHAT_MODULE_NAME');
		$this->MODULE_DESCRIPTION = Loc::getMessage('MAXIMA_JUDGES_CHAT_MODULE_DESCRIPTION');
		$this->MODULE_GROUP_RIGHTS = 'N';
	}

	public function doInstall()
	{
		$this->InstallDB();
		ModuleManager::registerModule($this->MODULE_ID);
	}

	public function doUninstall()
	{
		$this->UnInstallDB();
		ModuleManager::unRegisterModule($this->MODULE_ID);
	}

	public function InstallDB()
	{
		global $DB;

		$tableName = 'm_maxima_protocol_chat_message';
		$connection = \Bitrix\Main\Application::getConnection();

		if (!$connection->isTableExists($tableName)) {
			$DB->RunSQLBatch(__DIR__ . '/db/mysql/install.sql');

			return;
		}

		$res = $DB->Query("SHOW COLUMNS FROM `{$tableName}` LIKE 'REQUEST_ID'");
		if ($res && $res->Fetch()) {
			return;
		}

		$DB->Query("ALTER TABLE `{$tableName}` ADD COLUMN `REQUEST_ID` int NOT NULL DEFAULT 0 AFTER `PROTOCOL_ID`");
		$DB->Query("ALTER TABLE `{$tableName}` ADD INDEX `ix_protocol_request` (`PROTOCOL_ID`, `REQUEST_ID`)");
		$DB->Query("ALTER TABLE `{$tableName}` DROP INDEX `ix_protocol_last`");
		$DB->Query("ALTER TABLE `{$tableName}` ADD INDEX `ix_protocol_last` (`PROTOCOL_ID`, `REQUEST_ID`, `ID`)");
	}

	public function UnInstallDB()
	{
		global $DB;
		$DB->RunSQLBatch(__DIR__ . '/db/mysql/uninstall.sql');
	}
}
