'use strict';

const filters = document.getElementById('filters');
const results = document.getElementById('catalog-products');
const listView = document.getElementById('catalog-list');
const detailView = document.getElementById('detail');
const detailName = document.getElementById('detail-name');
const status = document.getElementById('catalog-status');
let activeRequest = null;
let selectedButton = null;

async function catalogRequest(endpoint, failureMessage, signal) {
  try {
    const response = await fetch('/api/catalog/' + endpoint, { signal });
    if (response.status === 503) {
      showBanner('The catalog is temporarily unavailable. Try again shortly.');
      return null;
    }
    if (!response.ok) throw new Error(failureMessage);
    return await response.json();
  } catch {
    if (!signal?.aborted) showBanner(failureMessage);
    return null;
  }
}

function beginRequest() {
  activeRequest?.abort();
  activeRequest = new AbortController();
  hideBanner();
  return activeRequest.signal;
}

async function loadProducts() {
  const signal = beginRequest();
  status.textContent = 'Loading products…';
  results.replaceChildren();
  const query = new URLSearchParams();
  for (const [key, value] of new FormData(filters)) {
    if (value.trim()) query.set(key, value.trim());
  }
  const payload = await catalogRequest('products?' + query, 'Could not load products.', signal);
  if (signal.aborted) return;
  status.textContent = '';
  if (!payload) return;
  status.textContent = payload.data.length ? '' : 'No products match your filters.';
  for (const product of payload.data) {
    const row = document.createElement('li');
    const button = document.createElement('button');
    button.type = 'button';
    button.textContent = product.name;
    button.addEventListener('click', () => showProduct(product.id, button));
    row.append(button);
    results.append(row);
  }
}

async function showProduct(id, button) {
  const signal = beginRequest();
  status.textContent = 'Loading product…';
  const product = await catalogRequest('products/' + id, 'Could not load this product.', signal);
  if (signal.aborted) return;
  status.textContent = '';
  if (!product) return;
  selectedButton = button;
  detailName.textContent = product.name;
  document.getElementById('detail-price').textContent = 'Price: $' + product.price.toFixed(2);
  document.getElementById('detail-stock').textContent = 'In stock: ' + product.stock;
  listView.hidden = true;
  detailView.hidden = false;
  detailName.focus();
}

async function loadCategories() {
  const payload = await catalogRequest('categories', 'Categories are unavailable. You can still search by name.');
  if (!payload) return;
  for (const category of payload.data) {
    filters.elements.category_id.add(new Option(category.name, category.id));
  }
}

filters.addEventListener('submit', (event) => {
  event.preventDefault();
  loadProducts();
});

document.getElementById('back-to-list').addEventListener('click', () => {
  detailView.hidden = true;
  listView.hidden = false;
  selectedButton?.focus();
});

loadProducts();
loadCategories();
