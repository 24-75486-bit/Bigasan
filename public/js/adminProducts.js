document.addEventListener('click', event => {
  if (event.target.closest('#add-product-open')) {
    const form = document.getElementById('product-add-form');
    form.reset();
    document.getElementById('new-product-file-name').textContent = 'JPG, PNG, or WEBP · Max 2 MB';
    const preview = document.getElementById('new-product-image-preview');
    preview.removeAttribute('src');
    preview.hidden = true;
    document.getElementById('product-add-error').textContent = '';
    document.getElementById('product-add-dialog').showModal();
    updateNewProductSackPrice();
    return;
  }

  if (event.target.closest('[data-close-add-product]')) {
    document.getElementById('product-add-dialog').close();
    return;
  }

  if (event.target.closest('#product-add-confirm-no')) {
    document.getElementById('product-add-confirm-dialog').close();
    return;
  }

  if (event.target.closest('#product-edit-confirm-no')) {
    document.getElementById('product-edit-confirm-dialog').close();
    return;
  }

  if (event.target.closest('#product-edit-confirm-yes')) {
    const form = document.getElementById('product-edit-form');
    form.dataset.confirmed = 'true';
    document.getElementById('product-edit-confirm-dialog').close();
    form.requestSubmit();
    return;
  }

  if (event.target.closest('#product-add-confirm-yes')) {
    createProduct(event.target.closest('#product-add-confirm-yes'));
    return;
  }

  const editButton = event.target.closest('[data-edit-product]');
  if (editButton) {
    const dialog = document.getElementById('product-edit-dialog');
    const form = document.getElementById('product-edit-form');
    delete form.dataset.confirmed;
    form.elements.id.value = editButton.dataset.id;
    form.elements.name.value = editButton.dataset.name;
    form.elements.description.value = editButton.dataset.description || '';
    form.elements.price.value = editButton.dataset.price;
    form.elements.photo.value = '';
    document.getElementById('product-file-name').textContent = 'Current picture will be kept';
    updateSackPricePreview();
    document.getElementById('product-image-preview').src = editButton.dataset.photo;
    document.getElementById('product-edit-error').textContent = '';
    dialog.showModal();
    return;
  }

  if (event.target.closest('[data-close-product-dialog]')) {
    document.getElementById('product-edit-dialog').close();
  }
});

function formatProductPrice(amount) {
  return `\u20B1${Number(amount).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function updateSackPricePreview() {
  const price = Number(document.querySelector('#product-edit-form [name="price"]').value) || 0;
  document.getElementById('product-sack-price').textContent = formatProductPrice(price * 25);
}

function updateNewProductSackPrice() {
  const price = Number(document.querySelector('#product-add-form [name="price"]').value) || 0;
  document.getElementById('new-product-sack-price').textContent = formatProductPrice(price * 25);
}

document.addEventListener('input', event => {
  if (event.target.matches('#product-edit-form [name="price"]')) updateSackPricePreview();
  if (event.target.matches('#product-add-form [name="price"]')) updateNewProductSackPrice();
});

document.addEventListener('change', event => {
  const photoInput = event.target.closest('#product-photo');
  if (photoInput) {
    if (photoInput.files[0]) {
      document.getElementById('product-file-name').textContent = photoInput.files[0].name;
      document.getElementById('product-image-preview').src = URL.createObjectURL(photoInput.files[0]);
    } else {
      document.getElementById('product-file-name').textContent = 'Current picture will be kept';
    }
  }
  const newPhotoInput = event.target.closest('#new-product-photo');
  if (newPhotoInput) {
    const preview = document.getElementById('new-product-image-preview');
    const file = newPhotoInput.files[0];
    if (file) {
      document.getElementById('new-product-file-name').textContent = file.name;
      preview.src = URL.createObjectURL(file);
      preview.hidden = false;
    } else {
      document.getElementById('new-product-file-name').textContent = 'JPG, PNG, or WEBP · Max 2 MB';
      preview.removeAttribute('src');
      preview.hidden = true;
    }
  }
});

document.addEventListener('submit', async event => {
  const form = event.target.closest('#product-edit-form');
  if (!form) return;
  event.preventDefault();
  if (!form.reportValidity()) return;

  if (form.dataset.confirmed !== 'true') {
    document.getElementById('product-edit-confirm-name').textContent = form.elements.name.value.trim();
    document.getElementById('product-edit-confirm-description').textContent = form.elements.description.value.trim();
    document.getElementById('product-edit-confirm-kilo').textContent = formatProductPrice(Number(form.elements.price.value));
    document.getElementById('product-edit-confirm-sack').textContent = formatProductPrice(Number(form.elements.price.value) * 25);
    document.getElementById('product-edit-confirm-error').textContent = '';
    document.getElementById('product-edit-confirm-dialog').showModal();
    return;
  }
  delete form.dataset.confirmed;

  const saveButton = form.querySelector('[type="submit"]');
  const saveButtonLabel = saveButton.textContent;
  const error = document.getElementById('product-edit-error');
  saveButton.disabled = true;
  saveButton.textContent = 'Please wait...';
  error.textContent = '';

  try {
    const id = form.elements.id.value;
    const formData = new FormData(form);
    formData.set('name', form.elements.name.value.trim());
    const response = await fetch(`${window.productsUrl}/${id}`, { method: 'POST', body: formData });
    const result = await readUserResponse(response, 'We could not save this product. Please try again.');
    if (!response.ok) throw new Error(result.message || 'Unable to save product.');

    const product = result.product;
    const row = document.querySelector(`[data-edit-product][data-id="${CSS.escape(String(product.id))}"]`).closest('tr');
    row.cells[0].querySelector('img').src = photoUrl(product.photo);
    row.cells[1].textContent = product.name;
    row.cells[2].textContent = product.description;
    row.cells[4].textContent = formatProductPrice(product.price);
    row.cells[5].textContent = formatProductPrice(Number(product.price) * 25);
    const edit = row.querySelector('[data-edit-product]');
    edit.dataset.name = product.name;
    edit.dataset.description = product.description;
    edit.dataset.price = product.price;
    edit.dataset.photo = photoUrl(product.photo);

    document.getElementById('product-edit-dialog').close();
    document.getElementById('product-admin-message').textContent = `${product.name} saved. The homepage product list has been updated.`;
    await loadProducts();
  } catch (saveError) {
    error.textContent = userFacingError(saveError, 'We could not save this product. Please try again.');
  } finally {
    saveButton.disabled = false;
    saveButton.textContent = saveButtonLabel;
  }
});

document.addEventListener('submit', event => {
  const form = event.target.closest('#product-add-form');
  if (!form) return;
  event.preventDefault();
  if (!form.reportValidity()) return;
  document.getElementById('product-add-error').textContent = '';
  document.getElementById('product-add-confirm-error').textContent = '';
  document.getElementById('product-add-confirm-name').textContent = form.elements.name.value.trim();
  document.getElementById('product-add-confirm-description').textContent = form.elements.description.value.trim();
  document.getElementById('product-add-confirm-kilo').textContent = formatProductPrice(Number(form.elements.price.value));
  document.getElementById('product-add-confirm-sack').textContent = formatProductPrice(Number(form.elements.price.value) * 25);
  document.getElementById('product-add-confirm-dialog').showModal();
});

async function createProduct(button) {
  const form = document.getElementById('product-add-form');
  const error = document.getElementById('product-add-confirm-error');
  button.disabled = true;
  const buttonLabel = button.textContent;
  button.textContent = 'Please wait...';
  error.textContent = '';
  try {
    const formData = new FormData(form);
    formData.set('name', form.elements.name.value.trim());
    const response = await fetch(window.productsUrl, { method: 'POST', body: formData });
    const result = await readUserResponse(response, 'We could not add this product. Please try again.');
    if (!response.ok) throw new Error(result.message || 'Unable to add product.');

    appendProductRow(result.product);
    document.getElementById('product-add-confirm-dialog').close();
    document.getElementById('product-add-dialog').close();
    document.getElementById('product-admin-message').textContent = `${result.product.name} added. It is saved in the database and now appears on the homepage.`;
    form.reset();
    document.getElementById('new-product-file-name').textContent = 'JPG, PNG, or WEBP · Max 2 MB';
    const preview = document.getElementById('new-product-image-preview');
    preview.removeAttribute('src');
    preview.hidden = true;
    updateNewProductSackPrice();
    await loadProducts();
  } catch (errorResult) {
    error.textContent = userFacingError(errorResult, 'We could not add this product. Please try again.');
  } finally {
    button.disabled = false;
    button.textContent = buttonLabel;
  }
}

function appendProductRow(product) {
  const row = document.querySelector('.product-admin-panel tbody').insertRow();
  const imageCell = row.insertCell();
  const image = document.createElement('img');
  image.className = 'product-admin-thumb';
  image.src = photoUrl(product.photo);
  image.alt = product.name;
  imageCell.append(image);
  row.insertCell().textContent = product.name;
  row.insertCell().textContent = product.description;
  row.insertCell().textContent = product.category || 'Rice';
  row.insertCell().textContent = formatProductPrice(product.price);
  row.insertCell().textContent = formatProductPrice(Number(product.price) * 25);
  const actionCell = row.insertCell();
  const edit = document.createElement('button');
  edit.className = 'button product-edit-button';
  edit.type = 'button';
  edit.textContent = 'Edit';
  edit.dataset.editProduct = '';
  edit.dataset.id = product.id;
  edit.dataset.name = product.name;
  edit.dataset.description = product.description;
  edit.dataset.price = product.price;
  edit.dataset.photo = photoUrl(product.photo);
  actionCell.append(edit);
  const archive = document.createElement('button');
  archive.className = 'button button-secondary';
  archive.type = 'button';
  archive.textContent = 'Delete';
  archive.dataset.archiveRecord = '';
  archive.dataset.archiveKind = 'product';
  archive.dataset.recordId = product.id;
  archive.dataset.recordName = product.name;
  actionCell.append(archive);
}
