<div class="container">
  <header class="page-head">
    <p class="meta-line"><span class="chip chip-plain"><?= Display::icon('users') ?>Research</span><span>Saved only in this browser</span></p>
    <h1 class="h-row"><?= Display::hi('trophy', 'green') ?>Your Solana watchlist</h1>
    <p class="lede">Pick the tokens you follow. Each card shows its price, how it did against SOL, how far it is from its high and one line on what that means. Nothing is sent anywhere: the list lives in this browser.</p>
  </header>
  <form class="cmp-form" id="wl-form" onsubmit="return false">
    <label class="sr-only" for="wl-add">Add a token</label>
    <input class="input" id="wl-add" list="wl-list" placeholder="Add a token: type a name or symbol" autocomplete="off">
    <datalist id="wl-list"><?php foreach ($data['universe'] as $u): ?><option value="<?= e($u['symbol'] . ' - ' . $u['name']) ?>" data-id="<?= e($u['id']) ?>"></option><?php endforeach; ?></datalist>
    <button class="btn" type="button" id="wl-add-btn"><?= Display::icon('check') ?>Add</button>
  </form>
  <p class="small muted" id="wl-note" aria-live="polite"></p>
  <div class="wl-grid" id="wl-grid" aria-live="polite"></div>
  <p class="figure-foot"><span>Prices from Coingecko through Aftermint's API, refreshed every 30 minutes.</span><span><?= Display::attribution() ?></span></p>
</div>
<script type="application/json" id="am-data"><?= json_encode(array('sol30' => $data['sol30'], 'universe' => $data['universe']), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
