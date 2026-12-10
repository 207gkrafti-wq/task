<?php

namespace My\Logagent;

class Agent
{
    /**
     * @return string
     */

    private const LOG_IBLOCK_ID = 9; 
    public static function run(): string
    {
        \Bitrix\Main\Loader::includeModule('iblock');

        $logIblockId = self::LOG_IBLOCK_ID;

        $elements = [];
        $res = \CIBlockElement::GetList(
            ['ID' => 'DESC'],
            ['IBLOCK_ID' => $logIblockId],
            false,
            false,
            ['ID']
        );
        while ($ob = $res->Fetch()) {
            $elements[] = (int)$ob['ID'];
        }

        $elementsToDelete = array_slice($elements, 10);
        foreach ($elementsToDelete as $elementId) {
            \CIBlockElement::Delete($elementId);
        }

        return __METHOD__ . '();';
    }
}