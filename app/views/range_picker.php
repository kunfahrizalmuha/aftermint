<?php /** @var array $options @var string $selected */ ?>
<div class="range-picker" role="group" aria-label="Pick a launch day or range" data-range-switch>
  <?php foreach ($options as $o): ?>
    <?php if ($o['key'] === 'week'): ?><span class="rp-sep" aria-hidden="true"></span><?php endif; ?>
    <button type="button" data-range="<?= e($o['key']) ?>" data-kind="<?= e($o['kind']) ?>" aria-pressed="<?= $o['key'] === $selected ? 'true' : 'false' ?>" title="<?= e($o['title']) ?>"><?= e($o['label']) ?><?php if ($o['kind'] === 'early'): ?><span class="rp-tag"><?= e(isset($o['tag']) ? $o['tag'] : 'early') ?></span><?php endif; ?></button>
  <?php endforeach; ?>
</div>
<?php
$schedule = array();
foreach ($options as $o) {
    if ($o['kind'] === 'early' && isset($o['when'])) {
        $schedule[] = array($o['label'], $o['when']);
    }
}
if ($schedule) {
    echo View::render('early_help', array('schedule' => $schedule));
}
?>
