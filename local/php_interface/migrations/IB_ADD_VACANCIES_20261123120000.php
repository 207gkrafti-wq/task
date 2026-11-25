<?php

namespace Sprint\Migration;

class IB_ADD_VACANCIES_20261123120000 extends Version
{
    protected $author = "admin";
    protected $description = "Создает инфоблок Вакансии (VACANCIES) и все его свойства";
    protected $moduleVersion = "5.16.0";

    /**
     * @throws Exceptions\HelperException
     * @return bool|void
     */
    public function up()
    {
        $helper = $this->getHelperManager();

        // 1. Тип инфоблока
        $helper->Iblock()->saveIblockType([
            'ID'      => 'CONTENT_RU',
            'SECTIONS'=> 'Y',
            'IN_RSS'  => 'N',
            'SORT'    => 100,
            'LANG'    => [
                'ru' => [
                    'NAME'         => 'Каталог',
                    'SECTION_NAME' => 'Разделы',
                    'ELEMENT_NAME' => 'Элементы',
                ],
                'en' => [
                    'NAME'         => 'Catalog',
                    'SECTION_NAME' => 'Sections',
                    'ELEMENT_NAME' => 'Elements',
                ],
            ],
        ]);

        // 2. Сам инфоблок (достаточно ключевых полей, остальное — дефолты)
        $iblockId = $helper->Iblock()->saveIblock([
            'LID'            => 's1',
            'IBLOCK_TYPE_ID' => 'CONTENT_RU',
            'CODE'           => 'VACANCIES',
            'NAME'           => 'Вакансии',
            'ACTIVE'         => 'Y',
            'SORT'           => 500,
        ]);

        if (!$iblockId) {
            return false;
        }

        // 3. Свойства
        // ВАЖНО: в старом файле OFFICE был типа "L" (список).
        // Если твой парсер ждет ID элемента из ИБ 37 — здесь нужно
        // 'PROPERTY_TYPE' => 'E' и 'LINK_IBLOCK_ID' => 37.
        // Ниже оставлен тип "L" как в исходной миграции.
        $properties = [
            [
                'NAME'          => 'Тип занятости',
                'CODE'          => 'ACTIVITY',
                'PROPERTY_TYPE' => 'L',
                'LIST_TYPE'     => 'L',
                'MULTIPLE'      => 'N',
                'VALUES'        => [
                    ['XML_ID' => 'POLN',       'VALUE' => 'Полная занятость'],
                    ['XML_ID' => 'VREMYAN',    'VALUE' => 'Временная занятость'],
                    ['XML_ID' => 'CHATTICH',   'VALUE' => 'Частичная занятость'],
                    ['XML_ID' => 'VECHER',     'VALUE' => 'вечерние часы'],
                    ['XML_ID' => 'NOCH',       'VALUE' => 'в ночные часы'],
                    ['XML_ID' => 'VIHODN',     'VALUE' => 'в выходные дни'],
                    ['XML_ID' => 'LETO',       'VALUE' => 'на летний период'],
                    ['XML_ID' => 'PERIOD',     'VALUE' => 'период'],
                    ['XML_ID' => 'PRAKTIKA',   'VALUE' => 'Проектная'],
                    ['XML_ID' => 'STAJER',     'VALUE' => 'Стажировка'],
                    ['XML_ID' => 'DIPLOM_PRAKT','VALUE' => 'Дипломная практика'],
                ],
            ],
            [
                'NAME'          => 'Сфера деятельности',
                'CODE'          => 'FIELD',
                'PROPERTY_TYPE' => 'L',
                'LIST_TYPE'     => 'L',
                'MULTIPLE'      => 'N',
                'VALUES'        => [
                    ['XML_ID' => '1',  'VALUE' => 'Производство'],
                    ['XML_ID' => '2',  'VALUE' => 'Продажи'],
                    ['XML_ID' => '3',  'VALUE' => 'Маркетинг'],
                    ['XML_ID' => '4',  'VALUE' => 'Экономика и финансы'],
                    ['XML_ID' => '5',  'VALUE' => 'Бухгалтерский учет'],
                    ['XML_ID' => '6',  'VALUE' => 'Управление персоналом'],
                    ['XML_ID' => '7',  'VALUE' => 'Закупки'],
                    ['XML_ID' => '8',  'VALUE' => 'Логистика и транспорт'],
                    ['XML_ID' => '9',  'VALUE' => 'Техническое развитие'],
                    ['XML_ID' => '10', 'VALUE' => 'Инвестиции'],
                    ['XML_ID' => '11', 'VALUE' => 'Информационные технологии'],
                    ['XML_ID' => '12', 'VALUE' => 'Отдел промышленной безопасности, охраны труда и экологии'],
                    ['XML_ID' => '13', 'VALUE' => 'АХО'],
                    ['XML_ID' => '14', 'VALUE' => 'Финансовый анализ'],
                    ['XML_ID' => '15', 'VALUE' => 'Персонал'],
                    ['XML_ID' => '16', 'VALUE' => 'Безопасность'],
                    ['XML_ID' => '17', 'VALUE' => 'Служба развития производственной системы'],
                    ['XML_ID' => '18', 'VALUE' => 'Технический департамент'],
                    ['XML_ID' => '19', 'VALUE' => 'Служба по энергообеспечению и инфраструктуре'],
                ],
            ],
            [
                'NAME'          => 'Комбинат/Офис',
                'CODE'          => 'OFFICE',
                'PROPERTY_TYPE' => 'L',
                'LIST_TYPE'     => 'L',
                'MULTIPLE'      => 'N',
                'VALUES'        => [
                    ['XML_ID' => 'UST_ISHIM',      'VALUE' => 'СВЕЗА Тюмень (Усть-Ишимский филиал)'],
                    ['XML_ID' => 'URAL',           'VALUE' => 'СВЕЗА Уральский'],
                    ['XML_ID' => 'TYUMEN',         'VALUE' => 'СВЕЗА Тюмень'],
                    ['XML_ID' => 'UST_IZHORA',     'VALUE' => 'СВЕЗА Усть-Ижора'],
                    ['XML_ID' => 'NOVATOR',        'VALUE' => 'СВЕЗА Новатор'],
                    ['XML_ID' => 'MANTUROVO',      'VALUE' => 'СВЕЗА Мантурово'],
                    ['XML_ID' => 'KOSTROMA',       'VALUE' => 'СВЕЗА Кострома'],
                    ['XML_ID' => 'TOP_SINYACHIHA', 'VALUE' => 'СВЕЗА Верхняя Синячиха'],
                    ['XML_ID' => 'RESURS',         'VALUE' => 'Свеза Ресурс'],
                ],
            ],
            [
                'NAME'          => 'Электронная почта (e-mail)',
                'CODE'          => 'EMAIL',
                'PROPERTY_TYPE' => 'S',
                'MULTIPLE'      => 'N',
            ],
            [
                'NAME'          => 'Местоположение',
                'CODE'          => 'LOCATION',
                'PROPERTY_TYPE' => 'L',
                'LIST_TYPE'     => 'L',
                'MULTIPLE'      => 'N',
                'VALUES'        => [
                    ['XML_ID' => 'MOSCOW',   'VALUE' => 'Москва'],
                    ['XML_ID' => 'TUMEN',    'VALUE' => 'Тюмень'],
                    ['XML_ID' => 'OMSK',     'VALUE' => 'Усть-Ишим, Омская область'],
                    ['XML_ID' => 'PITER',    'VALUE' => 'Санкт-Петербург'],
                    ['XML_ID' => 'EBURG',    'VALUE' => 'Екатеринбург'],
                    ['XML_ID' => 'KOSTROMA', 'VALUE' => 'Кострома'],
                    ['XML_ID' => 'MANTUROVO','VALUE' => 'Мантурово, Костромская область'],
                    ['XML_ID' => 'NOVATOR',  'VALUE' => 'Новатор, Вологодская область'],
                    ['XML_ID' => 'URALSI',   'VALUE' => 'Уральский, Пермский край'],
                    ['XML_ID' => 'SINYACHIHA','VALUE'=> 'Верхняя Синячиха, Свердловская область'],
                    ['XML_ID' => 'GAMBURG',  'VALUE' => 'Гамбург, Германия'],
                ],
            ],
            [
                'NAME'          => 'Тип вакансии',
                'CODE'          => 'TYPE',
                'PROPERTY_TYPE' => 'L',
                'LIST_TYPE'     => 'L',
                'MULTIPLE'      => 'N',
                'VALUES'        => [
                    ['XML_ID' => 'WORKERS', 'VALUE' => 'Рабочие'],
                    ['XML_ID' => 'SALES',   'VALUE' => 'Продажи'],
                ],
            ],
            [
                'NAME'          => 'Заработная плата',
                'CODE'          => 'SALARY_TYPE',
                'PROPERTY_TYPE' => 'L',
                'LIST_TYPE'     => 'L',
                'MULTIPLE'      => 'N',
                'VALUES'        => [
                    ['XML_ID' => 'AFTER',    'VALUE' => 'ОТ'],
                    ['XML_ID' => 'BEFORE',   'VALUE' => 'ДО'],
                    ['XML_ID' => 'EQUAL',    'VALUE' => '='],
                    ['XML_ID' => 'CONTRACT', 'VALUE' => 'Договорная'],
                ],
            ],
            [
                'NAME'          => 'Заработная плата (значение)',
                'CODE'          => 'SALARY_VALUE',
                'PROPERTY_TYPE' => 'S',
                'MULTIPLE'      => 'N',
            ],
            [
                'NAME'          => 'Требования к соискателю',
                'CODE'          => 'REQUIRE',
                'PROPERTY_TYPE' => 'S',
                'MULTIPLE'      => 'Y',
                'ROW_COUNT'     => 3,
                'COL_COUNT'     => 90,
            ],
            [
                'NAME'          => 'Основные обязанности',
                'CODE'          => 'DUTY',
                'PROPERTY_TYPE' => 'S',
                'MULTIPLE'      => 'Y',
                'ROW_COUNT'     => 3,
                'COL_COUNT'     => 90,
            ],
            [
                'NAME'          => 'Условия работы',
                'CODE'          => 'CONDITIONS',
                'PROPERTY_TYPE' => 'S',
                'MULTIPLE'      => 'Y',
                'ROW_COUNT'     => 3,
                'COL_COUNT'     => 90,
            ],
            [
                'NAME'          => 'График работы',
                'CODE'          => 'SCHEDULE',
                'PROPERTY_TYPE' => 'L',
                'LIST_TYPE'     => 'L',
                'MULTIPLE'      => 'N',
                'VALUES'        => [
                    ['XML_ID' => 'SMEN', 'VALUE' => 'Сменный график'],
                    ['XML_ID' => 'POLN', 'VALUE' => 'Полный день'],
                ],
            ],
            [
                'NAME'          => 'Дата размещения',
                'CODE'          => 'DATE',
                'PROPERTY_TYPE' => 'S',
                'USER_TYPE'     => 'DateTime',
                'MULTIPLE'      => 'N',
            ],
        ];

        foreach ($properties as $property) {
            // Для списков (L) обязательно передаем VALUES
            if ($property['PROPERTY_TYPE'] === 'L' && empty($property['VALUES'])) {
                continue; // защита от пустых списков
            }
            $helper->Iblock()->saveProperty($iblockId, $property);
        }

        // 4. Права (по желанию, но полезно)
        $helper->Iblock()->saveGroupPermissions($iblockId, [
            'administrators' => 'X',
            'everyone'       => 'R',
        ]);

        return true;
    }

    public function down()
    {
        $helper = $this->getHelperManager();

        // Удаляем инфоблок по коду и типу
        $helper->Iblock()->deleteIblockIfExists('VACANCIES', 'CONTENT_RU');
    }
}