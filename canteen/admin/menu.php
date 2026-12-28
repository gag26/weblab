<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('staff');

$error = '';
$editId = (int) ($_GET['edit'] ?? 0);
$editItem = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $price = (float) ($_POST['price'] ?? 0);
            $categoryId = (int) ($_POST['category_id'] ?? 0);
            $isVeg = isset($_POST['is_veg']) ? 1 : 0;
            $isSpecial = isset($_POST['is_special']) ? 1 : 0;
            $isAvailable = isset($_POST['is_available']) ? 1 : 0;
            $isHidden = isset($_POST['is_hidden']) ? 1 : 0;

            if ($name === '' || strlen($name) > 100 || $price <= 0 || $categoryId < 1) {
                throw new Exception('Enter a valid name, price and category.');
            }

            $imageName = save_uploaded_image($_FILES['image'] ?? null);

            if ($id > 0) {
                if ($imageName === null) {
                    $stmt = $conn->prepare(
                        'UPDATE menu_items
                         SET category_id=?, name=?, price=?, is_veg=?, is_special=?, is_available=?, is_hidden=?
                         WHERE id=?'
                    );
                    $stmt->bind_param('isdiiiii', $categoryId, $name, $price, $isVeg, $isSpecial, $isAvailable, $isHidden, $id);
                } else {
                    $stmt = $conn->prepare(
                        'UPDATE menu_items
                         SET category_id=?, name=?, price=?, image=?, is_veg=?, is_special=?, is_available=?, is_hidden=?
                         WHERE id=?'
                    );
                    $stmt->bind_param('isdsiiiii', $categoryId, $name, $price, $imageName, $isVeg, $isSpecial, $isAvailable, $isHidden, $id);
                }
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Menu item updated.');
            } else {
                if ($imageName === null) {
                    $imageName = 'default.svg';
                }
                $stmt = $conn->prepare(
                    'INSERT INTO menu_items (category_id, name, price, image, is_veg, is_special, is_available, is_hidden)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param('isdsiiii', $categoryId, $name, $price, $imageName, $isVeg, $isSpecial, $isAvailable, $isHidden);
                $stmt->execute();
                $stmt->close();
                set_flash('success', 'Menu item added.');
            }
            redirect(url('admin/menu.php'));
        }

        if ($action === 'toggle_available' || $action === 'toggle_hidden') {
            $id = (int) ($_POST['id'] ?? 0);
            $field = $action === 'toggle_available' ? 'is_available' : 'is_hidden';
            $stmt = $conn->prepare("UPDATE menu_items SET $field = 1 - $field WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Menu item updated.');
            redirect(url('admin/menu.php'));
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

if ($editId > 0) {
    $stmt = $conn->prepare('SELECT * FROM menu_items WHERE id = ?');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $editItem = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$categories = $conn->query('SELECT id, name FROM categories ORDER BY name');
$categoryList = $categories->fetch_all(MYSQLI_ASSOC);
$items = $conn->query(
    'SELECT m.*, c.name AS category_name
     FROM menu_items m JOIN categories c ON c.id = m.category_id
     ORDER BY m.name'
);

$pageTitle = 'Menu Management';
require_once __DIR__ . '/../includes/header.php';
?>
  <h1>Menu Management</h1>
  <?php if ($error !== ''): ?>
    <div class="alert alert-error"><?php echo e($error); ?></div>
  <?php endif; ?>

  <div class="card">
    <h2><?php echo $editItem ? 'Edit item' : 'Add item'; ?></h2>
    <form method="post" action="menu.php" enctype="multipart/form-data" id="menuForm">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?php echo e($editItem['id'] ?? 0); ?>">

      <label for="name">Name</label>
      <input type="text" id="name" name="name" value="<?php echo e($editItem['name'] ?? ''); ?>" required>

      <label for="price">Price</label>
      <input type="number" id="price" name="price" min="1" step="0.01" value="<?php echo e($editItem['price'] ?? ''); ?>" required>

      <label for="category_id">Category</label>
      <select id="category_id" name="category_id" required>
        <?php foreach ($categoryList as $cat): ?>
          <option value="<?php echo e($cat['id']); ?>" <?php echo isset($editItem) && (int) $editItem['category_id'] === (int) $cat['id'] ? 'selected' : ''; ?>>
            <?php echo e($cat['name']); ?>
          </option>
        <?php endforeach; ?>
      </select>

      <label for="image">Image (JPG, PNG, GIF, WEBP, max 2 MB)</label>
      <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.gif,.webp">

      <label><input type="checkbox" name="is_veg" <?php echo !isset($editItem) || $editItem['is_veg'] ? 'checked' : ''; ?>> Veg</label>
      <label><input type="checkbox" name="is_special" <?php echo isset($editItem) && $editItem['is_special'] ? 'checked' : ''; ?>> Today's special</label>
      <label><input type="checkbox" name="is_available" <?php echo !isset($editItem) || $editItem['is_available'] ? 'checked' : ''; ?>> Available</label>
      <label><input type="checkbox" name="is_hidden" <?php echo isset($editItem) && $editItem['is_hidden'] ? 'checked' : ''; ?>> Hidden</label>

      <p><button class="btn" type="submit"><?php echo $editItem ? 'Save changes' : 'Add item'; ?></button></p>
    </form>
  </div>

  <div class="card" style="margin-top: 16px;">
    <table class="data-table">
      <thead>
        <tr><th>Item</th><th>Price</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php while ($item = $items->fetch_assoc()): ?>
          <tr>
            <td><?php echo e($item['name']); ?><br><span class="muted"><?php echo e($item['category_name']); ?></span></td>
            <td>₹<?php echo e($item['price']); ?></td>
            <td>
              <?php echo $item['is_available'] ? 'Available' : 'Sold out'; ?>
              <?php echo $item['is_hidden'] ? ', Hidden' : ''; ?>
            </td>
            <td class="actions">
              <a href="menu.php?edit=<?php echo e($item['id']); ?>">Edit</a>
              <form method="post" class="inline-form">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="toggle_available">
                <input type="hidden" name="id" value="<?php echo e($item['id']); ?>">
                <button class="link-btn" type="submit"><?php echo $item['is_available'] ? 'Mark sold out' : 'Mark available'; ?></button>
              </form>
              <form method="post" class="inline-form">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="toggle_hidden">
                <input type="hidden" name="id" value="<?php echo e($item['id']); ?>">
                <button class="link-btn" type="submit"><?php echo $item['is_hidden'] ? 'Unhide' : 'Hide'; ?></button>
              </form>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
