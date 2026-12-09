<script type="text/javascript">
<?php
$isProcessAction = isset($act) && in_array($act, array('tarik', 'sinkronisasi', 'tarikData', 'syncALL', 'sync1'), true);
$forceShowGlobalProgress = $isProcessAction;
$clientShowGlobalProgress = $forceShowGlobalProgress || (!empty($show_global_progress));
?>
window.SYNC_CONFIG = {
	isConnect: <?php echo $isConnect ? 'true' : 'false'; ?>,
	isProcessAction: <?php echo $isProcessAction ? 'true' : 'false'; ?>,
	showGlobalProgress: <?php echo $clientShowGlobalProgress ? 'true' : 'false'; ?>,
	activeTab: '<?= $active_tab ?>',
	urls: <?= json_encode(isset($syncClientUrls) ? $syncClientUrls : array(), JSON_UNESCAPED_SLASHES) ?>
};
</script>
<script type="text/javascript" src="includes/js/sync-modern.js"></script>
<script type="text/javascript" src="includes/js/sync-actions.js"></script>
<script type="text/javascript" src="includes/js/sync-init.js"></script>
