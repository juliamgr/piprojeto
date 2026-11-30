let products = [];

const PRODUCTS_PER_PAGE = 6;
const marketParams = new URLSearchParams(window.location.search);
let pendingProduct = marketParams.get("adicionar");
const requestedCity = marketParams.get("cidade");

const categories = [
  "Todos",
  "Cestas",
  "Folhas",
  "Frutas",
  "Legumes",
  "Mel",
  "Ovos",
  "Temperos",
  "Laticínios"
];

const state = {
  category: "Todos",
  search: "",
  visibleCount: PRODUCTS_PER_PAGE,
  cart: JSON.parse(localStorage.getItem("agrolink-cart") || "{}"),
  checkoutStep: "cart",
  receipt: null,
  city: localStorage.getItem("agrolink-market-city") || "Porto Alegre"
};
const escapeHtml = value => String(value ?? "").replace(/[&<>"']/g, ch => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[ch]));
const imagePath = value => /^img\/[a-zA-Z0-9_/-]+\.(?:jpg|jpeg|png|webp|gif|svg)$/.test(String(value||"")) ? value : "BACKEND/img/produto-placeholder.svg";
function sellerKey(p) { return p.sellerId == null ? "antigo" : String(p.sellerId); }
  
  const money = value => new Intl.NumberFormat("pt-BR",{style:"currency",currency:"BRL"}).format(value);
  const $ = selector => document.querySelector(selector);
  const $$ = selector => [...document.querySelectorAll(selector)];
  let cepSearchTimer = null;
  let cepRequestController = null;
  
  function saveCart(){ localStorage.setItem("agrolink-cart", JSON.stringify(state.cart)); }
  function status(message){ $("#status").textContent = message; }
  
  function renderCategories(){
    $("#categories").innerHTML = categories.map(c =>
      `<button class="${state.category===c?"active":""}" type="button" data-category="${c}" aria-pressed="${state.category===c}">${c}</button>`
    ).join("");
  }
  
  function cartCount(){
    return Object.values(state.cart).reduce((sum,n)=>sum+Number(n),0);
  }
  
  function cartItems(){
    return products.filter(p => state.cart[p.id]);
  }
  
  function subtotal(){
    return cartItems().reduce((sum,p)=>sum + p.price * state.cart[p.id], 0);
  }
  
  function renderCartCount(){
    const count = cartCount();
    const badge = $("#bag-count");
    badge.textContent = count;
    badge.hidden = count === 0;
    $("#open-cart").setAttribute("aria-label", `Abrir sacola com ${count} ${count===1?"item":"itens"}`);
  }
  
  function changeCart(id, amount){
    const product = products.find(p=>p.id===id);
    if(!product) return;
    const current = Number(state.cart[id] || 0);
    if(amount > 0 && current === 0 && cartItems().some(other => sellerKey(other) !== sellerKey(product))){
      alert("Finalize os produtos de um agricultor antes de comprar de outro. O AgroLink separa os pedidos por loja.");
      return;
    }
    const next = Math.max(0, Math.min(product.stock, current + amount));
    if(next === 0) delete state.cart[id]; else state.cart[id] = next;
    saveCart();
    state.checkoutStep = "cart";
    state.receipt = null;
    renderProducts();
    renderCartCount();
    if($("#cart-layer").hidden === false) renderCart();
    status(amount > 0 ? `${product.name} foi adicionado à sacola.` : `Quantidade de ${product.name} atualizada.`);
  }
  
  function renderProducts(){
    const query = state.search.trim().toLocaleLowerCase("pt-BR");
    const filtered = products.filter(p => {
      const categoryOk = state.category === "Todos" || p.category === state.category;
      const text = [p.name,p.producer,p.location,p.category].join(" ").toLocaleLowerCase("pt-BR");
      return categoryOk && (!query || text.includes(query));
    });
  
    $("#product-grid").innerHTML = filtered.length ? filtered.map(p => {
      const qty = Number(state.cart[p.id] || 0);
      const detailUrl = `produto.php?id=${encodeURIComponent(p.id)}&city=${encodeURIComponent(state.city)}`;
      const shopUrl = p.sellerSlug ? `loja.php?slug=${encodeURIComponent(p.sellerSlug)}&city=${encodeURIComponent(state.city)}` : "";
      return `
        <article class="product-card" id="market-product-${Number(p.id)}">
          <div class="product-image-wrap">
            <a class="product-detail-link" href="${detailUrl}" aria-label="Ver detalhes de ${escapeHtml(p.name)}"><img src="${imagePath(p.image)}" alt="${escapeHtml(p.name)}" class="product-image" style="object-position:center"></a>
            ${p.badge ? `<span class="product-badge">${escapeHtml(p.badge)}</span>` : ""}
          </div>
          <div class="product-info">
            <p class="product-category">${escapeHtml(p.category)} ${p.verified ? "· ✓ Agricultor verificado" : ""}</p>
            <h3><a class="product-detail-link" href="${detailUrl}">${escapeHtml(p.name)}</a></h3>
            <p class="product-origin"><i data-lucide="map-pin"></i> ${escapeHtml(p.producer)} · ${escapeHtml(p.location)}</p>
            ${shopUrl ? `<div class="farmer-card-actions"><a class="farmer-store-link" href="${shopUrl}"><i data-lucide="store" aria-hidden="true"></i> Ver loja do agricultor</a><button type="button" class="farmer-favorite" data-favorite-farmer="${Number(p.sellerId)}" aria-pressed="false" aria-label="Favoritar agricultor"><span class="farmer-heart" aria-hidden="true">♡</span><span class="farmer-favorite-label">Favoritar agricultor</span></button></div>` : ""}
            <div class="product-footer">
              <div><strong>${money(p.price)}</strong><small>${escapeHtml(p.unit)}</small></div>
              ${qty ? `
                <div class="quantity-control" aria-label="Quantidade de ${escapeHtml(p.name)}">
                  <button type="button" data-action="minus" data-id="${p.id}" aria-label="Diminuir quantidade"><i data-lucide="minus"></i></button>
                  <span>${qty}</span>
                  <button type="button" data-action="plus" data-id="${p.id}" aria-label="Aumentar quantidade" ${qty>=p.stock?"disabled":""}><i data-lucide="plus"></i></button>
                </div>` :
                `<button class="add-button" type="button" data-action="add" data-id="${p.id}"><i data-lucide="plus"></i> Adicionar</button>`}
            </div>
            <a class="product-more-link" href="${detailUrl}">Mais informações →</a>
          </div>
        </article>`;
    }).join("") : `<p class="catalog-message">Nenhum produto encontrado.</p>`;
  
   
    if(window.lucide) lucide.createIcons();
    window.agroRefreshFavorites?.();
  }
  
  function openCart(){
    const layer = $("#cart-layer");
    layer.classList.remove("is-closing"); layer.hidden = false;
    layer.classList.add("is-opening"); setTimeout(()=>layer.classList.remove("is-opening"), 800);
    renderCart();
    document.body.style.overflow = "hidden"; document.documentElement.style.overflow = "hidden";
  }
  function closeCart(){
    const layer = $("#cart-layer");
    if(layer.hidden || layer.classList.contains("is-closing")) return;
    const done = () => { layer.hidden = true; layer.classList.remove("is-closing"); document.body.style.overflow = ""; document.documentElement.style.overflow = ""; };
    if(matchMedia("(prefers-reduced-motion: reduce)").matches) return done();
    layer.classList.add("is-closing"); setTimeout(done, 260);
  }
  
  function renderCart(){
    const items = cartItems();
    const total = subtotal();
    const shipping = total >= 120 ? 0 : 9.9;
    const content = $("#cart-content");
  
    if(state.checkoutStep === "success" && state.receipt){
      $("#cart-kicker").textContent = "Tudo certo";
      $("#cart-title").textContent = "Pedido recebido";
      content.innerHTML = `
        <div class="order-success">
          <span><i data-lucide="check"></i></span>
          <h3>Pedido registrado!</h3>
          <p class="order-code">Código <strong>${state.receipt.code}</strong></p>
          <p>Seu pedido foi salvo com segurança. A equipe Agrolink entrará em contato para confirmar a entrega.</p>
          <div class="order-total"><span>Total do pedido</span><strong>${money(state.receipt.total)}</strong></div>
          <a class="button button-primary" href="pedidos.php">Acompanhar entrega</a>
          <button class="button button-primary" id="back-to-market" type="button">Voltar à feira</button>
        </div>`;
      lucide.createIcons();
      return;
    }
  
    if(state.checkoutStep === "details" && items.length){
      $("#cart-kicker").textContent = "Finalizar reserva";
      $("#cart-title").textContent = "Dados de entrega";
      content.innerHTML = `
        <form class="checkout-form" id="checkout-form">
          <button class="checkout-back" id="checkout-back" type="button"><i data-lucide="arrow-right"></i> Voltar para a sacola</button>
          <div class="checkout-fields">
            <label>Nome completo*<input name="customerName" autocomplete="name" required minlength="2" maxlength="90"></label>
            <label>E-mail<input name="customerEmail" type="email" autocomplete="email" required maxlength="160"></label>
            <label>Telefone com DDD*<input name="customerPhone" type="tel" placeholder="(51) 99999-9999" required maxlength="30"></label>
            <label>Município de entrega*<select name="deliveryRegion" required><option value="${escapeHtml(state.city)}" selected>${escapeHtml(state.city)}</option></select><small>Para mudar a cidade, volte à feira e selecione outra no topo da página.</small></label>
            <label>Endereço completo*<textarea name="deliveryAddress" autocomplete="street-address" placeholder="Rua, número, complemento e bairro" required minlength="8" maxlength="220"></textarea></label>
          </div>
          <fieldset class="payment-options">
            <legend>Forma de pagamento</legend>
            <label><input type="radio" name="paymentMethod" value="pix" checked><span><strong>Pix após confirmação</strong><small>Receba as instruções por e-mail</small></span></label>
            <label><input type="radio" name="paymentMethod" value="delivery"><span><strong>Pagamento na entrega</strong><small>Combine no recebimento</small></span></label>
          </fieldset>
          <div class="checkout-total"><span>Total com entrega</span><strong>${money(total+shipping)}</strong></div>
          <p class="checkout-note">Confira os dados de entrega. Nenhuma cobrança é feita nesta etapa.</p>
          <button class="button button-primary checkout-button" type="submit">Reservar pedido <i data-lucide="arrow-right"></i></button>
        </form>`;
      document.dispatchEvent(new CustomEvent('agrolink:checkout-ready', { detail: document.getElementById('checkout-form') }));
      lucide.createIcons();
      return;
    }
  
    $("#cart-title").textContent = "Sacola da feira";
  
    if(!items.length){
      content.innerHTML = `<div class="empty-cart"><span><i data-lucide="shopping-bag"></i></span><h3>Sua sacola está vazia</h3><p>Escolha alimentos frescos da feira desta semana.</p><button class="button button-primary" id="see-products" type="button">Ver produtos</button></div>`;
    } else {
      content.innerHTML = `
        <div class="cart-items">
          ${items.map(p => `
            <article class="cart-item">
              <img src="${imagePath(p.image)}" alt="" style="object-position:center">
              <div class="cart-item-info">
                <h3>${escapeHtml(p.name)}</h3><p>${money(p.price)} · ${escapeHtml(p.unit)}</p>
                <div class="cart-item-actions">
                  <div class="quantity-control">
                    <button type="button" data-cart-minus="${p.id}" aria-label="Diminuir"><i data-lucide="minus"></i></button>
                    <span>${state.cart[p.id]}</span>
                    <button type="button" data-cart-plus="${p.id}" aria-label="Aumentar" ${state.cart[p.id]>=p.stock?"disabled":""}><i data-lucide="plus"></i></button>
                  </div>
                  <button class="remove-item" type="button" data-remove="${p.id}" aria-label="Remover ${escapeHtml(p.name)}"><i data-lucide="trash-2"></i></button>
                </div>
              </div>
            </article>`).join("")}
        </div>
        <div class="cart-summary">
          <div><span>Subtotal</span><strong>${money(total)}</strong></div>
          <div><span>Tarifa do checkout piloto</span><strong>${shipping===0?"Grátis":money(shipping)}</strong></div>
          <div class="cart-total"><span>Total</span><strong>${money(total+shipping)}</strong></div>
          <p><i data-lucide="package-check"></i> Veja a previsão em Minhas entregas após a confirmação</p>
          <button class="button button-primary checkout-button" id="continue-checkout" type="button">Continuar pedido <i data-lucide="arrow-right"></i></button>
        </div>`;
    }
    lucide.createIcons();
  }
  
  async function api(url, options = {}) {
    const route = url.split("?")[0];
    let response;
    try {
      response = await fetch(url, {
        cache: "no-store",
        headers: {
          "Accept": "application/json",
          "Content-Type": "application/json"
        },
        ...options
      });
    } catch (error) {
      throw new Error(`Não foi possível acessar ${route}. Confira a conexão com o servidor PHP.`);
    }

    const text = await response.text();
    let data;
    try {
      data = JSON.parse(text);
    } catch (error) {
      const code = response.status;
      if (code === 404) {
        throw new Error(`API não encontrada (${route}, HTTP 404). Envie a pasta api junto com o index.html e confira o caminho.`);
      }
      if (code === 403) {
        throw new Error(`Acesso negado a ${route} (HTTP 403). Confira as permissões e as regras da hospedagem.`);
      }
      if (code >= 500) {
        throw new Error(`O servidor falhou em ${route} (HTTP ${code}) e não enviou JSON. Confira os logs PHP e o arquivo BACKEND/app/config.local.php.`);
      }
      if (/^\s*(?:<!doctype|<html|<head|<body|<script)/i.test(text)) {
        throw new Error(`${route} devolveu HTML em vez de JSON (HTTP ${code}). Abra o endereço da API diretamente: pode haver redirecionamento, página de segurança da hospedagem ou PHP não executado.`);
      }
      throw new Error(`${route} não enviou JSON válido (HTTP ${code}). Abra essa URL diretamente no navegador para verificar a resposta.`);
    }

    if (!data || typeof data !== "object" || Array.isArray(data)) {
      throw new Error(`Resposta inesperada da API ${route}.`);
    }
    if (!response.ok || data.success === false) {
      throw new Error(data.message || `A API ${route} retornou HTTP ${response.status}.`);
    }
    return data;
  }

  async function loadProducts() {

    const grid = $("#product-grid");
  
    grid.setAttribute("aria-busy","true");
    grid.innerHTML = Array(6).fill(`<article class="product-card is-skeleton" aria-hidden="true"><div class="product-image-wrap"></div><div class="sk"></div><div class="sk w60"></div><div class="sk w40"></div></article>`).join("");
  
    try {
  
      const data = await api(
        "api/products.php?city=" + encodeURIComponent(state.city) + "&nocache=" + Date.now()
      );






      if (!data.products) {
        throw new Error("A API não enviou o campo products.");
      }
  
      if (!Array.isArray(data.products)) {
        throw new Error(
          "O campo products existe, mas não é uma lista."
        );
      }
  
      products = data.products;
      grid.removeAttribute("aria-busy");
      const notice = document.getElementById("agro-region-notice");
      if (notice) notice.textContent = `${products.length} produto(s) disponível(is) para ${state.city}. As entregas dependem da área atendida por cada agricultor.`;
      for (const key of Object.keys(state.cart)) {
        if (!products.find(p => Number(p.id)===Number(key))) delete state.cart[key];
      }
      saveCart();
      renderCategories();
      renderProducts();
      renderCartCount();
      if(pendingProduct!==null){
        const id=Number(pendingProduct); pendingProduct=null;
        const clean=new URL(window.location.href);clean.searchParams.delete("adicionar");clean.searchParams.delete("cidade");history.replaceState(null,"",clean);
        if((!requestedCity || requestedCity===state.city) && Number.isSafeInteger(id) && products.some(p=>Number(p.id)===id)){
          changeCart(id,1); document.getElementById(`market-product-${id}`)?.scrollIntoView({block:"center"}); openCart();
        }else status("Este produto não está disponível para o município selecionado.");
      }
  
    } catch (error) {

      products = [];
      grid.removeAttribute("aria-busy");
  
      grid.innerHTML = `
        <p class="catalog-message">
          ${escapeHtml(error.message)}
        </p>
      `;
    }
  }
  
  document.addEventListener("click", e => {
    const target = e.target.closest("button, a");
    if(!target) return;
  
    if(target.id === "open-cart") openCart();
    if(target.id === "close-cart" || target.id === "cart-backdrop") closeCart();
    if(target.id === "buy-now" || target.id === "impact-buy"){
      $("#feira").scrollIntoView({behavior:"smooth"});
    }
    if(target.id === "menu-button"){
      const nav = $(".main-nav");
      nav.classList.toggle("is-open");
      const open = nav.classList.contains("is-open");
      target.setAttribute("aria-expanded", open);
      target.innerHTML = `<i data-lucide="${open?"x":"menu"}"></i>`;
      lucide.createIcons();
    }
    if(target.dataset.category){
      state.category = target.dataset.category;
      renderCategories(); renderProducts();
    }
    if(target.dataset.action){
      changeCart(Number(target.dataset.id), target.dataset.action==="minus" ? -1 : 1);
    
      renderCategories(); renderProducts();
    }
    if(target.id === "continue-checkout"){
      state.checkoutStep="details"; renderCart();
    }
    if(target.id === "checkout-back"){
      state.checkoutStep="cart"; renderCart();
    }
    if(target.id === "see-products"){
      closeCart(); $("#feira").scrollIntoView({behavior:"smooth"});
    }
    if(target.id === "back-to-market"){
      state.cart={}; saveCart(); state.checkoutStep="cart"; state.receipt=null;
      renderCart(); renderCartCount();
    }
    if(target.dataset.cartMinus) changeCart(Number(target.dataset.cartMinus), -1);
    if(target.dataset.cartPlus) changeCart(Number(target.dataset.cartPlus), 1);
    if(target.dataset.remove){
      delete state.cart[target.dataset.remove]; saveCart(); renderProducts(); renderCartCount(); renderCart();
    }
  });
  
  $("#search").addEventListener("input", e => {
    state.search = e.target.value;
    renderProducts();
  });
  
  $("#newsletter-form").addEventListener("submit", async e => {
    e.preventDefault();
    const email = $("#newsletter-email").value.trim();
    if(!email) return;
    const newsletterForm = e.currentTarget;
    const button = newsletterForm.querySelector("button");
    button.disabled = true;
    try {
      const session = await api("api/user-session.php");
      const data = await api("api/newsletter.php", {method:"POST", headers:{"Content-Type":"application/json","X-CSRF-Token":session.csrf}, body:JSON.stringify({email, company:newsletterForm.company.value})});
      newsletterForm.reset();
      status(data.message);
      button.innerHTML = '<i data-lucide="check"></i>';
    } catch(error) {
      status(error.message);
      alert(error.message);
    } finally {
      button.disabled = false;
      lucide.createIcons();
    }
  });
  


  document.addEventListener("DOMContentLoaded", () => {
    const btnCarregar = document.getElementById("btn-carregar-mais");
    const quantidadePorClique = 3;
  
    if (btnCarregar) {
      btnCarregar.addEventListener("click", () => {
        const produtosOcultos = document.querySelectorAll(".produto-oculto");
        for (let i = 0; i < quantidadePorClique && i < produtosOcultos.length; i++) {
          produtosOcultos[i].classList.remove("produto-oculto");
        }
        if (document.querySelectorAll(".produto-oculto").length === 0) {
          btnCarregar.style.display = "none";
        }
      });
    }
  });
  
  async function loadMarketCities(){
    try {
      const data = await api("api/marketplace-cities.php");
      const select = document.getElementById("market-city");
      if (!select) return;
      select.replaceChildren();
      const rows = data.cities || [];
      for(const city of rows){
        const opt=document.createElement("option");
        opt.value=city.name; opt.dataset.ibge=String(city.code); opt.textContent=`${city.name} · ${city.region}`; select.append(opt);
      }
      if (requestedCity && rows.some(city=>city.name===requestedCity) && requestedCity!==state.city) {
        state.city=requestedCity; state.cart={}; saveCart(); localStorage.setItem("agrolink-market-city",state.city); renderCartCount();
      }
      if (!rows.some(city=>city.name===state.city)) state.city="Porto Alegre";
      const favoritesLink=document.getElementById("market-favorites-link");
      if(favoritesLink) favoritesLink.href="favoritos.php?city="+encodeURIComponent(state.city);
      select.value=state.city;
      select.addEventListener("change",()=>{
        state.city=select.value;
        const clean=new URL(window.location.href);clean.searchParams.delete("cidade");clean.searchParams.delete("adicionar");history.replaceState(null,"",clean);
        pendingProduct=null;
        if(favoritesLink) favoritesLink.href="favoritos.php?city="+encodeURIComponent(state.city);
        localStorage.setItem("agrolink-market-city",state.city);
        state.cart={}; saveCart(); renderCartCount(); state.checkoutStep="cart";state.receipt=null;
        loadProducts();
      });
    } catch (err) {
      const notice = document.getElementById("agro-region-notice");
      if (notice) notice.textContent = err.message || "Não foi possível carregar os municípios.";
      const select = document.getElementById("market-city");
      if (select && select.options.length === 0) {
        const option = document.createElement("option");
        option.value = "";
        option.textContent = "Municípios indisponíveis";
        select.append(option);
        select.disabled = true;
      }
      console.warn("AgroLink: falha ao carregar municipios:", err);
    }
    await loadProducts();
  }
  const cepForm=document.getElementById("market-cep-form");
  if(cepForm) cepForm.addEventListener("submit",async event=>{
    event.preventDefault();
    const zip=cepForm.querySelector("input").value.replace(/\D/g,"");
    const message=document.getElementById("market-cep-status");
    if(zip.length!==8){message.textContent="Informe um CEP com 8 dígitos.";return;}
    message.textContent="Consultando seu município...";
    try {
      const response=await fetch(`https://viacep.com.br/ws/${zip}/json/`,{cache:"no-store"});
      if(!response.ok) throw new Error("ViaCEP indisponível.");
      const data=await response.json();
      if(data.erro || data.uf!=="RS")throw new Error("CEP não encontrado no Rio Grande do Sul.");
      const select=document.getElementById("market-city");
      const match=[...select.options].find(opt=>opt.dataset.ibge===String(data.ibge));
      if(!match)throw new Error("Município ainda não cadastrado no AgroLink. Importe a lista completa do IBGE.");
      select.value=match.value;select.dispatchEvent(new Event("change"));
      message.textContent=`Região selecionada: ${data.localidade}, RS.`;
    } catch(err){message.textContent=err.message || "Não foi possível consultar o CEP.";}
  });
  lucide.createIcons();
  renderCategories();
  renderCartCount();
  loadMarketCities();
