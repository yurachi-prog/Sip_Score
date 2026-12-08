<?php
/**
 * Cafe Detail, Menu Item Scores, Customer Reviews & Owner Replies
 * Rating actions are blocked for Owner accounts to prevent bias.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pdo    = get_pdo();
$cafeId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$cafe   = $cafeId > 0 ? fetch_cafe_by_id($pdo, $cafeId) : null;

if (!$cafe) {
    set_flash('error', 'Coffee shop not found.');
    header('Location: index.php');
    exit;
}

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login('login.php');

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Security token mismatch. Please try again.');
        header('Location: cafe.php?id=' . $cafeId);
        exit;
    }

    $action = $_POST['action'] ?? '';
    $userId = (int) $user['id'];

    // Prevent Business Owners from submitting or editing ratings (anti-bias)
    if (in_array($action, ['create_review', 'update_review'], true) && is_owner()) {
        set_flash('warning', 'Business owner accounts cannot submit ratings to keep scores unbiased.');
        header('Location: cafe.php?id=' . $cafeId . '#reviews-feed');
        exit;
    }

    if ($action === 'create_review') {
        $menuItemId = filter_input(INPUT_POST, 'menu_item_id', FILTER_VALIDATE_INT) ?: null;
        $rating     = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT) ?: 0;
        $title      = trim($_POST['title'] ?? '');
        $comment    = trim($_POST['comment'] ?? '');

        if ($menuItemId !== null) {
            $itemCheck = $pdo->prepare('SELECT id FROM menu_items WHERE id = :mid AND cafe_id = :cid LIMIT 1');
            $itemCheck->execute([':mid' => $menuItemId, ':cid' => $cafeId]);
            if (!$itemCheck->fetch()) {
                $menuItemId = null;
            }
        }

        if ($rating < 1 || $rating > 5 || $title === '' || $comment === '') {
            set_flash('error', 'Please choose a 1-5 star rating and enter both a headline and review.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO reviews (user_id, cafe_id, menu_item_id, rating, title, comment)
                 VALUES (:user_id, :cafe_id, :menu_item_id, :rating, :title, :comment)'
            );
            $stmt->execute([
                ':user_id'      => $userId,
                ':cafe_id'      => $cafeId,
                ':menu_item_id' => $menuItemId,
                ':rating'       => $rating,
                ':title'        => mb_substr($title, 0, 120),
                ':comment'      => $comment,
            ]);
            set_flash('success', 'Your rating has been published.');
        }
        header('Location: cafe.php?id=' . $cafeId . '#reviews-feed');
        exit;
    }

    if ($action === 'update_review') {
        $reviewId = filter_input(INPUT_POST, 'review_id', FILTER_VALIDATE_INT) ?: 0;
        $rating   = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT) ?: 0;
        $title    = trim($_POST['title'] ?? '');
        $comment  = trim($_POST['comment'] ?? '');

        if ($reviewId > 0 && $rating >= 1 && $rating <= 5 && $title !== '' && $comment !== '') {
            $stmt = $pdo->prepare(
                'UPDATE reviews
                 SET rating = :rating, title = :title, comment = :comment
                 WHERE id = :id AND user_id = :user_id AND cafe_id = :cafe_id'
            );
            $stmt->execute([
                ':rating'  => $rating,
                ':title'   => mb_substr($title, 0, 120),
                ':comment' => $comment,
                ':id'      => $reviewId,
                ':user_id' => $userId,
                ':cafe_id' => $cafeId,
            ]);
            set_flash('success', 'Review updated.');
        } else {
            set_flash('error', 'Could not update review. Check all fields.');
        }
        header('Location: cafe.php?id=' . $cafeId . '#reviews-feed');
        exit;
    }

    if ($action === 'delete_review') {
        $reviewId = filter_input(INPUT_POST, 'review_id', FILTER_VALIDATE_INT) ?: 0;
        if ($reviewId > 0) {
            $stmt = $pdo->prepare('DELETE FROM reviews WHERE id = :id AND user_id = :user_id AND cafe_id = :cafe_id');
            $stmt->execute([
                ':id'      => $reviewId,
                ':user_id' => $userId,
                ':cafe_id' => $cafeId,
            ]);
            set_flash('success', 'Review removed.');
        }
        header('Location: cafe.php?id=' . $cafeId . '#reviews-feed');
        exit;
    }

    if ($action === 'add_comment') {
        $reviewId = filter_input(INPUT_POST, 'review_id', FILTER_VALIDATE_INT) ?: 0;
        $body     = trim($_POST['body'] ?? '');

        if ($reviewId > 0 && $body !== '') {
            $revCheck = $pdo->prepare('SELECT id FROM reviews WHERE id = :rid AND cafe_id = :cid LIMIT 1');
            $revCheck->execute([':rid' => $reviewId, ':cid' => $cafeId]);
            if ($revCheck->fetch()) {
                $stmt = $pdo->prepare(
                    'INSERT INTO comments (review_id, user_id, body) VALUES (:review_id, :user_id, :body)'
                );
                $stmt->execute([
                    ':review_id' => $reviewId,
                    ':user_id'   => $userId,
                    ':body'      => $body,
                ]);
                set_flash('success', 'Reply posted.');
            }
        } else {
            set_flash('error', 'Reply cannot be empty.');
        }
        header('Location: cafe.php?id=' . $cafeId . '#review-' . $reviewId);
        exit;
    }

    if ($action === 'delete_comment') {
        $commentId = filter_input(INPUT_POST, 'comment_id', FILTER_VALIDATE_INT) ?: 0;
        if ($commentId > 0) {
            $stmt = $pdo->prepare('DELETE FROM comments WHERE id = :id AND user_id = :user_id');
            $stmt->execute([
                ':id'      => $commentId,
                ':user_id' => $userId,
            ]);
            set_flash('success', 'Comment deleted.');
        }
        header('Location: cafe.php?id=' . $cafeId . '#reviews-feed');
        exit;
    }
}

$filterItemId = filter_input(INPUT_GET, 'item', FILTER_VALIDATE_INT) ?: null;
$editReviewId = filter_input(INPUT_GET, 'edit_review', FILTER_VALIDATE_INT) ?: 0;

$menuItems = fetch_menu_items_by_cafe($pdo, $cafeId);
$reviews   = fetch_reviews_with_comments($pdo, $cafeId, $filterItemId);

$avgRating   = (float) $cafe['avg_rating'];
$reviewCount = (int) $cafe['review_count'];

$pageTitle = $cafe['name'] . ' — Sip Score';
$activeNav = 'home';
require_once __DIR__ . '/includes/header.php';
?>

<div style="margin-bottom:1.1rem;">
  <a class="btn btn-outline btn-sm" href="index.php">&larr; Back to Explore</a>
</div>

<!-- Editorial Cafe Hero Frame + Black Stats Pill -->
<section class="hero-wrapper">
  <div class="hero-frame">
    <div class="hero-top-grid">
      <div>
        <span class="tag-badge" style="margin-bottom:0.65rem;"><?= e($cafe['category']) ?></span>
        <h1 class="hero-headline" style="font-size:clamp(1.85rem,4vw,3rem);"><?= e($cafe['name']) ?></h1>
      </div>
      <?php if (!is_owner()): ?>
        <a class="hero-cta-pill" href="#write-review-panel">rate shop or item</a>
      <?php else: ?>
        <a class="hero-cta-pill" href="#reviews-feed">reply to feedback</a>
      <?php endif; ?>
    </div>

    <div class="hero-sub-row">
      <p class="hero-sub-copy">
        <?= e($cafe['description']) ?><br>
        <strong><?= e($cafe['location']) ?></strong> &bull; <?= e($cafe['opening_hours']) ?> &bull; Managed by <?= e($cafe['owner_name']) ?>
      </p>
      <div class="hero-glyphs" aria-hidden="true">&#8600;</div>
    </div>
  </div>

  <div class="black-stats-pill" aria-label="Cafe Statistics">
    <div class="stat-cell">
      <strong class="mono"><?= e(format_rating($avgRating, $reviewCount)) ?>&#9733;</strong>
      <span>overall score</span>
    </div>
    <div class="stat-cell">
      <strong class="mono"><?= count($menuItems) ?></strong>
      <span>menu items</span>
    </div>
    <div class="stat-cell">
      <strong class="mono"><?= $reviewCount ?></strong>
      <span>customer ratings</span>
    </div>
    <div class="stat-cell">
      <strong class="mono"><?= e($cafe['price_range']) ?></strong>
      <span>price tier</span>
    </div>
  </div>
</section>

<!-- Menu & Item Scores Table -->
<div class="editorial-divider">
  <h2>Menu &amp; Item Scores</h2>
  <div class="divider-line" aria-hidden="true"></div>
  <span class="divider-tag"><?= count($menuItems) ?> Items</span>
</div>

<?php if (empty($menuItems)): ?>
  <div class="empty-state">
    <p style="margin:0;">No menu items listed yet for this coffee shop.</p>
  </div>
<?php else: ?>
  <div class="table-frame">
    <table class="editorial-table">
      <thead>
        <tr>
          <th>Food / Drink</th>
          <th>Category</th>
          <th>Price</th>
          <th>Rating</th>
          <th>Reviews</th>
          <?php if (!is_owner()): ?>
            <th style="text-align:right;">Action</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($menuItems as $item): ?>
          <?php
            $itemAvg   = (float) $item['avg_rating'];
            $itemCount = (int) $item['review_count'];
          ?>
          <tr>
            <td>
              <strong><?= e($item['name']) ?></strong>
              <div class="muted-text" style="font-size:0.78rem;"><?= e($item['description']) ?></div>
            </td>
            <td><span class="tag-badge"><?= e($item['category']) ?></span></td>
            <td class="mono">$<?= e(number_format((float) $item['price'], 2)) ?></td>
            <td><?= render_stars($itemAvg, $itemCount > 0) ?></td>
            <td>
              <a href="cafe.php?id=<?= $cafeId ?>&item=<?= (int) $item['id'] ?>#reviews-feed" style="text-decoration:underline;font-size:0.82rem;">
                <?= $itemCount ?> <?= $itemCount === 1 ? 'review' : 'reviews' ?>
              </a>
            </td>
            <?php if (!is_owner()): ?>
              <td style="text-align:right;">
                <button type="button" class="btn btn-black btn-sm" data-rate-item-id="<?= (int) $item['id'] ?>">
                  Rate Item
                </button>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<!-- Rate Shop or Item Section (Disabled for Owners) -->
<div class="editorial-divider" id="write-review-panel">
  <h2><?= is_owner() ? 'Owner Policy' : 'Submit a Rating' ?></h2>
  <div class="divider-line" aria-hidden="true"></div>
  <span class="divider-tag"><?= is_owner() ? 'Replies Enabled' : 'Shop or Menu Item' ?></span>
</div>

<?php if (is_owner()): ?>
  <section class="owner-notice-card">
    <div>
      <h3>Owner Account &mdash; Rating Disabled to Avoid Bias</h3>
      <p>
        Owners cannot submit ratings or reviews on any shop or menu item. You can still reply to customer reviews below to respond to feedback.
      </p>
    </div>
    <a class="btn btn-white" href="manage_cafe.php">Manage Menu &rarr;</a>
  </section>
<?php elseif (!$user): ?>
  <div class="demo-box" style="margin-top:0;">
    <a href="login.php" style="font-weight:700;text-decoration:underline;">Sign in as a customer</a> or
    <a href="register.php" style="font-weight:700;text-decoration:underline;">create an account</a> to rate this coffee shop or its menu items.
  </div>
<?php else: ?>
  <section class="rating-box" style="padding:1.65rem;">
    <form method="post" action="cafe.php?id=<?= $cafeId ?>" class="form-stack">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="create_review">

      <div class="form-grid-2">
        <div>
          <label class="form-label" for="review-menu-item">What are you rating?</label>
          <select class="select-field" id="review-menu-item" name="menu_item_id">
            <option value="">Coffee Shop Overall (<?= e($cafe['name']) ?>)</option>
            <?php foreach ($menuItems as $item): ?>
              <option value="<?= (int) $item['id'] ?>">
                Food / Drink: <?= e($item['name']) ?> ($<?= e(number_format((float) $item['price'], 2)) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <span class="form-label">Star Score</span>
          <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
            <div class="star-picker" data-star-picker>
              <?php for ($s = 5; $s >= 1; $s--): ?>
                <input type="radio" id="new-star-<?= $s ?>" name="rating" value="<?= $s ?>" <?= $s === 5 ? 'checked' : '' ?> required>
                <label for="new-star-<?= $s ?>" title="<?= $s ?> stars">&#9733;</label>
              <?php endfor; ?>
            </div>
            <span class="muted-text mono" data-rating-readout style="font-size:0.8rem;"></span>
          </div>
        </div>
      </div>

      <div>
        <label class="form-label" for="review-title">Headline</label>
        <input class="input-field" id="review-title" type="text" name="title" maxlength="120" placeholder="Summarize your experience..." required>
      </div>

      <div>
        <label class="form-label" for="review-comment">Review</label>
        <textarea class="textarea-field" id="review-comment" name="comment" rows="3" placeholder="Share taste notes, service, or atmosphere..." required></textarea>
      </div>

      <button class="btn btn-black" type="submit" style="width:100%;">Publish Rating</button>
    </form>
  </section>
<?php endif; ?>

<!-- Reviews & Comments Feed -->
<div class="editorial-divider" id="reviews-feed">
  <h2>Reviews &amp; Comments (<?= count($reviews) ?>)</h2>
  <div class="divider-line" aria-hidden="true"></div>
  <?php if ($filterItemId): ?>
    <a class="btn btn-outline btn-sm" href="cafe.php?id=<?= $cafeId ?>#reviews-feed">Show All Reviews</a>
  <?php else: ?>
    <span class="divider-tag">Customer Feedback</span>
  <?php endif; ?>
</div>

<?php if (empty($reviews)): ?>
  <div class="empty-state">
    <p style="margin:0;">No reviews match this selection yet.</p>
  </div>
<?php else: ?>
  <section class="reviews-grid">
    <?php foreach ($reviews as $rev): ?>
      <?php
        $isAuthor      = $user && !is_owner() && ((int) $user['id'] === (int) $rev['user_id']);
        $isEditingThis = $isAuthor && ($editReviewId === (int) $rev['id']);
      ?>
      <article class="review-card" id="review-<?= (int) $rev['id'] ?>">
        <div class="review-head">
          <div style="display:flex;align-items:center;gap:0.65rem;">
            <span class="avatar-dot"><?= e(strtoupper(substr($rev['username'], 0, 1))) ?></span>
            <div>
              <strong style="font-size:0.9rem;"><?= e($rev['username']) ?></strong>
              <div class="muted-text" style="font-size:0.75rem;">
                <?= e(date('M j, Y · g:i A', strtotime($rev['created_at']))) ?>
              </div>
            </div>
          </div>
          <?= render_stars((float) $rev['rating'], true) ?>
        </div>

        <span class="tag-badge" style="width:fit-content;">
          <?= !empty($rev['menu_item_name']) ? 'Food / Drink: ' . e($rev['menu_item_name']) : 'Coffee Shop Overall' ?>
        </span>

        <?php if ($isEditingThis): ?>
          <form method="post" action="cafe.php?id=<?= $cafeId ?>" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="update_review">
            <input type="hidden" name="review_id" value="<?= (int) $rev['id'] ?>">

            <div class="star-picker" data-star-picker>
              <?php for ($s = 5; $s >= 1; $s--): ?>
                <input type="radio" id="edit-star-<?= (int) $rev['id'] ?>-<?= $s ?>" name="rating" value="<?= $s ?>" <?= ((int) $rev['rating'] === $s) ? 'checked' : '' ?> required>
                <label for="edit-star-<?= (int) $rev['id'] ?>-<?= $s ?>">&#9733;</label>
              <?php endfor; ?>
            </div>

            <input class="input-field" type="text" name="title" value="<?= e($rev['title']) ?>" maxlength="120" required>
            <textarea class="textarea-field" name="comment" rows="3" required><?= e($rev['comment']) ?></textarea>

            <div style="display:flex;gap:0.5rem;">
              <button class="btn btn-black btn-sm" type="submit">Save</button>
              <a class="btn btn-outline btn-sm" href="cafe.php?id=<?= $cafeId ?>#review-<?= (int) $rev['id'] ?>">Cancel</a>
            </div>
          </form>
        <?php else: ?>
          <h3 style="font-size:0.98rem;margin:0;"><?= e($rev['title']) ?></h3>
          <p class="muted-text" style="margin:0;font-size:0.86rem;"><?= nl2br(e($rev['comment'])) ?></p>

          <?php if ($isAuthor): ?>
            <div style="display:flex;gap:0.45rem;align-items:center;">
              <a class="btn btn-outline btn-sm" href="cafe.php?id=<?= $cafeId ?>&edit_review=<?= (int) $rev['id'] ?>#review-<?= (int) $rev['id'] ?>">Edit</a>
              <form method="post" action="cafe.php?id=<?= $cafeId ?>" onsubmit="return confirm('Delete this review?');">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete_review">
                <input type="hidden" name="review_id" value="<?= (int) $rev['id'] ?>">
                <button class="btn btn-outline btn-sm" type="submit">Delete</button>
              </form>
            </div>
          <?php endif; ?>
        <?php endif; ?>

        <?php if (!empty($rev['comments']) || $user): ?>
          <div class="comment-thread">
            <?php foreach ($rev['comments'] as $cm): ?>
              <div class="comment-item">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;margin-bottom:0.2rem;">
                  <div>
                    <strong><?= e($cm['username']) ?></strong>
                    <?php if ($cm['role'] === 'owner'): ?>
                      <span class="owner-chip">Owner</span>
                    <?php endif; ?>
                    <span class="muted-text" style="font-size:0.74rem;margin-left:0.25rem;">
                      <?= e(date('M j, Y', strtotime($cm['created_at']))) ?>
                    </span>
                  </div>
                  <?php if ($user && ((int) $user['id'] === (int) $cm['user_id'])): ?>
                    <form method="post" action="cafe.php?id=<?= $cafeId ?>">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="delete_comment">
                      <input type="hidden" name="comment_id" value="<?= (int) $cm['id'] ?>">
                      <button type="submit" class="btn btn-outline btn-sm" style="padding:0.15rem 0.55rem;font-size:0.7rem;">Remove</button>
                    </form>
                  <?php endif; ?>
                </div>
                <div><?= nl2br(e($cm['body'])) ?></div>
              </div>
            <?php endforeach; ?>

            <?php if ($user): ?>
              <form method="post" action="cafe.php?id=<?= $cafeId ?>" class="inline-reply-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="add_comment">
                <input type="hidden" name="review_id" value="<?= (int) $rev['id'] ?>">
                <input class="input-field" type="text" name="body" placeholder="<?= is_owner() ? 'Post an owner reply...' : 'Write a reply...' ?>" style="padding:0.45rem 0.75rem;font-size:0.83rem;" required>
                <button class="btn btn-black btn-sm" type="submit">Reply</button>
              </form>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
