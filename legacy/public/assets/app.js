(function () {
  'use strict';
  var base = document.body.dataset.base || '';

  // Lien magique : validation automatique.
  var auto = document.querySelector('form[data-autosubmit]');
  if (auto) auto.submit();

  // Confirmation avant une action sensible.
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (!window.confirm(form.dataset.confirm)) ev.preventDefault();
    });
  });

  // Menus « Plus » : un seul ouvert à la fois, fermé par un clic ailleurs ou Échap.
  var closeMenus = function (except) {
    document.querySelectorAll('details.menu[open]').forEach(function (menu) {
      if (menu !== except) menu.removeAttribute('open');
    });
  };
  document.addEventListener('click', function (ev) { closeMenus(ev.target.closest('details.menu')); });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') closeMenus(null); });

  // Copie d'un lien.
  document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var done = function () { btn.textContent = 'Copié'; };
      if (navigator.clipboard) {
        navigator.clipboard.writeText(btn.dataset.copy).then(done, function () {});
      } else {
        var input = btn.parentNode.querySelector('input');
        input.select();
        document.execCommand('copy');
        done();
      }
    });
  });

  // Accueil : filtre par famille.
  var chips = document.querySelectorAll('[data-filter]');
  chips.forEach(function (chip) {
    chip.addEventListener('click', function () {
      chips.forEach(function (c) { c.classList.toggle('is-on', c === chip); });
      var fam = chip.dataset.filter;
      document.querySelectorAll('.person').forEach(function (card) {
        var fams = (card.dataset.fam || '').split(' ');
        card.hidden = fam !== '' && fams.indexOf(fam) === -1 && !card.classList.contains('is-me');
      });
    });
  });

  // Liste : une image de shop qui ne charge plus est remplacée par un petit cadeau.
  document.querySelectorAll('.item-img').forEach(function (img) {
    var drop = function () {
      if (img.parentNode) img.parentNode.classList.add('is-broken');
      img.remove();
    };
    if (img.complete && img.naturalWidth === 0) drop(); else img.addEventListener('error', drop);
  });

  // Fenêtres (cadeau commun) : ouverture, bouton Annuler, clic à côté pour fermer.
  document.querySelectorAll('[data-dialog]').forEach(function (btn) {
    var dialog = document.getElementById(btn.dataset.dialog);
    if (!dialog || !dialog.showModal) return;
    btn.addEventListener('click', function () {
      dialog.showModal();
      var field = dialog.querySelector('input[name=amount]');
      if (field) field.focus();
    });
    dialog.addEventListener('click', function (ev) { if (ev.target === dialog) dialog.close(); });
    dialog.querySelectorAll('[data-close]').forEach(function (c) {
      c.addEventListener('click', function () { dialog.close(); });
    });
  });

  // « Qui offre quoi » : bascule entre la vue par liste et la vue par personne.
  var viewChips = document.querySelectorAll('[data-view]');
  viewChips.forEach(function (chip) {
    chip.addEventListener('click', function () {
      viewChips.forEach(function (c) { c.classList.toggle('is-on', c === chip); });
      document.querySelectorAll('[data-view-panel]').forEach(function (panel) {
        panel.hidden = panel.dataset.viewPanel !== chip.dataset.view;
      });
    });
  });

  // Liste : filtre « encore libres ».
  var itemChips = document.querySelectorAll('[data-items]');
  itemChips.forEach(function (chip) {
    chip.addEventListener('click', function () {
      itemChips.forEach(function (c) { c.classList.toggle('is-on', c === chip); });
      document.querySelectorAll('.item[data-status]').forEach(function (item) {
        item.hidden = chip.dataset.items === 'free' && !/^(free|group_open)$/.test(item.dataset.status);
      });
    });
  });

  // Liste : descriptions longues repliées sur 3 lignes, avec « Lire la suite ».
  document.querySelectorAll('[data-clamp]').forEach(function (desc) {
    desc.classList.add('is-clamped');
    if (desc.scrollHeight <= desc.clientHeight + 2) { desc.classList.remove('is-clamped'); return; }
    var more = document.createElement('button');
    more.type = 'button';
    more.className = 'link more';
    more.textContent = 'Lire la suite';
    more.addEventListener('click', function () {
      var open = desc.classList.toggle('is-clamped');
      more.textContent = open ? 'Lire la suite' : 'Réduire';
    });
    desc.after(more);
  });

  // Tirage des stars (gestion) : sélection par famille et compteur.
  var pick = document.querySelectorAll('.star-pick input[type=checkbox]');
  if (pick.length) {
    var count = document.querySelector('[data-star-count]');
    var submit = document.querySelector('[data-star-submit]');
    var refresh = function () {
      var n = Array.prototype.filter.call(pick, function (c) { return c.checked; }).length;
      count.textContent = n;
      submit.disabled = n < 3;
    };
    pick.forEach(function (c) { c.addEventListener('change', refresh); });
    document.querySelectorAll('[data-select-family]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var fam = btn.dataset.selectFamily;
        pick.forEach(function (c) {
          if (fam === 'none') c.checked = false;
          else if ((' ' + c.dataset.fams + ' ').indexOf(' ' + fam + ' ') !== -1) c.checked = true;
        });
        refresh();
      });
    });
    refresh();
  }

  // Tirage des stars : ouverture du paquet.
  var stage = document.querySelector('[data-star-stage]');
  if (stage) {
    var gift = stage.querySelector('[data-star-open]');
    var reveal = function () {
      if (gift.classList.contains('is-open') || gift.classList.contains('is-shaking')) return;
      var token = document.querySelector('input[name=_csrf]');
      var wait = calm ? 0 : 600;
      gift.classList.add('is-shaking');
      setTimeout(function () {
        gift.classList.remove('is-shaking');
        gift.classList.add('is-open');
        setTimeout(function () {
          stage.classList.remove('is-instant');
          stage.classList.add('is-revealed');
          confetti();
          if (token) {
            var body = new URLSearchParams();
            body.append('_csrf', token.value);
            fetch(base + '/star/vu', { method: 'POST', body: body, credentials: 'same-origin' }).catch(function () {});
          }
        }, calm ? 0 : 750);
      }, wait);
    };
    gift.addEventListener('click', reveal);
    var replay = stage.querySelector('[data-star-replay]');
    if (replay) replay.addEventListener('click', function () {
      stage.classList.remove('is-revealed', 'is-instant');
      gift.classList.remove('is-open');
    });
  }

  // Gestion : champs selon adulte / enfant.
  var isChild = document.getElementById('is-child');
  if (isChild) {
    var sync = function () {
      document.querySelectorAll('[data-adult]').forEach(function (el) { el.hidden = isChild.checked; });
      document.querySelectorAll('[data-child]').forEach(function (el) { el.hidden = !isChild.checked; });
    };
    isChild.addEventListener('change', sync);
    sync();
  }

  // ------------------------------------------------------------ Jeu des lutins
  var calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var rand = function (min, max) { return min + Math.random() * (max - min); };

  function drop(className, count, setup) {
    if (calm) return;
    for (var i = 0; i < count; i++) {
      var el = document.createElement('span');
      el.className = 'fx ' + className;
      el.style.left = rand(0, 100) + 'vw';
      el.style.animationDelay = rand(0, 1.2) + 's';
      setup(el);
      document.body.appendChild(el);
      el.addEventListener('animationend', function (ev) { ev.target.remove(); });
    }
  }
  function confetti() {
    var colors = ['#b5443b', '#2f6b52', '#b98f3e', '#e2c98c', '#7fae96'];
    drop('fx-confetti', 46, function (el) {
      el.style.background = colors[Math.floor(rand(0, colors.length))];
      el.style.animationDuration = rand(1.8, 3.2) + 's';
      el.style.setProperty('--dx', rand(-120, 120) + 'px');
      el.style.setProperty('--rot', rand(-720, 720) + 'deg');
    });
  }
  function snow() {
    drop('fx-snow', 60, function (el) {
      el.textContent = '❄';
      el.style.fontSize = rand(12, 28) + 'px';
      el.style.animationDuration = rand(5, 10) + 's';
      el.style.animationDelay = rand(0, 5) + 's';
      el.style.setProperty('--dx', rand(-80, 80) + 'px');
    });
  }
  function fox() {
    if (calm) return;
    var el = document.createElement('span');
    el.className = 'fx fx-fox';
    el.textContent = '🦊';
    document.body.appendChild(el);
    el.addEventListener('animationend', function () { el.remove(); });
  }

  var toasts = document.querySelector('.toasts');
  function dismissLater(toast) {
    setTimeout(function () {
      toast.classList.add('is-out');
      setTimeout(function () { toast.remove(); }, 500);
    }, 7000);
  }
  function showToast(badge) {
    var toast = document.createElement('a');
    toast.className = 'toast';
    toast.href = base + '/succes';
    var icon = document.createElement('span');
    icon.className = 'toast-icon';
    icon.textContent = badge.icon;
    var text = document.createElement('span');
    var small = document.createElement('small');
    small.textContent = 'Secret déniché · +' + badge.points + ' points';
    var strong = document.createElement('strong');
    strong.textContent = badge.name;
    text.appendChild(small);
    text.appendChild(strong);
    toast.appendChild(icon);
    toast.appendChild(text);
    toasts.appendChild(toast);
    dismissLater(toast);
  }
  if (toasts) {
    var fresh = toasts.querySelectorAll('.toast');
    fresh.forEach(dismissLater);
    if (fresh.length || document.querySelector('.flash-party')) confetti();
  }

  // Secrets : le serveur ne récompense que la première découverte.
  function secret(code) {
    var token = document.querySelector('input[name=_csrf]');
    if (!token || !toasts) return;
    var body = new URLSearchParams();
    body.append('_csrf', token.value);
    body.append('code', code);
    fetch(base + '/succes/secret', { method: 'POST', body: body, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (badge) { if (badge.name) { showToast(badge); confetti(); } })
      .catch(function () {});
  }
  var starClicks = 0;
  document.querySelectorAll('.foot .star').forEach(function (star) {
    star.addEventListener('click', function () {
      if (++starClicks % 3 === 0) { snow(); secret('flocon'); }
    });
  });
  var typed = '';
  document.addEventListener('keydown', function (ev) {
    if (ev.key.length !== 1 || /^(INPUT|TEXTAREA|SELECT)$/.test(ev.target.tagName)) return;
    typed = (typed + ev.key.toLowerCase()).slice(-6);
    if (typed === 'renard') { fox(); secret('renard'); }
  });

  // Calendrier : réduit la photo dans le navigateur avant l'envoi (plus léger, et sans données de localisation).
  document.querySelectorAll('input[type=file][data-resize]').forEach(function (input) {
    input.addEventListener('change', function () {
      var file = input.files[0];
      if (!file || file.type === 'image/gif' || !window.createImageBitmap || !window.DataTransfer) return;
      createImageBitmap(file, { imageOrientation: 'from-image' }).then(function (bitmap) {
        var scale = Math.min(1, 1600 / Math.max(bitmap.width, bitmap.height));
        var canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        canvas.toBlob(function (blob) {
          if (!blob) return;
          var transfer = new DataTransfer();
          transfer.items.add(new File([blob], 'photo.jpg', { type: 'image/jpeg' }));
          input.files = transfer.files;
        }, 'image/jpeg', 0.85);
      }).catch(function () {});
    });
  });

  // Envie : remplissage automatique depuis le lien du shop.
  var btn = document.getElementById('preview-btn');
  if (btn) {
    var field = function (id) { return document.getElementById(id); };
    var msg = field('preview-msg');
    var img = field('preview-img');
    var imageMsg = field('image-msg');
    var showImage = function () {
      var src = field('f-image').value.trim();
      img.hidden = !/^https?:\/\//i.test(src);
      if (!img.hidden) img.src = src;
      if (!imageMsg) return;
      if (src === '') imageMsg.textContent = '';
      else if (/^(data|blob):/i.test(src)) imageMsg.textContent = "Ce lien vient de la copie de l'image elle-même et ne fonctionnera pas : utilise « Copier l'adresse de l'image ».";
      else if (img.hidden) imageMsg.textContent = 'Le lien doit commencer par https://';
      else imageMsg.textContent = 'Chargement de la photo…';
    };
    field('f-image').addEventListener('input', showImage);
    img.addEventListener('load', function () { if (imageMsg && !img.hidden) imageMsg.textContent = 'Photo trouvée ✓'; });
    img.addEventListener('error', function () {
      img.hidden = true;
      if (imageMsg && field('f-image').value.trim()) imageMsg.textContent = "Ce lien ne mène pas à une photo. Vérifie que tu as copié l'adresse de l'image, pas celle de la page.";
    });

    btn.addEventListener('click', function () {
      var link = field('f-url').value.trim();
      if (!link) { msg.textContent = "Colle d'abord le lien de l'article."; return; }
      // Amazon bloque la lecture automatique : inutile d'essayer, on l'explique tout de suite.
      if (/^(https?:\/\/)?([a-z0-9-]+\.)*(amazon\.[a-z.]+|amzn\.[a-z]+|a\.co)(\/|$)/i.test(link)) {
        msg.textContent = "Amazon bloque le remplissage automatique : remplis le nom et le prix à la main. Pour la photo, regarde « Comment trouver le lien d'une photo ? » plus bas.";
        return;
      }
      btn.disabled = true;
      msg.textContent = 'Recherche des informations…';
      fetch(base + '/api/apercu?url=' + encodeURIComponent(link), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          var filled = 0;
          // On ne remplace jamais ce qui a déjà été saisi.
          [['f-title', d.title], ['f-description', d.description], ['f-shop', d.shop], ['f-image', d.image],
           ['f-price', d.price != null ? String(d.price).replace('.', ',') : '']].forEach(function (pair) {
            var el = field(pair[0]);
            if (pair[1] && !el.value.trim()) { el.value = pair[1]; filled++; }
          });
          showImage();
          msg.textContent = filled
            ? 'Champs remplis — vérifie surtout le prix.'
            : "Ce site ne donne pas d'informations exploitables : remplis les champs à la main.";
        })
        .catch(function () { msg.textContent = 'Impossible de lire ce lien : remplis les champs à la main.'; })
        .finally(function () { btn.disabled = false; });
    });
  }
})();
