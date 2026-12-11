<?php
// Two category tabs, quick links, and optional advanced filters. All links use validated PHP state.
$kind = $filters['kind'];
$browseQuery = laptech_browse_query($filters, $q);
$brands = laptech_browse_brands($catalog, $kind, $managedBrands ?? null);
$menuOptions = laptech_category_menu_data($activeCategories, $catalog, $managedBrands ?? null);
$needIcons = ['office' => '💼', 'gaming' => '🎮', 'portable' => '🪶', 'graphics' => '🎨'];
$typeImages = ['Chuột' => 'mouse.svg', 'Bàn phím' => 'keyboard.svg', 'Tai nghe' => 'headset.svg'];
$accessoryRows = laptech_browse_accessory_rows($catalog, $menuOptions['accessories'], $filters, $managedBrands ?? null);
$advancedGroups = [];
$priceCap = max(1, (int) ($options['price_ceiling'][$kind] ?? 0));
$priceLow = $filters['price_min'] ?? 0;
$priceHigh = $filters['price_max'] ?? max($priceCap, $priceLow);
$sliderCap = max($priceCap, $priceLow, $priceHigh);
$priceActive = $filters['price_min'] !== null || $filters['price_max'] !== null || $filters['price'];
if ($kind === 'laptop' || ($kind === 'all' && ($filters['cpu'] || $filters['ram'] || $filters['storage'] || $filters['need']))) {
    $advancedGroups += ['cpu' => 'CPU', 'ram' => 'RAM', 'storage' => 'Ổ cứng'];
}
if ($kind === 'all' && $filters['need']) $advancedGroups['need'] = 'Nhu cầu sử dụng';
$advancedCount = (int) $filters['in_stock'];
foreach ($advancedGroups as $group => $_) $advancedCount += count($filters[$group]);
?>
<nav class="catalog-tabs" aria-label="Nhóm sản phẩm">
    <?php foreach (['laptop' => 'Laptop', 'accessory' => 'Phụ kiện'] as $key => $label): ?>
        <a class="catalog-tab <?= $kind === $key ? 'is-active' : '' ?>" href="<?= e(filter_url(laptech_browse_reset($key, $q))) ?>" <?= $kind === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
<?php if ($q !== '' && $kind !== 'all'): ?>
    <a class="catalog-global-link" href="<?= e(filter_url(laptech_browse_reset('all', $q))) ?>">← Tất cả kết quả tìm kiếm</a>
<?php elseif ($kind === 'all'): ?>
    <div class="catalog-global-label">Đang xem cả Laptop và Phụ kiện</div>
<?php endif; ?>

<?php if ($kind === 'laptop'): ?>
    <div class="catalog-quick-grid" aria-label="Chọn theo nhu cầu">
        <?php foreach ($options['need'] as $key => $label): $on = in_array($key, $filters['need'], true); ?>
            <a class="catalog-quick-tile <?= $on ? 'is-active' : '' ?>" href="<?= e(filter_url(laptech_browse_toggle($filters, 'need', [$key], $q))) ?>" aria-label="<?= e(($on ? 'Bỏ ' : 'Chọn ') . $label) ?>">
                <span class="quick-icon" aria-hidden="true"><?= e($needIcons[$key]) ?></span><span><?= e($label) ?></span><?php if ($on): ?><span class="quick-check" aria-hidden="true">✓</span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
<?php elseif ($kind === 'accessory' && $menuOptions['accessories']): ?>
    <div class="catalog-quick-grid accessory-quick-grid" aria-label="Chọn loại phụ kiện">
        <?php foreach ($menuOptions['accessories'] as $label => $ids): $on = !array_diff(array_map('strval', $ids), $filters['accessory']); ?>
            <a class="catalog-quick-tile <?= $on ? 'is-active' : '' ?>" href="<?= e(filter_url(laptech_browse_toggle($filters, 'accessory', $ids, $q, $options))) ?>" aria-label="<?= e(($on ? 'Bỏ ' : 'Chọn ') . $label) ?>">
                <img src="<?= e(url('images/' . $typeImages[$label])) ?>" alt="" class="quick-type-image"><span><?= e($label) ?></span><?php if ($on): ?><span class="quick-check" aria-hidden="true">✓</span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($kind === 'accessory'): ?>
    <div class="catalog-scoped-brands">
        <?php foreach ($accessoryRows as $label => $rowBrands): ?>
            <div class="catalog-scoped-brand-row">
                <span class="catalog-brand-heading"><?= e($label) ?>:</span>
                <div class="catalog-brand-list" aria-label="<?= e('Thương hiệu ' . $label) ?>">
                    <?php foreach ($rowBrands as $key => $brand): $on = in_array($key, $filters['accessory_brand'], true); ?>
                        <a class="catalog-brand-pill <?= $on ? 'is-active' : '' ?>" href="<?= e(filter_url(laptech_browse_toggle($filters, 'accessory_brand', [$key], $q))) ?>" aria-label="<?= e(($on ? 'Bỏ ' : 'Chọn ') . $label . ': ' . $brand) ?>"><?= e($brand) ?><?= $on ? ' ✓' : '' ?></a>
                    <?php endforeach; ?>
                    <?php if (!$rowBrands): ?><span class="meta">Chưa có thương hiệu</span><?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        <div class="catalog-accessory-footer">
            <?php if (!$accessoryRows): ?><span class="meta">Chọn loại phụ kiện để xem các thương hiệu tương ứng.</span><?php endif; ?>
            <a class="catalog-view-all" href="<?= e(filter_url(laptech_browse_reset($kind))) ?>">Xem tất cả <span aria-hidden="true">›</span></a>
        </div>
    </div>
<?php else: ?>
    <div class="catalog-brands-row">
        <div class="catalog-brand-list" aria-label="Chọn thương hiệu">
            <?php foreach ($brands as $key => $label): $on = in_array((string) $key, $filters['brand'], true); ?>
                <a class="catalog-brand-pill <?= $on ? 'is-active' : '' ?>" href="<?= e(filter_url(laptech_browse_toggle($filters, 'brand', [(string) $key], $q))) ?>" aria-label="<?= e(($on ? 'Bỏ hãng ' : 'Chọn hãng ') . $label) ?>"><?= e($label) ?><?= $on ? ' ✓' : '' ?></a>
            <?php endforeach; ?>
            <?php if (!$brands): ?><span class="meta">Chưa có thương hiệu trong danh mục này</span><?php endif; ?>
        </div>
        <a class="catalog-view-all" href="<?= e(filter_url(laptech_browse_reset($kind))) ?>">Xem tất cả <span aria-hidden="true">›</span></a>
    </div>
<?php endif; ?>

<div class="catalog-toolbar">
    <details class="catalog-price" id="catalog-price">
        <summary class="catalog-tool-button <?= $priceActive ? 'is-active' : '' ?>"><svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M9 8h6m-3-2v12m-3-7h6m-6 4h6"/></svg> Xem theo giá<?= $priceActive ? ' ✓' : '' ?> <span class="catalog-tool-chevron" aria-hidden="true">⌄</span></summary>
        <form id="catalog-price-form" class="catalog-price-popover" method="get" action="<?= e(url('index.php#san-pham')) ?>" data-cap="<?= $sliderCap ?>">
            <?php laptech_browse_hidden($browseQuery, ['price', 'price_min', 'price_max']); ?>
            <p class="catalog-price-title">Hãy chọn mức giá phù hợp với bạn</p>
            <div class="catalog-price-fields">
                <label><span class="price-field-label">Từ</span><span class="catalog-price-input-wrap"><input type="text" inputmode="numeric" name="price_min" id="price-min" value="<?= e(number_format($priceLow, 0, ',', '.')) ?>" maxlength="17" aria-label="Giá tối thiểu (đồng)"><span>₫</span></span></label>
                <span class="catalog-price-dash" aria-hidden="true">–</span>
                <label><span class="price-field-label">Đến</span><span class="catalog-price-input-wrap"><input type="text" inputmode="numeric" name="price_max" id="price-max" value="<?= e(number_format($priceHigh, 0, ',', '.')) ?>" maxlength="17" aria-label="Giá tối đa (đồng)"><span>₫</span></span></label>
            </div>
            <div class="catalog-price-slider" id="catalog-price-slider" hidden>
                <div class="catalog-price-track" aria-hidden="true"><div id="catalog-price-fill"></div></div>
                <input type="range" min="0" max="<?= $sliderCap ?>" step="1" value="<?= $priceLow ?>" id="price-range-min" aria-label="Kéo giá tối thiểu">
                <input type="range" min="0" max="<?= $sliderCap ?>" step="1" value="<?= $priceHigh ?>" id="price-range-max" aria-label="Kéo giá tối đa">
            </div>
            <div class="catalog-price-actions"><button type="button" id="catalog-price-close" class="btn btn-outline btn-sm" hidden>Đóng</button><button type="submit" class="btn btn-primary btn-sm">Xem kết quả</button></div>
        </form>
    </details>
    <details class="catalog-advanced" id="catalog-advanced">
        <summary class="catalog-tool-button"><svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 6h16M7 12h10M10 18h4"/><circle cx="8" cy="6" r="2" fill="white"/><circle cx="15" cy="12" r="2" fill="white"/></svg> Bộ lọc<?= $advancedCount ? ' (' . $advancedCount . ')' : '' ?> <span class="catalog-tool-chevron" aria-hidden="true">⌄</span></summary>
        <form id="product-filter-form" class="catalog-advanced-form" method="get" action="<?= e(url('index.php#san-pham')) ?>">
            <?php laptech_browse_hidden($browseQuery, array_merge(array_keys($advancedGroups), ['in_stock'])); ?>
            <div class="catalog-advanced-groups">
                <fieldset><legend>Trạng thái</legend><label class="catalog-detail-choice"><input type="checkbox" name="in_stock" value="1" <?= $filters['in_stock'] ? 'checked' : '' ?>> Sẵn hàng</label></fieldset>
                <?php foreach ($advancedGroups as $group => $label): ?>
                    <fieldset><legend><?= e($label) ?></legend>
                        <div class="catalog-detail-options">
                            <?php foreach ($options[$group] as $value => $choiceLabel): ?>
                                <label class="catalog-detail-choice"><input type="checkbox" name="<?= e($group) ?>[]" value="<?= e((string) $value) ?>" <?= in_array((string) $value, $filters[$group], true) ? 'checked' : '' ?>> <?= e($choiceLabel) ?></label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                <?php endforeach; ?>
            </div>
            <div class="catalog-advanced-actions"><button type="submit" class="btn btn-primary btn-sm">Áp dụng</button><a class="catalog-clear" href="<?= e(filter_url($resetQuery)) ?>">Bỏ chọn tất cả</a></div>
        </form>
    </details>
    <form id="catalog-sort-form" class="catalog-sort-form" method="get" action="<?= e(url('index.php#san-pham')) ?>">
        <?php laptech_browse_hidden($browseQuery, ['sort']); ?>
        <label for="catalog-sort">Sắp xếp:</label>
        <select id="catalog-sort" name="sort" aria-label="Sắp xếp sản phẩm">
            <?php foreach ($options['sort'] as $key => $label): ?><option value="<?= e($key) ?>" <?= $filters['sort'] === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
        <noscript><button type="submit" class="btn btn-outline btn-sm">Sắp xếp</button></noscript>
    </form>
</div>
