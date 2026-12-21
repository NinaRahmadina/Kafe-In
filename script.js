(() => {
  "use strict";
  const content = document.getElementById("page-content");
  const hero = document.querySelector(".hero");
  const homeSearchWrap = document.getElementById("homeSearchWrap");
  let homeMenuRows = [];
  const CART_KEY = "kafein_cart_v1";
  const readCart = () => {
    try {
      return JSON.parse(localStorage.getItem(CART_KEY) || "{}");
    } catch (_) {
      return {};
    }
  };
  const saveCart = (cart) => {
    localStorage.setItem(CART_KEY, JSON.stringify(cart));
    updateCartCount();
  };
  function updateCartCount() {
    const cart = readCart();
    const count = Object.values(cart).reduce((a, b) => a + Number(b || 0), 0);
    document
      .querySelectorAll("[data-cart-count]")
      .forEach((el) => (el.textContent = count));
    const bar = document.getElementById("cartActionBar");
    const countEl = document.getElementById("cartActionCount");
    const totalEl = document.getElementById("cartActionTotal");
    if (bar) {
      bar.hidden =
        count === 0 || document.body.classList.contains("subpage-open");
      if (countEl) countEl.textContent = `${count} item dipilih`;
      if (totalEl) {
        const total = homeMenuRows.reduce(
          (sum, item) =>
            sum + Number(cart[item.id] || 0) * Number(item.price || 0),
          0,
        );
        totalEl.textContent = "Rp" + total.toLocaleString("id-ID");
      }
    }
  }
  function addToCart(id) {
    const cart = readCart();
    cart[id] = Math.min(99, (Number(cart[id]) || 0) + 1);
    saveCart(cart);
    showToast("Menu ditambahkan ke keranjang");
  }
  const toast = document.getElementById("toast");
  const navLinks = [...document.querySelectorAll("[data-page]")];
  let toastTimer;
  const api = (url, options = {}) =>
    fetch(url, {
      ...options,
      headers: {
        "Content-Type": "application/json",
        ...(options.headers || {}),
      },
    }).then(async (response) => {
      let data;
      try {
        data = await response.json();
      } catch (_) {
        throw new Error("Server tidak mengirim respons JSON. Periksa api.php.");
      }
      if (!response.ok || data.ok === false)
        throw new Error(data.message || "Permintaan gagal.");
      return data;
    });
  function safeText(value) {
    return String(value ?? "").replace(
      /[&<>"']/g,
      (c) =>
        ({
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#39;",
        })[c],
    );
  }
  function showToast(message) {
    if (!toast) return;
    toast.textContent = message;
    toast.classList.add("show");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove("show"), 2800);
  }
  function setActive(page) {
    navLinks.forEach((a) => {
      const yes = a.dataset.page === page;
      a.classList.toggle("active", yes);
      if (yes) a.setAttribute("aria-current", "page");
      else a.removeAttribute("aria-current");
    });
  }
  function bindPageLinks() {
    document.querySelectorAll("[data-page]").forEach((a) => {
      if (a.dataset.bound === "1") return;
      a.dataset.bound = "1";
      a.addEventListener("click", (e) => {
        e.preventDefault();
        loadPage(a.dataset.page);
        window.scrollTo({ top: 0, behavior: "smooth" });
      });
    });
    const orderBtn = document.getElementById("orderNowButton");
    if (orderBtn && orderBtn.dataset.bound !== "1") {
      orderBtn.dataset.bound = "1";
      orderBtn.addEventListener("click", () => loadPage("keranjang"));
    }
  }
  async function loadPage(page, updateHash = true) {
    if (
      ![
        "beranda",
        "ulasan",
        "pesanan",
        "keranjang",
        "detail-pesanan",
        "pembayaran",
      ].includes(page)
    )
      page = "beranda";
    setActive(page);
    document.body.classList.toggle("subpage-open", page !== "beranda");
    updateCartCount();
    if (hero) hero.hidden = page !== "beranda";
    if (homeSearchWrap) homeSearchWrap.hidden = page !== "beranda";
    if (updateHash && location.hash !== `#${page}`)
      history.pushState({ page }, "", `#${page}`);
    if (page === "beranda") {
      content.innerHTML = `
        <section class="home-catalog" aria-label="Katalog menu">
          <div class="home-banner" role="img" aria-label="Kopi Kafe-in"></div>
          <div class="home-categories" id="homeCategories" aria-label="Kategori menu"></div>
          <div class="home-products" id="homeProducts" aria-live="polite"><div class="loading">Memuat menu...</div></div>
        </section>`;
      bindPageLinks();
      loadHomeMenu();
      const search = document.getElementById("homeMenuSearch");
      if (search && search.dataset.bound !== "1") {
        search.dataset.bound = "1";
        search.addEventListener("input", () => renderHomeMenu(search.value));
      }
      return;
    }
    if (page === "keranjang") {
  await renderCartPage();
  return;
}
    if (page === "detail-pesanan") {
      await renderOrderDetails();
      return;
    }
    if (page === "pembayaran") {
      await renderPaymentPage();
      return;
    }
    content.innerHTML =
      '<div class="loading" role="status">Memuat halaman...</div>';
    try {
      const res = await fetch(`pages/${page}.html`, {
        headers: { "X-Requested-With": "fetch" },
      });
      if (!res.ok) throw new Error("Halaman tidak ditemukan.");
      content.innerHTML = await res.text();
      if (page === "ulasan") initReviews();
      if (page === "pesanan") {
        initOrderLookup();
      }
      bindPageLinks();
    } catch (err) {
      content.innerHTML = `<div class="empty error-state">${safeText(err.message)} Jalankan website melalui localhost/Live Server.</div>`;
    }
  }

  function getCategoryIcon(category) {
    const name = String(category).toLowerCase().trim();

    const icons = {
      semua: "fa-solid fa-layer-group",
      kopi: "fa-solid fa-mug-hot",
      "non-kopi": "fa-solid fa-glass-water",
      makanan: "fa-solid fa-utensils",
      camilan: "fa-solid fa-cookie-bite",
      dessert: "fa-solid fa-cake-candles",
      pastry: "fa-solid fa-bread-slice",
    };

    return `<i class="${icons[name] || "fa-solid fa-utensils"}"></i>`;
  }

  async function loadHomeMenu() {
    const target = document.getElementById("homeProducts");
    const cats = document.getElementById("homeCategories");
    if (!target || !cats) return;
    try {
      const result = await api("api.php?action=menu");
      homeMenuRows = result.data || [];
      const categories = [
        "Semua",
        ...new Set(homeMenuRows.map((x) => x.category).filter(Boolean)),
      ];
      cats.innerHTML = categories
        .map(
          (c, i) =>
            `<button class="home-category ${i === 0 ? "active" : ""}" type="button" data-category="${safeText(c)}">
              <span class="category-symbol">${getCategoryIcon(c)}</span>
              <small>${safeText(c)}</small>
            </button>`,
        )
        .join("");
      cats.querySelectorAll("button").forEach((btn) =>
        btn.addEventListener("click", () => {
          cats
            .querySelectorAll("button")
            .forEach((x) => x.classList.toggle("active", x === btn));
          renderHomeMenu(
            document.getElementById("homeMenuSearch")?.value || "",
            btn.dataset.category,
          );
        }),
      );
      renderHomeMenu("");
    } catch (err) {
      target.innerHTML = `<div class="empty">Menu belum dapat dimuat. ${safeText(err.message)}</div>`;
    }
  }
  function renderHomeMenu(query = "", category = "Semua") {
    const target = document.getElementById("homeProducts");
    if (!target) return;
    const q = String(query).toLowerCase().trim();
    const rows = homeMenuRows.filter(
      (item) =>
        (category === "Semua" || item.category === category) &&
        `${item.name || ""} ${item.description || ""} ${item.category || ""}`
          .toLowerCase()
          .includes(q),
    );
    if (!rows.length) {
      target.innerHTML = '<div class="empty">Menu tidak ditemukan.</div>';
      return;
    }
    target.innerHTML = rows
      .map((item) => {
        const image = item.image
          ? `<img src="${safeText(item.image)}" alt="${safeText(item.name)}" loading="lazy">`
          : `<span>☕</span>`;
        return `<article class="home-product"><div class="home-product-image">${image}</div><div class="home-product-info"><small>${safeText(item.category || "Kafe-in")}</small><strong>${safeText(item.name)}</strong><span>Rp${Number(item.price || 0).toLocaleString("id-ID")}</span></div><button class="home-product-add" type="button" data-order-menu="${Number(item.id)}" aria-label="Tambah ${safeText(item.name)} ke keranjang">+</button></article>`;
      })
      .join("");
    target
      .querySelectorAll("[data-order-menu]")
      .forEach((btn) =>
        btn.addEventListener("click", () => addToCart(btn.dataset.orderMenu)),
      );
    updateCartCount();
  }

  async function getMenuData() {
    if (homeMenuRows.length) return homeMenuRows;
    const result = await api("api.php?action=menu");
    homeMenuRows = result.data || [];
    return homeMenuRows;
  }
  const rupiah = (n) => "Rp" + Number(n || 0).toLocaleString("id-ID");
  function cartLines(items) {
    const cart = readCart();
    return Object.entries(cart)
      .map(([id, qty]) => {
        const item = items.find((m) => Number(m.id) === Number(id));
        return item ? { ...item, qty: Number(qty) } : null;
      })
      .filter(Boolean);
  }
  
async function renderCartPage() {
  setActive("beranda");

  content.innerHTML =
    '<div class="loading">Memuat keranjang...</div>';

  try {
    const items = await getMenuData();

    const draw = () => {
      const lines = cartLines(items);

      if (!lines.length) {
        content.innerHTML = `
          <div class="empty">
            Keranjang masih kosong.
          </div>
          <button class="btn primary" id="backMenu">
            Pilih Menu
          </button>
        `;

        document.getElementById("backMenu").onclick =
          () => loadPage("beranda");

        return;
      }

      const total = lines.reduce(
        (sum, x) => sum + Number(x.price) * x.qty,
        0
      );

      content.innerHTML = `
        <div class="section-title">
          <div>
            <div class="kicker">PESANANMU</div>
            <h2>Keranjang <em>belanja.</em></h2>
          </div>
          <p>Periksa menu sebelum melanjutkan pesanan.</p>
        </div>

        <section class="form-card">
          <h3>Menu yang dipilih</h3>

          <div class="cart-list">
            ${lines.map(x => `
              <article class="cart-item">
                <div class="cart-art">
                  ${x.image
                    ? `<img src="${safeText(x.image)}"
                       alt="${safeText(x.name)}">`
                    : "☕"}
                </div>

                <div>
                  <h4>${safeText(x.name)}</h4>
                  <span class="price">
                    ${rupiah(x.price)}
                  </span>

                  <div class="qty">
                    <button data-minus="${x.id}">−</button>
                    <span>${x.qty}</span>
                    <button data-plus="${x.id}">+</button>
                  </div>
                </div>

                <button class="remove"
                  data-remove="${x.id}">×</button>
              </article>
            `).join("")}
          </div>

          <div class="sumrow total">
            <span>Total sementara</span>
            <strong>${rupiah(total)}</strong>
          </div>

          <button class="btn primary block"
            id="continueOrder">
            Lanjutkan Pesanan →
          </button>
        </section>
      `;

      const box = content.querySelector(".cart-list");

      box.querySelectorAll("[data-plus]").forEach(b => {
        b.onclick = () => {
          const c = readCart();
          const id = b.dataset.plus;
          c[id] = Math.min(99, (Number(c[id]) || 0) + 1);
          saveCart(c);
          draw();
        };
      });

      box.querySelectorAll("[data-minus]").forEach(b => {
        b.onclick = () => {
          const c = readCart();
          const id = b.dataset.minus;
          c[id]--;
          if (c[id] <= 0) delete c[id];
          saveCart(c);
          draw();
        };
      });

      box.querySelectorAll("[data-remove]").forEach(b => {
        b.onclick = () => {
          const c = readCart();
          delete c[b.dataset.remove];
          saveCart(c);
          draw();
        };
      });

      document.getElementById("continueOrder").onclick =
        () => loadPage("detail-pesanan");
    };

    draw();

  } catch (err) {
    content.innerHTML =
      `<div class="empty">${safeText(err.message)}</div>`;
  }
}

  async function renderOrderDetails() {
    setActive("beranda");
    content.innerHTML =
      '<div class="loading">Menyiapkan detail pesanan...</div>';
    try {
      const items = await getMenuData(),
        lines = cartLines(items);
      if (!lines.length) {
        content.innerHTML =
          '<div class="empty">Keranjang masih kosong. Pilih menu terlebih dahulu.</div><button class="btn primary" id="backToMenu">Kembali memilih menu</button>';
        document.getElementById("backToMenu").onclick = () =>
          loadPage("beranda");
        return;
      }
      content.innerHTML = `<div class="section-title"><div><div class="kicker">LANGKAH 1 DARI 2</div><h2>Detail <em>pesananmu.</em></h2></div><p>Periksa menu yang dipilih dan lengkapi informasi pelanggan.</p></div><div class="checkout-grid"><section class="form-card"><h3>Ringkasan menu</h3><div id="detailCartLines" class="cart-list"></div><p class="muted">Kamu masih bisa mengubah jumlah atau menghapus menu di sini.</p></section><form id="customerDetailForm" class="form-card"><h3>Informasi pelanggan</h3><label for="customerName">Nama lengkap</label><input id="customerName" required minlength="2" maxlength="120" placeholder="Nama penerima pesanan"><label for="customerPhone">Nomor telepon</label><input id="customerPhone" type="tel" required minlength="9" maxlength="16" placeholder="08xxxxxxxxxx"><label for="customerNote">Catatan pesanan (opsional)</label><textarea id="customerNote" rows="3" maxlength="500" placeholder="Contoh: gula sedikit, tanpa es"></textarea><div class="sumrow total"><span>Total sementara</span><strong id="detailSubtotal">Rp0</strong></div><button class="btn primary block" type="submit">Lanjut ke Pembayaran →</button><p id="detailError" class="form-message" role="status"></p></form></div>`;
      const draw = () => {
        const current = cartLines(items);
        const box = document.getElementById("detailCartLines");
        box.innerHTML = current
          .map(
            (x) =>
              `<article class="cart-item"><div class="cart-art">${x.image ? `<img src="${safeText(x.image)}" alt="${safeText(x.name)}" loading="lazy">` : "☕"}</div><div><h4>${safeText(x.name)}</h4><span class="price">${rupiah(x.price)}</span><div class="qty"><button type="button" data-minus="${x.id}">−</button><span>${x.qty}</span><button type="button" data-plus="${x.id}">+</button></div></div><button class="remove" type="button" data-remove="${x.id}" aria-label="Hapus">×</button></article>`,
          )
          .join("");
        const subtotal = current.reduce(
          (a, x) => a + Number(x.price) * x.qty,
          0,
        );
        document.getElementById("detailSubtotal").textContent =
          rupiah(subtotal);
        updateCartCount();
        box.querySelectorAll("[data-plus]").forEach(
          (b) =>
            (b.onclick = () => {
              const c = readCart(),
                id = b.dataset.plus;
              c[id] = Math.min(99, (c[id] || 0) + 1);
              saveCart(c);
              draw();
            }),
        );
        box.querySelectorAll("[data-minus]").forEach(
          (b) =>
            (b.onclick = () => {
              const c = readCart(),
                id = b.dataset.minus;
              c[id]--;
              if (c[id] <= 0) delete c[id];
              saveCart(c);
              draw();
            }),
        );
        box.querySelectorAll("[data-remove]").forEach(
          (b) =>
            (b.onclick = () => {
              const c = readCart();
              delete c[b.dataset.remove];
              saveCart(c);
              draw();
            }),
        );
      };
      draw();
      document
        .getElementById("customerDetailForm")
        .addEventListener("submit", (e) => {
          e.preventDefault();
          const name = document.getElementById("customerName").value.trim(),
            phone = document.getElementById("customerPhone").value.trim(),
            note = document.getElementById("customerNote").value.trim(),
            error = document.getElementById("detailError");
          if (name.length < 2) {
            error.textContent = "Nama minimal 2 karakter.";
            return;
          }
          if (!/^[0-9+\-\s]{9,16}$/.test(phone)) {
            error.textContent = "Nomor telepon harus 9–16 karakter.";
            return;
          }
          if (!cartLines(items).length) {
            error.textContent = "Keranjang kosong.";
            return;
          }
          sessionStorage.setItem(
            "kafein_customer",
            JSON.stringify({ name, phone, note }),
          );
          loadPage("pembayaran");
        });
    } catch (err) {
      content.innerHTML = `<div class="empty">Tidak dapat memuat detail pesanan: ${safeText(err.message)}</div>`;
    }
  }
  async function renderPaymentPage() {
    setActive("beranda");
    content.innerHTML = '<div class="loading">Menyiapkan pembayaran...</div>';
    try {
      const items = await getMenuData(),
        lines = cartLines(items),
        customer = JSON.parse(
          sessionStorage.getItem("kafein_customer") || "null",
        );
      if (!customer || !lines.length) {
        content.innerHTML =
          '<div class="empty">Detail pelanggan atau keranjang tidak ditemukan. Silakan ulangi pemesanan.</div><button class="btn primary" id="backDetails">Kembali</button>';
        document.getElementById("backDetails").onclick = () =>
          loadPage("detail-pesanan");
        return;
      }
      const subtotal = lines.reduce((a, x) => a + Number(x.price) * x.qty, 0),
        tax = Math.round(subtotal * 0.1),
        total = subtotal + tax;
      content.innerHTML = `<div class="section-title"><div><div class="kicker">LANGKAH 2 DARI 2</div><h2>Pilih <em>pembayaran.</em></h2></div><p>Periksa kembali rincian dan pilih metode pembayaran.</p></div><div class="checkout-grid"><section class="form-card"><h3>Rincian pesanan</h3><p><strong>${safeText(customer.name)}</strong><br><span class="muted">${safeText(customer.phone)}</span></p><p class="muted">${safeText(customer.note || "Tanpa catatan")}</p>${lines.map((x) => `<div class="sumrow"><span>${safeText(x.name)} × ${x.qty}</span><strong>${rupiah(x.price * x.qty)}</strong></div>`).join("")}<div class="sumrow"><span>Subtotal</span><strong>${rupiah(subtotal)}</strong></div><div class="sumrow"><span>Pajak 10%</span><strong>${rupiah(tax)}</strong></div><div class="sumrow total"><span>Total pembayaran</span><strong>${rupiah(total)}</strong></div><button class="plain-link" type="button" id="editDetails">← Ubah detail pesanan</button></section><form id="paymentForm" class="form-card"><h3>Metode pembayaran</h3><label class="payment"><input type="radio" name="payment" value="COD" checked><span class="radio"></span><span><strong>COD</strong><small>Bayar saat pesanan diterima</small></span></label><label class="payment"><input type="radio" name="payment" value="Transfer Bank"><span class="radio"></span><span><strong>Transfer Bank</strong><small>Instruksi transfer diberikan admin</small></span></label><label class="payment"><input type="radio" name="payment" value="E-Wallet / QRIS"><span class="radio"></span><span><strong>E-Wallet / QRIS</strong><small>Instruksi pembayaran diberikan admin</small></span></label><p id="paymentHint" class="muted">Pembayaran dilakukan saat pesanan diterima.</p><button class="btn primary block" type="submit">Konfirmasi Pesanan · ${rupiah(total)}</button><p id="paymentError" class="form-message" role="status"></p></form></div>`;
      document.getElementById("editDetails").onclick = () =>
        loadPage("detail-pesanan");
      const radios = [...document.querySelectorAll('input[name="payment"]')];
      radios.forEach(
        (r) =>
          (r.onchange = () => {
            document.getElementById("paymentHint").textContent =
              r.value === "COD"
                ? "Pembayaran dilakukan saat pesanan diterima."
                : r.value === "Transfer Bank"
                  ? "Silakan ikuti instruksi transfer dari admin."
                  : "Instruksi QRIS/e-wallet akan diberikan admin.";
          }),
      );
      document
        .getElementById("paymentForm")
        .addEventListener("submit", async (e) => {
          e.preventDefault();
          const button = e.currentTarget.querySelector('button[type="submit"]'),
            error = document.getElementById("paymentError"),
            method = document.querySelector(
              'input[name="payment"]:checked',
            ).value;
          button.disabled = true;
          button.textContent = "Memproses pesanan...";
          try {
            const result = await api("api.php?action=create_order", {
              method: "POST",
              body: JSON.stringify({
                ...customer,
                payment: method,
                items: cartLines(items).map((x) => ({
                  id: Number(x.id),
                  qty: x.qty,
                })),
              }),
            });
            try {
              const prev = JSON.parse(
                localStorage.getItem("kafein_reviewable") || "{}",
              );
              localStorage.setItem(
                "kafein_reviewable",
                JSON.stringify({
                  name: customer.name,
                  items: [
                    ...(prev.items || []),
                    ...cartLines(items).map((x) => ({
                      code: result.order.code,
                      id: Number(x.id),
                      name: x.name,
                    })),
                  ],
                }),
              );
            } catch (_) {}
            localStorage.removeItem(CART_KEY);
            sessionStorage.removeItem("kafein_customer");
            updateCartCount();
            content.innerHTML = `<div class="form-card order-success"><div class="success-icon">✓</div><div class="kicker">PESANAN BERHASIL</div><h2>Terima kasih, ${safeText(customer.name)}!</h2><p>Pesananmu sudah tercatat.</p><div class="sumrow"><span>Kode pesanan</span><strong>${safeText(result.order.code)}</strong></div><div class="sumrow"><span>Total pembayaran</span><strong>${rupiah(result.order.total)}</strong></div><div class="sumrow"><span>Metode pembayaran</span><strong>${safeText(method)}</strong></div><p class="muted">${method === "COD" ? "Siapkan pembayaran saat pesanan diterima." : "Silakan hubungi admin untuk instruksi pembayaran dan konfirmasi."}</p><button class="btn primary block" id="goOrderStatus">Lihat Status Pesanan</button></div>`;
            document.getElementById("goOrderStatus").onclick = () =>
              loadPage("pesanan");
            showToast("Pesanan berhasil dibuat");
          } catch (err) {
            error.textContent = "Pesanan gagal dikirim: " + err.message;
            button.disabled = false;
            button.textContent = `Konfirmasi Pesanan · ${rupiah(total)}`;
          }
        });
    } catch (err) {
      content.innerHTML = `<div class="empty">Tidak dapat memuat pembayaran: ${safeText(err.message)}</div>`;
    }
  }

  async function initReviews() {
    const form = document.getElementById("reviewForm"),
      grid = document.getElementById("reviewGrid"),
      msg = document.getElementById("reviewMessage");
    if (!form || !grid) return;
    const render = (rows) => {
      const samples = [
        {
          name: "Rani A.",
          rating: 5,
          text: "Tempat yang nyaman untuk menikmati kopi dan mengerjakan tugas.",
        },
        {
          name: "Dimas P.",
          rating: 5,
          text: "Rasa kopinya enak, suasananya juga tenang dan menyenangkan.",
        },
      ];
      const list = [...(rows || []), ...samples];
      grid.innerHTML = list
        .map(
          (r) =>
            `<article class="review-card"><div class="review-stars" aria-label="Rating ${Number(r.rating)} dari 5">${"★".repeat(Number(r.rating))}${"☆".repeat(5 - Number(r.rating))}</div><p>“${safeText(r.text)}”</p><strong>${safeText(r.name)}</strong><small>${r.date ? safeText(r.date) : "Pelanggan Kafe-in"}</small></article>`,
        )
        .join("");
    };
    try {
      const data = await api("api.php?action=reviews");
      render(data.data);
    } catch (e) {
      grid.innerHTML = `<div class="empty">Ulasan dari server belum dapat dimuat. ${safeText(e.message)} Pastikan database dan tabel <code>ulasan</code> sudah disiapkan.</div>`;
    }
    const menuSel = document.getElementById("reviewMenu");
    const readOrdered = () => {
      try {
        return JSON.parse(localStorage.getItem("kafein_reviewable") || "{}");
      } catch (_) {
        return {};
      }
    };
    const fillMenus = () => {
      const saved = readOrdered(),
        list = saved.items || [];
      menuSel.innerHTML = list.length
        ? '<option value="">Pilih menu yang baru dipesan</option>' +
          list
            .map(
              (i) =>
                `<option value="${safeText(i.code)}|${Number(i.id)}">${safeText(i.name)}</option>`,
            )
            .join("")
        : '<option value="">Belum ada pesanan. Pesan menu dulu untuk memberi ulasan.</option>';
      const nameInput = document.getElementById("reviewName");
      if (saved.name && !nameInput.value) nameInput.value = saved.name;
    };
    fillMenus();
    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      const name = document.getElementById("reviewName").value.trim(),
        rating = Number(document.getElementById("reviewRating").value),
        text = document.getElementById("reviewText").value.trim();
      const [order_code, menuIdRaw] = menuSel.value.split("|"),
        menu_id = Number(menuIdRaw);
      if (!order_code || !menu_id) {
        msg.textContent = "Pilih menu yang ingin diulas.";
        return;
      }
      if (name.length < 2 || name.length > 50) {
        msg.textContent = "Nama harus terdiri dari 2–50 karakter.";
        return;
      }
      if (!Number.isInteger(rating) || rating < 1 || rating > 5) {
        msg.textContent = "Silakan pilih rating 1 sampai 5.";
        return;
      }
      if (text.length < 10 || text.length > 500) {
        msg.textContent = "Ulasan harus terdiri dari 10–500 karakter.";
        return;
      }
      const btn = form.querySelector('button[type="submit"]');
      btn.disabled = true;
      try {
        const result = await api("api.php?action=reviews", {
          method: "POST",
          body: JSON.stringify({ name, rating, text, order_code, menu_id }),
        });
        msg.textContent = result.message;
        form.reset();
        try {
          const saved = readOrdered();
          saved.items = (saved.items || []).filter(
            (i) => !(i.code === order_code && i.id === menu_id),
          );
          localStorage.setItem("kafein_reviewable", JSON.stringify(saved));
        } catch (_) {}
        fillMenus();
        const latest = await api("api.php?action=reviews");
        render(latest.data);
        showToast("Ulasan berhasil disimpan");
      } catch (err) {
        msg.textContent = `Gagal menyimpan ulasan: ${err.message}`;
      } finally {
        btn.disabled = false;
      }
    });
  }
  function initOrderLookup() {
    const form = document.getElementById("orderSearch"),
      input = document.getElementById("searchPhone"),
      result = document.getElementById("orders");
    if (!form || !input || !result) return;
    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      const phone = input.value.replace(/[\s-]/g, "").trim();
      if (!/^[0-9+()]{8,20}$/.test(phone)) {
        result.innerHTML =
          '<div class="empty">Masukkan nomor telepon yang valid (8–20 karakter).</div>';
        return;
      }
      result.innerHTML = '<div class="empty">Mencari pesanan...</div>';
      try {
        const data = await api(
          `api.php?action=orders&phone=${encodeURIComponent(phone)}`,
        );
        const orders = data.data || [];
        if (!orders.length) {
          result.innerHTML =
            '<div class="empty">Pesanan dengan nomor tersebut belum ditemukan. Pastikan nomor telepon sama dengan nomor saat transaksi.</div>';
          return;
        }
        result.innerHTML = orders
          .map((o) => {
            const status = String(o.status || "Diproses"),
              statusClass =
                status === "Selesai"
                  ? "status-done"
                  : status === "Dibatalkan"
                    ? "status-cancelled"
                    : "status-process";
            const items = (o.items || [])
              .map(
                (i) =>
                  `<li><span>${safeText(i.name)} × ${Number(i.qty)}</span><strong>Rp${Number(i.line_total || 0).toLocaleString("id-ID")}</strong></li>`,
              )
              .join("");
            return `<article class="order-card"><div class="order-card-head"><div><small>KODE PESANAN</small><strong>${safeText(o.kode_pesanan)}</strong></div><span class="order-status ${statusClass}">${safeText(status)}</span></div><p class="order-date">${safeText(o.dibuat_pada || "")}</p><h4>Pesanan sebelumnya</h4><ul class="order-items">${items || "<li>Detail item tidak tersedia.</li>"}</ul><div class="order-total"><span>Total</span><strong>Rp${Number(o.total || 0).toLocaleString("id-ID")}</strong></div></article>`;
          })
          .join("");
      } catch (err) {
        result.innerHTML = `<div class="empty">Tidak dapat mengambil status pesanan dari server. ${safeText(err.message)} Pastikan Apache, MySQL, dan database <code>kafein</code> aktif.</div>`;
      }
    });
  }

  async function initTransactionForm() {
    const form = document.getElementById("transactionForm");
    if (!form) return;
    const cartBox = document.getElementById("checkoutCart"),
      totalEl = document.getElementById("transactionTotal"),
      msg = document.getElementById("transactionMessage"),
      payment = document.getElementById("transactionPayment"),
      paymentInfo = document.getElementById("paymentInfo");
    let menuItems = [];
    const formatRp = (n) => "Rp" + Number(n || 0).toLocaleString("id-ID");
    try {
      const response = await api("api.php?action=menu");
      menuItems = response.data || [];
    } catch (err) {
      msg.textContent = "Menu tidak dapat dimuat: " + err.message;
    }
    const getLines = () => {
      const cart = readCart();
      return Object.entries(cart)
        .map(([id, qty]) => {
          const item = menuItems.find((m) => Number(m.id) === Number(id));
          return item ? { ...item, qty: Number(qty) } : null;
        })
        .filter(Boolean);
    };
    const updateTotal = () => {
      const lines = getLines();
      const subtotal = lines.reduce(
        (sum, x) => sum + Number(x.price) * x.qty,
        0,
      );
      const tax = Math.round(subtotal * 0.1);
      totalEl.textContent = lines.length
        ? `Subtotal: ${formatRp(subtotal)} · Pajak 10%: ${formatRp(tax)} · Total: ${formatRp(subtotal + tax)}`
        : "Keranjang masih kosong. Tambahkan menu dari halaman Beranda.";
    };
    const renderCart = () => {
      const lines = getLines();
      if (!cartBox) return;
      cartBox.innerHTML = lines.length
        ? lines
            .map(
              (item) =>
                `<div class="checkout-cart-row"><div><strong>${safeText(item.name)}</strong><small>${formatRp(item.price)} / item</small></div><div class="checkout-qty"><button type="button" data-cart-minus="${Number(item.id)}" aria-label="Kurangi">−</button><span>${item.qty}</span><button type="button" data-cart-plus="${Number(item.id)}" aria-label="Tambah">+</button><button type="button" data-cart-remove="${Number(item.id)}" aria-label="Hapus">×</button></div><strong>${formatRp(Number(item.price) * item.qty)}</strong></div>`,
            )
            .join("")
        : '<p class="empty">Keranjang kosong. Kembali ke Beranda untuk memilih menu.</p>';
      cartBox.querySelectorAll("[data-cart-plus]").forEach(
        (b) =>
          (b.onclick = () => {
            const c = readCart(),
              id = b.dataset.cartPlus;
            c[id] = Math.min(99, (Number(c[id]) || 0) + 1);
            saveCart(c);
            renderCart();
            updateTotal();
          }),
      );
      cartBox.querySelectorAll("[data-cart-minus]").forEach(
        (b) =>
          (b.onclick = () => {
            const c = readCart(),
              id = b.dataset.cartMinus;
            c[id] = Number(c[id]) - 1;
            if (c[id] <= 0) delete c[id];
            saveCart(c);
            renderCart();
            updateTotal();
          }),
      );
      cartBox.querySelectorAll("[data-cart-remove]").forEach(
        (b) =>
          (b.onclick = () => {
            const c = readCart();
            delete c[b.dataset.cartRemove];
            saveCart(c);
            renderCart();
            updateTotal();
          }),
      );
      updateTotal();
    };
    const updatePaymentInfo = () => {
      if (!paymentInfo) return;
      const method = payment.value;
      const descriptions = {
        COD: "Pembayaran dilakukan saat pesanan diterima.",
        "Transfer Bank":
          "Silakan lakukan transfer ke rekening kafe sesuai instruksi admin. Simpan bukti transfer untuk konfirmasi.",
        "E-Wallet / QRIS":
          "Pembayaran QRIS/e-wallet dilakukan setelah admin memberikan kode atau instruksi pembayaran.",
      };
      paymentInfo.textContent = descriptions[method] || "";
    };
    payment.addEventListener("change", updatePaymentInfo);
    updatePaymentInfo();
    renderCart();
    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      msg.textContent = "";
      const name = document.getElementById("transactionName").value.trim(),
        phone = document.getElementById("transactionPhone").value.trim(),
        note = document.getElementById("transactionNote").value.trim(),
        items = getLines().map((x) => ({ id: Number(x.id), qty: x.qty }));
      if (name.length < 2 || name.length > 120) {
        msg.textContent = "Nama harus terdiri dari 2–120 karakter.";
        return;
      }
      if (!/^[0-9+\-\s]{9,16}$/.test(phone)) {
        msg.textContent =
          "Nomor telepon harus terdiri dari 9–16 karakter angka atau tanda +/-. ";
        return;
      }
      if (!items.length) {
        msg.textContent =
          "Keranjang masih kosong. Tambahkan menu terlebih dahulu.";
        return;
      }
      const button = form.querySelector('button[type="submit"]');
      button.disabled = true;
      button.textContent = "Memproses...";
      try {
        const result = await api("api.php?action=create_order", {
          method: "POST",
          body: JSON.stringify({
            name,
            phone,
            note,
            payment: payment.value,
            items,
          }),
        });
        const method = payment.value;
        msg.innerHTML = `Pesanan berhasil dibuat. <strong>Kode: ${safeText(result.order.code)}</strong><br>Total pembayaran: <strong>${formatRp(result.order.total)}</strong><br>Metode: <strong>${safeText(method)}</strong><br>${method === "COD" ? "Bayar saat pesanan diterima." : method === "Transfer Bank" ? "Silakan hubungi admin untuk detail rekening dan konfirmasi transfer." : "Silakan hubungi admin untuk mendapatkan instruksi QRIS/e-wallet."}`;
        localStorage.removeItem(CART_KEY);
        updateCartCount();
        renderCart();
        form.reset();
        updatePaymentInfo();
        showToast("Pesanan berhasil dibuat");
      } catch (err) {
        msg.textContent = "Pesanan gagal dikirim: " + err.message;
      } finally {
        button.disabled = false;
        button.textContent = "Buat Pesanan";
      }
    });
  }

  window.addEventListener("popstate", () =>
    loadPage(location.hash.slice(1) || "beranda", false),
  );
  bindPageLinks();
  loadPage(location.hash.slice(1) || "beranda", false);
})();
