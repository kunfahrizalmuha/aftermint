<div class="container">
  <div class="empty-state" style="padding-top:64px">
    <p class="meta-line"><span class="dot-live dot-stale" aria-hidden="true"></span>Census warming up</p>
    <h1>The first launch windows are still being measured</h1>
    <p class="lede">Aftermint measures every launch once it is three days old. <?php if (!empty($due)): ?><?= fmt_int($due) ?> fifteen-minute windows are waiting to be measured right now.<?php else: ?>The collector is building the first summary.<?php endif; ?> This page fills in by itself as they finish.</p>
    <div class="panel" style="max-width:520px">
      <ul class="loading-steps" aria-live="polite">
        <li class="done"><span class="ic"></span>Connected to Coingecko onchain data</li>
        <li><span class="ic"><span class="spin"></span></span>Measuring launch windows that are at least 72 hours old</li>
        <li class="wait"><span class="ic"></span>Building survival curves</li>
      </ul>
    </div>
    <p class="small muted">Meanwhile the <a href="<?= e(am_url('/token')) ?>">token check</a> and <a href="<?= e(am_url('/wallet')) ?>">wallet check</a> already work, and <a href="<?= e(am_url('/methodology')) ?>">the methodology</a> explains what is being measured.</p>
  </div>
</div>
<script>setTimeout(function () { location.reload(); }, 60000);</script>
