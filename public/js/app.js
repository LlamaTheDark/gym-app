(function () {
    const pad = (value) => String(value).padStart(2, '0');
    const themeStorageKey = 'gym-tracker.theme';
    const allowedThemes = ['classic', 'neovim'];
    const themeLabels = { classic: 'Classic', neovim: 'Neovim' };

    const updateThemeMenu = () => {
        const currentTheme = allowedThemes.includes(document.documentElement.dataset.theme)
            ? document.documentElement.dataset.theme
            : 'classic';

        document.querySelectorAll('[data-theme-label]').forEach((label) => {
            label.textContent = themeLabels[currentTheme];
        });

        document.querySelectorAll('[data-theme-choice]').forEach((choice) => {
            choice.setAttribute('aria-pressed', choice.dataset.themeChoice === currentTheme ? 'true' : 'false');
        });
    };

    const applyDeviceTheme = (theme) => {
        if (!allowedThemes.includes(theme)) return;

        const root = document.documentElement;
        const isNeovim = theme === 'neovim';
        root.dataset.theme = theme;
        root.style.colorScheme = isNeovim ? 'dark' : 'light';
        document.querySelector('#theme-color')?.setAttribute('content', isNeovim ? '#1a1b26' : '#f6f4ec');

        try {
            localStorage.setItem(themeStorageKey, theme);
        } catch (error) {
            // The selected theme still applies for this page when storage is restricted.
        }

        updateThemeMenu();
    };

    document.querySelectorAll('[data-theme-choice]').forEach((choice) => {
        if (choice.closest('form')) return;

        choice.addEventListener('click', () => {
            applyDeviceTheme(choice.dataset.themeChoice);
            choice.closest('[data-theme-menu]')?.removeAttribute('open');
        });
    });

    document.addEventListener('click', (event) => {
        document.querySelectorAll('[data-theme-menu][open]').forEach((menu) => {
            if (!menu.contains(event.target)) menu.removeAttribute('open');
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;

        document.querySelectorAll('[data-theme-menu][open]').forEach((menu) => {
            menu.removeAttribute('open');
            menu.querySelector('summary')?.focus();
        });
    });

    updateThemeMenu();


    document.querySelectorAll('[data-default-now]').forEach((input) => {
        if (input.value) return;

        const now = new Date();
        input.value = [
            now.getFullYear(),
            pad(now.getMonth() + 1),
            pad(now.getDate()),
        ].join('-') + 'T' + [pad(now.getHours()), pad(now.getMinutes())].join(':');
    });

    document.querySelectorAll('[data-auto-submit]').forEach((select) => {
        select.addEventListener('change', () => {
            select.form?.requestSubmit();
        });
    });

    document.querySelectorAll('[data-set-credit-row]').forEach((row) => {
        const hiddenInput = row.querySelector('[data-set-credit-input]');
        const presetButtons = row.querySelectorAll('[data-set-credit-option]');
        const customButton = row.querySelector('[data-set-credit-custom-toggle]');
        const customWrap = row.querySelector('[data-set-credit-custom-wrap]');
        const customInput = row.querySelector('[data-set-credit-custom]');
        const checkbox = row.querySelector('[data-set-credit-checkbox]');

        if (!hiddenInput || !customButton || !customWrap || !customInput) return;

        const setActiveButton = (activeButton) => {
            [...presetButtons, customButton].forEach((button) => {
                const isActive = button === activeButton;
                button.classList.toggle('is-active', isActive);
                button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            });
        };

        const selectPreset = (button) => {
            hiddenInput.value = button.dataset.setCreditOption || '1';
            customWrap.classList.add('is-hidden');
            setActiveButton(button);
        };

        const selectCustom = () => {
            const value = customInput.value || hiddenInput.value || '1';
            hiddenInput.value = value;
            customInput.value = value;
            customWrap.classList.remove('is-hidden');
            setActiveButton(customButton);
            customInput.focus();
        };

        presetButtons.forEach((button) => {
            button.addEventListener('click', () => selectPreset(button));
        });

        customButton.addEventListener('click', selectCustom);

        customInput.addEventListener('input', () => {
            hiddenInput.value = customInput.value;
        });

        checkbox?.addEventListener('change', () => {
            row.classList.toggle('is-selected', checkbox.checked);
        });
    });

    document.querySelectorAll('[data-goal-estimate-option]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.querySelector('[data-goal-current-value]');
            const value = button.dataset.goalEstimateValue;

            if (!input || !value) return;

            input.value = value;
            document.querySelectorAll('[data-goal-estimate-option]').forEach((option) => {
                option.classList.toggle('is-active', option === button);
            });
        });
    });



    const closeSearchSelect = (wrapper) => {
        const menu = wrapper.querySelector('[data-search-select-menu]');
        const input = wrapper.querySelector('[data-search-select-search]');
        if (!menu || !input) return;

        menu.hidden = true;
        input.setAttribute('aria-expanded', 'false');
    };

    const closeOtherSearchSelects = (currentWrapper) => {
        document.querySelectorAll('[data-search-select-wrapper]').forEach((wrapper) => {
            if (wrapper !== currentWrapper) {
                closeSearchSelect(wrapper);
            }
        });
    };

    const initSearchSelects = () => {
        document.querySelectorAll('select[data-search-select]').forEach((select, index) => {
            if (select.dataset.searchSelectEnhanced === 'true') return;

            const wrapper = document.createElement('div');
            const control = document.createElement('div');
            const input = document.createElement('input');
            const toggle = document.createElement('button');
            const menu = document.createElement('div');
            const optionsWrap = document.createElement('div');
            const required = select.required;
            const listId = `${select.id || `search-select-${index}`}-options`;
            let activeIndex = -1;
            let visibleOptions = [];
            let searchQuery = '';
            let skipNextSelectSync = false;

            select.dataset.searchSelectEnhanced = 'true';
            select.dataset.searchSelectRequired = required ? 'true' : 'false';
            select.required = false;
            select.classList.add('search-select-native');
            select.setAttribute('aria-hidden', 'true');
            select.tabIndex = -1;

            wrapper.className = 'search-select';
            wrapper.dataset.searchSelectWrapper = 'true';
            control.className = 'search-select-control';

            input.type = 'search';
            input.className = 'search-select-input';
            input.dataset.searchSelectSearch = 'true';
            input.placeholder = select.dataset.searchSelectPlaceholder || 'Search options';
            input.autocomplete = 'off';
            input.spellcheck = false;
            input.disabled = select.disabled;
            input.required = required;
            input.setAttribute('role', 'combobox');
            input.setAttribute('aria-expanded', 'false');
            input.setAttribute('aria-autocomplete', 'list');
            input.setAttribute('aria-controls', listId);

            toggle.type = 'button';
            toggle.className = 'search-select-toggle';
            toggle.textContent = '⌄';
            toggle.disabled = select.disabled;
            toggle.setAttribute('aria-label', 'Show options');
            toggle.setAttribute('aria-controls', listId);

            menu.className = 'search-select-menu';
            menu.hidden = true;
            menu.dataset.searchSelectMenu = 'true';
            optionsWrap.className = 'search-select-options';
            optionsWrap.id = listId;
            optionsWrap.setAttribute('role', 'listbox');

            menu.append(optionsWrap);
            control.append(input, toggle);
            select.parentNode.insertBefore(wrapper, select);
            wrapper.append(select, control, menu);

            const allOptions = () => Array.from(select.options)
                .filter((option) => !option.disabled)
                .map((option) => ({
                    value: option.value,
                    label: option.textContent.trim(),
                    isBlank: option.value === '',
                }));

            const selectedOption = () => {
                const option = select.selectedOptions[0];
                if (!option) return null;

                return {
                    value: option.value,
                    label: option.textContent.trim(),
                    isBlank: option.value === '',
                };
            };

            const selectedInputValue = () => {
                const option = selectedOption();
                if (!option) return '';
                if (option.isBlank) return '';

                return option.label;
            };

            const updateValidity = () => {
                if (!required) {
                    input.setCustomValidity('');
                    return true;
                }

                const isValid = select.value !== '';
                input.setCustomValidity(isValid ? '' : 'Please choose an exercise.');
                return isValid;
            };

            const dispatchSelectChange = () => {
                select.dispatchEvent(new Event('change', { bubbles: true }));
            };

            const setActiveIndex = (nextIndex) => {
                activeIndex = nextIndex;
                optionsWrap.querySelectorAll('[data-search-select-option]').forEach((button, buttonIndex) => {
                    const active = buttonIndex === activeIndex;
                    button.classList.toggle('is-active', active);
                    if (active) {
                        button.scrollIntoView({ block: 'nearest' });
                    }
                });
            };

            const optionMatches = (option, query) => {
                if (required && option.isBlank) return false;
                if (!query) return true;

                return option.label.toLowerCase().includes(query.toLowerCase());
            };

            const renderOptions = () => {
                visibleOptions = allOptions().filter((option) => optionMatches(option, searchQuery));
                optionsWrap.replaceChildren();
                activeIndex = visibleOptions.length ? 0 : -1;

                if (!visibleOptions.length) {
                    const empty = document.createElement('div');
                    empty.className = 'search-select-empty';
                    empty.textContent = select.dataset.searchSelectEmpty || 'No options found.';
                    optionsWrap.append(empty);
                    return;
                }

                visibleOptions.forEach((option, optionIndex) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'search-select-option';
                    button.dataset.searchSelectOption = 'true';
                    button.textContent = option.label;
                    button.setAttribute('role', 'option');
                    button.setAttribute('aria-selected', select.value === option.value ? 'true' : 'false');
                    button.classList.toggle('is-selected', select.value === option.value);
                    button.classList.toggle('is-active', optionIndex === activeIndex);

                    button.addEventListener('mousedown', (event) => {
                        event.preventDefault();
                    });
                    button.addEventListener('click', () => {
                        select.value = option.value;
                        input.value = selectedInputValue();
                        searchQuery = '';
                        updateValidity();
                        renderOptions();
                        closeSearchSelect(wrapper);
                        dispatchSelectChange();
                        input.focus();
                    });

                    optionsWrap.append(button);
                });
            };

            const openMenu = () => {
                if (select.disabled) return;

                closeOtherSearchSelects(wrapper);
                if (input.value === selectedInputValue()) {
                    searchQuery = '';
                }
                renderOptions();
                menu.hidden = false;
                input.setAttribute('aria-expanded', 'true');
            };

            const syncInputFromSelect = () => {
                input.value = selectedInputValue();
                searchQuery = '';
                updateValidity();
                renderOptions();
            };

            input.value = selectedInputValue();
            updateValidity();

            input.addEventListener('focus', openMenu);
            input.addEventListener('input', () => {
                searchQuery = input.value.trim();

                if (input.value !== selectedInputValue() && select.value !== '') {
                    skipNextSelectSync = true;
                    select.value = '';
                    dispatchSelectChange();
                }

                updateValidity();
                openMenu();
                renderOptions();
            });

            input.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeSearchSelect(wrapper);
                    return;
                }

                if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    openMenu();
                    if (visibleOptions.length) {
                        setActiveIndex(Math.min(activeIndex + 1, visibleOptions.length - 1));
                    }
                    return;
                }

                if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    openMenu();
                    if (visibleOptions.length) {
                        setActiveIndex(Math.max(activeIndex - 1, 0));
                    }
                    return;
                }

                if (event.key === 'Enter' && !menu.hidden) {
                    event.preventDefault();
                    const option = visibleOptions[activeIndex];
                    if (!option) return;

                    select.value = option.value;
                    input.value = selectedInputValue();
                    searchQuery = '';
                    updateValidity();
                    renderOptions();
                    closeSearchSelect(wrapper);
                    dispatchSelectChange();
                }
            });

            toggle.addEventListener('click', () => {
                if (menu.hidden) {
                    openMenu();
                    input.focus();
                } else {
                    closeSearchSelect(wrapper);
                }
            });

            select.addEventListener('change', () => {
                if (skipNextSelectSync) {
                    skipNextSelectSync = false;
                    updateValidity();
                    renderOptions();
                    return;
                }

                syncInputFromSelect();
            });

            select.form?.addEventListener('reset', () => {
                window.setTimeout(syncInputFromSelect, 0);
            });

            select.form?.addEventListener('submit', (event) => {
                if (updateValidity()) return;

                event.preventDefault();
                openMenu();
                input.focus();
                input.reportValidity();
            });
        });
    };

    initSearchSelects();

    document.addEventListener('click', (event) => {
        document.querySelectorAll('[data-search-select-wrapper]').forEach((wrapper) => {
            if (!wrapper.contains(event.target)) {
                closeSearchSelect(wrapper);
            }
        });
    });


    document.querySelectorAll('[data-recent-log-select]').forEach((select) => {
        const form = select.closest('form');
        const picker = form?.querySelector('[data-recent-log-picker]');
        const status = picker?.querySelector('[data-recent-log-status]');
        const options = picker?.querySelector('[data-recent-log-options]');
        let requestToken = 0;

        if (!form || !picker || !status || !options) return;

        const setStatus = (message) => {
            status.textContent = message;
        };

        const clearOptions = () => {
            options.replaceChildren();
        };

        const input = (name) => form.querySelector(`[name="${name}"]`);

        const fillFromLog = (log, button) => {
            const sets = input('sets');
            const reps = input('reps');
            const weight = input('weight');
            const rpe = input('rpe');
            const countsTowardGoals = form.querySelector('input[name="counts_toward_goals"][type="checkbox"]');

            if (sets) sets.value = log.sets || '';
            if (reps) reps.value = log.reps || '';
            if (weight) weight.value = log.weight || '';
            if (rpe) rpe.value = log.rpe || '';
            if (countsTowardGoals) countsTowardGoals.checked = Boolean(log.counts_toward_goals);

            options.querySelectorAll('[data-recent-log-option]').forEach((option) => {
                option.classList.toggle('is-active', option === button);
            });
        };

        const renderLogs = (logs) => {
            clearOptions();

            if (!logs.length) {
                setStatus('No recent entries yet.');
                return;
            }

            setStatus('Tap a previous entry to fill sets, reps, weight, and RPE.');

            logs.forEach((log) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'estimate-option recent-log-option';
                button.dataset.recentLogOption = 'true';

                const main = document.createElement('span');
                main.className = 'estimate-option-main';

                const date = document.createElement('strong');
                date.textContent = log.display_date || 'Recent entry';

                const work = document.createElement('span');
                work.textContent = log.display_work || '';

                const result = document.createElement('span');
                result.className = 'estimate-option-result';
                result.textContent = log.display_time || '';

                main.append(date, work);
                button.append(main, result);
                button.addEventListener('click', () => fillFromLog(log, button));
                options.append(button);
            });
        };

        const loadLogs = async () => {
            const exerciseId = select.value;
            requestToken += 1;
            const token = requestToken;

            clearOptions();

            if (!exerciseId) {
                setStatus('Choose an exercise to see recent entries.');
                return;
            }

            setStatus('Loading recent entries…');

            try {
                const params = new URLSearchParams();
                const excludeLogId = picker.dataset.recentLogExcludeId || '';
                if (excludeLogId) {
                    params.set('exclude_log_id', excludeLogId);
                }

                const query = params.toString();
                const response = await fetch(`/exercises/${encodeURIComponent(exerciseId)}/recent-logs${query ? `?${query}` : ''}`, {
                    headers: {
                        'Accept': 'application/json',
                    },
                });

                if (!response.ok) {
                    throw new Error('Could not load recent logs.');
                }

                const data = await response.json();
                if (token !== requestToken) return;

                renderLogs(Array.isArray(data.logs) ? data.logs : []);
            } catch (error) {
                if (token !== requestToken) return;
                clearOptions();
                setStatus('Could not load recent entries.');
            }
        };

        select.addEventListener('change', loadLogs);
        loadLogs();
    });

    document.querySelectorAll('[data-exercise-log-order]').forEach((root) => {
        const reorderUrl = root.dataset.reorderUrl || '';
        const csrfToken = root.dataset.csrfToken || '';
        const status = root.querySelector('[data-reorder-status]');
        const handles = Array.from(root.querySelectorAll('[data-reorder-handle]'));
        const stepButtons = Array.from(root.querySelectorAll('[data-reorder-step]'));

        if (!reorderUrl || !csrfToken || !status || (handles.length === 0 && stepButtons.length === 0)) return;

        root.querySelectorAll('[data-reorder-column]').forEach((column) => {
            column.hidden = false;
        });
        status.hidden = false;

        const instructions = status.textContent;
        let saving = false;
        let activeDrag = null;
        let scrollFrame = null;
        let keyboardTimer = null;
        let keyboardSnapshot = null;

        const rowsForDay = (day, tbody) => Array.from(tbody.querySelectorAll('[data-exercise-log-row]'))
            .filter((row) => row.dataset.logDay === day);

        const snapshotFor = (row) => {
            const tbody = row.closest('tbody');
            const day = row.dataset.logDay || '';
            const rows = tbody ? rowsForDay(day, tbody) : [];

            return {
                day,
                tbody,
                rows,
                after: rows.length ? rows[rows.length - 1].nextElementSibling : null,
                ids: rows.map((dayRow) => dayRow.dataset.logId || ''),
            };
        };

        const currentIds = (snapshot) => rowsForDay(snapshot.day, snapshot.tbody)
            .map((row) => row.dataset.logId || '');

        const restoreSnapshot = (snapshot) => {
            snapshot.rows.forEach((row) => {
                snapshot.tbody.insertBefore(row, snapshot.after);
            });
        };
        const updateStepButtons = () => {
            stepButtons.forEach((button) => {
                const row = button.closest('[data-exercise-log-row]');
                if (!row) return;

                const snapshot = snapshotFor(row);
                const index = snapshot.rows.indexOf(row);
                const direction = Number(button.dataset.reorderStep || 0);
                button.disabled = saving || !snapshot.rows[index + direction];
            });
        };

        const setSaving = (isSaving) => {
            saving = isSaving;
            root.classList.toggle('is-saving', isSaving);
            handles.forEach((handle) => {
                handle.disabled = isSaving;
            });
            stepButtons.forEach((button) => {
                button.disabled = isSaving;
            });
            if (!isSaving) {
                updateStepButtons();
            }
        };

        updateStepButtons();

        const saveOrder = async (snapshot) => {
            const ids = currentIds(snapshot);
            const params = new URLSearchParams();
            params.set('_csrf', csrfToken);
            ids.forEach((id) => params.append('log_ids[]', id));

            setSaving(true);
            status.textContent = 'Saving exercise order…';

            try {
                const response = await fetch(reorderUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                    },
                    body: params.toString(),
                    keepalive: true,
                });
                const data = await response.json().catch(() => ({}));

                if (!response.ok || data.ok !== true) {
                    throw new Error(data.error || 'Could not save the exercise order.');
                }

                status.textContent = 'Exercise order saved.';
            } catch (error) {
                restoreSnapshot(snapshot);
                status.textContent = error instanceof Error
                    ? error.message
                    : 'Could not save the exercise order. Refresh and try again.';
            } finally {
                setSaving(false);
            }
        };

        const stopAutoScroll = () => {
            if (scrollFrame !== null) {
                window.cancelAnimationFrame(scrollFrame);
                scrollFrame = null;
            }
        };

        const autoScroll = () => {
            if (!activeDrag) {
                scrollFrame = null;
                return;
            }

            const edge = 72;
            const speed = 14;
            if (activeDrag.clientY < edge) {
                window.scrollBy(0, -speed);
            } else if (activeDrag.clientY > window.innerHeight - edge) {
                window.scrollBy(0, speed);
            }

            scrollFrame = window.requestAnimationFrame(autoScroll);
        };

        const finishDrag = (cancelled = false) => {
            if (!activeDrag) return;

            const drag = activeDrag;
            activeDrag = null;
            stopAutoScroll();
            drag.row.classList.remove('is-dragging');
            root.classList.remove('is-dragging');

            if (drag.handle.hasPointerCapture?.(drag.pointerId)) {
                drag.handle.releasePointerCapture(drag.pointerId);
            }

            const changed = currentIds(drag.snapshot).join(',') !== drag.snapshot.ids.join(',');
            if (cancelled) {
                restoreSnapshot(drag.snapshot);
                status.textContent = instructions;
            } else if (changed) {
                void saveOrder(drag.snapshot);
            } else {
                status.textContent = instructions;
            }
        };

        handles.forEach((handle) => {
            handle.addEventListener('pointerdown', (event) => {
                if (saving || activeDrag || keyboardTimer !== null || (!event.isPrimary && event.pointerType !== 'mouse')) return;
                if (event.pointerType === 'mouse' && event.button !== 0) return;

                const row = handle.closest('[data-exercise-log-row]');
                if (!row) return;

                event.preventDefault();
                const snapshot = snapshotFor(row);
                if (snapshot.rows.length < 2) return;

                activeDrag = {
                    handle,
                    row,
                    snapshot,
                    pointerId: event.pointerId,
                    clientY: event.clientY,
                };
                handle.setPointerCapture(event.pointerId);
                row.classList.add('is-dragging');
                root.classList.add('is-dragging');
                status.textContent = 'Moving exercise. Release to save the order.';
                scrollFrame = window.requestAnimationFrame(autoScroll);
            });

            handle.addEventListener('keydown', (event) => {
                if (!['ArrowUp', 'ArrowDown'].includes(event.key) || saving || activeDrag) return;

                const row = handle.closest('[data-exercise-log-row]');
                if (!row) return;

                const snapshot = snapshotFor(row);
                const index = snapshot.rows.indexOf(row);
                const targetIndex = event.key === 'ArrowUp' ? index - 1 : index + 1;
                const target = snapshot.rows[targetIndex];
                if (!target) return;

                event.preventDefault();
                if (keyboardSnapshot === null) {
                    keyboardSnapshot = snapshot;
                }

                if (event.key === 'ArrowUp') {
                    snapshot.tbody.insertBefore(row, target);
                } else {
                    snapshot.tbody.insertBefore(row, target.nextElementSibling);
                }

                handle.focus();
                status.textContent = 'Exercise moved. Saving order…';
                if (keyboardTimer !== null) {
                    window.clearTimeout(keyboardTimer);
                }
                keyboardTimer = window.setTimeout(() => {
                    const saveSnapshot = keyboardSnapshot;
                    keyboardSnapshot = null;
                    keyboardTimer = null;
                    if (saveSnapshot) {
                        void saveOrder(saveSnapshot);
                    }
                }, 250);
            });
        });

        stepButtons.forEach((button) => {
            button.addEventListener('click', () => {
                if (saving || activeDrag || keyboardTimer !== null) return;

                const row = button.closest('[data-exercise-log-row]');
                if (!row) return;

                const snapshot = snapshotFor(row);
                const index = snapshot.rows.indexOf(row);
                const direction = Number(button.dataset.reorderStep || 0);
                const target = snapshot.rows[index + direction];
                if (!target) return;

                if (direction < 0) {
                    snapshot.tbody.insertBefore(row, target);
                } else {
                    snapshot.tbody.insertBefore(row, target.nextElementSibling);
                }

                button.focus();
                updateStepButtons();
                status.textContent = 'Exercise moved. Saving order…';
                void saveOrder(snapshot);
            });
        });

        root.addEventListener('pointermove', (event) => {
            if (!activeDrag || event.pointerId !== activeDrag.pointerId) return;

            event.preventDefault();
            activeDrag.clientY = event.clientY;
            const target = document.elementFromPoint(event.clientX, event.clientY)?.closest('[data-exercise-log-row]');
            if (!target
                || target === activeDrag.row
                || target.dataset.logDay !== activeDrag.snapshot.day
                || target.closest('tbody') !== activeDrag.snapshot.tbody) {
                return;
            }

            const bounds = target.getBoundingClientRect();
            const insertBefore = event.clientY < bounds.top + bounds.height / 2;
            activeDrag.snapshot.tbody.insertBefore(
                activeDrag.row,
                insertBefore ? target : target.nextElementSibling,
            );
        });

        root.addEventListener('pointerup', (event) => {
            if (activeDrag && event.pointerId === activeDrag.pointerId) {
                finishDrag(false);
            }
        });

        root.addEventListener('pointercancel', (event) => {
            if (activeDrag && event.pointerId === activeDrag.pointerId) {
                finishDrag(true);
            }
        });
    });

    document.querySelectorAll('[data-workout-plan-form]').forEach((form) => {
        const items = form.querySelector('[data-workout-plan-items]');
        const template = form.querySelector('[data-workout-plan-template]');
        const addButton = form.querySelector('[data-workout-plan-add]');
        let nextKey = items?.querySelectorAll('[data-workout-plan-item]').length || 0;

        if (!items || !template || !addButton) return;

        const rows = () => Array.from(items.querySelectorAll('[data-workout-plan-item]'));

        const renumber = () => {
            const currentRows = rows();
            currentRows.forEach((row, index) => {
                const position = row.querySelector('[data-workout-plan-position]');
                if (position) position.textContent = `Exercise ${index + 1}`;

                row.querySelectorAll('[data-workout-plan-field]').forEach((field) => {
                    const fieldName = field.dataset.workoutPlanField;
                    if (fieldName) field.name = `items[${index}][${fieldName}]`;
                });

                const up = row.querySelector('[data-workout-plan-move="-1"]');
                const down = row.querySelector('[data-workout-plan-move="1"]');
                const remove = row.querySelector('[data-workout-plan-remove]');
                if (up) up.disabled = index === 0;
                if (down) down.disabled = index === currentRows.length - 1;
                if (remove) remove.disabled = currentRows.length === 1;
            });
        };

        const bindRow = (row) => {
            row.querySelectorAll('[data-workout-plan-move]').forEach((button) => {
                button.addEventListener('click', () => {
                    const currentRows = rows();
                    const index = currentRows.indexOf(row);
                    const direction = Number(button.dataset.workoutPlanMove || 0);
                    const target = currentRows[index + direction];
                    if (!target) return;

                    if (direction < 0) {
                        items.insertBefore(row, target);
                    } else {
                        items.insertBefore(row, target.nextElementSibling);
                    }
                    button.focus();
                    renumber();
                });
            });

            row.querySelector('[data-workout-plan-remove]')?.addEventListener('click', () => {
                if (rows().length <= 1) return;
                row.remove();
                renumber();
            });
        };

        rows().forEach(bindRow);
        renumber();

        addButton.addEventListener('click', () => {
            const fragment = template.content.cloneNode(true);
            const row = fragment.querySelector('[data-workout-plan-item]');
            if (!row) return;

            row.querySelectorAll('[id], [for], [name]').forEach((element) => {
                ['id', 'for', 'name'].forEach((attribute) => {
                    const value = element.getAttribute(attribute);
                    if (value?.includes('__KEY__')) {
                        element.setAttribute(attribute, value.replaceAll('__KEY__', String(nextKey)));
                    }
                });
            });
            nextKey += 1;
            bindRow(row);
            items.append(fragment);
            renumber();
            initSearchSelects();

            const exerciseSelect = row.querySelector('select[data-search-select]');
            const searchInput = exerciseSelect?.closest('[data-search-select-wrapper]')
                ?.querySelector('[data-search-select-search]');
            searchInput?.focus();
        });

        form.addEventListener('submit', renumber);
    });

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.dataset.confirm || 'Are you sure?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

})();
