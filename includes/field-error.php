<?php

/**
 * De foutmelding onder één veld. Verwacht $validator en $fieldName.
 * Staat altijd in de pagina, zodat js/form.js hem ook kan invullen.
 */

?>
<p class="form__error" id="<?= $fieldName ?>-error" <?= $validator->hasError($fieldName) ? '' : 'hidden' ?>><?= htmlspecialchars($validator->getError($fieldName), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
