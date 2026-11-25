<?php

use Bitrix\Main\Context;
use Bitrix\Main\Text\HtmlFilter;
use Bitrix\Main\Web\Cookie;

require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/header.php");

/**
 * @global CMain $APPLICATION
 */

$APPLICATION->SetTitle("О мероприятиях");

$context = Context::getCurrent();
$request = $context->getRequest();
$site = $context->getSiteObject();

// $lastVisit = $request->getCookie("LAST_VISIT");

// $cookie = new Cookie('LAST_VISIT', (string)time(), time()+1000*(60*3));
// $context->getResponse()->addCookie($cookie);
?>


<p class="events-lead">
    Вводный абзац Lorem ipsum dolor sit amet consectetur.
</p>

<p>Пролог о мероприятиях Lorem ipsum dolor sit amet consectetur adipisicing elit. Voluptates esse debitis aliquid quis. Accusantium, doloribus.</p>

<p>Эпилог о мероприятиях Lorem ipsum dolor sit amet consectetur adipisicing elit. Nam nostrum velit soluta quis, pariatur reiciendis!</p>

<?php



require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/footer.php");
?>