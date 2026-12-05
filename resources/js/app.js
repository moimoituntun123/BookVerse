// JavaScript thuần, không cần thư viện, không kết nối DB.
document.addEventListener('DOMContentLoaded', () => {
    const checkoutQueue = document.querySelector('[data-checkout-queue]');
    if (checkoutQueue) {
        const retry = window.setTimeout(() => checkoutQueue.requestSubmit(), 1500);
        checkoutQueue.addEventListener('submit', () => {
            window.clearTimeout(retry);
            checkoutQueue.querySelector('button').disabled = true;
        });
    }

    document.querySelectorAll('[data-item-carousel]').forEach((carousel) => {
        const items = [...carousel.querySelectorAll('[data-carousel-item]')];
        const visibleCount = Number(carousel.dataset.visibleCount);
        const lastStart = items.length - visibleCount;
        const previous = carousel.querySelector('[data-carousel-prev]');
        const next = carousel.querySelector('[data-carousel-next]');
        const status = carousel.querySelector('[data-carousel-status]');
        let start = items.findIndex((item) => !item.hidden);

        const slide = (direction) => {
            const target = start + direction;
            if (target < 0 || target > lastStart) return;

            const visibleItems = items.slice(start, start + visibleCount);
            const animate = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const positions = animate
                ? new Map(visibleItems.map((item) => [item, item.getBoundingClientRect()]))
                : new Map();
            visibleItems.forEach((item) => item.getAnimations().forEach((animation) => animation.cancel()));

            const leaving = direction > 0 ? start : start + visibleCount - 1;
            const entering = direction > 0 ? target + visibleCount - 1 : target;
            items[leaving].hidden = true;
            items[entering].hidden = false;
            start = target;

            if (animate) {
                const nextItems = items.slice(start, start + visibleCount);
                const nextPositions = nextItems.map((item) => item.getBoundingClientRect());
                nextItems.forEach((item, index) => {
                    const from = positions.get(item);
                    const to = nextPositions[index];
                    const staysOnRow = from && Math.abs(from.top - to.top) < 1;
                    const distance = staysOnRow ? from.left - to.left : direction * 16;

                    item.animate(
                        [{ transform: `translateX(${distance}px)`, opacity: staysOnRow ? 1 : 0 }, { transform: 'none', opacity: 1 }],
                        { duration: 220, easing: 'ease-out' },
                    );
                });
            }

            previous.setAttribute('aria-disabled', String(start === 0));
            next.setAttribute('aria-disabled', String(start === lastStart));
            status.textContent = `Mục ${start + 1}–${start + visibleCount} / ${items.length}`;
        };

        previous.addEventListener('click', () => slide(-1));
        next.addEventListener('click', () => slide(1));
    });

    document.querySelectorAll('[data-book-gallery][data-autoplay-interval]').forEach((gallery) => {
        const images = [...gallery.querySelectorAll('[data-gallery-image]')];
        const thumbnails = [...gallery.querySelectorAll('[data-gallery-thumbnail]')];
        const interval = Number(gallery.dataset.autoplayInterval);
        if (images.length < 2 || !Number.isFinite(interval) || interval <= 0) return;

        let activeIndex = images.findIndex((image) => image.classList.contains('is-active'));
        let autoplayTimer;

        const showImage = (index) => {
            activeIndex = (index + images.length) % images.length;
            images.forEach((image, imageIndex) => {
                const isActive = imageIndex === activeIndex;
                image.classList.toggle('is-active', isActive);
                image.classList.toggle('opacity-100', isActive);
                image.classList.toggle('opacity-0', !isActive);
                image.setAttribute('aria-hidden', String(!isActive));
            });
            thumbnails.forEach((thumbnail, thumbnailIndex) => {
                const isActive = thumbnailIndex === activeIndex;
                thumbnail.setAttribute('aria-pressed', String(isActive));
                thumbnail.classList.toggle('border-[#d92768]', isActive);
                thumbnail.classList.toggle('border-transparent', !isActive);
            });
        };

        const stopAutoplay = () => {
            window.clearInterval(autoplayTimer);
            autoplayTimer = undefined;
        };
        const startAutoplay = () => {
            if (autoplayTimer || gallery.matches(':hover') || gallery.contains(document.activeElement)) return;
            autoplayTimer = window.setInterval(() => showImage(activeIndex + 1), interval);
        };

        gallery.querySelector('[data-gallery-prev]')?.addEventListener('click', () => showImage(activeIndex - 1));
        gallery.querySelector('[data-gallery-next]')?.addEventListener('click', () => showImage(activeIndex + 1));
        thumbnails.forEach((thumbnail, index) => {
            thumbnail.addEventListener('click', () => showImage(index));
        });

        gallery.addEventListener('mouseenter', stopAutoplay);
        gallery.addEventListener('mouseleave', startAutoplay);
        gallery.addEventListener('focusin', stopAutoplay);
        gallery.addEventListener('focusout', (event) => {
            if (!gallery.contains(event.relatedTarget)) startAutoplay();
        });

        startAutoplay();
    });

    const menuButton = document.querySelector('[data-menu-toggle]');
    const mobileMenu = document.querySelector('[data-mobile-menu]');
    if (menuButton && mobileMenu) {
        menuButton.addEventListener('click', () => {
            const visible = mobileMenu.classList.toggle('hidden');
            menuButton.setAttribute('aria-expanded', String(!visible));
        });
    }

    document.querySelectorAll('[data-book-variant-picker]').forEach((picker) => {
        const select = picker.querySelector('[data-variant-select]');
        const price = picker.querySelector('[data-variant-price]');
        const original = picker.querySelector('[data-variant-original]');
        const discount = picker.querySelector('[data-variant-discount]');
        const covers = picker.querySelectorAll('[data-variant-cover]');

        const updatePrice = () => {
            const option = select.selectedOptions[0];
            if (!option) return;

            const hasDiscount = Number(option.dataset.discount) > 0;
            price.textContent = option.dataset.price;
            original.textContent = option.dataset.original;
            original.hidden = !hasDiscount;
            discount.textContent = `-${option.dataset.discount}%`;
            discount.hidden = !hasDiscount;
            covers.forEach((cover) => { cover.textContent = option.dataset.cover; });
        };

        select.addEventListener('change', updatePrice);
        updatePrice();
    });

    document.querySelectorAll('[data-quantity-picker]').forEach((picker) => {
        const input = picker.querySelector('input[type="number"]');
        const minus = picker.querySelector('[data-qty-minus]');
        const plus = picker.querySelector('[data-qty-plus]');
        if (!input) return;
        const update = (direction) => {
            const val = Number.parseInt(input.value || '1', 10) || 1;
            input.value = String(Math.max(1, Math.min(20, val + direction)));
        };
        minus?.addEventListener('click', () => update(-1));
        plus?.addEventListener('click', () => update(1));
    });

    const contact = document.querySelector('[data-checkout-contact]');
    if (contact) {
        const fields = [...contact.querySelectorAll('input[name], textarea[name]')];
        const checkout = contact.dataset.checkoutContact;
        const saved = history.state?.shippingContact;
        if (saved?.checkout === checkout) {
            fields.forEach((field) => {
                if (typeof saved.values[field.name] === 'string') field.value = saved.values[field.name];
            });
        }
        // A voucher POST restores the form on the server. Keep edits across a refresh of this history entry too.
        const saveContact = () => {
            const values = Object.fromEntries(fields.map((field) => [field.name, field.value]));
            history.replaceState({ ...history.state, shippingContact: { checkout, values } }, '');
        };
        saveContact();
        contact.addEventListener('input', saveContact);
    }

    const couponForm = document.querySelector('[data-checkout-coupon]');
    if (couponForm) {
        const manualCode = couponForm.querySelector('[name="coupon"]');
        const choices = couponForm.querySelectorAll('[name="selected_coupon"]');
        manualCode.addEventListener('input', () => {
            if (manualCode.value.trim()) choices.forEach((choice) => { choice.checked = false; });
        });
        choices.forEach((choice) => choice.addEventListener('change', () => {
            if (choice.checked) manualCode.value = '';
        }));
    }

    const removeDialog = document.querySelector('[data-cart-remove-dialog]');
    if (removeDialog) {
        const message = removeDialog.querySelector('[data-cart-remove-message]');
        let pendingForm;

        document.querySelectorAll('[data-cart-remove]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                const { bookTitle, variantLabel } = form.dataset;
                const prompt = `Bạn có muốn xóa “${bookTitle}” (${variantLabel}) khỏi giỏ hàng không?`;
                if (typeof removeDialog.showModal !== 'function') {
                    if (!window.confirm(prompt)) event.preventDefault();
                    return;
                }

                event.preventDefault();
                if (removeDialog.open) return;

                pendingForm = form;
                message.textContent = prompt;
                removeDialog.returnValue = '';
                removeDialog.showModal();
            });
        });

        removeDialog.addEventListener('close', () => {
            const form = pendingForm;
            pendingForm = undefined;
            if (removeDialog.returnValue === 'confirm') form?.submit();
        });
    }

    document.querySelectorAll('[data-cart-summary]').forEach((cart) => {
        const items = [...cart.querySelectorAll('[data-cart-item]')];
        const checkboxes = [...cart.querySelectorAll('[data-cart-select]')];
        const selectAll = [...cart.querySelectorAll('[data-cart-select-all]')];
        const subtotalElement = cart.querySelector('[data-cart-subtotal]');
        const shippingElement = cart.querySelector('[data-cart-shipping]');
        const totalElement = cart.querySelector('[data-cart-total]');
        const freeShippingElement = cart.querySelector('[data-cart-free-shipping]');
        const checkoutButton = cart.querySelector('[data-cart-checkout]');
        const selectedInputs = cart.querySelector('[data-cart-selected-inputs]');
        const csrfToken = cart.dataset.csrfToken;
        const quantities = [...cart.querySelectorAll('[data-cart-quantity]')];
        const cartCounts = document.querySelectorAll('[data-cart-count]');
        const removeButtons = cart.querySelectorAll('[data-cart-remove] button');
        const savedQuantities = new Map(quantities.map((input) => [input, input.valueAsNumber]));
        const formatMoney = (amount) => `${new Intl.NumberFormat('vi-VN').format(amount)}đ`;
        let saveTimer;
        let saving = false;

        const updateSummary = () => {
            const hasPendingSave = saving || quantities.some((input) =>
                input.validity.valid && input.valueAsNumber !== savedQuantities.get(input));
            removeButtons.forEach((button) => { button.disabled = hasPendingSave; });
            let subtotal = 0;
            let selectedCount = 0;
            if (selectedInputs) selectedInputs.innerHTML = '';

            items.forEach((item) => {
                const checkbox = item.querySelector('[data-cart-select]');
                const quantity = item.querySelector('[data-cart-quantity]');
                const line = item.querySelector('[data-cart-line]');
                const price = Number(item.dataset.price) || 0;
                const itemQuantity = quantity.validity.valid ? quantity.valueAsNumber : savedQuantities.get(quantity);
                const amount = price * itemQuantity;

                if (line) line.textContent = formatMoney(amount);
                if (checkbox?.checked) {
                    subtotal += amount;
                    selectedCount += 1;
                    const slug = item.dataset.slug;
                    if (selectedInputs && slug) {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = `selected[${slug}]`;
                        input.value = String(itemQuantity);
                        selectedInputs.appendChild(input);
                    }
                }
            });

            const shipping = selectedCount === 0 || subtotal >= 250000 ? 0 : 30000;
            subtotalElement.textContent = formatMoney(subtotal);
            shippingElement.textContent = selectedCount === 0
                ? '0đ'
                : shipping === 0
                    ? 'Miễn phí'
                    : formatMoney(shipping);
            shippingElement.classList.toggle('text-green-600', selectedCount > 0 && shipping === 0);
            totalElement.textContent = formatMoney(subtotal + shipping);

            if (selectedCount === 0) {
                freeShippingElement.textContent = 'Chọn sản phẩm để tính tổng đơn hàng.';
                freeShippingElement.className = 'mt-6 rounded-lg bg-[#fff6f9] px-3.5 py-3 text-xs leading-5 text-[#9d536f]';
            } else if (subtotal >= 250000) {
                freeShippingElement.textContent = 'Đã đạt mức miễn phí vận chuyển!';
                freeShippingElement.className = 'mt-6 flex items-center gap-2 rounded-lg bg-green-50 px-3.5 py-3 text-xs font-medium text-green-700';
            } else {
                freeShippingElement.textContent = `Thêm ${formatMoney(250000 - subtotal)} để đạt mức miễn phí vận chuyển.`;
                freeShippingElement.className = 'mt-6 rounded-lg bg-[#fff6f9] px-3.5 py-3 text-xs leading-5 text-[#9d536f]';
            }

            const allSelected = checkboxes.length > 0 && checkboxes.every((checkbox) => checkbox.checked);
            selectAll.forEach((checkbox) => {
                checkbox.checked = allSelected;
                checkbox.indeterminate = selectedCount > 0 && selectedCount < checkboxes.length;
            });

            if (checkoutButton) {
                const hasInvalidQuantity = quantities.some((input) => !input.validity.valid);
                const canSubmit = selectedCount > 0 && !hasPendingSave && !hasInvalidQuantity;
                checkoutButton.disabled = !canSubmit;
                checkoutButton.classList.toggle('cursor-not-allowed', !canSubmit);
                checkoutButton.classList.toggle('opacity-60', !canSubmit);
                checkoutButton.title = selectedCount === 0
                    ? 'Vui lòng chọn ít nhất một sản phẩm'
                    : 'Tiếp tục thanh toán';
            }
        };

        checkboxes.forEach((checkbox) => checkbox.addEventListener('change', updateSummary));
        selectAll.forEach((checkbox) => {
            checkbox.addEventListener('change', () => {
                checkboxes.forEach((itemCheckbox) => {
                    itemCheckbox.checked = checkbox.checked;
                });
                updateSummary();
            });
        });
        const saveQuantities = async () => {
            clearTimeout(saveTimer);
            if (saving) return;

            saving = true;
            updateSummary();
            let input;
            while ((input = quantities.find((field) =>
                field.validity.valid && field.valueAsNumber !== savedQuantities.get(field)))) {
                const quantity = input.valueAsNumber;
                const status = input.parentElement.querySelector('[data-cart-quantity-status]');
                status.textContent = 'Đang cập nhật…';
                status.classList.remove('text-red-700');

                try {
                    const response = await fetch(input.dataset.updateUrl, {
                        method: 'PATCH',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ quantity }),
                        keepalive: true,
                    });
                    if (response.status !== 204) throw new Error('Cart update failed');

                    savedQuantities.set(input, quantity);
                    const count = [...savedQuantities.values()].reduce((total, value) => total + value, 0);
                    cartCounts.forEach((element) => { element.textContent = count; });
                    status.textContent = '';
                } catch {
                    if (input.valueAsNumber === quantity) input.value = savedQuantities.get(input);
                    status.textContent = 'Không thể cập nhật. Vui lòng thử lại.';
                    status.classList.add('text-red-700');
                    document.dispatchEvent(new CustomEvent('bookverse:notify', {
                        detail: { message: status.textContent, tone: 'error' },
                    }));
                }
            }
            saving = false;
            updateSummary();
        };

        quantities.forEach((input) => {
            input.addEventListener('input', () => {
                const status = input.parentElement.querySelector('[data-cart-quantity-status]');
                status.textContent = input.validity.valid ? '' : 'Nhập số nguyên từ 1 đến 20.';
                status.classList.toggle('text-red-700', !input.validity.valid);
                updateSummary();
                clearTimeout(saveTimer);
                saveTimer = setTimeout(saveQuantities, 350);
            });
            input.addEventListener('change', saveQuantities);
        });

        updateSummary();
    });

    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        const field = btn.closest('.auth-input-wrap')?.querySelector('input');
        if (!field) return;
        btn.addEventListener('click', () => {
            field.type = field.type === 'password' ? 'text' : 'password';
            btn.setAttribute('aria-label', field.type === 'password' ? 'Hiện mật khẩu' : 'Ẩn mật khẩu');
        });
    });

});
