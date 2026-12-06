let products = [];
function photoUrl(value) {
  const photo = String(value || 'photo-1586201375761-83865001e31c');
  if (/^uploads\/products\/[a-zA-Z0-9-]+\.(jpg|png|webp)$/i.test(photo)) {
    return `${String(window.productsAssetBase || '/').replace(/\/$/, '')}/${photo}`;
  }
  const imageId = photo.replace(/[^a-zA-Z0-9-]/g, '');
  return `https://images.unsplash.com/${imageId}?auto=format&fit=crop&w=720&q=80`;
}
const escapeProductText = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]);
function renderProducts(target, list = products) {
  const el = document.getElementById(target);
  if (!el) return;
  if (list.length === 0) {
    el.innerHTML = '<p class="product-empty-message">No products are currently available.</p>';
    return;
  }
  el.innerHTML = list.map(product => {
    const name = escapeProductText(product.name);
    const category = escapeProductText(product.category || product.type || 'Rice');
    const index = products.indexOf(product);
    const price = Number(product.price).toLocaleString('en-PH', { maximumFractionDigits: 2 });
    const sackPrice = (Number(product.price) * 25).toLocaleString('en-PH', { maximumFractionDigits: 2 });
    return `<article class="product-card" role="button" tabindex="0" aria-label="View ${name} details" data-product-index="${index}"><div class="product-photo" style="background-image:url('${photoUrl(product.photo)}')"><span class="product-tag">${category}</span></div><div class="product-info"><h3>${name}</h3><div class="product-meta"><div class="product-prices"><strong>&#8369;${price}<span>per kilo</span></strong><small>25 kg sack: &#8369;${sackPrice}</small></div></div></div></article>`;
  }).join('');
}

function productPrice(amount) {
  return `\u20b1${Number(amount).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function openProductDetails(product) {
  const dialog = document.getElementById('product-detail-dialog');
  if (!dialog || !product) return;
  const title = document.getElementById('product-detail-title');
  const image = document.getElementById('product-detail-image');
  title.textContent = product.name || 'Rice product';
  image.src = photoUrl(product.photo);
  image.alt = product.name || 'Rice product';
  document.getElementById('product-detail-category').textContent = product.category || product.type || 'Rice';
  document.getElementById('product-detail-kilo').textContent = `${productPrice(product.price)} / kg`;
  document.getElementById('product-detail-sack').textContent = `${productPrice(Number(product.price) * 25)} / 25 kg`;
  document.getElementById('product-detail-description').textContent = product.description || 'Please contact us for more information about this rice variety.';
  dialog.showModal();
}

document.addEventListener('click', event => {
  if (event.target.closest('[data-close-product-details]')) {
    document.getElementById('product-detail-dialog')?.close();
    return;
  }
  const card = event.target.closest('[data-product-index]');
  if (card) openProductDetails(products[Number(card.dataset.productIndex)]);
});

document.addEventListener('keydown', event => {
  const card = event.target.closest?.('[data-product-index]');
  if (card && (event.key === 'Enter' || event.key === ' ')) {
    event.preventDefault();
    openProductDetails(products[Number(card.dataset.productIndex)]);
  }
});
function renderProductLists() {
  renderProducts('home-products', products.slice(0, 4));
  const selectedFilter = document.querySelector('.filter.active')?.dataset.filter || 'All';
  renderProducts('all-products', selectedFilter === 'All' ? products : products.filter(product => (product.category || product.type) === selectedFilter));
}
async function loadProducts() {
  try {
    const response = await fetch(window.productsUrl || '/api/products', { cache: 'no-store' });
    if (!response.ok) throw new Error('Unable to load products');
    const items = await readUserResponse(response, 'We could not load the product list. Please refresh the page.');
    products = Array.isArray(items) ? items : [];
    renderProductLists();
  } catch (error) {
    if (products.length === 0) renderProductLists();
  }
}
renderProductLists();
loadProducts();

setInterval(() => {
  if (document.visibilityState !== 'visible') return;
  if (!document.querySelector('#home-page.page.active, #products-page.page.active')) return;
  if (document.getElementById('product-detail-dialog')?.open) return;
  loadProducts();
}, 15000);
