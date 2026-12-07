<div class="section-head"><div><h2 class="h-row"><?= Display::hi('calendar', 'gray') ?>Every launch day</h2><p>Final notes use the full census, measured three days after launch. Early reads cover the days since and fill in through the day.</p></div></div>
<ul class="list-plain feed day-list">
  <?php foreach (array_reverse($days) as $d => $v): ?>
    <li>
      <a class="grow row-link" href="<?= e(am_url('/daily/' . $d)) ?>"<?= $d === $date ? ' aria-current="page"' : '' ?>><?= e(in_array(Pages::dayLabel($d), array('Today', 'Yesterday'), true) ? Pages::dayLabel($d) . ', ' . gmdate('M j', strtotime($d)) : gmdate('l, M j', strtotime($d))) ?></a>
      <span class="chip <?= $v['status'] === 'final' ? 'chip-plain' : 'chip-warn' ?>"><?= $v['status'] === 'final' ? 'Final' : 'Early read' ?></span>
      <span class="age"><?= fmt_int($v['n']) ?> launches</span>
      <span class="age hide-sm"><?= $v['half_life'] !== null ? 'half-life ' . e(fmt_dur($v['half_life'])) : '' ?></span>
    </li>
  <?php endforeach; ?>
</ul>
