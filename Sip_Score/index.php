<?php
/**
 * Sip Score — Minimalist Black & Off-White Editorial Dashboard
 * Includes direct rating for Coffee Shops & Food/Drinks (disabled for Owners to prevent bias).
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pdo  = get_pdo();
$user = current_user();

// Handle Direct Rating Submissions (Blocked for Owner Accounts to Prevent Bias)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login('login.php');

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Security token mismatch. Please try again.');
        header('Location: index.php');
        exit;
    }

    if (is_owner()) {
        set_flash('warning', 'Business owner accounts cannot submit ratings to keep scores unbiased.');
        header('Location: index.php');
        exit;
    }

    $action  = $_POST['action'] ?? '';
    $rating  = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT) ?: 0;
    $title   = trim($_POST['title'] ?? '');
    $comment = trim($_POST['comment'] ?? '');
    $userId  = (int) $user['id'];

    if ($action === 'quick_rate_shop') {
        $cafeId = filter_input(INPUT_POST, 'cafe_id', FILTER_VALIDATE_INT) ?: 0;
        $cafeCheck = $pdo->prepare('SELECT id, name FROM cafes WHERE id = :id LIMIT 1');
        $cafeCheck->execute([':id' => $cafeId]);
        $targetCafe = $cafeCheck->fetch();

        if (!$targetCafe || $rating < 1 || $rating > 5 || $title === '' || $comment === '') {
            set_flash('error', 'Please select a coffee shop, a 1-5 star score, and enter your review.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO reviews (user_id, cafe_id, menu_item_id, rating, title, comment)
                 VALUES (:user_id, :cafe_id, NULL, :rating, :title, :comment)'
            );
            $stmt->execute([
                ':user_id' => $userId,
                ':cafe_id' => $cafeId,
                ':rating'  => $rating,
                ':title'   => mb_substr($title, 0, 120),
                ':comment' => $comment,
            ]);
            set_flash('success', 'Rated coffee shop "' . $targetCafe['name'] . '" (' . $rating . '/5).');
        }
        header('Location: index.php#reviews-feed');
        exit;
    }

    if ($action === 'quick_rate_food') {
        $menuItemId = filter_input(INPUT_POST, 'menu_item_id', FILTER_VALIDATE_INT) ?: 0;
        $itemCheck = $pdo->prepare('SELECT id, cafe_id, name FROM menu_items WHERE id = :id LIMIT 1');
        $itemCheck->execute([':id' => $menuItemId]);
        $targetItem = $itemCheck->fetch();

        if (!$targetItem || $rating < 1 || $rating > 5 || $title === '' || $comment === '') {
            set_flash('error', 'Please select a food or drink item, a 1-5 star score, and enter your review.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO reviews (user_id, cafe_id, menu_item_id, rating, title, comment)
                 VALUES (:user_id, :cafe_id, :menu_item_id, :rating, :title, :comment)'
            );
            $stmt->execute([
                ':user_id'      => $userId,
                ':cafe_id'      => (int) $targetItem['cafe_id'],
                ':menu_item_id' => $menuItemId,
                ':rating'       => $rating,
                ':title'        => mb_substr($title, 0, 120),
                ':comment'      => $comment,
            ]);
            set_flash('success', 'Rated "' . $targetItem['name'] . '" (' . $rating . '/5).');
        }
        header('Location: index.php#reviews-feed');
        exit;
    }
}

$search       = trim($_GET['q'] ?? '');
$category     = trim($_GET['category'] ?? 'All');
$sort         = trim($_GET['sort'] ?? 'top');
$itemCategory = trim($_GET['item_cat'] ?? 'All');

$stats         = fetch_platform_stats($pdo);
$allCafes      = fetch_cafes($pdo, '', 'All', 'top');
$cafes         = fetch_cafes($pdo, $search, $category, $sort);
$allMenuItems  = fetch_all_menu_items($pdo, '');
$menuItems     = fetch_all_menu_items($pdo, $itemCategory);
$recentReviews = fetch_recent_reviews($pdo, 6);
$categories    = array_merge(['All'], cafe_categories());
$foodCats      = array_merge(['All'], menu_categories());

$pageTitle = 'Sip Score — Cafe, Coffee & Food Rating System';
$activeNav = 'home';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Editorial Hero Frame + Floating Solid Black Stats Pill -->
<section class="hero-wrapper">
  <div class="hero-frame">
    <div class="hero-top-grid">
      <h1 class="hero-headline">Rate Every<br>Sip &amp; Plate</h1>
      <?php if (is_owner()): ?>
        <a class="hero-cta-pill" href="manage_cafe.php">open owner studio</a>
      <?php else: ?>
        <a class="hero-cta-pill" href="#rate-panel">rate a shop or food</a>
      <?php endif; ?>
    </div>

    <div class="hero-sub-row">
      <p class="hero-sub-copy">
        Discover standout coffee shops, espresso bars, and artisan plates. Score a coffee shop overall or rate individual food and drink items directly.
      </p>
      <div class="hero-glyphs" aria-hidden="true">// &uarr;</div>
    </div>
  </div>

  <div class="black-stats-pill" aria-label="Platform Statistics">
    <div class="stat-cell">
      <strong class="mono"><?= (int) $stats['total_cafes'] ?>+</strong>
      <span>coffee shops</span>
    </div>
    <div class="stat-cell">
      <strong class="mono"><?= (int) $stats['total_items'] ?></strong>
      <span>food &amp; drinks</span>
    </div>
    <div class="stat-cell">
      <strong class="mono"><?= (int) $stats['total_reviews'] ?></strong>
      <span>verified reviews</span>
    </div>
    <div class="stat-cell">
      <strong class="mono"><?= e((string) $stats['global_avg']) ?>&#9733;</strong>
      <span>average score</span>
    </div>
  </div>
</section>

<!-- Direct Rating Section (Hidden/Disabled for Business Owner Accounts) -->
<div class="editorial-divider" id="rate-panel">
  <h2><?= is_owner() ? 'Owner Policy' : 'Direct Rating' ?></h2>
  <div class="divider-line" aria-hidden="true"></div>
  <span class="divider-tag"><?= is_owner() ? 'Unbiased Community Scores' : 'Coffee Shop or Food Item' ?></span>
</div>

<?php if (is_owner()): ?>
  <section class="owner-notice-card">
    <div>
      <h3>Owner Account &mdash; Rating Disabled to Avoid Bias</h3>
      <p>
        To keep Sip Score trustworthy and unbiased, business owner accounts cannot rate coffee shops or food items. You can manage your shop listings, curate menu items, and reply directly to customer reviews.
      </p>
    </div>
    <a class="btn btn-white" href="manage_cafe.php">Go to Owner Studio &rarr;</a>
  </section>
<?php else: ?>
  <section class="rating-box">
    <div class="pill-tabs-bar" role="tablist" aria-label="Direct Rating Target">
      <button type="button" class="pill-tab is-active" data-tab-target="shop" role="tab" aria-selected="true">
        Rate Coffee Shop
      </button>
      <button type="button" class="pill-tab" data-tab-target="food" role="tab" aria-selected="false">
        Rate Food / Drink
      </button>
    </div>

    <!-- Tab 1: Direct Coffee Shop Rating -->
    <div class="tab-pane is-active" data-tab-pane="shop">
      <form method="post" action="index.php" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="quick_rate_shop">

        <div class="form-grid-2">
          <div>
            <label class="form-label" for="direct-cafe-id">Select Coffee Shop</label>
            <select class="select-field" id="direct-cafe-id" name="cafe_id" required>
              <?php foreach ($allCafes as $c): ?>
                <option value="<?= (int) $c['id'] ?>">
                  <?= e($c['name']) ?> &mdash; <?= e($c['category']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <span class="form-label">Star Score</span>
            <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
              <div class="star-picker" data-star-picker>
                <?php for ($s = 5; $s >= 1; $s--): ?>
                  <input type="radio" id="shop-star-<?= $s ?>" name="rating" value="<?= $s ?>" <?= $s === 5 ? 'checked' : '' ?> required>
                  <label for="shop-star-<?= $s ?>" title="<?= $s ?> stars">&#9733;</label>
                <?php endfor; ?>
              </div>
              <span class="muted-text mono" data-rating-readout style="font-size:0.8rem;"></span>
            </div>
          </div>
        </div>

        <div class="form-grid-2">
          <div>
            <label class="form-label" for="shop-title">Headline</label>
            <input class="input-field" id="shop-title" type="text" name="title" maxlength="120" placeholder="e.g. Clean seating and fast espresso bar" required>
          </div>
          <div>
            <label class="form-label" for="shop-comment">Review</label>
            <input class="input-field" id="shop-comment" type="text" name="comment" placeholder="Share vibe, service, or ambiance notes..." required>
          </div>
        </div>

        <?php if ($user): ?>
          <button class="btn btn-black" type="submit" style="width:100%;">Submit Coffee Shop Rating</button>
        <?php else: ?>
          <a class="btn btn-black" href="login.php" style="width:100%;">Sign In as Customer to Submit Shop Rating</a>
        <?php endif; ?>
      </form>
    </div>

    <!-- Tab 2: Direct Food / Drink Rating -->
    <div class="tab-pane" data-tab-pane="food">
      <form method="post" action="index.php" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="quick_rate_food">

        <div class="form-grid-2">
          <div>
            <label class="form-label" for="direct-food-id">Select Food or Drink Item</label>
            <select class="select-field" id="direct-food-id" name="menu_item_id" required>
              <?php foreach ($allMenuItems as $mi): ?>
                <option value="<?= (int) $mi['id'] ?>">
                  <?= e($mi['name']) ?> &mdash; <?= e($mi['cafe_name']) ?> ($<?= e(number_format((float) $mi['price'], 2)) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <span class="form-label">Star Score</span>
            <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
              <div class="star-picker" data-star-picker>
                <?php for ($s = 5; $s >= 1; $s--): ?>
                  <input type="radio" id="food-star-<?= $s ?>" name="rating" value="<?= $s ?>" <?= $s === 5 ? 'checked' : '' ?> required>
                  <label for="food-star-<?= $s ?>" title="<?= $s ?> stars">&#9733;</label>
                <?php endfor; ?>
              </div>
              <span class="muted-text mono" data-rating-readout style="font-size:0.8rem;"></span>
            </div>
          </div>
        </div>

        <div class="form-grid-2">
          <div>
            <label class="form-label" for="food-title">Headline</label>
            <input class="input-field" id="food-title" type="text" name="title" maxlength="120" placeholder="e.g. Crisp crust and balanced sweetness" required>
          </div>
          <div>
            <label class="form-label" for="food-comment">Review</label>
            <input class="input-field" id="food-comment" type="text" name="comment" placeholder="Share flavor, portion, or quality notes..." required>
          </div>
        </div>

        <?php if ($user): ?>
          <button class="btn btn-black" type="submit" style="width:100%;">Submit Food / Drink Rating</button>
        <?php else: ?>
          <a class="btn btn-black" href="login.php" style="width:100%;">Sign In as Customer to Submit Food Rating</a>
        <?php endif; ?>
      </form>
    </div>
  </section>
<?php endif; ?>

<!-- Coffee Shops 3-Column Editorial Directory -->
<div class="editorial-divider" id="cafes-section">
  <h2>Coffee Shops</h2>
  <div class="divider-line" aria-hidden="true"></div>
  <span class="divider-tag"><?= count($cafes) ?> Listed Spots</span>
</div>

<div class="filter-strip">
  <form method="get" action="index.php" class="search-inline">
    <input type="hidden" name="category" value="<?= e($category) ?>">
    <input type="hidden" name="item_cat" value="<?= e($itemCategory) ?>">
    <input
      class="input-field"
      type="search"
      name="q"
      value="<?= e($search) ?>"
      placeholder="Search coffee shops or locations..."
      aria-label="Search coffee shops"
    >
    <select class="select-field" name="sort" style="width:auto;min-width:145px;" aria-label="Sort cafes">
      <option value="top" <?= $sort === 'top' ? 'selected' : '' ?>>Highest Rated</option>
      <option value="reviews" <?= $sort === 'reviews' ? 'selected' : '' ?>>Most Reviewed</option>
      <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
    </select>
    <button class="btn btn-black btn-sm" type="submit">Filter</button>
  </form>

  <div class="pill-strip">
    <?php foreach ($categories as $cat): ?>
      <?php
        $chipUrl = 'index.php?' . http_build_query([
            'category' => $cat,
            'q'        => $search,
            'sort'     => $sort,
            'item_cat' => $itemCategory,
        ]) . '#cafes-section';
        $isSelected = ($category === $cat || ($category === '' && $cat === 'All'));
      ?>
      <a class="cat-pill <?= $isSelected ? 'is-selected' : '' ?>" href="<?= e($chipUrl) ?>"><?= e($cat) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<?php if (empty($cafes)): ?>
  <div class="empty-state">
    <p style="margin:0 0 0.75rem;">No coffee shops matched your search.</p>
    <a class="btn btn-outline btn-sm" href="index.php#cafes-section">Reset Filter</a>
  </div>
<?php else: ?>
  <section class="cards-3col" aria-label="Coffee Shops">
    <?php foreach ($cafes as $cafe): ?>
      <?php
        $avgRating   = (float) $cafe['avg_rating'];
        $reviewCount = (int) $cafe['review_count'];
      ?>
      <article class="editorial-card">
        <div>
          <div class="card-head-row">
            <div>
              <h3 class="card-title-upper">
                <a href="cafe.php?id=<?= (int) $cafe['id'] ?>"><?= e($cafe['name']) ?></a>
              </h3>
              <span class="tag-badge"><?= e($cafe['category']) ?></span>
            </div>
            <span class="corner-arrow" aria-hidden="true">&#8600;</span>
          </div>

          <ul class="bullet-specs">
            <li><?= e($cafe['location']) ?></li>
            <li><?= e($cafe['opening_hours']) ?></li>
            <li><?= (int) $cafe['menu_count'] ?> menu items &bull; Price <?= e($cafe['price_range']) ?></li>
          </ul>
        </div>

        <div>
          <div class="card-score-row">
            <div>
              <?= render_stars($avgRating) ?>
              <div class="muted-text" style="font-size:0.75rem;">
                <?= $reviewCount ?> <?= $reviewCount === 1 ? 'review' : 'reviews' ?>
              </div>
            </div>
            <span class="big-price-or-score mono">
              <?= e(format_rating($avgRating, $reviewCount)) ?>
            </span>
          </div>

          <div class="card-btn-row" style="margin-top:0.85rem;">
            <?php if (!is_owner()): ?>
              <button type="button" class="btn btn-outline btn-sm" style="flex:1;" data-rate-cafe-id="<?= (int) $cafe['id'] ?>">
                Rate Shop
              </button>
            <?php endif; ?>
            <a class="btn btn-black btn-sm" style="flex:1;" href="cafe.php?id=<?= (int) $cafe['id'] ?>">
              View Menu
            </a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </section>
<?php endif; ?>

<!-- Food & Drinks Table -->
<div class="editorial-divider" id="food-section">
  <h2>Food &amp; Drinks</h2>
  <div class="divider-line" aria-hidden="true"></div>
  <span class="divider-tag">Menu Item Scores</span>
</div>

<div class="pill-strip" style="margin-bottom:1rem;">
  <?php foreach ($foodCats as $fc): ?>
    <?php
      $fcUrl = 'index.php?' . http_build_query([
          'category' => $category,
          'q'        => $search,
          'sort'     => $sort,
          'item_cat' => $fc,
      ]) . '#food-section';
      $fcSelected = ($itemCategory === $fc || ($itemCategory === '' && $fc === 'All'));
    ?>
    <a class="cat-pill <?= $fcSelected ? 'is-selected' : '' ?>" href="<?= e($fcUrl) ?>"><?= e($fc) ?></a>
  <?php endforeach; ?>
</div>

<?php if (empty($menuItems)): ?>
  <div class="empty-state">
    <p style="margin:0;">No menu items found in this category.</p>
  </div>
<?php else: ?>
  <div class="table-frame">
    <table class="editorial-table">
      <thead>
        <tr>
          <th>Food / Drink</th>
          <th>Coffee Shop</th>
          <th>Category</th>
          <th>Price</th>
          <th>Rating</th>
          <th style="text-align:right;"><?= is_owner() ? 'Shop' : 'Action' ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($menuItems as $mi): ?>
          <?php
            $miAvg   = (float) $mi['avg_rating'];
            $miCount = (int) $mi['review_count'];
          ?>
          <tr>
            <td>
              <strong><?= e($mi['name']) ?></strong>
              <div class="muted-text" style="font-size:0.78rem;"><?= e($mi['description']) ?></div>
            </td>
            <td>
              <a href="cafe.php?id=<?= (int) $mi['cafe_id'] ?>" style="font-weight:600;text-decoration:underline;">
                <?= e($mi['cafe_name']) ?>
              </a>
            </td>
            <td><span class="tag-badge"><?= e($mi['category']) ?></span></td>
            <td class="mono">$<?= e(number_format((float) $mi['price'], 2)) ?></td>
            <td>
              <?= render_stars($miAvg, $miCount > 0) ?>
              <span class="muted-text" style="font-size:0.75rem;">(<?= $miCount ?>)</span>
            </td>
            <td style="text-align:right;white-space:nowrap;">
              <?php if (is_owner()): ?>
                <a class="btn btn-outline btn-sm" href="cafe.php?id=<?= (int) $mi['cafe_id'] ?>">View Shop</a>
              <?php else: ?>
                <button type="button" class="btn btn-black btn-sm" data-rate-food-id="<?= (int) $mi['id'] ?>">
                  Rate Item
                </button>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<!-- Recent Community Reviews -->
<div class="editorial-divider" id="reviews-feed">
  <h2>Community Reviews</h2>
  <div class="divider-line" aria-hidden="true"></div>
  <span class="divider-tag">Latest Feedback</span>
</div>

<?php if (empty($recentReviews)): ?>
  <div class="empty-state">
    <p style="margin:0;">No reviews yet.</p>
  </div>
<?php else: ?>
  <section class="reviews-grid" aria-label="Recent Reviews">
    <?php foreach ($recentReviews as $rev): ?>
      <article class="review-card">
        <div class="review-head">
          <div style="display:flex;align-items:center;gap:0.65rem;">
            <span class="avatar-dot"><?= e(strtoupper(substr($rev['username'], 0, 1))) ?></span>
            <div>
              <strong style="font-size:0.9rem;"><?= e($rev['username']) ?></strong>
              <div class="muted-text" style="font-size:0.75rem;">
                <?= e(date('M j, Y', strtotime($rev['created_at']))) ?>
              </div>
            </div>
          </div>
          <?= render_stars((float) $rev['rating'], true) ?>
        </div>

        <a class="tag-badge" style="width:fit-content;" href="cafe.php?id=<?= (int) $rev['cafe_id'] ?>">
          <?= e($rev['cafe_name']) ?> &middot; <?= !empty($rev['menu_item_name']) ? e($rev['menu_item_name']) : 'Coffee Shop Overall' ?>
        </a>

        <h3 style="font-size:0.98rem;margin:0;"><?= e($rev['title']) ?></h3>
        <p class="muted-text" style="margin:0;font-size:0.86rem;"><?= e($rev['comment']) ?></p>
      </article>
    <?php endforeach; ?>
  </section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
