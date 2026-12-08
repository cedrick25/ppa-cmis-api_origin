<?php

class Carry_over_state {

	public static $globalCap = 2;
	public static $claimSeconds = 30;
	public static $staleSeconds = 90;
	public static $chunkSize = 40;
	public static $execLimit = 25;

	public static function blankGate() {
		return array('running' => array(), 'queued' => array());
	}

	public static function blankRun($form, $office, $ym, $next, $onlyStep, $now) {
		$step = ($onlyStep === null) ? 0 : (int) $onlyStep;
		return array(
			'form' => $form,
			'field_office' => $office,
			'Y_M' => $ym,
			'next' => $next,
			'status' => 'queued',
			'enqueued_at' => $now,
			'touched_at' => $now,
			'done_steps' => array(),
			'cursor' => array('step' => $step, 'phase' => 0, 'offset' => 0),
			'active' => null,
			'ppis' => array(),
			'ppis_misses' => 0,
			'ppis_fail_streak' => 0,
			'ppis_stopped' => false,
			'ppis_ready' => false,
			'ppis_hold_until' => 0,
			'ppis_batch_tries' => 0,
			'ppis_confirming' => 0,
			'ppis_confirm_deadline' => 0,
			'ppis_confirm_reason' => '',
			'lists' => array(),
			'only_step' => $onlyStep,
			'tick' => 0,
		);
	}

	public static function storedOnlyStep($value) {
		if ($value === null || $value === '') {
			return null;
		}
		return (int) $value;
	}

	public static function scopeSteps($run, $stepCount) {
		if (isset($run['only_step']) && $run['only_step'] !== null && $run['only_step'] !== '') {
			return array((int) $run['only_step']);
		}
		$steps = array();
		$count = (int) $stepCount;
		for ($i = 0; $i < $count; $i++) {
			$steps[] = $i;
		}
		return $steps;
	}

	public static function stepIsDone($run, $step) {
		$step = (int) $step;
		if (!isset($run['done_steps']) || !is_array($run['done_steps'])) {
			return false;
		}
		foreach ($run['done_steps'] as $done) {
			if ((int) $done === $step) {
				return true;
			}
		}
		return false;
	}

	public static function progress($run, $stepCount) {
		$scope = self::scopeSteps($run, $stepCount);
		$done = 0;
		foreach ($scope as $s) {
			if (self::stepIsDone($run, $s)) {
				$done++;
			}
		}
		$total = count($scope);
		$finished = ($total > 0 && $done >= $total) || (isset($run['status']) && $run['status'] === 'finished');
		return array($done, $total, $finished);
	}

	public static function matchesCursor($run, $step, $offset) {
		return (int) $step === (int) $run['cursor']['step'] && (int) $offset === (int) $run['cursor']['offset'];
	}

	public static function sliceBounds($count, $offset, $size) {
		$count = (int) $count;
		$offset = (int) $offset;
		$size = (int) $size;
		if ($offset >= $count) {
			return array(0, $offset, true);
		}
		$n = min($size, $count - $offset);
		$next = $offset + $n;
		return array($n, $next, $next >= $count);
	}

	public static function afterTableDone($run, $stepCount) {
		$step = (int) $run['cursor']['step'];
		$done = array();
		if (isset($run['done_steps']) && is_array($run['done_steps'])) {
			foreach ($run['done_steps'] as $item) {
				$done[] = (int) $item;
			}
		}
		if (!in_array($step, $done, true)) {
			$done[] = $step;
		}
		$run['done_steps'] = $done;
		$run['ppis_ready'] = false;
		$run['ppis_hold_until'] = 0;
		$run['ppis_batch_tries'] = 0;
		$scope = self::scopeSteps($run, $stepCount);
		foreach ($scope as $s) {
			if (!in_array($s, $done, true)) {
				$run['cursor'] = array('step' => $s, 'phase' => 0, 'offset' => 0);
				if (!isset($run['status']) || $run['status'] !== 'finished') {
					$run['status'] = 'running';
				}
				return $run;
			}
		}
		$run['status'] = 'finished';
		$run['active'] = null;
		return $run;
	}

	public static function skipFinishedCursor($run, $stepCount) {
		$guard = 0;
		$limit = max(1, (int) $stepCount);
		while ($guard < $limit && isset($run['cursor']) && self::stepIsDone($run, (int) $run['cursor']['step'])) {
			$before = (int) $run['cursor']['step'];
			$run = self::afterTableDone($run, $stepCount);
			$guard++;
			if (isset($run['status']) && $run['status'] === 'finished') {
				break;
			}
			if ((int) $run['cursor']['step'] === $before) {
				break;
			}
		}
		return $run;
	}

	public static function noteSlice($run, $phases, $sliceCount, $ppisItems, $stepCount) {
		$step = (int) $run['cursor']['step'];
		$phase = (int) $run['cursor']['phase'];
		$key = $step.':'.$phase;
		$count = (isset($run['lists'][$key]) && is_array($run['lists'][$key])) ? count($run['lists'][$key]) : 0;
		$run['cursor']['offset'] = (int) $run['cursor']['offset'] + (int) $sliceCount;
		if (!isset($run['ppis']) || !is_array($run['ppis'])) {
			$run['ppis'] = array();
		}
		if (is_array($ppisItems)) {
			foreach ($ppisItems as $item) {
				$run['ppis'][] = $item;
			}
		}
		$run['tick'] = (int) $run['tick'] + 1;
		if ($run['cursor']['offset'] < $count) {
			return $run;
		}
		if ($phase + 1 < (int) $phases) {
			$run['cursor']['phase'] = $phase + 1;
			$run['cursor']['offset'] = 0;
			return $run;
		}
		if (!empty($run['ppis'])) {
			$run['ppis_ready'] = true;
			$run['ppis_hold_until'] = time() + 8;
			$run['ppis_batch_tries'] = 0;
			return $run;
		}
		return self::afterTableDone($run, $stepCount);
	}

	public static function ppisVerdict($currentType, $sentType) {
		$currentType = strtoupper(trim((string) $currentType));
		$sentType = strtoupper(trim((string) $sentType));
		if ($currentType !== '' && $currentType === $sentType) {
			return 'accepted';
		}
		if ($currentType === '' || $currentType === 'MISSING') {
			return 'missing';
		}
		if ($sentType === 'PIS_INV_CARRY_OVER' && $currentType === 'PIS_INV') {
			return 'pending';
		}
		if ($sentType === 'PIS_CSINV_CARRY_OVER' && $currentType === 'PIS_CSINV') {
			return 'pending';
		}
		return 'skipped';
	}

	public static function notePpis($run, $ok, $stepCount) {
		if (!$ok) {
			$run['ppis_misses'] = (int) $run['ppis_misses'] + 1;
		}
		$run['tick'] = (int) $run['tick'] + 1;
		if (empty($run['ppis'])) {
			$run['ppis_ready'] = false;
			$run = self::afterTableDone($run, $stepCount);
		}
		return $run;
	}

	public static function notePpisAttempt($run, $ok, $transportFail, $stepCount) {
		if (empty($run['ppis_stopped'])) {
			if ($ok) {
				$run['ppis_fail_streak'] = 0;
			} else if ($transportFail) {
				$run['ppis_fail_streak'] = (int) (isset($run['ppis_fail_streak']) ? $run['ppis_fail_streak'] : 0) + 1;
				if ((int) $run['ppis_fail_streak'] >= 3) {
					$run['ppis_stopped'] = true;
				}
			}
		}
		return self::notePpis($run, (bool) $ok, $stepCount);
	}

	public static function missRemainingPpis($run, $stepCount) {
		$left = (isset($run['ppis']) && is_array($run['ppis'])) ? count($run['ppis']) : 0;
		$run['ppis_misses'] = (int) (isset($run['ppis_misses']) ? $run['ppis_misses'] : 0) + $left;
		$run['ppis'] = array();
		$run['ppis_ready'] = false;
		$run['ppis_hold_until'] = 0;
		$run['ppis_batch_tries'] = 0;
		$run['ppis_stopped'] = true;
		$run['tick'] = (int) (isset($run['tick']) ? $run['tick'] : 0) + 1;
		if (!self::stepIsDone($run, (int) $run['cursor']['step'])) {
			$run = self::afterTableDone($run, $stepCount);
		}
		return $run;
	}

	public static function indexOf($jobs, $id) {
		if (!is_array($jobs)) {
			return null;
		}
		foreach ($jobs as $i => $job) {
			if (isset($job['id']) && $job['id'] === $id) {
				return $i;
			}
		}
		return null;
	}

	public static function removeId($jobs, $id) {
		$out = array();
		if (!is_array($jobs)) {
			return $out;
		}
		foreach ($jobs as $job) {
			if (!isset($job['id']) || $job['id'] !== $id) {
				$out[] = $job;
			}
		}
		return $out;
	}

	public static function job($id, $office, $now) {
		return array(
			'id' => $id,
			'office' => $office,
			'touched' => $now,
			'enqueued_at' => $now,
			'active_until' => 0,
		);
	}

	public static function position($gate, $runId) {
		$i = self::indexOf(isset($gate['queued']) ? $gate['queued'] : array(), $runId);
		if ($i === null) {
			return 0;
		}
		return $i + 1;
	}

	public static function officeHolder($gate, $office, $exceptId) {
		foreach (array('running', 'queued') as $bucket) {
			if (!isset($gate[$bucket]) || !is_array($gate[$bucket])) {
				continue;
			}
			foreach ($gate[$bucket] as $job) {
				if (!isset($job['id']) || !isset($job['office'])) {
					continue;
				}
				if ($job['id'] !== $exceptId && $job['office'] === $office) {
					return $job;
				}
			}
		}
		return null;
	}

	public static function reap($gate, $runs, $now) {
		if (!isset($gate['running']) || !is_array($gate['running'])) {
			$gate['running'] = array();
		}
		if (!isset($gate['queued']) || !is_array($gate['queued'])) {
			$gate['queued'] = array();
		}
		$running = array();
		$stale = array();
		foreach ($gate['running'] as $job) {
			if (!isset($job['id'])) {
				continue;
			}
			$id = $job['id'];
			$run = isset($runs[$id]) ? $runs[$id] : null;
			if (!$run || (isset($run['status']) && ($run['status'] === 'finished' || $run['status'] === 'cancelled'))) {
				continue;
			}
			$activeUntil = 0;
			if (isset($run['active']['expires_at'])) {
				$activeUntil = (int) $run['active']['expires_at'];
			}
			$touched = isset($job['touched']) ? (int) $job['touched'] : 0;
			if ($activeUntil <= $now && ($now - $touched) > self::$staleSeconds) {
				$run['status'] = 'queued';
				$run['active'] = null;
				$runs[$id] = $run;
				$stale[] = $job;
				continue;
			}
			$running[] = $job;
		}
		$queued = array();
		$seen = array();
		foreach ($stale as $job) {
			$queued[] = $job;
			$seen[$job['id']] = true;
		}
		foreach ($gate['queued'] as $job) {
			if (!isset($job['id']) || isset($seen[$job['id']])) {
				continue;
			}
			$run = isset($runs[$job['id']]) ? $runs[$job['id']] : null;
			if (!$run || (isset($run['status']) && ($run['status'] === 'finished' || $run['status'] === 'cancelled'))) {
				continue;
			}
			$activeUntil = 0;
			if (isset($run['active']['expires_at'])) {
				$activeUntil = (int) $run['active']['expires_at'];
			}
			$touched = isset($job['touched']) ? (int) $job['touched'] : 0;
			if ($activeUntil <= $now && ($now - $touched) > self::$staleSeconds) {
				$run['status'] = 'queued';
				$run['active'] = null;
				$runs[$job['id']] = $run;
				continue;
			}
			$queued[] = $job;
			$seen[$job['id']] = true;
		}
		$gate['running'] = array_values($running);
		$gate['queued'] = array_values($queued);
		return array($gate, $runs);
	}

	public static function admit($gate, $runs, $runId, $run, $now) {
		if (isset($run['status']) && $run['status'] === 'cancelled') {
			return array('type' => 'cancelled', 'gate' => $gate, 'runs' => $runs, 'run' => $run, 'position' => 0);
		}
		$office = $run['field_office'];
		if (self::officeHolder($gate, $office, $runId)) {
			return array('type' => 'busy-office', 'gate' => $gate, 'runs' => $runs, 'run' => $run, 'position' => 0);
		}
		if (isset($run['active']['expires_at']) && (int) $run['active']['expires_at'] > $now) {
			$runs[$runId] = $run;
			return array('type' => 'busy-active', 'gate' => $gate, 'runs' => $runs, 'run' => $run, 'position' => 0);
		}
		if (!isset($gate['running']) || !is_array($gate['running'])) {
			$gate['running'] = array();
		}
		if (!isset($gate['queued']) || !is_array($gate['queued'])) {
			$gate['queued'] = array();
		}
		$runningIndex = self::indexOf($gate['running'], $runId);
		$queuedIndex = self::indexOf($gate['queued'], $runId);
		$slot = count($gate['running']) < self::$globalCap;
		$head = count($gate['queued']) ? $gate['queued'][0]['id'] : null;
		if ($runningIndex === null) {
			$isHead = ($head === $runId);
			if (!$slot || ($head !== null && !$isHead)) {
				if ($queuedIndex === null) {
					$gate['queued'][] = self::job($runId, $office, $now);
					$queuedIndex = count($gate['queued']) - 1;
				} else {
					$gate['queued'][$queuedIndex]['touched'] = $now;
				}
				$run['status'] = 'queued';
				$run['active'] = null;
				$run['touched_at'] = $now;
				$runs[$runId] = $run;
				return array('type' => 'queued', 'gate' => $gate, 'runs' => $runs, 'run' => $run, 'position' => $queuedIndex + 1);
			}
			$gate['queued'] = self::removeId($gate['queued'], $runId);
			$job = self::job($runId, $office, $now);
			$job['active_until'] = $now + self::$claimSeconds;
			if (isset($run['enqueued_at'])) {
				$job['enqueued_at'] = $run['enqueued_at'];
			}
			$gate['running'][] = $job;
		} else {
			$gate['running'][$runningIndex]['touched'] = $now;
			$gate['running'][$runningIndex]['active_until'] = $now + self::$claimSeconds;
		}
		$run['status'] = 'running';
		$run['touched_at'] = $now;
		$run['active'] = array(
			'step' => (int) $run['cursor']['step'],
			'phase' => (int) $run['cursor']['phase'],
			'offset' => (int) $run['cursor']['offset'],
			'expires_at' => $now + self::$claimSeconds,
		);
		$runs[$runId] = $run;
		return array('type' => 'claim', 'gate' => $gate, 'runs' => $runs, 'run' => $run, 'position' => 0);
	}

	public static function touch($gate, $runs, $runId, $now) {
		list($gate, $runs) = self::reap($gate, $runs, $now);
		if (isset($runs[$runId])) {
			$runs[$runId]['touched_at'] = $now;
		}
		foreach (array('running', 'queued') as $bucket) {
			if (!isset($gate[$bucket]) || !is_array($gate[$bucket])) {
				continue;
			}
			foreach ($gate[$bucket] as $i => $job) {
				if (isset($job['id']) && $job['id'] === $runId) {
					$gate[$bucket][$i]['touched'] = $now;
				}
			}
		}
		return array($gate, $runs);
	}

	public static function clearActive($gate, $runs, $runId, $now) {
		if (isset($runs[$runId])) {
			$runs[$runId]['active'] = null;
			$runs[$runId]['touched_at'] = $now;
		}
		if (isset($gate['running']) && is_array($gate['running'])) {
			foreach ($gate['running'] as $i => $job) {
				if (isset($job['id']) && $job['id'] === $runId) {
					$gate['running'][$i]['touched'] = $now;
					$gate['running'][$i]['active_until'] = 0;
				}
			}
		}
		return array($gate, $runs);
	}

	public static function cancelQueued($gate, $runs, $runId, $now) {
		if (!isset($gate['running']) || !is_array($gate['running'])) {
			$gate['running'] = array();
		}
		if (!isset($gate['queued']) || !is_array($gate['queued'])) {
			$gate['queued'] = array();
		}
		if (self::indexOf($gate['running'], $runId) !== null) {
			return array('type' => 'running', 'gate' => $gate, 'runs' => $runs);
		}
		if (self::indexOf($gate['queued'], $runId) === null) {
			return array('type' => 'absent', 'gate' => $gate, 'runs' => $runs);
		}
		$gate = self::release($gate, $runId);
		if (isset($runs[$runId])) {
			$runs[$runId]['status'] = 'cancelled';
			$runs[$runId]['active'] = null;
			$runs[$runId]['touched_at'] = $now;
		}
		return array('type' => 'cancelled', 'gate' => $gate, 'runs' => $runs);
	}

	public static function release($gate, $runId) {
		$gate['running'] = self::removeId(isset($gate['running']) ? $gate['running'] : array(), $runId);
		$gate['queued'] = self::removeId(isset($gate['queued']) ? $gate['queued'] : array(), $runId);
		return $gate;
	}

	public static function ready($gate, $run, $runId, $now) {
		if (!is_array($run) || (isset($run['status']) && ($run['status'] === 'finished' || $run['status'] === 'cancelled'))) {
			return false;
		}
		$running = (isset($gate['running']) && is_array($gate['running'])) ? $gate['running'] : array();
		$queued = (isset($gate['queued']) && is_array($gate['queued'])) ? $gate['queued'] : array();
		if (self::indexOf($running, $runId) !== null) {
			$activeUntil = 0;
			if (isset($run['active']['expires_at'])) {
				$activeUntil = (int) $run['active']['expires_at'];
			}
			return $activeUntil <= (int) $now;
		}
		if (count($running) >= self::$globalCap) {
			return false;
		}
		$head = count($queued) ? $queued[0]['id'] : null;
		return $head === $runId;
	}

	public static function lineUp($gate, $runs, $runId, $run, $now) {
		if (!isset($gate['running']) || !is_array($gate['running'])) {
			$gate['running'] = array();
		}
		if (!isset($gate['queued']) || !is_array($gate['queued'])) {
			$gate['queued'] = array();
		}
		if (isset($run['status']) && ($run['status'] === 'cancelled' || $run['status'] === 'finished')) {
			return array('type' => $run['status'], 'gate' => $gate, 'runs' => $runs, 'run' => $run, 'ready' => false, 'position' => 0);
		}
		$office = $run['field_office'];
		if (self::officeHolder($gate, $office, $runId)) {
			return array('type' => 'busy-office', 'gate' => $gate, 'runs' => $runs, 'run' => $run, 'ready' => false, 'position' => 0);
		}
		$runningIndex = self::indexOf($gate['running'], $runId);
		$queuedIndex = self::indexOf($gate['queued'], $runId);
		if ($runningIndex === null && $queuedIndex === null) {
			$job = self::job($runId, $office, $now);
			if (isset($run['enqueued_at'])) {
				$job['enqueued_at'] = $run['enqueued_at'];
			}
			$gate['queued'][] = $job;
			$run['status'] = 'queued';
			$run['active'] = null;
			$run['touched_at'] = $now;
		} else if ($queuedIndex !== null) {
			$gate['queued'][$queuedIndex]['touched'] = $now;
			$run['status'] = 'queued';
			$run['active'] = null;
			$run['touched_at'] = $now;
		} else {
			$gate['running'][$runningIndex]['touched'] = $now;
			$run['touched_at'] = $now;
			if (!isset($run['status']) || $run['status'] === '' || $run['status'] === 'queued') {
				$run['status'] = 'running';
			}
		}
		$runs[$runId] = $run;
		return array(
			'type' => 'lined',
			'gate' => $gate,
			'runs' => $runs,
			'run' => $run,
			'ready' => self::ready($gate, $run, $runId, $now),
			'position' => self::position($gate, $runId),
		);
	}
}
