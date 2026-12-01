<?php
use Bitrix\Main\ObjectException;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\UserTable;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

/**
 * @var array $arResult
 */

$arResult['EVENT_DATE_TEXT'] = '';

$rawDate = (string)($arResult['PROPERTIES']['EVENT_DATE']['~VALUE'] ?? '');
if ($rawDate !== '')
{
    try
    {
        $date = DateTime::createFromUserTime($rawDate);
        $arResult['EVENT_DATE_TEXT'] = FormatDate('j F Y, H:i', $date->getTimestamp());
    }
    catch (ObjectException $e)
    {
        // дата в неожиданном формате — не выводим ее
    }
}
$arResult['HOST'] = [];

$userId = (int)($arResult['PROPERTIES']['HOST']['VALUE'] ?? '');
if ($userId !== '')
{
    try
    {
        $user = UserTable::query()
            ->setSelect(['NAME', 'LAST_NAME', 'ID'])
            ->where('ID', $userId)
            ->fetch()
        ;

        if (!$user)
        {
            return null;
        }

        $arResult['HOST']['NAME'] = (string)trim($user['NAME'] . ' ' . $user['LAST_NAME']);
        $arResult['HOST']['ID'] = (int)trim($user['ID']);
    }
    catch (ObjectException $e)
    {
    }
}