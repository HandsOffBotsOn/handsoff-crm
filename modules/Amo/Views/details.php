<details class="card-block">
    <summary>amoCRM · №<?= (int)$row['id'] ?></summary>
    <?php foreach ($contacts as $person): ?>
        <p><a href="/app/contacts/<?= (int)$person->id ?>"><?= esc($person->name) ?></a></p>
    <?php endforeach ?>
    <?php foreach ($row['custom_fields_values'] ?? [] as $field): ?>
        <?php foreach ($field['values'] as $entry): ?>
            <p><span class="dim"><?= esc($field['field_name']) ?></span>
                <?= esc(is_scalar($entry['value']) ? (string)$entry['value'] : json_encode($entry['value'], JSON_UNESCAPED_UNICODE)) ?></p>
        <?php endforeach ?>
    <?php endforeach ?>
</details>
