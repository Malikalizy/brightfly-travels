<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
$admin = bf_require_admin();
$title = 'Offers';
$active = 'offers';

$editing = null;
if (bf_get('new') === '1') {
    $editing = ['id' => 0, 'title' => '', 'subtitle' => '', 'discount_label' => '', 'description' => '',
        'image' => 'assets/img/beach.jpg', 'valid_until' => '', 'cta_label' => 'Enquire now', 'active' => 1, 'sort_order' => 100];
} elseif ($id = bf_int(bf_get('edit'))) {
    $editing = DB::one('SELECT * FROM offers WHERE id = ?', [$id]);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!bf_csrf_ok($_POST['csrf'] ?? null)) {
        bf_flash('Session expired. Please try again.', 'error');
        bf_redirect('admin/offers.php');
    }
    $action = bf_post('action');

    if ($action === 'delete') {
        $row = DB::one('SELECT * FROM offers WHERE id = ?', [bf_int(bf_post('id'))]);
        if ($row) {
            bf_delete_upload($row['image']);
            DB::q('DELETE FROM offers WHERE id = ?', [$row['id']]);
            bf_log((int) $admin['id'], 'offer_deleted', $row['title']);
            bf_flash('Offer deleted.');
        }
        bf_redirect('admin/offers.php');
    }

    if ($action === 'toggle') {
        DB::q('UPDATE offers SET active = CASE WHEN active = 1 THEN 0 ELSE 1 END WHERE id = ?', [bf_int(bf_post('id'))]);
        bf_flash('Offer visibility updated.');
        bf_redirect('admin/offers.php');
    }

    if ($action === 'save') {
        $id = bf_int(bf_post('id'));
        $data = [
            'title' => mb_substr(bf_post('title'), 0, 160),
            'subtitle' => mb_substr(bf_post('subtitle'), 0, 255),
            'discount_label' => mb_substr(bf_post('discount_label'), 0, 40),
            'cta_label' => mb_substr(bf_post('cta_label', 'Enquire now'), 0, 60),
            'description' => mb_substr(bf_post('description'), 0, 1200),
            'valid_until' => bf_post('valid_until') !== '' ? bf_post('valid_until') : null,
            'active' => bf_post('active') ? 1 : 0,
            'sort_order' => bf_int(bf_post('sort_order'), 100),
        ];
        if ($data['title'] === '') {
            bf_flash('An offer title is required.', 'error');
            bf_redirect('admin/offers.php' . ($id ? '?edit=' . $id : '?new=1'));
        }

        $image = bf_post('image_path', 'assets/img/beach.jpg');
        try {
            $uploaded = bf_handle_upload('image_file', 'offer');
            if ($uploaded) {
                $image = $uploaded;
            }
        } catch (Throwable $e) {
            bf_flash($e->getMessage(), 'error');
            bf_redirect('admin/offers.php' . ($id ? '?edit=' . $id : '?new=1'));
        }
        $data['image'] = $image ?: 'assets/img/beach.jpg';

        if ($id) {
            $old = DB::one('SELECT image FROM offers WHERE id = ?', [$id]);
            DB::update('offers', $data, 'id = :wid', ['wid' => $id]);
            if ($old && $old['image'] !== $data['image']) {
                bf_delete_upload($old['image']);
            }
            bf_log((int) $admin['id'], 'offer_updated', $data['title']);
            bf_flash('“' . $data['title'] . '” updated.');
        } else {
            $data['created_at'] = bf_now();
            $id = DB::insert('offers', $data);
            bf_log((int) $admin['id'], 'offer_created', $data['title']);
            bf_flash('“' . $data['title'] . '” published.');
        }
        bf_redirect('admin/offers.php?edit=' . $id);
    }
}

$offers = DB::all('SELECT * FROM offers ORDER BY sort_order ASC, id DESC');
$library = bf_image_library();
$pageActions = '<a class="btn btn-gold btn-sm" href="' . e(bf_url('admin/offers.php?new=1')) . '">+ New offer</a>';

require __DIR__ . '/partials/shell-top.php';
?>

<?php if ($editing): ?>
<section class="panel editor">
  <div class="panel-head">
    <h2><?= $editing['id'] ? 'Edit offer' : 'New offer' ?></h2>
    <a class="btn btn-ghost btn-sm" href="<?= e(bf_url('admin/offers.php')) ?>">Close</a>
  </div>

  <form method="post" enctype="multipart/form-data" class="form-grid">
    <?= bf_csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">

    <div class="form-main">
      <div class="field-grid">
        <label class="field">
          <span>Title <em>*</em></span>
          <input type="text" name="title" required value="<?= e($editing['title']) ?>" placeholder="Cruises — up to 30% off">
        </label>
        <label class="field">
          <span>Short subtitle</span>
          <input type="text" name="subtitle" value="<?= e($editing['subtitle']) ?>" placeholder="Sail from Australia and nearby ports">
        </label>
        <label class="field">
          <span>Discount label</span>
          <input type="text" name="discount_label" value="<?= e($editing['discount_label']) ?>" placeholder="30% OFF">
        </label>
        <label class="field">
          <span>Button text</span>
          <input type="text" name="cta_label" value="<?= e($editing['cta_label']) ?>" placeholder="Enquire now">
        </label>
        <label class="field">
          <span>Valid until</span>
          <input type="date" name="valid_until" value="<?= e($editing['valid_until'] ?? '') ?>">
        </label>
        <label class="field">
          <span>Sort order</span>
          <input type="number" name="sort_order" value="<?= (int) $editing['sort_order'] ?>">
        </label>
      </div>

      <label class="field">
        <span>Description</span>
        <textarea name="description" rows="4" placeholder="What is included, any conditions…"><?= e($editing['description'] ?? '') ?></textarea>
      </label>

      <label class="check"><input type="checkbox" name="active" value="1"<?= $editing['active'] ? ' checked' : '' ?>> <span>Show this offer on the website</span></label>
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
      <button class="btn btn-gold btn-block" type="submit">Save offer</button>
    </aside>
  </form>
</section>
<?php endif; ?>

<section class="panel">
  <div class="panel-head">
    <h2>All offers <span class="count"><?= count($offers) ?></span></h2>
    <span class="cell-muted">Shown on the home page and Offers page</span>
  </div>

  <?php if ($offers): ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Photo</th><th>Offer</th><th>Label</th><th>Valid until</th><th>Status</th><th class="cell-right">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($offers as $o): ?>
            <tr>
              <td><img class="thumb" src="<?= e(bf_image($o['image'])) ?>" alt="" width="64" height="48"></td>
              <td>
                <strong><?= e($o['title']) ?></strong>
                <span class="cell-sub"><?= e(bf_excerpt($o['subtitle'], 70)) ?></span>
              </td>
              <td><span class="tag tag-gold"><?= e($o['discount_label'] ?: '—') ?></span></td>
              <td class="cell-muted"><?= e($o['valid_until'] ? bf_date_human($o['valid_until']) : 'Limited time') ?></td>
              <td><span class="tag <?= $o['active'] ? 'tag-on' : 'tag-off' ?>"><?= $o['active'] ? 'Live' : 'Hidden' ?></span></td>
              <td class="cell-right nowrap">
                <a class="btn btn-ghost btn-xs" href="<?= e(bf_url('admin/offers.php?edit=' . $o['id'])) ?>">Edit</a>
                <form method="post" class="inline-form">
                  <?= bf_csrf_field() ?>
                  <input type="hidden" name="action" value="toggle">
                  <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
                  <button class="btn btn-ghost btn-xs" type="submit"><?= $o['active'] ? 'Hide' : 'Show' ?></button>
                </form>
                <form method="post" class="inline-form" onsubmit="return confirm('Delete this offer?');">
                  <?= bf_csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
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
      <h3>No offers yet</h3>
      <p>Publish a discount, a seasonal deal or a family offer.</p>
      <a class="btn btn-gold btn-sm" href="<?= e(bf_url('admin/offers.php?new=1')) ?>">Create offer</a>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/partials/shell-bottom.php'; ?>
