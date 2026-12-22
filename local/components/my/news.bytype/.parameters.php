<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Loader;

if (!Loader::includeModule("iblock")) {
    return;
}

$iblockExists = !empty($arCurrentValues["IBLOCK_ID"]) && (int)$arCurrentValues["IBLOCK_ID"] > 0;

$arTypesEx = CIBlockParameters::GetIBlockTypes();

$arIBlocks = [];
$iblockFilter = [
    "ACTIVE" => "Y",
];
if (!empty($arCurrentValues["IBLOCK_TYPE"])) {
    $iblockFilter["TYPE"] = $arCurrentValues["IBLOCK_TYPE"];
}
if (isset($_REQUEST["site"])) {
    $iblockFilter["SITE_ID"] = $_REQUEST["site"];
}

$dbIblock = CIBlock::GetList(["SORT" => "ASC"], $iblockFilter);
while ($arRes = $dbIblock->Fetch()) {
    $arIBlocks[$arRes["ID"]] = "[" . $arRes["ID"] . "] " . $arRes["NAME"];
}

$arIBlockValues = [
    "" => GetMessage("MY_NEWS_BYTYPE_ALL_IBLOCKS"),
];
foreach ($arIBlocks as $iblockId => $iblockName) {
    $arIBlockValues[$iblockId] = $iblockName;
}

$arSorts = [
    "ASC" => GetMessage("T_IBLOCK_DESC_ASC"),
    "DESC" => GetMessage("T_IBLOCK_DESC_DESC"),
];
$arSortFields = [
    "ID" => GetMessage("T_IBLOCK_DESC_FID"),
    "NAME" => GetMessage("T_IBLOCK_DESC_FNAME"),
    "ACTIVE_FROM" => GetMessage("T_IBLOCK_DESC_FACT"),
    "SORT" => GetMessage("T_IBLOCK_DESC_FSORT"),
    "TIMESTAMP_X" => GetMessage("T_IBLOCK_DESC_FTSAMP"),
];

$arProperty_LNS = [];
if ($iblockExists) {
    $propertyIblockIds = [(int)$arCurrentValues["IBLOCK_ID"]];
} elseif (!empty($arIBlocks)) {
    $propertyIblockIds = array_map("intval", array_keys($arIBlocks));
} else {
    $propertyIblockIds = [];
}

foreach ($propertyIblockIds as $propertyIblockId) {
    $rsProp = CIBlockProperty::GetList(
        [
            "SORT" => "ASC",
            "NAME" => "ASC",
        ],
        [
            "ACTIVE" => "Y",
            "IBLOCK_ID" => $propertyIblockId,
        ]
    );
    while ($arr = $rsProp->Fetch()) {
        if (in_array($arr["PROPERTY_TYPE"], ["L", "N", "S"], true)) {
            $arProperty_LNS[$arr["CODE"]] = "[" . $arr["CODE"] . "] " . $arr["NAME"];
        }
    }
}

$arComponentParameters = [
    "GROUPS" => [],
    "PARAMETERS" => [
        "IBLOCK_TYPE" => [
            "PARENT" => "BASE",
            "NAME" => GetMessage("T_IBLOCK_DESC_LIST_TYPE"),
            "TYPE" => "LIST",
            "VALUES" => $arTypesEx,
            "DEFAULT" => "news",
            "REFRESH" => "Y",
        ],
        "IBLOCK_ID" => [
            "PARENT" => "BASE",
            "NAME" => GetMessage("T_IBLOCK_DESC_LIST_ID"),
            "TYPE" => "LIST",
            "VALUES" => $arIBlockValues,
            "DEFAULT" => "",
            "ADDITIONAL_VALUES" => "Y",
            "REFRESH" => "Y",
            "DESCRIPTION" => GetMessage("MY_NEWS_BYTYPE_IBLOCK_ID_DESCRIPTION"),
        ],
        "NEWS_COUNT" => [
            "PARENT" => "BASE",
            "NAME" => GetMessage("T_IBLOCK_DESC_LIST_CONT"),
            "TYPE" => "STRING",
            "DEFAULT" => "20",
        ],
        "SORT_BY1" => [
            "PARENT" => "DATA_SOURCE",
            "NAME" => GetMessage("T_IBLOCK_DESC_IBORD1"),
            "TYPE" => "LIST",
            "DEFAULT" => "ACTIVE_FROM",
            "VALUES" => $arSortFields,
            "ADDITIONAL_VALUES" => "Y",
        ],
        "SORT_ORDER1" => [
            "PARENT" => "DATA_SOURCE",
            "NAME" => GetMessage("T_IBLOCK_DESC_IBBY1"),
            "TYPE" => "LIST",
            "DEFAULT" => "DESC",
            "VALUES" => $arSorts,
            "ADDITIONAL_VALUES" => "Y",
        ],
        "SORT_BY2" => [
            "PARENT" => "DATA_SOURCE",
            "NAME" => GetMessage("T_IBLOCK_DESC_IBORD2"),
            "TYPE" => "LIST",
            "DEFAULT" => "SORT",
            "VALUES" => $arSortFields,
            "ADDITIONAL_VALUES" => "Y",
        ],
        "SORT_ORDER2" => [
            "PARENT" => "DATA_SOURCE",
            "NAME" => GetMessage("T_IBLOCK_DESC_IBBY2"),
            "TYPE" => "LIST",
            "DEFAULT" => "ASC",
            "VALUES" => $arSorts,
            "ADDITIONAL_VALUES" => "Y",
        ],
        "FILTER_NAME" => [
            "PARENT" => "DATA_SOURCE",
            "NAME" => GetMessage("T_IBLOCK_FILTER"),
            "TYPE" => "STRING",
            "DEFAULT" => "",
        ],
        "FIELD_CODE" => CIBlockParameters::GetFieldCode(GetMessage("IBLOCK_FIELD"), "DATA_SOURCE"),
        "PROPERTY_CODE" => [
            "PARENT" => "DATA_SOURCE",
            "NAME" => GetMessage("T_IBLOCK_PROPERTY"),
            "TYPE" => "LIST",
            "MULTIPLE" => "Y",
            "VALUES" => $arProperty_LNS,
            "ADDITIONAL_VALUES" => "Y",
        ],
        "CHECK_DATES" => [
            "PARENT" => "DATA_SOURCE",
            "NAME" => GetMessage("T_IBLOCK_DESC_CHECK_DATES"),
            "TYPE" => "CHECKBOX",
            "DEFAULT" => "Y",
        ],
        "DETAIL_URL" => CIBlockParameters::GetPathTemplateParam(
            "DETAIL",
            "DETAIL_URL",
            GetMessage("T_IBLOCK_DESC_DETAIL_PAGE_URL"),
            "",
            "URL_TEMPLATES"
        ),
        "PREVIEW_TRUNCATE_LEN" => [
            "PARENT" => "ADDITIONAL_SETTINGS",
            "NAME" => GetMessage("T_IBLOCK_DESC_PREVIEW_TRUNCATE_LEN"),
            "TYPE" => "STRING",
            "DEFAULT" => "",
        ],
        "ACTIVE_DATE_FORMAT" => CIBlockParameters::GetDateFormat(
            GetMessage("T_IBLOCK_DESC_ACTIVE_DATE_FORMAT"),
            "ADDITIONAL_SETTINGS"
        ),
        "DISPLAY_DATE" => [
            "PARENT" => "ADDITIONAL_SETTINGS",
            "NAME" => GetMessage("MY_NEWS_BYTYPE_DISPLAY_DATE"),
            "TYPE" => "CHECKBOX",
            "DEFAULT" => "Y",
        ],
        "DISPLAY_NAME" => [
            "PARENT" => "ADDITIONAL_SETTINGS",
            "NAME" => GetMessage("MY_NEWS_BYTYPE_DISPLAY_NAME"),
            "TYPE" => "CHECKBOX",
            "DEFAULT" => "Y",
        ],
        "DISPLAY_PICTURE" => [
            "PARENT" => "ADDITIONAL_SETTINGS",
            "NAME" => GetMessage("MY_NEWS_BYTYPE_DISPLAY_PICTURE"),
            "TYPE" => "CHECKBOX",
            "DEFAULT" => "Y",
        ],
        "DISPLAY_PREVIEW_TEXT" => [
            "PARENT" => "ADDITIONAL_SETTINGS",
            "NAME" => GetMessage("MY_NEWS_BYTYPE_DISPLAY_PREVIEW_TEXT"),
            "TYPE" => "CHECKBOX",
            "DEFAULT" => "Y",
        ],
        "HIDE_LINK_WHEN_NO_DETAIL" => [
            "PARENT" => "ADDITIONAL_SETTINGS",
            "NAME" => GetMessage("T_IBLOCK_DESC_HIDE_LINK_WHEN_NO_DETAIL"),
            "TYPE" => "CHECKBOX",
            "DEFAULT" => "N",
        ],
        "CACHE_TIME" => [
            "DEFAULT" => 36000000,
        ],
        "CACHE_FILTER" => [
            "PARENT" => "CACHE_SETTINGS",
            "NAME" => GetMessage("IBLOCK_CACHE_FILTER"),
            "TYPE" => "CHECKBOX",
            "DEFAULT" => "N",
        ],
        "CACHE_GROUPS" => [
            "PARENT" => "CACHE_SETTINGS",
            "NAME" => GetMessage("CP_BNL_CACHE_GROUPS"),
            "TYPE" => "CHECKBOX",
            "DEFAULT" => "Y",
        ],
    ],
];
