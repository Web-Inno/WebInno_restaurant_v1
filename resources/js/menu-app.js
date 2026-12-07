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

    let cart = loadCartFromStorage();
    let activeCategory = 'all';
    let activeModalMenuId = null;

    // Elements
    const menuGridColumn = document.getElementById('menu-grid-column');
    const menuCardsGrid = document.getElementById('menu-cards-grid');
    const menuCards = Array.from(root.querySelectorAll('[data-menu-card]'));
    const filterEmptyEl = document.getElementById('menu-filter-empty');
    const categoryButtons = Array.from(root.querySelectorAll('[data-category-filter]'));

    const mobileCategoryTrigger = document.getElementById('mobile-category-trigger');
    const mobileCategorySidebar = document.getElementById('mobile-category-sidebar');

    const desktopCartSidebar = document.getElementById('desktop-cart-sidebar');
    const mobileCartTrigger = document.getElementById('mobile-cart-trigger');
    const mobileCartBadge = document.getElementById('mobile-cart-badge');
    const mobileCartModal = document.getElementById('mobile-cart-modal');
    const cartContainers = Array.from(root.querySelectorAll('[data-cart-container]'));

    const detailModal = document.getElementById('menu-detail-modal');
    const modalCategory = document.getElementById('modal-menu-category');
    const modalImage = document.getElementById('modal-menu-image');
    const modalTitle = document.getElementById('modal-menu-title');
    const modalPrice = document.getElementById('modal-menu-price');
    const modalDescription = document.getElementById('modal-menu-description');
    const modalAddBtn = document.getElementById('modal-add-to-cart');
    const modalRelatedList = document.getElementById('modal-related-list');

    // Toast notification for order submission status
    let toastTimer = null;
    const toastEl = document.createElement('div');
    toastEl.setAttribute('role', 'status');
    toastEl.setAttribute('aria-live', 'polite');
    toastEl.className =
        'fixed bottom-5 left-1/2 z-50 hidden -translate-x-1/2 rounded-xl bg-stone-900 px-4 py-3 text-sm font-medium text-white shadow-xl';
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

    // Category Filtering
    function applyCategoryFilter(categoryKey) {
        activeCategory = (categoryKey || 'all').toLowerCase().trim();

        categoryButtons.forEach((btn) => {
            const btnKey = (btn.dataset.categoryFilter || '').toLowerCase().trim();
            const isSelected = btnKey === activeCategory;
            if (btn.closest('#desktop-category-sidebar')) {
                btn.setAttribute('aria-current', isSelected ? 'true' : 'false');
                btn.className = isSelected
                    ? 'flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 bg-orange-500 text-white shadow-sm'
                    : 'flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 text-stone-700 hover:bg-orange-50 hover:text-orange-700';
            } else if (btn.closest('#mobile-category-sidebar')) {
                btn.className = isSelected
                    ? 'flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 bg-orange-500 text-white'
                    : 'flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 text-stone-700 hover:bg-orange-50 hover:text-orange-700';
            }
        });

        let visibleCount = 0;
        menuCards.forEach((card) => {
            const cardCat = (card.dataset.category || '').toLowerCase().trim();
            const matches = activeCategory === 'all' || cardCat === activeCategory;
            card.classList.toggle('hidden', !matches);
            if (matches) visibleCount += 1;
        });

        if (filterEmptyEl) {
            filterEmptyEl.classList.toggle('hidden', visibleCount > 0 || menuCards.length === 0);
        }
    }

    // Detail Modal
    function getRelatedMenus(currentMenu, limit = 4) {
        const currentId = Number(currentMenu.id);
        const sameCategory = menus.filter(
            (m) => Number(m.id) !== currentId && m.categoryKey === currentMenu.categoryKey
        );
        const otherCategories = menus.filter(
            (m) => Number(m.id) !== currentId && m.categoryKey !== currentMenu.categoryKey
        );
        return [...sameCategory, ...otherCategories].slice(0, limit);
    }

    function openDetailModal(menuId) {
        const menu = menuMap.get(Number(menuId));
        if (!menu || !detailModal) return;

        activeModalMenuId = Number(menu.id);

        if (modalCategory) modalCategory.textContent = menu.category || 'Menu';
        if (modalTitle) modalTitle.textContent = menu.name;
        if (modalPrice) modalPrice.textContent = formatPrice(menu.price);
        if (modalDescription) {
            modalDescription.textContent = menu.description || 'Freshly prepared to order.';
        }
        if (modalImage) {
            modalImage.src = menu.image_url || placeholderImage;
            modalImage.alt = menu.name;
            modalImage.onerror = () => {
                modalImage.onerror = null;
                modalImage.src = placeholderImage;
            };
        }
        if (modalAddBtn) {
            modalAddBtn.disabled = !menu.is_available;
            modalAddBtn.textContent = menu.is_available ? 'Add to Cart' : 'Unavailable';
            modalAddBtn.className = menu.is_available
                ? 'inline-flex w-full items-center justify-center rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-1'
                : 'inline-flex w-full cursor-not-allowed items-center justify-center rounded-xl bg-stone-300 px-4 py-2.5 text-sm font-semibold text-stone-500';
        }

        if (modalRelatedList) {
            const related = getRelatedMenus(menu, 4);
            if (related.length === 0) {
                modalRelatedList.innerHTML =
                    '<p class="col-span-full text-sm text-stone-500">No related suggestions available.</p>';
            } else {
                modalRelatedList.innerHTML = related
                    .map((item) => {
                        const imgSrc = escapeHtml(item.image_url || placeholderImage);
                        const itemName = escapeHtml(item.name);
                        const itemCat = escapeHtml(item.category || 'Menu');
                        const itemPrice = escapeHtml(formatPrice(item.price));
                        const disabledAttr = item.is_available ? '' : 'disabled';
                        const addClasses = item.is_available
                            ? 'bg-orange-500 text-white hover:bg-orange-600'
                            : 'cursor-not-allowed bg-stone-200 text-stone-500';

                        return `
                            <div class="flex items-center gap-3 rounded-xl border border-stone-200 p-2.5">
                                <img
                                    src="${imgSrc}"
                                    alt="${itemName}"
                                    class="h-14 w-14 shrink-0 rounded-lg bg-stone-100 object-cover"
                                />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-stone-900">${itemName}</p>
                                    <p class="text-xs text-stone-500">${itemCat} · <span class="font-semibold text-orange-600">${itemPrice}</span></p>
                                    <div class="mt-1.5 flex items-center gap-2">
                                        <button
                                            type="button"
                                            class="text-xs font-medium text-stone-700 underline-offset-2 hover:text-orange-600 hover:underline focus:outline-none"
                                            data-action="view-detail"
                                            data-menu-id="${Number(item.id)}"
                                        >
                                            Detail
                                        </button>
                                        <button
                                            type="button"
                                            ${disabledAttr}
                                            class="rounded-lg px-2.5 py-1 text-xs font-semibold transition focus:outline-none focus:ring-2 focus:ring-orange-500 ${addClasses}"
                                            data-action="add-to-cart"
                                            data-menu-id="${Number(item.id)}"
                                        >
                                            ${item.is_available ? 'Add' : 'Unavailable'}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        `;
                    })
                    .join('');
            }
        }

        detailModal.classList.remove('hidden');
        detailModal.classList.add('flex');
        detailModal.setAttribute('aria-hidden', 'false');
    }

    function closeDetailModal() {
        if (!detailModal) return;
        detailModal.classList.add('hidden');
        detailModal.classList.remove('flex');
        detailModal.setAttribute('aria-hidden', 'true');
        activeModalMenuId = null;
    }

    // Mobile Cart Modal
    function openMobileCartModal() {
        if (!mobileCartModal) return;
        mobileCartModal.classList.remove('hidden');
        mobileCartModal.classList.add('flex');
        mobileCartModal.setAttribute('aria-hidden', 'false');
        if (mobileCartTrigger) {
            mobileCartTrigger.setAttribute('aria-expanded', 'true');
        }
    }

    function closeMobileCartModal() {
        if (!mobileCartModal) return;
        mobileCartModal.classList.add('hidden');
        mobileCartModal.classList.remove('flex');
        mobileCartModal.setAttribute('aria-hidden', 'true');
        if (mobileCartTrigger) {
            mobileCartTrigger.setAttribute('aria-expanded', 'false');
        }
    }

    // Cart Rendering & State
    function renderCart() {
        saveCartToStorage(cart);

        const totalQty = cart.reduce((sum, item) => sum + item.quantity, 0);
        const totalPrice = cart.reduce((sum, item) => sum + item.price * item.quantity, 0);
        const hasItems = cart.length > 0;

        // Desktop sidebar & grid width
        if (desktopCartSidebar && menuGridColumn) {
            if (hasItems) {
                desktopCartSidebar.classList.remove('hidden');
                desktopCartSidebar.classList.add('lg:block');
                desktopCartSidebar.setAttribute('aria-hidden', 'false');
                menuGridColumn.classList.remove('lg:col-span-9', 'lg:col-span-12');
                menuGridColumn.classList.add('lg:col-span-6');
                if (menuCardsGrid) {
                    menuCardsGrid.classList.remove('xl:grid-cols-3');
                    menuCardsGrid.classList.add('xl:grid-cols-2');
                }
            } else {
                desktopCartSidebar.classList.add('hidden');
                desktopCartSidebar.classList.remove('lg:block');
                desktopCartSidebar.setAttribute('aria-hidden', 'true');
                menuGridColumn.classList.remove('lg:col-span-6', 'lg:col-span-12');
                menuGridColumn.classList.add('lg:col-span-9');
                if (menuCardsGrid) {
                    menuCardsGrid.classList.remove('xl:grid-cols-2');
                    menuCardsGrid.classList.add('xl:grid-cols-3');
                }
            }
        }

        // Mobile floating button
        if (mobileCartTrigger) {
            mobileCartTrigger.classList.toggle('hidden', !hasItems);
            mobileCartTrigger.classList.toggle('inline-flex', hasItems);
        }
        if (mobileCartBadge) {
            mobileCartBadge.textContent = String(totalQty);
        }
        if (!hasItems) {
            closeMobileCartModal();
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

            if (itemsEl) itemsEl.innerHTML = itemsHtml;
            if (qtyEl) qtyEl.textContent = String(totalQty);
            if (priceEl) priceEl.textContent = formatPrice(totalPrice);
            if (badgeEl) badgeEl.textContent = `${totalQty} ${totalQty === 1 ? 'item' : 'items'}`;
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

    async function submitOrderFrontendOnly() {
        if (cart.length === 0) return;
        if (!tableToken) {
            showToast('Open the menu using a table QR code to place an order.');
            return;
        }

        try {
            const response = await fetch('/orders', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({
                    table_token: tableToken,
                    items: cart.map((item) => ({ menu_id: item.id, quantity: item.quantity })),
                }),
            });
            const result = await response.json();
            if (!response.ok) {
                throw new Error(result.message || 'Could not place the order. Please try again.');
            }

            const tablePrefix = tableName ? ` for Table ${tableName}` : '';
            cart = [];
            renderCart();
            showToast(`Order ${result.order_number} placed${tablePrefix}.`);
        } catch (error) {
            showToast(error.message || 'Could not place the order. Please try again.');
        }
    }

    // Event Delegation
    root.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;

        const categoryBtn = target.closest('[data-category-filter]');
        if (categoryBtn) {
            applyCategoryFilter(categoryBtn.dataset.categoryFilter || 'all');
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

        const viewBtn = target.closest('[data-action="view-detail"]');
        if (viewBtn) {
            openDetailModal(viewBtn.dataset.menuId);
            return;
        }

        const addBtn = target.closest('[data-action="add-to-cart"]');
        if (addBtn) {
            addToCart(addBtn.dataset.menuId);
            return;
        }

        if (target.closest('#modal-add-to-cart') && activeModalMenuId !== null) {
            addToCart(activeModalMenuId);
            return;
        }

        if (target.closest('[data-modal-close]') || target.closest('[data-modal-backdrop]')) {
            closeDetailModal();
            return;
        }

        if (target.closest('#mobile-cart-trigger')) {
            openMobileCartModal();
            return;
        }

        if (target.closest('[data-mobile-cart-close]') || target.closest('[data-mobile-cart-backdrop]')) {
            closeMobileCartModal();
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
            submitOrderFrontendOnly();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        closeDetailModal();
        closeMobileCartModal();
        closeCategorySidebar();
    });

    // Initial render
    applyCategoryFilter('all');
    renderCart();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMenuApp);
} else {
    initMenuApp();
}
