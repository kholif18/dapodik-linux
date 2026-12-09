<!-- Tab Content -->
<div class="modern-tabs-body" id="sync-results-tabs-body">

  <!-- Tab 1: Data Dikirim ke Server -->
  <div class="modern-tab-pane <?php if($active_tab==='tab-sent') echo 'active'; ?>" id="tab-sent">
    <?php if($has_sync_data):
      $ps_all = isset($logSync['local2server']) ? $logSync['local2server'] : array();
      $ps_total_rows = count($ps_all);
      $ps_total_pages = max(1, (int)ceil($ps_total_rows / $per_page));
      if($page_sent > $ps_total_pages) $page_sent = $ps_total_pages;
      $ps = array_slice($ps_all, ($page_sent - 1) * $per_page, $per_page, true);
      $ps_s=0; $ps_f=0;
      foreach($ps_all as $v){ $ps_s+=count($v['id_success']); $ps_f+=count($v['id_failed']); }
    ?>
    <? renderTabDoneBar($ps_total_rows, $ps_s, $ps_f); ?>
    <?
    $psStartIndex = (($page_sent - 1) * $per_page) + 1;
    renderSyncResultTable($ps, $ps_total_rows, $psStartIndex, $ps_s, $ps_f, 'Tidak ada data yang terkirim ke server');
    ?>
    <? renderCompactPager('tab-sent', $page_sent, $ps_total_pages, $page_sent, $page_received, $page_reference, $pager_window, $q_act); ?>
    <?php else: ?>
    <div class="alert alert-info" style="margin-bottom:0;">Progress proses ditampilkan di atas tab.</div>
    <?php endif; ?>
  </div>

  <!-- Tab 2: Data Diterima dari Server -->
  <div class="modern-tab-pane <?php if($active_tab==='tab-received') echo 'active'; ?>" id="tab-received">
    <?php if($has_sync_data):
      $pr_all = isset($logSync['server2local']) ? $logSync['server2local'] : array();
      $pr_total_rows = count($pr_all);
      $pr_total_pages = max(1, (int)ceil($pr_total_rows / $per_page));
      if($page_received > $pr_total_pages) $page_received = $pr_total_pages;
      $pr = array_slice($pr_all, ($page_received - 1) * $per_page, $per_page, true);
      $pr_s=0; $pr_f=0;
      foreach($pr_all as $v){ $pr_s+=count($v['id_success']); $pr_f+=count($v['id_failed']); }
    ?>
    <? renderTabDoneBar($pr_total_rows, $pr_s, $pr_f); ?>
    <?
    $prStartIndex = (($page_received - 1) * $per_page) + 1;
    renderSyncResultTable($pr, $pr_total_rows, $prStartIndex, $pr_s, $pr_f, 'Tidak ada data yang masuk ke Lokal');
    ?>
    <? renderCompactPager('tab-received', $page_received, $pr_total_pages, $page_sent, $page_received, $page_reference, $pager_window, $q_act); ?>
    <?php else: ?>
    <div class="alert alert-info" style="margin-bottom:0;">Progress proses ditampilkan di atas tab.</div>
    <?php endif; ?>
  </div>

  <!-- Tab 3: Data Referensi -->
  <div class="modern-tab-pane <?php if($active_tab==='tab-reference') echo 'active'; ?>" id="tab-reference">
    <?php if($has_sync_data):
      $prf_all = isset($logSync['ref2local']) ? $logSync['ref2local'] : array();
      $prf_total_rows = count($prf_all);
      $prf_total_pages = max(1, (int)ceil($prf_total_rows / $per_page));
      if($page_reference > $prf_total_pages) $page_reference = $prf_total_pages;
      $prf = array_slice($prf_all, ($page_reference - 1) * $per_page, $per_page, true);
      $prf_s=0; $prf_f=0;
      foreach($prf_all as $v){ $prf_s+=count($v['id_success']); $prf_f+=count($v['id_failed']); }
    ?>
    <? renderTabDoneBar($prf_total_rows, $prf_s, $prf_f); ?>
    <?
    $prfStartIndex = (($page_reference - 1) * $per_page) + 1;
    renderSyncResultTable($prf, $prf_total_rows, $prfStartIndex, $prf_s, $prf_f, 'Tidak ada data referensi yang masuk ke Lokal');
    ?>
    <? renderCompactPager('tab-reference', $page_reference, $prf_total_pages, $page_sent, $page_received, $page_reference, $pager_window, $q_act); ?>
    <?php else: ?>
    <div class="alert alert-info" style="margin-bottom:0;">Progress proses ditampilkan di atas tab.</div>
    <?php endif; ?>
  </div>

</div>
