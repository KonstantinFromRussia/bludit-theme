(function(){
  var STORAGE_KEY = 'zp_forest_cart_v1';

  function getCart(){
    try {
      var raw = localStorage.getItem(STORAGE_KEY);
      var parsed = raw ? JSON.parse(raw) : [];
      return Array.isArray(parsed) ? parsed : [];
    } catch(e){
      return [];
    }
  }

  function saveCart(items){
    localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
    updateBadges();
  }

  function updateBadges(){
    var items = getCart();
    var count = 0;
    for(var i=0; i<items.length; i++){
      count += (parseInt(items[i].qty, 10) || 1);
    }
    var badges = document.querySelectorAll('[data-fc-cart-count]');
    for(var j=0; j<badges.length; j++){
      badges[j].textContent = count;
    }
  }

  function addToCart(prod){
    var items = getCart();
    var found = false;
    for(var i=0; i<items.length; i++){
      if(items[i].slug === prod.slug){
        items[i].qty = (parseInt(items[i].qty, 10) || 1) + 1;
        found = true;
        break;
      }
    }
    if(!found){
      prod.qty = 1;
      items.push(prod);
    }
    saveCart(items);
  }

  function renderCartModal(){
    var modal = document.getElementById('fc-cart-modal');
    var listEl = document.getElementById('fc-cart-items');
    var barEl = document.getElementById('fc-free-ship-bar');
    if(!modal || !listEl) return;

    var items = getCart();
    var freeFrom = parseInt(modal.getAttribute('data-free-from') || '0', 10);

    if(items.length === 0){
      listEl.innerHTML = '<p style="color:#b5c0b9;margin:0;">В корзине пока нет дикоросов.</p>';
      if(barEl && freeFrom > 0){
        barEl.textContent = 'Бесплатная доставка при заказе от ' + freeFrom + ' ₽';
      }
      return;
    }

    var total = 0;
    var html = '';
    for(var i=0; i<items.length; i++){
      var it = items[i];
      var price = parseInt(it.price, 10) || 0;
      var qty = parseInt(it.qty, 10) || 1;
      var sum = price * qty;
      total += sum;
      html += '<div class="fc-cart-row">'
           + '<div class="fc-cart-info"><div class="fc-cart-title">' + escapeHtml(it.title) + '</div>'
           + '<div class="fc-cart-meta">' + (it.weight ? escapeHtml(it.weight) + ' • ' : '') + price + ' ₽ × ' + qty + ' = ' + sum + ' ₽</div></div>'
           + '<div class="fc-qty-box">'
           + '<button type="button" class="fc-qty-btn" data-fc-qty="-1" data-idx="' + i + '">−</button>'
           + '<span>' + qty + '</span>'
           + '<button type="button" class="fc-qty-btn" data-fc-qty="1" data-idx="' + i + '">+</button>'
           + '<button type="button" class="fc-del-btn" data-fc-del="' + i + '" title="Удалить">&times;</button>'
           + '</div></div>';
    }
    html += '<div class="fc-cart-total">Итого: ' + total + ' ₽</div>';
    listEl.innerHTML = html;

    if(barEl && freeFrom > 0){
      if(total >= freeFrom){
        barEl.textContent = 'Поздравляем! Для вашего заказа действует бесплатная доставка.';
      } else {
        barEl.textContent = 'До бесплатной доставки осталось добавить товаров на ' + (freeFrom - total) + ' ₽';
      }
    }
  }

  function escapeHtml(str){
    return String(str || '').replace(/[&<>"']/g, function(m){
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m];
    });
  }

  function openModal(id){
    var el = document.getElementById(id);
    if(!el) return;
    if(id === 'fc-cart-modal') renderCartModal();
    el.classList.add('is-open');
    el.setAttribute('aria-hidden', 'false');
  }

  function closeAllModals(){
    var mods = document.querySelectorAll('.fc-modal.is-open');
    for(var i=0; i<mods.length; i++){
      mods[i].classList.remove('is-open');
      mods[i].setAttribute('aria-hidden', 'true');
    }
  }

  document.addEventListener('click', function(e){
    var addBtn = e.target.closest('[data-fc-add]');
    if(addBtn){
      e.preventDefault();
      addToCart({
        slug: addBtn.getAttribute('data-slug') || '',
        title: addBtn.getAttribute('data-title') || 'Дикорос',
        price: parseInt(addBtn.getAttribute('data-price') || '0', 10),
        weight: addBtn.getAttribute('data-weight') || ''
      });
      var orig = addBtn.textContent;
      addBtn.textContent = 'В корзине ✓';
      setTimeout(function(){ addBtn.textContent = orig; }, 1200);
      return;
    }

    if(e.target.closest('[data-fc-open-cart]')){
      e.preventDefault();
      openModal('fc-cart-modal');
      return;
    }

    if(e.target.closest('[data-fc-open-call]')){
      e.preventDefault();
      openModal('fc-call-modal');
      return;
    }

    if(e.target.closest('[data-fc-close]') || e.target.classList.contains('fc-modal')){
      closeAllModals();
      return;
    }

    var qtyBtn = e.target.closest('[data-fc-qty]');
    if(qtyBtn){
      var idx = parseInt(qtyBtn.getAttribute('data-idx'), 10);
      var delta = parseInt(qtyBtn.getAttribute('data-fc-qty'), 10);
      var items = getCart();
      if(items[idx]){
        items[idx].qty = (parseInt(items[idx].qty, 10) || 1) + delta;
        if(items[idx].qty <= 0) items.splice(idx, 1);
        saveCart(items);
        renderCartModal();
      }
      return;
    }

    var delBtn = e.target.closest('[data-fc-del]');
    if(delBtn){
      var dIdx = parseInt(delBtn.getAttribute('data-fc-del'), 10);
      var list = getCart();
      if(list[dIdx]){
        list.splice(dIdx, 1);
        saveCart(list);
        renderCartModal();
      }
    }
  });

  document.addEventListener('keydown', function(e){
    if(e.key === 'Escape') closeAllModals();
  });

  document.addEventListener('DOMContentLoaded', function(){
    updateBadges();

    var delivSel = document.getElementById('fc-delivery-select');
    var addrInp = document.getElementById('fc-address-input');
    var cartModal = document.getElementById('fc-cart-modal');
    if(delivSel && addrInp && cartModal){
      delivSel.addEventListener('change', function(){
        if(delivSel.value === 'pickup'){
          addrInp.value = cartModal.getAttribute('data-pickup') || 'Санкт-Петербург';
        } else {
          addrInp.value = '';
          addrInp.placeholder = 'Укажите город и адрес / номер ПВЗ';
        }
      });
    }

    var orderForm = document.getElementById('fc-order-form');
    if(orderForm){
      orderForm.addEventListener('submit', function(e){
        e.preventDefault();
        var msgBox = document.getElementById('fc-order-msg');
        var fd = new FormData(orderForm);
        fd.append('fc_action', 'create_order');
        fd.append('items_json', JSON.stringify(getCart()));

        fetch(window.location.href, { method: 'POST', body: fd })
          .then(function(r){ return r.json(); })
          .then(function(res){
            if(msgBox){
              msgBox.className = 'fc-msg ' + (res.ok ? 'is-ok' : 'is-err');
              msgBox.textContent = res.message || '';
            }
            if(res.ok){
              saveCart([]);
              renderCartModal();
              orderForm.reset();
            }
          })
          .catch(function(){
            if(msgBox){
              msgBox.className = 'fc-msg is-err';
              msgBox.textContent = 'Ошибка соединения. Попробуйте еще раз или напишите нам в Telegram / MAX.';
            }
          });
      });
    }

    var callForm = document.getElementById('fc-call-form');
    if(callForm){
      callForm.addEventListener('submit', function(e){
        e.preventDefault();
        var msgBox = document.getElementById('fc-call-msg');
        var fd = new FormData(callForm);
        fd.append('fc_action', 'request_callback');
        fd.append('page_url', window.location.href);

        fetch(window.location.href, { method: 'POST', body: fd })
          .then(function(r){ return r.json(); })
          .then(function(res){
            if(msgBox){
              msgBox.className = 'fc-msg ' + (res.ok ? 'is-ok' : 'is-err');
              msgBox.textContent = res.message || '';
            }
            if(res.ok){
              callForm.reset();
            }
          })
          .catch(function(){
            if(msgBox){
              msgBox.className = 'fc-msg is-err';
              msgBox.textContent = 'Ошибка отправки. Попробуйте позже.';
            }
          });
      });
    }

    var cookieBar = document.getElementById('fc-cookie-bar');
    var cookieOk = document.getElementById('fc-cookie-ok');
    if(cookieBar && !localStorage.getItem('zp_cookie_accepted')){
      cookieBar.style.display = 'flex';
    }
    if(cookieOk && cookieBar){
      cookieOk.addEventListener('click', function(){
        localStorage.setItem('zp_cookie_accepted', '1');
        cookieBar.style.display = 'none';
      });
    }
  });
})();