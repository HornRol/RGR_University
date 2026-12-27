<footer>
    <?php if ($canEdit): ?>
        <button type="submit" form="selection" formaction="../../create_edit/html/create_edit.php" name="type" value="edit">Редагувати</button>
    <?php endif; ?>

    <?php if ($canDelete): ?>
        <button type="submit" form="selection" name="type" value="confirm_delete">Видалити</button>
    <?php endif; ?>

    <?php if ($canEdit): ?>
        <a href="../../create_edit/html/create_edit.php">Додати</a>
    <?php endif; ?>

    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="<?= h($previousUrl) ?>">&laquo; Попередня</a>
        <?php endif; ?>

        <span> Сторінка <?= (int)$page ?> з <?= (int)$allpages ?> </span>

        <?php if ($page < $allpages): ?>
            <a href="<?= h($nextUrl) ?>">Наступна &raquo;</a>
        <?php endif; ?>
    </div>
</footer>
