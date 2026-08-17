<?php /** Expects (optional): $extra_js (array of js file paths) */ ?>
<div class="modal-overlay" id="confirmModal">
  <div class="modal-box" style="max-width:400px;">
    <div class="modal-close" style="position:absolute;top:20px;right:20px;" onclick="closeModal('confirmModal')"><i class="fa-solid fa-xmark"></i></div>
    <div class="confirm-modal-icon" id="confirmModalIcon"><i class="fa-solid fa-circle-question"></i></div>
    <h3 id="confirmModalTitle">Are you sure?</h3>
    <p id="confirmModalMessage"></p>
    <div class="confirm-modal-actions">
      <button type="button" class="btn btn-outline" onclick="closeModal('confirmModal')">Cancel</button>
      <button type="button" class="btn btn-primary" id="confirmModalBtn">Confirm</button>
    </div>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script src="<?= BASE_URL ?>/assets/js/dashboard.js"></script>
<?php if (!empty($extra_js)): foreach ($extra_js as $js): ?>
<script src="<?= BASE_URL ?>/assets/js/<?= $js ?>"></script>
<?php endforeach; endif; ?>
</body>
</html>
