<?php
require_once($_SERVER['DOCUMENT_ROOT'] . "/bitrix/modules/main/include/prolog_before.php");

if (!$USER->IsAdmin()) {
    LocalRedirect('/');
}
\Bitrix\Main\Loader::includeModule('iblock');

// ---- real-time вывод ----
while (ob_get_level()) ob_end_clean();
ob_implicit_flush(true);


$iblockId = 8;
$nameFile = 'vacancy.csv';

$el = new CIBlockElement;
$arProps = [];

function getStructure($arProps, $iblockId): array
{
    $rsProp = CIBlockPropertyEnum::GetList(
        ["SORT" => "ASC", "VALUE" => "ASC"],
        ['IBLOCK_ID' => $iblockId]
    );
    while ($arProp = $rsProp->Fetch()) {
        $key = mb_strtolower(trim($arProp['VALUE']));
        $arProps[$arProp['PROPERTY_CODE']][$key] = $arProp['ID'];
    }
    return $arProps;
}
$arProps = getStructure($arProps, $iblockId);

function convertUtf8($data): array
{
    foreach ($data as $key => $value) {
        $data[$key] = mb_strtolower((mb_convert_encoding($value, 'UTF-8', 'Windows-1251')));
    }
    return $data;
}

function createProp($data): array
{
    return [
        'ACTIVITY'     => $data[9],
        'FIELD'        => $data[11],
        'OFFICE'       => $data[1],
        'LOCATION'     => $data[2],
        'REQUIRE'      => $data[4],
        'DUTY'         => $data[5],
        'CONDITIONS'   => $data[6],
        'EMAIL'        => $data[12],
        'DATE'         => date('d.m.Y'),
        'TYPE'         => $data[8],
        'SALARY_TYPE'  => '',
        'SALARY_VALUE' => $data[7],
        'SCHEDULE'     => $data[10],
    ];
}

function arProcessing($prop, $arProps): array
{
    foreach ($prop as $key => &$value) {
        $value = trim($value);
        $value = str_replace("\n", '', $value);
        if (stripos($value, '•') !== false) {
            $value = explode('•', $value);
            array_splice($value, 0, 1);
            foreach ($value as &$str) {
                $str = trim($str);
            }
        }
        foreach ($arProps[$key] as $propKey => $propVal) {

            if (stripos($propKey, $value) !== false) {
                $value = $propVal;
                break;
            }

            if (similar_text($propKey, $value) > 50) {
                $value = $propVal;
            }
        }
    }
    unset($value);

    if ($prop['SALARY_VALUE'] == '-' || $prop['SALARY_VALUE'] == '') {
        $prop['SALARY_VALUE'] = '';
    } elseif ($prop['SALARY_VALUE'] == 'по договоренности') {
        $prop['SALARY_VALUE'] = '';
        $prop['SALARY_TYPE'] = $arProps['SALARY_TYPE']['договорная'];
    } else {
        $arSalary = explode(' ', (string)$prop['SALARY_VALUE']);

        if ($arSalary[0] == 'от' || $arSalary[0] == 'до') {
            $prop['SALARY_TYPE'] = $arProps['SALARY_TYPE'][$arSalary[0]];
            array_splice($arSalary, 0, 1);
            $prop['SALARY_VALUE'] = implode(' ', $arSalary);
        } else {
            $prop['SALARY_TYPE'] = $arProps['SALARY_TYPE']['='];
        }
    }

    return $prop;
}

function sendingData($iblockId, $prop, $data, $el)
{
    global $USER;

    $arLoadProductArray = [
        "MODIFIED_BY" => $USER->GetID(),
        "IBLOCK_SECTION_ID" => false,
        "IBLOCK_ID" => $iblockId,
        "PROPERTY_VALUES" => $prop,
        "NAME" => $data[3],
        "ACTIVE" => end($data) ? 'Y' : 'N',
    ];
    if ($PRODUCT_ID = $el->Add($arLoadProductArray)) {
        echo "Добавлен элемент с ID : " . $PRODUCT_ID . "<br>";
    } else {
        echo "Error: " . $el->LAST_ERROR . '<br>';
    }
}

function infoFail($nameFile, $prop){
    
    
}

function readingCSV($arProps, $iblockId, $el, $nameFile)
{
    if (($handle = fopen(__DIR__ ."/". $nameFile, "r")) !== false) {
        $a = 0;
        $row = 1;
        while (($data = fgetcsv($handle, 0, ";")) !== false
            && $a <= 3
        ) {
            $a++;
            if ($row == 1) {
                $row++;
                continue;
            }
            $row++;

            $data = convertUtf8($data);
            $prop = arProcessing(createProp($data), $arProps);
            sendingData($iblockId, $prop, $data, $el);
        }
        fclose($handle);
    }
}
readingCSV($arProps, $iblockId, $el, $nameFile);
?>