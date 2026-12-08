<?php

require_once dirname(__DIR__).'/libraries/Carry_over_state.php';

$failed = 0;

function check($cond, $message) {
	global $failed;
	if ($cond) {
		echo "ok: ".$message."\n";
		return;
	}
	$failed++;
	echo "FAIL: ".$message."\n";
}

function between($src, $startNeedle, $endNeedle) {
	$start = strpos($src, $startNeedle);
	$end = strpos($src, $endNeedle);
	if ($start === false || $end === false || $end <= $start) {
		return '';
	}
	return substr($src, $start, $end - $start);
}

$idA = 'a1a1a1a1a1a1a1a1';
$idB = 'b2b2b2b2b2b2b2b2';
$idC = 'c3c3c3c3c3c3c3c3';
$idD = 'd4d4d4d4d4d4d4d4';
$idE = 'e5e5e5e5e5e5e5e5';

list($n, $next, $end) = Carry_over_state::sliceBounds(0, 0, 40);
check($n === 0 && $next === 0 && $end === true, '0 dockets is an empty slice');
list($n, $next, $end) = Carry_over_state::sliceBounds(40, 0, 40);
check($n === 40 && $next === 40 && $end === true, '40 dockets fill one slice');
list($n, $next, $end) = Carry_over_state::sliceBounds(41, 0, 40);
check($n === 40 && $next === 40 && $end === false, '41 dockets leave a short second slice');
list($n, $next, $end) = Carry_over_state::sliceBounds(41, 40, 40);
check($n === 1 && $next === 41 && $end === true, 'the 41st docket is the last slice');

$run = Carry_over_state::blankRun('F5', 'Office A', '2026-01', '2026-02', null, 1000);
check(Carry_over_state::afterTableDone($run, 6)['cursor']['step'] === 1, 'an empty table advances the cursor');
check(Carry_over_state::stepIsDone(Carry_over_state::afterTableDone($run, 6), 0), 'an empty table is recorded done');

$rows = array();
for ($i = 0; $i < 41; $i++) {
	$rows[] = array('docket_no' => 'D'.$i);
}
$run = Carry_over_state::blankRun('F5', 'Office A', '2026-01', '2026-02', null, 1000);
$run['status'] = 'running';
$run['lists']['0:0'] = $rows;
$run = Carry_over_state::noteSlice($run, 1, 40, array(), 6);
check((int) $run['cursor']['offset'] === 40 && !Carry_over_state::stepIsDone($run, 0), 'first 40 of 41 stay unfinished');
$saved = $run;
$run = Carry_over_state::noteSlice($run, 1, 1, array(), 6);
check(Carry_over_state::stepIsDone($run, 0) && (int) $run['cursor']['step'] === 1, 'the last short slice finishes the table');
check(!Carry_over_state::stepIsDone($saved, 0), 'a failed 41st slice would leave the first 40 saved and the table unfinished');

$run = Carry_over_state::blankRun('F5', 'Office A', '2026-01', '2026-02', null, 1000);
$run['status'] = 'running';
$run['lists']['0:0'] = array_slice($rows, 0, 40);
$run = Carry_over_state::noteSlice($run, 1, 40, array(), 6);
check(Carry_over_state::stepIsDone($run, 0), 'exactly 40 dockets finish the table');

$run = Carry_over_state::blankRun('F5', 'Office A', '2026-01', '2026-02', null, 1000);
$run['status'] = 'running';
$run['cursor'] = array('step' => 1, 'phase' => 0, 'offset' => 0);
$run['lists']['1:0'] = array(array('docket_no' => 'T3'));
$run = Carry_over_state::noteSlice($run, 2, 1, array(), 6);
check((int) $run['cursor']['step'] === 1 && (int) $run['cursor']['phase'] === 1 && (int) $run['cursor']['offset'] === 0, 'Form 5 Table 3 phase 0 advances to phase 1');
check(!Carry_over_state::stepIsDone($run, 1), 'Table 3 is not done after phase 0');

$run = Carry_over_state::blankRun('F5', 'Office A', '2026-01', '2026-02', null, 1000);
$run['status'] = 'running';
$run['lists']['0:0'] = array(array('docket_no' => 'P1'));
$notedAt = time();
$run = Carry_over_state::noteSlice($run, 1, 1, array(array('t1', array('docket_no' => 'P1'), 'OFF')), 6);
check(!empty($run['ppis_ready']) && !Carry_over_state::stepIsDone($run, 0) && count($run['ppis']) === 1, 'a Table 1 slice commits before PPIS and does not finish the table');
check((int) $run['ppis_hold_until'] >= $notedAt + 8 && (int) $run['ppis_batch_tries'] === 0, 'PPIS waits 8 seconds after the table rows are saved');
array_shift($run['ppis']);
$run = Carry_over_state::notePpis($run, false, 6);
check((int) $run['ppis_misses'] === 1 && Carry_over_state::stepIsDone($run, 0), 'a PPIS miss is counted and the saved table stays done');

$run = Carry_over_state::blankRun('F5', 'Office A', '2026-01', '2026-02', null, 1000);
$run['ppis_ready'] = true;
$run['ppis'] = array(array('t1', array(), 'a'), array('t5', array(), 'b'));
array_shift($run['ppis']);
$run = Carry_over_state::notePpis($run, false, 6);
check((int) $run['ppis_misses'] === 1 && !Carry_over_state::stepIsDone($run, 0) && count($run['ppis']) === 1, 'a miss leaves the remaining PPIS item queued');

$run = Carry_over_state::blankRun('F5', 'Office A', '2026-01', '2026-02', null, 1000);
$run['ppis_ready'] = true;
$run['ppis'] = array(
	array('t1', array('docket_no' => 'A'), 'OFF'),
	array('t1', array('docket_no' => 'B'), 'OFF'),
	array('t1', array('docket_no' => 'C'), 'OFF'),
	array('t1', array('docket_no' => 'D'), 'OFF'),
);
$guard = 0;
while (!empty($run['ppis']) && empty($run['ppis_stopped']) && $guard < 4) {
	array_shift($run['ppis']);
	$ok = ($guard === 2);
	$run = Carry_over_state::notePpisAttempt($run, $ok, !$ok, 6);
	$guard++;
}
check((int) $run['ppis_fail_streak'] === 1 && empty($run['ppis_stopped']) && (int) $run['ppis_misses'] === 3, 'a PPIS success clears the failure streak');

$run = Carry_over_state::blankRun('F5', 'Office A', '2026-01', '2026-02', null, 1000);
$run['ppis_ready'] = true;
$run['ppis'] = array(
	array('t1', array('docket_no' => 'A'), 'OFF'),
	array('t1', array('docket_no' => 'B'), 'OFF'),
	array('t1', array('docket_no' => 'C'), 'OFF'),
	array('t1', array('docket_no' => 'D'), 'OFF'),
	array('t1', array('docket_no' => 'E'), 'OFF'),
);
$guard = 0;
while (!empty($run['ppis']) && empty($run['ppis_stopped']) && $guard < 5) {
	array_shift($run['ppis']);
	$run = Carry_over_state::notePpisAttempt($run, false, true, 6);
	$guard++;
	if (!empty($run['ppis_stopped'])) {
		$run = Carry_over_state::missRemainingPpis($run, 6);
	}
}
check((int) $guard === 3 && (int) $run['ppis_misses'] === 5 && empty($run['ppis']) && !empty($run['ppis_stopped']) && Carry_over_state::stepIsDone($run, 0), 'three PPIS failures stop the run and count the unsent dockets');
$run['ppis'] = array(array('t5', array('docket_no' => 'F'), 'OFF'), array('t5', array('docket_no' => 'G'), 'OFF'));
$run['ppis_ready'] = true;
$run = Carry_over_state::missRemainingPpis($run, 6);
check((int) $run['ppis_misses'] === 7 && empty($run['ppis']) && !empty($run['ppis_stopped']), 'a stopped run drops a later PPIS queue without calling PPIS');

$decoded = json_decode(json_encode(Carry_over_state::blankRun('F5', 'Office A', '2026-01', '2026-02', null, 1000)), true);
check(Carry_over_state::storedOnlyStep($decoded['only_step']) === null, 'a full-form run keeps only_step empty after it is saved');
check(count(Carry_over_state::scopeSteps(array('only_step' => Carry_over_state::storedOnlyStep($decoded['only_step'])), 6)) === 6, 'a full-form run still covers every table');
$decoded = json_decode(json_encode(Carry_over_state::blankRun('F5', 'Office A', '2026-01', '2026-02', 0, 1000)), true);
check(Carry_over_state::storedOnlyStep($decoded['only_step']) === 0, 'Table 1 only_step 0 survives a save');

$run = Carry_over_state::blankRun('F5', 'Office A', '2026-01', '2026-02', null, 1000);
$run['done_steps'] = array(0);
$run['cursor']['step'] = 0;
$run = Carry_over_state::skipFinishedCursor($run, 6);
check((int) $run['cursor']['step'] === 1 && Carry_over_state::matchesCursor($run, 1, 0), 'a finished step moves the cursor forward');

$now = 1000;
$gate = Carry_over_state::blankGate();
$runs = array();
$officeA = Carry_over_state::blankRun('F5', 'Office A', '2026-01', '2026-02', null, $now);
$officeB = Carry_over_state::blankRun('F5', 'Office B', '2026-01', '2026-02', null, $now);
$officeC = Carry_over_state::blankRun('F5', 'Office C', '2026-01', '2026-02', null, $now);
$again = Carry_over_state::admit($gate, $runs, $idA, $officeA, $now);
check($again['type'] === 'claim', 'the first office claims a slot');
$gate = $again['gate'];
$runs = $again['runs'];
$second = Carry_over_state::admit($gate, $runs, $idA, $again['run'], $now + 1);
check($second['type'] === 'busy-active' && count($second['gate']['running']) === 1, 'an unexpired claim is busy and does not start another slice');
$later = $again['run'];
$later['active']['expires_at'] = $now;
$reclaim = Carry_over_state::admit($gate, $runs, $idA, $later, $now + Carry_over_state::$claimSeconds + 1);
check($reclaim['type'] === 'claim' && count($reclaim['gate']['running']) === 1, 'an expired claim can run again');

$gate = Carry_over_state::blankGate();
$runs = array();
$a = Carry_over_state::admit($gate, $runs, $idA, $officeA, $now);
$b = Carry_over_state::admit($a['gate'], $a['runs'], $idB, $officeB, $now);
$c = Carry_over_state::admit($b['gate'], $b['runs'], $idC, $officeC, $now);
check($a['type'] === 'claim' && $b['type'] === 'claim' && $c['type'] === 'queued' && (int) $c['position'] === 1, 'the third office is queued at position 1');
check(count($c['gate']['running']) === 2 && count($c['gate']['queued']) === 1, 'two jobs run and one waits');
$form21 = Carry_over_state::blankRun('F21', 'Office A', '2026-01', '2026-02', null, $now);
$busy = Carry_over_state::admit($c['gate'], $c['runs'], $idD, $form21, $now);
check($busy['type'] === 'busy-office' && !isset($busy['runs'][$idD]), 'Form 21 for an office that already has Form 5 is busy and is not saved');
$freed = Carry_over_state::release($c['gate'], $idA);
$promoted = Carry_over_state::admit($freed, $c['runs'], $idC, $c['runs'][$idC], $now + 5);
check($promoted['type'] === 'claim', 'the queued office starts when a running slot frees');
$runningIds = array();
foreach ($promoted['gate']['running'] as $job) {
	$runningIds[] = $job['id'];
}
check(in_array($idB, $runningIds, true) && in_array($idC, $runningIds, true) && count($promoted['gate']['queued']) === 0, 'the promoted office takes the free slot');

$savedCap = Carry_over_state::$globalCap;
Carry_over_state::$globalCap = 1;
$gate = Carry_over_state::blankGate();
$runs = array();
$holder = Carry_over_state::admit($gate, $runs, $idB, $officeB, $now);
$queuedForm = Carry_over_state::admit($holder['gate'], $holder['runs'], $idA, $officeA, $now);
$queuedOther = Carry_over_state::admit($queuedForm['gate'], $queuedForm['runs'], $idD, $form21, $now);
Carry_over_state::$globalCap = $savedCap;
check($queuedForm['type'] === 'queued' && $queuedOther['type'] === 'busy-office', 'a second form for a queued office is busy');

$staleNow = 20000;
$staleRun = Carry_over_state::blankRun('F5', 'Office E', '2026-01', '2026-02', null, $staleNow);
$stale = Carry_over_state::admit(Carry_over_state::blankGate(), array(), $idE, $staleRun, $staleNow);
$expiredAt = $staleNow + Carry_over_state::$staleSeconds + 5;
list($staleGate, $staleRuns) = Carry_over_state::reap($stale['gate'], $stale['runs'], $expiredAt);
check(count($staleGate['running']) === 0 && count($staleGate['queued']) === 1 && $staleGate['queued'][0]['id'] === $idE, 'a stale running job returns to the front of the queue');
list($droppedGate, $droppedRuns) = Carry_over_state::reap($staleGate, $staleRuns, $expiredAt);
check(count($droppedGate['queued']) === 0 && isset($droppedRuns[$idE]) && $droppedRuns[$idE]['status'] === 'queued', 'a stale queued job leaves the gate and can be resumed');

$lineGate = Carry_over_state::blankGate();
$lineRuns = array();
$lineA = Carry_over_state::blankRun('F5', 'Office A', '2026-01', '2026-02', null, $now);
$lineB = Carry_over_state::blankRun('F5', 'Office B', '2026-01', '2026-02', null, $now);
$lineC = Carry_over_state::blankRun('F5', 'Office C', '2026-01', '2026-02', null, $now);
$lineA = Carry_over_state::admit($lineGate, $lineRuns, $idA, $lineA, $now);
$lineB = Carry_over_state::admit($lineA['gate'], $lineA['runs'], $idB, $lineB, $now);
$lineC = Carry_over_state::admit($lineB['gate'], $lineB['runs'], $idC, $lineC, $now);
$left = Carry_over_state::cancelQueued($lineC['gate'], $lineC['runs'], $idC, $now + 3);
check($left['type'] === 'cancelled' && count($left['gate']['queued']) === 0 && count($left['gate']['running']) === 2 && $left['runs'][$idC]['status'] === 'cancelled', 'a waiting office can leave the line');
$kept = Carry_over_state::cancelQueued($left['gate'], $left['runs'], $idB, $now + 4);
check($kept['type'] === 'running' && count($kept['gate']['running']) === 2, 'a running office cannot leave the line');
$revived = Carry_over_state::admit($left['gate'], $left['runs'], $idC, $left['runs'][$idC], $now + 5);
check($revived['type'] === 'cancelled' && count($revived['gate']['queued']) === 0, 'a cancelled run is not queued again');
list($reapedGate, $reapedRuns) = Carry_over_state::reap($left['gate'], $left['runs'], $now + 6);
check(count($reapedGate['running']) === 2 && count($reapedGate['queued']) === 0 && $reapedRuns[$idC]['status'] === 'cancelled', 'a cancelled office stays out of the line');

$api = file_get_contents(dirname(__DIR__).'/models/API_model.php');
$unit = between($api, 'private function carryOverDoUnit', 'private function carryOverApplyOutcome');
$rollbackAt = strpos($unit, 'trans_rollback');
$commitAt = strpos($unit, 'trans_commit');
$noteAt = strpos($unit, 'noteSlice');
check($unit !== '' && $rollbackAt !== false && $commitAt !== false && $noteAt !== false && $rollbackAt < $commitAt && $commitAt < $noteAt, 'a failed slice rolls back before the cursor is recorded');
check(strpos($unit, 'carryOverDrainPpis') !== false && strpos($unit, '/ppis/create-batch') !== false && strpos($unit, 'curl_multi_init') === false, 'PPIS carry-over sends the queued dockets in one batch');
check(strpos($unit, 'ppisSaveRetry') !== false, 'a failed PPIS docket is kept for a later send');
check(strpos($unit, '/ppis/carry-over-status') !== false && strpos($unit, 'ppis_confirming') !== false && strpos($unit, 'if ($tries < 2)') === false, 'a PPIS batch that does not answer is checked before it is saved, and is not posted again');
check(Carry_over_state::ppisVerdict('PIS_INV_CARRY_OVER', 'PIS_INV_CARRY_OVER') === 'accepted', 'a docket already on investigation carry-over is accepted');
check(Carry_over_state::ppisVerdict('PIS_INV', 'PIS_INV_CARRY_OVER') === 'pending', 'an investigation docket is still waiting to be reclassified');
check(Carry_over_state::ppisVerdict('MISSING', 'PIS_INV_CARRY_OVER') === 'missing', 'a missing docket is not treated as saved');
check(Carry_over_state::ppisVerdict('PIS_SUP', 'PIS_INV_CARRY_OVER') === 'skipped', 'another docket type is left unchanged');
check(Carry_over_state::ppisVerdict('PIS_CSINV', 'PIS_CSINV_CARRY_OVER') === 'pending', 'a courtesy investigation docket is still waiting to be reclassified');
check(Carry_over_state::ppisVerdict('PIS_CSINV_CARRY_OVER', 'PIS_CSINV_CARRY_OVER') === 'accepted', 'a courtesy carry-over docket is accepted');
$stoppedAt = strpos($unit, 'ppis_stopped');
$openAt = strpos($unit, 'ppisOpen');
check($stoppedAt !== false && $openAt !== false && $stoppedAt < $openAt, 'a stopped run drops the queue before any PPIS call');
check(strpos($api, 'CURLOPT_CONNECTTIMEOUT, 2') !== false && strpos($api, 'CURLOPT_CONNECTTIMEOUT, 5') === false, 'PPIS connect timeout is 2 seconds');
check(strpos($api, 'private $ppisCurlTimeout = 20;') !== false, 'a single PPIS create outside the drain keeps the 20 second response cap');
check(strpos($unit, 'reconnect(') === false, 'a slice does not reconnect inside its transaction');
check(strpos($api, 'set_time_limit(0)') === false, 'set_time_limit(0) is gone from the carry-over model');
check(strpos($api, 'Carry_over_state::$execLimit') !== false, 'chunk execution uses the 25 second limit');
check(strpos(between($api, 'protected function prepareManualCarryOver', 'protected function openManualSection'), 'set_time_limit(25)') !== false, 'the manual prepare path is limited to 25 seconds');
$f5 = between($api, 'public function migrate_f5t1_v2', 'public function migrate_f5t1(');
check(strpos($f5, 'SELECT docket_no FROM F5T1') !== false && strpos($f5, 'SELECT docket_no FROM F5T5') !== false, 'Table 1 and Table 5 still skip dockets that already exist next month');
check(strpos($f5, 'reconnect(') === false && strpos($f5, 'carryListOnly') !== false, 'Form 5 chunks list once and insert a slice');
$f21 = between($api, 'public function migrate_f21t1_v2', 'public function migrate_f21t1(');
check($f21 !== '' && strpos($f21, 'reconnect(') === false && strpos($f21, 'carryListOnly') !== false, 'Form 21 chunks list once and insert a slice');
check(Carry_over_state::$chunkSize === 40 && Carry_over_state::$globalCap === 2 && Carry_over_state::$execLimit === 25 && Carry_over_state::$claimSeconds === 30, 'chunk size, cap, execution limit, and claim are the planned values');

$waitGate = Carry_over_state::blankGate();
$waitRuns = array();
$waitA = Carry_over_state::blankRun('F5', 'Office A', '2026-01', '2026-02', null, $now);
$waitB = Carry_over_state::blankRun('F5', 'Office B', '2026-01', '2026-02', null, $now);
$waitC = Carry_over_state::blankRun('F5', 'Office C', '2026-01', '2026-02', null, $now);
$linedA = Carry_over_state::lineUp($waitGate, $waitRuns, $idA, $waitA, $now);
$linedB = Carry_over_state::lineUp($linedA['gate'], $linedA['runs'], $idB, $waitB, $now);
$linedC = Carry_over_state::lineUp($linedB['gate'], $linedB['runs'], $idC, $waitC, $now);
check($linedA['ready'] === true && $linedB['ready'] === false && $linedC['ready'] === false, 'only the office at the front is ready while a worker is free');
check(count($linedC['gate']['running']) === 0 && count($linedC['gate']['queued']) === 3, 'lining up does not take a running slot');
$heldA = Carry_over_state::admit($linedC['gate'], $linedC['runs'], $idA, $linedC['runs'][$idA], $now);
$heldB = Carry_over_state::admit($heldA['gate'], $heldA['runs'], $idB, $linedC['runs'][$idB], $now);
check(Carry_over_state::ready($heldA['gate'], $heldA['run'], $idA, $now) === false, 'an office with a claim does not post another slice');
check(Carry_over_state::ready($heldB['gate'], $linedC['runs'][$idC], $idC, $now) === false, 'a third office waits while two are running');
list($clearedGate, $clearedRuns) = Carry_over_state::clearActive($heldB['gate'], $heldB['runs'], $idA, $now + 1);
check(Carry_over_state::ready($clearedGate, $clearedRuns[$idA], $idA, $now + 1) === true, 'a running office posts its next slice when its claim is clear');
check(Carry_over_state::ready($clearedGate, $linedC['runs'][$idC], $idC, $now + 1) === false, 'the waiting office stays back until a slot is free');
$oneFree = Carry_over_state::release($clearedGate, $idA);
check(Carry_over_state::ready($oneFree, $linedC['runs'][$idC], $idC, $now + 2) === true, 'the waiting office is ready when a slot frees and it is next');

$apiRoot = dirname(__DIR__, 2);
$front = dirname($apiRoot).'/ppa-cmis_origin';
$js = file_get_contents($front.'/assets/js/cmis.reports.js');
$main = file_get_contents($front.'/assets/js/wms-main.js');
$manual = file_get_contents($front.'/application/views/migrate_offline.php');
check(strpos($main, 'var CarryOver_api = "/ppa-cmis-carryover/";') !== false, 'chunk posts use the carry-over pool URL');
check(strpos($js, "action: 'status'") !== false && strpos($js, "'/ppa-cmis-api_origin/wsv1/api/migrate_trigger?submit=yes'") !== false, 'status polls stay on the interactive API');
check(strpos($js, 'window.__runCmisCarryOver') !== false && strpos($manual, '__runCmisCarryOver(') !== false, 'both screens use the chunk loop');
check(strpos($js, "action: 'enqueue'") !== false, 'carry-over lines up on the interactive API before a chunk');
check(strpos($js, '(result.position || 1) === 1') === false && strpos($js, 'result.ready') !== false, 'a queued office posts a chunk only when a worker is free');
$widget = file_get_contents($front.'/application/views/widgets/widget_filter_migration.php');
check(strpos($widget, 'multiple="multiple"') === false && strpos($widget, 'select2') === false && strpos($manual, '.select2(') === false && strpos($manual, 'id="manual-rows"') !== false && strpos($manual, 'Add Field Office') !== false && strpos($manual, 'id="manual-add-message"') !== false, 'the migration page picks one office and adds further offices from the progress window');
check(strpos($manual, 'job.position') !== false && strpos($manual, 'manualKeepVisible') !== false, 'a waiting office stays on screen when nothing else in this window is running');
$enqueue = between($api, 'private function carryOverEnqueue', 'private function carryOverChunk');
check($enqueue !== '' && strpos($enqueue, '::lineUp') !== false && strpos($enqueue, '::admit') === false && strpos($enqueue, 'carryOverDoUnit') === false, 'enqueue lines an office up and does not run a slice');
check(strpos($enqueue, "'ready'") !== false, 'enqueue reports whether a worker is free');
check(strpos($js, 'id="carryover-leave"') === false && strpos($js, "action: \"cancel\"") !== false && strpos($js, 'approvalId: data_id') !== false, 'a waiting approval can close and return the form to New');
check(strpos($js, 'data-foid=') !== false && strpos($js, 'field_office: carried.name') !== false, 'auto carry over keeps the form field office');
check(strpos($api, 'function carryOfficeName') !== false && strpos($api, "strcasecmp(\$name, 'ALL')") !== false, 'carry over refuses All, null, and a blank field office');
$review = file_get_contents($front.'/application/views/form_review.php');
check(strpos($review, 'id="carryover-leave"') !== false, 'the carry-over window has a close button');
check(strpos($api, 'function carryOverCancel') !== false && strpos($api, "approval_status = ?") !== false, 'closing a wait sets the form approval back to New');
check(strpos($manual, '@@PROGRESS@@') === false, 'the migration screen no longer reads the text stream');
$pool = file_get_contents($apiRoot.'/deploy/cmis-carryover.pool.conf');
$vhost = file_get_contents($apiRoot.'/deploy/cmis-carryover.vhost.conf');
check(strpos($pool, 'pm = static') !== false && strpos($pool, 'pm.max_children = 2') !== false && strpos($pool, 'request_terminate_timeout = 30') !== false, 'the sample pool is two children with a 30 second terminate');
check(strpos($pool, 'Do not change the gateway') !== false && strpos($vhost, 'Do not change ProxyTimeout') !== false && strpos($vhost, 'Alias /ppa-cmis-carryover') !== false, 'the sample vhost keeps status and the gateway timeout unchanged');

function smoke_post($url) {
	if (!function_exists('curl_init')) {
		return array('skip' => 'curl is not available');
	}
	$ch = curl_init($url);
	curl_setopt($ch, CURLOPT_POST, true);
	curl_setopt($ch, CURLOPT_POSTFIELDS, '{}');
	curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
	curl_setopt($ch, CURLOPT_TIMEOUT, 15);
	$raw = curl_exec($ch);
	$errno = curl_errno($ch);
	$code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
	$error = curl_error($ch);
	curl_close($ch);
	if ($raw === false && ($errno === 7 || $errno === 6 || $errno === 28)) {
		return array('skip' => $error);
	}
	return array('code' => $code, 'raw' => (string) $raw, 'errno' => $errno, 'error' => $error);
}

$smokeUrls = array(
	'http://127.0.0.1/ppa-cmis-api_origin/wsv1/api/migrate_trigger',
	'http://127.0.0.1/ppa-cmis-carryover/wsv1/api/migrate_trigger',
);
$smokeSeen = false;
foreach ($smokeUrls as $url) {
	$result = smoke_post($url);
	if (isset($result['skip'])) {
		echo "SKIP: ".$url." ".$result['skip']."\n";
		continue;
	}
	$smokeSeen = true;
	$decoded = json_decode($result['raw'], true);
	$ok = $result['code'] === 200 && is_array($decoded) && isset($decoded['status']) && $decoded['status'] === 'FAILED';
	check($ok, $url.' rejects an empty carry-over body');
	if (!$ok) {
		echo "  HTTP ".$result['code']." ".substr(preg_replace('/\s+/', ' ', $result['raw']), 0, 240)."\n";
	}
}
if (!$smokeSeen) {
	echo "SKIP: HTTP smoke, the local API did not accept a connection\n";
}

if ($failed > 0) {
	echo $failed." failed\n";
	exit(1);
}
echo "all checks passed\n";
exit(0);
