<?php $heading = isset($title) ? $title : 'Something went wrong'; ?>
<div class="container">
  <div class="empty-state" style="padding-top:64px">
    <h1><?= e($heading) ?></h1>
    <p class="lede"><?= e(isset($message) ? $message : 'This page could not be built.') ?></p>
    <div class="share-actions">
      <a class="btn" href="<?= e(am_url('/')) ?>">Go to the homepage</a>
      <a class="btn btn-ghost" href="<?= e(am_url('/token')) ?>">Check a token</a>
    </div>
  </div>
</div>
