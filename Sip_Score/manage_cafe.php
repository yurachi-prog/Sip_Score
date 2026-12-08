<?php
/**
 * Business Owner Studio — Manage Coffee Shops & Menu Items
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

require_login('login.php');

$user = current_user();
$pdo  = get_pdo();

if (!is_owner()) {
    set_flash('warning', 'Owner Studio is for Business Owner accounts.');
    header('Location: index.php');
    exit;
}

$ownerId = (int) $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Security token mismatch. Please try again.');
        header('Location: manage_cafe.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'create_cafe') {
        $name        = trim($_POST['name'] ?? '');
        $location    = trim($_POST['location'] ?? '');
        $category    = trim($_POST['category'] ?? '');
        $hours       = trim($_POST['opening_hours'] ?? '08:00 AM - 10:00 PM');
        $priceRange  = in_array($_POST['price_range'] ?? '$$', ['$', '$$', '$$$'], true) ? $_POST['price_range'] : '$$';
        $description = trim($_POST['description'] ?? '');

        if ($name === '' || $location === '' || $category === '' || $description === '') {
            set_flash('error', 'Please fill in all coffee shop details.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO cafes (owner_id, name, location, category, description, opening_hours, price_range, accent_color)
                 VALUES (:owner_id, :name, :location, :category, :description, :opening_hours, :price_range, :accent_color)'
            );
            $stmt->execute([
                ':owner_id'      => $ownerId,
                ':name'          => mb_substr($name, 0, 120),
                ':location'      => mb_substr($location, 0, 160),
                ':category'      => mb_substr($category, 0, 60),
                ':description'   => $description,
                ':opening_hours' => mb_substr($hours, 0, 80),
                ':price_range'   => $priceRange,
                ':accent_color'  => 'cyan',
            ]);
            set_flash('success', 'Coffee shop "' . $name . '" added.');
        }
        header('Location: manage_cafe.php');
        exit;
    }

    if ($action === 'delete_cafe') {
        $cafeId = filter_input(INPUT_POST, 'cafe_id', FILTER_VALIDATE_INT) ?: 0;
        if ($cafeId > 0) {
            $stmt = $pdo->prepare('DELETE FROM cafes WHERE id = :id AND owner_id = :owner_id');
            $stmt->execute([':id' => $cafeId, ':owner_id' => $ownerId]);
            set_flash('success', 'Coffee shop deleted.');
        }
        header('Location: manage_cafe.php');
        exit;
    }

    if ($action === 'add_menu_item') {
        $cafeId      = filter_input(INPUT_POST, 'cafe_id', FILTER_VALIDATE_INT) ?: 0;
        $itemName    = trim($_POST['item_name'] ?? '');
        $itemCat     = in_array($_POST['item_category'] ?? 'Coffee', menu_categories(), true) ? $_POST['item_category'] : 'Coffee';
        $price       = (float) ($_POST['price'] ?? 0);
        $description = trim($_POST['item_description'] ?? '');

        $ownCheck = $pdo->prepare('SELECT id FROM cafes WHERE id = :id AND owner_id = :owner_id LIMIT 1');
        $ownCheck->execute([':id' => $cafeId, ':owner_id' => $ownerId]);

        if ($ownCheck->fetch() && $itemName !== '' && $price >= 0 && $description !== '') {
            $stmt = $pdo->prepare(
                'INSERT INTO menu_items (cafe_id, name, category, price, description)
                 VALUES (:cafe_id, :name, :category, :price, :description)'
            );
            $stmt->execute([
                ':cafe_id'     => $cafeId,
                ':name'        => mb_substr($itemName, 0, 120),
                ':category'    => $itemCat,
                ':price'       => $price,
                ':description' => mb_substr($description, 0, 255),
            ]);
            set_flash('success', 'Menu item "' . $itemName . '" added.');
        } else {
            set_flash('error', 'Please verify your menu item fields.');
        }
        header('Location: manage_cafe.php');
        exit;
    }

    if ($action === 'delete_menu_item') {
        $itemId = filter_input(INPUT_POST, 'menu_item_id', FILTER_VALIDATE_INT) ?: 0;
        if ($itemId > 0) {
            $stmt = $pdo->prepare(
                'DELETE m FROM menu_items m
                 INNER JOIN cafes c ON c.id = m.cafe_id
                 WHERE m.id = :id AND c.owner_id = :owner_id'
            );
            $stmt->execute([':id' => $itemId, ':owner_id' => $ownerId]);
            set_flash('success', 'Menu item deleted.');
        }
        header('Location: manage_cafe.php');
        exit;
    }
}

$ownedStmt = $pdo->prepare(
    'SELECT c.*, COALESCE(ROUND(AVG(r.rating), 1), 0) AS avg_rating, COUNT(DISTINCT r.id) AS review_count
     FROM cafes c
     LEFT JOIN reviews r ON r.cafe_id = c.id
     WHERE c.owner_id = :owner_id
     GROUP BY c.id
     ORDER BY c.created_at DESC'
);
$ownedStmt->execute([':owner_id' => $ownerId]);
$ownedCafes = $ownedStmt->fetchAll();

$pageTitle = 'Owner Studio — Sip Score';
$activeNav = 'manage';
require_once __DIR__ . '/includes/header.php';
?>

<div class="editorial-divider" style="margin-top:0.5rem;">
  <h2>Owner Studio</h2>
  <div class="divider-line" aria-hidden="true"></div>
  <span class="divider-tag"><?= count($ownedCafes) ?> Managed Shops</span>
</div>

<section class="two-col-layout">
  <article class="editorial-card">
    <div>
      <h2 style="font-size:1.25rem;text-transform:uppercase;margin-bottom:0.25rem;">Add Coffee Shop</h2>
      <p class="muted-text" style="margin-top:0;margin-bottom:1.1rem;font-size:0.86rem;">
        Register a new shop location for customers to discover and rate.
      </p>

      <form method="post" action="manage_cafe.php" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="create_cafe">

        <div>
          <label class="form-label" for="cafe-name">Shop Name</label>
          <input class="input-field" id="cafe-name" type="text" name="name" placeholder="e.g. Studio Roast Coffee" required>
        </div>

        <div>
          <label class="form-label" for="cafe-location">Location</label>
          <input class="input-field" id="cafe-location" type="text" name="location" placeholder="e.g. 210 Pine St, Midtown" required>
        </div>

        <div class="form-grid-2">
          <div>
            <label class="form-label" for="cafe-cat">Category</label>
            <select class="select-field" id="cafe-cat" name="category">
              <?php foreach (cafe_categories() as $cat): ?>
                <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label class="form-label" for="cafe-price">Price Tier</label>
            <select class="select-field" id="cafe-price" name="price_range">
              <option value="$">$</option>
              <option value="$$" selected>$$</option>
              <option value="$$$">$$$</option>
            </select>
          </div>
        </div>

        <div>
          <label class="form-label" for="cafe-hours">Opening Hours</label>
          <input class="input-field" id="cafe-hours" type="text" name="opening_hours" value="08:00 AM - 10:00 PM" required>
        </div>

        <div>
          <label class="form-label" for="cafe-desc">Description</label>
          <textarea class="textarea-field" id="cafe-desc" name="description" rows="2" placeholder="Describe your menu and space..." required></textarea>
        </div>

        <button class="btn btn-black" type="submit" style="width:100%;">Create Coffee Shop</button>
      </form>
    </div>
  </article>

  <article class="editorial-card">
    <div>
      <h2 style="font-size:1.25rem;text-transform:uppercase;margin-bottom:0.25rem;">Add Food or Drink Item</h2>
      <p class="muted-text" style="margin-top:0;margin-bottom:1.1rem;font-size:0.86rem;">
        Customers can rate each food or drink item individually.
      </p>

      <?php if (empty($ownedCafes)): ?>
        <div class="empty-state">
          <p style="margin:0;">Create a coffee shop first to add menu items.</p>
        </div>
      <?php else: ?>
        <form method="post" action="manage_cafe.php" class="form-stack">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="add_menu_item">

          <div>
            <label class="form-label" for="item-cafe">Coffee Shop</label>
            <select class="select-field" id="item-cafe" name="cafe_id">
              <?php foreach ($ownedCafes as $oc): ?>
                <option value="<?= (int) $oc['id'] ?>"><?= e($oc['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label class="form-label" for="item-name">Item Name</label>
            <input class="input-field" id="item-name" type="text" name="item_name" placeholder="e.g. Iced Caramel Cortado" required>
          </div>

          <div class="form-grid-2">
            <div>
              <label class="form-label" for="item-cat">Category</label>
              <select class="select-field" id="item-cat" name="item_category">
                <?php foreach (menu_categories() as $mc): ?>
                  <option value="<?= e($mc) ?>"><?= e($mc) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label class="form-label" for="item-price">Price ($)</label>
              <input class="input-field" id="item-price" type="number" name="price" step="0.01" min="0" value="5.50" required>
            </div>
          </div>

          <div>
            <label class="form-label" for="item-desc">Description</label>
            <input class="input-field" id="item-desc" type="text" name="item_description" maxlength="255" placeholder="Flavor profile or key ingredients..." required>
          </div>

          <button class="btn btn-black" type="submit" style="width:100%;">Add Menu Item</button>
        </form>
      <?php endif; ?>
    </div>
  </article>
</section>

<div class="editorial-divider">
  <h2>Your Shops &amp; Menus</h2>
  <div class="divider-line" aria-hidden="true"></div>
  <span class="divider-tag">Manage Listings</span>
</div>

<?php if (empty($ownedCafes)): ?>
  <div class="empty-state">
    <p style="margin:0;">You haven't created any coffee shops yet.</p>
  </div>
<?php else: ?>
  <div style="display:flex;flex-direction:column;gap:1.25rem;">
    <?php foreach ($ownedCafes as $oc): ?>
      <?php $ocItems = fetch_menu_items_by_cafe($pdo, (int) $oc['id']); ?>
      <article class="editorial-card">
        <div class="card-head-row" style="flex-wrap:wrap;">
          <div>
            <div style="display:flex;align-items:center;gap:0.55rem;flex-wrap:wrap;">
              <h3 class="card-title-upper" style="margin:0;"><?= e($oc['name']) ?></h3>
              <span class="tag-badge"><?= e($oc['category']) ?></span>
              <span class="tag-badge mono">&#9733; <?= e(format_rating((float) $oc['avg_rating'], (int) $oc['review_count'])) ?></span>
            </div>
            <div class="muted-text" style="font-size:0.82rem;margin-top:0.3rem;">
              <?= e($oc['location']) ?> &bull; <?= e($oc['opening_hours']) ?> &bull; <?= (int) $oc['review_count'] ?> reviews
            </div>
          </div>

          <div style="display:flex;gap:0.5rem;">
            <a class="btn btn-black btn-sm" href="cafe.php?id=<?= (int) $oc['id'] ?>">View &amp; Reply</a>
            <form method="post" action="manage_cafe.php" onsubmit="return confirm('Delete this coffee shop and all its menu items & reviews?');">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="delete_cafe">
              <input type="hidden" name="cafe_id" value="<?= (int) $oc['id'] ?>">
              <button class="btn btn-outline btn-sm" type="submit">Delete Shop</button>
            </form>
          </div>
        </div>

        <?php if (!empty($ocItems)): ?>
          <div class="table-frame">
            <table class="editorial-table">
              <thead>
                <tr>
                  <th>Menu Item</th>
                  <th>Category</th>
                  <th>Price</th>
                  <th style="text-align:right;">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($ocItems as $item): ?>
                  <tr>
                    <td>
                      <strong><?= e($item['name']) ?></strong>
                      <div class="muted-text" style="font-size:0.78rem;"><?= e($item['description']) ?></div>
                    </td>
                    <td><span class="tag-badge"><?= e($item['category']) ?></span></td>
                    <td class="mono">$<?= e(number_format((float) $item['price'], 2)) ?></td>
                    <td style="text-align:right;">
                      <form method="post" action="manage_cafe.php">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete_menu_item">
                        <input type="hidden" name="menu_item_id" value="<?= (int) $item['id'] ?>">
                        <button class="btn btn-outline btn-sm" type="submit">Remove</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
