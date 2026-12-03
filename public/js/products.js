let products = [
  { name: 'Regular Milagrosa', type: 'Regular', price: 42, unit: 'kg', photo: 'photo-1586201375761-83865001e31c' },
  { name: 'Well Milled Rice', type: 'Well Milled', price: 46, unit: 'kg', photo: 'photo-1592997571659-0b21ff64313b' },
  { name: 'Premium Rice', type: 'Premium', price: 52, unit: 'kg', photo: 'photo-1536304993881-ff6e9eefa2a6' },
  { name: 'Sinandomeng', type: 'Regular', price: 44, unit: 'kg', photo: 'photo-1574323347407-f5e1ad6d020b' },
  { name: 'Jasmine Rice', type: 'Premium', price: 48, unit: 'kg', photo: 'photo-1516684732162-798a0062be99' },
  { name: 'Brown Rice', type: 'Well Milled', price: 56, unit: 'kg', photo: 'photo-1586201375761-83865001e31c' },
  { name: 'Dinorado Rice', type: 'Premium', price: 50, unit: 'kg', photo: 'photo-1592997571659-0b21ff64313b' },
  { name: 'Long Grain Rice', type: 'Regular', price: 40, unit: 'kg', photo: 'photo-1536304993881-ff6e9eefa2a6' }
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
    const price = Number(product.price).toLocaleString('en-PH', { maximumFractionDigits: 2 });
    const sackPrice = (Number(product.price) * 25).toLocaleString('en-PH', { maximumFractionDigits: 2 });
    return `<article class="product-card"><div class="product-photo" style="background-image:url('${photoUrl(product.photo)}')"><span class="product-tag">${category}</span></div><div class="product-info"><h3>${name}</h3><div class="product-meta"><div class="product-prices"><strong>&#8369;${price}<span>per kilo</span></strong><small>25 kg sack: &#8369;${sackPrice}</small></div><span>★★★★★</span></div><button data-add="${name}">Add to basket&nbsp; +</button></div></article>`;
  }).join('');
}
function renderProductLists() {
  renderProducts('home-products', products.slice(0, 4));
  renderProducts('all-products');
}
async function loadProducts() {
  try {
    const response = await fetch(window.productsUrl || '/api/products');
    if (!response.ok) throw new Error('Unable to load products');
    const items = await response.json();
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
