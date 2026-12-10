<?php

class MyLogHandler
{
    const LOG_IBLOCK_CODE = "LOG";

    public static function onAfterAdd(&$arFields)
    {
        self::logElement($arFields, "ADD");
    }

    public static function onAfterUpdate(&$arFields)
    {
        self::logElement($arFields, "UPDATE");
    }

    private static function logElement($arFields, $eventType)
    {
        $logIblockId = self::getLogIblockId();
        if ($arFields["IBLOCK_ID"] == $logIblockId) {
            return;
        }


        $iblock = CIBlock::GetByID($arFields["IBLOCK_ID"])->GetNext();
        if (!$iblock) {
            return;
        }

        $sectionId = self::getOrCreateLogSection($logIblockId, $iblock);


        $sectionPath = self::getSectionPath($arFields["IBLOCK_SECTION"]);


        $pathParts = array_merge(
            [$iblock["NAME"]],
            $sectionPath,
            [$arFields["NAME"]]
        );
        $previewText = implode(' -> ', $pathParts);


        $date = self::getDateList((int)$arFields["ID"], $eventType);



        $el = new CIBlockElement;
        $el->Add([
            "IBLOCK_ID"         => $logIblockId,
            "IBLOCK_SECTION" => $sectionId,
            "NAME"              => $arFields["ID"],
            "ACTIVE"            => "Y",
            "ACTIVE_FROM"       => $date,
            "PREVIEW_TEXT"      => $previewText,
            "PREVIEW_TEXT_TYPE" => "text",
        ]);
    }

    private static function getLogIblockId()
    {
        $res = CIBlock::GetList([], ["CODE" => self::LOG_IBLOCK_CODE]);
        $iblock = $res->Fetch();
        return $iblock ? $iblock["ID"] : 0;
    }

    private static function getOrCreateLogSection($logIblockId, $sourceIblock)
    {
        $res = CIBlockSection::GetList(
            [],
            [
                "IBLOCK_ID" => $logIblockId,
                "=CODE"     => $sourceIblock["CODE"],
                "NAME"      => $sourceIblock["NAME"],
            ],
            false,
            ['ID',]
        );
        if ($section = $res->Fetch()) {
            return $section["ID"];
        }

        $sectionObj = new CIBlockSection;
        return $sectionObj->Add([
            "IBLOCK_ID" => $logIblockId,
            "NAME"      => $sourceIblock["NAME"],
            "CODE"      => $sourceIblock["CODE"],
            "ACTIVE"    => "Y",
        ]);
    }

    private static function getSectionPath($sectionId)
    {
        if (is_array($sectionId)) {
            $sectionId = $sectionId[0];
        }
        $section = CIBlockSection::GetByID((int)$sectionId)->GetNext();
        if (!$section) {
            return [];
        }

        $parentPath = self::getSectionPath($section["IBLOCK_SECTION_ID"]);
        $parentPath[] = $section["NAME"];

        return $parentPath;
    }

    private static function getDateList($elementId, $eventType)
    {
        $date = CIBlockElement::GetList(
            [],
            ['ID' => $elementId],
            false,
            false,
            ['ID', 'DATE_CREATE', 'TIMESTAMP_X']
        )->GetNext();

        if ($eventType == "ADD") {
            return $date["DATE_CREATE"];
        }
        return $date["TIMESTAMP_X"];
    }
}

AddEventHandler(
    "iblock",
    "OnAfterIBlockElementAdd",
    ["MyLogHandler", "onAfterAdd"]
);
AddEventHandler(
    "iblock",
    "OnAfterIBlockElementUpdate",
    ["MyLogHandler", "onAfterUpdate"]
);

