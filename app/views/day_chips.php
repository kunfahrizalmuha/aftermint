<?php /** @var array $days @var string $date */ ?>
<nav class="range-picker day-chips" aria-label="Pick a launch day">
  <?php foreach (array_reverse($days) as $d => $v): ?>
    <?php $fi = $v['status'] === 'early' ? Pages::finalInfo($d, isset($v['final_slices']) ? $v['final_slices'] : 0) : null; ?>
    <a href="<?= e(am_url('/daily/' . $d)) ?>"<?= $d === $date ? ' aria-current="page"' : '' ?> title="<?= e($fi ? $fi['title'] : gmdate('l, F j', strtotime($d)) . ': final census, ' . fmt_int($v['n']) . ' launches') ?>"><?= e(Pages::dayLabel($d)) ?><?php if ($fi): ?><span class="rp-tag"><?= e($fi['tag']) ?></span><?php endif; ?></a>
  <?php endforeach; ?>
</nav>
<?php
$schedule = array();
foreach (array_reverse($days) as $d => $v) {
    if ($v['status'] === 'early') {
        $fi = Pages::finalInfo($d, isset($v['final_slices']) ? $v['final_slices'] : 0);
        $schedule[] = array(Pages::dayLabel($d), $fi['when']);
    }
}
if ($schedule) {
    echo View::render('early_help', array('schedule' => $schedule));
}
?>
