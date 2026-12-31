/* CodyChat Stage 2: lightweight navigation state & swipe-to-reply; all requests stay on native handlers. */
(function () {
  'use strict';

  document.addEventListener('click', function (event) {
    var item = event.target.closest('#my_menu .modern-bottom-item:not([disabled])');
    if (!item) return;
    document.querySelectorAll('#my_menu .modern-bottom-item').forEach(function (button) {
      button.classList.remove('is-active');
      button.removeAttribute('aria-current');
    });
    item.classList.add('is-active');
    item.setAttribute('aria-current', 'page');
  }, true);

  /* Swipe-to-Reply (الرد بالسحب) for public and private chat messages.
     Uses passive touch listeners so vertical scrolling is never blocked,
     and hooks directly into CodyChat's native initQuote / initPrivateQuote handlers. */
  (function initSwipeToReply() {
    var THRESHOLD = 55;
    var MAX_DRAG = 86;
    var DRAG_RESISTANCE = 0.72;
    var LOCK_DISTANCE = 8;
    var IGNORE_SELECTOR = 'a, button, input, textarea, select, .logs_menu, .avtrig, .privopt, .cqbox, .hunt_quote, .targ_quote';

    var activeCard = null;
    var activeType = '';
    var hintEl = null;
    var startX = 0;
    var startY = 0;
    var curDx = 0;
    var decided = false;
    var readyVibrated = false;

    function getTouchPoint(e) {
      return e.touches && e.touches.length ? e.touches[0] : null;
    }

    function canQuotePublic(card) {
      if (!card || card.classList.contains('sys_log')) return false;
      var avatar = card.querySelector('.chat_avatar');
      if (avatar && parseInt(avatar.getAttribute('data-bot') || '0', 10) > 0) return false;
      if (typeof boomAllow === 'function' && typeof uQuote !== 'undefined') {
        try { return !!boomAllow(uQuote); } catch (_) { return false; }
      }
      return true;
    }

    function canQuotePrivate() {
      if (typeof boomAllow === 'function' && typeof upQuote !== 'undefined') {
        try { return !!boomAllow(upQuote); } catch (_) { return false; }
      }
      return true;
    }

    function triggerNativeQuote(card, type) {
      if (type === 'public') {
        var logId = card.getAttribute('data') || (card.id || '').replace(/^log/, '');
        if (!logId) return;
        if (typeof initQuote === 'function') {
          initQuote(logId);
        } else if (typeof quoteLog === 'function') {
          quoteLog(card);
        }
      } else if (type === 'private') {
        var privId = card.getAttribute('data-id') || (card.id || '').replace(/^priv/, '');
        if (!privId) return;
        if (typeof initPrivateQuote === 'function') {
          initPrivateQuote(privId);
        } else if (typeof quotePrivateLog === 'function') {
          quotePrivateLog(card);
        }
      }
    }

    function onTouchStart(e) {
      var p = getTouchPoint(e);
      if (!p) return;
      var target = e.target;
      if (!target || typeof target.closest !== 'function') return;
      if (target.closest(IGNORE_SELECTOR)) return;

      var pubCard = target.closest('#show_chat .ch_logs');
      if (pubCard && canQuotePublic(pubCard)) {
        activeCard = pubCard;
        activeType = 'public';
      } else {
        var privCard = target.closest('#private_center .privlog');
        if (privCard && canQuotePrivate()) {
          activeCard = privCard;
          activeType = 'private';
        } else {
          return;
        }
      }

      startX = p.clientX;
      startY = p.clientY;
      curDx = 0;
      decided = false;
      readyVibrated = false;
      activeCard.classList.remove('is-snap-back');
    }

    function onTouchMove(e) {
      if (!activeCard) return;
      var p = getTouchPoint(e);
      if (!p) return;

      var rawDx = p.clientX - startX;
      var rawDy = p.clientY - startY;

      if (!decided) {
        if (Math.abs(rawDx) < LOCK_DISTANCE && Math.abs(rawDy) < LOCK_DISTANCE) return;
        decided = true;
        if (rawDx <= 0 || Math.abs(rawDx) <= Math.abs(rawDy) * 1.15) {
          activeCard = null;
          activeType = '';
          return;
        }
        activeCard.classList.add('is-swiping');
        hintEl = document.createElement('span');
        hintEl.className = 'swipe-reply-hint';
        hintEl.setAttribute('aria-hidden', 'true');
        hintEl.innerHTML = '<i class="fa fa-reply"></i>';
        activeCard.appendChild(hintEl);
      }

      curDx = rawDx <= 0 ? 0 : Math.min(MAX_DRAG, rawDx * DRAG_RESISTANCE);
      activeCard.style.transform = 'translateX(' + curDx + 'px)';

      if (hintEl) {
        var progress = Math.min(1, curDx / THRESHOLD);
        hintEl.style.opacity = String(progress);
        hintEl.style.transform = 'translateY(-50%) scale(' + (0.65 + progress * 0.35) + ')';
        var isReady = curDx >= THRESHOLD;
        hintEl.classList.toggle('is-ready', isReady);
        if (isReady && !readyVibrated) {
          readyVibrated = true;
          if (navigator.vibrate) {
            try { navigator.vibrate(14); } catch (_) {}
          }
        }
      }
    }

    function onTouchEnd() {
      if (!activeCard) return;
      var card = activeCard;
      var type = activeType;
      var localHint = hintEl;
      var triggered = decided && curDx >= THRESHOLD;

      card.classList.remove('is-swiping');
      card.classList.add('is-snap-back');
      card.style.transform = 'translateX(0)';

      window.setTimeout(function () {
        card.classList.remove('is-snap-back');
        if (card.style.transform === 'translateX(0px)' || card.style.transform === 'translateX(0)') {
          card.style.transform = '';
        }
        if (localHint && localHint.parentNode) {
          localHint.parentNode.removeChild(localHint);
        }
      }, 230);

      if (triggered) {
        triggerNativeQuote(card, type);
      }

      activeCard = null;
      activeType = '';
      hintEl = null;
      curDx = 0;
      decided = false;
    }

    document.addEventListener('touchstart', onTouchStart, { passive: true });
    document.addEventListener('touchmove', onTouchMove, { passive: true });
    document.addEventListener('touchend', onTouchEnd, { passive: true });
    document.addEventListener('touchcancel', onTouchEnd, { passive: true });
  })();
})();
