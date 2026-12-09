<!-- Tab Headers -->
<?php
$th_ss=0; foreach(($logSync['local2server']??[]) as $v){$th_ss+=count($v['id_success'])+count($v['id_failed']);}
$th_rs=0; foreach(($logSync['server2local']??[]) as $v){$th_rs+=count($v['id_success'])+count($v['id_failed']);}
$th_fs=0; foreach(($logSync['ref2local']??[]) as $v){$th_fs+=count($v['id_success'])+count($v['id_failed']);}
$th_stbl=count($logSync['local2server']??[]); $th_rtbl=count($logSync['server2local']??[]); $th_ftbl=count($logSync['ref2local']??[]);
?>
<div class="modern-tabs-header" id="sync-results-tabs-header">
  <button type="button" class="modern-tab-btn <?php if($active_tab==='tab-sent') echo 'active'; ?>" data-tab="tab-sent">
    <div class="tab-icon">&#128228;</div>
    <div class="tab-content">
      <span class="tab-title">Data Dikirim</span>
      <span class="tab-subtitle"><?php if($has_sync_data): ?><?= $th_stbl ?> tabel &middot; <?= number_format($th_ss,0,'.','.') ?> data<?php else: ?>Upload ke Server<?php endif; ?></span>
    </div>
    <div class="tab-status" id="status-sent">
      <?php if($has_sync_data): ?><span class="status-complete">&#10003;</span><?php else: ?><div class="status-loader"></div><?php endif; ?>
    </div>
  </button>
  <button type="button" class="modern-tab-btn <?php if($active_tab==='tab-received') echo 'active'; ?>" data-tab="tab-received">
    <div class="tab-icon">&#128229;</div>
    <div class="tab-content">
      <span class="tab-title">Data Diterima</span>
      <span class="tab-subtitle"><?php if($has_sync_data): ?><?= $th_rtbl ?> tabel &middot; <?= number_format($th_rs,0,'.','.') ?> data<?php else: ?>Download dari Server<?php endif; ?></span>
    </div>
    <div class="tab-status" id="status-received">
      <?php if($has_sync_data): ?><span class="status-complete">&#10003;</span><?php else: ?><div class="status-loader"></div><?php endif; ?>
    </div>
  </button>
  <button type="button" class="modern-tab-btn <?php if($active_tab==='tab-reference') echo 'active'; ?>" data-tab="tab-reference">
    <div class="tab-icon">&#128218;</div>
    <div class="tab-content">
      <span class="tab-title">Data Referensi</span>
      <span class="tab-subtitle"><?php if($has_sync_data): ?><?= $th_ftbl ?> tabel &middot; <?= number_format($th_fs,0,'.','.') ?> data<?php else: ?>Update Referensi<?php endif; ?></span>
    </div>
    <div class="tab-status" id="status-reference">
      <?php if($has_sync_data): ?><span class="status-complete">&#10003;</span><?php else: ?><div class="status-loader"></div><?php endif; ?>
    </div>
  </button>
</div>
<div class="tab-detail-head" id="tab-detail-head"></div>
