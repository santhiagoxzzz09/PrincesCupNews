/* PRINCES CUP NEWS — main.js */
document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll('.portal-search').forEach(form => {
    const input = form.querySelector('input[type="search"]');
    const clear = form.querySelector('.search-clear');
    if (!input || !clear) return;
    form.classList.add('search-enhanced');
    const refresh = () => { clear.hidden = input.value.length === 0; };
    input.addEventListener('input', refresh);
    input.addEventListener('search', refresh);
    window.addEventListener('pageshow', refresh);
    clear.addEventListener('click', () => {
      input.value = '';
      input.dispatchEvent(new Event('input', { bubbles: true }));
      input.focus();
    });
    refresh();
  });
  const csrfSource = document.querySelector("[data-csrf]");
  if (csrfSource)
    document
      .querySelectorAll('form[method="post"],form[method="POST"]')
      .forEach((form) => {
        if (!form.querySelector('input[name="csrf_token"]')) {
          const input = document.createElement("input");
          input.type = "hidden";
          input.name = "csrf_token";
          input.value = csrfSource.dataset.csrf;
          form.prepend(input);
        }
      });

  /* SCROLL TO TOP */
  const scrollBtn = document.createElement("button");
  scrollBtn.className = "scroll-top";
  scrollBtn.innerHTML = '<i class="bi bi-arrow-up"></i>';
  scrollBtn.title = "Voltar ao topo";
  scrollBtn.setAttribute("aria-label", "Voltar ao topo");
  document.body.appendChild(scrollBtn);
  window.addEventListener(
    "scroll",
    () => {
      scrollBtn.classList.toggle("visible", window.scrollY > 400);
    },
    { passive: true },
  );
  scrollBtn.addEventListener("click", () =>
    window.scrollTo({
      top: 0,
      behavior: window.matchMedia("(prefers-reduced-motion: reduce)").matches
        ? "auto"
        : "smooth",
    }),
  );

  /* ADMIN SIDEBAR TOGGLE */
  const sidebarToggle = document.getElementById("sidebarToggle");
  const adminSidebar = document.querySelector(".admin-sidebar");
  let overlay = document.getElementById("sidebarOverlay");
  if (!overlay) {
    overlay = document.createElement("div");
    overlay.id = "sidebarOverlay";
    document.body.appendChild(overlay);
  }
  const styleOv = document.createElement("style");
  styleOv.textContent =
    "#sidebarOverlay{position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:199;display:none}#sidebarOverlay.show{display:block}";
  document.head.appendChild(styleOv);
  if (sidebarToggle && adminSidebar) {
    sidebarToggle.addEventListener("click", () => {
      adminSidebar.classList.toggle("open");
      overlay.classList.toggle("show");
    });
  }
  overlay.addEventListener("click", () => {
    adminSidebar?.classList.remove("open");
    overlay.classList.remove("show");
  });

  /* PREVIEW DE IMAGEM */
  document
    .querySelectorAll('input[type="file"][accept*="image"]')
    .forEach((input) => {
      const previewId = input.dataset.preview;
      if (!previewId) return;
      const preview = document.getElementById(previewId);
      if (!preview) return;
      input.addEventListener("change", () => {
        const file = input.files[0];
        if (file && file.type.startsWith("image/")) {
          const reader = new FileReader();
          reader.onload = (e) => {
            preview.src = e.target.result;
            preview.style.display = "block";
          };
          reader.readAsDataURL(file);
        }
      });
    });

  /* CONTADORES ANIMADOS */
  const counterObs = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          const el = entry.target;
          const target = parseInt(el.dataset.target ?? el.textContent, 10);
          if (isNaN(target)) return;
          if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
            el.textContent = target;
            counterObs.unobserve(el);
            return;
          }
          let current = 0;
          const step = Math.max(1, Math.ceil(target / 40));
          const timer = setInterval(() => {
            current = Math.min(current + step, target);
            el.textContent = current;
            if (current >= target) clearInterval(timer);
          }, 30);
          counterObs.unobserve(el);
        }
      });
    },
    { threshold: 0.5 },
  );
  document
    .querySelectorAll("[data-counter]")
    .forEach((el) => counterObs.observe(el));

  /* TOOLTIPS */
  document
    .querySelectorAll('[data-bs-toggle="tooltip"]')
    .forEach((el) => new bootstrap.Tooltip(el, { trigger: "hover" }));

  /* CONFIRM ACTIONS */
  const confirmDialog = document.createElement("dialog");
  confirmDialog.className = "pc-confirm-dialog";
  confirmDialog.setAttribute("aria-labelledby", "pcConfirmTitle");
  confirmDialog.setAttribute("aria-describedby", "pcConfirmMessage");
  confirmDialog.innerHTML = `
    <section class="pc-confirm-panel">
      <span class="pc-confirm-icon" aria-hidden="true"><i class="bi bi-exclamation-circle"></i></span>
      <h2 id="pcConfirmTitle">Confirmar ação</h2>
      <p id="pcConfirmMessage"></p>
      <div class="pc-confirm-actions">
        <button type="button" class="pc-confirm-cancel">Cancelar</button>
        <button type="button" class="pc-confirm-accept">Confirmar</button>
      </div>
    </section>`;
  document.body.appendChild(confirmDialog);

  const confirmMessage = confirmDialog.querySelector("#pcConfirmMessage");
  const confirmTitle = confirmDialog.querySelector("#pcConfirmTitle");
  const confirmIcon = confirmDialog.querySelector(".pc-confirm-icon i");
  const cancelConfirmation = confirmDialog.querySelector(".pc-confirm-cancel");
  const acceptConfirmation = confirmDialog.querySelector(".pc-confirm-accept");
  let pendingConfirmation = null;

  cancelConfirmation.addEventListener("click", () => confirmDialog.close());
  confirmDialog.addEventListener("click", (event) => {
    if (event.target === confirmDialog) confirmDialog.close();
  });
  confirmDialog.addEventListener("close", () => {
    pendingConfirmation = null;
  });
  acceptConfirmation.addEventListener("click", () => {
    const trigger = pendingConfirmation;
    if (!trigger) return;
    pendingConfirmation = null;
    confirmDialog.close();

    if (trigger.matches("a[href]")) {
      if (trigger.target === "_blank") {
        window.open(trigger.href, "_blank", "noopener");
      } else {
        window.location.assign(trigger.href);
      }
      return;
    }

    if (trigger.form) {
      if (typeof trigger.form.requestSubmit === "function") {
        trigger.form.requestSubmit(trigger);
      } else {
        trigger.form.submit();
      }
    }
  });

  document.addEventListener("click", (event) => {
    if (!(event.target instanceof Element)) return;
    const trigger = event.target.closest("[data-confirm]");
    if (!trigger) return;
    event.preventDefault();
    if (confirmDialog.open) return;

    const message = trigger.dataset.confirm || "Confirmar?";
    const isLogout = /sair/i.test(message);
    const isDestructive = /excluir|remover|apagar|deletar/i.test(message);
    confirmMessage.textContent = message;
    confirmTitle.textContent = isLogout
      ? "Confirmar saída"
      : isDestructive
        ? "Confirmar exclusão"
        : "Confirmar ação";
    confirmIcon.className = isLogout
      ? "bi bi-box-arrow-right"
      : isDestructive
        ? "bi bi-trash3"
        : "bi bi-exclamation-circle";
    acceptConfirmation.textContent = isLogout
      ? "Sair"
      : /excluir/i.test(message)
        ? "Excluir"
        : /remover/i.test(message)
          ? "Remover"
          : "Confirmar";
    acceptConfirmation.classList.toggle(
      "is-danger",
      isLogout || isDestructive,
    );
    pendingConfirmation = trigger;
    confirmDialog.showModal();
    cancelConfirmation.focus();
  });

  /* AUTO-SLUG */
  const tituloInput = document.getElementById("titulo");
  const slugInput = document.getElementById("slug");
  if (tituloInput && slugInput && !slugInput.dataset.manual) {
    tituloInput.addEventListener("input", () => {
      slugInput.value = gerarSlug(tituloInput.value);
    });
    slugInput.addEventListener("input", () => {
      slugInput.dataset.manual = "1";
    });
  }

  function gerarSlug(str) {
    const mapa = {
      á: "a",
      à: "a",
      â: "a",
      ã: "a",
      é: "e",
      è: "e",
      ê: "e",
      í: "i",
      î: "i",
      ó: "o",
      ò: "o",
      ô: "o",
      õ: "o",
      ú: "u",
      ù: "u",
      û: "u",
      ç: "c",
      ñ: "n",
    };
    return str
      .toLowerCase()
      .replace(/[áàâãéèêíîóòôõúùûçñ]/g, (c) => mapa[c] || c)
      .replace(/[^a-z0-9\s-]/g, "")
      .replace(/[\s-]+/g, "-")
      .replace(/^-|-$/g, "");
  }

  /* READING PROGRESS */
  const progressBar = document.getElementById("readingProgress");
  if (progressBar) {
    window.addEventListener(
      "scroll",
      () => {
        const doc = document.documentElement;
        const pct =
          (doc.scrollTop / (doc.scrollHeight - doc.clientHeight)) * 100;
        progressBar.style.width = pct + "%";
      },
      { passive: true },
    );
  }

  /* TOAST */
  window.showToast = function (message, type = "success") {
    let container = document.getElementById("toastContainer");
    if (!container) {
      container = document.createElement("div");
      container.id = "toastContainer";
      container.style.cssText =
        "position:fixed;bottom:20px;left:50%;transform:translateX(-50%);z-index:9999;";
      document.body.appendChild(container);
    }
    const toast = document.createElement("div");
    toast.className = `alert alert-${type} shadow-lg py-2 px-4 mb-2`;
    toast.style.cssText =
      "min-width:280px;text-align:center;font-weight:600;animation:fadeInUp .3s ease";
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(() => {
      toast.style.animation = "fadeOut .3s ease";
      setTimeout(() => toast.remove(), 300);
    }, 3000);
  };
  const toastStyle = document.createElement("style");
  toastStyle.textContent =
    "@keyframes fadeInUp{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}@keyframes fadeOut{from{opacity:1}to{opacity:0}}";
  document.head.appendChild(toastStyle);
});

// O menu de conta usa details/summary e continua acessível sem JavaScript.
document.addEventListener('click', (event) => {
  document.querySelectorAll('.account-menu[open]').forEach((menu) => {
    if (!menu.contains(event.target)) menu.removeAttribute('open');
  });
});
document.addEventListener('keydown', (event) => {
  if (event.key !== 'Escape') return;
  document.querySelectorAll('.account-menu[open]').forEach((menu) => {
    menu.removeAttribute('open');
    menu.querySelector('summary').focus();
  });
});
