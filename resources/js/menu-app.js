const CART_STORAGE_KEY = 'cartList';

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function formatPrice(value) {
    const num = Number(value);
    return `$${(Number.isFinite(num) ? num : 0).toFixed(2)}`;
}

function loadCartFromStorage() {
    try {
        const raw = window.localStorage.getItem(CART_STORAGE_KEY);
        if (!raw) return [];
        const parsed = JSON.parse(raw);
        if (!Array.isArray(parsed)) return [];

        return parsed
            .filter((item) => item && typeof item === 'object')
            .map((item) => {
                const id = Number(item.id);
                const price = Number(item.price);
                const quantity = Math.floor(Number(item.quantity));
                if (!Number.isInteger(id) || id <= 0) return null;
                if (!Number.isFinite(price) || price < 0) return null;
                if (!Number.isInteger(quantity) || quantity <= 0) return null;

                return {
                    id,
                    name: typeof item.name === 'string' && item.name.trim() ? item.name.trim() : `Item #${id}`,
                    price,
                    category: typeof item.category === 'string' ? item.category : '',
                    image_url: typeof item.image_url === 'string' ? item.image_url : '',
                    quantity,
                };
            })
            .filter(Boolean);
    } catch {
        return [];
    }
}

function saveCartToStorage(cart) {
    try {
        window.localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(cart));
    } catch {
        // Ignore storage quota or privacy mode errors
    }
}

function initMenuApp() {
    const root = document.getElementById('menu-app');
    if (!root) return;

    const dataScript = document.getElementById('menu-app-data');
    let menus = [];
    if (dataScript) {
        try {
            const parsed = JSON.parse(dataScript.textContent || '[]');
            if (Array.isArray(parsed)) {
                menus = parsed;
            }
        } catch {
            menus = [];
        }
    }

    const menuMap = new Map(menus.map((item) => [Number(item.id), item]));
    const tableName = (root.dataset.tableName || '').trim();
    const tableToken = (root.dataset.tableToken || '').trim();
    const placeholderImage = root.dataset.placeholderImage || '';

    const TABLE_STORAGE_KEY = 'activeTableToken';
    if (tableToken) {
        try {
            window.localStorage.setItem(TABLE_STORAGE_KEY, tableToken);
        } catch {
            // Ignore storage errors
        }
    }

    const tableSelectEl = root.querySelector('[data-cart-table-select]');
    if (!tableToken && tableSelectEl) {
        try {
            const savedToken = window.localStorage.getItem(TABLE_STORAGE_KEY);
            if (savedToken && Array.from(tableSelectEl.options).some((opt) => opt.value === savedToken)) {
                tableSelectEl.value = savedToken;
            }
        } catch {
            // Ignore storage errors
        }
    }

    let cart = loadCartFromStorage();
    let activeCategory = 'all';
    let searchQuery = '';

    // Elements
    const menuCards = Array.from(root.querySelectorAll('[data-menu-card]'));
    const filterEmptyEl = document.getElementById('menu-filter-empty');
    const categoryButtons = Array.from(root.querySelectorAll('[data-category-filter]'));
    const searchInput = document.getElementById('menu-search-input');
    const searchClearBtn = document.getElementById('menu-search-clear');
    const sortSelect = document.getElementById('menu-sort-select');
    const menuCardsGrid = document.getElementById('menu-cards-grid');

    const categoryDropdown = document.getElementById('category-dropdown');
    const categoryDropdownTrigger = document.getElementById('category-dropdown-trigger');
    const categoryDropdownLabel = document.getElementById('category-dropdown-label');
    const categoryDropdownPanel = document.getElementById('category-dropdown-panel');
    const categoryDropdownSearch = document.getElementById('category-dropdown-search');
    const categoryDropdownEmpty = document.getElementById('category-dropdown-empty');
    const categoryDropdownOptions = Array.from(root.querySelectorAll('[data-category-option]'));

    const mobileCategoryTrigger = document.getElementById('mobile-category-trigger');
    const mobileCategorySidebar = document.getElementById('mobile-category-sidebar');

    const cartDrawerTrigger = document.getElementById('cart-drawer-trigger');
    const headerCartBadge = document.getElementById('header-cart-badge');
    const headerOrderPill = document.getElementById('header-order-status-pill');
    const headerOrderDot = document.getElementById('header-order-status-dot');
    const headerOrderText = document.getElementById('header-order-status-text');
    const cartDrawer = document.getElementById('cart-drawer');
    const cartDrawerBackdrop = document.getElementById('cart-drawer-backdrop');
    const cartDrawerPanel = document.getElementById('cart-drawer-panel');
    const cartContainers = Array.from(root.querySelectorAll('[data-cart-container]'));

    // Toast notification for order submission status
    let toastTimer = null;
    const toastEl = document.createElement('div');
    toastEl.setAttribute('role', 'status');
    toastEl.setAttribute('aria-live', 'polite');
    toastEl.className =
        'fixed bottom-5 left-1/2 z-[60] hidden -translate-x-1/2 rounded-xl bg-stone-900 px-4 py-3 text-sm font-medium text-white shadow-xl';
    document.body.appendChild(toastEl);

    function showToast(message) {
        toastEl.textContent = message;
        toastEl.classList.remove('hidden');
        if (toastTimer) window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(() => {
            toastEl.classList.add('hidden');
        }, 4000);
    }

    // Mobile Category Sidebar
    function openCategorySidebar() {
        if (!mobileCategorySidebar) return;
        mobileCategorySidebar.classList.remove('hidden');
        mobileCategorySidebar.setAttribute('aria-hidden', 'false');
        if (mobileCategoryTrigger) {
            mobileCategoryTrigger.setAttribute('aria-expanded', 'true');
        }
    }

    function closeCategorySidebar() {
        if (!mobileCategorySidebar) return;
        mobileCategorySidebar.classList.add('hidden');
        mobileCategorySidebar.setAttribute('aria-hidden', 'true');
        if (mobileCategoryTrigger) {
            mobileCategoryTrigger.setAttribute('aria-expanded', 'false');
        }
    }

    // Category & Search Filtering
    function applyFilters() {
        let visibleCount = 0;
        const q = searchQuery.toLowerCase().trim();

        menuCards.forEach((card) => {
            const cardCat = (card.dataset.category || '').toLowerCase().trim();
            const matchesCategory = activeCategory === 'all' || cardCat === activeCategory;

            let matchesSearch = true;
            if (q !== '') {
                const menu = menuMap.get(Number(card.dataset.menuId));
                const haystack = menu
                    ? `${menu.name} ${menu.description} ${menu.category}`.toLowerCase()
                    : card.textContent.toLowerCase();
                matchesSearch = haystack.includes(q);
            }

            const visible = matchesCategory && matchesSearch;
            card.classList.toggle('hidden', !visible);
            if (visible) visibleCount += 1;
        });

        if (filterEmptyEl) {
            filterEmptyEl.classList.toggle('hidden', visibleCount > 0 || menuCards.length === 0);
        }
        if (searchClearBtn) {
            searchClearBtn.classList.toggle('hidden', q === '');
        }
    }

    function openCategoryDropdown() {
        if (!categoryDropdownPanel) return;
        categoryDropdownPanel.classList.remove('hidden');
        if (categoryDropdownTrigger) {
            categoryDropdownTrigger.setAttribute('aria-expanded', 'true');
        }
        if (categoryDropdownSearch) {
            categoryDropdownSearch.value = '';
            filterCategoryDropdownOptions('');
            categoryDropdownSearch.focus();
        }
    }

    function closeCategoryDropdown() {
        if (!categoryDropdownPanel || categoryDropdownPanel.classList.contains('hidden')) return;
        categoryDropdownPanel.classList.add('hidden');
        if (categoryDropdownTrigger) {
            categoryDropdownTrigger.setAttribute('aria-expanded', 'false');
        }
    }

    function filterCategoryDropdownOptions(query) {
        const q = (query || '').toLowerCase().trim();
        let visible = 0;
        categoryDropdownOptions.forEach((li) => {
            const name = (li.dataset.categoryName || '').toLowerCase();
            const matches = q === '' || name.includes(q);
            li.classList.toggle('hidden', !matches);
            if (matches) visible += 1;
        });
        if (categoryDropdownEmpty) {
            categoryDropdownEmpty.classList.toggle('hidden', visible > 0);
        }
    }

    function applyCategoryFilter(categoryKey) {
        activeCategory = (categoryKey || 'all').toLowerCase().trim();
        let selectedLabel = 'All Categories';

        categoryButtons.forEach((btn) => {
            const btnKey = (btn.dataset.categoryFilter || '').toLowerCase().trim();
            const isSelected = btnKey === activeCategory;
            if (isSelected && btn.dataset.categoryLabel) {
                selectedLabel = btn.dataset.categoryLabel;
            }
            if (btn.closest('#category-dropdown-panel')) {
                btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                btn.className = isSelected
                    ? 'flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 bg-orange-500 text-white'
                    : 'flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 text-stone-700 hover:bg-orange-50 hover:text-orange-700';
            } else if (btn.closest('#mobile-category-sidebar')) {
                btn.className = isSelected
                    ? 'flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 bg-orange-500 text-white'
                    : 'flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 text-stone-700 hover:bg-orange-50 hover:text-orange-700';
            }
        });

        if (categoryDropdownLabel) {
            categoryDropdownLabel.textContent = selectedLabel;
        }

        applyFilters();
    }

    // Cart Slide-Over Drawer (from right)
    let cartCloseTimer = null;

    function openCartDrawer() {
        if (!cartDrawer) return;
        if (cartCloseTimer) {
            window.clearTimeout(cartCloseTimer);
            cartCloseTimer = null;
        }
        cartDrawer.classList.remove('hidden');
        cartDrawer.setAttribute('aria-hidden', 'false');
        if (cartDrawerTrigger) {
            cartDrawerTrigger.setAttribute('aria-expanded', 'true');
        }
        window.requestAnimationFrame(() => {
            if (cartDrawerBackdrop) {
                cartDrawerBackdrop.classList.remove('opacity-0');
                cartDrawerBackdrop.classList.add('opacity-100');
            }
            if (cartDrawerPanel) {
                cartDrawerPanel.classList.remove('translate-x-full');
                cartDrawerPanel.classList.add('translate-x-0');
            }
        });
    }

    function closeCartDrawer() {
        if (!cartDrawer || cartDrawer.classList.contains('hidden')) return;
        if (cartDrawerBackdrop) {
            cartDrawerBackdrop.classList.remove('opacity-100');
            cartDrawerBackdrop.classList.add('opacity-0');
        }
        if (cartDrawerPanel) {
            cartDrawerPanel.classList.remove('translate-x-0');
            cartDrawerPanel.classList.add('translate-x-full');
        }
        cartDrawer.setAttribute('aria-hidden', 'true');
        if (cartDrawerTrigger) {
            cartDrawerTrigger.setAttribute('aria-expanded', 'false');
        }
        if (cartCloseTimer) window.clearTimeout(cartCloseTimer);
        cartCloseTimer = window.setTimeout(() => {
            cartDrawer.classList.add('hidden');
        }, 280);
    }

    // Cart Rendering & State
    function renderCart() {
        saveCartToStorage(cart);

        const totalQty = cart.reduce((sum, item) => sum + item.quantity, 0);
        const totalPrice = cart.reduce((sum, item) => sum + item.price * item.quantity, 0);
        const hasItems = cart.length > 0;

        if (headerCartBadge) {
            headerCartBadge.textContent = String(totalQty);
        }

        const itemsHtml = hasItems
            ? `<ul class="divide-y divide-stone-100">
                ${cart
                    .map((item) => {
                        const safeId = Number(item.id);
                        const safeName = escapeHtml(item.name);
                        const safeImg = escapeHtml(item.image_url || placeholderImage);
                        const lineTotal = escapeHtml(formatPrice(item.price * item.quantity));
                        const unitPrice = escapeHtml(formatPrice(item.price));

                        return `
                            <li class="flex items-start gap-3 py-3">
                                <img
                                    src="${safeImg}"
                                    alt="${safeName}"
                                    class="h-12 w-12 shrink-0 rounded-lg bg-stone-100 object-cover"
                                />
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="truncate text-sm font-semibold text-stone-900">${safeName}</p>
                                        <span class="shrink-0 text-sm font-semibold text-stone-900">${lineTotal}</span>
                                    </div>
                                    <p class="text-xs text-stone-500">${unitPrice} each</p>

                                    <div class="mt-2 flex items-center justify-between">
                                        <div class="inline-flex items-center rounded-lg border border-stone-200 bg-white">
                                            <button
                                                type="button"
                                                class="px-2.5 py-1 text-sm font-semibold text-stone-700 hover:bg-stone-100 focus:outline-none focus:ring-2 focus:ring-orange-500 rounded-l-lg"
                                                data-cart-dec="${safeId}"
                                                aria-label="Decrease quantity of ${safeName}"
                                            >-</button>
                                            <span class="min-w-[2rem] text-center text-xs font-semibold text-stone-900">${item.quantity}</span>
                                            <button
                                                type="button"
                                                class="px-2.5 py-1 text-sm font-semibold text-stone-700 hover:bg-stone-100 focus:outline-none focus:ring-2 focus:ring-orange-500 rounded-r-lg"
                                                data-cart-inc="${safeId}"
                                                aria-label="Increase quantity of ${safeName}"
                                            >+</button>
                                        </div>

                                        <button
                                            type="button"
                                            class="text-xs font-medium text-stone-500 hover:text-red-600 focus:outline-none focus:underline"
                                            data-cart-remove="${safeId}"
                                            aria-label="Remove ${safeName} from cart"
                                        >
                                            Remove
                                        </button>
                                    </div>
                                </div>
                            </li>
                        `;
                    })
                    .join('')}
            </ul>`
            : '<p class="py-6 text-center text-sm text-stone-500">Your cart is empty.</p>';

        cartContainers.forEach((container) => {
            const itemsEl = container.querySelector('[data-cart-items]');
            const qtyEl = container.querySelector('[data-cart-total-qty]');
            const priceEl = container.querySelector('[data-cart-total-price]');
            const badgeEl = container.querySelector('[data-cart-count-badge]');
            const clearBtn = container.querySelector('[data-cart-clear]');
            const submitBtn = container.querySelector('[data-cart-submit]');

            if (itemsEl) itemsEl.innerHTML = itemsHtml;
            if (qtyEl) qtyEl.textContent = String(totalQty);
            if (priceEl) priceEl.textContent = formatPrice(totalPrice);
            if (badgeEl) badgeEl.textContent = `${totalQty} ${totalQty === 1 ? 'item' : 'items'}`;
            if (clearBtn) clearBtn.disabled = !hasItems;
            if (submitBtn) submitBtn.disabled = !hasItems;
        });
    }

    function addToCart(menuId) {
        const menu = menuMap.get(Number(menuId));
        if (!menu || !menu.is_available) return;

        const existing = cart.find((item) => item.id === Number(menu.id));
        if (existing) {
            existing.quantity += 1;
        } else {
            cart.push({
                id: Number(menu.id),
                name: menu.name,
                price: Number(menu.price),
                category: menu.category || '',
                image_url: menu.image_url || placeholderImage,
                quantity: 1,
            });
        }

        renderCart();
        showToast(`Added ${menu.name} to cart.`);
    }

    function updateCartQuantity(menuId, delta) {
        const id = Number(menuId);
        const index = cart.findIndex((item) => item.id === id);
        if (index === -1) return;

        cart[index].quantity += delta;
        if (cart[index].quantity <= 0) {
            cart.splice(index, 1);
        }
        renderCart();
    }

    function removeFromCart(menuId) {
        const id = Number(menuId);
        cart = cart.filter((item) => item.id !== id);
        renderCart();
    }

    function clearCart() {
        cart = [];
        renderCart();
    }

    const ORDER_STORAGE_KEY = 'activeOrderTracker';
    let trackedOrder = null;
    let orderPollTimer = null;

    const ORDER_STATUS_META = {
        pending: {
            label: 'Pending',
            message: 'Waiting for kitchen confirmation...',
            badgeClass: 'bg-amber-100 text-amber-800',
            dotClass: 'bg-amber-500',
        },
        in_progress: {
            label: 'Accepted · In Progress',
            message: 'Your order was accepted and is being prepared.',
            badgeClass: 'bg-blue-100 text-blue-800',
            dotClass: 'bg-blue-500',
        },
        completed: {
            label: 'Completed',
            message: 'Your order is ready / completed. Enjoy your meal!',
            badgeClass: 'bg-emerald-100 text-emerald-800',
            dotClass: 'bg-emerald-500',
        },
        cancelled: {
            label: 'Cancelled',
            message: 'Sorry, this order was cancelled or rejected.',
            badgeClass: 'bg-red-100 text-red-800',
            dotClass: 'bg-red-500',
        },
    };

    function loadTrackedOrder() {
        try {
            const raw = window.localStorage.getItem(ORDER_STORAGE_KEY);
            if (!raw) return null;
            const parsed = JSON.parse(raw);
            if (!parsed || typeof parsed.order_number !== 'string') return null;
            return parsed;
        } catch {
            return null;
        }
    }

    function saveTrackedOrder(order) {
        trackedOrder = order;
        try {
            if (order) {
                window.localStorage.setItem(ORDER_STORAGE_KEY, JSON.stringify(order));
            } else {
                window.localStorage.removeItem(ORDER_STORAGE_KEY);
            }
        } catch {
            // Ignore storage errors
        }
    }

    function renderOrderTracker() {
        const meta = trackedOrder ? (ORDER_STATUS_META[trackedOrder.status] || ORDER_STATUS_META.pending) : null;

        if (headerOrderPill) {
            headerOrderPill.classList.toggle('hidden', !trackedOrder);
            headerOrderPill.classList.toggle('inline-flex', Boolean(trackedOrder));
            if (trackedOrder && meta) {
                if (headerOrderDot) headerOrderDot.className = `h-2 w-2 rounded-full ${meta.dotClass}`;
                if (headerOrderText) headerOrderText.textContent = `${trackedOrder.order_number} · ${meta.label}`;
            }
        }

        cartContainers.forEach((container) => {
            const box = container.querySelector('[data-order-tracker]');
            if (!box) return;
            box.classList.toggle('hidden', !trackedOrder);
            if (!trackedOrder || !meta) return;

            const numEl = box.querySelector('[data-order-number]');
            const badgeEl = box.querySelector('[data-order-status-badge]');
            const msgEl = box.querySelector('[data-order-status-message]');

            if (numEl) {
                numEl.textContent = trackedOrder.table_name
                    ? `${trackedOrder.order_number} · Table ${trackedOrder.table_name}`
                    : trackedOrder.order_number;
            }
            if (badgeEl) {
                badgeEl.textContent = meta.label;
                badgeEl.className = `inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ${meta.badgeClass}`;
            }
            if (msgEl) msgEl.textContent = meta.message;
        });
    }

    function stopOrderPolling() {
        if (orderPollTimer) {
            window.clearInterval(orderPollTimer);
            orderPollTimer = null;
        }
    }

    async function fetchTrackedOrderStatus(notifyOnChange = true) {
        if (!trackedOrder?.order_number) return;
        try {
            const res = await fetch(`/orders/${encodeURIComponent(trackedOrder.order_number)}/status`, {
                headers: { 'Accept': 'application/json' },
            });
            if (res.status === 404) {
                stopOrderPolling();
                saveTrackedOrder(null);
                renderOrderTracker();
                return;
            }
            if (!res.ok) return;
            const data = await res.json();
            const previousStatus = trackedOrder.status;
            saveTrackedOrder({
                order_number: data.order_number,
                status: data.status,
                table_name: data.table_name || trackedOrder.table_name || '',
            });
            renderOrderTracker();

            if (notifyOnChange && previousStatus !== data.status) {
                const meta = ORDER_STATUS_META[data.status] || ORDER_STATUS_META.pending;
                showToast(`Order ${data.order_number}: ${meta.label}`);
            }

            if (data.status === 'completed' || data.status === 'cancelled') {
                stopOrderPolling();
            }
        } catch {
            // Ignore transient network errors while polling
        }
    }

    function startOrderPolling() {
        stopOrderPolling();
        if (!trackedOrder || trackedOrder.status === 'completed' || trackedOrder.status === 'cancelled') {
            return;
        }
        orderPollTimer = window.setInterval(() => {
            fetchTrackedOrderStatus(true);
        }, 5000);
    }

    function setCartFeedback(message, type = 'error') {
        cartContainers.forEach((container) => {
            const el = container.querySelector('[data-cart-feedback]');
            if (!el) return;
            if (!message) {
                el.classList.add('hidden');
                el.textContent = '';
                return;
            }
            el.textContent = message;
            el.className =
                type === 'success'
                    ? 'mx-5 mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800'
                    : 'mx-5 mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700';
        });
    }

    async function submitOrder() {
        if (cart.length === 0) return;

        const selectedTableToken =
            tableToken ||
            root.querySelector('[data-cart-table-select]')?.value?.trim() ||
            '';

        const submitBtns = Array.from(root.querySelectorAll('[data-cart-submit]'));
        submitBtns.forEach((btn) => {
            btn.disabled = true;
            btn.textContent = 'Submitting...';
        });
        setCartFeedback('');

        try {
            const response = await fetch('/orders', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({
                    table_token: selectedTableToken || null,
                    items: cart.map((item) => ({ menu_id: item.id, quantity: item.quantity })),
                }),
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(result.message || 'Could not place the order. Please try again.');
            }

            const selectedLabel =
                tableName
                    ? ` for Table ${tableName}`
                    : (tableSelectEl && tableSelectEl.value
                        ? ` for ${tableSelectEl.options[tableSelectEl.selectedIndex]?.textContent || 'table'}`
                        : '');
            cart = [];
            renderCart();
            saveTrackedOrder({
                order_number: result.order_number,
                status: result.status || 'pending',
                table_name: tableName || (tableSelectEl?.value ? (tableSelectEl.options[tableSelectEl.selectedIndex]?.textContent || '').replace(/^Table\s+/i, '') : ''),
            });
            renderOrderTracker();
            startOrderPolling();

            const successMsg = `Order ${result.order_number} placed${selectedLabel}.`;
            setCartFeedback(successMsg, 'success');
            showToast(successMsg);
        } catch (error) {
            const errMsg = error.message || 'Could not place the order. Please try again.';
            setCartFeedback(errMsg, 'error');
            showToast(errMsg);
        } finally {
            submitBtns.forEach((btn) => {
                btn.disabled = cart.length === 0;
                btn.textContent = 'Submit Order';
            });
        }
    }

    // Event Delegation
    root.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;

        if (target.closest('#menu-search-clear')) {
            searchQuery = '';
            if (searchInput) {
                searchInput.value = '';
                searchInput.focus();
            }
            applyFilters();
            return;
        }

        if (target.closest('#category-dropdown-trigger')) {
            if (categoryDropdownPanel && categoryDropdownPanel.classList.contains('hidden')) {
                openCategoryDropdown();
            } else {
                closeCategoryDropdown();
            }
            return;
        }

        const categoryBtn = target.closest('[data-category-filter]');
        if (categoryBtn) {
            if (categoryBtn.hasAttribute('data-reset-filters')) {
                searchQuery = '';
                if (searchInput) searchInput.value = '';
            }
            applyCategoryFilter(categoryBtn.dataset.categoryFilter || 'all');
            closeCategoryDropdown();
            closeCategorySidebar();
            return;
        }

        if (target.closest('#mobile-category-trigger')) {
            openCategorySidebar();
            return;
        }

        if (target.closest('[data-category-close]') || target.closest('[data-category-backdrop]')) {
            closeCategorySidebar();
            return;
        }

        const addBtn = target.closest('[data-action="add-to-cart"]');
        if (addBtn) {
            addToCart(addBtn.dataset.menuId);
            return;
        }

        if (target.closest('#cart-drawer-trigger') || target.closest('#header-order-status-pill')) {
            openCartDrawer();
            return;
        }

        if (target.closest('[data-order-refresh]')) {
            fetchTrackedOrderStatus(true);
            return;
        }

        if (target.closest('[data-order-dismiss]')) {
            stopOrderPolling();
            saveTrackedOrder(null);
            renderOrderTracker();
            return;
        }

        if (target.closest('[data-cart-close]') || target.closest('[data-cart-backdrop]')) {
            closeCartDrawer();
            return;
        }

        const incBtn = target.closest('[data-cart-inc]');
        if (incBtn) {
            updateCartQuantity(incBtn.dataset.cartInc, 1);
            return;
        }

        const decBtn = target.closest('[data-cart-dec]');
        if (decBtn) {
            updateCartQuantity(decBtn.dataset.cartDec, -1);
            return;
        }

        const removeBtn = target.closest('[data-cart-remove]');
        if (removeBtn) {
            removeFromCart(removeBtn.dataset.cartRemove);
            return;
        }

        if (target.closest('[data-cart-clear]')) {
            clearCart();
            showToast('Cart cleared.');
            return;
        }

        if (target.closest('[data-cart-submit]')) {
            submitOrder();
        }
    });

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            searchQuery = searchInput.value || '';
            applyFilters();
        });
    }

    if (sortSelect) {
        sortSelect.addEventListener('change', () => {
            const sortValue = sortSelect.value || 'newest';

            if (sortSelect.dataset.serverSort === 'true') {
                const url = new URL(window.location.href);
                url.searchParams.set('sort', sortValue);
                url.searchParams.delete('page');
                window.location.assign(url.toString());
                return;
            }

            if (!menuCardsGrid) return;
            const sorted = [...menuCards].sort((a, b) => {
                const priceA = Number(a.dataset.price || 0);
                const priceB = Number(b.dataset.price || 0);
                const createdA = Number(a.dataset.createdAt || 0);
                const createdB = Number(b.dataset.createdAt || 0);
                const idA = Number(a.dataset.menuId || 0);
                const idB = Number(b.dataset.menuId || 0);
                const nameA = (a.dataset.name || '').toLowerCase();
                const nameB = (b.dataset.name || '').toLowerCase();

                switch (sortValue) {
                    case 'oldest':
                        return createdA - createdB || idA - idB;
                    case 'price_asc':
                        return priceA - priceB || createdB - createdA;
                    case 'price_desc':
                        return priceB - priceA || createdB - createdA;
                    case 'name_asc':
                        return nameA.localeCompare(nameB);
                    case 'newest':
                    default:
                        return createdB - createdA || idB - idA;
                }
            });

            sorted.forEach((card) => menuCardsGrid.appendChild(card));
        });
    }

    if (categoryDropdownSearch) {
        categoryDropdownSearch.addEventListener('input', () => {
            filterCategoryDropdownOptions(categoryDropdownSearch.value || '');
        });
    }

    document.addEventListener('click', (event) => {
        if (!categoryDropdown || !(event.target instanceof Node)) return;
        if (!categoryDropdown.contains(event.target)) {
            closeCategoryDropdown();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        closeCartDrawer();
        closeCategoryDropdown();
        closeCategorySidebar();
    });

    // Initial render
    applyCategoryFilter('all');
    renderCart();
    trackedOrder = loadTrackedOrder();
    renderOrderTracker();
    if (trackedOrder) {
        fetchTrackedOrderStatus(false);
        startOrderPolling();
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMenuApp);
} else {
    initMenuApp();
}
