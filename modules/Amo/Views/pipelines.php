<select aria-label="Воронка" onchange="location.href=this.value">
    <?php $local = \Modules\Amo\Services\Bridge::stages(\Modules\Crm\Services\Deals::stages(), 'local'); ?>
    <?php foreach ([''=>'Все воронки'] + ($local ? ['local'=>'Локальная'] : []) + array_map(fn($p)=>$p['name'], $groups) as $key=>$name): ?>
        <option value="<?= esc($url(['pipeline'=>$key] + array_diff_key($base,['stage'=>1,'pipeline'=>1])), 'attr') ?>" <?= (string)$key === ($f['pipeline'] ?? '') ? 'selected' : '' ?>><?= esc($name) ?></option>
    <?php endforeach ?>
</select>
