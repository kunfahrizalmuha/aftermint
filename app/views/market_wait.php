<div class="container">
  <header class="page-head">
    <h1 class="h-row"><?= Display::hi('clock', 'blue') ?>Fetching market data</h1>
    <p class="lede">This page is built from Coingecko market data and the first build is still running. It takes under a minute. This page reloads itself.</p>
    <div class="progress-steps" aria-live="polite"><span class="spin" aria-hidden="true"></span> Reading Coingecko&hellip;</div>
  </header>
</div>
<script>setTimeout(function () { location.reload(); }, 20000);</script>
