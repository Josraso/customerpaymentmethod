/**
 * Buscador de clientes de la configuración.
 */
(function () {
  'use strict';

  var picker = document.getElementById('cpm-picker');
  if (!picker) {
    return;
  }

  var input = document.getElementById('cpm-search');
  var results = document.getElementById('cpm-results');
  var chips = document.getElementById('cpm-chips');
  var timer = null;
  var lastQuery = '';

  function hide() {
    results.style.display = 'none';
    results.innerHTML = '';
  }

  function message(text) {
    var item = document.createElement('div');
    item.className = 'list-group-item text-muted';
    item.textContent = text;
    results.innerHTML = '';
    results.appendChild(item);
    results.style.display = 'block';
  }

  function addChip(customer) {
    if (!chips.querySelector('[data-id="' + customer.id + '"]')) {
      var chip = document.createElement('span');
      chip.className = 'btn btn-default btn-sm';
      chip.style.margin = '0 4px 4px 0';
      chip.setAttribute('data-id', customer.id);

      var hidden = document.createElement('input');
      hidden.type = 'hidden';
      hidden.name = 'cpm_customers[]';
      hidden.value = customer.id;

      var remove = document.createElement('i');
      remove.className = 'icon-remove cpm-remove';
      remove.title = chips.getAttribute('data-remove');

      chip.appendChild(hidden);
      chip.appendChild(document.createTextNode(customer.name + ' (#' + customer.id + ') '));
      chip.appendChild(remove);
      chips.appendChild(chip);
    }
    input.value = '';
    lastQuery = '';
    hide();
    input.focus();
  }

  function show(customers) {
    if (!customers.length) {
      message(results.getAttribute('data-empty'));
      return;
    }
    results.innerHTML = '';
    customers.forEach(function (customer) {
      var item = document.createElement('a');
      item.href = '#';
      item.className = 'list-group-item';

      var name = document.createElement('strong');
      name.textContent = customer.name + ' (#' + customer.id + ')';
      item.appendChild(name);
      item.appendChild(document.createTextNode(' ' + customer.email));
      if (customer.current) {
        var current = document.createElement('span');
        current.className = 'label label-info pull-right';
        current.textContent = results.getAttribute('data-current') + ' ' + customer.current;
        item.appendChild(current);
      }

      // mousedown y no click: en PS 9 la lista se cierra antes de que llegue el click
      item.addEventListener('mousedown', function (event) {
        event.preventDefault();
        addChip(customer);
      });
      item.addEventListener('click', function (event) {
        event.preventDefault();
      });
      results.appendChild(item);
    });
    results.style.display = 'block';
  }

  function search(query) {
    var request = new XMLHttpRequest();
    request.open('GET', picker.getAttribute('data-url') + encodeURIComponent(query));
    request.onload = function () {
      var customers = null;
      if (query !== lastQuery) {
        return;
      }
      try {
        customers = JSON.parse(request.responseText);
      } catch (error) {
        customers = null;
      }
      if (request.status !== 200 || !Array.isArray(customers)) {
        message(results.getAttribute('data-error'));
        return;
      }
      show(customers);
    };
    request.onerror = function () {
      message(results.getAttribute('data-error'));
    };
    request.send();
  }

  input.addEventListener('input', function () {
    var query = input.value.trim();
    clearTimeout(timer);
    lastQuery = query;
    if (!query) {
      hide();
      return;
    }
    timer = setTimeout(function () {
      search(query);
    }, 300);
  });

  // Enter busca, no envía el formulario
  input.addEventListener('keydown', function (event) {
    if (event.key === 'Enter') {
      event.preventDefault();
    }
  });

  input.addEventListener('blur', hide);

  // Que usar la barra de desplazamiento no cierre la lista
  results.addEventListener('mousedown', function (event) {
    event.preventDefault();
  });

  chips.addEventListener('click', function (event) {
    if (event.target.classList.contains('cpm-remove')) {
      chips.removeChild(event.target.parentNode);
    }
  });
}());
