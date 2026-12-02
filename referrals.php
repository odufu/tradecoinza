<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app_layout.php';

$user = require_login();
$pdo = db();

$inviteStmt = $pdo->prepare('SELECT full_name, username, kyc_status, created_at FROM users WHERE referred_by = ? ORDER BY id DESC');
$inviteStmt->execute([(int)$user['id']]);
$invited = $inviteStmt->fetchAll();

$commStmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id = ? AND category = 'referral'");
$commStmt->execute([(int)$user['id']]);
$commission = (float)$commStmt->fetchColumn();

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$refLink = $scheme . '://' . $host . url('register.php?ref=' . urlencode($user['referral_code']));

render_app_header($user, 'referrals', 'Referral Program', 'Earn 5% instant commission whenever your invited traders activate a package');
?>

<div class="grid grid-3" style="margin-bottom:1.35rem;">
  <div class="card card-pad">
    <div style="font-size:0.75rem;color:var(--text-soft);font-weight:700;">YOUR REFERRAL CODE</div>
    <div class="mono" style="font-size:1.35rem;font-weight:800;color:var(--accent);margin-top:0.35rem;"><?= e($user['referral_code']) ?></div>
  </div>
  <div class="card card-pad">
    <div style="font-size:0.75rem;color:var(--text-soft);font-weight:700;">INVITED TRADERS</div>
    <div class="mono" style="font-size:1.35rem;font-weight:800;margin-top:0.35rem;"><?= count($invited) ?></div>
  </div>
  <div class="card card-pad">
    <div style="font-size:0.75rem;color:var(--text-soft);font-weight:700;">COMMISSION EARNED</div>
    <div class="mono" style="font-size:1.35rem;font-weight:800;color:var(--accent);margin-top:0.35rem;"><?= e(money($commission)) ?></div>
  </div>
</div>

<div class="card card-pad" style="margin-bottom:1.35rem;">
  <h3 style="margin:0 0 0.5rem;">Share Your Referral Link</h3>
  <div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
    <input type="text" readonly class="input mono" style="flex:1;" value="<?= e($refLink) ?>">
    <button type="button" class="btn btn-primary" data-copy="<?= e($refLink) ?>">Copy Invite Link</button>
  </div>
</div>

<div class="card">
  <div class="card-pad" style="border-bottom:1px solid var(--border);"><h3 style="margin:0;">Invited Users</h3></div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Name</th><th>Username</th><th>KYC Status</th><th>Joined</th></tr></thead>
      <tbody>
        <?php if ($invited): foreach ($invited as $inv): ?>
          <tr>
            <td><strong><?= e($inv['full_name']) ?></strong></td>
            <td class="mono">@<?= e($inv['username']) ?></td>
            <td><span class="badge <?= $inv['kyc_status'] === 'verified' ? 'badge-green' : 'badge-muted' ?>"><?= e(ucfirst($inv['kyc_status'])) ?></span></td>
            <td style="color:var(--text-muted);"><?= e(date('M j, Y', strtotime($inv['created_at']))) ?></td>
          </tr>
        <?php endforeach; else: ?>
          <tr><td colspan="4" style="text-align:center;color:var(--text-muted);padding:2rem;">No invited traders yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php render_app_footer('referrals'); ?>
