<!-- Sync Results Tabs (selalu dirender; JS menampilkan saat sync berlangsung, PHP menampilkan setelah selesai) -->
<div class="col-lg-12" style="margin-top: 20px;<?php if(!$has_sync_data) echo 'display:none;'; ?>" id="sync-results-tabs">
  <div class="modern-tabs-container">
    <?php include __DIR__.'/sync-results-tabs-header.php'; ?>
    <?php include __DIR__.'/sync-results-tabs-panes.php'; ?>
  </div>
</div>
