<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentDescription = [
    "NAME" => GetMessage("MY_NEWS_BYTYPE_NAME"),
    "DESCRIPTION" => GetMessage("MY_NEWS_BYTYPE_DESCRIPTION"),
    "SORT" => 20,
    "CACHE_PATH" => "Y",
    "PATH" => [
        "ID" => "content",
        "CHILD" => [
            "ID" => "news",
            "NAME" => GetMessage("MY_NEWS_BYTYPE_NEWS"),
            "SORT" => 10,
            "CHILD" => [
                "ID" => "my_news_bytype",
            ],
        ],
    ],
];
