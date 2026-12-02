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
        item.hidden = chip.dataset.items === 'free' && !/^(free|partly|group_open)$/.test(item.dataset.status);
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
      fetch(base + '/apercu?url=' + encodeURIComponent(link), { credentials: 'same-origin' })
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
