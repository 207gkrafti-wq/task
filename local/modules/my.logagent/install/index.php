<?php

use Bitrix\Main\ModuleManager;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class my_logagent extends CModule 
{
    public $MODULE_ID = 'my.logagent';
    public $MODULE_VERSION;
    public $MODULE_VERSION_DATE;
    public $MODULE_NAME;
    public $MODULE_DESCRIPTION;

    public function __construct()
    {
        include __DIR__ . '/version.php';
        $this->MODULE_VERSION = $arModuleVersion['VERSION'];
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        $this->MODULE_NAME = Loc::getMessage('MY_LOGAGENT_MODULE_NAME');
        $this->MODULE_DESCRIPTION = Loc::getMessage('MY_LOGAGENT_MODULE_DESC');
    }

    public function DoInstall()
    {
        ModuleManager::registerModule($this->MODULE_ID);
        $this->InstallAgents();
    }

    public function DoUninstall()
    {
        $this->UnInstallAgents();
        ModuleManager::unRegisterModule($this->MODULE_ID);
    }

    protected function InstallAgents()
    {
        \CAgent::AddAgent(
            '\\My\\Logagent\\Agent::run();',
            $this->MODULE_ID,                 
            'N',
            3600,
            '',
            'Y',
            '',
            100
        );
    }

    protected function UnInstallAgents()
    {
        \CAgent::RemoveAgent('\\My\\Logagent\\Agent::run();', $this->MODULE_ID);
    }
}
