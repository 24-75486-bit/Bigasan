<section class="panel product-admin-panel">
  <div class="panel-title">
    <div>
      <h2>Products</h2>
      <p>Set one price per kilo. The 25 kg sack price is calculated automatically.</p>
    </div>
    <button id="add-product-open" class="button" type="button">Add product</button>
  </div>
  <label class="admin-table-search">Search products<input type="search" data-table-search data-search-columns="1,3" placeholder="Product name or category" autocomplete="off"></label>
  <p class="admin-search-status" data-table-search-status role="status" aria-live="polite"></p>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Picture</th><th>Product</th><th>Description</th><th>Category</th><th>Price per kilo</th><th>Price per 25 kg sack</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($products as $product): ?>
          <?php
            $photo = (string) ($product['photo'] ?? '');
            $photoUrl = str_starts_with($photo, 'uploads/products/')
                ? base_url($photo)
                : 'https://images.unsplash.com/' . rawurlencode($photo ?: 'photo-1586201375761-83865001e31c') . '?auto=format&fit=crop&w=160&q=70';
            $sackPrice = (float) $product['price'] * 25;
          ?>
          <tr>
            <td><img class="product-admin-thumb" src="<?= esc($photoUrl, 'attr') ?>" alt="<?= esc($product['name'], 'attr') ?>"></td>
            <td><?= esc($product['name']) ?></td>
            <td><?= esc($product['description'] ?? '') ?></td>
            <td><?= esc($product['category']) ?></td>
            <td>&#8369;<?= esc(number_format((float) $product['price'], 2)) ?></td>
            <td>&#8369;<?= esc(number_format($sackPrice, 2)) ?></td>
            <td><div class="table-actions"><button class="button product-edit-button" type="button"
              data-edit-product
              data-id="<?= esc((string) $product['id'], 'attr') ?>"
              data-name="<?= esc($product['name'], 'attr') ?>"
              data-description="<?= esc($product['description'] ?? '', 'attr') ?>"
              data-price="<?= esc((string) $product['price'], 'attr') ?>"
              data-photo="<?= esc($photoUrl, 'attr') ?>">Edit</button><button class="button button-secondary" type="button" data-archive-record data-archive-kind="product" data-record-id="<?= (int) $product['id'] ?>" data-record-name="<?= esc($product['name'], 'attr') ?>">Delete</button></div></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="product-admin-message" id="product-admin-message" role="status" aria-live="polite"></p>
  <div class="panel-title archive-section-title"><div><h2>Archived products</h2><p>Archived products are hidden from the homepage. Restore them to show them again.</p></div></div>
  <div class="table-wrap">
    <table><thead><tr><th>Picture</th><th>Product</th><th>Description</th><th>Category</th><th>Price per kilo</th><th>Price per 25 kg sack</th><th>Archived</th><th>Action</th></tr></thead><tbody>
      <?php foreach (($archivedProducts ?? []) as $product): ?>
        <?php $photo = (string) ($product['photo'] ?? ''); $photoUrl = str_starts_with($photo, 'uploads/products/') ? base_url($photo) : 'https://images.unsplash.com/' . rawurlencode($photo ?: 'photo-1586201375761-83865001e31c') . '?auto=format&fit=crop&w=160&q=70'; ?>
        <tr><td><img class="product-admin-thumb" src="<?= esc($photoUrl, 'attr') ?>" alt="<?= esc($product['name'], 'attr') ?>"></td><td><?= esc($product['name']) ?></td><td><?= esc($product['description'] ?? '') ?></td><td><?= esc($product['category']) ?></td><td>&#8369;<?= esc(number_format((float) $product['price'], 2)) ?></td><td>&#8369;<?= esc(number_format((float) $product['price'] * 25, 2)) ?></td><td><?= esc(date('M j, Y', strtotime($product['archived_at']))) ?></td><td><button class="button" type="button" data-restore-record data-archive-kind="product" data-record-id="<?= (int) $product['id'] ?>" data-record-name="<?= esc($product['name'], 'attr') ?>">Restore</button></td></tr>
      <?php endforeach; ?>
      <?php if (($archivedProducts ?? []) === []): ?><tr><td colspan="8" class="applicant-empty">No archived products.</td></tr><?php endif; ?>
    </tbody></table>
  </div>
</section>

<dialog class="product-edit-dialog" id="product-edit-dialog" aria-labelledby="product-edit-title">
  <form id="product-edit-form" class="product-edit-form">
    <div class="panel-title">
      <div><h2 id="product-edit-title">Edit product</h2><p>Changes will also appear on the customer homepage.</p></div>
      <button class="icon-button" type="button" data-close-product-dialog aria-label="Close">&#215;</button>
    </div>
    <input type="hidden" name="id">
    <div class="product-image-editor">
      <img id="product-image-preview" src="" alt="Current product picture">
      <label class="product-file-picker" for="product-photo">
        <span class="product-file-picker-button">Choose file</span>
        <span id="product-file-name" class="product-file-name">Current picture will be kept</span>
        <input id="product-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
      </label>
    </div>
    <label>Product name
      <input name="name" type="text" maxlength="120" required>
    </label>
    <label>Description
      <textarea name="description" maxlength="1000" rows="3" required placeholder="Describe the rice variety and its texture, aroma, or best use."></textarea>
    </label>
    <label>Price per kilo
      <div class="product-price-input"><span aria-hidden="true">&#8369;</span><input name="price" type="number" min="0.01" step="0.01" required></div>
    </label>
    <div class="product-sack-estimate"><span>Calculated price for one 25 kg sack</span><strong id="product-sack-price">&#8369;0.00</strong></div>
    <p class="product-edit-error" id="product-edit-error" role="alert"></p>
    <div class="product-edit-actions">
      <button class="button button-secondary" type="button" data-close-product-dialog>Cancel</button>
      <button class="button" type="submit">Save changes</button>
    </div>
  </form>
</dialog>

<dialog class="product-edit-dialog product-add-confirm-dialog" id="product-edit-confirm-dialog" aria-labelledby="product-edit-confirm-title">
  <div class="product-edit-form">
    <div class="panel-title"><div><h2 id="product-edit-confirm-title">Confirm product changes</h2><p>Save these changes to the database and homepage?</p></div></div>
    <p><strong id="product-edit-confirm-name"></strong></p>
    <p id="product-edit-confirm-description"></p>
    <p>Price per kilo: <strong id="product-edit-confirm-kilo"></strong></p>
    <p>Price per 25 kg sack: <strong id="product-edit-confirm-sack"></strong></p>
    <p class="product-edit-error" id="product-edit-confirm-error" role="alert"></p>
    <div class="product-edit-actions"><button id="product-edit-confirm-no" class="button button-secondary" type="button">No, review</button><button id="product-edit-confirm-yes" class="button" type="button">Yes, save changes</button></div>
  </div>
</dialog>

<dialog class="product-edit-dialog" id="product-add-dialog" aria-labelledby="product-add-title">
  <form id="product-add-form" class="product-edit-form">
    <div class="panel-title">
      <div><h2 id="product-add-title">Add product</h2><p>Changes will also appear on the customer homepage.</p></div>
      <button class="icon-button" type="button" data-close-add-product aria-label="Close">&#215;</button>
    </div>
    <div class="product-image-editor">
      <img id="new-product-image-preview" src="" alt="Rice product picture preview" hidden>
      <label class="product-file-picker" for="new-product-photo">
        <span class="product-file-picker-button">Choose file</span>
        <span id="new-product-file-name" class="product-file-name">JPG, PNG, or WEBP · Max 2 MB</span>
        <input id="new-product-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" required>
      </label>
    </div>
    <label>Product name
      <input name="name" type="text" maxlength="120" required placeholder="e.g. Dinorado Rice">
    </label>
    <label>Description
      <textarea name="description" maxlength="1000" rows="3" required placeholder="Describe the rice variety and its texture, aroma, or best use."></textarea>
    </label>
    <label>Price per kilo
      <div class="product-price-input"><span aria-hidden="true">&#8369;</span><input name="price" type="number" min="0.01" step="0.01" inputmode="decimal" required placeholder="0.00"></div>
    </label>
    <div class="product-sack-estimate"><span>Calculated price for one 25 kg sack</span><strong id="new-product-sack-price">&#8369;0.00</strong></div>
    <p class="product-edit-error" id="product-add-error" role="alert"></p>
    <div class="product-edit-actions">
      <button class="button button-secondary" type="button" data-close-add-product>Cancel</button>
      <button class="button" type="submit">Save product</button>
    </div>
  </form>
</dialog>

<dialog class="product-edit-dialog product-add-confirm-dialog" id="product-add-confirm-dialog" aria-labelledby="product-add-confirm-title">
  <div class="product-edit-form">
    <div class="panel-title"><div><h2 id="product-add-confirm-title">Confirm new product</h2><p>Save this rice product to the database and homepage?</p></div></div>
    <p><strong id="product-add-confirm-name"></strong></p>
    <p id="product-add-confirm-description"></p>
    <p>Price per kilo: <strong id="product-add-confirm-kilo"></strong></p>
    <p>Price per 25 kg sack: <strong id="product-add-confirm-sack"></strong></p>
    <p class="product-edit-error" id="product-add-confirm-error" role="alert"></p>
    <div class="product-edit-actions"><button id="product-add-confirm-no" class="button button-secondary" type="button">No, review</button><button id="product-add-confirm-yes" class="button" type="button">Yes, add product</button></div>
  </div>
</dialog>
