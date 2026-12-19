<a href="<?= basePath() ?>/admin/books.php" class="btn btn-sm btn-outline-secondary mb-3"><i class="bi bi-arrow-left"></i> Back to Books</a>

<div class="card" style="max-width: 760px;">
  <div class="card-header"><?= $formAction === 'create' ? 'Add Book' : 'Edit Book' ?></div>
  <div class="card-body">
    <form method="POST" action="<?= basePath() ?>/actions/book_crud_action.php" enctype="multipart/form-data">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="<?= $formAction ?>">
      <?php if ($formAction === 'update'): ?><input type="hidden" name="id" value="<?= (int)$book['id'] ?>"><?php endif; ?>

      <div class="row g-3">
        <div class="col-md-8">
          <label class="form-label">Title *</label>
          <input type="text" name="title" class="form-control" value="<?= e($book['title']) ?>" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="active" <?= $book['status']==='active'?'selected':'' ?>>Active</option>
            <option value="inactive" <?= $book['status']==='inactive'?'selected':'' ?>>Inactive</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Subject</label>
          <input type="text" name="subject" class="form-control" value="<?= e($book['subject']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Grade Level</label>
          <input type="text" name="grade_level" class="form-control" value="<?= e($book['grade_level']) ?>" placeholder="e.g. Grade 7, Senior High">
        </div>
        <div class="col-md-6">
          <label class="form-label">Author</label>
          <input type="text" name="author" class="form-control" value="<?= e($book['author']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">ISBN</label>
          <input type="text" name="isbn" class="form-control" value="<?= e($book['isbn']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Price (₱) *</label>
          <input type="number" step="0.01" min="0" name="price" class="form-control" value="<?= e((string)$book['price']) ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Stock Quantity *</label>
          <input type="number" min="0" name="stock_quantity" class="form-control" value="<?= e((string)$book['stock_quantity']) ?>" required>
        </div>
        <div class="col-12">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="3"><?= e($book['description']) ?></textarea>
        </div>
        <div class="col-12">
          <label class="form-label">Cover Image</label>
          <?php if (!empty($book['image'])): ?>
            <div class="mb-2"><img src="<?= bookImageUrl($book['image']) ?>" style="height:80px;" class="rounded border"></div>
          <?php endif; ?>
          <input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
        </div>
      </div>

      <div class="mt-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><?= $formAction === 'create' ? 'Add Book' : 'Save Changes' ?></button>
        <a href="<?= basePath() ?>/admin/books.php" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </form>
  </div>
</div>
