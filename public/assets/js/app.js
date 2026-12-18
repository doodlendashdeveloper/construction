/**
 * Construction — Core UI Controller (Vanilla JS)
 * Handles sidebar drawer, toasts, confirmation modals, table filtering/sorting, and form states.
 */
document.addEventListener('DOMContentLoaded', () => {
    initSidebarDrawer();
    initSidebarMiniToggle();
    initThemeToggle();
    initPasswordToggles();
    initConfirmModals();
    initFormLoadingStates();
    initClientTableFilters();
    initClientTableSort();
    initClientTablePagination();
    initMobileTableCards();
    initBottomNavThumb();
    initMediaGalleryFilters();
    initMediaPreviewModal();
    initProjectSiteBuilder();
    initDynamicItemRows();
    initAvatarPreview();
    initUserProjectSiteAssignment();
    initRemoteSelects();
    initLocalSelects();
    initFlashToasts();
    initMediaThumbFade();
    initPageLoadingBar();
});

function initPageLoadingBar() {
    const bar = document.createElement('div');
    bar.className = 'od-page-progress';
    bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link) {
            return;
        }

        const href = link.getAttribute('href') || '';
        const isInternal = href.startsWith('/') || href.startsWith(window.location.origin);
        const isPlainClick = !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey
            && !link.target && !link.hasAttribute('download');

        if (isInternal && isPlainClick && !href.startsWith('#') && !href.includes('export') && !href.includes('download')) {
            bar.classList.add('is-active');
        }
    });
}

function initMediaThumbFade() {
    document.querySelectorAll('.od-media-thumb img').forEach((img) => {
        const reveal = () => img.classList.add('is-loaded');
        if (img.complete && img.naturalWidth > 0) {
            reveal();
        } else {
            img.addEventListener('load', reveal, { once: true });
            img.addEventListener('error', reveal, { once: true });
        }
    });
}

function initSidebarDrawer() {
    const sidebar = document.getElementById('odSidebar');
    const backdrop = document.getElementById('odSidebarBackdrop');
    const openBtns = document.querySelectorAll('#odSidebarToggle, [data-sidebar-open]');
    const closeBtn = document.getElementById('odSidebarClose');

    if (!sidebar) {
        return;
    }

    const openDrawer = () => {
        sidebar.classList.add('is-open');
        backdrop?.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        openBtns.forEach((btn) => btn.setAttribute('aria-expanded', 'true'));
    };

    const closeDrawer = () => {
        sidebar.classList.remove('is-open');
        backdrop?.classList.remove('is-open');
        document.body.style.overflow = '';
        openBtns.forEach((btn) => btn.setAttribute('aria-expanded', 'false'));
    };

    openBtns.forEach((btn) => btn.addEventListener('click', () => {
        sidebar.classList.contains('is-open') ? closeDrawer() : openDrawer();
    }));
    closeBtn?.addEventListener('click', closeDrawer);
    backdrop?.addEventListener('click', closeDrawer);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeDrawer();
        }
    });
}

function initSidebarMiniToggle() {
    const toggleBtn = document.getElementById('odSidebarMiniToggle');
    if (!toggleBtn) {
        return;
    }

    toggleBtn.addEventListener('click', () => {
        const collapsed = document.body.classList.toggle('od-sidebar-collapsed');
        try {
            localStorage.setItem('od_sidebar_collapsed', collapsed ? '1' : '0');
        } catch {
            // Ignore storage errors
        }
    });
}

function initThemeToggle() {
    const toggleBtns = document.querySelectorAll('#odThemeToggle, [data-theme-toggle]');
    if (!toggleBtns.length) {
        return;
    }

    const syncIcons = (theme) => {
        toggleBtns.forEach((btn) => {
            const icon = btn.querySelector('[data-theme-icon]');
            if (icon) {
                icon.className = theme === 'dark' ? 'bi bi-sun' : 'bi bi-moon';
            }
        });
    };

    syncIcons(document.documentElement.getAttribute('data-bs-theme') || 'light');

    toggleBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const current = document.documentElement.getAttribute('data-bs-theme') || 'light';
            const next = current === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-bs-theme', next);
            syncIcons(next);
            try {
                localStorage.setItem('od_theme', next);
            } catch {
                // Ignore storage errors
            }
            document.dispatchEvent(new CustomEvent('od:theme-change', { detail: { theme: next } }));
        });
    });
}

function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const selector = btn.getAttribute('data-password-toggle');
            const input = selector ? document.querySelector(selector) : null;
            if (!input) {
                return;
            }
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        });
    });
}

function initConfirmModals() {
    const modalEl = document.getElementById('odConfirmModal');
    if (!modalEl || typeof bootstrap === 'undefined') {
        return;
    }

    const confirmModal = new bootstrap.Modal(modalEl);
    const titleEl = modalEl.querySelector('[data-confirm-title]');
    const messageEl = modalEl.querySelector('[data-confirm-message]');
    const submitBtn = modalEl.querySelector('[data-confirm-submit]');
    const iconEl = modalEl.querySelector('[data-confirm-icon]');
    let targetForm = null;
    let targetSubmitter = null;

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-confirm]');
        if (!trigger) {
            return;
        }

        event.preventDefault();
        targetForm = trigger.closest('form');
        targetSubmitter = trigger.closest('button[type="submit"], input[type="submit"]') || null;

        if (titleEl) {
            titleEl.textContent = trigger.getAttribute('data-confirm-title') || 'Confirm Action';
        }
        if (messageEl) {
            messageEl.textContent = trigger.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
        }
        const tone = trigger.getAttribute('data-confirm-tone') || 'danger';
        if (submitBtn) {
            submitBtn.className = `btn btn-${tone}`;
            submitBtn.textContent = trigger.getAttribute('data-confirm-label') || 'Confirm';
        }
        if (iconEl) {
            const iconName = tone === 'success' ? 'bi-check-circle-fill' : (tone === 'warning' ? 'bi-exclamation-triangle-fill' : (tone === 'info' || tone === 'primary' ? 'bi-info-circle-fill' : 'bi-exclamation-octagon-fill'));
            iconEl.className = `od-confirm-icon tone-${tone}`;
            iconEl.innerHTML = `<i class="bi ${iconName}"></i>`;
        }

        confirmModal.show();
    });

    submitBtn?.addEventListener('click', () => {
        if (targetForm) {
            if (typeof targetForm.requestSubmit === 'function' && targetSubmitter) {
                targetForm.requestSubmit(targetSubmitter);
            } else {
                targetForm.submit();
            }
        } else {
            confirmModal.hide();
            window.odToast?.('Action confirmed.', 'success');
        }
    });
}

function initFormLoadingStates() {
    document.querySelectorAll('form[data-loading-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            const btn = form.querySelector('button[type="submit"]');
            if (!btn || btn.disabled) {
                return;
            }
            const label = btn.getAttribute('data-loading-text') || 'Processing...';
            btn.disabled = true;
            btn.innerHTML = `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> ${label}`;
        });
    });
}

function initClientTableFilters() {
    document.querySelectorAll('[data-table-filter]').forEach((toolbar) => {
        const targetSelector = toolbar.getAttribute('data-table-filter');
        const table = document.querySelector(targetSelector);
        if (!table) {
            return;
        }

        const searchInput = toolbar.querySelector('[data-filter-search]');
        const selectInputs = toolbar.querySelectorAll('[data-filter-select]');
        const resetBtn = toolbar.querySelector('[data-filter-reset]');
        const rows = Array.from(table.querySelectorAll('tbody tr[data-filter-row]'));
        const emptyRow = table.querySelector('tbody tr[data-filter-empty]');
        const countEl = toolbar.querySelector('[data-filter-count]');

        const applyFilters = () => {
            const term = (searchInput?.value || '').trim().toLowerCase();
            const activeSelects = Array.from(selectInputs).map((sel) => ({
                key: sel.getAttribute('data-filter-select'),
                value: sel.value.trim().toLowerCase(),
            }));

            let visible = 0;

            rows.forEach((row) => {
                const haystack = (row.getAttribute('data-search') || row.textContent).toLowerCase();
                let matches = !term || haystack.includes(term);

                for (const sel of activeSelects) {
                    if (sel.value && (row.getAttribute(`data-${sel.key}`) || '').toLowerCase() !== sel.value) {
                        matches = false;
                        break;
                    }
                }

                row.classList.toggle('d-none', !matches);
                if (matches) {
                    visible += 1;
                }
            });

            if (emptyRow) {
                emptyRow.classList.toggle('d-none', visible > 0);
            }
            if (countEl) {
                countEl.textContent = `${visible} of ${rows.length} shown`;
            }

            table.dispatchEvent(new CustomEvent('od:table-updated'));
        };

        searchInput?.addEventListener('input', applyFilters);
        selectInputs.forEach((sel) => sel.addEventListener('change', applyFilters));
        resetBtn?.addEventListener('click', () => {
            if (searchInput) {
                searchInput.value = '';
            }
            selectInputs.forEach((sel) => {
                sel.value = '';
            });
            applyFilters();
        });
    });
}

function initClientTableSort() {
    document.querySelectorAll('table[data-sortable-table]').forEach((table) => {
        const tbody = table.querySelector('tbody');
        const buttons = table.querySelectorAll('.od-sort-btn[data-sort-col]');
        if (!tbody) {
            return;
        }

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const colIndex = Number(btn.getAttribute('data-sort-col'));
                const currentDir = btn.getAttribute('data-sort-dir') === 'asc' ? 'desc' : 'asc';
                buttons.forEach((b) => b.removeAttribute('data-sort-dir'));
                btn.setAttribute('data-sort-dir', currentDir);

                const rows = Array.from(tbody.querySelectorAll('tr[data-filter-row]'));
                rows.sort((a, b) => {
                    const aVal = (a.children[colIndex]?.getAttribute('data-sort-value') ?? a.children[colIndex]?.textContent ?? '').trim();
                    const bVal = (b.children[colIndex]?.getAttribute('data-sort-value') ?? b.children[colIndex]?.textContent ?? '').trim();
                    const aNum = Number(aVal.replace(/[^0-9.-]+/g, ''));
                    const bNum = Number(bVal.replace(/[^0-9.-]+/g, ''));

                    let cmp = 0;
                    if (!Number.isNaN(aNum) && !Number.isNaN(bNum) && aVal !== '' && bVal !== '') {
                        cmp = aNum - bNum;
                    } else {
                        cmp = aVal.localeCompare(bVal, undefined, { numeric: true, sensitivity: 'base' });
                    }

                    return currentDir === 'asc' ? cmp : -cmp;
                });

                rows.forEach((row) => tbody.appendChild(row));
                table.dispatchEvent(new CustomEvent('od:table-updated'));
            });
        });
    });
}

function initClientTablePagination() {
    const PAGE_SIZES = [10, 25, 50, 100];

    const isEmptyRow = (row) => {
        const cells = row.querySelectorAll('td');
        return cells.length === 1 && cells[0].hasAttribute('colspan');
    };

    document.querySelectorAll('table.od-table').forEach((table) => {
        const tbody = table.querySelector('tbody');
        if (!tbody) {
            return;
        }

        const filterRows = Array.from(tbody.querySelectorAll('tr[data-filter-row]'));
        const allRows = filterRows.length > 0
            ? filterRows
            : Array.from(tbody.querySelectorAll('tr')).filter((row) => !isEmptyRow(row));

        const optedIn = table.hasAttribute('data-paginate') || filterRows.length > 0;
        if (!optedIn || allRows.length === 0) {
            return;
        }

        let pageSize = parseInt(table.getAttribute('data-page-size') || '10', 10) || 10;
        let page = 0;

        const wrap = table.closest('.od-table-wrap') || table.parentElement;
        const footer = document.createElement('div');
        footer.className = 'od-paginator';
        wrap.parentNode.insertBefore(footer, wrap.nextSibling);

        const lengthWrap = document.createElement('div');
        lengthWrap.className = 'od-pg-length';
        const lengthLabel = document.createElement('label');
        lengthLabel.textContent = 'Show ';
        const lengthSelect = document.createElement('select');
        lengthSelect.className = 'form-select form-select-sm';
        [...PAGE_SIZES, 'all'].forEach((size) => {
            const opt = document.createElement('option');
            opt.value = size;
            opt.textContent = size === 'all' ? 'All' : size;
            lengthSelect.appendChild(opt);
        });
        lengthSelect.value = String(pageSize);
        const entriesLabel = document.createElement('span');
        entriesLabel.textContent = ' entries';
        lengthWrap.append(lengthLabel, lengthSelect, entriesLabel);

        const info = document.createElement('div');
        info.className = 'od-pg-info text-muted small tabular-nums';

        const pagesWrap = document.createElement('div');
        pagesWrap.className = 'od-pg-pages';

        footer.append(lengthWrap, info, pagesWrap);

        const pageCount = () => {
            if (pageSize === 'all') {
                return 1;
            }
            return Math.max(1, Math.ceil(visibleRows().length / pageSize));
        };

        const visibleRows = () => allRows.filter((row) => !row.classList.contains('d-none'));

        const render = () => {
            const visible = visibleRows();
            const totalPages = pageCount();
            page = Math.min(page, totalPages - 1);

            let slice;
            if (pageSize === 'all') {
                slice = visible;
            } else {
                slice = visible.slice(page * pageSize, (page + 1) * pageSize);
            }
            const sliceSet = new Set(slice);
            allRows.forEach((row) => {
                row.classList.toggle('od-pg-hide', !sliceSet.has(row));
            });

            if (visible.length === 0) {
                info.textContent = 'No records to show';
            } else {
                const from = pageSize === 'all' ? 1 : page * pageSize + 1;
                const to = pageSize === 'all' ? visible.length : Math.min((page + 1) * pageSize, visible.length);
                info.textContent = `Showing ${from} to ${to} of ${visible.length} entries`;
            }

            pagesWrap.innerHTML = '';
            if (totalPages > 1) {
                const mkBtn = (label, target, disabled, active) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'od-pg-btn' + (active ? ' active' : '');
                    btn.innerHTML = label;
                    btn.disabled = disabled;
                    btn.addEventListener('click', () => {
                        page = target;
                        render();
                    });
                    return btn;
                };

                pagesWrap.appendChild(mkBtn('&laquo;', 0, page === 0));
                pagesWrap.appendChild(mkBtn('&lsaquo;', page - 1, page === 0));

                const windowSize = 7;
                let start = Math.max(0, Math.min(page - Math.floor(windowSize / 2), totalPages - windowSize));
                start = Math.max(0, start);
                const end = Math.min(totalPages, start + windowSize);
                for (let i = start; i < end; i++) {
                    pagesWrap.appendChild(mkBtn(String(i + 1), i, false, i === page));
                }

                pagesWrap.appendChild(mkBtn('&rsaquo;', page + 1, page >= totalPages - 1));
                pagesWrap.appendChild(mkBtn('&raquo;', totalPages - 1, page >= totalPages - 1));
            }
        };

        lengthSelect.addEventListener('change', () => {
            pageSize = lengthSelect.value === 'all' ? 'all' : parseInt(lengthSelect.value, 10);
            page = 0;
            render();
        });

        table.addEventListener('od:table-updated', () => {
            page = 0;
            render();
        });

        render();
    });
}

function initBottomNavThumb() {
    const nav = document.querySelector('.od-bottom-nav');
    const thumb = nav?.querySelector('.od-bottom-nav-thumb');
    const active = nav?.querySelector('.od-bottom-nav-item.active');

    if (!nav || !thumb) {
        return;
    }

    const moveThumb = () => {
        if (!active || active.offsetParent === null) {
            thumb.style.opacity = '0';
            return;
        }

        const navRect = nav.getBoundingClientRect();
        const itemRect = active.getBoundingClientRect();

        thumb.style.opacity = '1';
        thumb.style.width = `${itemRect.width}px`;
        thumb.style.transform = `translateX(${itemRect.left - navRect.left - nav.clientLeft}px)`;
    };

    moveThumb();
    window.addEventListener('resize', moveThumb);
    document.fonts?.ready?.then(moveThumb);
}

function initMobileTableCards() {
    document.querySelectorAll('table.od-table').forEach((table) => {
        const headers = Array.from(table.querySelectorAll('thead th'))
            .map((th) => (th.textContent || '').replace(/\s+/g, ' ').trim());

        table.querySelectorAll('tbody tr').forEach((row) => {
            const cells = Array.from(row.children).filter((el) => el.tagName === 'TD');
            if (cells.length === 1 && cells[0].hasAttribute('colspan')) {
                row.setAttribute('data-card-full', '');
                return;
            }

            cells.forEach((cell, index) => {
                const colspan = Number(cell.getAttribute('colspan') || '1');
                if (colspan > 1) {
                    return;
                }
                cell.setAttribute('data-label', headers[index] || `Column ${index + 1}`);
            });
        });
    });
}

window.odToast = function odToast(message, tone = 'primary') {
    const container = document.getElementById('odToastContainer');
    if (!container || typeof bootstrap === 'undefined') {
        return;
    }

    const iconMap = {
        success: 'bi-check-circle-fill text-success',
        danger: 'bi-exclamation-octagon-fill text-danger',
        warning: 'bi-exclamation-triangle-fill text-warning',
        primary: 'bi-info-circle-fill text-primary',
    };

    const toastEl = document.createElement('div');
    toastEl.className = `toast od-toast-${tone} align-items-center border shadow-sm`;
    toastEl.setAttribute('role', 'alert');
    toastEl.innerHTML = `
        <div class="d-flex align-items-center px-3 py-2 gap-2">
            <i class="bi ${iconMap[tone] || iconMap.primary}"></i>
            <div class="toast-body p-0 flex-grow-1 fw-medium">${escapeHtml(message)}</div>
            <button type="button" class="btn-close ms-2" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    `;

    container.appendChild(toastEl);
    const instance = new bootstrap.Toast(toastEl, { delay: 3500 });
    toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
    instance.show();
};

function initMediaGalleryFilters() {
    const buttons = document.querySelectorAll('[data-media-filter]');
    if (!buttons.length) {
        return;
    }

    buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const type = btn.getAttribute('data-media-filter');
            buttons.forEach((b) => {
                b.className = b === btn ? 'btn btn-primary' : 'btn btn-light border';
            });
            document.querySelectorAll('[data-media-card]').forEach((card) => {
                const match = type === 'all' || card.getAttribute('data-media-type') === type;
                card.classList.toggle('d-none', !match);
            });
        });
    });
}

function initMediaPreviewModal() {
    const modalEl = document.getElementById('mediaPreviewModal');
    if (!modalEl || typeof bootstrap === 'undefined') {
        return;
    }

    const modal = new bootstrap.Modal(modalEl);
    const titleEl = modalEl.querySelector('[data-preview-title]');
    const subtitleEl = modalEl.querySelector('[data-preview-subtitle]');
    const iconEl = modalEl.querySelector('[data-preview-icon]');
    const filenameEl = modalEl.querySelector('[data-preview-filename]');
    const logEl = modalEl.querySelector('[data-preview-log]');
    const metaEl = modalEl.querySelector('[data-preview-meta]');
    const stageEl = modalEl.querySelector('[data-preview-stage]');
    const downloadEl = modalEl.querySelector('[data-preview-download]');

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-media-preview]');
        if (!trigger) {
            return;
        }

        const filename = trigger.getAttribute('data-media-filename') || 'Media File';
        const mediaType = trigger.getAttribute('data-media-type') || 'photo';
        const site = trigger.getAttribute('data-media-site') || '';
        const log = trigger.getAttribute('data-media-log') || '';
        const uploader = trigger.getAttribute('data-media-uploader') || '';
        const date = trigger.getAttribute('data-media-date') || '';
        const size = trigger.getAttribute('data-media-size') || '';
        const src = trigger.getAttribute('data-media-src') || '';
        const downloadUrl = trigger.getAttribute('data-media-download') || '';

        if (titleEl) titleEl.textContent = filename;
        if (subtitleEl) subtitleEl.textContent = `${site} · ${size}`;
        if (iconEl) iconEl.className = mediaType === 'video' ? 'bi bi-camera-video display-4 mb-2' : 'bi bi-image display-4 mb-2';
        if (filenameEl) filenameEl.textContent = filename;
        if (logEl) logEl.textContent = log;
        if (metaEl) metaEl.textContent = `${uploader} · ${date}`;

        if (downloadEl) {
            if (downloadUrl) {
                downloadEl.setAttribute('href', downloadUrl);
                downloadEl.classList.remove('d-none');
            } else {
                downloadEl.setAttribute('href', '#');
                downloadEl.classList.add('d-none');
            }
        }

        if (stageEl) {
            const fallbackHtml = `<div class="text-center p-4">
                    <i class="${iconEl ? iconEl.className : 'bi bi-image display-4 mb-2'}"></i>
                    <div class="small text-white">${escapeHtml(filename)}</div>
                    <div class="text-white-50 small mt-1">Stored securely as Base64 payload</div>
               </div>`;

            if (mediaType === 'video' && src) {
                stageEl.innerHTML = `<video src="${escapeHtml(src)}" controls preload="metadata" class="w-100 rounded-3" style="max-height: 60vh; background: #000;"></video>`;
            } else if (src) {
                stageEl.innerHTML = `<img src="${escapeHtml(src)}" alt="${escapeHtml(filename)}" class="img-fluid rounded-3" style="max-height: 60vh; object-fit: contain;">`;
            } else {
                stageEl.innerHTML = fallbackHtml;
            }
        }

        modal.show();
    });
}

function initFlashToasts() {
    const el = document.getElementById('odFlashToasts');
    if (!el) {
        return;
    }

    const success = el.getAttribute('data-success');
    const error = el.getAttribute('data-error');
    if (success) {
        window.odToast(success, 'success');
    }
    if (error) {
        window.odToast(error, 'danger');
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function initProjectSiteBuilder() {
    const list = document.querySelector('[data-project-sites-list]');
    const addBtn = document.querySelector('[data-add-site-row]');
    if (!list || !addBtn) {
        return;
    }

    let nextIndex = list.querySelectorAll('[data-site-row]').length;

    const syncRemoveButtons = () => {
        const rows = list.querySelectorAll('[data-site-row]');
        rows.forEach((row) => {
            const btn = row.querySelector('[data-remove-site-row]');
            if (btn) {
                btn.disabled = rows.length <= 1;
            }
        });
    };

    addBtn.addEventListener('click', () => {
        const idx = nextIndex++;
        const row = document.createElement('div');
        row.className = 'border rounded-3 p-3';
        row.style.backgroundColor = 'var(--od-bg-subtle)';
        row.setAttribute('data-site-row', '');
        row.innerHTML = `
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label">Site Name</label>
                    <input type="text" name="sites[${idx}][name]" class="form-control form-control-sm" placeholder="e.g., Site Beta — Block B">
                </div>
                <div class="col-12 col-md-7">
                    <label class="form-label">Location / Plot</label>
                    <input type="text" name="sites[${idx}][location]" class="form-control form-control-sm" placeholder="Sector / Block">
                </div>
                <div class="col-12 col-md-1 text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger" data-remove-site-row title="Remove site">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
        `;
        list.appendChild(row);
        syncRemoveButtons();
    });

    list.addEventListener('click', (event) => {
        const removeBtn = event.target.closest('[data-remove-site-row]');
        if (!removeBtn) {
            return;
        }
        const rows = list.querySelectorAll('[data-site-row]');
        if (rows.length > 1) {
            removeBtn.closest('[data-site-row]')?.remove();
            syncRemoveButtons();
        }
    });
}

function initDynamicItemRows() {
    document.querySelectorAll('[data-item-rows]').forEach((container) => {
        const template = container.querySelector('template[data-item-row-template]');
        const addBtn = container.querySelector('[data-add-item-row]');
        if (!template || !addBtn) {
            return;
        }

        addBtn.addEventListener('click', () => {
            const indices = Array.from(container.querySelectorAll('[data-item-row]'))
                .map((row) => parseInt(row.getAttribute('data-item-index') || '0', 10));
            const idx = indices.length ? Math.max(...indices) + 1 : 0;
            const wrapper = document.createElement('div');
            wrapper.innerHTML = template.innerHTML.replaceAll('__INDEX__', String(idx));
            const row = wrapper.firstElementChild;
            if (row) {
                row.setAttribute('data-item-index', String(idx));
                container.insertBefore(row, template);
            }
        });

        container.addEventListener('click', (event) => {
            const removeBtn = event.target.closest('[data-remove-item-row]');
            if (removeBtn) {
                removeBtn.closest('[data-item-row]')?.remove();
            }
        });
    });
}

function initAvatarPreview() {
    const input = document.querySelector('[data-avatar-input]');
    const preview = document.querySelector('[data-avatar-preview]');
    const placeholder = document.querySelector('[data-avatar-placeholder]');
    if (!input || !preview) {
        return;
    }

    input.addEventListener('change', (event) => {
        const file = event.target.files?.[0];
        if (!file) {
            return;
        }
        const reader = new FileReader();
        reader.onload = (e) => {
            preview.src = e.target.result;
            preview.classList.remove('d-none');
            placeholder?.classList.add('d-none');
        };
        reader.readAsDataURL(file);
    });
}

function odSelect2BaseOptions($el) {
    const $ = window.jQuery;
    const $modal = $el.closest('.modal');
    const options = {
        theme: 'bootstrap-5',
        width: '100%',
        dropdownParent: $modal.length ? $modal : $(document.body),
        placeholder: $el.find('option[value=""]').first().text() || 'Select…',
        allowClear: !$el.prop('required'),
    };

    return options;
}

function odSelect2ApplySizeClasses($el) {
    const container = $el.next('.select2-container');
    if (!container.length) {
        return;
    }
    if ($el.hasClass('form-select-sm')) {
        container.addClass('select2-sm');
    }
    if ($el.hasClass('w-auto')) {
        container.addClass('select2-w-auto');
    }
}

function odSelect2Init(selectEl, extraOptions = {}) {
    const $ = window.jQuery;
    if (!$ || !$.fn.select2 || selectEl.dataset.select2Id) {
        return;
    }
    const $el = $(selectEl);
    $el.select2({ ...odSelect2BaseOptions($el), ...extraOptions });
    odSelect2ApplySizeClasses($el);
}

window.odSelect2Init = odSelect2Init;
window.odSelect2Destroy = (selectEl) => {
    const $ = window.jQuery;
    if ($ && $.fn.select2 && selectEl && $(selectEl).data('select2')) {
        $(selectEl).select2('destroy');
    }
};

function initRemoteSelects() {
    const $ = window.jQuery;
    if (!$ || !$.fn.select2) {
        return;
    }

    document.querySelectorAll('select[data-remote]').forEach((selectEl) => {
        const endpoint = `/select-options/${selectEl.dataset.remote}`;

        odSelect2Init(selectEl, {
            minimumInputLength: 0,
            ajax: {
                url: endpoint,
                dataType: 'json',
                delay: 300,
                cache: true,
                data: (params) => ({ q: params.term || '', page: params.page || 1 }),
                processResults: (data, params) => {
                    params.page = params.page || 1;
                    return {
                        results: data.results || [],
                        pagination: { more: !!(data.pagination && data.pagination.more) },
                    };
                },
                transport: (params, success, failure) => {
                    $.ajax(params)
                        .done((data) => success(data))
                        .fail(() => {
                            success({
                                results: [{ id: '', text: 'Search failed — please try again', disabled: true }],
                                pagination: { more: false },
                            });
                        });
                },
            },
            templateResult: (data) => (data.loading ? 'Searching…' : data.text),
            templateSelection: (data) => data.text,
            language: {
                searching: () => 'Searching…',
                noResults: () => 'No matching records found.',
                errorLoading: () => 'Search failed — please try again.',
            },
        });
    });
}

function initLocalSelects() {
    document.querySelectorAll('select[data-od-select2]:not([data-remote])').forEach((selectEl) => {
        odSelect2Init(selectEl);
    });
}

function initUserProjectSiteAssignment() {
    if (typeof TomSelect !== 'undefined') {
        document.querySelectorAll('[data-tom-multi]').forEach((selectEl) => {
            if (selectEl.tomselect) {
                return;
            }
            new TomSelect(selectEl, {
                plugins: ['remove_button'],
                maxItems: null,
                create: false,
            });
        });
    }

    document.querySelectorAll('[data-cascade-assignment]').forEach((container) => {
        const projectSelect = container.querySelector('[data-assign-projects-select]');
        const siteSelect = container.querySelector('[data-assign-sites-select]');
        if (!projectSelect || !siteSelect) {
            return;
        }

        const allSites = Array.from(siteSelect.options).map((opt) => ({
            value: opt.value,
            text: opt.textContent.trim(),
            projectId: opt.getAttribute('data-project-id'),
            selected: opt.selected,
        }));

        if (typeof TomSelect !== 'undefined') {
            const projectTs = new TomSelect(projectSelect, {
                plugins: ['remove_button'],
                maxItems: null,
                create: false,
            });

            const siteTs = new TomSelect(siteSelect, {
                plugins: ['remove_button'],
                maxItems: null,
                create: false,
            });

            const syncSites = () => {
                const selectedProjects = new Set(projectTs.getValue());
                const currentSelectedSites = new Set(siteTs.getValue());

                siteTs.clear(true);
                siteTs.clearOptions();

                const allowedValues = [];
                allSites.forEach((site) => {
                    if (selectedProjects.has(site.projectId)) {
                        siteTs.addOption({ value: site.value, text: site.text });
                        if (currentSelectedSites.has(site.value)) {
                            allowedValues.push(site.value);
                        }
                    }
                });

                siteTs.refreshOptions(false);
                if (allowedValues.length) {
                    siteTs.setValue(allowedValues, true);
                }
            };

            projectTs.on('change', syncSites);
            syncSites();
        }
    });
}
