let toastTimer;
let addingToCart = false;

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const field = document.getElementById(button.dataset.passwordToggle);
    const icon = button.querySelector('i');
    button.hidden = false;
    button.addEventListener('click', () => {
        const show = field.type === 'password';
        field.type = show ? 'text' : 'password';
        button.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
        icon.classList.toggle('bi-eye', !show);
        icon.classList.toggle('bi-eye-slash', show);
    });
});

function showToast(message) {
    const toast = document.querySelector('[data-toast]');
    toast.textContent = message;
    toast.classList.add('visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('visible'), 3500);
}

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!form.hasAttribute('data-add-cart') || !window.fetch) {
        return;
    }

    event.preventDefault();
    if (addingToCart) {
        return;
    }

    const button = form.querySelector('button');
    addingToCart = true;
    button.disabled = true;

    try {
        const result = await fetch(form.action, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body: new FormData(form),
        });
        if (result.status === 419) {
            showToast('Phiên làm việc đã hết hạn. Hãy tải lại trang.');
            return;
        }

        const data = await result.json();
        if (!result.ok) {
            showToast(data.errors?.quantity?.[0] ?? 'Không thể cập nhật giỏ hàng.');
            return;
        }

        document.querySelectorAll('[data-cart-count]').forEach((badge) => { badge.textContent = data.count; });
        showToast(data.message);
    } catch {
        showToast('Không thể kết nối. Hãy thử lại.');
    } finally {
        addingToCart = false;
        button.disabled = false;
    }
});

const shippingAddress = document.querySelector('[data-shipping-address]');
if (shippingAddress) {
    const province = shippingAddress.querySelector('#province_code');
    const ward = shippingAddress.querySelector('#ward_code');
    const status = shippingAddress.querySelector('#ward-status');
    const retry = shippingAddress.querySelector('[data-retry-wards]');
    const wardPrompt = 'Chọn địa phương';
    let pendingWards;

    async function loadWards() {
        pendingWards?.abort();
        retry.hidden = true;
        status.textContent = '';
        ward.classList.remove('is-invalid');
        ward.replaceChildren(new Option(province.value ? wardPrompt : 'Chọn tỉnh trước', ''));
        if (!province.value) {
            ward.removeAttribute('aria-busy');
            return;
        }

        const request = new AbortController();
        pendingWards = request;
        ward.setAttribute('aria-busy', 'true');
        status.textContent = 'Đang tải danh sách…';
        try {
            const url = province.dataset.wardsUrl.replace('__province__', encodeURIComponent(province.value));
            const response = await fetch(url, { signal: request.signal, headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Ward list unavailable');
            const options = await response.json();
            if (request.signal.aborted) return;
            ward.append(...options.map(({ code, name }) => new Option(name, code)));
            status.textContent = '';
        } catch {
            if (request.signal.aborted) return;
            status.textContent = 'Chưa tải được danh sách địa phương.';
            retry.hidden = false;
        } finally {
            if (!request.signal.aborted) ward.removeAttribute('aria-busy');
        }
    }

    province.addEventListener('change', loadWards);
    retry.addEventListener('click', loadWards);
}

const confirmModal = document.getElementById('confirm-action');
let pendingForm;
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!form.dataset.confirm) return;
    if (!window.bootstrap || !confirmModal) {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        return;
    }
    event.preventDefault();
    pendingForm = form;
    confirmModal.querySelector('[data-confirm-message]').textContent = form.dataset.confirm;
    bootstrap.Modal.getOrCreateInstance(confirmModal).show();
});
confirmModal?.querySelector('[data-confirm-submit]')?.addEventListener('click', () => {
    if (pendingForm) HTMLFormElement.prototype.submit.call(pendingForm);
});

document.querySelector('[data-catalog-sort]')?.addEventListener('change', (event) => event.target.form.requestSubmit());
document.querySelectorAll('[data-gallery-thumb]').forEach((button) => {
    button.addEventListener('click', () => {
        const main = document.querySelector('[data-gallery-main]');
        if (!main) return;
        main.src = button.dataset.galleryThumb;
        document.querySelectorAll('[data-gallery-thumb]').forEach((thumb) => thumb.setAttribute('aria-pressed', String(thumb === button)));
    });
});

const searchForm = document.querySelector('[data-search]');
if (searchForm && window.fetch) {
    const input = searchForm.querySelector('input[type=search]');
    const suggestions = searchForm.querySelector('.search-suggestions');
    let timer;
    let controller;
    function hideSuggestions() {
        clearTimeout(timer);
        controller?.abort();
        suggestions.hidden = true;
        suggestions.replaceChildren();
    }
    input.addEventListener('input', () => {
        hideSuggestions();
        const term = input.value.trim();
        if (term.length < 2) return;
        timer = setTimeout(async () => {
            controller = new AbortController();
            const url = new URL(searchForm.dataset.search);
            url.searchParams.set('q', term);
            try {
                const response = await fetch(url, { signal: controller.signal, headers: { Accept: 'application/json' } });
                if (!response.ok) return;
                const items = await response.json();
                if (input.value.trim() !== term || !items.length) return;
                suggestions.replaceChildren(...items.map((item) => {
                    const link = document.createElement('a');
                    link.href = item.url;
                    const image = document.createElement('img');
                    image.src = item.image;
                    image.alt = '';
                    const label = document.createElement('span');
                    label.textContent = item.name;
                    const type = document.createElement('small');
                    type.textContent = item.type;
                    label.append(type);
                    link.append(image, label);
                    return link;
                }));
                suggestions.hidden = false;
            } catch {}
        }, 220);
    });
    searchForm.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            hideSuggestions();
            input.focus();
        } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            const items = Array.from(suggestions.querySelectorAll('a'));
            if (suggestions.hidden || !items.length) return;
            event.preventDefault();
            const current = items.indexOf(document.activeElement);
            const next = event.key === 'ArrowDown' ? current + 1 : current - 1;
            (items[next] ?? (event.key === 'ArrowDown' ? items[0] : input)).focus();
        }
    });
    document.addEventListener('pointerdown', (event) => {
        if (!searchForm.contains(event.target)) hideSuggestions();
    });
}

document.querySelectorAll('.mega-menu, .workspace-menu').forEach((menu) => {
    menu.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
    document.addEventListener('pointerdown', (event) => {
        if (menu.open && !menu.contains(event.target)) menu.open = false;
    });
});


const catalogDisclosure = document.querySelector('[data-catalog-filters]');
if (catalogDisclosure && window.matchMedia) {
    const narrow = window.matchMedia('(max-width: 760px)');
    const syncFilterState = () => { catalogDisclosure.open = !narrow.matches || !!catalogDisclosure.querySelector('[aria-invalid="true"]'); };
    syncFilterState();
    narrow.addEventListener('change', syncFilterState);
}

const storeHeader = document.querySelector('.storefront .site-header');
if (storeHeader && window.ResizeObserver) {
    const updateHeaderHeight = () => {
        document.documentElement.style.setProperty('--store-header-height', `${storeHeader.offsetHeight}px`);
    };
    updateHeaderHeight();
    new ResizeObserver(updateHeaderHeight).observe(storeHeader);
}

document.querySelectorAll('[data-campaign-carousel]').forEach((campaignCarousel) => {
    if (!window.bootstrap?.Carousel) return;
    const carousel = window.bootstrap.Carousel.getOrCreateInstance(campaignCarousel, { pause: false });
    const rotationButton = campaignCarousel.querySelector('[data-campaign-rotation]');
    const rotationIcon = rotationButton.querySelector('i');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let automatic = !reducedMotion.matches;

    const syncRotation = () => {
        const focus = document.activeElement;
        const browsingSlides = focus !== rotationButton && campaignCarousel.contains(focus) && focus.matches(':focus-visible');

        if (automatic && !browsingSlides && !document.hidden) {
            carousel.cycle();
        } else {
            carousel.pause();
        }
        rotationButton.setAttribute('aria-pressed', String(automatic));
        rotationButton.title = automatic ? 'Tạm dừng chuyển banner' : 'Bật tự chuyển banner';
        rotationIcon.className = automatic ? 'bi bi-pause-fill' : 'bi bi-play-fill';
    };

    rotationButton.addEventListener('click', () => {
        automatic = !automatic;
        syncRotation();
    });
    campaignCarousel.addEventListener('focusin', syncRotation);
    campaignCarousel.addEventListener('focusout', () => queueMicrotask(syncRotation));
    document.addEventListener('visibilitychange', syncRotation);
    reducedMotion.addEventListener('change', (event) => {
        if (event.matches) automatic = false;
        syncRotation();
    });

    rotationButton.hidden = false;
    syncRotation();
});

const priceFilter = document.querySelector('[data-price-filter]');
priceFilter?.addEventListener('change', (event) => {
    if (event.target.name === 'price_range') {
        priceFilter.querySelectorAll('input[type=number]').forEach((input) => { input.value = ''; });
    }
});
priceFilter?.addEventListener('input', (event) => {
    if (event.target.type !== 'number') return;
    const selected = priceFilter.querySelector('input[type=radio]:checked');
    if (selected) selected.checked = false;
});

const brandFilter = document.querySelector('[data-brand-filter]');
if (brandFilter) {
    const search = brandFilter.querySelector('input[type=search]');
    const more = brandFilter.querySelector('[data-brand-more]');
    const empty = brandFilter.querySelector('[data-brand-empty]');
    const options = [...brandFilter.querySelectorAll('[data-brand-name]')];
    const normalize = (text) => text.toLocaleLowerCase('vi').normalize('NFD').replace(/\p{Diacritic}/gu, '').replace(/đ/g, 'd');
    let expanded = false;

    const renderBrands = () => {
        const term = normalize(search.value.trim());
        options.forEach((option, index) => {
            const matches = term ? normalize(option.dataset.brandName).includes(term) : expanded || index < 5;
            option.hidden = !matches && !option.querySelector('input').checked;
        });
        empty.hidden = options.some((option) => !option.hidden);
        more.hidden = !!term || options.length <= 5;
        more.textContent = expanded ? 'Thu gọn' : 'Xem thêm';
        more.setAttribute('aria-expanded', String(expanded));
    };

    search.hidden = false;
    search.addEventListener('input', renderBrands);
    brandFilter.addEventListener('change', renderBrands);
    more.addEventListener('click', () => {
        expanded = !expanded;
        renderBrands();
    });
    renderBrands();
}

const productInfo = document.querySelector('[data-product-info]');
if (productInfo) {
    const sizeControl = productInfo.querySelector('.catalog-text-size');
    const sizeButtons = sizeControl.querySelectorAll('[data-product-font]');
    sizeControl.hidden = false;
    sizeButtons.forEach((button) => {
        button.addEventListener('click', () => {
            productInfo.dataset.fontSize = button.dataset.productFont;
            sizeButtons.forEach((option) => option.setAttribute('aria-pressed', String(option === button)));
        });
    });

    const links = [...productInfo.querySelectorAll('.catalog-info-nav a')];
    const markCurrentSection = () => {
        const current = links.find((link) => link.hash === window.location.hash) || links[0];
        links.forEach((link) => {
            if (link === current) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        });
    };
    markCurrentSection();
    window.addEventListener('hashchange', markCurrentSection);
}

const summaryForm = document.querySelector('[data-consultation-summary]');
if (summaryForm) {
    const button = summaryForm.querySelector('button');
    const status = summaryForm.querySelector('[role="status"]');
    summaryForm.addEventListener('submit', () => {
        button.disabled = true;
        status.hidden = false;
    });
    window.addEventListener('pageshow', () => {
        button.disabled = false;
        status.hidden = true;
    });
}
