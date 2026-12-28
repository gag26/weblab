<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('student');

$categories = $conn->query('SELECT id, name FROM categories ORDER BY name');

// Hidden items are not shown. Sold-out items are shown but cannot be added.
$items = $conn->query(
    'SELECT m.id, m.name, m.price, m.image, m.is_veg, m.is_available, m.category_id, c.name AS category_name
     FROM menu_items m
     JOIN categories c ON c.id = m.category_id
     WHERE m.is_hidden = 0
     ORDER BY c.name, m.name'
);

$pageTitle = 'Menu';
require_once __DIR__ . '/../includes/header.php';
?>
  <h1>Menu</h1>
  <div class="toolbar">
    <input type="text" id="searchBox" placeholder="Search food">
    <select id="categoryFilter">
      <option value="">All categories</option>
      <?php while ($cat = $categories->fetch_assoc()): ?>
        <option value="<?php echo e($cat['id']); ?>"><?php echo e($cat['name']); ?></option>
      <?php endwhile; ?>
    </select>
  </div>

  <div class="menu-grid" id="menuGrid">
    <?php while ($item = $items->fetch_assoc()): ?>
      <?php
        $soldOut = !(int) $item['is_available'];
        $image = $item['image'] !== '' ? $item['image'] : 'default.svg';
      ?>
      <article class="menu-card<?php echo $soldOut ? ' sold-out' : ''; ?>"
               data-name="<?php echo e(strtolower($item['name'])); ?>"
               data-category="<?php echo e($item['category_id']); ?>">
        <div class="thumb">
          <img src="<?php echo e(url('uploads/' . $image)); ?>" alt="<?php echo e($item['name']); ?>">
        </div>
        <div class="body">
          <h2><?php echo e($item['name']); ?></h2>
          <div class="price">₹<?php echo e($item['price']); ?></div>
          <span class="tag <?php echo $item['is_veg'] ? 'tag-veg' : 'tag-nonveg'; ?>">
            <?php echo $item['is_veg'] ? 'Veg' : 'Non-veg'; ?>
          </span>
          <span class="muted"><?php echo e($item['category_name']); ?></span>
          <?php if ($soldOut): ?>
            <button class="btn" type="button" disabled>Sold out</button>
          <?php else: ?>
            <button class="btn add-btn" type="button"
                    data-id="<?php echo e($item['id']); ?>"
                    data-name="<?php echo e($item['name']); ?>"
                    data-price="<?php echo e($item['price']); ?>">
              Add to cart
            </button>
          <?php endif; ?>
        </div>
      </article>
    <?php endwhile; ?>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
