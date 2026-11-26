    </main>
    <footer class="app-foot">
      <span>CBT System · Computer Based Test platform</span>
      <span><?= date('Y') ?></span>
    </footer>
  </div>
</div>

<div class="modal" id="confirm-modal" role="dialog" aria-modal="true" aria-labelledby="confirm-title" hidden>
  <div class="modal-card">
    <div class="modal-head">
      <h3 id="confirm-title">Are you sure?</h3>
      <button type="button" class="icon-btn" data-modal-cancel aria-label="Close"><?= icon('x', 16) ?></button>
    </div>
    <p class="modal-body" id="confirm-text"></p>
    <div class="modal-foot">
      <button type="button" class="btn btn-secondary" data-modal-cancel>Cancel</button>
      <button type="button" class="btn btn-primary" id="confirm-ok">Confirm</button>
    </div>
  </div>
</div>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<?php if (!empty($pageScript)): ?><script><?= $pageScript ?></script><?php endif; ?>
</body>
</html>
