var getMsgTimer=null;var lastProgressSignature='';var stopRedirectScheduled=!1;var POLL_FAST_MS=450;var POLL_IDLE_MS=700;var POLL_ERROR_MS=1200;var tableIcons={'default':'📋','sekolah':'🏫','peserta didik':'👨‍🎓','ptk':'👨‍🏫','rombongan belajar':'🏛️','pembelajaran':'📚','nilai':'📊','prasarana':'🏗️','ruang':'🚪','bangunan':'🏢','tanah':'🌍','sarana':'🪑','ptk terdaftar':'📝','registrasi':'🔑','anggota rombel':'👥','jadwal':'📅','pengguna':'👤','ref':'📖',};function getTableIcon(name){var n=(name||'').toLowerCase();for(var key in tableIcons){if(n.indexOf(key)!==-1)return tableIcons[key]}
return tableIcons['default']}
function getOperationIcon(op){if(!op)return'⚡';var o=op.toLowerCase();if(o.indexOf('tarik')!==-1)return'📥';if(o.indexOf('sinkron')!==-1)return'🔄';if(o.indexOf('registr')!==-1)return'🔑';return'⚡'}
function getPhaseMeta(phase){if(phase==='sent')return{icon:'&#128228;',title:'Upload ke server'};if(phase==='received')return{icon:'&#128229;',title:'Download dari server'};if(phase==='reference')return{icon:'&#128218;',title:'Update referensi'};return{icon:'&#9889;',title:'Sinkronisasi berjalan'}}
function resetGlobalProgress(){$('#global-progress-list').empty();$('#global-progress-fill').css('width','0%');$('#progress-percentage').text('0%');$('#progress-fill-text').text('0%');$('#global-progress-msg').text('Menunggu proses dimulai...');$('#stat-total').text('0');$('#stat-success').text('0');$('#stat-failed').text('0');$('#elapsed-time').text('0:00');$('#global-conflict-box').remove();if(typeof stopSyncTimer==='function')stopSyncTimer();if(typeof startSyncTimer==='function')startSyncTimer();}
function escapeHtmlSync(str){return $('<div>').text(str==null?'':String(str)).html()}
function renderConflictSummary(summary){var s=summary||{};var count=parseInt(s.count||0,10);if(!count||count<1){$('#global-conflict-box').remove();return}
var resolved=parseInt(s.resolved||0,10);var unresolved=parseInt(s.unresolved||0,10);var items=$.isArray(s.items)?s.items:[];var tables=$.isArray(s.tables)?s.tables:[];var lastItem=items.length?items[items.length-1]:null;var lastLabel='-';var lastMsg='';if(lastItem){lastLabel=lastItem.table_label||lastItem.table||'-';lastMsg=lastItem.message||''}
var tablesHtml='';if(tables.length){tablesHtml='<ul style="margin:4px 0 0 18px;padding:0;">'+tables.map(function(t){return '<li>'+escapeHtmlSync(t.label||t.table||'-')+': '+parseInt(t.count||0,10)+' kasus ('+parseInt(t.resolved||0,10)+' otomatis, '+parseInt(t.unresolved||0,10)+' perlu dicek)</li>'}).join('')+'</ul>'}
var html='<div id="global-conflict-box" class="alert alert-warning" style="margin-top:10px;text-align:left;">'
+'<div><strong>&#9888; '+count+' kasus konflik data</strong> pada '+tables.length+' tabel &mdash; '
+'<span style="color:#065f46;">'+resolved+' ditangani otomatis</span>, '
+'<span style="color:#991b1b;">'+unresolved+' perlu pengecekan</span>.</div>'
+tablesHtml
+(lastItem?('<div style="margin-top:6px;color:#6b7280;">Terakhir: <strong>'+escapeHtmlSync(lastLabel)+'</strong> &ndash; '+escapeHtmlSync(lastMsg)+'</div>'):'')
+'</div>';
if($('#global-conflict-box').length){$('#global-conflict-box').replaceWith(html)}else{$('#global-progress-list').append(html)}}
function renderPhaseProgress(phase,tables,message,operation){var meta=getPhaseMeta(phase);if((!phase||phase==='')&&operation){meta={icon:getOperationIcon(operation),title:operation}}
var nilaiAngka=0;if(message){var hasilMatch=message.match(/(\d+)%/);if(hasilMatch){nilaiAngka=parseInt(hasilMatch[1],10)}}
var $modal=$('#syncProgressModal');var $iconEl=$('#global-progress-icon');var $msgEl=$('#global-progress-msg');var $listEl=$('#global-progress-list');var $fillEl=$('#global-progress-fill');var $pctEl=$('#progress-percentage');var $fillText=$('#progress-fill-text');if(!$modal.hasClass('in')){$modal.addClass('in').css('display','block').show();if(!$('.modal-backdrop').length){$('body').append('<div class="modal-backdrop fade in"></div>')}}
$('#conflict-summary-area').hide();$('#recap-summary-area').hide();$('#sync-results-tabs-header').hide();$('#tab-detail-head').hide();$('#sync-results-tabs-body').hide();$iconEl.html(meta.icon);if(message)$msgEl.text(message.replace(/<[^>]*>/g,''));if(!tables||tables.length===0){if(nilaiAngka>0){$fillEl.css('width',nilaiAngka+'%');$pctEl.text(nilaiAngka+'%');$fillText.text(nilaiAngka+'%')}
return}
var done=0;var totalSuccess=0;var totalFailed=0;var totalData=0;$.each(tables,function(i,t){if(t.status==='done')done++;if(t.success)totalSuccess+=parseInt(t.success)||0;if(t.failed)totalFailed+=parseInt(t.failed)||0;if(t.count)totalData+=parseInt(t.count)||0});var active=tables.length-done;var pct=nilaiAngka>0?nilaiAngka:(tables.length>0?Math.round((done/tables.length)*100):0);$fillEl.css('width',pct+'%');$pctEl.text(pct+'%');$fillText.text(pct+'%');$('#stat-total').text(totalData||totalSuccess+totalFailed||0);$('#stat-success').text(totalSuccess);$('#stat-failed').text(totalFailed);$.each(tables,function(i,t){var tName=String(t&&t.name!=null?t.name:'');var safeId='pt-'+phase+'-'+(tName.replace(/[^a-zA-Z0-9]/g,'_')||('idx'+i));var icon=getTableIcon(tName);var isDone=(t.status==='done');var $existing=$('#'+safeId);if($existing.length===0){var statusHtml=isDone?'<div class="pt-done-badge">&#10003;</div>':'<div class="pt-active-bar"><div class="pt-active-bar-fill"></div></div>';$listEl.append('<div class="pt-row" id="'+safeId+'">'+'<span class="pt-icon">'+icon+'</span>'+'<span class="pt-name">'+escapeHtmlSync(tName)+'</span>'+'<span class="pt-count">'+(t.count||0)+' data</span>'+'<span class="pt-status">'+statusHtml+'</span>'+'</div>')}else{$existing.find('.pt-count').text((t.count||0)+' data');if(isDone&&!$existing.find('.pt-done-badge').length){$existing.find('.pt-status').html('<div class="pt-done-badge">&#10003;</div>')}}})}
function getPhaseTabId(phase){if(phase==='sent')return'tab-sent';if(phase==='received')return'tab-received';if(phase==='reference')return'tab-reference';return null}
function switchToTab(tabId,syncQuery){if(!tabId)return;$('.modern-tab-btn').removeClass('active');$('.modern-tab-btn[data-tab="'+tabId+'"]').addClass('active');$('.modern-tab-pane').removeClass('active');$('#'+tabId).addClass('active');updateTabDetailHead(tabId);if(syncQuery!==!1)updateTabQueryState(tabId);}
function updateTabDetailHead(tabId){var detailMap={'tab-sent':'Detil Data Dikirim ke Server','tab-received':'Detil Data Diterima dari Server','tab-reference':'Detil Data Referensi'};$('#tab-detail-head').text(detailMap[tabId]||'Detil Sinkronisasi')}
function updateTabQueryState(tabId){if(!window.history||!window.history.replaceState)return;var q=window.location.search||'';var re=/([?&])tab=[^&]*/;if(re.test(q)){q=q.replace(re,'$1tab='+tabId)}else{q+=(q?'&':'?')+'tab='+tabId}
window.history.replaceState(null,'',window.location.pathname+q+window.location.hash)}
function markTabDone(phase){var map={sent:'status-sent',received:'status-received',reference:'status-reference'};var sid=map[phase];if(sid)$('#'+sid).html('<span class="status-complete">&#10003;</span>');}
var currentPhase='';function buildProgressSignature(message,phase,tables,operation){var tableSig='';if(tables&&tables.length){var parts=[];$.each(tables,function(i,t){parts.push((t.name||'')+':'+(t.count||0)+':'+(t.status||''))});tableSig=parts.join('|')}
return[message||'',phase||'',operation||'',tableSig].join('||')}
function getMsg(){if(getMsgTimer)clearTimeout(getMsgTimer);var cfg=window.SYNC_CONFIG||{};var isProcessMode=!!cfg.isProcessAction||!!window.SYNC_FORCE_PROCESS;if(!isProcessMode){return}
var urls=cfg.urls||{};var ajaxUrl=urls.ajax||'ajax.php';$.ajax({type:"POST",url:ajaxUrl,cache:!1,dataType:"json",success:function(ret){
// Render dibungkus try/finally: kesalahan rendering apa pun tidak boleh menghentikan polling,
// karena backend tetap berjalan di server terlepas dari status tampilan di browser.
var nextDelay=POLL_FAST_MS;
try{
if(!ret){lastProgressSignature='';nextDelay=POLL_IDLE_MS;return}
if(ret.stop){if(currentPhase){markTabDone(currentPhase)}
var $modal=$('#syncProgressModal');if(!$modal.hasClass('in')){$modal.addClass('in').css('display','block').show();if(!$('.modal-backdrop').length){$('body').append('<div class="modal-backdrop fade in"></div>')}}
$('#conflict-summary-area').hide();$('#recap-summary-area').hide();$('#sync-results-tabs-header').hide();$('#tab-detail-head').hide();$('#sync-results-tabs-body').hide();$('#global-progress-icon').html('&#10003;');$('#global-progress-msg').text('Proses sinkronisasi selesai.');$('#modal-progress-title').html('<i class="glyphicon glyphicon-ok"></i> Sinkronisasi Selesai');$('#progress-percentage').text('100%');$('#global-progress-fill').css('width','100%');$('#progress-fill-text').text('100%');stopSyncTimer();lastProgressSignature='';if(!stopRedirectScheduled){stopRedirectScheduled=!0;setTimeout(function(){var doneUrl=(cfg.urls&&cfg.urls.selesai)?cfg.urls.selesai:'?act=selesai';window.location.href=doneUrl},500)}
return}
var message=$.trim(ret.message||'');var phase=ret.current_phase||'';var operation=$.trim(ret.operation||'');var tables=$.isArray(ret.tables)?ret.tables:[];var conflictSummary=ret.conflict_summary||null;if(!message&&!phase&&!tables.length){renderConflictSummary(conflictSummary);lastProgressSignature='';nextDelay=POLL_IDLE_MS;return}
var signature=buildProgressSignature(message,phase,tables,operation);if(signature===lastProgressSignature){nextDelay=POLL_IDLE_MS;return}
lastProgressSignature=signature;$('#sync-results-tabs').show();$('#conflict-summary-area').show();var tabId=getPhaseTabId(phase);if(phase&&phase!==currentPhase){if(currentPhase)markTabDone(currentPhase);resetGlobalProgress();currentPhase=phase;if(tabId)switchToTab(tabId,!0);}
if(phase&&tables.length){renderPhaseProgress(phase,tables,message,operation)}else if(phase&&message){renderPhaseProgress(phase,[],message,operation)}else if(!phase&&tables.length){renderPhaseProgress('',tables,message||'',operation)}else if(!phase&&message){renderPhaseProgress('',tables,message,operation)}else if(!phase&&operation){renderPhaseProgress('',[],'Proses '+operation+' berjalan...',operation)}
renderConflictSummary(conflictSummary);
}catch(renderErr){
if(window.console&&console.error)console.error('sync-modern: render error, polling dilanjutkan',renderErr);
lastProgressSignature='';
}finally{
getMsgTimer=setTimeout(getMsg,nextDelay);
}
},error:function(obj,err){if(err==='timeout')console.error('Error Network');getMsgTimer=setTimeout(getMsg,POLL_ERROR_MS)}})}