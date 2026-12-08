(function ($) {
    var form = document.getElementById('nh-faq-admin-form');
    var layout = document.querySelector('.nh-faq-admin-layout');

    if (!form || !layout) {
        return;
    }

    var topicList = document.getElementById('nh-faq-topics');
    var itemList = document.getElementById('nh-faq-items');
    var topicTemplate = document.getElementById('nh-faq-topic-template');
    var itemTemplate = document.getElementById('nh-faq-item-template');
    var activeTabField = document.getElementById('nh-faq-active-tab');
    var topicFilter = document.getElementById('nh-faq-topic-filter');
    var searchFilter = document.getElementById('nh-faq-admin-filter');
    var filterCount = document.getElementById('nh-faq-filter-count');
    var i18n = window.nhFaqAdmin || {};

    function slugify(value) {
        return String(value || '')
            .toLowerCase()
            .replace(/['"]/g, '')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    function setActiveTab(tab) {
        if (tab !== 'topics' && tab !== 'questions') {
            tab = 'topics';
        }

        layout.setAttribute('data-active-tab', tab);

        if (activeTabField) {
            activeTabField.value = tab;
        }

        layout.querySelectorAll('[data-nh-faq-tab]').forEach(function (link) {
            var isActive = link.getAttribute('data-nh-faq-tab') === tab;
            link.classList.toggle('nav-tab-active', isActive);
            link.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });

        layout.querySelectorAll('[data-nh-faq-panel]').forEach(function (panel) {
            var isActive = panel.getAttribute('data-nh-faq-panel') === tab;
            panel.classList.toggle('is-active', isActive);
            panel.hidden = !isActive;
        });

        if (window.history && window.history.replaceState) {
            try {
                var url = new URL(window.location.href);
                url.searchParams.set('page', 'nh-theme-faqs');
                url.searchParams.set('tab', tab);
                window.history.replaceState({}, '', url.toString());
            } catch (error) {
                // Keep the server-rendered tab when URL is unavailable.
            }
        }
    }

    function reindex() {
        if (topicList) {
            topicList.querySelectorAll('.nh-faq-topic-row').forEach(function (row, index) {
                row.querySelectorAll('[name]').forEach(function (field) {
                    field.name = field.name.replace(/nh_faq_topics\[[^\]]+\]/, 'nh_faq_topics[' + index + ']');
                });
            });
        }

        if (itemList) {
            itemList.querySelectorAll('.nh-faq-admin-item').forEach(function (row, index) {
                row.querySelectorAll('[name]').forEach(function (field) {
                    field.name = field.name.replace(/nh_faq_items\[[^\]]+\]/, 'nh_faq_items[' + index + ']');
                });

                var choices = row.querySelector('.nh-faq-item-topics');

                if (choices) {
                    choices.setAttribute('data-name', 'nh_faq_items[' + index + '][topics][]');
                }
            });
        }
    }

    function renumberTopicOrders() {
        if (!topicList) {
            return;
        }

        var order = 10;

        topicList.querySelectorAll('.nh-faq-topic-row:not(.is-blank)').forEach(function (row) {
            var field = row.querySelector('.nh-faq-topic-order');

            if (field) {
                field.value = String(order);
                order += 10;
            }
        });

        var blank = topicList.querySelector('.nh-faq-topic-row.is-blank .nh-faq-topic-order');

        if (blank) {
            blank.value = String(order);
        }
    }

    function keepBlankTopicLast() {
        if (!topicList) {
            return;
        }

        var blank = topicList.querySelector('.nh-faq-topic-row.is-blank');

        if (blank) {
            topicList.appendChild(blank);
        }
    }

    function keepBlankItemLast() {
        if (!itemList) {
            return;
        }

        var blank = itemList.querySelector('.nh-faq-admin-item.is-blank');

        if (blank) {
            itemList.appendChild(blank);
        }
    }

    function readTopics() {
        var topics = [];

        if (!topicList) {
            return topics;
        }

        topicList.querySelectorAll('.nh-faq-topic-row').forEach(function (row) {
            var labelField = row.querySelector('.nh-faq-topic-label');
            var idField = row.querySelector('.nh-faq-topic-id');
            var label = labelField ? labelField.value.trim() : '';

            if (!label) {
                return;
            }

            var id = idField ? idField.value.trim() : '';

            if (!id) {
                id = slugify(label);
                if (idField) {
                    idField.value = id;
                }
            }

            if (!id) {
                return;
            }

            syncTopicIdDisplay(row, id);
            topics.push({ id: id, label: label });
        });

        return topics;
    }

    function syncTopicIdDisplay(row, id) {
        var display = row ? row.querySelector('.nh-faq-topic-id-display') : null;

        if (display) {
            display.textContent = id || '';
        }
    }

    function refreshTopicFilterOptions() {
        if (!topicFilter) {
            return;
        }

        var current = topicFilter.value;
        var topics = readTopics();

        topicFilter.innerHTML = '';

        var all = document.createElement('option');
        all.value = '';
        all.textContent = i18n.allTopics || 'All topics';
        topicFilter.appendChild(all);

        var none = document.createElement('option');
        none.value = '__none__';
        none.textContent = i18n.noTopic || 'No topic';
        topicFilter.appendChild(none);

        topics.forEach(function (topic) {
            var option = document.createElement('option');
            option.value = topic.id;
            option.textContent = topic.label;
            topicFilter.appendChild(option);
        });

        var stillExists = current === '' || current === '__none__' || topics.some(function (topic) {
            return topic.id === current;
        });

        topicFilter.value = stillExists ? current : '';
    }

    function refreshItemTopicMeta(row) {
        var selected = [];
        var labels = [];

        row.querySelectorAll('.nh-faq-item-topics input[type="checkbox"]').forEach(function (input) {
            if (!input.checked) {
                return;
            }

            selected.push(input.value);
            var label = input.parentNode ? input.parentNode.textContent.trim() : input.value;
            labels.push(label);
        });

        row.setAttribute('data-topics', selected.join(' '));

        var chips = row.querySelector('.nh-faq-item-topic-chips');

        if (chips) {
            chips.innerHTML = '';
            labels.forEach(function (label) {
                var chip = document.createElement('span');
                chip.className = 'nh-faq-topic-chip';
                chip.textContent = label;
                chips.appendChild(chip);
            });
        }
    }

    function refreshTopicChoices() {
        var topics = readTopics();

        document.querySelectorAll('.nh-faq-item-topics').forEach(function (box) {
            var selected = {};

            box.querySelectorAll('input[type="checkbox"]').forEach(function (input) {
                if (input.checked) {
                    selected[input.value] = true;
                }
            });

            box.innerHTML = '';
            topics.forEach(function (topic) {
                var label = document.createElement('label');
                var input = document.createElement('input');
                input.type = 'checkbox';
                input.name = box.getAttribute('data-name') || '';
                input.value = topic.id;
                input.checked = !!selected[topic.id];
                label.appendChild(input);
                label.appendChild(document.createTextNode(' ' + topic.label));
                box.appendChild(label);
            });

            var row = box.closest('.nh-faq-admin-item');

            if (row) {
                refreshItemTopicMeta(row);
            }
        });

        refreshTopicFilterOptions();
        applyItemFilters();
    }

    function setItemExpanded(row, expanded) {
        row.classList.toggle('is-expanded', expanded);
        row.classList.toggle('is-collapsed', !expanded);

        var toggle = row.querySelector('.nh-faq-item-toggle');

        if (toggle) {
            toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        }
    }

    function applyItemFilters() {
        if (!itemList) {
            return;
        }

        var topicValue = topicFilter ? topicFilter.value : '';
        var query = searchFilter ? searchFilter.value.toLowerCase().trim() : '';
        var total = 0;
        var visible = 0;

        itemList.querySelectorAll('.nh-faq-admin-item').forEach(function (row) {
            if (row.classList.contains('is-blank')) {
                row.hidden = false;
                return;
            }

            total += 1;

            var topics = (row.getAttribute('data-topics') || '').split(/\s+/).filter(Boolean);
            var question = row.querySelector('.nh-faq-question');
            var text = question ? question.value.toLowerCase() : '';
            var topicMatch = true;

            if (topicValue === '__none__') {
                topicMatch = topics.length === 0;
            } else if (topicValue !== '') {
                topicMatch = topics.indexOf(topicValue) !== -1;
            }

            var searchMatch = query === '' || text.indexOf(query) !== -1;
            var show = topicMatch && searchMatch;

            row.hidden = !show;

            if (show) {
                visible += 1;
            }
        });

        if (filterCount) {
            if (topicValue === '' && query === '') {
                filterCount.textContent = i18n.dragHint || '';
            } else {
                var template = i18n.filterCount || 'Showing %1$d of %2$d questions. Clear filters to drag-reorder.';
                filterCount.textContent = template.replace('%1$d', String(visible)).replace('%2$d', String(total));
            }
        }

        refreshItemSortable(topicValue === '' && query === '');
    }

    function refreshItemSortable(enabled) {
        if (!itemList || !$.fn.sortable) {
            return;
        }

        var $list = $(itemList);

        if ($list.hasClass('ui-sortable')) {
            $list.sortable('destroy');
        }

        itemList.classList.toggle('is-sort-disabled', !enabled);

        if (!enabled) {
            return;
        }

        $list.sortable({
            handle: '.nh-faq-drag-handle',
            items: '> .nh-faq-admin-item:not(.is-blank)',
            axis: 'y',
            tolerance: 'pointer',
            placeholder: 'nh-faq-admin-item nh-faq-sortable-placeholder',
            start: function (event, ui) {
                ui.placeholder.height(ui.item.outerHeight());
            },
            update: function () {
                keepBlankItemLast();
                reindex();
            }
        });
    }

    function initTopicSortable() {
        if (!topicList || !$.fn.sortable) {
            return;
        }

        $(topicList).sortable({
            handle: '.nh-faq-drag-handle',
            items: '> .nh-faq-topic-row:not(.is-blank)',
            axis: 'y',
            tolerance: 'pointer',
            helper: function (event, ui) {
                ui.children().each(function () {
                    $(this).width($(this).width());
                });
                return ui;
            },
            update: function () {
                keepBlankTopicLast();
                renumberTopicOrders();
                reindex();
            }
        });
    }

    function nextTopicOrder() {
        var max = 0;

        if (!topicList) {
            return 10;
        }

        topicList.querySelectorAll('.nh-faq-topic-order').forEach(function (field) {
            var value = parseInt(field.value, 10);

            if (!isNaN(value) && value > max) {
                max = value;
            }
        });

        return max + 10;
    }

    function insertBeforeBlank(list, node, blankSelector) {
        var blank = list.querySelector(blankSelector);

        if (blank) {
            list.insertBefore(node, blank);
        } else {
            list.appendChild(node);
        }
    }

    layout.addEventListener('click', function (event) {
        var tabLink = event.target.closest('[data-nh-faq-tab]');

        if (tabLink && layout.contains(tabLink)) {
            event.preventDefault();
            setActiveTab(tabLink.getAttribute('data-nh-faq-tab'));
            return;
        }

        var toggle = event.target.closest('.nh-faq-item-toggle');

        if (toggle) {
            event.preventDefault();
            var row = toggle.closest('.nh-faq-admin-item');

            if (row) {
                setItemExpanded(row, !row.classList.contains('is-expanded'));
            }
            return;
        }

        var button = event.target.closest('button');

        if (!button) {
            return;
        }

        if (button.classList.contains('nh-faq-expand-all') && itemList) {
            itemList.querySelectorAll('.nh-faq-admin-item:not([hidden])').forEach(function (row) {
                setItemExpanded(row, true);
            });
            return;
        }

        if (button.classList.contains('nh-faq-collapse-all') && itemList) {
            itemList.querySelectorAll('.nh-faq-admin-item:not(.is-blank)').forEach(function (row) {
                setItemExpanded(row, false);
            });
            return;
        }

        if (button.classList.contains('nh-faq-add-topic') && topicTemplate && topicList) {
            var topicFragment = topicTemplate.content.cloneNode(true);
            var topicRow = topicFragment.querySelector('.nh-faq-topic-row');

            if (topicRow) {
                topicRow.classList.remove('is-blank');
                insertBeforeBlank(topicList, topicRow, '.nh-faq-topic-row.is-blank');

                var orderField = topicRow.querySelector('.nh-faq-topic-order');

                if (orderField) {
                    orderField.value = String(nextTopicOrder());
                }

                reindex();
                refreshTopicChoices();

                var topicLabel = topicRow.querySelector('.nh-faq-topic-label');

                if (topicLabel) {
                    topicLabel.focus();
                }
            }
            return;
        }

        if (button.classList.contains('nh-faq-add-item') && itemTemplate && itemList) {
            var itemFragment = itemTemplate.content.cloneNode(true);
            var itemRow = itemFragment.querySelector('.nh-faq-admin-item');

            if (itemRow) {
                itemRow.classList.remove('is-blank');
                itemRow.classList.add('is-expanded');
                itemRow.classList.remove('is-collapsed');
                insertBeforeBlank(itemList, itemRow, '.nh-faq-admin-item.is-blank');
                reindex();
                refreshTopicChoices();
                setItemExpanded(itemRow, true);

                var questionField = itemRow.querySelector('.nh-faq-question');

                if (questionField) {
                    questionField.focus();
                }
            }
        }
    });

    form.addEventListener('input', function (event) {
        if (event.target.classList.contains('nh-faq-topic-label') || event.target.classList.contains('nh-faq-delete')) {
            var row = event.target.closest('.nh-faq-topic-row');

            if (row && event.target.classList.contains('nh-faq-topic-label')) {
                var idField = row.querySelector('.nh-faq-topic-id');
                var labelField = row.querySelector('.nh-faq-topic-label');

                if (idField && labelField && !idField.dataset.keep) {
                    var previousId = idField.value;
                    var nextId = slugify(labelField.value);

                    if (previousId && nextId && previousId !== nextId) {
                        document.querySelectorAll('.nh-faq-item-topics input').forEach(function (input) {
                            if (input.value === previousId) {
                                input.value = nextId;
                            }
                        });
                    }

                    idField.value = nextId;
                    syncTopicIdDisplay(row, nextId);
                } else if (idField) {
                    syncTopicIdDisplay(row, idField.value);
                }

                if (labelField && labelField.value.trim() !== '') {
                    row.classList.remove('is-blank');
                }
            }

            var deleted = event.target.closest('.nh-faq-admin-item, .nh-faq-topic-row');

            if (deleted && event.target.classList.contains('nh-faq-delete')) {
                deleted.classList.toggle('is-deleted', event.target.checked);
            }

            reindex();
            refreshTopicChoices();
        }

        if (event.target.classList.contains('nh-faq-question')) {
            var item = event.target.closest('.nh-faq-admin-item');
            var summary = item ? item.querySelector('.nh-faq-item-summary') : null;

            if (summary) {
                summary.textContent = event.target.value.trim() || (i18n.newQuestion || 'New question');
            }

            if (item && event.target.value.trim() !== '') {
                item.classList.remove('is-blank');
            }

            applyItemFilters();
        }

        if (event.target.matches('.nh-faq-item-topics input[type="checkbox"]')) {
            var topicItem = event.target.closest('.nh-faq-admin-item');

            if (topicItem) {
                refreshItemTopicMeta(topicItem);
                applyItemFilters();
            }
        }

        if (event.target.id === 'nh-faq-admin-filter') {
            applyItemFilters();
        }
    });

    if (topicFilter) {
        topicFilter.addEventListener('change', applyItemFilters);
    }

    form.addEventListener('submit', function () {
        keepBlankTopicLast();
        keepBlankItemLast();
        renumberTopicOrders();
        reindex();
        refreshTopicChoices();
    });

    var restore = document.getElementById('nh-faq-restore');

    if (restore) {
        restore.addEventListener('submit', function (event) {
            var message = restore.getAttribute('data-confirm') || '';

            if (message && !window.confirm(message)) {
                event.preventDefault();
            }
        });
    }

    setActiveTab(layout.getAttribute('data-active-tab') || 'topics');
    initTopicSortable();
    refreshTopicFilterOptions();
    applyItemFilters();
    renumberTopicOrders();
})(jQuery);
