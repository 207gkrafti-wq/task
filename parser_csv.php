<?php
require_once($_SERVER['DOCUMENT_ROOT'] . "/bitrix/modules/main/include/prolog_before.php");
global $USER;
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

// счётчики импорта (используются в sendingData и infoFail)
$GLOBALS['import_stats'] = [
    'loaded' => 0,
    'errors' => 0,
];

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
        $GLOBALS['import_stats']['loaded']++;
        ?>
        <div class="import-result import-success">
            Добавлен элемент с ID: <strong><?= (int)$PRODUCT_ID ?></strong>
        </div>
        <?php
    } else {
        $GLOBALS['import_stats']['errors']++;
        ?>
        <div class="import-result import-error">
            Ошибка: <?= htmlspecialchars((string)$el->LAST_ERROR) ?>
        </div>
        <?php
    }
}

/**
 * infoFail — вызывается дважды:
 *   1-й вызов — данные о файле (название, кол-во строк);
 *   2-й вызов (в конце импорта) — итоги: загружено / ошибок.
 */
function infoFail($nameFile, $prop = null)
{
    static $stage = 0;
    $stage++;

    if ($stage === 1) {
        $filePath = __DIR__ . '/' . $nameFile;
        $rows = 0;
        if (is_file($filePath) && ($fh = fopen($filePath, 'r')) !== false) {
            fgetcsv($fh, 0, ';'); // пропускаем заголовок
            while (fgetcsv($fh, 0, ';') !== false) {
                $rows++;
            }
            fclose($fh);
        }
        ?>
        <div class="import-block">
            <div class="import-title">Файл импорта</div>
            <div class="import-row">
                <span class="import-label">Название</span>
                <span class="import-value"><?= htmlspecialchars($nameFile) ?></span>
            </div>
            <div class="import-row">
                <span class="import-label">Строк в файле</span>
                <span class="import-value"><?= (int)$rows ?></span>
            </div>
        </div>
        <?php
    } else {
        $loaded = (int)($GLOBALS['import_stats']['loaded'] ?? 0);
        $errors = (int)($GLOBALS['import_stats']['errors'] ?? 0);
        ?>
        <div class="import-block import-summary">
            <div class="import-title">Результат импорта</div>
            <div class="import-row">
                <span class="import-label import-ok">Загружено</span>
                <span class="import-value"><?= $loaded ?></span>
            </div>
            <div class="import-row">
                <span class="import-label import-err">Ошибок</span>
                <span class="import-value"><?= $errors ?></span>
            </div>
        </div>
        <?php
    }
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
?>
<style>
    .import-wrap {
        font-family: -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
        font-size: 14px;
        line-height: 1.5;
        color: #222;
        max-width: 760px;
        margin: 24px 0;
    }
    .import-block {
        border: 1px solid #d4d4d4;
        background: #fff;
        padding: 14px 18px;
        margin-bottom: 14px;
    }
    .import-summary { background: #f7f7f7; }
    .import-title {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #666;
        padding-bottom: 8px;
        margin-bottom: 10px;
        border-bottom: 1px solid #e6e6e6;
    }
    .import-row {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        padding: 4px 0;
    }
    .import-label { color: #555; }
    .import-value {
        font-weight: 600;
        color: #111;
        font-variant-numeric: tabular-nums;
    }
    .import-ok  { color: #2f6b2f; }
    .import-err { color: #a12b2b; }
    .import-result {
        font-family: "SF Mono", Consolas, "Courier New", monospace;
        font-size: 13px;
        padding: 6px 10px;
        margin: 3px 0;
        border-left: 3px solid;
    }
    .import-success {
        border-color: #4a8a4a;
        color: #2f5a2f;
        background: #f3f8f3;
    }
    .import-error {
        border-color: #b44444;
        color: #8a2222;
        background: #fbf3f3;
    }
</style>
<div class="import-wrap">
    <?php
    infoFail($nameFile, $arProps);                 // 1) данные о файле
    readingCSV($arProps, $iblockId, $el, $nameFile);
    infoFail($nameFile, $arProps);                 // 2) итоги: загружено / ошибок
    ?>
</div>