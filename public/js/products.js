let products = [
  { name: 'Regular Milagrosa', type: 'Regular', description: 'A classic Filipino rice choice with a soft, tender bite and mild flavor that pairs well with everyday dishes.', price: 42, unit: 'kg', photo: 'photo-1586201375761-83865001e31c' },
  { name: 'Well Milled Rice', type: 'Well Milled', description: 'Carefully milled white rice with a clean appearance, soft texture, and dependable quality for everyday cooking.', price: 46, unit: 'kg', photo: 'photo-1592997571659-0b21ff64313b' },
  { name: 'Premium Rice', type: 'Premium', description: 'A carefully selected premium rice with a tender texture and pleasing aroma for special meals or everyday dining.', price: 52, unit: 'kg', photo: 'photo-1536304993881-ff6e9eefa2a6' },
  { name: 'Sinandomeng', type: 'Regular', description: 'A familiar Filipino rice variety with soft, slightly sticky grains and a clean, mild flavor. A versatile choice for everyday meals.', price: 44, unit: 'kg', photo: 'photo-1574323347407-f5e1ad6d020b' },
  { name: 'Jasmine Rice', type: 'Premium', description: 'Fragrant long-grain rice with a naturally delicate aroma and a soft, fluffy texture when cooked.', price: 48, unit: 'kg', photo: 'photo-1516684732162-798a0062be99' },
  { name: 'Brown Rice', type: 'Well Milled', description: 'A wholesome whole-grain rice with a nutty flavor and pleasantly chewy texture.', price: 56, unit: 'kg', photo: 'photo-1586201375761-83865001e31c' },
  { name: 'Dinorado Rice', type: 'Premium', description: 'A popular aromatic rice with tender grains and a rich, satisfying taste for daily meals.', price: 50, unit: 'kg', photo: 'photo-1592997571659-0b21ff64313b' },
  { name: 'Long Grain Rice', type: 'Regular', description: 'Long, separate grains that cook light and fluffy, making them a good match for a wide range of dishes.', price: 40, unit: 'kg', photo: 'photo-1536304993881-ff6e9eefa2a6' }
];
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
  renderProducts('all-products');
}
async function loadProducts() {
  try {
    const response = await fetch(window.productsUrl || '/api/products');
    if (!response.ok) throw new Error('Unable to load products');
    const items = await readUserResponse(response, 'We could not load the product list. Please refresh the page.');
    if (Array.isArray(items) && items.length) {
      products = items;
      renderProductLists();
    }
  } catch (error) {
    // Keep the sample products available when the database is not configured yet.
  }
}
renderProductLists();
loadProducts();
