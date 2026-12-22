<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}
/** @var array $arParams */
/** @var array $arResult */
/** @global CMain $APPLICATION */
/** @global CUser $USER */
/** @var CBitrixComponentTemplate $this */
/** @var string $templateFolder */
/** @var string $componentPath */
/** @var CBitrixComponent $component */

$this->setFrameMode(true);
?>
<div class="news-by-type">
<?php foreach ($arResult["ITEMS"] as $iblockId => $arItems): ?>
    <?php if (empty($arItems)) { continue; } ?>
    <?php $iblock = $arResult["IBLOCKS"][$iblockId] ?? null; ?>
    <section class="news-by-type__iblock" data-iblock-id="<?= (int)$iblockId ?>">
        <?php if ($iblock && !empty($iblock["NAME"])): ?>
            <h2 class="news-by-type__title"><?= htmlspecialcharsbx($iblock["NAME"]) ?></h2>
        <?php endif; ?>
        <?php foreach ($arItems as $arItem): ?>
            <?php
            $this->AddEditAction(
                $arItem["ID"],
                $arItem["EDIT_LINK"],
                CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_EDIT")
            );
            $this->AddDeleteAction(
                $arItem["ID"],
                $arItem["DELETE_LINK"],
                CIBlock::GetArrayByID($arItem["IBLOCK_ID"], "ELEMENT_DELETE"),
                ["CONFIRM" => GetMessage("CT_BNL_ELEMENT_DELETE_CONFIRM")]
            );
            ?>
            <article class="news-item" id="<?= $this->GetEditAreaId($arItem["ID"]) ?>">
                <?php if ($arParams["DISPLAY_PICTURE"] !== "N" && is_array($arItem["PREVIEW_PICTURE"])): ?>
                    <?php if (!$arParams["HIDE_LINK_WHEN_NO_DETAIL"] || (!empty($arItem["DETAIL_TEXT"]) && $arResult["USER_HAVE_ACCESS"])): ?>
                        <a href="<?= htmlspecialcharsbx($arItem["DETAIL_PAGE_URL"]) ?>">
                            <img
                                class="preview_picture"
                                src="<?= htmlspecialcharsbx($arItem["PREVIEW_PICTURE"]["SRC"]) ?>"
                                width="<?= (int)$arItem["PREVIEW_PICTURE"]["WIDTH"] ?>"
                                height="<?= (int)$arItem["PREVIEW_PICTURE"]["HEIGHT"] ?>"
                                alt="<?= htmlspecialcharsbx($arItem["PREVIEW_PICTURE"]["ALT"]) ?>"
                                title="<?= htmlspecialcharsbx($arItem["PREVIEW_PICTURE"]["TITLE"]) ?>"
                            />
                        </a>
                    <?php else: ?>
                        <img
                            class="preview_picture"
                            src="<?= htmlspecialcharsbx($arItem["PREVIEW_PICTURE"]["SRC"]) ?>"
                            width="<?= (int)$arItem["PREVIEW_PICTURE"]["WIDTH"] ?>"
                            height="<?= (int)$arItem["PREVIEW_PICTURE"]["HEIGHT"] ?>"
                            alt="<?= htmlspecialcharsbx($arItem["PREVIEW_PICTURE"]["ALT"]) ?>"
                            title="<?= htmlspecialcharsbx($arItem["PREVIEW_PICTURE"]["TITLE"]) ?>"
                        />
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($arParams["DISPLAY_DATE"] !== "N" && $arItem["DISPLAY_ACTIVE_FROM"] !== ""): ?>
                    <span class="news-date-time"><?= htmlspecialcharsbx($arItem["DISPLAY_ACTIVE_FROM"]) ?></span>
                <?php endif; ?>

                <?php if ($arParams["DISPLAY_NAME"] !== "N" && $arItem["NAME"] !== ""): ?>
                    <?php if (!$arParams["HIDE_LINK_WHEN_NO_DETAIL"] || (!empty($arItem["DETAIL_TEXT"]) && $arResult["USER_HAVE_ACCESS"])): ?>
                        <a href="<?= htmlspecialcharsbx($arItem["DETAIL_PAGE_URL"]) ?>">
                            <b><?= htmlspecialcharsbx($arItem["NAME"]) ?></b>
                        </a>
                    <?php else: ?>
                        <b><?= htmlspecialcharsbx($arItem["NAME"]) ?></b>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($arParams["DISPLAY_PREVIEW_TEXT"] !== "N" && $arItem["PREVIEW_TEXT"] !== ""): ?>
                    <div class="news-item__preview-text"><?= $arItem["PREVIEW_TEXT"] ?></div>
                <?php endif; ?>

                <?php foreach ($arItem["FIELDS"] as $code => $value): ?>
                    <small>
                        <?= GetMessage("IBLOCK_FIELD_" . $code) ?>:&nbsp;<?= htmlspecialcharsbx($value) ?>
                    </small><br />
                <?php endforeach; ?>

                <?php foreach ($arItem["DISPLAY_PROPERTIES"] as $property): ?>
                    <small>
                        <?= htmlspecialcharsbx($property["NAME"]) ?>:&nbsp;
                        <?php if (is_array($property["DISPLAY_VALUE"])): ?>
                            <?= implode("&nbsp;/&nbsp;", $property["DISPLAY_VALUE"]) ?>
                        <?php else: ?>
                            <?= $property["DISPLAY_VALUE"] ?>
                        <?php endif; ?>
                    </small><br />
                <?php endforeach; ?>
            </article>
        <?php endforeach; ?>
    </section>
<?php endforeach; ?>
</div>
