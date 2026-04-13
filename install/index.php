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
		$DB->RunSQLBatch(__DIR__ . '/db/mysql/install.sql');
	}

	public function UnInstallDB()
	{
		global $DB;
		$DB->RunSQLBatch(__DIR__ . '/db/mysql/uninstall.sql');
	}
}
