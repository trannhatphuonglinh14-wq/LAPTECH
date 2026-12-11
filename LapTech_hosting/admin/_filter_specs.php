<?php foreach (['cpu' => ['CPU', 'CPU'], 'ram' => ['RAM', 'RAMGB'], 'storage' => ['Ổ cứng', 'OCungGB']] as $key => [$label, $column]): ?>
    <div class="form-group">
        <label for="spec-<?= e($key) ?>"><?= e($label) ?></label>
        <select id="spec-<?= e($key) ?>" class="form-select" name="<?= e($key) ?>">
            <option value="">Chưa xác định</option>
            <?php foreach ($filterOptions[$key] as $value => $name): ?>
                <option value="<?= e((string) $value) ?>" <?= (string) ($specValues[$column] ?? '') === (string) $value ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
<?php endforeach; ?>
