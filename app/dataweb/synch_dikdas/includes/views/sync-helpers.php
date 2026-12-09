<?php

// Helper function untuk format nama tabel agar konsisten di semua tampilan
function formatTableDisplayName($tableName) {
	$label = (string)$tableName;
	if (preg_match('/longitudinal/i', $label)) {
		$label = 'rincian '.str_replace('longitudinal', '', $label);
	}
	return ucwords(str_replace('_', ' ', $label));
}

// Helper function untuk mendapatkan data perubahan dengan cache session
function getSyncChangeLogData($sync, $sekolah_id, $act, $cacheTTL = 300) {
	$dataLog = array();
	// if (!$sekolah_id || $act === 'prefill' || !is_object($sync)) {
	// 	return $dataLog;
	// }

	// $canUseCache = isset($_SESSION[SYNC]['cache_data_log']) && is_array($_SESSION[SYNC]['cache_data_log']);
	// if ($canUseCache) {
	// 	$cache = $_SESSION[SYNC]['cache_data_log'];
	// 	$sameSekolah = isset($cache['sekolah_id']) && $cache['sekolah_id'] == $sekolah_id;
	// 	$freshCache = isset($cache['ts']) && (time() - (int)$cache['ts'] <= $cacheTTL);
	// 	if ($sameSekolah && $freshCache && isset($cache['data']) && is_array($cache['data'])) {
	// 		return $cache['data'];
	// 	}
	// }

	// // Saat finalisasi selesai, prioritaskan respons cepat dan hindari hitung ulang berat.
	// if ($act === 'selesai') {
	// 	return $dataLog;
	// }

	if (!function_exists('sqlGetData')) {
		require_once __DIR__.'/../../core/sqlGetDate.php';
	}

	$tablearr = $sync->tablesendarr();
	foreach ($tablearr as $table) {
		if (!empty($_SESSION[LOGIN]['send_all'][$table])) {
			$sql = sqlGetData(1, $table, $sekolah_id);
		} else {
			$sql = sqlGetData(3, $table, $sekolah_id);
		}

		if ($sql) {
			$jumlah = $sync->formatcount($table, $sql);
			if ($jumlah > 0) {
				$dataLog[$table] = $jumlah;
			}
		}
	}

	$_SESSION[SYNC]['cache_data_log'] = array(
		'sekolah_id' => $sekolah_id,
		'ts' => time(),
		'data' => $dataLog,
	);

	return $dataLog;
}

// Helper function untuk membangun URL pagination sinkronisasi
function buildSyncPageUrl($tab, $ps, $pr, $pf, $qAct = '') {
	return '?tab='.$tab.'&ps='.$ps.'&pr='.$pr.'&pf='.$pf.$qAct;
}

// Helper function untuk render compact pager pada tiap tab sinkronisasi
function renderCompactPager($tab, $currentPage, $totalPages, $pageSent, $pageReceived, $pageReference, $pagerWindow, $qAct = '') {
	if ($totalPages <= 1) {
		return;
	}

	$start = max(1, $currentPage - (int)floor($pagerWindow / 2));
	$end = min($totalPages, $start + $pagerWindow - 1);
	$start = max(1, $end - $pagerWindow + 1);

	echo '<div class="text-center" style="margin-top:12px;">';
	echo '<ul class="pagination pagination-sm" style="margin:0;">';

	$prevPage = $currentPage - 1;
	$nextPage = $currentPage + 1;
	$prevHref = '#';
	$nextHref = '#';

	if ($currentPage > 1) {
		$ps = $pageSent;
		$pr = $pageReceived;
		$pf = $pageReference;
		if ($tab === 'tab-sent') {
			$ps = $prevPage;
		} elseif ($tab === 'tab-received') {
			$pr = $prevPage;
		} else {
			$pf = $prevPage;
		}
		$prevHref = buildSyncPageUrl($tab, $ps, $pr, $pf, $qAct);
	}

	if ($currentPage < $totalPages) {
		$ps = $pageSent;
		$pr = $pageReceived;
		$pf = $pageReference;
		if ($tab === 'tab-sent') {
			$ps = $nextPage;
		} elseif ($tab === 'tab-received') {
			$pr = $nextPage;
		} else {
			$pf = $nextPage;
		}
		$nextHref = buildSyncPageUrl($tab, $ps, $pr, $pf, $qAct);
	}

	echo '<li'.($currentPage <= 1 ? ' class="disabled"' : '').'><a href="'.$prevHref.'">&laquo;</a></li>';

	if ($start > 1) {
		echo '<li><a href="'.buildSyncPageUrl($tab, $tab === 'tab-sent' ? 1 : $pageSent, $tab === 'tab-received' ? 1 : $pageReceived, $tab === 'tab-reference' ? 1 : $pageReference, $qAct).'">1</a></li>';
		echo '<li class="disabled"><a href="#">...</a></li>';
	}

	for ($p = $start; $p <= $end; $p++) {
		$ps = $pageSent;
		$pr = $pageReceived;
		$pf = $pageReference;
		if ($tab === 'tab-sent') {
			$ps = $p;
		} elseif ($tab === 'tab-received') {
			$pr = $p;
		} else {
			$pf = $p;
		}
		echo '<li'.($p == $currentPage ? ' class="active"' : '').'><a href="'.buildSyncPageUrl($tab, $ps, $pr, $pf, $qAct).'">'.$p.'</a></li>';
	}

	if ($end < $totalPages) {
		echo '<li class="disabled"><a href="#">...</a></li>';
		echo '<li><a href="'.buildSyncPageUrl($tab, $tab === 'tab-sent' ? $totalPages : $pageSent, $tab === 'tab-received' ? $totalPages : $pageReceived, $tab === 'tab-reference' ? $totalPages : $pageReference, $qAct).'">'.$totalPages.'</a></li>';
	}

	echo '<li'.($currentPage >= $totalPages ? ' class="disabled"' : '').'><a href="'.$nextHref.'">&raquo;</a></li>';
	echo '</ul>';
	echo '</div>';
}

// Helper function untuk render tabel hasil sinkronisasi pada setiap tab
function renderSyncResultTable($rows, $totalRows, $startIndex, $sumSuccess, $sumFailed, $emptyMessage) {
	echo '<table class="table table-hover table-condensed" style="margin-bottom:0">';
	echo '<thead><tr>';
	echo '<th width="30" class="text-center">No.</th>';
	echo '<th>Nama Data</th>';
	echo '<th width="80" class="text-right">Sukses</th>';
	echo '<th width="80" class="text-right">Gagal</th>';
	echo '<th width="80" class="text-right">Total</th>';
	echo '</tr></thead>';
	echo '<tbody>';

	if ($totalRows) {
		$i = $startIndex;
		foreach ($rows as $table => $nilai) {
			$idSuccess = isset($nilai['id_success']) ? count($nilai['id_success']) : 0;
			$idFailed = isset($nilai['id_failed']) ? count($nilai['id_failed']) : 0;
			$total = $idSuccess + $idFailed;
			$label = htmlspecialchars(formatTableDisplayName($table));
			echo '<tr>';
			echo '<td class="text-center">'.$i++.'</td>';
			echo '<td>'.$label.'</td>';
			echo '<td class="text-right">'.number_format($idSuccess, 0, '.', '.').'</td>';
			echo '<td class="text-right">'.number_format($idFailed, 0, '.', '.').'</td>';
			echo '<td class="text-right">'.number_format($total, 0, '.', '.').'</td>';
			echo '</tr>';
		}
	} else {
		echo '<tr><td colspan="5" class="text-center text-muted">'.$emptyMessage.'</td></tr>';
	}

	echo '</tbody>';
	if ($totalRows) {
		echo '<tfoot><tr>';
		echo '<td colspan="2" class="text-right"><b>TOTAL</b></td>';
		echo '<td class="text-right"><b>'.number_format($sumSuccess, 0, '.', '.').'</b></td>';
		echo '<td class="text-right"><b>'.number_format($sumFailed, 0, '.', '.').'</b></td>';
		echo '<td class="text-right"><b>'.number_format($sumSuccess + $sumFailed, 0, '.', '.').'</b></td>';
		echo '</tr></tfoot>';
	}
	echo '</table>';
}

// Helper function untuk render ringkasan hasil per tab (done bar)
function renderTabDoneBar($totalRows, $sumSuccess, $sumFailed) {
	echo '<div class="tab-done-bar">';
	echo '<span>&#9989;</span>';
	echo '<span class="tdb-info">'.number_format($totalRows, 0, '.', '.').' tabel diproses</span>';
	echo '<span class="tdb-ok">&#10003; '.number_format($sumSuccess, 0, '.', '.').' sukses</span>';
	echo '<span class="tdb-sep">|</span>';
	echo '<span class="tdb-fail">'.number_format($sumFailed, 0, '.', '.').' gagal</span>';
	echo '</div>';
}

// Helper function untuk render paging data perubahan dengan fragment AJAX
function renderChangeLogPager($currentPage, $totalPages, $pageQueryBuilder) {
	if ($totalPages <= 1) {
		return;
	}

	$window = 5;
	$start = max(1, $currentPage - (int)floor($window / 2));
	$end = min($totalPages, $start + $window - 1);
	$start = max(1, $end - $window + 1);

	echo '<div class="text-center" style="margin-top:12px;">';
	echo '<ul class="pagination pagination-sm" style="margin:0;">';
	echo '<li'.($currentPage <= 1 ? ' class="disabled"' : '').'><a class="change-log-page-link" href="'.htmlspecialchars($currentPage > 1 ? $pageQueryBuilder($currentPage - 1) : '#').'">&laquo;</a></li>';

	if ($start > 1) {
		echo '<li><a class="change-log-page-link" href="'.htmlspecialchars($pageQueryBuilder(1)).'">1</a></li>';
		echo '<li class="disabled"><a href="#">...</a></li>';
	}

	for ($p = $start; $p <= $end; $p++) {
		echo '<li'.($p == $currentPage ? ' class="active"' : '').'><a class="change-log-page-link" href="'.htmlspecialchars($pageQueryBuilder($p)).'">'.$p.'</a></li>';
	}

	if ($end < $totalPages) {
		echo '<li class="disabled"><a href="#">...</a></li>';
		echo '<li><a class="change-log-page-link" href="'.htmlspecialchars($pageQueryBuilder($totalPages)).'">'.$totalPages.'</a></li>';
	}

	echo '<li'.($currentPage >= $totalPages ? ' class="disabled"' : '').'><a class="change-log-page-link" href="'.htmlspecialchars($currentPage < $totalPages ? $pageQueryBuilder($currentPage + 1) : '#').'">&raquo;</a></li>';
	echo '</ul>';
	echo '</div>';
}

function renderChangeLogBlock($dataLog, $page_changes, $change_per_page, $requestParams) {
	$change_total_rows = count($dataLog);
	$change_total_pages = max(1, (int)ceil($change_total_rows / $change_per_page));
	if ($page_changes < 1) $page_changes = 1;
	if ($page_changes > $change_total_pages) $page_changes = $change_total_pages;
	$change_rows = array_slice($dataLog, ($page_changes - 1) * $change_per_page, $change_per_page, true);
	$change_start_index = (($page_changes - 1) * $change_per_page) + 1;
	$pageQueryBuilder = function($targetPage) use ($requestParams) {
		$params = $requestParams;
		$params['pc'] = $targetPage;
		$params['partial'] = 'changes';
		return '?'.http_build_query($params);
	};

	echo '<table class="table table-hover table-bordered" width="100%">';
	echo '<thead><tr><td width="10" align="center"><b>No.</b></td><td align="center"><b>Nama Data</b></td><td width="80" align="center"><b>Jumlah</b></td></tr></thead>';
	echo '<tbody>';
	if ($change_total_rows > 0) {
		$i = $change_start_index;
		$total = 0;
		foreach ($change_rows as $table => $jumlah) {
			$total += $jumlah;
			echo '<tr>';
			echo '<td align="center" scope="row">'.$i++.'</td>';
			echo '<td>'.formatTableDisplayName($table).'</td>';
			echo '<td align="right">'.number_format($jumlah, 0, '.', '.').'</td>';
			echo '</tr>';
		}
	} else {
		echo '<tr><td align="center" colspan="3">Tidak ada data yang mengalami perubahan</td></tr>';
	}
	echo '</tbody>';
	if ($change_total_rows > 0) {
		echo '<tfoot><tr><td colspan="2" align="right"><b>TOTAL</b></td><td align="right"><b>'.number_format($total, 0, '.', '.').'</b></td></tr></tfoot>';
	}
	echo '</table>';
	if ($change_total_pages > 1) {
		renderChangeLogPager($page_changes, $change_total_pages, $pageQueryBuilder);
	}
}
