// Cart is stored in localStorage so it stays after refresh.
var CART_KEY = 'canteen_cart';

function getCart() {
  try {
    return JSON.parse(localStorage.getItem(CART_KEY)) || [];
  } catch (e) {
    return [];
  }
}

function saveCart(cart) {
  localStorage.setItem(CART_KEY, JSON.stringify(cart));
  updateCartCount();
}

function updateCartCount() {
  var countEl = document.getElementById('cartCount');
  if (!countEl) {
    return;
  }
  var total = getCart().reduce(function (sum, item) {
    return sum + item.quantity;
  }, 0);
  countEl.textContent = total;
}

function addToCart(item) {
  var cart = getCart();
  var found = cart.find(function (row) {
    return row.id === item.id;
  });
  if (found) {
    found.quantity += 1;
  } else {
    cart.push({
      id: item.id,
      name: item.name,
      price: item.price,
      quantity: 1
    });
  }
  saveCart(cart);
}

function changeQty(id, quantity) {
  var cart = getCart();
  cart = cart.map(function (row) {
    if (row.id === id) {
      row.quantity = quantity;
    }
    return row;
  }).filter(function (row) {
    return row.quantity > 0;
  });
  saveCart(cart);
}

function removeFromCart(id) {
  saveCart(getCart().filter(function (row) {
    return row.id !== id;
  }));
}

function cartTotal(cart) {
  return cart.reduce(function (sum, item) {
    return sum + item.price * item.quantity;
  }, 0);
}

updateCartCount();

// Menu page: search, category filter and Add to cart.
var menuGrid = document.getElementById('menuGrid');
if (menuGrid) {
  var searchBox = document.getElementById('searchBox');
  var categoryFilter = document.getElementById('categoryFilter');

  function filterMenu() {
    var query = searchBox.value.trim().toLowerCase();
    var category = categoryFilter.value;
    var cards = menuGrid.querySelectorAll('.menu-card');
    cards.forEach(function (card) {
      var nameMatch = card.dataset.name.indexOf(query) !== -1;
      var categoryMatch = category === '' || card.dataset.category === category;
      card.hidden = !(nameMatch && categoryMatch);
    });
  }

  searchBox.addEventListener('input', filterMenu);
  categoryFilter.addEventListener('change', filterMenu);

  menuGrid.addEventListener('click', function (event) {
    var button = event.target.closest('.add-btn');
    if (!button || button.disabled) {
      return;
    }
    addToCart({
      id: Number(button.dataset.id),
      name: button.dataset.name,
      price: Number(button.dataset.price)
    });
    button.textContent = 'Added';
    setTimeout(function () {
      button.textContent = 'Add to cart';
    }, 800);
  });
}

// Cart page: draw items, change quantity, remove, show total.
var cartList = document.getElementById('cartList');
if (cartList) {
  var emptyBox = document.getElementById('emptyCart');
  var cartPanel = document.getElementById('cartPanel');
  var totalEl = document.getElementById('cartTotal');
  var placeForm = document.getElementById('placeOrderForm');
  var messageEl = document.getElementById('cartMessage');

  function renderCart() {
    var cart = getCart();
    cartList.innerHTML = '';

    if (cart.length === 0) {
      emptyBox.hidden = false;
      cartPanel.hidden = true;
      return;
    }

    emptyBox.hidden = true;
    cartPanel.hidden = false;

    cart.forEach(function (item) {
      var row = document.createElement('div');
      row.className = 'cart-row';
      row.innerHTML =
        '<div><strong></strong><div class="muted"></div></div>' +
        '<div class="qty-box">' +
          '<input type="number" min="1" max="20">' +
          '<button type="button" class="btn remove-btn">Remove</button>' +
        '</div>';
      row.querySelector('strong').textContent = item.name;
      row.querySelector('.muted').textContent = '₹' + item.price.toFixed(2) + ' each';
      var qtyInput = row.querySelector('input');
      qtyInput.value = item.quantity;
      qtyInput.addEventListener('change', function () {
        var qty = parseInt(qtyInput.value, 10);
        if (isNaN(qty) || qty < 1) {
          qty = 1;
        }
        if (qty > 20) {
          qty = 20;
        }
        changeQty(item.id, qty);
        renderCart();
      });
      row.querySelector('.remove-btn').addEventListener('click', function () {
        removeFromCart(item.id);
        renderCart();
      });
      cartList.appendChild(row);
    });

    totalEl.textContent = '₹' + cartTotal(cart).toFixed(2);
  }

  renderCart();

  placeForm.addEventListener('submit', function (event) {
    event.preventDefault();
    messageEl.hidden = true;

    var slotId = document.getElementById('slot_id').value;
    if (!slotId) {
      messageEl.hidden = false;
      messageEl.className = 'alert alert-error';
      messageEl.textContent = 'Choose a pickup slot.';
      return;
    }

    var cart = getCart();
    if (cart.length === 0) {
      messageEl.hidden = false;
      messageEl.className = 'alert alert-error';
      messageEl.textContent = 'Your cart is empty.';
      return;
    }

    var csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    fetch(placeForm.dataset.action, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrf
      },
      body: JSON.stringify({
        slot_id: Number(slotId),
        items: cart.map(function (item) {
          return { id: item.id, quantity: item.quantity };
        })
      })
    })
      .then(function (response) {
        return response.json();
      })
      .then(function (data) {
        if (!data.ok) {
          messageEl.hidden = false;
          messageEl.className = 'alert alert-error';
          messageEl.textContent = data.error || 'Could not place the order.';
          return;
        }
        localStorage.removeItem(CART_KEY);
        window.location.href = data.redirect;
      })
      .catch(function () {
        messageEl.hidden = false;
        messageEl.className = 'alert alert-error';
        messageEl.textContent = 'Could not place the order. Try again.';
      });
  });
}
