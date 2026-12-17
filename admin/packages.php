<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
$admin = bf_require_admin();
$title = 'Packages & prices';
$active = 'packages';

$types = [
    'holiday' => ['Holiday packages', 'Flights, hotels and tours'],
    'cruise' => ['Cruises', 'Sailings and cabin prices'],
    'flight' => ['Flight deals', 'Airline fares from Australia'],
];
$type = bf_get('type', 'holiday');
if (!isset($types[$type])) {
    $type = 'holiday';
}

$editing = null;
if (bf_get('new') === '1') {
    $editing = [
        'id' => 0, 'type' => $type, 'name' => '', 'region' => '', 'duration' => '', 'route' => '',
        'airline' => '', 'price_from' => '', 'price_old' => '', 'badge' => '',
        'image' => 'assets/img/sea.jpg', 'highlights' => '', 'featured' => 0, 'active' => 1, 'sort_order' => 100,
    ];
} elseif ($id = bf_int(bf_get('edit'))) {
    $editing = DB::one('SELECT * FROM packages WHERE id = ?', [$id]);
    if ($editing) {
        $type = $editing['type'];
    }
}

/* ------------------------------------------------------------- actions */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!bf_csrf_ok($_POST['csrf'] ?? null)) {
        bf_flash('Session expired. Please try again.', 'error');
        bf_redirect('admin/packages.php?type=' . $type);
    }
    $action = bf_post('action');

    if ($action === 'delete') {
        $id = bf_int(bf_post('id'));
        $row = DB::one('SELECT * FROM packages WHERE id = ?', [$id]);
        if ($row) {
            bf_delete_upload($row['image']);
            DB::q('DELETE FROM packages WHERE id = ?', [$id]);
            bf_log((int) $admin['id'], 'package_deleted', $row['name']);
            bf_flash('“' . $row['name'] . '” deleted.');
        }
        bf_redirect('admin/packages.php?type=' . $type);
    }

    if ($action === 'toggle') {
        $id = bf_int(bf_post('id'));
        DB::q('UPDATE packages SET active = CASE WHEN active = 1 THEN 0 ELSE 1 END WHERE id = ?', [$id]);
        bf_log((int) $admin['id'], 'package_visibility', 'Package #' . $id);
        bf_flash('Visibility updated.');
        bf_redirect('admin/packages.php?type=' . $type);
    }

    if ($action === 'save') {
        $id = bf_int(bf_post('id'));
        $data = [
            'type' => in_array(bf_post('type'), array_keys($types), true) ? bf_post('type') : 'holiday',
            'name' => mb_substr(bf_post('name'), 0, 160),
            'region' => mb_substr(bf_post('region'), 0, 80),
            'duration' => mb_substr(bf_post('duration'), 0, 80),
            'route' => mb_substr(bf_post('route'), 0, 160),
            'airline' => mb_substr(bf_post('airline'), 0, 80),
            'price_from' => (float) str_replace(',', '', bf_post('price_from', '0')),
            'price_old' => bf_post('price_old') === '' ? null : (float) str_replace(',', '', bf_post('price_old')),
            'badge' => mb_substr(bf_post('badge'), 0, 60),
            'highlights' => bf_highlights_from_text(bf_post('highlights')),
            'featured' => bf_post('featured') ? 1 : 0,
            'active' => bf_post('active') ? 1 : 0,
            'sort_order' => bf_int(bf_post('sort_order'), 100),
            'updated_at' => bf_now(),
        ];

        if ($data['name'] === '' || $data['price_from'] <= 0) {
            bf_flash('A name and a price above zero are required.', 'error');
            bf_redirect('admin/packages.php?type=' . $type . ($id ? '&edit=' . $id : '&new=1'));
        }

        $image = bf_post('image_path');
        try {
            $uploaded = bf_handle_upload('image_file', 'pkg');
            if ($uploaded) {
                $image = $uploaded;
            }
        } catch (Throwable $e) {
            bf_flash($e->getMessage(), 'error');
            bf_redirect('admin/packages.php?type=' . $type . ($id ? '&edit=' . $id : '&new=1'));
        }
        $data['image'] = $image ?: 'assets/img/sea.jpg';

        if ($id) {
            $old = DB::one('SELECT image FROM packages WHERE id = ?', [$id]);
            DB::update('packages', $data, 'id = :wid', ['wid' => $id]);
            if ($old && $old['image'] !== $data['image']) {
                bf_delete_upload($old['image']);
            }
            bf_log((int) $admin['id'], 'package_updated', $data['name']);
            bf_flash('“' . $data['name'] . '” updated.');
        } else {
            $data['created_at'] = bf_now();
            $id = DB::insert('packages', $data);
            bf_log((int) $admin['id'], 'package_created', $data['name']);
            bf_flash('“' . $data['name'] . '” added.');
        }
        bf_redirect('admin/packages.php?type=' . $data['type'] . '&edit=' . $id);
    }
}

$list = DB::all('SELECT * FROM packages WHERE type = ? ORDER BY sort_order ASC, id ASC', [$type]);
$library = bf_image_library();
$editingType = $editing['type'] ?? $type;

$pageActions = '<a class="btn btn-gold btn-sm" href="' . e(bf_url('admin/packages.php?new=1&type=' . $type)) . '">+ Add ' . e(strtolower(rtrim($types[$type][0], 's'))) . '</a>';

require __DIR__ . '/partials/shell-top.php';
?>

<div class="tabs">
  <?php foreach ($types as $key => [$label, $sub]): ?>
    <a class="tab<?= $type === $key ? ' is-active' : '' ?>" href="<?= e(bf_url('admin/packages.php?type=' . $key)) ?>">
      <strong><?= e($label) ?></strong>
      <span><?= e($sub) ?></span>
    </a>
  <?php endforeach; ?>
</div>

<?php if ($editing): ?>
<section class="panel editor" id="editor">
  <div class="panel-head">
    <h2><?= $editing['id'] ? 'Edit' : 'Add' ?> item</h2>
    <a class="btn btn-ghost btn-sm" href="<?= e(bf_url('admin/packages.php?type=' . $type)) ?>">Close</a>
  </div>

  <form method="post" enctype="multipart/form-data" class="form-grid">
    <?= bf_csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">

    <div class="form-main">
      <div class="field-grid">
        <label class="field">
          <span>Type</span>
          <select name="type">
            <?php foreach ($types as $key => [$label]): ?>
              <option value="<?= e($key) ?>"<?= $editingType === $key ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field">
          <span>Name <em>*</em></span>
          <input type="text" name="name" required value="<?= e($editing['name']) ?>" placeholder="Bali, Indonesia">
        </label>
        <label class="field">
          <span>Region / category</span>
          <input type="text" name="region" value="<?= e($editing['region']) ?>" placeholder="Asia">
        </label>
        <label class="field">
          <span>Duration / nights</span>
          <input type="text" name="duration" value="<?= e($editing['duration']) ?>" placeholder="5 Nights / 6 Days">
        </label>
        <label class="field">
          <span>Route (flights &amp; cruises)</span>
          <input type="text" name="route" value="<?= e($editing['route']) ?>" placeholder="Sydney → Bali">
        </label>
        <label class="field">
          <span>Airline</span>
          <input type="text" name="airline" value="<?= e($editing['airline']) ?>" placeholder="Qantas">
        </label>
        <label class="field">
          <span>Price from (<?= e(bf_setting('currency', 'AUD')) ?>) <em>*</em></span>
          <input type="number" step="1" min="0" name="price_from" required value="<?= e((string) $editing['price_from']) ?>">
        </label>
        <label class="field">
          <span>Was price (optional)</span>
          <input type="number" step="1" min="0" name="price_old" value="<?= e((string) ($editing['price_old'] ?? '')) ?>">
        </label>
        <label class="field">
          <span>Badge</span>
          <input type="text" name="badge" value="<?= e($editing['badge']) ?>" placeholder="Most booked">
        </label>
        <label class="field">
          <span>Sort order</span>
          <input type="number" name="sort_order" value="<?= (int) $editing['sort_order'] ?>">
        </label>
      </div>

      <label class="field">
        <span>Highlights — one per line</span>
        <textarea name="highlights" rows="5" placeholder="Ubud rice terraces&#10;Kuta Beach day"><?= e(implode("\n", bf_highlights($editing['highlights']))) ?></textarea>
      </label>

      <div class="check-row">
        <label class="check"><input type="checkbox" name="active" value="1"<?= $editing['active'] ? ' checked' : '' ?>> <span>Visible on the website</span></label>
        <label class="check"><input type="checkbox" name="featured" value="1"<?= $editing['featured'] ? ' checked' : '' ?>> <span>Show on the home page</span></label>
      </div>
    </div>

    <aside class="form-side">
      <div class="image-preview">
        <img src="<?= e(bf_image($editing['image'])) ?>" alt="Selected image" id="imagePreview">
      </div>
      <label class="field">
        <span>Replace photo</span>
        <input type="file" name="image_file" accept="image/*" data-preview="#imagePreview">
      </label>
      <label class="field">
        <span>…or choose an existing photo</span>
        <select name="image_path" data-preview="#imagePreview">
          <?php foreach ($library as $img): ?>
            <option value="<?= e($img['path']) ?>" data-src="<?= e(bf_image($img['path'])) ?>"<?= $editing['image'] === $img['path'] ? ' selected' : '' ?>><?= e($img['label']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="btn btn-gold btn-block" type="submit">Save item</button>
      <?php if ($editing['id']): ?>
        <a class="btn btn-ghost btn-block" href="<?= e(bf_url('packages')) ?>" target="_blank" rel="noopener">Preview on site</a>
      <?php endif; ?>
    </aside>
  </form>
</section>
<?php endif; ?>

<section class="panel">
  <div class="panel-head">
    <h2><?= e($types[$type][0]) ?> <span class="count"><?= count($list) ?></span></h2>
    <span class="cell-muted">Prices show as “from” on the website</span>
  </div>

  <?php if ($list): ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th>Photo</th><th>Name</th><th>Details</th><th>Price</th><th>Status</th><th class="cell-right">Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($list as $p): ?>
            <tr>
              <td><img class="thumb" src="<?= e(bf_image($p['image'])) ?>" alt="" width="64" height="48"></td>
              <td>
                <strong><?= e($p['name']) ?></strong>
                <?php if ($p['featured']): ?><span class="tag tag-featured">Home</span><?php endif; ?>
                <?php if ($p['badge']): ?><span class="cell-sub"><?= e($p['badge']) ?></span><?php endif; ?>
              </td>
              <td class="cell-muted">
                <?= e($p['region'] ?: '—') ?>
                <?php if ($p['duration']): ?><span class="cell-sub"><?= e($p['duration']) ?></span><?php endif; ?>
                <?php if ($p['route']): ?><span class="cell-sub"><?= e($p['route']) ?></span><?php endif; ?>
              </td>
              <td>
                <strong><?= e(bf_money($p['price_from'])) ?></strong>
                <?php if ($p['price_old']): ?><span class="cell-sub"><s><?= e(bf_money($p['price_old'])) ?></s></span><?php endif; ?>
              </td>
              <td><span class="tag <?= $p['active'] ? 'tag-on' : 'tag-off' ?>"><?= $p['active'] ? 'Live' : 'Hidden' ?></span></td>
              <td class="cell-right nowrap">
                <a class="btn btn-ghost btn-xs" href="<?= e(bf_url('admin/packages.php?edit=' . $p['id'] . '&type=' . $type)) ?>">Edit</a>
                <form method="post" class="inline-form">
                  <?= bf_csrf_field() ?>
                  <input type="hidden" name="action" value="toggle">
                  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                  <button class="btn btn-ghost btn-xs" type="submit"><?= $p['active'] ? 'Hide' : 'Show' ?></button>
                </form>
                <form method="post" class="inline-form" onsubmit="return confirm('Delete this item?');">
                  <?= bf_csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                  <button class="btn btn-danger btn-xs" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="empty">
      <h3>Nothing here yet</h3>
      <p>Add your first item and it appears on the website immediately.</p>
      <a class="btn btn-gold btn-sm" href="<?= e(bf_url('admin/packages.php?new=1&type=' . $type)) ?>">Add item</a>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/partials/shell-bottom.php'; ?>
