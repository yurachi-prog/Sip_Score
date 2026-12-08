<?php
/**
 * Shared Presentation & Prepared-Statement Query Helpers
 */

require_once __DIR__ . '/../config/db.php';

/**
 * Escapes HTML output to protect against XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Formats an average score nicely (e.g., 4.8 or "New").
 */
function format_rating(?float $avg, int $count = 0): string
{
    if ($count === 0 || $avg === null) {
        return 'New';
    }
    return number_format($avg, 1);
}

/**
 * Renders glowing SVG/typographic star indicators for a rating out of 5.
 */
function render_stars(float $rating, bool $showNumeric = false): string
{
    $rounded = (int) round($rating);
    $html = '<span class="star-display" aria-label="' . e(number_format($rating, 1)) . ' out of 5 stars">';
    for ($i = 1; $i <= 5; $i++) {
        $filledClass = $i <= $rounded ? 'is-filled' : 'is-empty';
        $html .= '<span class="star-glyph ' . $filledClass . '">&#9733;</span>';
    }
    if ($showNumeric) {
        $html .= '<span class="star-value">' . e(number_format($rating, 1)) . '</span>';
    }
    $html .= '</span>';
    return $html;
}

/**
 * Allowed cafe categories and neon accents.
 */
function cafe_categories(): array
{
    return [
        'Specialty Coffee',
        'Artisan Bakery',
        'Matcha Bar',
        'Brunch & Bistro',
        'Late-Night Cafe',
    ];
}

function menu_categories(): array
{
    return [
        'Coffee',
        'Signature Drinks',
        'Matcha & Tea',
        'Pastries',
        'Food',
    ];
}

function neon_accents(): array
{
    return [
        'cyan'    => 'Neon Cyan',
        'magenta' => 'Electric Berry',
        'amber'   => 'Cyber Espresso',
        'lime'    => 'Matcha Volt',
    ];
}

/**
 * Fetches cafes with optional search/category filter and dynamic average rating stats.
 */
function fetch_cafes(PDO $pdo, string $search = '', string $category = '', string $sort = 'top'): array
{
    $sql = "
        SELECT
            c.*,
            u.username AS owner_name,
            COALESCE(ROUND(AVG(r.rating), 2), 0) AS avg_rating,
            COUNT(DISTINCT r.id) AS review_count,
            COUNT(DISTINCT m.id) AS menu_count
        FROM cafes c
        INNER JOIN users u ON u.id = c.owner_id
        LEFT JOIN reviews r ON r.cafe_id = c.id
        LEFT JOIN menu_items m ON m.cafe_id = c.id
        WHERE 1 = 1
    ";

    $params = [];

    if ($search !== '') {
        $sql .= " AND (c.name LIKE :search_name OR c.location LIKE :search_loc OR c.description LIKE :search_desc)";
        $like = '%' . $search . '%';
        $params[':search_name'] = $like;
        $params[':search_loc']  = $like;
        $params[':search_desc'] = $like;
    }

    if ($category !== '' && $category !== 'All') {
        $sql .= " AND c.category = :category";
        $params[':category'] = $category;
    }

    $sql .= " GROUP BY c.id, u.username";

    switch ($sort) {
        case 'reviews':
            $sql .= " ORDER BY review_count DESC, avg_rating DESC, c.created_at DESC";
            break;
        case 'newest':
            $sql .= " ORDER BY c.created_at DESC";
            break;
        case 'top':
        default:
            $sql .= " ORDER BY avg_rating DESC, review_count DESC, c.created_at DESC";
            break;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Fetches global platform stats for the hero bar.
 */
function fetch_platform_stats(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT
            (SELECT COUNT(*) FROM cafes) AS total_cafes,
            (SELECT COUNT(*) FROM menu_items) AS total_items,
            (SELECT COUNT(*) FROM reviews) AS total_reviews,
            (SELECT COALESCE(ROUND(AVG(rating), 1), 0) FROM reviews) AS global_avg
    ");
    return $stmt->fetch() ?: [
        'total_cafes'   => 0,
        'total_items'   => 0,
        'total_reviews' => 0,
        'global_avg'    => 0,
    ];
}

/**
 * Fetches recent community reviews across all cafes and menu items.
 */
function fetch_recent_reviews(PDO $pdo, int $limit = 6): array
{
    $stmt = $pdo->prepare("
        SELECT
            r.*,
            u.username,
            u.role,
            c.name AS cafe_name,
            c.accent_color,
            m.name AS menu_item_name
        FROM reviews r
        INNER JOIN users u ON u.id = r.user_id
        INNER JOIN cafes c ON c.id = r.cafe_id
        LEFT JOIN menu_items m ON m.id = r.menu_item_id
        ORDER BY r.created_at DESC
        LIMIT :lim
    ");
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Fetches a single cafe with aggregate rating stats.
 */
function fetch_cafe_by_id(PDO $pdo, int $cafeId): ?array
{
    $stmt = $pdo->prepare("
        SELECT
            c.*,
            u.username AS owner_name,
            COALESCE(ROUND(AVG(r.rating), 2), 0) AS avg_rating,
            COUNT(r.id) AS review_count
        FROM cafes c
        INNER JOIN users u ON u.id = c.owner_id
        LEFT JOIN reviews r ON r.cafe_id = c.id
        WHERE c.id = :id
        GROUP BY c.id, u.username
    ");
    $stmt->execute([':id' => $cafeId]);
    $cafe = $stmt->fetch();
    return $cafe ?: null;
}

/**
 * Fetches all menu items for a cafe along with each item's average rating and review count.
 */
function fetch_menu_items_by_cafe(PDO $pdo, int $cafeId): array
{
    $stmt = $pdo->prepare("
        SELECT
            m.*,
            COALESCE(ROUND(AVG(r.rating), 2), 0) AS avg_rating,
            COUNT(r.id) AS review_count
        FROM menu_items m
        LEFT JOIN reviews r ON r.menu_item_id = m.id
        WHERE m.cafe_id = :cafe_id
        GROUP BY m.id
        ORDER BY FIELD(m.category, 'Signature Drinks', 'Coffee', 'Matcha & Tea', 'Pastries', 'Food'), m.name ASC
    ");
    $stmt->execute([':cafe_id' => $cafeId]);
    return $stmt->fetchAll();
}

/**
 * Fetches all reviews for a cafe and groups their comments underneath.
 */
function fetch_reviews_with_comments(PDO $pdo, int $cafeId, ?int $filterMenuItemId = null): array
{
    $sql = "
        SELECT
            r.*,
            u.username,
            u.role,
            m.name AS menu_item_name,
            m.category AS menu_item_category
        FROM reviews r
        INNER JOIN users u ON u.id = r.user_id
        LEFT JOIN menu_items m ON m.id = r.menu_item_id
        WHERE r.cafe_id = :cafe_id
    ";
    $params = [':cafe_id' => $cafeId];

    if ($filterMenuItemId !== null && $filterMenuItemId > 0) {
        $sql .= " AND r.menu_item_id = :menu_item_id";
        $params[':menu_item_id'] = $filterMenuItemId;
    }

    $sql .= " ORDER BY r.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $reviews = $stmt->fetchAll();

    if (empty($reviews)) {
        return [];
    }

    $reviewIds = array_column($reviews, 'id');
    $placeholders = implode(',', array_fill(0, count($reviewIds), '?'));

    $commentStmt = $pdo->prepare("
        SELECT
            cm.*,
            u.username,
            u.role
        FROM comments cm
        INNER JOIN users u ON u.id = cm.user_id
        WHERE cm.review_id IN ($placeholders)
        ORDER BY cm.created_at ASC
    ");
    $commentStmt->execute($reviewIds);
    $allComments = $commentStmt->fetchAll();

    $commentsByReview = [];
    foreach ($allComments as $comment) {
        $commentsByReview[(int) $comment['review_id']][] = $comment;
    }

    foreach ($reviews as &$review) {
        $review['comments'] = $commentsByReview[(int) $review['id']] ?? [];
    }
    unset($review);

    return $reviews;
}

/**
 * Fetches all menu items across all cafes with cafe name and dynamic item rating stats.
 */
function fetch_all_menu_items(PDO $pdo, string $itemCategory = ''): array
{
    $sql = "
        SELECT
            m.*,
            c.name AS cafe_name,
            c.location AS cafe_location,
            COALESCE(ROUND(AVG(r.rating), 2), 0) AS avg_rating,
            COUNT(r.id) AS review_count
        FROM menu_items m
        INNER JOIN cafes c ON c.id = m.cafe_id
        LEFT JOIN reviews r ON r.menu_item_id = m.id
        WHERE 1 = 1
    ";
    $params = [];

    if ($itemCategory !== '' && $itemCategory !== 'All') {
        $sql .= " AND m.category = :item_category";
        $params[':item_category'] = $itemCategory;
    }

    $sql .= " GROUP BY m.id, c.name, c.location ORDER BY avg_rating DESC, review_count DESC, m.name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}
