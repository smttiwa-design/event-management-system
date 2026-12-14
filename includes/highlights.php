<?php
function render_highlight_slide(array $event): void
{
    $image = event_image_url($event['image_path']);
    ?>
    <span class="lp-slide" data-category="<?= e(strtolower($event['category'])) ?>" data-start="<?= e(event_iso($event['starts_at'])) ?>" data-end="<?= e(event_iso($event['ends_at'])) ?>">
        <span class="lp-thumb">
            <?php if ($image): ?><img src="<?= e($image) ?>" alt="" decoding="async"><?php endif; ?>
            <span class="lp-thumb-cap"><span><?= e($event['category']) ?></span><b>↗</b></span>
        </span>
        <span class="lp-feature-title"><?= e($event['title']) ?></span>
        <?php render_seat_meter($event); ?>
        <span class="lp-card-stat"><?= date('d M · g:i A', strtotime($event['starts_at'])) ?></span>
    </span>
    <?php
}
?>
<aside class="lp-cluster" aria-label="Programme highlights">
    <div class="lp-avatars rv" style="--d:5" aria-hidden="true">
        <?php foreach (['E','V','E','N','T'] as $letter): ?><span class="avatar-chip"><?= $letter ?></span><?php endforeach; ?>
    </div>
    <p class="lp-trust rv" style="--d:6"><?= count($events) ?> events on the programme<br><?= $seats ?> seats, one quiet system</p>
    <div class="lp-cards" data-mode="automatic">
        <?php foreach (array_slice($events, 0, 2) as $offset => $event): ?>
            <a class="lp-card rv" data-slot="<?= $offset + 1 ?>" style="--d:<?= $offset + 7 ?>" href="<?= e(url('event-detail.php?id='.$event['id'])) ?>">
                <span class="lp-card-head" data-phase="<?= e(event_live_state($event)) ?>"><span><?= e(status_label(event_live_state($event))) ?> Event <?= $offset + 1 ?></span></span>
                <?php render_highlight_slide($event); ?>
            </a>
        <?php endforeach; ?>
        <?php foreach ($events as $event): ?>
            <template data-href="<?= e(url('event-detail.php?id='.$event['id'])) ?>"><?php render_highlight_slide($event); ?></template>
        <?php endforeach; ?>
    </div>
</aside>
