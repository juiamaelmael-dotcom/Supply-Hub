<a href="<?= basePath() ?>/admin/uniforms.php" class="btn btn-sm btn-outline-secondary mb-3"><i class="bi bi-arrow-left"></i> Back to Uniforms</a>

<div class="card" style="max-width: 760px;">
  <div class="card-header"><?= $formAction === 'create' ? 'Add Uniform' : 'Edit Uniform' ?></div>
  <div class="card-body">
    <form method="POST" action="<?= basePath() ?>/actions/uniform_crud_action.php" enctype="multipart/form-data">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="<?= $formAction ?>">
      <?php if ($formAction === 'update'): ?><input type="hidden" name="id" value="<?= (int)$uniform['id'] ?>"><?php endif; ?>

      <div class="row g-3">
        <div class="col-md-8">
          <label class="form-label">Name *</label>
          <input type="text" name="name" class="form-control" value="<?= e($uniform['name']) ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="active" <?= $uniform['status']==='active'?'selected':'' ?>>Active</option>
            <option value="inactive" <?= $uniform['status']==='inactive'?'selected':'' ?>>Inactive</option>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">School Level *</label>
          <select name="school_level" class="form-select" required>
            <?php foreach (['College','Senior High School','Junior High School','Elementary'] as $lv): ?>
              <option value="<?= $lv ?>" <?= $uniform['school_level']===$lv?'selected':'' ?>><?= $lv ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Gender *</label>
          <select name="gender" class="form-select" required>
            <?php foreach (['Male','Female','Unisex'] as $g): ?>
              <option value="<?= $g ?>" <?= $uniform['gender']===$g?'selected':'' ?>><?= $g ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Type *</label>
          <select name="type" class="form-select" required>
            <?php foreach (['Regular Uniform','PE Uniform'] as $t): ?>
              <option value="<?= $t ?>" <?= $uniform['type']===$t?'selected':'' ?>><?= $t ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Price (₱) *</label>
          <input type="number" step="0.01" min="0" name="price" class="form-control" value="<?= e((string)$uniform['price']) ?>" required>
        </div>
        <div class="col-12">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="3"><?= e($uniform['description']) ?></textarea>
        </div>
        <div class="col-12">
          <label class="form-label">Uniform Image</label>
          <?php if (!empty($uniform['image'])): ?>
            <div class="mb-2"><img src="<?= uniformImageUrl($uniform['image']) ?>" style="height:100px;" class="rounded border"></div>
          <?php endif; ?>
          <input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
        </div>
      </div>

      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><?= $formAction === 'create' ? 'Add Uniform' : 'Save Changes' ?></button>
        <a href="<?= basePath() ?>/admin/uniforms.php" class="btn btn-outline-secondary">Cancel</a>
      </div>
      <?php if ($formAction === 'create'): ?>
        <div class="form-text mt-2">After saving, you'll be taken to the Size Availability page to set up available sizes.</div>
      <?php endif; ?>
    </form>
  </div>
</div>
