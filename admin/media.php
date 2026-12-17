<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
$admin = bf_require_admin();
$title = 'Photos & logo';
$active = 'media';

$brandFields = [
    'logo' => ['Logo', 'Shown in the header, footer and admin panel. A transparent PNG works best.'],
    'favicon' => ['Browser icon', 'The small icon in the browser tab.'],
    'hero_image' => ['Home page hero photo', 'The large photo behind the home page headline.'],
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!bf_csrf_ok($_POST['csrf'] ?? null)) {
        bf_flash('Session expired. Please try again.', 'error');
        bf_redirect('admin/media.php');
    }
    $action = bf_post('action');

    if ($action === 'brand') {
        $key = bf_post('key');
        if (isset($brandFields[$key])) {
            try {
                $uploaded = bf_handle_upload('file', $key);
                if ($uploaded) {
                    bf_set_setting($key, $uploaded);
                    bf_log((int) $admin['id'], 'media_brand', $key . ' → ' . $uploaded);
                    bf_flash($brandFields[$key][0] . ' updated.');
                } elseif (bf_post('image_path')) {
                    bf_set_setting($key, bf_post('image_path'));
                    bf_flash($brandFields[$key][0] . ' updated.');
                } else {
                    bf_flash('Choose a file or an existing image first.', 'error');
                }
            } catch (Throwable $e) {
                bf_flash($e->getMessage(), 'error');
            }
        }
        bf_redirect('admin/media.php');
    }

    if ($action === 'gallery_add') {
        try {
            $uploaded = bf_handle_upload('file', 'gallery');
            $path = $uploaded ?: bf_post('image_path');
            if (!$path) {
                throw new RuntimeException('Choose a photo to add.');
            }
            $sort = (int) DB::value('SELECT COALESCE(MAX(sort_order), 0) FROM gallery') + 10;
            DB::insert('gallery', [
                'title' => mb_substr(bf_post('title'), 0, 160),
                'image' => $path,
                'active' => 1,
                'sort_order' => $sort,
                'created_at' => bf_now(),
            ]);
            bf_log((int) $admin['id'], 'gallery_add', $path);
            bf_flash('Photo added to the gallery.');
        } catch (Throwable $e) {
            bf_flash($e->getMessage(), 'error');
        }
        bf_redirect('admin/media.php');
    }

    if ($action === 'gallery_delete') {
        $row = DB::one('SELECT * FROM gallery WHERE id = ?', [bf_int(bf_post('id'))]);
        if ($row) {
            bf_delete_upload($row['image']);
            DB::q('DELETE FROM gallery WHERE id = ?', [$row['id']]);
            bf_log((int) $admin['id'], 'gallery_delete', $row['image']);
            bf_flash('Photo removed.');
        }
        bf_redirect('admin/media.php');
    }

    if ($action === 'gallery_toggle') {
        DB::q('UPDATE gallery SET active = CASE WHEN active = 1 THEN 0 ELSE 1 END WHERE id = ?', [bf_int(bf_post('id'))]);
        bf_flash('Gallery visibility updated.');
        bf_redirect('admin/media.php');
    }
}

$gallery = DB::all('SELECT * FROM gallery ORDER BY sort_order ASC, id ASC');
$library = bf_image_library();
require __DIR__ . '/partials/shell-top.php';
?>

<section class="panel">
  <div class="panel-head">
    <h2>Brand images</h2>
    <span class="cell-muted">Changes appear on the website immediately</span>
  </div>
  <div class="brand-grid">
    <?php foreach ($brandFields as $key => [$label, $help]): ?>
      <article class="brand-card">
        <div class="brand-preview brand-preview-<?= e($key) ?>">
          <img src="<?= e(bf_image(bf_setting($key), 'assets/img/logo.png')) ?>" alt="">
        </div>
        <h3><?= e($label) ?></h3>
        <p><?= e($help) ?></p>
        <form method="post" enctype="multipart/form-data" class="brand-form">
          <?= bf_csrf_field() ?>
          <input type="hidden" name="action" value="brand">
          <input type="hidden" name="key" value="<?= e($key) ?>">
          <label class="field">
            <span>Upload new</span>
            <input type="file" name="file" accept="image/*">
          </label>
          <label class="field">
            <span>…or pick existing</span>
            <select name="image_path">
              <option value="">Keep current</option>
              <?php foreach ($library as $img): ?>
                <option value="<?= e($img['path']) ?>"><?= e($img['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <button class="btn btn-outline btn-sm btn-block" type="submit">Update</button>
        </form>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="panel">
  <div class="panel-head">
    <h2>Gallery <span class="count"><?= count($gallery) ?></span></h2>
    <span class="cell-muted">Shown in the “Postcards” section</span>
  </div>

  <form method="post" enctype="multipart/form-data" class="gallery-add">
    <?= bf_csrf_field() ?>
    <input type="hidden" name="action" value="gallery_add">
    <label class="field">
      <span>Upload photo</span>
      <input type="file" name="file" accept="image/*">
    </label>
    <label class="field">
      <span>…or pick existing</span>
      <select name="image_path">
        <option value="">—</option>
        <?php foreach ($library as $img): ?>
          <option value="<?= e($img['path']) ?>"><?= e($img['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="field">
      <span>Caption</span>
      <input type="text" name="title" placeholder="Sunset over the water">
    </label>
    <button class="btn btn-gold btn-sm" type="submit">Add photo</button>
  </form>

  <?php if ($gallery): ?>
    <div class="gallery-admin">
      <?php foreach ($gallery as $g): ?>
        <figure class="gallery-admin-item<?= $g['active'] ? '' : ' is-hidden' ?>">
          <img src="<?= e(bf_image($g['image'])) ?>" alt="">
          <figcaption><?= e($g['title'] ?: 'Untitled') ?></figcaption>
          <div class="gallery-admin-actions">
            <form method="post" class="inline-form">
              <?= bf_csrf_field() ?>
              <input type="hidden" name="action" value="gallery_toggle">
              <input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
              <button class="btn btn-ghost btn-xs" type="submit"><?= $g['active'] ? 'Hide' : 'Show' ?></button>
            </form>
            <form method="post" class="inline-form" onsubmit="return confirm('Remove this photo from the gallery?');">
              <?= bf_csrf_field() ?>
              <input type="hidden" name="action" value="gallery_delete">
              <input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
              <button class="btn btn-danger btn-xs" type="submit">Remove</button>
            </form>
          </div>
        </figure>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty"><p>No gallery photos yet.</p></div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/partials/shell-bottom.php'; ?>
