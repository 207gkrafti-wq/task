<?php

use Bitrix\Main\Page\Asset;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/**
 * @global CMain $APPLICATION
 */

Asset::getInstance()->addCss('SITE_TEMPLATE_PATH' . '/css/events.css');
Asset::getInstance()->addJs('SITE_TEMPLATE_PATH' . '/js/events.js');
Asset::getInstance()->addString('<meta name="viewport" content="width=device-width, initial-scale=1">');
?>
<!DOCTYPE html>
<html lang="<?= LANGUAGE_ID ?>">

<head>
    <?php $APPLICATION->ShowHead(); ?>
    <title><?php $APPLICATION->ShowTitle(); ?></title>
</head>

<body>
    <?php $APPLICATION->ShowPanel(); ?>
    <header class="events-header">
        <a class="events-header__logo" href="<?= SITE_DIR ?>events/">Мероприятия</a>
        <? $APPLICATION->IncludeComponent(
            "bitrix:menu",
            "events_top",
            [
                "ALLOW_MULTI_SELECT" => "N",
                "CHILD_MENU_TYPE" => "",
                "DELAY" => "N",
                "MAX_LEVEL" => "1",
                "MENU_CACHE_GET_VARS" => [
                    0 => "",
                ],
                "MENU_CACHE_TIME" => "3600",
                "MENU_CACHE_TYPE" => "N",
                "MENU_CACHE_USE_GROUPS" => "Y",
                "ROOT_MENU_TYPE" => "top",
                "USE_EXT" => "N"
            ],
            false
        ); ?>
        <div class="events-header__contacts">
            <?php $APPLICATION->IncludeComponent(
                'bitrix:main.include',
                '',
                [
                    'AREA_FILE_SHOW' => 'file',
                    'PATH' => SITE_DIR . 'include/contacts.php',
                ]
            ); ?>
        </div>
    </header>
    <main class="events-main">

        <? $APPLICATION->IncludeComponent(
            "bitrix:breadcrumb",
            "",
            array(
                "PATH" => "",
                "SITE_ID" => "s1",
                "START_FROM" => "0"
            )
        ); ?>

        <h1><?php $APPLICATION->ShowTitle(false); ?></h1>

        <? $APPLICATION->IncludeComponent(
            "bitrix:main.include",
            "",
            array(
                "AREA_FILE_RECURSIVE" => "Y",
                "AREA_FILE_SHOW" => "sect",
                "AREA_FILE_SUFFIX" => "notice",
                "EDIT_TEMPLATE" => ""
            )
        ); ?>
        <? $APPLICATION->IncludeComponent(
            "bitrix:menu",
            "events_left",
            [
                "ALLOW_MULTI_SELECT" => "N",
                "CHILD_MENU_TYPE" => "",
                "DELAY" => "N",
                "MAX_LEVEL" => "1",
                "MENU_CACHE_GET_VARS" => [],
                "MENU_CACHE_TIME" => "3600",
                "MENU_CACHE_TYPE" => "N",
                "MENU_CACHE_USE_GROUPS" => "Y",
                "ROOT_MENU_TYPE" => "left",
                "USE_EXT" => "N",
                "COMPONENT_TEMPLATE" => "events_left"
            ],
            false
        ); ?>
        <h2 class="events-header__slogan">Записывайтесь на мероприятия</h2>