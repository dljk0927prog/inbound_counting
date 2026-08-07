(function () {
    var i18n = window.APP_I18N || {};
    var appBase = window.APP_BASE || '/inbound_counting';
    var LIST_SEP = '\u00B7';

    function apiUrl(path) {
        var p = path.charAt(0) === '/' ? path : '/' + path;
        return (appBase === '' ? '' : appBase) + p;
    }

    function t(key) {
        return i18n[key] || key;
    }

    function featureEnabled(name) {
        var flags = window.APP_FEATURES || {};
        return flags[name] !== false;
    }

    function getTheme() {
        return document.documentElement.getAttribute('data-theme') || 'light';
    }

    function setTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('pi_theme', theme);
        var btn = document.getElementById('theme-toggle');
        if (btn) {
            var isDark = theme === 'dark';
            btn.textContent = isDark ? '☀️' : '🌙';
            btn.title = isDark ? t('theme_light') : t('theme_dark');
            btn.classList.toggle('active', isDark);
            btn.setAttribute('aria-label', btn.title);
        }
    }

    function initTheme() {
        var btn = document.getElementById('theme-toggle');
        if (btn) {
            setTheme(getTheme());
            btn.addEventListener('click', function () {
                setTheme(getTheme() === 'dark' ? 'light' : 'dark');
            });
        }
    }

    function setLayoutFullscreen(on) {
        document.documentElement.classList.toggle('layout-fullscreen', on);
        localStorage.setItem('pi_fullscreen', on ? '1' : '0');
        var btn = document.getElementById('fullscreen-toggle');
        if (btn) {
            btn.classList.toggle('active', on);
            btn.title = on ? t('fullscreen_exit') : t('fullscreen_enter');
            btn.setAttribute('aria-label', btn.title);
        }
    }

    function isBrowserFullscreen() {
        return !!(document.fullscreenElement || document.webkitFullscreenElement);
    }

    function initFullscreen() {
        var btn = document.getElementById('fullscreen-toggle');
        if (!btn) return;

        var layoutOn = localStorage.getItem('pi_fullscreen') === '1';
        setLayoutFullscreen(layoutOn);

        btn.addEventListener('click', function () {
            var root = document.documentElement;
            if (!isBrowserFullscreen()) {
                var req = root.requestFullscreen || root.webkitRequestFullscreen;
                if (req) {
                    Promise.resolve(req.call(root)).catch(function () {
                        setLayoutFullscreen(!document.documentElement.classList.contains('layout-fullscreen'));
                    });
                } else {
                    setLayoutFullscreen(!document.documentElement.classList.contains('layout-fullscreen'));
                }
            } else {
                var exit = document.exitFullscreen || document.webkitExitFullscreen;
                if (exit) exit.call(document);
                else setLayoutFullscreen(false);
            }
        });

        function onFsChange() {
            var on = isBrowserFullscreen();
            btn.classList.toggle('active', on || localStorage.getItem('pi_fullscreen') === '1');
            if (!on && localStorage.getItem('pi_fullscreen') !== '1') {
                btn.classList.remove('active');
            }
        }
        document.addEventListener('fullscreenchange', onFsChange);
        document.addEventListener('webkitfullscreenchange', onFsChange);
    }

    function initLang() {
        var sel = document.getElementById('lang-select');
        if (!sel) return;
        sel.addEventListener('change', function () {
            var url = new URL(window.location.href);
            url.searchParams.set('lang', sel.value);
            window.location.href = url.toString();
        });
    }

    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-toggle-password'));
            if (!input) return;
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? t('hide_password') : t('show_password');
        });
    });

    document.querySelectorAll('[data-modal-open]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.getAttribute('data-modal-open');
            var el = document.getElementById(id);
            if (!el) return;
            if (id === 'inbound-modal') {
                var form = document.getElementById('inbound-form');
                if (form) {
                    form.reset();
                    form.querySelector('[name="action"]').value = 'create';
                    form.querySelector('[name="id"]').value = '';
                    resetInboundPhotoUpload();
                    setInboundPhotoRequired(false);
                    var entryDate = form.querySelector('[name="entry_date"]');
                    if (entryDate && !entryDate.value) {
                        entryDate.value = new Date().toISOString().slice(0, 10);
                    }
                    var boxQty = form.querySelector('[name="box_quantity"]');
                    if (boxQty) boxQty.value = '1';
                    var title = document.getElementById('form-title');
                    if (title) title.textContent = t('new_inbound');
                }
            }
            el.classList.add('open');
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var modal = btn.closest('.modal-backdrop');
            if (modal) modal.classList.remove('open');
        });
    });

    document.querySelectorAll('.modal-backdrop').forEach(function (backdrop) {
        backdrop.addEventListener('click', function (e) {
            if (e.target === backdrop) backdrop.classList.remove('open');
        });
    });

    document.querySelectorAll('[data-edit-user]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var form = document.getElementById('user-form');
            if (!form) return;
            form.querySelector('[name="id"]').value = btn.dataset.id;
            form.querySelector('[name="username"]').value = btn.dataset.username;
            form.querySelector('[name="email"]').value = btn.dataset.email;
            form.querySelector('[name="role"]').value = btn.dataset.role;
            form.querySelector('[name="password"]').value = '';
            var title = document.getElementById('user-form-title');
            if (title) title.textContent = t('edit_user');
            document.getElementById('user-modal').classList.add('open');
        });
    });

    document.querySelectorAll('[data-edit-inbound]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var form = document.getElementById('inbound-form');
            if (!form) return;
            form.querySelector('[name="action"]').value = 'update';
            form.querySelector('[name="id"]').value = btn.dataset.id;
            form.querySelector('[name="entry_date"]').value = btn.dataset.entryDate;
            form.querySelector('[name="product_name"]').value = btn.dataset.productName;
            form.querySelector('[name="entry_order_no"]').value = btn.dataset.entryOrderNo;
            form.querySelector('[name="total_quantity"]').value = btn.dataset.totalQuantity;
            var boxQtyField = form.querySelector('[name="box_quantity"]');
            if (boxQtyField) boxQtyField.value = btn.dataset.boxQuantity || '0';
            var photoPath = btn.dataset.photoPath || '';
            showInboundPhotoPreview(photoPath);
            setInboundPhotoRequired(false);
            var title = document.getElementById('form-title');
            if (title) title.textContent = t('edit_inbound');
            document.getElementById('inbound-modal').classList.add('open');
        });
    });

    document.querySelectorAll('form').forEach(function (form) {
        var confirmBtn = form.querySelector('[data-confirm]');
        if (!confirmBtn) return;
        form.addEventListener('submit', function (e) {
            var key = confirmBtn.getAttribute('data-confirm');
            if (key && !confirm(t(key))) e.preventDefault();
        });
    });

    document.querySelectorAll('a[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            var key = el.getAttribute('data-confirm');
            if (key && !confirm(t(key))) e.preventDefault();
        });
    });

    function pad2(n) {
        return (n < 10 ? '0' : '') + n;
    }

    function formatElapsed(ms) {
        var s = Math.floor(ms / 1000);
        if (s < 0) s = 0;
        var h = Math.floor(s / 3600);
        var m = Math.floor((s % 3600) / 60);
        var sec = s % 60;
        if (h > 0) {
            return h + ':' + pad2(m) + ':' + pad2(sec);
        }
        return pad2(m) + ':' + pad2(sec);
    }

    function ensureFormCsrf(form) {
        if (!form || !window.APP_CSRF) return;
        var existing = form.querySelector('input[name="csrf_token"]');
        if (existing) {
            existing.value = window.APP_CSRF;
            return;
        }
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'csrf_token';
        input.value = window.APP_CSRF;
        form.appendChild(input);
    }

    function submitStartCount(inboundId, barcode) {
        var form = document.getElementById('start-count-form');
        if (!form) return;
        var idIn = document.getElementById('start_inbound_id');
        var bcIn = document.getElementById('start_barcode');
        if (idIn) idIn.value = inboundId || '';
        if (bcIn) bcIn.value = barcode || '';
        ensureFormCsrf(form);
        form.submit();
    }

    var rowTimerInterval = null;

    function rowTimerElapsedSec(el) {
        var now = Date.now();
        var base = parseInt(el.getAttribute('data-elapsed-base'), 10);
        var syncMs = parseInt(el.getAttribute('data-sync-ms'), 10);
        var startMs = parseInt(el.getAttribute('data-start-ms'), 10);
        if (isNaN(base)) base = 0;

        // 优先：服务端渲染时的已用秒数 + 本机经过时间（线上最稳）
        if (!isNaN(syncMs) && syncMs > 0) {
            return base + Math.max(0, Math.floor((now - syncMs) / 1000));
        }
        if (!isNaN(startMs) && startMs > 0) {
            return Math.max(0, Math.floor((now - startMs) / 1000));
        }

        return base;
    }

    function initRowTimers() {
        function tick() {
            document.querySelectorAll('.row-timer').forEach(function (el) {
                el.textContent = formatElapsed(rowTimerElapsedSec(el) * 1000);
            });
        }
        tick();
        if (rowTimerInterval) clearInterval(rowTimerInterval);
        rowTimerInterval = setInterval(tick, 1000);
    }

    function bootRowTimers() {
        if (!featureEnabled('autoTimer')) return;
        initRowTimers();
    }

    function currentTimeInputValue() {
        var now = new Date();
        return pad2(now.getHours()) + ':' + pad2(now.getMinutes());
    }

    function setInboundPhotoPreview(src) {
        var zone = document.getElementById('inbound-photo-zone');
        var img = document.getElementById('inbound-photo-img');
        if (!zone || !img) return;
        if (!src) {
            img.hidden = true;
            img.removeAttribute('src');
            img.removeAttribute('data-lightbox-src');
            zone.classList.remove('has-image');
            return;
        }
        img.src = src;
        img.dataset.lightboxSrc = src;
        img.hidden = false;
        zone.classList.add('has-image');
    }

    function setInboundPhotoRequired(required) {
        var photoInput = document.getElementById('inbound_photo');
        if (photoInput) photoInput.required = !!required;
    }

    function resetInboundPhotoUpload() {
        var photoInput = document.getElementById('inbound_photo');
        if (photoInput) photoInput.value = '';
        setInboundPhotoPreview('');
    }

    function showInboundPhotoPreview(path) {
        if (!path) {
            resetInboundPhotoUpload();
            return;
        }
        var url = path.indexOf('/') === 0 ? path : apiUrl('/uploads/' + path);
        setInboundPhotoPreview(url);
    }

    function initInboundFormExtras() {
        var photoInput = document.getElementById('inbound_photo');
        if (!photoInput) return;
        photoInput.addEventListener('change', function () {
            if (!photoInput.files || !photoInput.files[0]) {
                setInboundPhotoPreview('');
                return;
            }
            var reader = new FileReader();
            reader.onload = function (e) {
                setInboundPhotoPreview(e.target.result);
            };
            reader.readAsDataURL(photoInput.files[0]);
        });
    }

    function finishQtyStorageKey(countId) {
        return 'pi_count_qty_' + countId;
    }

    function fillFinishCountForm(btn) {
        var idIn = document.getElementById('finish_count_id');
        var pauseId = document.getElementById('pause_count_id');
        var meta = document.getElementById('finish-form-meta');
        var qty = document.getElementById('finish_total_counted');
        var remarks = document.getElementById('finish_remarks');
        var startTime = document.getElementById('finish_start_time');
        var finishTime = document.getElementById('finish_finish_time');
        var countId = btn.dataset.id || '';
        if (idIn) idIn.value = countId;
        if (pauseId) pauseId.value = countId;
        if (meta) {
            meta.textContent = formatStartCountMeta({
                order: btn.dataset.order || '',
                product: btn.dataset.product || '',
                boxQuantity: btn.dataset.boxQuantity || ''
            });
        }
        if (!featureEnabled('autoTimer')) {
            if (startTime) startTime.value = btn.dataset.start || currentTimeInputValue();
            if (finishTime) finishTime.value = btn.dataset.finish || currentTimeInputValue();
        }
        if (qty) {
            if (btn.getAttribute('data-keep-qty') === '1') {
                qty.value = btn.getAttribute('data-total') || '0';
            } else {
                var draft = countId ? sessionStorage.getItem(finishQtyStorageKey(countId)) : null;
                qty.value = draft !== null ? draft : '';
            }
        }
        if (remarks) {
            remarks.value = btn.getAttribute('data-remarks') || '';
        }
    }

    var finishQtyInput = document.getElementById('finish_total_counted');
    if (finishQtyInput) {
        finishQtyInput.addEventListener('input', function () {
            var idIn = document.getElementById('finish_count_id');
            if (!idIn || !idIn.value) return;
            sessionStorage.setItem(finishQtyStorageKey(idIn.value), finishQtyInput.value);
        });
    }
    var finishForm = document.getElementById('finish-form');
    if (finishForm) {
        finishForm.addEventListener('submit', function () {
            var idIn = document.getElementById('finish_count_id');
            if (idIn && idIn.value) {
                sessionStorage.removeItem(finishQtyStorageKey(idIn.value));
            }
        });
    }

    document.querySelectorAll('[data-finish-count]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            fillFinishCountForm(btn);
            var modal = document.getElementById('finish-modal');
            if (modal) modal.classList.add('open');
        });
    });

    var btnPauseCount = document.getElementById('btn-pause-count');
    if (btnPauseCount) {
        btnPauseCount.addEventListener('click', function () {
            var pauseForm = document.getElementById('pause-count-form');
            var pauseId = document.getElementById('pause_count_id');
            var pauseQty = document.getElementById('pause_total_counted');
            var pauseRemarks = document.getElementById('pause_remarks');
            var finishId = document.getElementById('finish_count_id');
            var qty = document.getElementById('finish_total_counted');
            var remarks = document.getElementById('finish_remarks');
            if (!qty || qty.value.trim() === '') {
                alert(t('count_pause_qty_required'));
                qty && qty.focus();
                return;
            }
            if (pauseForm && pauseId && finishId) {
                pauseId.value = finishId.value;
                if (pauseQty) pauseQty.value = qty.value.trim();
                if (pauseRemarks) pauseRemarks.value = remarks ? remarks.value : '';
                sessionStorage.setItem(finishQtyStorageKey(finishId.value), qty.value.trim());
                ensureFormCsrf(pauseForm);
                pauseForm.submit();
            }
        });
    }

    document.querySelectorAll('[data-edit-count]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var form = document.getElementById('count-form');
            if (!form) return;
            form.querySelector('[name="id"]').value = btn.dataset.id;
            var orderEl = document.getElementById('edit_order_no');
            var productEl = document.getElementById('edit_product_name');
            if (orderEl) orderEl.value = btn.dataset.order;
            if (productEl) productEl.value = btn.dataset.product;
            var countDateEl = document.getElementById('count_date');
            var startEl = document.getElementById('start_time');
            var editStartEl = document.getElementById('edit_start_time');
            var editFinishEl = document.getElementById('edit_finish_time');
            var finishEl = document.getElementById('finish_time');
            var counterEl = document.getElementById('counter_name');
            if (countDateEl) countDateEl.value = btn.dataset.countDate;
            if (!featureEnabled('autoTimer')) {
                if (editStartEl) editStartEl.value = btn.dataset.start || '';
                if (editFinishEl) editFinishEl.value = btn.dataset.finish || '';
            } else {
                var ranges = btn.dataset.timeRanges || '';
                if (startEl) startEl.value = ranges;
                if (finishEl) {
                    finishEl.value = '';
                    var finishWrap = finishEl.closest('.form-group');
                    if (finishWrap) finishWrap.style.display = 'none';
                }
                if (startEl) {
                    var startLabel = startEl.closest('.form-group');
                    if (startLabel) {
                        var lbl = startLabel.querySelector('label');
                        if (lbl) lbl.textContent = t('time_col');
                    }
                }
            }
            if (counterEl) counterEl.value = btn.dataset.counter;
            var boxQtyEl = document.getElementById('edit_box_quantity');
            if (boxQtyEl) boxQtyEl.value = btn.dataset.boxQuantity || '0';
            form.querySelector('[name="total_counted"]').value = btn.dataset.total;
            var remarksField = form.querySelector('[name="remarks"]');
            if (remarksField) remarksField.value = btn.dataset.remarks || '';
            document.getElementById('count-modal').classList.add('open');
        });
    });

    document.querySelectorAll('[data-edit-admin-count]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var form = document.getElementById('admin-count-form');
            if (!form) return;
            form.querySelector('[name="id"]').value = btn.dataset.id;
            var orderEl = document.getElementById('admin_edit_order_no');
            var productEl = document.getElementById('admin_edit_product_name');
            if (orderEl) orderEl.value = btn.dataset.order;
            if (productEl) productEl.value = btn.dataset.product;
            var countDateEl = document.getElementById('admin_count_date');
            var startEl = document.getElementById('admin_start_time');
            var finishEl = document.getElementById('admin_finish_time');
            var counterEl = document.getElementById('admin_counter_name');
            if (countDateEl) countDateEl.value = btn.dataset.countDate;
            if (startEl) startEl.value = btn.dataset.start;
            if (finishEl) finishEl.value = btn.dataset.finish;
            if (counterEl) counterEl.value = btn.dataset.counter;
            form.querySelector('[name="total_counted"]').value = btn.dataset.total;
            form.querySelector('[name="remarks"]').value = btn.dataset.remarks;
            var title = document.getElementById('admin-count-form-title');
            if (title) title.textContent = t('edit_count');
            document.getElementById('admin-count-modal').classList.add('open');
        });
    });

    document.querySelectorAll('.auto-filter-form').forEach(function (form) {
        var filterSelect = form.querySelector('[name="filter"]');
        var dateFieldWrap = form.querySelector('.filter-date-field');
        var dateInput = form.querySelector('[name="filter_date"]');
        var searchInput = form.querySelector('[name="q"]');
        var debounceTimer;

        function submitFilter() {
            form.requestSubmit ? form.requestSubmit() : form.submit();
        }

        function syncDateField() {
            if (!dateFieldWrap || !filterSelect) return;
            dateFieldWrap.style.display = filterSelect.value === 'date' ? 'block' : 'none';
        }

        if (filterSelect) {
            syncDateField();
            filterSelect.addEventListener('change', function () {
                syncDateField();
                if (filterSelect.value !== 'date') {
                    submitFilter();
                }
            });
        }

        if (dateInput) {
            dateInput.addEventListener('change', function () {
                if (filterSelect && filterSelect.value === 'date' && dateInput.value) {
                    submitFilter();
                }
            });
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(submitFilter, 400);
            });
        }
    });

    function initPhotoLightbox() {
        if (!featureEnabled('photo')) return;
        var lightbox = document.getElementById('photo-lightbox');
        var img = document.getElementById('photo-lightbox-img');
        if (!lightbox || !img) return;

        function openLightbox(src, alt) {
            img.classList.remove('loaded');
            img.src = src;
            img.alt = alt || '';
            lightbox.classList.add('open');
            lightbox.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            if (img.complete) {
                requestAnimationFrame(function () { img.classList.add('loaded'); });
            } else {
                img.onload = function () {
                    img.classList.add('loaded');
                };
            }
            requestAnimationFrame(function () {
                requestAnimationFrame(function () { img.classList.add('loaded'); });
            });
        }

        function closeLightbox() {
            lightbox.classList.remove('open');
            lightbox.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            img.classList.remove('loaded');
            setTimeout(function () {
                if (!lightbox.classList.contains('open')) {
                    img.src = '';
                }
            }, 450);
        }

        document.addEventListener('click', function (e) {
            var trigger = e.target.closest('[data-lightbox-src]');
            if (trigger) {
                e.preventDefault();
                var src = trigger.getAttribute('data-lightbox-src');
                var thumb = trigger.querySelector('img');
                openLightbox(src, thumb ? thumb.alt : '');
                return;
            }
            var previewImg = e.target.closest('.photo-preview img, .photo-upload-img[data-lightbox-src]');
            if (previewImg && previewImg.src) {
                e.preventDefault();
                var src = previewImg.getAttribute('data-lightbox-src') || previewImg.src;
                openLightbox(src, previewImg.alt || '');
            }
        });

        lightbox.querySelectorAll('[data-lightbox-close]').forEach(function (el) {
            el.addEventListener('click', closeLightbox);
        });
        var closeBtn = document.getElementById('photo-lightbox-close');
        if (closeBtn) closeBtn.addEventListener('click', closeLightbox);

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && lightbox.classList.contains('open')) {
                closeLightbox();
            }
        });
    }

    function showScanError(msg) {
        var el = document.getElementById('scan-error');
        if (!el) return;
        if (!msg) {
            el.style.display = 'none';
            el.textContent = '';
            return;
        }
        el.textContent = msg;
        el.style.display = 'block';
    }

    var startCountDraft = null;
    var manualAcIndex = -1;

    function looksLikeBarcode(code) {
        return /^PI\d{8}$/i.test((code || '').trim());
    }

    function formatStartCountMeta(inbound) {
        var order = inbound.entry_order_no || inbound.order || '';
        var product = inbound.product_name || inbound.product || '';
        var parts = order + (order && product ? LIST_SEP + ' ' : '') + product;
        var boxQty = inbound.box_quantity;
        if (boxQty === undefined || boxQty === null) {
            boxQty = inbound.boxQuantity;
        }
        if (boxQty !== undefined && boxQty !== null && boxQty !== '') {
            parts += (parts ? LIST_SEP + ' ' : '') + t('box_quantity') + ': ' + boxQty;
        }
        return parts;
    }

    function openStartCountModal(inbound) {
        startCountDraft = inbound;
        var meta = document.getElementById('start-count-meta');
        if (meta) meta.textContent = formatStartCountMeta(inbound);
        if (!featureEnabled('autoTimer')) {
            var idIn = document.getElementById('manual_inbound_id');
            var startIn = document.getElementById('manual_start_time');
            var finishIn = document.getElementById('manual_finish_time');
            var qtyIn = document.getElementById('manual_total_counted');
            var remarksIn = document.getElementById('manual_remarks');
            if (idIn) idIn.value = inbound.id || '';
            var nowTime = currentTimeInputValue();
            if (startIn) startIn.value = nowTime;
            if (finishIn) finishIn.value = nowTime;
            if (qtyIn) qtyIn.value = '';
            if (remarksIn) remarksIn.value = '';
        }
        var modal = document.getElementById('start-count-modal');
        if (modal) modal.classList.add('open');
        closeManualSearchList();
    }

    function clearStartCountDraft() {
        startCountDraft = null;
    }

    function bindPendingStartInbound() {
        document.querySelectorAll('[data-start-inbound]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openStartCountModal({
                    id: parseInt(btn.dataset.id, 10) || 0,
                    entry_order_no: btn.dataset.order || '',
                    product_name: btn.dataset.product || '',
                    barcode: btn.dataset.barcode || '',
                    box_quantity: btn.dataset.boxQuantity || ''
                });
            });
        });
        var startModal = document.getElementById('start-count-modal');
        if (!startModal) return;
        startModal.querySelectorAll('[data-modal-close]').forEach(function (btn) {
            btn.addEventListener('click', clearStartCountDraft);
        });
        startModal.addEventListener('click', function (e) {
            if (e.target === startModal) clearStartCountDraft();
        });
    }

    var lastScannedCode = '';
    var lastScannedAt = 0;
    var scanAudioCtx = null;

    function normalizeBarcodeInput(code) {
        return (code || '').trim().toUpperCase();
    }

    function unlockScanAudio() {
        try {
            var Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            if (!scanAudioCtx) scanAudioCtx = new Ctx();
            if (scanAudioCtx.state === 'suspended') {
                scanAudioCtx.resume();
            }
        } catch (e) { /* ignore */ }
    }

    function playScanDing() {
        try {
            var Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            if (!scanAudioCtx) scanAudioCtx = new Ctx();
            var ctx = scanAudioCtx;
            if (ctx.state === 'suspended') {
                ctx.resume();
            }
            var osc = ctx.createOscillator();
            var gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(880, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(1320, ctx.currentTime + 0.08);
            gain.gain.setValueAtTime(0.0001, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.2, ctx.currentTime + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + 0.18);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(ctx.currentTime);
            osc.stop(ctx.currentTime + 0.2);
        } catch (e) { /* ignore */ }
    }

    function notifyScanSuccess() {
        if (navigator.vibrate) {
            try {
                navigator.vibrate([60, 40, 100]);
            } catch (e) { /* ignore */ }
        }
        playScanDing();
    }

    function openInboundFromLookup(inbound, fallbackBarcode) {
        stopBarcodeScanner();
        notifyScanSuccess();
        openStartCountModal({
            id: inbound.id,
            entry_order_no: inbound.entry_order_no || '',
            product_name: inbound.product_name || '',
            barcode: inbound.barcode || fallbackBarcode || ''
        });
    }

    function lookupBarcodeForModal(code) {
        var trimmed = normalizeBarcodeInput(code);
        if (!trimmed) {
            showScanError(t('barcode_empty'));
            return;
        }
        showScanError('');
        fetch(apiUrl('/api/barcode-lookup.php?barcode=' + encodeURIComponent(trimmed)))
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.ok && data.inbound) {
                    openInboundFromLookup(data.inbound, trimmed);
                } else {
                    showScanError(t(data.error || 'barcode_not_found'));
                }
            })
            .catch(function () {
                showScanError(t('barcode_not_found'));
            });
    }

    function onBarcodeScanned(decoded) {
        var code = normalizeBarcodeInput(decoded);
        if (!code) return;
        var now = Date.now();
        if (code === lastScannedCode && now - lastScannedAt < 2500) return;
        lastScannedCode = code;
        lastScannedAt = now;
        lookupBarcodeForModal(code);
    }

    function fetchInboundSearch(q, field) {
        var url = apiUrl('/api/inbound-search.php?q=' + encodeURIComponent(q));
        if (field) url += '&field=' + encodeURIComponent(field);
        return fetch(url).then(function (r) { return r.json(); });
    }

    function closeManualSearchList() {
        var list = document.getElementById('manual-search-ac');
        if (!list) return;
        list.classList.remove('open');
        list.innerHTML = '';
        manualAcIndex = -1;
    }

    function renderManualSearchResults(results) {
        var list = document.getElementById('manual-search-ac');
        if (!list) return;
        list.innerHTML = '';
        manualAcIndex = -1;
        if (!results || !results.length) {
            var empty = document.createElement('li');
            empty.className = 'ac-empty';
            empty.textContent = t('ac_no_results');
            list.appendChild(empty);
            list.classList.add('open');
            return;
        }
        results.forEach(function (row, idx) {
            var li = document.createElement('li');
            li.setAttribute('role', 'option');
            li.dataset.index = String(idx);
            li.textContent = row.product_name || '';
            var meta = document.createElement('span');
            meta.className = 'ac-meta';
            meta.textContent = row.entry_order_no || '';
            li.appendChild(meta);
            li.addEventListener('click', function () {
                openStartCountModal(row);
            });
            list.appendChild(li);
        });
        list.classList.add('open');
    }

    function searchInboundForManual(q) {
        return fetchInboundSearch(q, 'all').then(function (data) {
            return data.results || [];
        });
    }

    function applyManualSearchResults(results) {
        if (!results || !results.length) {
            closeManualSearchList();
            showScanError(t('ac_no_results'));
            return;
        }
        if (results.length === 1) {
            openStartCountModal(results[0]);
            return;
        }
        renderManualSearchResults(results);
    }

    function lookupManualInput() {
        var manualInput = document.getElementById('manual-barcode');
        var trimmed = manualInput ? manualInput.value.trim() : '';
        if (!trimmed) {
            showScanError(t(featureEnabled('barcode') ? 'barcode_empty' : 'search_query_empty'));
            return;
        }
        showScanError('');
        if (!featureEnabled('barcode')) {
            searchInboundForManual(trimmed)
                .then(applyManualSearchResults)
                .catch(function () {
                    showScanError(t('ac_no_results'));
                });
            return;
        }
        var normalized = normalizeBarcodeInput(trimmed);
        fetch(apiUrl('/api/barcode-lookup.php?barcode=' + encodeURIComponent(normalized)))
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.ok && data.inbound) {
                    openInboundFromLookup(data.inbound, normalized);
                    return null;
                }
                return searchInboundForManual(trimmed);
            })
            .then(function (results) {
                if (results === null) return;
                applyManualSearchResults(results);
            })
            .catch(function () {
                showScanError(t('barcode_not_found'));
            });
    }

    function initStartCountActions() {
        bindPendingStartInbound();
        var btnConfirm = document.getElementById('btn-start-count-confirm');
        if (btnConfirm && !btnConfirm.dataset.startCountBound) {
            btnConfirm.dataset.startCountBound = '1';
            btnConfirm.addEventListener('click', function () {
                if (!startCountDraft) return;
                submitStartCount(startCountDraft.id, startCountDraft.barcode || '');
                var modal = document.getElementById('start-count-modal');
                if (modal) modal.classList.remove('open');
                clearStartCountDraft();
            });
        }
        var manualForm = document.getElementById('manual-create-count-form');
        if (manualForm && !manualForm.dataset.boundManualCreate) {
            manualForm.dataset.boundManualCreate = '1';
            manualForm.addEventListener('submit', function () {
                ensureFormCsrf(manualForm);
                clearStartCountDraft();
            });
        }
    }

    function initManualInboundSearch() {
        var manualInput = document.getElementById('manual-barcode');
        var btnLookup = document.getElementById('btn-manual-lookup');
        var list = document.getElementById('manual-search-ac');
        if (!manualInput && !btnLookup) return;
        var acTimer = null;

        function setActiveAcItem(index) {
            if (!list) return;
            var items = list.querySelectorAll('li:not(.ac-empty)');
            manualAcIndex = index;
            items.forEach(function (li, i) {
                li.classList.toggle('active', i === index);
            });
        }

        function selectActiveAcItem() {
            if (!list || manualAcIndex < 0) return false;
            var items = list.querySelectorAll('li:not(.ac-empty)');
            var li = items[manualAcIndex];
            if (!li) return false;
            li.click();
            return true;
        }

        if (btnLookup) {
            btnLookup.addEventListener('click', lookupManualInput);
        }
        if (manualInput) {
            manualInput.addEventListener('input', function () {
                var v = manualInput.value.trim();
                showScanError('');
                if (featureEnabled('barcode') && looksLikeBarcode(v)) {
                    closeManualSearchList();
                    return;
                }
                if (v.length < 1) {
                    closeManualSearchList();
                    return;
                }
                clearTimeout(acTimer);
                acTimer = setTimeout(function () {
                    searchInboundForManual(v).then(function (results) {
                        renderManualSearchResults(results);
                    });
                }, 300);
            });
            manualInput.addEventListener('keydown', function (e) {
                if (e.key === 'ArrowDown') {
                    if (list && list.classList.contains('open')) {
                        e.preventDefault();
                        var count = list.querySelectorAll('li:not(.ac-empty)').length;
                        if (count) setActiveAcItem(Math.min(manualAcIndex + 1, count - 1));
                    }
                    return;
                }
                if (e.key === 'ArrowUp') {
                    if (list && list.classList.contains('open')) {
                        e.preventDefault();
                        setActiveAcItem(Math.max(manualAcIndex - 1, 0));
                    }
                    return;
                }
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (selectActiveAcItem()) return;
                    lookupManualInput();
                }
                if (e.key === 'Escape') {
                    closeManualSearchList();
                }
            });
            manualInput.addEventListener('blur', function () {
                setTimeout(closeManualSearchList, 200);
            });
        }
        document.addEventListener('click', function (e) {
            if (!list || !manualInput) return;
            if (e.target === manualInput || list.contains(e.target)) return;
            closeManualSearchList();
        });
    }

    var html5QrScanner = null;
    var html5QrLoading = false;

    function loadHtml5QrcodeLibrary(done) {
        if (typeof Html5Qrcode !== 'undefined') {
            done(true);
            return;
        }
        if (html5QrLoading) {
            var wait = setInterval(function () {
                if (typeof Html5Qrcode !== 'undefined') {
                    clearInterval(wait);
                    done(true);
                }
            }, 100);
            setTimeout(function () {
                clearInterval(wait);
                done(typeof Html5Qrcode !== 'undefined');
            }, 15000);
            return;
        }
        html5QrLoading = true;
        var sources = [
            apiUrl('/assets/js/html5-qrcode.min.js'),
            'https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js'
        ];
        var index = 0;
        function tryNext() {
            if (typeof Html5Qrcode !== 'undefined') {
                html5QrLoading = false;
                done(true);
                return;
            }
            if (index >= sources.length) {
                html5QrLoading = false;
                done(false);
                return;
            }
            var s = document.createElement('script');
            s.src = sources[index++];
            s.onload = function () { setTimeout(tryNext, 0); };
            s.onerror = tryNext;
            document.head.appendChild(s);
        }
        tryNext();
    }

    function stopBarcodeScanner() {
        var readerEl = document.getElementById('barcode-reader');
        var btnStart = document.getElementById('btn-scan-start');
        var btnStop = document.getElementById('btn-scan-stop');
        if (html5QrScanner) {
            html5QrScanner.stop().then(function () {
                html5QrScanner.clear();
                html5QrScanner = null;
            }).catch(function () {
                html5QrScanner = null;
            });
        }
        if (readerEl) readerEl.classList.remove('scan-active');
        if (btnStart) btnStart.style.display = '';
        if (btnStop) btnStop.style.display = 'none';
    }

    function initNumericOnlyInputs() {
        document.querySelectorAll('.input-numeric-only').forEach(function (el) {
            el.addEventListener('input', function () {
                var digits = el.value.replace(/\D/g, '');
                if (el.value !== digits) el.value = digits;
            });
        });
    }

    function initBarcodeScanner() {
        if (!featureEnabled('barcode')) return;
        var readerEl = document.getElementById('barcode-reader');
        if (!readerEl) return;

        var btnStart = document.getElementById('btn-scan-start');
        var btnStop = document.getElementById('btn-scan-stop');

        if (btnStart) {
            btnStart.addEventListener('click', function () {
                if (html5QrScanner) return;
                unlockScanAudio();
                loadHtml5QrcodeLibrary(function (ok) {
                    if (!ok || typeof Html5Qrcode === 'undefined') {
                        showScanError(t('scan_library_failed'));
                        return;
                    }
                    startBarcodeScanner();
                });
            });
        }

        if (btnStop) btnStop.addEventListener('click', stopBarcodeScanner);
    }

    function startBarcodeScanner() {
        var readerEl = document.getElementById('barcode-reader');
        var btnStart = document.getElementById('btn-scan-start');
        var btnStop = document.getElementById('btn-scan-stop');
        if (!readerEl || typeof Html5Qrcode === 'undefined') return;
        if (html5QrScanner) return;
        html5QrScanner = new Html5Qrcode('barcode-reader');
        Html5Qrcode.getCameras().then(function (cameras) {
                    if (!cameras || !cameras.length) {
                        showScanError(t('scan_camera_denied'));
                        html5QrScanner = null;
                        return;
                    }
                    var camId = cameras[cameras.length - 1].id;
                    readerEl.classList.add('scan-active');
                    btnStart.style.display = 'none';
                    if (btnStop) btnStop.style.display = '';
                    var scanConfig = {
                        fps: 12,
                        qrbox: function (viewWidth, viewHeight) {
                            return {
                                width: Math.floor(viewWidth * 0.9),
                                height: Math.floor(Math.max(viewHeight * 0.35, 80))
                            };
                        }
                    };
                    if (typeof Html5QrcodeSupportedFormats !== 'undefined') {
                        scanConfig.formatsToSupport = [
                            Html5QrcodeSupportedFormats.CODE_128,
                            Html5QrcodeSupportedFormats.CODE_39
                        ];
                    }
                    return html5QrScanner.start(
                        camId,
                        scanConfig,
                        onBarcodeScanned,
                        function () {}
                    );
                }).catch(function () {
                    showScanError(t('scan_camera_denied'));
                    html5QrScanner = null;
                });
    }

    function barcodePreviewUrl(code, large) {
        var w = large ? 4 : 2;
        var h = large ? 80 : 50;
        return 'https://quickchart.io/barcode?type=code128&text=' + encodeURIComponent(code)
            + '&width=' + w + '&height=' + h;
    }

    function renderBarcodeModalSvg(code) {
        var svg = document.getElementById('barcode-svg');
        var stage = document.getElementById('barcode-modal-stage');
        if (!svg || !stage) return;
        stage.querySelectorAll('.barcode-modal-fallback-img').forEach(function (el) {
            el.remove();
        });
        svg.style.display = '';
        while (svg.firstChild) {
            svg.removeChild(svg.firstChild);
        }
        if (typeof JsBarcode === 'undefined') {
            svg.style.display = 'none';
            var img = document.createElement('img');
            img.className = 'barcode-modal-fallback-img';
            img.src = barcodePreviewUrl(code, true);
            img.alt = code;
            stage.appendChild(img);
            return;
        }
        try {
            JsBarcode(svg, code, {
                format: 'CODE128',
                width: 2,
                height: 80,
                displayValue: false,
                margin: 12
            });
        } catch (e) {
            svg.style.display = 'none';
            var fallback = document.createElement('img');
            fallback.className = 'barcode-modal-fallback-img';
            fallback.src = barcodePreviewUrl(code, true);
            fallback.alt = code;
            stage.appendChild(fallback);
        }
    }

    function openBarcodeModal(code, order, product) {
        var meta = document.getElementById('barcode-meta');
        var textEl = document.getElementById('barcode-text');
        var svg = document.getElementById('barcode-svg');
        var backdrop = document.getElementById('barcode-modal');

        if (meta) {
            meta.textContent = (order || '') + (order && product ? LIST_SEP + ' ' : '') + (product || '');
        }
        if (textEl) textEl.textContent = code;
        if (svg) svg.setAttribute('aria-label', code);
        ensureJsBarcode(function () {
            renderBarcodeModalSvg(code);
        });
        if (backdrop) backdrop.classList.add('open');
    }

    function bindBarcodeInlineClick(wrap, code) {
        if (wrap.dataset.barcodeBound === '1') return;
        wrap.dataset.barcodeBound = '1';
        wrap.addEventListener('click', function () {
            openBarcodeModal(code, wrap.dataset.order, wrap.dataset.product);
        });
        wrap.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                openBarcodeModal(code, wrap.dataset.order, wrap.dataset.product);
            }
        });
    }

    function renderInlineBarcodes() {
        document.querySelectorAll('.barcode-inline').forEach(function (wrap) {
            var code = wrap.dataset.barcode;
            var svg = wrap.querySelector('.barcode-inline-svg');
            if (!code) return;
            bindBarcodeInlineClick(wrap, code);
            if (!svg || typeof JsBarcode === 'undefined') return;
            try {
                JsBarcode(svg, code, {
                    format: 'CODE128',
                    width: 1.6,
                    height: 48,
                    displayValue: false,
                    margin: 6
                });
                wrap.classList.add('has-svg');
            } catch (e) { /* 保留文字回退 */ }
        });
    }

    function ensureJsBarcode(callback) {
        if (typeof JsBarcode !== 'undefined') {
            callback();
            return;
        }
        var sources = [
            'https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js',
            apiUrl('/assets/js/JsBarcode.all.min.js')
        ];
        var index = 0;
        function tryNext() {
            if (typeof JsBarcode !== 'undefined') {
                callback();
                return;
            }
            if (index >= sources.length) {
                callback();
                return;
            }
            var s = document.createElement('script');
            s.src = sources[index++];
            s.onload = function () { setTimeout(tryNext, 0); };
            s.onerror = tryNext;
            document.head.appendChild(s);
        }
        tryNext();
    }

    function initCollapsibleSections() {
        document.querySelectorAll('[data-collapsible-section]').forEach(function (section) {
            var btn = section.querySelector('.collapsible-toggle');
            var panel = section.querySelector('.collapsible-panel');
            if (!btn || !panel) return;

            var storageKey = section.getAttribute('data-storage-key')
                || ('pi-collapse-' + (section.id || ''));
            var expandLbl = btn.getAttribute('data-expand-label') || 'Expand';
            var collapseLbl = btn.getAttribute('data-collapse-label') || 'Collapse';
            var hint = btn.querySelector('.collapsible-toggle-hint');

            function setOpen(open, persist) {
                section.classList.toggle('is-collapsed', !open);
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (hint) hint.textContent = open ? collapseLbl : expandLbl;
                if (persist && storageKey) {
                    try {
                        localStorage.setItem(storageKey, open ? '1' : '0');
                    } catch (e) { /* ignore */ }
                }
            }

            var stored = null;
            try {
                stored = localStorage.getItem(storageKey);
            } catch (e) { /* ignore */ }

            var hashId = section.id && window.location.hash === '#' + section.id;
            var initialOpen = hashId
                ? true
                : stored === '0'
                    ? false
                    : stored === '1'
                        ? true
                        : true;

            setOpen(initialOpen, false);

            if (hashId) {
                window.setTimeout(function () {
                    section.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 80);
            }

            btn.addEventListener('click', function () {
                setOpen(section.classList.contains('is-collapsed'), true);
            });
        });
    }

    function initAdminBarcodeModal() {
        if (!featureEnabled('barcode')) return;
        if (!document.querySelector('.barcode-inline')) return;
        function run() {
            renderInlineBarcodes();
        }
        run();
        ensureJsBarcode(run);
        window.addEventListener('load', function () { ensureJsBarcode(run); });
        document.addEventListener('pi-jsbarcode-ready', run);
    }

    function initSettingsPage() {
        var page = document.getElementById('settings-page');
        var form = document.getElementById('settings-form');
        if (!page || !form) return;

        var saveBtn = document.getElementById('settings-save-btn');
        var cards = page.querySelectorAll('[data-settings-card]');
        var initial = form.querySelectorAll('.settings-feature-input');

        function syncCard(card) {
            var input = card.querySelector('.settings-feature-input');
            var status = card.querySelector('.settings-feature-status');
            if (!input) return;
            var on = input.checked;
            card.classList.toggle('is-on', on);
            if (status) status.textContent = on ? t('settings_on') : t('settings_off');
        }

        function formDirty() {
            for (var i = 0; i < initial.length; i++) {
                if (!!initial[i].checked !== !!initial[i].defaultChecked) return true;
            }
            return false;
        }

        function syncDirty() {
            if (saveBtn) saveBtn.classList.toggle('is-dirty', formDirty());
        }

        cards.forEach(function (card) {
            var input = card.querySelector('.settings-feature-input');
            if (!input) return;
            input.addEventListener('change', function () {
                syncCard(card);
                syncDirty();
            });
        });

        form.addEventListener('submit', function () {
            form.classList.add('is-saving');
        });

        syncDirty();
    }

    function safeInit(name, fn) {
        try {
            fn();
        } catch (err) {
            if (typeof console !== 'undefined' && console.error) {
                console.error('[InboundCounting] ' + name, err);
            }
        }
    }

    safeInit('initPhotoLightbox', initPhotoLightbox);
    safeInit('initInboundFormExtras', initInboundFormExtras);
    safeInit('bootRowTimers', function () {
        bootRowTimers();
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) bootRowTimers();
        });
        window.addEventListener('pageshow', bootRowTimers);
    });
    safeInit('initStartCountActions', initStartCountActions);
    safeInit('initManualInboundSearch', initManualInboundSearch);
    safeInit('initBarcodeScanner', initBarcodeScanner);
    safeInit('initNumericOnlyInputs', initNumericOnlyInputs);
    safeInit('initAdminBarcodeModal', initAdminBarcodeModal);
    safeInit('initCollapsibleSections', initCollapsibleSections);
    safeInit('initTheme', initTheme);
    safeInit('initFullscreen', initFullscreen);
    safeInit('initLang', initLang);
    safeInit('initSettingsPage', initSettingsPage);
    safeInit('initRequestForm', initRequestForm);

    function requestListItems(list) {
        if (!list) return [];
        return Array.prototype.slice.call(
            list.querySelectorAll('[data-request-item]:not([data-request-template])')
        );
    }

    function requestItemHasContent(card) {
        if (!card) return false;
        var order = card.querySelector('[data-request-order]');
        var product = card.querySelector('[name*="[product_name]"]');
        var total = card.querySelector('[name*="[total_quantity]"]');
        var orderVal = order ? order.value.trim() : '';
        var productVal = product ? product.value.trim() : '';
        var totalVal = total ? parseInt(total.value, 10) : 0;
        return orderVal !== '' || productVal !== ''
            || (!isNaN(totalVal) && totalVal > 0);
    }

    function requestItemComplete(card) {
        if (!card) return false;
        var date = card.querySelector('[data-request-date]');
        var order = card.querySelector('[data-request-order]');
        var dateVal = date ? date.value.trim() : '';
        var orderVal = order ? order.value.trim() : '';
        return dateVal !== '' && orderVal !== '';
    }

    function refreshRequestItemStates(list) {
        requestListItems(list).forEach(function (card) {
            if (!requestItemHasContent(card)) {
                card.classList.remove('is-incomplete');
                return;
            }
            card.classList.toggle('is-incomplete', !requestItemComplete(card));
        });
    }

    function renumberRequestItems(list) {
        if (!list) return;
        var items = requestListItems(list);
        items.forEach(function (card, idx) {
            var num = card.querySelector('.request-item-num');
            if (num) num.textContent = String(idx + 1);
            card.querySelectorAll('input, select, textarea').forEach(function (el) {
                if (!el.name) return;
                el.name = el.name.replace(/items\[\d+\]/, 'items[' + idx + ']');
            });
            var removeBtn = card.querySelector('[data-remove-request-item]');
            if (removeBtn) removeBtn.style.display = items.length > 1 ? '' : 'none';
        });
    }

    function initRequestForm() {
        var list = document.getElementById('request-items-list');
        var tpl = document.getElementById('request-item-template');
        var addBtn = document.getElementById('btn-add-request-item');
        var form = document.getElementById('request-send-form');
        if (!list || !tpl) return;

        function bindCard(card) {
            card.removeAttribute('data-request-template');
            card.querySelectorAll('input').forEach(function (inp) {
                inp.addEventListener('input', function () { refreshRequestItemStates(list); });
                inp.addEventListener('change', function () { refreshRequestItemStates(list); });
            });
        }

        list.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-remove-request-item]');
            if (!btn || !list.contains(btn)) return;
            e.preventDefault();
            var card = btn.closest('[data-request-item]');
            if (!card || card.hasAttribute('data-request-template')) return;
            var items = requestListItems(list);
            if (items.length <= 1) return;
            card.remove();
            renumberRequestItems(list);
            refreshRequestItemStates(list);
        });

        requestListItems(list).forEach(bindCard);
        renumberRequestItems(list);
        refreshRequestItemStates(list);

        if (addBtn) {
            addBtn.addEventListener('click', function () {
                var idx = requestListItems(list).length;
                var html = tpl.innerHTML.replace(/__INDEX__/g, String(idx));
                var wrap = document.createElement('div');
                wrap.innerHTML = html.trim();
                var card = wrap.firstElementChild;
                if (!card) return;
                card.removeAttribute('data-request-template');
                list.appendChild(card);
                var dateIn = card.querySelector('[data-request-date]');
                if (dateIn && !dateIn.value) {
                    dateIn.value = new Date().toISOString().slice(0, 10);
                }
                bindCard(card);
                renumberRequestItems(list);
                refreshRequestItemStates(list);
            });
        }

        if (form) {
            form.addEventListener('submit', function (e) {
                var hasContent = requestListItems(list).some(requestItemHasContent);
                if (!hasContent) {
                    e.preventDefault();
                    alert(t('request_send_empty'));
                }
            });
        }
    }
})();
