<?php
declare(strict_types=1);

/**
 * Accrues daily returns for active investments (packages, AI bots, copy trades).
 *
 * When $simulateDays > 0 (triggered by Admin Console for immediate testing/payouts),
 * it credits that many daily cycles regardless of elapsed clock hours (capped by remaining duration).
 * Otherwise it credits any elapsed 24-hour periods since `last_payout_at`.
 */
function accrue_daily_returns(PDO $pdo, ?int $userId = null, int $simulateDays = 0): int
{
    $sql = "SELECT * FROM user_investments WHERE status = 'active'";
    $params = [];
    if ($userId !== null) {
        $sql .= ' AND user_id = ?';
        $params[] = $userId;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $investments = $stmt->fetchAll();

    if (!$investments) {
        return 0;
    }

    $creditedCount = 0;
    $now = new DateTimeImmutable('now');

    foreach ($investments as $inv) {
        $remainingDays = max(0, (int)$inv['duration_days'] - (int)$inv['days_credited']);
        if ($remainingDays === 0) {
            continue;
        }

        if ($simulateDays > 0) {
            $cyclesToCredit = min($remainingDays, $simulateDays);
        } else {
            $lastPayout = new DateTimeImmutable($inv['last_payout_at']);
            $diffSeconds = $now->getTimestamp() - $lastPayout->getTimestamp();
            $elapsedDays = (int)floor($diffSeconds / 86400);
            $cyclesToCredit = min($remainingDays, max(0, $elapsedDays));
        }

        if ($cyclesToCredit <= 0) {
            continue;
        }

        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT * FROM user_investments WHERE id = ? FOR UPDATE');
            $lock->execute([(int)$inv['id']]);
            $lockedInv = $lock->fetch();

            if (!$lockedInv || $lockedInv['status'] !== 'active') {
                $pdo->rollBack();
                continue;
            }

            $currentCredited = (int)$lockedInv['days_credited'];
            $duration = (int)$lockedInv['duration_days'];
            $actualCycles = min($cyclesToCredit, max(0, $duration - $currentCredited));
            if ($actualCycles <= 0) {
                $pdo->rollBack();
                continue;
            }

            $dailyAmount = round(((float)$lockedInv['amount']) * ((float)$lockedInv['daily_roi']) / 100, 2);
            $totalAddedProfit = 0.00;

            $insertProfit = $pdo->prepare(
                'INSERT INTO profit_logs (user_id, investment_id, day_number, amount, roi_percent, note, credited_at) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $insertTx = $pdo->prepare(
                'INSERT INTO transactions (user_id, category, amount, payment_mode, status, reference_code, description, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );

            $baseTime = new DateTimeImmutable($lockedInv['last_payout_at']);
            for ($i = 1; $i <= $actualCycles; $i++) {
                $dayNum = $currentCredited + $i;
                $creditTimestamp = ($simulateDays > 0)
                    ? $now->format('Y-m-d H:i:s')
                    : $baseTime->modify('+' . $i . ' days')->format('Y-m-d H:i:s');

                $note = sprintf('%s — Day %d/%d (%s%% ROI)', $lockedInv['plan_name'], $dayNum, $duration, $lockedInv['daily_roi']);
                $insertProfit->execute([
                    (int)$lockedInv['user_id'],
                    (int)$lockedInv['id'],
                    $dayNum,
                    $dailyAmount,
                    (float)$lockedInv['daily_roi'],
                    $note,
                    $creditTimestamp,
                ]);

                $insertTx->execute([
                    (int)$lockedInv['user_id'],
                    'profit',
                    $dailyAmount,
                    $lockedInv['plan_name'],
                    'completed',
                    ref_code('PRF'),
                    $note,
                    $creditTimestamp,
                ]);

                $totalAddedProfit += $dailyAmount;
                $creditedCount++;
            }

            $newDaysCredited = $currentCredited + $actualCycles;
            $isCompleted = $newDaysCredited >= $duration;
            $newStatus = $isCompleted ? 'completed' : 'active';
            $newLastPayout = ($simulateDays > 0)
                ? $now->format('Y-m-d H:i:s')
                : $baseTime->modify('+' . $actualCycles . ' days')->format('Y-m-d H:i:s');

            $updInv = $pdo->prepare(
                'UPDATE user_investments SET days_credited = ?, earned_amount = earned_amount + ?, status = ?, last_payout_at = ? WHERE id = ?'
            );
            $updInv->execute([
                $newDaysCredited,
                $totalAddedProfit,
                $newStatus,
                $newLastPayout,
                (int)$lockedInv['id'],
            ]);

            $capitalReturn = ($isCompleted && (int)$lockedInv['return_capital'] === 1) ? (float)$lockedInv['amount'] : 0.00;
            if ($capitalReturn > 0) {
                $insertTx->execute([
                    (int)$lockedInv['user_id'],
                    'adjustment',
                    $capitalReturn,
                    $lockedInv['plan_name'],
                    'completed',
                    ref_code('CAP'),
                    'Principal capital returned upon plan maturity: ' . $lockedInv['plan_name'],
                    $now->format('Y-m-d H:i:s'),
                ]);
            }

            $updUser = $pdo->prepare(
                'UPDATE users SET balance = balance + ?, total_profit = total_profit + ? WHERE id = ?'
            );
            $updUser->execute([
                $totalAddedProfit + $capitalReturn,
                $totalAddedProfit,
                (int)$lockedInv['user_id'],
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
    }

    return $creditedCount;
}
