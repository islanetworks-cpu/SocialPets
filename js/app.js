/* ============================================
   SocialPets - Interactive Features
   Vanilla JS, fetch() AJAX, event delegation
   ============================================ */

(function () {
  'use strict';

  // --- Config ---
  const SITE_URL = document.querySelector('meta[name="site-url"]')?.content || '';
  const API_BASE = SITE_URL + '/api';
  let messagePollTimer = null;
  let feedPage = 1;
  let feedLoading = false;
  let feedEnd = false;

  // ============================================
  // AJAX Helper
  // ============================================

  async function apiPost(url, data = {}) {
    const formData = new FormData();
    for (const [key, value] of Object.entries(data)) {
      if (value instanceof File) {
        formData.append(key, value);
      } else {
        formData.append(key, value);
      }
    }
    const resp = await fetch(url, {
      method: 'POST',
      body: formData,
      credentials: 'same-origin'
    });
    if (!resp.ok) throw new Error('HTTP ' + resp.status);
    return resp.json();
  }

  async function apiGet(url) {
    const resp = await fetch(url, { credentials: 'same-origin' });
    if (!resp.ok) throw new Error('HTTP ' + resp.status);
    return resp.json();
  }

  // ============================================
  // toggleLike(postId)
  // ============================================

  function toggleLike(postId) {
    const btn = document.querySelector('.like-btn[data-post-id="' + postId + '"]');
    if (!btn) return;

    const icon = btn.querySelector('i');
    const countEl = document.querySelector('.likes-count-' + postId);

    apiPost(btn.dataset.url || API_BASE + '/like.php', { post_id: postId })
      .then(function (result) {
        if (result.error) { showNotification(result.error, 'error'); return; }

        if (result.liked) {
          if (icon) { icon.classList.remove('far'); icon.classList.add('fas'); }
          btn.classList.add('active', 'liked');
        } else {
          if (icon) { icon.classList.remove('fas'); icon.classList.add('far'); }
          btn.classList.remove('active', 'liked');
        }

        if (countEl) {
          countEl.textContent = result.count + (result.count === 1 ? ' Me gusta' : ' Me gusta');
        }

        var actionCount = btn.querySelector('.action-count');
        if (actionCount && result.count !== undefined) {
          actionCount.textContent = result.count;
        }
      })
      .catch(function (err) { console.error('Like error:', err); });
  }

  // ============================================
  // addComment(postId)
  // ============================================

  function addComment(postId) {
    var form = document.querySelector('.comment-form[data-post-id="' + postId + '"]');
    if (!form) form = document.querySelector('.comment-input-area[data-post-id="' + postId + '"]');
    if (!form) return;

    var input = form.querySelector('input[name="content"]') || form.querySelector('input');
    var content = input ? input.value.trim() : '';
    if (!content) return;

    var commentsList = document.querySelector('.comments-list-' + postId)
      || document.querySelector('.comment-list[data-post-id="' + postId + '"]');

    apiPost(form.action || API_BASE + '/comment.php', {
      post_id: postId,
      content: content
    })
      .then(function (result) {
        if (result.error) { showNotification(result.error, 'error'); return; }

        if (result.html && commentsList) {
          commentsList.insertAdjacentHTML('beforeend', result.html);
        }
        input.value = '';

        var countEl = document.querySelector('.comments-count-' + postId);
        if (countEl && result.count !== undefined) {
          countEl.textContent = 'Ver los ' + result.count + ' comentarios';
        }
      })
      .catch(function (err) { console.error('Comment error:', err); });
  }

  // ============================================
  // toggleFollow(userId)
  // ============================================

  function toggleFollow(userId) {
    var btn = document.querySelector('.follow-btn[data-user-id="' + userId + '"]');
    if (!btn) return;

    apiPost(btn.dataset.url || API_BASE + '/follow.php', { user_id: userId })
      .then(function (result) {
        if (result.error) { showNotification(result.error, 'error'); return; }

        if (result.following) {
          btn.textContent = 'Siguiendo';
          btn.classList.remove('btn-primary');
          btn.classList.add('btn-secondary');
        } else {
          btn.textContent = 'Seguir';
          btn.classList.remove('btn-secondary');
          btn.classList.add('btn-primary');
        }

        // Update followers count on profile if visible
        var followersCount = document.querySelector('.followers-count');
        if (followersCount && result.followers_count !== undefined) {
          followersCount.textContent = result.followers_count;
        }
      })
      .catch(function (err) { console.error('Follow error:', err); });
  }

  // ============================================
  // toggleSave(postId)
  // ============================================

  function toggleSave(postId) {
    var btn = document.querySelector('.save-btn[data-post-id="' + postId + '"]');
    if (!btn) return;

    var icon = btn.querySelector('i');

    apiPost(btn.dataset.url || API_BASE + '/save.php', { post_id: postId })
      .then(function (result) {
        if (result.error) { showNotification(result.error, 'error'); return; }

        if (result.saved) {
          if (icon) { icon.classList.remove('far'); icon.classList.add('fas'); }
          btn.classList.add('saved');
          showNotification('Guardado', 'success');
        } else {
          if (icon) { icon.classList.remove('fas'); icon.classList.add('far'); }
          btn.classList.remove('saved');
        }
      })
      .catch(function (err) { console.error('Save error:', err); });
  }

  // ============================================
  // addToCart(productId)
  // ============================================

  function addToCart(productId) {
    apiPost(API_BASE + '/cart.php', { action: 'add', product_id: productId })
      .then(function (result) {
        if (result.error) { showNotification(result.error, 'error'); return; }

        showNotification(result.message || 'Agregado al carrito', 'success');

        // Update cart badge count
        var cartBadge = document.querySelector('.cart-badge');
        if (cartBadge && result.cart_count !== undefined) {
          cartBadge.textContent = result.cart_count;
          cartBadge.style.display = result.cart_count > 0 ? '' : 'none';
        }
      })
      .catch(function (err) { console.error('Cart error:', err); });
  }

  // ============================================
  // updateCartQty(productId, qty)
  // ============================================

  function updateCartQty(productId, qty) {
    qty = parseInt(qty, 10);
    if (qty < 1) { removeFromCart(productId); return; }

    apiPost(API_BASE + '/cart.php', { action: 'update', product_id: productId, quantity: qty })
      .then(function (result) {
        if (result.error) { showNotification(result.error, 'error'); return; }

        // Update displayed quantity
        var qtyEl = document.querySelector('.cart-qty-' + productId);
        if (qtyEl) qtyEl.textContent = qty;

        // Update item subtotal
        var priceEl = document.querySelector('.cart-price-' + productId);
        if (priceEl && result.item_total !== undefined) {
          priceEl.textContent = '$' + parseFloat(result.item_total).toFixed(2);
        }

        // Update cart total
        var totalEl = document.querySelector('.cart-total');
        if (totalEl && result.total !== undefined) {
          totalEl.textContent = '$' + parseFloat(result.total).toFixed(2);
        }

        // Update cart badge
        var cartBadge = document.querySelector('.cart-badge');
        if (cartBadge && result.cart_count !== undefined) {
          cartBadge.textContent = result.cart_count;
        }
      })
      .catch(function (err) { console.error('Cart update error:', err); });
  }

  // ============================================
  // removeFromCart(productId)
  // ============================================

  function removeFromCart(productId) {
    apiPost(API_BASE + '/cart.php', { action: 'remove', product_id: productId })
      .then(function (result) {
        if (result.error) { showNotification(result.error, 'error'); return; }

        // Remove the cart item element
        var cartItem = document.querySelector('.cart-item[data-product-id="' + productId + '"]');
        if (cartItem) {
          cartItem.style.transition = 'opacity 0.3s, transform 0.3s';
          cartItem.style.opacity = '0';
          cartItem.style.transform = 'translateX(20px)';
          setTimeout(function () { cartItem.remove(); }, 300);
        }

        // Update total
        var totalEl = document.querySelector('.cart-total');
        if (totalEl && result.total !== undefined) {
          totalEl.textContent = '$' + parseFloat(result.total).toFixed(2);
        }

        // Update badge
        var cartBadge = document.querySelector('.cart-badge');
        if (cartBadge && result.cart_count !== undefined) {
          cartBadge.textContent = result.cart_count;
          if (result.cart_count === 0) cartBadge.style.display = 'none';
        }

        // Show empty state if no items remain
        if (result.cart_count === 0) {
          var cartList = document.querySelector('.cart-items-list');
          if (cartList) {
            cartList.innerHTML = '<div class="empty-state"><div class="empty-icon"><i class="fas fa-shopping-cart"></i></div><h3>Tu carrito esta vacio</h3><p>Explora la tienda para encontrar productos para tu mascota.</p></div>';
          }
        }

        showNotification('Producto eliminado del carrito', 'info');
      })
      .catch(function (err) { console.error('Cart remove error:', err); });
  }

  // ============================================
  // sendMessage(convId)
  // ============================================

  function sendMessage(convId) {
    var inputArea = document.querySelector('.chat-input-area');
    if (!inputArea) return;

    var input = inputArea.querySelector('input[type="text"]') || inputArea.querySelector('input');
    var fileInput = inputArea.querySelector('input[type="file"]');
    var content = input ? input.value.trim() : '';

    if (!content && (!fileInput || !fileInput.files.length)) return;

    var data = { conversation_id: convId, content: content };

    // Handle file attachment
    var formData = new FormData();
    formData.append('conversation_id', convId);
    formData.append('content', content);
    if (fileInput && fileInput.files.length) {
      formData.append('attachment', fileInput.files[0]);
    }

    fetch(API_BASE + '/message.php', {
      method: 'POST',
      body: formData,
      credentials: 'same-origin'
    })
      .then(function (resp) { return resp.json(); })
      .then(function (result) {
        if (result.error) { showNotification(result.error, 'error'); return; }

        // Append sent message to chat
        var messagesArea = document.querySelector('.chat-messages');
        if (messagesArea && result.html) {
          messagesArea.insertAdjacentHTML('beforeend', result.html);
          messagesArea.scrollTop = messagesArea.scrollHeight;
        } else if (messagesArea) {
          var bubble = document.createElement('div');
          bubble.className = 'message-bubble sent';
          bubble.innerHTML = '<span>' + escapeHtml(content) + '</span><span class="msg-time">Ahora</span>';
          messagesArea.appendChild(bubble);
          messagesArea.scrollTop = messagesArea.scrollHeight;
        }

        if (input) input.value = '';
        if (fileInput) fileInput.value = '';
      })
      .catch(function (err) { console.error('Message error:', err); });
  }

  // ============================================
  // pollMessages(convId)
  // ============================================

  function pollMessages(convId) {
    // Stop any existing poll
    if (messagePollTimer) clearInterval(messagePollTimer);

    var lastId = 0;
    var messagesArea = document.querySelector('.chat-messages');
    if (!messagesArea) return;

    // Get last message ID
    var bubbles = messagesArea.querySelectorAll('.message-bubble[data-id]');
    if (bubbles.length) {
      lastId = parseInt(bubbles[bubbles.length - 1].dataset.id, 10) || 0;
    }

    messagePollTimer = setInterval(function () {
      apiGet(API_BASE + '/messages.php?conversation_id=' + convId + '&after=' + lastId)
        .then(function (result) {
          if (result.error || !result.messages || !result.messages.length) return;

          result.messages.forEach(function (msg) {
            if (msg.id > lastId) lastId = msg.id;

            if (msg.html) {
              messagesArea.insertAdjacentHTML('beforeend', msg.html);
            } else {
              var bubble = document.createElement('div');
              bubble.className = 'message-bubble ' + (msg.is_mine ? 'sent' : 'received');
              bubble.dataset.id = msg.id;
              bubble.innerHTML = '<span>' + escapeHtml(msg.content) + '</span><span class="msg-time">' + escapeHtml(msg.time || '') + '</span>';
              messagesArea.appendChild(bubble);
            }
          });

          // Auto-scroll to bottom if user is near bottom
          var atBottom = messagesArea.scrollHeight - messagesArea.scrollTop - messagesArea.clientHeight < 120;
          if (atBottom) {
            messagesArea.scrollTop = messagesArea.scrollHeight;
          }
        })
        .catch(function () { /* silently ignore poll errors */ });
    }, 5000);
  }

  // ============================================
  // uploadStory()
  // ============================================

  function uploadStory() {
    var fileInput = document.createElement('input');
    fileInput.type = 'file';
    fileInput.accept = 'image/*,video/*';
    fileInput.style.display = 'none';
    document.body.appendChild(fileInput);

    fileInput.addEventListener('change', function () {
      if (!fileInput.files.length) { fileInput.remove(); return; }

      var formData = new FormData();
      formData.append('story', fileInput.files[0]);

      showNotification('Subiendo historia...', 'info');

      fetch(API_BASE + '/story.php', {
        method: 'POST',
        body: formData,
        credentials: 'same-origin'
      })
        .then(function (resp) { return resp.json(); })
        .then(function (result) {
          if (result.error) { showNotification(result.error, 'error'); return; }
          showNotification('Historia publicada', 'success');
          if (result.redirect) {
            window.location.href = result.redirect;
          } else {
            window.location.reload();
          }
        })
        .catch(function (err) {
          console.error('Story upload error:', err);
          showNotification('Error al subir la historia', 'error');
        })
        .finally(function () { fileInput.remove(); });
    });

    fileInput.click();
  }

  // ============================================
  // viewStory(userId)
  // ============================================

  function viewStory(userId) {
    apiGet(API_BASE + '/stories.php?user_id=' + userId)
      .then(function (result) {
        if (result.error || !result.stories || !result.stories.length) return;

        // Build story viewer
        var overlay = document.createElement('div');
        overlay.className = 'stories-viewer';
        overlay.innerHTML =
          '<div class="story-container" data-stories=\'' + JSON.stringify(result.stories).replace(/'/g, '&#39;') + '\' data-start="0">' +
          '  <div class="progress-bar"></div>' +
          '  <div class="story-header">' +
          '    <img src="" alt="">' +
          '    <span class="name"></span>' +
          '    <span class="time"></span>' +
          '    <button class="story-close">&times;</button>' +
          '  </div>' +
          '  <img class="story-image" src="" alt="">' +
          '  <div class="story-nav prev"></div>' +
          '  <div class="story-nav next"></div>' +
          '  <div class="story-caption"></div>' +
          '</div>';

        document.body.appendChild(overlay);

        var sv = new StoryViewer(overlay.querySelector('.story-container'));
        overlay.querySelector('.story-nav.prev').addEventListener('click', function () { sv.prev(); });
        overlay.querySelector('.story-nav.next').addEventListener('click', function () { sv.next(); });
        overlay.querySelector('.story-close').addEventListener('click', function () { sv.close(); overlay.remove(); });
      })
      .catch(function (err) { console.error('Story view error:', err); });
  }

  // ============================================
  // toggleMobileMenu()
  // ============================================

  function toggleMobileMenu() {
    var hamburger = document.querySelector('.hamburger');
    var navMenu = document.querySelector('.navbar-nav');
    var navMenuLegacy = document.querySelector('.navbar-menu');

    if (hamburger) hamburger.classList.toggle('active');
    if (navMenu) navMenu.classList.toggle('open');
    if (navMenuLegacy) navMenuLegacy.classList.toggle('active');

    // Toggle body scroll
    document.body.style.overflow = (navMenu && navMenu.classList.contains('open')) ? 'hidden' : '';
  }

  // ============================================
  // searchUsers(query)
  // ============================================

  var searchDebounce = null;

  function searchUsers(query) {
    query = query.trim();
    var resultsContainer = document.querySelector('.search-results');
    if (!resultsContainer) return;

    if (query.length < 2) {
      resultsContainer.classList.remove('show');
      return;
    }

    clearTimeout(searchDebounce);
    searchDebounce = setTimeout(function () {
      apiGet(API_BASE + '/search.php?q=' + encodeURIComponent(query))
        .then(function (result) {
          if (result.error || !result.users || !result.users.length) {
            resultsContainer.innerHTML = '<div class="search-result-item"><span class="result-name">Sin resultados</span></div>';
            resultsContainer.classList.add('show');
            return;
          }

          resultsContainer.innerHTML = result.users.map(function (user) {
            return '<a href="' + (SITE_URL + '/profile/?id=' + user.id) + '" class="search-result-item">' +
              '<img class="avatar avatar-sm" src="' + escapeAttr(user.avatar || '/uploads/avatars/default.png') + '" alt="">' +
              '<div><div class="result-name">' + escapeHtml(user.username) + '</div>' +
              '<div class="result-sub">' + escapeHtml(user.name || '') + '</div></div></a>';
          }).join('');

          resultsContainer.classList.add('show');
        })
        .catch(function () { resultsContainer.classList.remove('show'); });
    }, 300);
  }

  // ============================================
  // rateProduct(productId, stars)
  // ============================================

  function rateProduct(productId, stars) {
    apiPost(API_BASE + '/rate.php', { product_id: productId, rating: stars })
      .then(function (result) {
        if (result.error) { showNotification(result.error, 'error'); return; }

        // Update star display
        var container = document.querySelector('.rating-stars[data-product-id="' + productId + '"]');
        if (container) {
          var starEls = container.querySelectorAll('.star');
          starEls.forEach(function (el, i) {
            if (i < stars) {
              el.classList.remove('star-empty');
              el.classList.add('fas', 'fa-star');
              el.classList.remove('far');
            } else {
              el.classList.add('star-empty');
              el.classList.remove('fas');
              el.classList.add('far', 'fa-star');
            }
          });
        }

        // Update average if returned
        var avgEl = document.querySelector('.rating-avg-' + productId);
        if (avgEl && result.average !== undefined) {
          avgEl.textContent = parseFloat(result.average).toFixed(1);
        }

        showNotification('Gracias por tu valoracion', 'success');
      })
      .catch(function (err) { console.error('Rating error:', err); });
  }

  // ============================================
  // showNotification(msg, type)
  // ============================================

  function showNotification(msg, type) {
    type = type || 'info';

    var toast = document.createElement('div');
    toast.className = 'flash-message ' + type;
    toast.textContent = msg;
    document.body.appendChild(toast);

    // Auto-remove after animation ends
    setTimeout(function () {
      if (toast.parentNode) toast.remove();
    }, 3200);
  }

  // ============================================
  // confirmDelete(url)
  // ============================================

  function confirmDelete(url) {
    // Create confirmation modal
    var overlay = document.createElement('div');
    overlay.className = 'modal-overlay show';
    overlay.innerHTML =
      '<div class="modal">' +
      '  <div class="modal-header">' +
      '    <h2>Confirmar eliminacion</h2>' +
      '    <button class="modal-close" data-action="cancel">&times;</button>' +
      '  </div>' +
      '  <div class="modal-body">' +
      '    <p>Estas seguro de que deseas eliminar esto? Esta accion no se puede deshacer.</p>' +
      '  </div>' +
      '  <div class="modal-footer">' +
      '    <button class="btn btn-outline" data-action="cancel">Cancelar</button>' +
      '    <button class="btn btn-danger" data-action="confirm">Eliminar</button>' +
      '  </div>' +
      '</div>';

    document.body.appendChild(overlay);

    overlay.addEventListener('click', function (e) {
      var action = e.target.dataset.action;
      if (action === 'cancel' || e.target === overlay) {
        overlay.remove();
      } else if (action === 'confirm') {
        window.location.href = url;
      }
    });
  }

  // ============================================
  // previewImage(input)
  // ============================================

  function previewImage(input) {
    var previewEl = document.querySelector(input.dataset.preview || '.image-preview');
    if (!previewEl) return;

    var file = input.files && input.files[0];
    if (!file || !file.type.startsWith('image/')) {
      previewEl.style.display = 'none';
      return;
    }

    var reader = new FileReader();
    reader.onload = function (ev) {
      previewEl.src = ev.target.result;
      previewEl.style.display = 'block';
    };
    reader.readAsDataURL(file);
  }

  // ============================================
  // Story Viewer Class
  // ============================================

  function StoryViewer(container) {
    this.container = container;
    this.stories = JSON.parse(container.dataset.stories || '[]');
    this.current = parseInt(container.dataset.start || 0, 10);
    this.timer = null;
    this.duration = 5000;

    this.render();
    this.start();
  }

  StoryViewer.prototype.render = function () {
    var story = this.stories[this.current];
    if (!story) { this.close(); return; }

    var self = this;
    var progressHtml = this.stories.map(function (s, i) {
      var cls = i < self.current ? 'done' : (i === self.current ? 'active' : '');
      return '<div class="segment ' + cls + '"><div class="fill"></div></div>';
    }).join('');

    this.container.querySelector('.progress-bar').innerHTML = progressHtml;
    this.container.querySelector('.story-image').src = story.image;

    var nameEl = this.container.querySelector('.story-header .name');
    if (nameEl) nameEl.textContent = story.username;

    var timeEl = this.container.querySelector('.story-header .time');
    if (timeEl) timeEl.textContent = story.time;

    var headerImg = this.container.querySelector('.story-header img');
    if (headerImg) headerImg.src = story.avatar;

    var caption = this.container.querySelector('.story-caption');
    if (caption) {
      if (story.caption) {
        caption.textContent = story.caption;
        caption.style.display = 'block';
      } else {
        caption.style.display = 'none';
      }
    }
  };

  StoryViewer.prototype.start = function () {
    var self = this;
    clearTimeout(this.timer);

    var segment = this.container.querySelector('.segment.active .fill');
    if (segment) {
      segment.style.transition = 'none';
      segment.style.width = '0%';
      requestAnimationFrame(function () {
        segment.style.transition = 'width ' + self.duration + 'ms linear';
        segment.style.width = '100%';
      });
    }

    this.timer = setTimeout(function () { self.next(); }, this.duration);
  };

  StoryViewer.prototype.next = function () {
    if (this.current < this.stories.length - 1) {
      this.current++;
      this.render();
      this.start();
    } else {
      this.close();
    }
  };

  StoryViewer.prototype.prev = function () {
    if (this.current > 0) {
      this.current--;
      this.render();
      this.start();
    }
  };

  StoryViewer.prototype.close = function () {
    clearTimeout(this.timer);
    var parent = this.container.closest('.stories-viewer') || this.container.closest('.story-viewer-overlay');
    if (parent) parent.remove();
    else this.container.remove();
  };

  // ============================================
  // Utility Helpers
  // ============================================

  function escapeHtml(str) {
    var div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
  }

  function escapeAttr(str) {
    return String(str).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/'/g, '&#39;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
  }

  // ============================================
  // EVENT DELEGATION
  // ============================================

  document.addEventListener('click', function (e) {
    // --- Like button ---
    var likeBtn = e.target.closest('.like-btn');
    if (likeBtn) {
      e.preventDefault();
      var postId = likeBtn.dataset.postId;
      if (postId) toggleLike(postId);
      return;
    }

    // --- Save button ---
    var saveBtn = e.target.closest('.save-btn');
    if (saveBtn) {
      e.preventDefault();
      var savePostId = saveBtn.dataset.postId;
      if (savePostId) toggleSave(savePostId);
      return;
    }

    // --- Follow button ---
    var followBtn = e.target.closest('.follow-btn');
    if (followBtn) {
      e.preventDefault();
      var userId = followBtn.dataset.userId;
      if (userId) toggleFollow(userId);
      return;
    }

    // --- Add to cart ---
    var cartBtn = e.target.closest('.add-to-cart-btn');
    if (cartBtn) {
      e.preventDefault();
      var productId = cartBtn.dataset.productId;
      if (productId) addToCart(productId);
      return;
    }

    // --- Cart quantity buttons ---
    var qtyPlus = e.target.closest('.cart-qty-plus');
    if (qtyPlus) {
      e.preventDefault();
      var pid = qtyPlus.dataset.productId;
      var qtyEl = document.querySelector('.cart-qty-' + pid);
      if (pid && qtyEl) updateCartQty(pid, parseInt(qtyEl.textContent, 10) + 1);
      return;
    }

    var qtyMinus = e.target.closest('.cart-qty-minus');
    if (qtyMinus) {
      e.preventDefault();
      var pidM = qtyMinus.dataset.productId;
      var qtyElM = document.querySelector('.cart-qty-' + pidM);
      if (pidM && qtyElM) updateCartQty(pidM, parseInt(qtyElM.textContent, 10) - 1);
      return;
    }

    // --- Remove from cart ---
    var removeBtn = e.target.closest('.remove-from-cart');
    if (removeBtn) {
      e.preventDefault();
      var removePid = removeBtn.dataset.productId;
      if (removePid) removeFromCart(removePid);
      return;
    }

    // --- Share / copy link ---
    var shareBtn = e.target.closest('.share-btn');
    if (shareBtn) {
      e.preventDefault();
      var shareUrl = shareBtn.dataset.url || window.location.href;
      navigator.clipboard.writeText(shareUrl).then(function () {
        showNotification('Enlace copiado', 'success');
      });
      return;
    }

    // --- Delete post ---
    var deleteBtn = e.target.closest('.delete-post-btn');
    if (deleteBtn) {
      e.preventDefault();
      confirmDelete(deleteBtn.dataset.url);
      return;
    }

    // --- Send message ---
    var sendBtn = e.target.closest('.send-btn');
    if (sendBtn) {
      e.preventDefault();
      var convId = sendBtn.dataset.conversationId || document.querySelector('.chat-area')?.dataset.conversationId;
      if (convId) sendMessage(convId);
      return;
    }

    // --- Story items ---
    var storyItem = e.target.closest('.story-item:not(.add-story)');
    if (storyItem) {
      var storyUserId = storyItem.dataset.userId;
      if (storyUserId) {
        e.preventDefault();
        viewStory(storyUserId);
      }
      return;
    }

    // --- Add story ---
    var addStory = e.target.closest('.story-item.add-story, .story-add-btn');
    if (addStory) {
      e.preventDefault();
      uploadStory();
      return;
    }

    // --- Hamburger menu ---
    var hamburger = e.target.closest('.hamburger, .navbar-toggle');
    if (hamburger) {
      e.preventDefault();
      toggleMobileMenu();
      return;
    }

    // --- Dropdown toggle ---
    var dropdownToggle = e.target.closest('.dropdown-toggle');
    if (dropdownToggle) {
      e.preventDefault();
      var menu = dropdownToggle.nextElementSibling;
      if (menu && menu.classList.contains('dropdown-menu')) {
        // Close other menus first
        document.querySelectorAll('.dropdown-menu.show').forEach(function (m) {
          if (m !== menu) m.classList.remove('show');
        });
        menu.classList.toggle('show');
      }
      return;
    }

    // --- Modal close ---
    var modalOverlay = e.target.closest('.modal-overlay');
    if (modalOverlay && e.target === modalOverlay) {
      modalOverlay.classList.remove('show');
      setTimeout(function () { modalOverlay.remove(); }, 300);
      return;
    }

    var modalCloseBtn = e.target.closest('.modal-close');
    if (modalCloseBtn) {
      var overlay = modalCloseBtn.closest('.modal-overlay');
      if (overlay) {
        overlay.classList.remove('show');
        setTimeout(function () { overlay.remove(); }, 300);
      }
      return;
    }

    // --- Lightbox (post images) ---
    var postImage = e.target.closest('.post-image, .card-image');
    if (postImage && postImage.tagName === 'IMG') {
      e.preventDefault();
      openLightbox(postImage.src);
      return;
    }

    // --- Lightbox close ---
    var lightboxOverlay = e.target.closest('.lightbox-overlay');
    if (lightboxOverlay) {
      lightboxOverlay.classList.remove('show');
      setTimeout(function () { lightboxOverlay.remove(); }, 300);
      return;
    }

    // --- Product star rating ---
    var starEl = e.target.closest('.rating-stars .star');
    if (starEl) {
      e.preventDefault();
      var ratingContainer = starEl.closest('.rating-stars');
      var ratingProductId = ratingContainer?.dataset.productId;
      var starValue = parseInt(starEl.dataset.value, 10);
      if (ratingProductId && starValue) rateProduct(ratingProductId, starValue);
      return;
    }

    // --- Close dropdowns when clicking outside ---
    if (!e.target.closest('.dropdown')) {
      document.querySelectorAll('.dropdown-menu.show').forEach(function (m) {
        m.classList.remove('show');
      });
    }

    // --- Close search results when clicking outside ---
    if (!e.target.closest('.search-bar')) {
      document.querySelectorAll('.search-results.show').forEach(function (r) {
        r.classList.remove('show');
      });
    }
  });

  // --- Comment form submission ---
  document.addEventListener('submit', function (e) {
    var form = e.target.closest('.comment-form');
    if (form) {
      e.preventDefault();
      var postId = form.dataset.postId;
      if (postId) addComment(postId);
      return;
    }

    // Chat input form submit (if wrapped in form)
    var chatForm = e.target.closest('.chat-input-form');
    if (chatForm) {
      e.preventDefault();
      var convId = chatForm.dataset.conversationId;
      if (convId) sendMessage(convId);
    }
  });

  // --- Keyboard: send message on Enter ---
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey) {
      var chatInput = e.target.closest('.chat-input-area input');
      if (chatInput) {
        e.preventDefault();
        var convId = chatInput.closest('.chat-input-area')?.dataset.conversationId
          || document.querySelector('.chat-area')?.dataset.conversationId;
        if (convId) sendMessage(convId);
        return;
      }

      // Comment input enter
      var commentInput = e.target.closest('.comment-form input, .comment-input-area input');
      if (commentInput) {
        e.preventDefault();
        var form = commentInput.closest('.comment-form, .comment-input-area');
        var postId = form?.dataset.postId;
        if (postId) addComment(postId);
      }
    }
  });

  // --- Image preview on file input change ---
  document.addEventListener('change', function (e) {
    if (e.target.matches('input[type="file"].image-input')) {
      previewImage(e.target);
    }
  });

  // --- Live search ---
  document.addEventListener('input', function (e) {
    var searchInput = e.target.closest('.search-bar input');
    if (searchInput) {
      searchUsers(searchInput.value);
    }

    // Comment submit button activation
    var commentField = e.target.closest('.comment-form input, .comment-input-area input');
    if (commentField) {
      var submitBtn = commentField.closest('.comment-form, .comment-input-area')?.querySelector('.comment-submit-btn');
      if (submitBtn) {
        submitBtn.classList.toggle('active', commentField.value.trim().length > 0);
      }
    }
  });

  // ============================================
  // Image Lightbox
  // ============================================

  function openLightbox(src) {
    var overlay = document.createElement('div');
    overlay.className = 'lightbox-overlay show';
    overlay.innerHTML = '<button class="lightbox-close">&times;</button><img src="' + escapeAttr(src) + '" alt="">';
    document.body.appendChild(overlay);

    // Close on escape
    var closeOnEsc = function (e) {
      if (e.key === 'Escape') {
        overlay.remove();
        document.removeEventListener('keydown', closeOnEsc);
      }
    };
    document.addEventListener('keydown', closeOnEsc);
  }

  // ============================================
  // Auto-close flash messages after 3s
  // ============================================

  function autoCloseFlash() {
    document.querySelectorAll('.flash, .flash-message').forEach(function (el) {
      // Skip if it already has CSS animation handling
      if (el.classList.contains('flash-message')) return;

      setTimeout(function () {
        el.style.transition = 'opacity 0.3s, transform 0.3s';
        el.style.opacity = '0';
        el.style.transform = 'translateY(-10px)';
        setTimeout(function () { el.remove(); }, 300);
      }, 3000);
    });

    // Flash close buttons
    document.querySelectorAll('.flash-close').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var flash = btn.closest('.flash');
        if (flash) flash.remove();
      });
    });
  }

  // ============================================
  // Infinite Scroll for Feed
  // ============================================

  function initInfiniteScroll() {
    var feed = document.querySelector('.feed-container, .main-content .post-card')?.parentElement;
    if (!feed) return;

    window.addEventListener('scroll', function () {
      if (feedLoading || feedEnd) return;

      var scrollPos = window.innerHeight + window.scrollY;
      var threshold = document.documentElement.scrollHeight - 600;

      if (scrollPos >= threshold) {
        feedLoading = true;
        feedPage++;

        // Show loading spinner
        var spinner = document.createElement('div');
        spinner.className = 'loading-spinner';
        spinner.id = 'feed-loader';
        feed.appendChild(spinner);

        apiGet(API_BASE + '/feed.php?page=' + feedPage)
          .then(function (result) {
            var loader = document.getElementById('feed-loader');
            if (loader) loader.remove();

            if (result.error || !result.html || result.html.trim() === '') {
              feedEnd = true;
              return;
            }

            feed.insertAdjacentHTML('beforeend', result.html);

            if (result.has_more === false) {
              feedEnd = true;
            }

            feedLoading = false;
          })
          .catch(function () {
            var loader = document.getElementById('feed-loader');
            if (loader) loader.remove();
            feedLoading = false;
          });
      }
    });
  }

  // ============================================
  // Navbar scroll effect (shadow on scroll)
  // ============================================

  function initNavbarScroll() {
    var navbar = document.querySelector('.navbar');
    if (!navbar) return;

    var onScroll = function () {
      if (window.scrollY > 10) {
        navbar.classList.add('scrolled');
      } else {
        navbar.classList.remove('scrolled');
      }
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll(); // Initial check
  }

  // ============================================
  // Mobile Bottom Navigation Bar
  // ============================================

  function initBottomNav() {
    var bottomNav = document.querySelector('.bottom-nav');
    if (!bottomNav) return;

    // Highlight current page
    var currentPath = window.location.pathname;
    bottomNav.querySelectorAll('a').forEach(function (link) {
      var href = link.getAttribute('href');
      if (href && currentPath.indexOf(href) !== -1 && href !== '/') {
        link.classList.add('active');
      } else if (href === '/' && currentPath === '/') {
        link.classList.add('active');
      }
    });
  }

  // ============================================
  // INITIALIZE ON DOM READY
  // ============================================

  document.addEventListener('DOMContentLoaded', function () {
    // Auto-close flash messages
    autoCloseFlash();

    // Navbar scroll effect
    initNavbarScroll();

    // Infinite scroll
    initInfiniteScroll();

    // Bottom nav
    initBottomNav();

    // Story viewer if present in DOM
    var existingViewer = document.querySelector('.stories-viewer');
    if (existingViewer) {
      var sv = new StoryViewer(existingViewer.querySelector('.story-container'));
      existingViewer.querySelector('.story-nav.prev')?.addEventListener('click', function () { sv.prev(); });
      existingViewer.querySelector('.story-nav.next')?.addEventListener('click', function () { sv.next(); });
      existingViewer.querySelector('.story-close')?.addEventListener('click', function () { sv.close(); });
    }

    // Start message polling if on chat page
    var chatArea = document.querySelector('.chat-area[data-conversation-id]');
    if (chatArea) {
      pollMessages(chatArea.dataset.conversationId);

      // Scroll to bottom of messages
      var msgArea = document.querySelector('.chat-messages');
      if (msgArea) msgArea.scrollTop = msgArea.scrollHeight;
    }

    // Product gallery thumbnail click
    document.querySelectorAll('.product-gallery .thumbnails img').forEach(function (thumb) {
      thumb.addEventListener('click', function () {
        var mainImg = thumb.closest('.product-gallery')?.querySelector('.main-image');
        if (mainImg) {
          mainImg.src = thumb.src.replace('-thumb', '').replace('-small', '');
          thumb.closest('.thumbnails').querySelectorAll('img').forEach(function (t) { t.classList.remove('active'); });
          thumb.classList.add('active');
        }
      });
    });
  });

  // ============================================
  // Expose public API
  // ============================================

  window.SocialPets = {
    toggleLike: toggleLike,
    addComment: addComment,
    toggleFollow: toggleFollow,
    toggleSave: toggleSave,
    addToCart: addToCart,
    updateCartQty: updateCartQty,
    removeFromCart: removeFromCart,
    sendMessage: sendMessage,
    pollMessages: pollMessages,
    uploadStory: uploadStory,
    viewStory: viewStory,
    toggleMobileMenu: toggleMobileMenu,
    searchUsers: searchUsers,
    rateProduct: rateProduct,
    showNotification: showNotification,
    confirmDelete: confirmDelete,
    previewImage: previewImage
  };

})();
