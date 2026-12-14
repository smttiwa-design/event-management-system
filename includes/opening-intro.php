<dialog class="opening-intro" aria-label="Peacock introduction">
    <video muted playsinline preload="auto" src="<?= e(url('assets/media/hero.mp4')) ?>" aria-hidden="true"></video>
    <button type="button" class="intro-start" hidden>▶ Play intro</button>
    <button type="button" class="intro-skip">Skip intro</button>
</dialog>
<script src="<?= e(url('assets/js/opening-intro.js?v=1')) ?>"></script>
