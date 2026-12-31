/*
 * Behaviour of the new admin design, loaded only on the screens in application/config/admin_ui.php.
 * It changes how things look: no request is sent, and no form field and no link is changed.
 *
 * Classes on the header cells of a list (<th>), copied to the cells below:
 *   ui-main  shown on the phone card, the other columns are behind "More details"
 *   ui-num   amount or number, right-aligned
 *   ui-fix   stays at the left while scrolling sideways
 *   ui-act   actions, stay at the right while scrolling sideways
 */
(function() {
    'use strict';

    var body = document.body;
    var desktop = window.matchMedia('(min-width: 1170px)');

    function each(list, callback) {
        Array.prototype.forEach.call(list, callback);
    }

    function make(tag, className, html) {
        var element = document.createElement(tag);
        element.className = className;
        element.innerHTML = html || '';
        return element;
    }

    function save(name, value) {
        try {
            localStorage.setItem(name, value);
        } catch (e) {}
    }

    body.classList.add('ui-js');

    /* Menu: groups, narrow on the desktop, over the page on phone and tablet */
    var side = document.getElementById('ui-side');
    var menuButton = document.getElementById('ui-menu-button');

    each(side.querySelectorAll('.ui-group-name'), function(name) {
        name.addEventListener('click', function() {
            var open = !name.parentNode.classList.toggle('is-closed');
            var saved = {};
            name.setAttribute('aria-expanded', open);
            try {
                saved = JSON.parse(localStorage.getItem('adminMenuGroups')) || {};
            } catch (e) {}
            saved[name.textContent.trim()] = open;
            save('adminMenuGroups', JSON.stringify(saved));
        });
    });

    function menuState() {
        var narrow = desktop.matches && body.classList.contains('ui-narrow');
        menuButton.setAttribute('aria-expanded', desktop.matches ? !narrow : body.classList.contains('ui-menu-open'));
        each(side.querySelectorAll('.ui-name'), function(name) {
            if (narrow) name.parentNode.title = name.textContent;
            else name.parentNode.removeAttribute('title');
        });
    }

    function openMenu(open) {
        body.classList.toggle('ui-menu-open', open);
        menuState();
        if (open) (side.querySelector('a.active') || side.querySelector('a')).focus();
    }

    menuButton.addEventListener('click', function() {
        if (desktop.matches) {
            save('adminMenuNarrow', body.classList.toggle('ui-narrow') ? '1' : '0');
            menuState();
            window.dispatchEvent(new Event('resize'));
        } else {
            openMenu(!body.classList.contains('ui-menu-open'));
        }
    });
    document.getElementById('ui-shade').addEventListener('click', function() {
        openMenu(false);
    });
    menuState();

    /* Lists: name of the column on every cell for the phone cards, and the classes of the header cells */
    function prepareRows(table) {
        var heads = table.tHead && table.tHead.rows.length ? table.tHead.rows[0].cells : [];
        var hasMain = !!(table.tHead && table.tHead.querySelector('.ui-main'));
        each(table.tBodies, function(tbody) {
            each(tbody.rows, function(row) {
                var fixed = 0;
                if (row.cells.length < heads.length) return; // "No records match."
                each(heads, function(head, i) {
                    var cell = row.cells[i];
                    var label = head.textContent.trim();
                    cell.setAttribute('data-label', label);
                    cell.classList.toggle('ui-long', label.length > 17); // two lines on the phone
                    each(['ui-num', 'ui-act'], function(name) {
                        if (head.classList.contains(name)) cell.classList.add(name);
                    });
                    if (head.classList.contains('ui-fix')) cell.classList.add('ui-fix', 'ui-fix-' + (++fixed));
                    if (hasMain && !head.classList.contains('ui-main')) cell.classList.add('ui-extra');
                });
                // in the cell of the actions if there is one: DataTables stops at a cell without a column
                if (hasMain && row.querySelector('.ui-extra') && !row.querySelector('.ui-more')) {
                    (row.querySelector('td.ui-act') || row.appendChild(make('td', 'ui-foot'))).insertAdjacentHTML('beforeend',
                        '<button type="button" class="btn btn-sm ui-more" aria-expanded="false">More details</button>');
                }
            });
        });
    }

    function prepareList(box) {
        var table = box.querySelector('table');
        if (!table || !table.tHead) return;
        table.classList.add('ui-list');
        prepareRows(table);
        each(table.tBodies, function(tbody) {
            new MutationObserver(function() {
                prepareRows(table);
            }).observe(tbody, { childList: true });
        });

        var fixed = 0;
        each(table.tHead.querySelectorAll('.ui-fix'), function(head) {
            head.classList.add('ui-fix-' + (++fixed));
        });

        // the page is often shorter than the list: the bar for scrolling sideways stays at the lower edge of the window
        var hint = make('p', 'ui-scroll-hint', '<i class="fa-solid fa-arrows-left-right" aria-hidden="true"></i> Scroll sideways for more columns');
        var bar = make('div', 'ui-scrollbar', '<div></div>');
        bar.setAttribute('aria-hidden', 'true');
        bar.tabIndex = -1;
        box.parentNode.insertBefore(hint, box);
        box.parentNode.insertBefore(bar, box.nextSibling);

        function measure() {
            var more = table.offsetWidth - box.clientWidth;
            var wide = more > 1 && !box.querySelector('.dataTables_wrapper');
            var first = table.tHead.querySelector('.ui-fix-1');
            if (first) table.style.setProperty('--ui-fix-2', first.offsetWidth + 'px');
            hint.hidden = bar.hidden = !wide;
            bar.firstChild.style.width = table.offsetWidth + 'px';
            box.classList.toggle('is-wide', wide);
            box.classList.toggle('can-left', wide && box.scrollLeft > 1);
            box.classList.toggle('can-right', wide && box.scrollLeft < more - 1);
            if (wide) {
                box.tabIndex = 0;
                box.setAttribute('role', 'region');
                box.setAttribute('aria-label', 'List, can be scrolled sideways');
            } else {
                box.removeAttribute('tabindex');
            }
        }
        box.addEventListener('scroll', function() {
            bar.scrollLeft = box.scrollLeft;
            measure();
        });
        bar.addEventListener('scroll', function() {
            box.scrollLeft = bar.scrollLeft;
        });
        window.addEventListener('resize', measure);
        window.addEventListener('load', measure);
        measure();
    }
    each(document.querySelectorAll('.table-responsive'), prepareList);

    // DataTables sets the widths of a separate header row before the fonts are loaded
    window.addEventListener('load', function() {
        if (document.querySelector('.dataTables_scroll')) window.dispatchEvent(new Event('resize'));
    });

    /* "More actions" of a row. The menu is placed next to its button, so that the list cannot cut it off */
    var openRowMenu = null;

    function closeRowMenu() {
        if (!openRowMenu) return;
        openRowMenu.classList.remove('is-open');
        openRowMenu.querySelector('button').setAttribute('aria-expanded', 'false');
        openRowMenu.closest('td').classList.remove('ui-front');
        openRowMenu = null;
    }

    document.addEventListener('click', function(e) {
        var more = e.target.closest('button.ui-more');
        if (more) {
            var opened = more.closest('tr').classList.toggle('is-open');
            more.textContent = opened ? 'Fewer details' : 'More details';
            more.setAttribute('aria-expanded', opened);
            return;
        }
        var button = e.target.closest('.ui-row-menu > button');
        var menu = button && button.parentNode;
        var wasOpen = menu && menu === openRowMenu;
        closeRowMenu();
        if (!menu || wasOpen) return;
        var items = menu.querySelector('.ui-row-items');
        var place = button.getBoundingClientRect();
        openRowMenu = menu;
        menu.classList.add('is-open');
        menu.closest('td').classList.add('ui-front');
        button.setAttribute('aria-expanded', 'true');
        items.style.left = Math.max(8, place.right - items.offsetWidth) + 'px';
        items.style.top = (place.bottom + items.offsetHeight + 8 > window.innerHeight ? Math.max(8, place.top - items.offsetHeight - 4) : place.bottom + 4) + 'px';
    });
    window.addEventListener('scroll', closeRowMenu, true);
    window.addEventListener('resize', closeRowMenu);
    document.addEventListener('keydown', function(e) {
        if (e.key !== 'Escape') return;
        if (openRowMenu) {
            var button = openRowMenu.querySelector('button');
            closeRowMenu();
            button.focus();
        } else if (body.classList.contains('ui-menu-open')) {
            openMenu(false);
            menuButton.focus();
        }
    });
})();
