function csrfToken() {
  var meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.getAttribute('content') : '';
}

function showBox(el, type, text) {
  if (!el) {
    return;
  }
  el.hidden = false;
  el.className = 'alert alert-' + type;
  el.textContent = text;
}

// Live order status, refreshed every 5 seconds.
var statusCard = document.getElementById('statusCard');
if (statusCard) {
  function refreshStatus() {
    fetch(statusCard.dataset.statusUrl)
      .then(function (response) { return response.json(); })
      .then(function (data) {
        if (data.ok) {
          document.getElementById('orderStatus').textContent =
            data.status === 'Collected' ? 'Delivered' : data.status;
        }
      });
  }
  setInterval(refreshStatus, 5000);
}

var ordersMessage = document.getElementById('ordersMessage');

document.querySelectorAll('.cancel-btn').forEach(function (button) {
  button.addEventListener('click', function () {
    var card = button.closest('.order-card');
    if (!confirm('Cancel this order?')) {
      return;
    }
    fetch('../api/cancel_order.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrfToken()
      },
      body: JSON.stringify({ order_id: Number(card.dataset.orderId) })
    })
      .then(function (response) { return response.json(); })
      .then(function (data) {
        if (!data.ok) {
          showBox(ordersMessage, 'error', data.error || 'Could not cancel.');
          return;
        }
        window.location.reload();
      });
  });
});

document.querySelectorAll('.reorder-btn').forEach(function (button) {
  button.addEventListener('click', function () {
    var card = button.closest('.order-card');
    fetch('../api/reorder.php?id=' + card.dataset.orderId)
      .then(function (response) { return response.json(); })
      .then(function (data) {
        if (!data.ok) {
          showBox(ordersMessage, 'error', data.error || 'Could not reorder.');
          return;
        }
        localStorage.setItem('canteen_cart', JSON.stringify(data.items));
        window.location.href = 'cart.php';
      });
  });
});

document.querySelectorAll('.rate-form').forEach(function (form) {
  var hidden = form.querySelector('.rating-value');
  form.querySelectorAll('.star-btn').forEach(function (star) {
    star.addEventListener('click', function () {
      hidden.value = star.dataset.rating;
      form.querySelectorAll('.star-btn').forEach(function (other) {
        other.classList.toggle('on', Number(other.dataset.rating) <= Number(hidden.value));
      });
    });
  });

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    var card = form.closest('.order-card');
    var rating = Number(hidden.value);
    if (rating < 1 || rating > 5) {
      showBox(ordersMessage, 'error', 'Choose a rating from 1 to 5 stars.');
      return;
    }
    fetch('../api/feedback.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrfToken()
      },
      body: JSON.stringify({
        order_id: Number(card.dataset.orderId),
        rating: rating,
        comment: form.querySelector('.rating-comment').value.trim()
      })
    })
      .then(function (response) { return response.json(); })
      .then(function (data) {
        if (!data.ok) {
          showBox(ordersMessage, 'error', data.error || 'Could not save rating.');
          return;
        }
        window.location.reload();
      });
  });
});
