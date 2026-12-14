<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$listState = $listState ?? ['q'=>'','status'=>'','category'=>'','start_date'=>'','end_date'=>'','sort'=>'','dir'=>'asc'];
$listStatuses = $listStatuses ?? [];
$listCategories = $listCategories ?? [];
$sortOptions = $listSortOptions ?? [];
?>
<form class="server-list-controls" method="GET" action="<?= $escape(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/') ?>">
    <label>Recherche <input type="search" name="q" value="<?= $escape($listState['q']) ?>" maxlength="200" placeholder="Rechercher…" data-search-debounce></label>
    <?php if ($listStatuses): ?><label>Statut <select name="status"><option value="">Tous</option><?php foreach ($listStatuses as $option): ?><option value="<?= $escape($option) ?>" <?= $listState['status'] === (string) $option ? 'selected' : '' ?>><?= $escape($option) ?></option><?php endforeach; ?></select></label><?php endif; ?>
    <?php if ($listCategories): ?><label>Catégorie <select name="category"><option value="">Toutes</option><?php foreach ($listCategories as $option): ?><option value="<?= $escape($option) ?>" <?= $listState['category'] === (string) $option ? 'selected' : '' ?>><?= $escape($option) ?></option><?php endforeach; ?></select></label><?php endif; ?>
    <?php if (!empty($listHasDate)): ?><label>Du <input type="date" name="start_date" value="<?= $escape($listState['start_date']) ?>"></label>
    <label>Au <input type="date" name="end_date" value="<?= $escape($listState['end_date']) ?>"></label><?php endif; ?>
    <?php if ($sortOptions): ?><label>Trier par <select name="sort"><option value="">Ordre par défaut</option><?php foreach ($sortOptions as $key => $label): ?><option value="<?= $escape($key) ?>" <?= $listState['sort'] === (string) $key ? 'selected' : '' ?>><?= $escape($label) ?></option><?php endforeach; ?></select></label><label>Sens <select name="dir"><option value="asc" <?= $listState['dir'] === 'asc' ? 'selected' : '' ?>>Croissant</option><option value="desc" <?= $listState['dir'] === 'desc' ? 'selected' : '' ?>>Décroissant</option></select></label><?php endif; ?>
    <button class="btn btn-primary btn-small" type="submit">Appliquer</button>
    <a class="btn btn-secondary btn-small" href="<?= $escape(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/') ?>">Réinitialiser</a>
</form>
<script src="/js/list-controls.js" defer></script>
