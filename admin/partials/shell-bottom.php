    </div><!-- /.admin-content -->

    <footer class="admin-foot">
      <span><?= e($siteName) ?> · admin panel</span>
      <span>Data stored <?= DB::isSqlite() ? 'locally (SQLite)' : 'in MySQL' ?></span>
    </footer>
  </div><!-- /.admin-main -->
</div><!-- /.admin-shell -->

<div class="admin-scrim" id="adminScrim" hidden></div>
<script src="<?= e(bf_asset('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
