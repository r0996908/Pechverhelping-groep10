<?php

/**
 * Eén invoerveld met label, ingevulde waarde en foutmelding. Verwacht $validator en $field:
 *
 * name         naam van het veld, ook het id
 * label        tekst boven het veld
 * type         standaard 'text'; een wachtwoord wordt nooit opnieuw ingevuld
 * maxlength    maximaal aantal tekens (optioneel)
 * minlength    minimaal aantal tekens (optioneel)
 * autocomplete standaard 'off'
 */

$fieldName = $field['name'];
$fieldType = $field['type'] ?? 'text';
$fieldValue = $fieldType === 'password' ? '' : $validator->getValue($fieldName);
?>
<div class="form__field">
    <label for="<?= $fieldName ?>"><?= htmlspecialchars($field['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></label>
    <input
        id="<?= $fieldName ?>"
        name="<?= $fieldName ?>"
        type="<?= $fieldType ?>"
        value="<?= htmlspecialchars($fieldValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
        autocomplete="<?= $field['autocomplete'] ?? 'off' ?>"
        <?= isset($field['maxlength']) ? 'maxlength="' . $field['maxlength'] . '"' : '' ?>
        <?= isset($field['minlength']) ? 'minlength="' . $field['minlength'] . '"' : '' ?>
        aria-describedby="<?= $fieldName ?>-error"
        <?= $validator->hasError($fieldName) ? 'aria-invalid="true"' : '' ?>
        required
    >
    <?php require __DIR__ . '/field-error.php'; ?>
</div>
