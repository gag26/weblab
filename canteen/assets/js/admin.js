function adminCsrf() {
  var meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.getAttribute('content') : '';
}

function nextActions(status) {
  if (status === 'Pending') {
    return [
      { status: 'Preparing', label: 'Start preparing' },
      { status: 'Cancelled', label: 'Cancel' }
    ];
  }
  if (status === 'Preparing') {
    return [
      { status: 'Ready', label: 'Mark ready' },
      { status: 'Cancelled', label: 'Cancel' }
    ];
  }
  if (status === 'Ready') {
    return [
      { status: 'Collected', label: 'Deliver to student' },
      { status: 'Cancelled', label: 'Cancel' }
    ];
  }
  return [];
}

function statusLabel(status) {
  return status === 'Collected' ? 'Delivered' : status;
}

var ordersTable = document.getElementById('ordersTable');
if (ordersTable) {
  var statusFilter = document.getElementById('statusFilter');
  var slotFilter = document.getElementById('slotFilter');
  var message = document.getElementById('adminOrdersMessage');

  function loadOrders() {
    var url = '../api/admin_orders.php?status=' + encodeURIComponent(statusFilter.value) +
      '&slot_id=' + encodeURIComponent(slotFilter.value);
    fetch(url)
      .then(function (response) { return response.json(); })
      .then(function (data) {
        var body = ordersTable.querySelector('tbody');
        body.innerHTML = '';
        if (!data.ok || data.orders.length === 0) {
          body.innerHTML = '<tr><td colspan="7">No orders found.</td></tr>';
          return;
        }
        data.orders.forEach(function (order) {
          var tr = document.createElement('tr');
          var actions = nextActions(order.status).map(function (action) {
            return '<button type="button" class="btn status-btn" data-id="' + order.id +
              '" data-status="' + action.status + '">' + action.label + '</button>';
          }).join(' ');
          tr.innerHTML =
            '<td>' + order.token_no + '</td>' +
            '<td></td>' +
            '<td></td>' +
            '<td>' + order.order_date + '<br>' + order.slot_time + '</td>' +
            '<td>₹' + order.total + '</td>' +
            '<td>' + statusLabel(order.status) + '</td>' +
            '<td class="actions">' + (actions || '—') + '</td>';
          tr.children[1].textContent = order.name + ' (' + order.login_id + ')';
          tr.children[2].textContent = (order.items || []).join(', ');
          body.appendChild(tr);
        });
      });
  }

  ordersTable.addEventListener('click', function (event) {
    var button = event.target.closest('.status-btn');
    if (!button) {
      return;
    }
    fetch('../api/update_status.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': adminCsrf()
      },
      body: JSON.stringify({
        order_id: Number(button.dataset.id),
        status: button.dataset.status
      })
    })
      .then(function (response) { return response.json(); })
      .then(function (data) {
        if (!data.ok) {
          message.hidden = false;
          message.className = 'alert alert-error';
          message.textContent = data.error || 'Could not update status.';
          return;
        }
        loadOrders();
      });
  });

  statusFilter.addEventListener('change', loadOrders);
  slotFilter.addEventListener('change', loadOrders);
  loadOrders();
  setInterval(loadOrders, 5000);
}

var menuForm = document.getElementById('menuForm');
if (menuForm) {
  menuForm.addEventListener('submit', function (event) {
    var name = menuForm.name.value.trim();
    var price = Number(menuForm.price.value);
    if (name.length < 2 || price <= 0) {
      event.preventDefault();
      alert('Enter a valid item name and price.');
    }
  });
}

var slotForm = document.getElementById('slotForm');
if (slotForm) {
  slotForm.addEventListener('submit', function (event) {
    if (!slotForm.slot_time.value || Number(slotForm.max_orders.value) < 1) {
      event.preventDefault();
      alert('Enter a pickup time and maximum orders.');
    }
  });
}

var reportForm = document.getElementById('reportForm');
if (reportForm) {
  reportForm.addEventListener('submit', function (event) {
    if (reportForm.from.value > reportForm.to.value) {
      event.preventDefault();
      alert('From date cannot be after To date.');
    }
  });
}
