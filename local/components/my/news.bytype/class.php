<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Iblock\Component\Tools;
use Bitrix\Iblock\InheritedProperty\ElementValues;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

class NewsByTypeComponent extends CBitrixComponent
{
    /** @var array */
    private $externalFilter = [];

    public function onPrepareComponentParams($arParams)
    {
        if (!is_array($arParams)) {
            $arParams = [];
        }

        $arParams = parent::onPrepareComponentParams($arParams);

        if (!isset($arParams["CACHE_TYPE"]) || !in_array($arParams["CACHE_TYPE"], ["Y", "N", "A"], true)) {
            $arParams["CACHE_TYPE"] = "A";
        }

        return $arParams;
    }

    public function executeComponent()
    {
        if (!Loader::includeModule("iblock")) {
            ShowError(Loc::getMessage("MY_NEWS_BYTYPE_IBLOCK_MODULE_NOT_INSTALLED"));
            return;
        }

        $this->externalFilter = [];

        $params = $this->prepareParams();
        if ($params === false) {
            return;
        }

        $iblocks = $this->resolveIblocks($params);
        if ($iblocks === false) {
            return;
        }

        $this->arParams = $params;
        $this->arResult = [
            "ITEMS" => [],
            "IBLOCKS" => [],
            "USER_HAVE_ACCESS" => true,
        ];

        $iblockIds = [];
        foreach ($iblocks as $iblock) {
            $iblockId = (int)$iblock["ID"];
            $iblockIds[] = $iblockId;
            $this->arResult["IBLOCKS"][$iblockId] = $iblock;
            $this->arResult["ITEMS"][$iblockId] = [];
        }

        $cacheTime = $params["CACHE_TIME"];
        if (!$params["CACHE_FILTER"] && !empty($this->externalFilter)) {
            $cacheTime = 0;
        }

        $additionalCacheId = [
            "FILTER" => $this->externalFilter,
            "IBLOCKS" => $iblockIds,
        ];

        if ($params["CACHE_GROUPS"]) {
            global $USER;
            $additionalCacheId["USER_GROUPS"] = is_object($USER) ? $USER->GetGroups() : [];
        }

        if ($this->startResultCache($cacheTime, $additionalCacheId)) {
            foreach ($iblockIds as $iblockId) {
                $this->arResult["ITEMS"][$iblockId] = $this->getIblockItems($iblockId, $params);
            }

            $this->setResultCacheKeys(["IBLOCKS"]);
            $this->includeComponentTemplate();
        }

        return $this->arResult["ITEMS"];
    }

    private function prepareParams()
    {
        $raw = $this->arParams;
        $params = [];

        $iblockTypeRaw = $raw["IBLOCK_TYPE"] ?? "";
        if (!is_scalar($iblockTypeRaw) && $iblockTypeRaw !== null) {
            ShowError(Loc::getMessage("MY_NEWS_BYTYPE_IBLOCK_TYPE_INVALID"));
            return false;
        }
        $params["IBLOCK_TYPE"] = trim((string)$iblockTypeRaw);

        $iblockIdRaw = $raw["IBLOCK_ID"] ?? "";
        if (!is_scalar($iblockIdRaw) && $iblockIdRaw !== null) {
            ShowError(Loc::getMessage("MY_NEWS_BYTYPE_IBLOCK_ID_INVALID"));
            return false;
        }
        $params["IBLOCK_ID"] = trim((string)$iblockIdRaw);

        if ($params["IBLOCK_ID"] !== "" && !preg_match("/^[1-9]\\d*$/", $params["IBLOCK_ID"])) {
            ShowError(Loc::getMessage("MY_NEWS_BYTYPE_IBLOCK_ID_INVALID"));
            return false;
        }

        if ($params["IBLOCK_TYPE"] === "" && $params["IBLOCK_ID"] === "") {
            ShowError(Loc::getMessage("MY_NEWS_BYTYPE_IBLOCK_TYPE_REQUIRED"));
            return false;
        }

        if ($params["IBLOCK_TYPE"] !== "") {
            $iblockType = CIBlockType::GetByID($params["IBLOCK_TYPE"])->Fetch();
            if (!$iblockType) {
                ShowError(Loc::getMessage("MY_NEWS_BYTYPE_IBLOCK_TYPE_INVALID"));
                return false;
            }
        }

        $newsCountRaw = $raw["NEWS_COUNT"] ?? "";
        if ($newsCountRaw === "" || $newsCountRaw === null) {
            $params["NEWS_COUNT"] = 20;
        } elseif (!is_scalar($newsCountRaw) || !preg_match("/^[1-9]\\d*$/", trim((string)$newsCountRaw))) {
            ShowError(Loc::getMessage("MY_NEWS_BYTYPE_NEWS_COUNT_INVALID"));
            return false;
        } else {
            $params["NEWS_COUNT"] = (int)$newsCountRaw;
        }

        $cacheTimeRaw = $raw["CACHE_TIME"] ?? "";
        if ($cacheTimeRaw === "" || $cacheTimeRaw === null) {
            $params["CACHE_TIME"] = 36000000;
        } elseif (!is_scalar($cacheTimeRaw) || !preg_match("/^\\d+$/", trim((string)$cacheTimeRaw))) {
            ShowError(Loc::getMessage("MY_NEWS_BYTYPE_CACHE_TIME_INVALID"));
            return false;
        } else {
            $params["CACHE_TIME"] = (int)$cacheTimeRaw;
        }

        $params["CACHE_FILTER"] = ($raw["CACHE_FILTER"] ?? "N") === "Y";
        $params["CACHE_GROUPS"] = ($raw["CACHE_GROUPS"] ?? "Y") !== "N";
        $params["CHECK_DATES"] = ($raw["CHECK_DATES"] ?? "Y") !== "N";
        $params["CHECK_PERMISSIONS"] = ($raw["CHECK_PERMISSIONS"] ?? "Y") !== "N";

        $filterNameRaw = $raw["FILTER_NAME"] ?? "";
        if (!is_scalar($filterNameRaw) && $filterNameRaw !== null) {
            ShowError(Loc::getMessage("MY_NEWS_BYTYPE_FILTER_NAME_INVALID"));
            return false;
        }
        $filterName = trim((string)$filterNameRaw);
        if ($filterName !== "" && !preg_match("/^[A-Za-z_][A-Za-z0-9_]*$/", $filterName)) {
            ShowError(Loc::getMessage("MY_NEWS_BYTYPE_FILTER_NAME_INVALID"));
            return false;
        }
        $params["FILTER_NAME"] = $filterName;
        if ($filterName !== "") {
            $filterValue = $GLOBALS[$filterName] ?? [];
            if (is_array($filterValue)) {
                $this->externalFilter = $filterValue;
            }
        }

        $orderPattern = "/^(asc|desc|nulls)(,asc|,desc|,nulls)?$/i";

        $sortBy1 = trim((string)($raw["SORT_BY1"] ?? ""));
        if ($sortBy1 === "") {
            $sortBy1 = "ACTIVE_FROM";
        }
        if (!preg_match("/^[A-Za-z0-9_]+$/", $sortBy1)) {
            ShowError(Loc::getMessage("MY_NEWS_BYTYPE_SORT_INVALID"));
            return false;
        }

        $sortOrder1 = strtoupper(trim((string)($raw["SORT_ORDER1"] ?? "")));
        if (!preg_match($orderPattern, $sortOrder1)) {
            $sortOrder1 = "DESC";
        }

        $sortBy2 = trim((string)($raw["SORT_BY2"] ?? ""));
        if ($sortBy2 === "") {
            $sortBy2 = strtoupper($sortBy1) === "SORT" ? "ID" : "SORT";
        }
        if (!preg_match("/^[A-Za-z0-9_]+$/", $sortBy2)) {
            ShowError(Loc::getMessage("MY_NEWS_BYTYPE_SORT_INVALID"));
            return false;
        }

        $sortOrder2 = strtoupper(trim((string)($raw["SORT_ORDER2"] ?? "")));
        if (!preg_match($orderPattern, $sortOrder2)) {
            $sortOrder2 = strtoupper($sortBy1) === "SORT" ? "DESC" : "ASC";
        }

        $params["SORT_BY1"] = $sortBy1;
        $params["SORT_ORDER1"] = $sortOrder1;
        $params["SORT_BY2"] = $sortBy2;
        $params["SORT_ORDER2"] = $sortOrder2;

        $params["FIELD_CODE"] = $this->normalizeCodeList($raw["FIELD_CODE"] ?? []);
        $params["PROPERTY_CODE"] = $this->normalizeCodeList($raw["PROPERTY_CODE"] ?? []);

        $params["DETAIL_URL"] = is_scalar($raw["DETAIL_URL"] ?? "") ? trim((string)($raw["DETAIL_URL"] ?? "")) : "";
        $params["IBLOCK_URL"] = is_scalar($raw["IBLOCK_URL"] ?? "") ? trim((string)($raw["IBLOCK_URL"] ?? "")) : "";
        $params["PREVIEW_TRUNCATE_LEN"] = max(0, (int)($raw["PREVIEW_TRUNCATE_LEN"] ?? 0));

        $params["ACTIVE_DATE_FORMAT"] = is_scalar($raw["ACTIVE_DATE_FORMAT"] ?? "")
            ? trim((string)($raw["ACTIVE_DATE_FORMAT"] ?? ""))
            : "";
        if ($params["ACTIVE_DATE_FORMAT"] === "") {
            global $DB;
            $params["ACTIVE_DATE_FORMAT"] = $DB->DateFormatToPHP(CSite::GetDateFormat("SHORT"));
        }

        foreach (["DISPLAY_DATE", "DISPLAY_NAME", "DISPLAY_PICTURE", "DISPLAY_PREVIEW_TEXT"] as $displayParam) {
            $params[$displayParam] = ($raw[$displayParam] ?? "Y") !== "N" ? "Y" : "N";
        }
        $params["HIDE_LINK_WHEN_NO_DETAIL"] = ($raw["HIDE_LINK_WHEN_NO_DETAIL"] ?? "N") === "Y";

        return $params;
    }

    private function normalizeCodeList($value)
    {
        if (!is_array($value)) {
            return [];
        }

        $result = [];
        foreach ($value as $code) {
            if (!is_scalar($code)) {
                continue;
            }
            $code = trim((string)$code);
            if ($code !== "") {
                $result[$code] = $code;
            }
        }

        return array_values($result);
    }

    private function resolveIblocks(array $params)
    {
        $iblocks = [];

        if ($params["IBLOCK_ID"] !== "") {
            $rsIblock = CIBlock::GetList(
                ["SORT" => "ASC"],
                [
                    "ID" => (int)$params["IBLOCK_ID"],
                    "ACTIVE" => "Y",
                ]
            );
            $iblock = $rsIblock->Fetch();
            if (!$iblock) {
                ShowError(Loc::getMessage(
                    "MY_NEWS_BYTYPE_IBLOCK_NOT_FOUND",
                    ["#ID#" => $params["IBLOCK_ID"]]
                ));
                return false;
            }
            $iblocks[] = $iblock;
        } else {
            $rsIblock = CIBlock::GetList(
                [
                    "SORT" => "ASC",
                    "ID" => "ASC",
                ],
                [
                    "TYPE" => $params["IBLOCK_TYPE"],
                    "ACTIVE" => "Y",
                ]
            );
            while ($iblock = $rsIblock->Fetch()) {
                $iblocks[] = $iblock;
            }
        }

        return $iblocks;
    }

    private function getIblockItems($iblockId, array $params)
    {
        $filter = [
            "IBLOCK_ID" => $iblockId,
            "ACTIVE" => "Y",
            "CHECK_PERMISSIONS" => $params["CHECK_PERMISSIONS"] ? "Y" : "N",
        ];
        if ($params["CHECK_DATES"]) {
            $filter["ACTIVE_DATE"] = "Y";
        }

        $externalFilter = $this->externalFilter;
        unset($externalFilter["IBLOCK_ID"]);
        $filter = array_merge($filter, $externalFilter);
        $filter["IBLOCK_ID"] = $iblockId;

        $sort = [
            $params["SORT_BY1"] => $params["SORT_ORDER1"],
            $params["SORT_BY2"] => $params["SORT_ORDER2"],
        ];
        if (!isset($sort["ID"])) {
            $sort["ID"] = "DESC";
        }

        $shortSelect = ["ID", "IBLOCK_ID"];
        foreach (array_keys($sort) as $field) {
            if (!in_array($field, $shortSelect, true)) {
                $shortSelect[] = $field;
            }
        }

        $ids = [];
        $rsElement = CIBlockElement::GetList(
            $sort,
            $filter,
            false,
            ["nTopCount" => $params["NEWS_COUNT"]],
            $shortSelect
        );
        while ($row = $rsElement->Fetch()) {
            $ids[] = (int)$row["ID"];
        }

        if (empty($ids)) {
            return [];
        }

        $select = array_values(array_unique(array_merge($params["FIELD_CODE"], [
            "ID",
            "IBLOCK_ID",
            "IBLOCK_SECTION_ID",
            "NAME",
            "ACTIVE_FROM",
            "TIMESTAMP_X",
            "DETAIL_PAGE_URL",
            "LIST_PAGE_URL",
            "DETAIL_TEXT",
            "DETAIL_TEXT_TYPE",
            "PREVIEW_TEXT",
            "PREVIEW_TEXT_TYPE",
            "PREVIEW_PICTURE",
            "DETAIL_PICTURE",
        ])));

        $elementFilter = [
            "IBLOCK_ID" => $iblockId,
            "ID" => $ids,
        ];
        if (isset($externalFilter["SHOW_NEW"])) {
            $elementFilter["SHOW_NEW"] = $externalFilter["SHOW_NEW"];
        }

        $itemsById = [];
        $bGetProperty = !empty($params["PROPERTY_CODE"]);
        $parser = $params["PREVIEW_TRUNCATE_LEN"] > 0 ? new CTextParser() : null;

        $rsElement = CIBlockElement::GetList([], $elementFilter, false, false, $select);
        $rsElement->SetUrlTemplates($params["DETAIL_URL"], "", $params["IBLOCK_URL"]);

        while ($item = $rsElement->GetNext()) {
            $id = (int)$item["ID"];

            $buttons = CIBlock::GetPanelButtons(
                $item["IBLOCK_ID"],
                $item["ID"],
                0,
                ["SECTION_BUTTONS" => false, "SESSID" => false]
            );
            $item["EDIT_LINK"] = $buttons["edit"]["edit_element"]["ACTION_URL"] ?? "";
            $item["DELETE_LINK"] = $buttons["edit"]["delete_element"]["ACTION_URL"] ?? "";

            if ($params["PREVIEW_TRUNCATE_LEN"] > 0 && $parser) {
                $item["PREVIEW_TEXT"] = $parser->html_cut(
                    (string)($item["PREVIEW_TEXT"] ?? ""),
                    $params["PREVIEW_TRUNCATE_LEN"]
                );
            }

            if ($item["ACTIVE_FROM"] !== null && $item["ACTIVE_FROM"] !== "") {
                $item["DISPLAY_ACTIVE_FROM"] = CIBlockFormatProperties::DateFormat(
                    $params["ACTIVE_DATE_FORMAT"],
                    MakeTimeStamp($item["ACTIVE_FROM"], CSite::GetDateFormat())
                );
            } else {
                $item["DISPLAY_ACTIVE_FROM"] = "";
            }

            $item["FIELDS"] = [];
            if ($bGetProperty) {
                $item["PROPERTIES"] = [];
            }
            $item["DISPLAY_PROPERTIES"] = [];

            $itemsById[$id] = $item;
        }

        if (!empty($itemsById) && $bGetProperty) {
            CIBlockElement::GetPropertyValuesArray(
                $itemsById,
                $iblockId,
                [
                    "IBLOCK_ID" => $iblockId,
                    "ID" => $ids,
                ]
            );
        }

        foreach ($itemsById as &$item) {
            if ($bGetProperty) {
                foreach ($params["PROPERTY_CODE"] as $propertyCode) {
                    $property = $item["PROPERTIES"][$propertyCode] ?? null;
                    if (!is_array($property)) {
                        continue;
                    }
                    $value = $property["VALUE"] ?? null;
                    if (
                        (is_array($value) && count($value) > 0)
                        || (!is_array($value) && $value !== null && $value !== "")
                    ) {
                        $item["DISPLAY_PROPERTIES"][$propertyCode] = CIBlockFormatProperties::GetDisplayValue(
                            $item,
                            $property
                        );
                    }
                }
            }

            $ipropValues = new ElementValues($iblockId, $item["ID"]);
            $item["IPROPERTY_VALUES"] = $ipropValues->getValues();

            Tools::getFieldImageData(
                $item,
                ["PREVIEW_PICTURE", "DETAIL_PICTURE"],
                Tools::IPROPERTY_ENTITY_ELEMENT,
                "IPROPERTY_VALUES"
            );

            foreach ($params["FIELD_CODE"] as $fieldCode) {
                if (array_key_exists($fieldCode, $item)) {
                    $item["FIELDS"][$fieldCode] = $item[$fieldCode];
                }
            }
        }
        unset($item);

        if ($bGetProperty) {
            CIBlockFormatProperties::clearCache();
        }

        $result = [];
        foreach ($ids as $id) {
            if (isset($itemsById[$id])) {
                $result[] = $itemsById[$id];
            }
        }

        return $result;
    }
}
