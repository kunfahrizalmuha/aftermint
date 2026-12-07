<details class="acc acc-inline rp-help">
  <summary><?= Display::icon('help') ?>Why are the newest days <span class="rp-tag">early</span>?</summary>
  <div class="acc-body">
    <p>Aftermint judges every token three days after launch: did it ever trade again, is it still trading, did it graduate. A day can only be final once its last launches are three days old, so the final census of a day arrives 72 hours after the day ends (UTC). Until then you see an <b>early read</b>: every launch looked at about two hours after it happened, with launch counts, the busiest launchpads and how many still traded in their second hour. A day that is partly measured shows how much is final, for example <span class="rp-tag">71% final</span>.</p>
    <?php if (!empty($schedule)): ?>
      <p><b>When each day turns final:</b> <?= implode(' &middot; ', array_map(function ($x) { return e($x[0]) . ' ' . e($x[1]); }, $schedule)) ?>.</p>
    <?php endif; ?>
  </div>
</details>
