<?php
declare(strict_types=1);

/**
 * Atomically subscribes a user to a trading package, AI bot, or copy-trading allocation.
 * Returns ['ok' => bool, 'error' => string|null, 'investment_id' => int|null].
 */
function subscribe_to_investment(
    PDO $pdo,
    int $userId,
    string $type,
    int $refId,
    string $planName,
    float $amount,
    float $minAmount,
    float $maxAmount,
    float $dailyRoi,
    int $durationDays,
    bool $returnCapital = true
): array {
    if ($amount < $minAmount || ($maxAmount > 0 && $amount > $maxAmount)) {
        return [
            'ok' => false,
            'error' => sprintf('Amount must be between %s and %s.', money($minAmount), money($maxAmount)),
        ];
    }

    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare('SELECT id, balance, referred_by FROM users WHERE id = ? FOR UPDATE');
        $lock->execute([$userId]);
        $u = $lock->fetch();

        if (!$u || (float)$u['balance'] < $amount) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Insufficient account balance. Please fund your account first.'];
        }

        $upd = $pdo->prepare('UPDATE users SET balance = balance - ? WHERE id = ?');
        $upd->execute([$amount, $userId]);

        $maturesAt = (new DateTimeImmutable('+' . $durationDays . ' days'))->format('Y-m-d H:i:s');
        $insInv = $pdo->prepare(
            'INSERT INTO user_investments (user_id, investment_type, reference_id, plan_name, amount, daily_roi, duration_days, days_credited, earned_amount, return_capital, status, started_at, last_payout_at, matures_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0.00, ?, ?, NOW(), NOW(), ?)'
        );
        $insInv->execute([
            $userId,
            $type,
            $refId,
            $planName,
            $amount,
            $dailyRoi,
            $durationDays,
            $returnCapital ? 1 : 0,
            'active',
            $maturesAt,
        ]);
        $invId = (int)$pdo->lastInsertId();

        $insTx = $pdo->prepare(
            'INSERT INTO transactions (user_id, category, amount, payment_mode, status, reference_code, description)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $insTx->execute([
            $userId,
            'investment',
            $amount,
            $planName,
            'completed',
            ref_code('INV'),
            ucfirst(str_replace('_', ' ', $type)) . ' activated: ' . $planName,
        ]);

        // Credit 5% referral bonus to sponsor if applicable
        if (!empty($u['referred_by'])) {
            $bonus = round($amount * 0.05, 2);
            if ($bonus > 0) {
                $pdo->prepare('UPDATE users SET balance = balance + ?, total_profit = total_profit + ? WHERE id = ?')
                    ->execute([$bonus, $bonus, (int)$u['referred_by']]);
                $insTx->execute([
                    (int)$u['referred_by'],
                    'referral',
                    $bonus,
                    'Referral Commission (5%)',
                    'completed',
                    ref_code('REF'),
                    '5% bonus from invited investor subscription (' . $planName . ')',
                ]);
            }
        }

        $pdo->commit();
        return ['ok' => true, 'investment_id' => $invId];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'error' => 'Unable to process subscription right now.'];
    }
}
