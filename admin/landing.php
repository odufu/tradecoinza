<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_layout.php';

$admin = require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save_settings') {
        $allowedKeys = $pdo->query('SELECT setting_key FROM landing_settings')->fetchAll(PDO::FETCH_COLUMN);
        $upd = $pdo->prepare('UPDATE landing_settings SET setting_value = ? WHERE setting_key = ?');
        foreach ($allowedKeys as $key) {
            if (isset($_POST['settings'][$key])) {
                $upd->execute([trim((string)$_POST['settings'][$key]), $key]);
            }
        }

        // Handle Hero Image upload if a file was provided
        if (!empty($_FILES['hero_image_file']['name'])) {
            $err = '';
            $uploaded = save_uploaded_image($_FILES['hero_image_file'], 'landing', $err);
            if ($uploaded) {
                $upd->execute([$uploaded, 'hero_image']);
            } else {
                flash('warning', 'Text saved, but hero image upload failed: ' . $err);
                redirect('admin/landing.php');
            }
        }

        flash('success', 'Landing page texts, stats, and hero image updated!');
        redirect('admin/landing.php');
    } elseif ($action === 'add_item') {
        $type = in_array($_POST['item_type'] ?? '', ['feature', 'testimonial', 'faq'], true) ? $_POST['item_type'] : 'feature';
        $title = trim((string)($_POST['title'] ?? ''));
        $subtitle = trim((string)($_POST['subtitle'] ?? ''));
        $body = trim((string)($_POST['body'] ?? ''));
        $iconName = trim((string)($_POST['icon'] ?? 'zap'));

        if ($title !== '' && $body !== '') {
            $pdo->prepare(
                'INSERT INTO landing_items (item_type, title, subtitle, body, icon, sort_order, is_active) VALUES (?, ?, ?, ?, ?, 10, 1)'
            )->execute([$type, $title, $subtitle, $body, $iconName]);
            flash('success', ucfirst($type) . ' card added to public home page.');
        }
        redirect('admin/landing.php');
    } elseif ($action === 'delete_item') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM landing_items WHERE id = ?')->execute([$id]);
        flash('success', 'Landing item removed.');
        redirect('admin/landing.php');
    } elseif ($action === 'review_decision') {
        $rid = (int)($_POST['review_id'] ?? 0);
        $status = in_array($_POST['status'] ?? '', ['approved', 'hidden', 'pending'], true) ? $_POST['status'] : 'approved';
        $pdo->prepare('UPDATE reviews SET status = ? WHERE id = ?')->execute([$status, $rid]);
        flash('success', "Review #{$rid} marked {$status}.");
        redirect('admin/landing.php#reviews-mod');
    } elseif ($action === 'delete_review') {
        $rid = (int)($_POST['review_id'] ?? 0);
        $pdo->prepare('DELETE FROM reviews WHERE id = ?')->execute([$rid]);
        flash('success', 'Review deleted.');
        redirect('admin/landing.php#reviews-mod');
    } elseif ($action === 'add_review') {
        $rName = trim((string)($_POST['reviewer_name'] ?? ''));
        $rRole = trim((string)($_POST['reviewer_role'] ?? 'Verified Trader'));
        $rCat = trim((string)($_POST['category'] ?? 'Packages'));
        $rRating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        $rHead = trim((string)($_POST['headline'] ?? ''));
        $rBody = trim((string)($_POST['comment'] ?? ''));
        if ($rName !== '' && $rHead !== '' && $rBody !== '') {
            $pdo->prepare(
                'INSERT INTO reviews (reviewer_name, reviewer_role, category, rating, headline, comment, is_verified, status) VALUES (?, ?, ?, ?, ?, ?, 1, ?)'
            )->execute([$rName, $rRole, $rCat, $rRating, $rHead, $rBody, 'approved']);
            flash('success', 'Verified review published to landing page.');
        }
        redirect('admin/landing.php#reviews-mod');
    }
}

$settingsRows = $pdo->query('SELECT * FROM landing_settings ORDER BY section ASC, setting_key ASC')->fetchAll();
$settingsMap = [];
foreach ($settingsRows as $r) {
    $settingsMap[$r['setting_key']] = $r;
}
$items = $pdo->query('SELECT * FROM landing_items ORDER BY item_type ASC, sort_order ASC, id ASC')->fetchAll();
$reviews = $pdo->query('SELECT * FROM reviews ORDER BY id DESC')->fetchAll();

render_admin_header($admin, 'landing', 'Landing Page Elements CMS', 'Manage hero images, headlines, portfolio metrics, features, testimonials, and FAQs on the public homepage');
?>

<div class="grid grid-cms-split" style="gap:1.25rem;margin-bottom:1.35rem;">
  <div class="card card-pad">
    <h2 style="margin:0 0 1rem;font-size:1.18rem;">Hero Texts, Image &amp; Portfolio Highlights</h2>
    <form method="post" action="<?= e(url('admin/landing.php')) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_settings">

      <div style="background:var(--bg-elevated);border:1px solid var(--border);border-radius:14px;padding:1rem;margin-bottom:1.15rem;">
        <div style="font-weight:700;margin-bottom:0.5rem;">Hero Image Asset</div>
        <img src="<?= e(asset_url($settingsMap['hero_image']['setting_value'] ?? 'assets/branding/hero-dashboard.svg')) ?>"
             alt="Current Hero Image" style="max-height:190px;border-radius:12px;border:1px solid var(--border);margin-bottom:0.75rem;">
        <div class="grid grid-2" style="gap:0.75rem;">
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label">Upload New Hero Image (PNG/JPG/WEBP/SVG)</label>
            <input type="file" name="hero_image_file" accept=".jpg,.jpeg,.png,.webp,.svg" class="input">
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label">Or Image Path / URL</label>
            <input type="text" name="settings[hero_image]" class="input mono" value="<?= e($settingsMap['hero_image']['setting_value'] ?? '') ?>">
          </div>
        </div>
      </div>

      <?php foreach ($settingsRows as $row): if ($row['setting_key'] === 'hero_image') continue; ?>
        <div class="form-group">
          <label class="form-label">
            <?= e($row['label']) ?>
            <span class="badge badge-muted" style="margin-left:0.35rem;"><?= e(strtoupper($row['section'])) ?></span>
          </label>
          <?php if ($row['setting_type'] === 'textarea'): ?>
            <textarea name="settings[<?= e($row['setting_key']) ?>]" class="textarea" rows="2"><?= e($row['setting_value']) ?></textarea>
          <?php else: ?>
            <input type="text" name="settings[<?= e($row['setting_key']) ?>]" class="input" value="<?= e($row['setting_value']) ?>">
          <?php endif; ?>
        </div>
      <?php endforeach; ?>

      <button type="submit" class="btn btn-primary btn-block">Save All Landing Elements</button>
    </form>
  </div>

  <div style="display:flex;flex-direction:column;gap:1.2rem;">
    <div class="card card-pad">
      <h3 style="margin:0 0 1rem;">Add Feature / Testimonial / FAQ</h3>
      <form method="post" action="<?= e(url('admin/landing.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_item">
        <div class="grid grid-2" style="gap:0.7rem;">
          <div class="form-group">
            <label class="form-label">Section Type</label>
            <select name="item_type" class="select">
              <option value="feature">Feature Card</option>
              <option value="testimonial">Testimonial</option>
              <option value="faq">FAQ Item</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Icon</label>
            <select name="icon" class="select">
              <option value="trending-up">Trending Up</option>
              <option value="cpu">AI Chip</option>
              <option value="shield">Shield</option>
              <option value="wallet">Wallet</option>
              <option value="zap">Lightning</option>
              <option value="star">Star</option>
            </select>
          </div>
        </div>
        <div class="form-group"><label class="form-label">Title / Question / Name</label><input type="text" name="title" class="input" required></div>
        <div class="form-group"><label class="form-label">Subtitle / Role / Tag</label><input type="text" name="subtitle" class="input"></div>
        <div class="form-group"><label class="form-label">Body / Answer / Quote</label><textarea name="body" class="textarea" rows="3" required></textarea></div>
        <button type="submit" class="btn btn-primary btn-block">Add Landing Item</button>
      </form>
    </div>

    <div class="card card-pad">
      <h3 style="margin:0 0 0.85rem;">Published Sections Items</h3>
      <div style="display:flex;flex-direction:column;gap:0.65rem;max-height:540px;overflow-y:auto;">
        <?php foreach ($items as $it): ?>
          <div style="padding:0.75rem;border:1px solid var(--border);border-radius:12px;display:flex;justify-content:space-between;align-items:flex-start;gap:0.6rem;">
            <div>
              <span class="badge badge-green"><?= e(strtoupper($it['item_type'])) ?></span>
              <div style="font-weight:700;margin-top:0.25rem;"><?= e($it['title']) ?></div>
              <div style="font-size:0.8rem;color:var(--text-muted);"><?= e(mb_strimwidth($it['body'], 0, 95, '...')) ?></div>
            </div>
            <form method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_item">
              <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
              <button type="submit" class="icon-btn" style="color:var(--danger);" title="Remove"><?= icon('trash', 'w-4 h-4') ?></button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<!-- Verified Reviews Moderation & Publishing -->
<div id="reviews-mod" class="grid grid-cms-split" style="gap:1.25rem;">
  <div class="card">
    <div class="card-pad" style="border-bottom:1px solid var(--border);">
      <h2 style="margin:0;font-size:1.15rem;">Submitted Trader Reviews Moderation</h2>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Reviewer</th><th>Rating / Category</th><th>Headline &amp; Comment</th><th>Status</th><th style="text-align:right;">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($reviews as $rv): ?>
            <tr>
              <td>
                <strong><?= e($rv['reviewer_name']) ?></strong>
                <div style="font-size:0.75rem;color:var(--text-soft);"><?= e($rv['reviewer_role']) ?></div>
              </td>
              <td>
                <div class="mono" style="color:#f59e0b;font-weight:700;"><?= (int)$rv['rating'] ?> ★</div>
                <span class="badge badge-muted"><?= e($rv['category']) ?></span>
              </td>
              <td>
                <strong><?= e($rv['headline']) ?></strong>
                <div style="font-size:0.8rem;color:var(--text-muted);"><?= e(mb_strimwidth($rv['comment'], 0, 110, '...')) ?></div>
              </td>
              <td>
                <span class="badge <?= $rv['status'] === 'approved' ? 'badge-green' : ($rv['status'] === 'pending' ? 'badge-amber' : 'badge-red') ?>">
                  <?= e(ucfirst($rv['status'])) ?>
                </span>
              </td>
              <td style="text-align:right;">
                <div style="display:inline-flex;gap:0.3rem;flex-wrap:wrap;">
                  <?php if ($rv['status'] !== 'approved'): ?>
                    <form method="post">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="review_decision">
                      <input type="hidden" name="review_id" value="<?= (int)$rv['id'] ?>">
                      <input type="hidden" name="status" value="approved">
                      <button type="submit" class="btn btn-primary btn-sm">Approve</button>
                    </form>
                  <?php endif; ?>
                  <?php if ($rv['status'] === 'approved'): ?>
                    <form method="post">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="review_decision">
                      <input type="hidden" name="review_id" value="<?= (int)$rv['id'] ?>">
                      <input type="hidden" name="status" value="hidden">
                      <button type="submit" class="btn btn-outline btn-sm">Hide</button>
                    </form>
                  <?php endif; ?>
                  <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_review">
                    <input type="hidden" name="review_id" value="<?= (int)$rv['id'] ?>">
                    <button type="submit" class="icon-btn" style="color:var(--danger);" title="Delete"><?= icon('trash', 'w-4 h-4') ?></button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card card-pad">
    <h3 style="margin:0 0 1rem;">Publish Verified Review</h3>
    <form method="post" action="<?= e(url('admin/landing.php#reviews-mod')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_review">
      <div class="form-group"><label class="form-label">Reviewer Name</label><input type="text" name="reviewer_name" class="input" required placeholder="Elena K."></div>
      <div class="grid grid-2" style="gap:0.7rem;">
        <div class="form-group"><label class="form-label">Role / Plan</label><input type="text" name="reviewer_role" class="input" value="Verified Trader"></div>
        <div class="form-group">
          <label class="form-label">Category</label>
          <select name="category" class="select"><option>Packages</option><option>AI Bots</option><option>Stocks</option><option>Copy Trading</option></select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Rating</label>
        <select name="rating" class="select"><option value="5">5 Stars</option><option value="4">4 Stars</option><option value="3">3 Stars</option></select>
      </div>
      <div class="form-group"><label class="form-label">Headline</label><input type="text" name="headline" class="input" required></div>
      <div class="form-group"><label class="form-label">Comment</label><textarea name="comment" class="textarea" rows="3" required></textarea></div>
      <button type="submit" class="btn btn-primary btn-block">Publish Verified Review</button>
    </form>
  </div>
</div>

<?php render_admin_footer(); ?>
