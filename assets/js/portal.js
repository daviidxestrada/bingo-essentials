/* Bingo Essentials - Portal del Bingo */
(function () {
    'use strict';

    var root = document.querySelector('[data-blv-portal]');
    if (!root) {
        return;
    }
    var config = window.BLVPortal || {};

    // En pantallas estrechas, la pestaña activa queda a la vista en la barra.
    var activeTab = root.querySelector('.blv-portal-tab[aria-current="page"]');
    if (activeTab && activeTab.parentNode.parentNode.scrollWidth > activeTab.parentNode.parentNode.clientWidth) {
        activeTab.parentNode.parentNode.scrollLeft = activeTab.parentNode.offsetLeft - 16;
    }

    function el(tag, text, cls) {
        var node = document.createElement(tag);
        if (text !== undefined && text !== null) {
            node.textContent = text;
        }
        if (cls) {
            node.className = cls;
        }
        return node;
    }

    /* ---- Aviso de guardado: se va solo y limpia la dirección ---- */

    var toast = root.querySelector('[data-blv-portal-toast]');
    if (toast) {
        if (window.history && window.history.replaceState) {
            var clean = new URL(window.location.href);
            clean.searchParams.delete('blv-saved');
            clean.searchParams.delete('blv-error');
            window.history.replaceState(null, '', clean.toString());
        }
        if (toast.getAttribute('role') === 'status') {
            window.setTimeout(function () {
                toast.classList.add('is-leaving');
                window.setTimeout(function () { toast.remove(); }, 450);
            }, 6000);
        }
    }

    /* ---- Formularios de Carta y Datos de la sala ---- */

    var form = root.querySelector('[data-blv-portal-form]');
    var dirty = false;
    var submitting = false;

    function markDirty() {
        if (!form || dirty) {
            return;
        }
        dirty = true;
        var bar = form.querySelector('[data-blv-portal-bar]');
        var status = form.querySelector('[data-blv-portal-status]');
        if (bar) {
            bar.classList.add('is-dirty');
        }
        if (status) {
            status.textContent = 'Tienes cambios sin guardar';
        }
    }

    if (form) {
        form.addEventListener('input', markDirty);
        form.addEventListener('change', markDirty);
        form.addEventListener('submit', function () {
            submitting = true;
            var submit = form.querySelector('[data-blv-portal-submit]');
            if (submit) {
                submit.disabled = true;
                submit.textContent = 'Guardando…';
            }
        });
        window.addEventListener('beforeunload', function (event) {
            if (dirty && !submitting) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
    }

    /* ---- Carta: elegir PDF en la biblioteca de medios ---- */

    root.querySelectorAll('[data-blv-pdf-pick]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!window.wp || !wp.media) {
                return;
            }
            var row = button.closest('[data-blv-pdf]');
            var frame = wp.media({
                title: button.getAttribute('data-title') || 'Elige un PDF',
                button: { text: 'Usar este PDF' },
                library: { type: 'application/pdf' },
                multiple: false
            });
            frame.on('select', function () {
                var file = frame.state().get('selection').first().toJSON();
                if (!file || file.mime !== 'application/pdf') {
                    return;
                }
                row.querySelector('[data-blv-pdf-id]').value = file.id;
                row.querySelector('[data-blv-pdf-name]').textContent = (file.filename || file.title) + ', pendiente de guardar';
                var open = row.querySelector('[data-blv-pdf-open]');
                open.href = file.url;
                open.hidden = false;
                row.classList.add('is-changed');
                markDirty();
            });
            frame.open();
        });
    });

    /* ---- Carta: editor visual de platos y precios ----
       La carta se sigue guardando como texto (# Sección, Nombre | descripción | precio,
       > nota), que es lo que lee el widget de la web. El editor lo convierte en
       secciones y platos y lo vuelve a escribir en los campos ocultos. */

    function menuClean(value) {
        return String(value || '').replace(/[\r\n]+/g, ' ').replace(/\|/g, '/').replace(/\s{2,}/g, ' ').trim();
    }

    function menuName(value) {
        return menuClean(value).replace(/^[#>]+\s*/, '');
    }

    function parseMenu(text) {
        var sections = [];
        var current = null;
        String(text || '').split(/\r\n|\r|\n/).forEach(function (line) {
            line = line.trim();
            if (!line) {
                return;
            }
            if (line.charAt(0) === '#') {
                current = { title: line.replace(/^#+/, '').trim(), notes: [], items: [] };
                sections.push(current);
                return;
            }
            if (!current) {
                current = { title: '', notes: [], items: [] };
                sections.push(current);
            }
            if (line.charAt(0) === '>') {
                current.notes.push(line.replace(/^>+/, '').trim());
                return;
            }
            var parts = line.split('|').map(function (part) {
                return part.trim();
            });
            var item = { name: parts[0], desc: parts[1] || '', price: parts[2] || '' };
            if (parts.length === 2) {
                item.desc = '';
                item.price = parts[1];
            }
            current.items.push(item);
        });
        return sections;
    }

    function serializeMenu(sections) {
        var out = [];
        sections.forEach(function (section, index) {
            var title = menuName(section.title);
            if (index > 0 || title) {
                if (out.length) {
                    out.push('');
                }
                out.push(title ? '# ' + title : '#');
            }
            section.notes.forEach(function (note) {
                note = menuClean(note);
                if (note) {
                    out.push('> ' + note);
                }
            });
            section.items.forEach(function (item) {
                var name = menuName(item.name);
                var desc = menuClean(item.desc);
                var price = menuClean(item.price);
                if (!name) {
                    return;
                }
                if (desc) {
                    out.push(name + ' | ' + desc + ' | ' + price);
                } else if (price) {
                    out.push(name + ' | ' + price);
                } else {
                    out.push(name);
                }
            });
        });
        return out.join('\n');
    }

    // «12», «12.5» o «12,50 €» pasan a «12,50». Lo demás se respeta tal cual.
    function normPrice(value) {
        var text = menuClean(value);
        var match = /^(\d{1,4})(?:[.,](\d{1,2}))?\s*€?$/.exec(text);
        if (!match) {
            return text;
        }
        return match[1] + ',' + ((match[2] || '') + '00').slice(0, 2);
    }

    function showPrice(value) {
        return /^\d+(,\d{1,2})?$/.test(value) ? value + '\u00a0€' : value;
    }

    var menuMount = root.querySelector('[data-blv-menu-editor]');
    var menuRaw = root.querySelector('[data-blv-menu-raw]');
    if (menuMount && menuRaw) {
        initMenuEditor();
    }

    function initMenuEditor() {
        var icons = config.icons || {};
        var areas = {};
        root.querySelectorAll('[data-blv-menu-text]').forEach(function (area) {
            areas[area.getAttribute('data-blv-menu-text')] = area;
        });
        if (!areas.comida || !areas.bebidas) {
            return;
        }
        var kinds = {
            comida: { label: 'Comida', one: 'plato', many: 'platos', first: 'el primero', add: 'Añadir plato', example: 'Por ejemplo, Entrantes' },
            bebidas: { label: 'Bebidas', one: 'bebida', many: 'bebidas', first: 'la primera', add: 'Añadir bebida', example: 'Por ejemplo, Cervezas' }
        };
        var model = { comida: parseMenu(areas.comida.value), bebidas: parseMenu(areas.bebidas.value) };
        var selected = { comida: 0, bebidas: 0 };
        var kind = 'comida';
        var undo = null;

        function plural(n, k) {
            return n + ' ' + (n === 1 ? kinds[k].one : kinds[k].many);
        }

        function iconButton(icon, label, cls) {
            var button = el('button', null, 'blv-hm-icon-btn ' + (cls || ''));
            button.type = 'button';
            button.setAttribute('aria-label', label);
            button.title = label;
            button.innerHTML = icons[icon] || '';
            return button;
        }

        function textButton(text, cls, icon) {
            var button = el('button', null, cls);
            button.type = 'button';
            if (icon && icons[icon]) {
                button.innerHTML = icons[icon];
            }
            button.appendChild(el('span', text));
            return button;
        }

        function sections() {
            return model[kind];
        }

        function commit() {
            areas[kind].value = serializeMenu(model[kind]);
            markDirty();
        }

        /* Armazón: selector Comida/Bebidas, índice de secciones y hoja de platos. */
        var toolbar = el('div', null, 'blv-menu-toolbar');
        var switcher = el('div', null, 'blv-range');
        switcher.setAttribute('role', 'group');
        switcher.setAttribute('aria-label', 'Qué carta editas');
        Object.keys(kinds).forEach(function (k) {
            var button = el('button', null, '');
            button.type = 'button';
            button.setAttribute('data-kind', k);
            button.addEventListener('click', function () {
                kind = k;
                undo = null;
                render();
            });
            switcher.appendChild(button);
        });
        var status = el('p', null, 'blv-menu-status');
        status.setAttribute('role', 'status');
        toolbar.appendChild(switcher);
        toolbar.appendChild(status);

        var work = el('div', null, 'blv-menu-work');
        var index = el('nav', null, 'blv-menu-index');
        index.setAttribute('aria-label', 'Secciones de la carta');
        var sheet = el('div', null, 'blv-menu-sheet');
        work.appendChild(index);
        work.appendChild(sheet);

        menuMount.appendChild(toolbar);
        menuMount.appendChild(work);
        menuMount.hidden = false;
        menuRaw.hidden = true;

        function say(text, undoable) {
            status.textContent = '';
            if (!text) {
                return;
            }
            status.appendChild(el('span', text));
            if (undoable) {
                var button = textButton('Deshacer', 'blv-link-button');
                button.addEventListener('click', function () {
                    if (!undo) {
                        return;
                    }
                    var list = model[undo.kind];
                    if (undo.type === 'section') {
                        list.splice(undo.at, 0, undo.data);
                        selected[undo.kind] = undo.at;
                    } else {
                        list[undo.section].items.splice(undo.at, 0, undo.data);
                        selected[undo.kind] = undo.section;
                    }
                    kind = undo.kind;
                    undo = null;
                    commit();
                    render();
                    say('Recuperado.');
                });
                status.appendChild(button);
            }
        }

        function renderSwitcher() {
            switcher.querySelectorAll('button').forEach(function (button) {
                var k = button.getAttribute('data-kind');
                var total = model[k].reduce(function (sum, section) {
                    return sum + section.items.length;
                }, 0);
                button.textContent = kinds[k].label + ' ';
                button.appendChild(el('span', String(total), 'blv-menu-total'));
                button.setAttribute('aria-pressed', String(k === kind));
                button.setAttribute('aria-label', kinds[k].label + ', ' + plural(total, k));
            });
        }

        function renderIndex() {
            var list = sections();
            index.textContent = '';
            var ol = el('ol', null, 'blv-menu-index__list');
            list.forEach(function (section, i) {
                var li = el('li');
                var button = el('button', null, 'blv-menu-index__item');
                button.type = 'button';
                button.setAttribute('aria-pressed', String(i === selected[kind]));
                button.appendChild(el('span', section.title || 'Sección sin nombre', 'blv-menu-index__name'));
                button.appendChild(el('span', String(section.items.length), 'blv-menu-index__count'));
                button.setAttribute('aria-label', (section.title || 'Sección sin nombre') + ', ' + plural(section.items.length, kind));
                button.addEventListener('click', function () {
                    selected[kind] = i;
                    render();
                    var again = index.querySelectorAll('.blv-menu-index__item')[i];
                    if (again) {
                        again.focus();
                    }
                });
                li.appendChild(button);
                ol.appendChild(li);
            });
            index.appendChild(ol);
            var add = textButton('Añadir sección', 'blv-link-button blv-menu-index__add', 'plus');
            add.addEventListener('click', function () {
                list.push({ title: '', notes: [], items: [] });
                selected[kind] = list.length - 1;
                undo = null;
                say('');
                commit();
                render();
                var title = sheet.querySelector('[data-blv-section-title]');
                if (title) {
                    title.focus();
                }
            });
            index.appendChild(add);
        }

        function renderSheet() {
            var list = sections();
            sheet.textContent = '';
            if (!list.length) {
                var empty = el('div', null, 'blv-menu-empty');
                empty.appendChild(el('p', 'Esta carta no tiene secciones. Empieza por la primera, por ejemplo «' + (kind === 'comida' ? 'Entrantes' : 'Refrescos') + '».'));
                sheet.appendChild(empty);
                return;
            }
            if (selected[kind] >= list.length) {
                selected[kind] = list.length - 1;
            }
            var at = selected[kind];
            var section = list[at];

            var head = el('div', null, 'blv-menu-sheet__head');
            var titleField = el('label', null, 'blv-hm-field blv-menu-sheet__title');
            titleField.appendChild(el('span', 'Nombre de la sección', 'blv-hm-label'));
            var title = el('input');
            title.type = 'text';
            title.value = section.title;
            title.maxLength = 80;
            title.placeholder = kinds[kind].example;
            title.setAttribute('data-blv-section-title', '');
            title.addEventListener('input', function () {
                section.title = title.value;
                commit();
                var name = index.querySelectorAll('.blv-menu-index__name')[at];
                if (name) {
                    name.textContent = title.value.trim() || 'Sección sin nombre';
                }
            });
            titleField.appendChild(title);
            head.appendChild(titleField);

            var tools = el('div', null, 'blv-menu-sheet__tools');
            var up = iconButton('caret', 'Subir la sección', 'is-up');
            var down = iconButton('caret', 'Bajar la sección');
            up.disabled = at === 0;
            down.disabled = at === list.length - 1;
            [[up, -1], [down, 1]].forEach(function (pair) {
                pair[0].addEventListener('click', function () {
                    var to = at + pair[1];
                    list.splice(to, 0, list.splice(at, 1)[0]);
                    selected[kind] = to;
                    commit();
                    render();
                    var again = sheet.querySelector(pair[1] < 0 ? '.blv-menu-sheet__tools .is-up' : '.blv-menu-sheet__tools button:nth-child(2)');
                    if (again && !again.disabled) {
                        again.focus();
                    }
                });
            });
            var remove = iconButton('trash', 'Borrar la sección', 'is-danger');
            remove.addEventListener('click', function () {
                undo = { kind: kind, type: 'section', at: at, data: list.splice(at, 1)[0] };
                selected[kind] = Math.max(0, at - 1);
                commit();
                render();
                say('Sección «' + (undo.data.title || 'sin nombre') + '» borrada, con ' + plural(undo.data.items.length, kind) + '.', true);
            });
            tools.appendChild(up);
            tools.appendChild(down);
            tools.appendChild(remove);
            head.appendChild(tools);
            sheet.appendChild(head);

            var noteField = el('label', null, 'blv-hm-field blv-menu-sheet__note');
            noteField.appendChild(el('span', 'Nota bajo el nombre (opcional)', 'blv-hm-label'));
            var note = el('input');
            note.type = 'text';
            note.maxLength = 160;
            note.value = section.notes.join(' ');
            note.placeholder = kind === 'bebidas' ? 'Por ejemplo, Combinados con Red Bull: +1 €.' : 'Por ejemplo, Pregunta por el plato del día.';
            note.addEventListener('input', function () {
                section.notes = note.value.trim() ? [note.value] : [];
                commit();
            });
            noteField.appendChild(note);
            sheet.appendChild(noteField);

            if (section.items.length) {
                var dishes = el('ul', null, 'blv-dishes');
                section.items.forEach(function (item, i) {
                    var li = el('li', null, 'blv-dish');
                    var open = el('button', null, 'blv-dish__open');
                    open.type = 'button';
                    open.setAttribute('aria-label', 'Editar ' + item.name + (item.price ? ', ' + showPrice(item.price) : ''));
                    var row = el('span', null, 'blv-dish__row');
                    row.appendChild(el('span', item.name, 'blv-dish__name'));
                    row.appendChild(el('span', null, 'blv-dish__leader'));
                    row.appendChild(el('span', item.price ? showPrice(item.price) : 'Sin precio', 'blv-dish__price' + (item.price ? '' : ' is-missing')));
                    open.appendChild(row);
                    if (item.desc) {
                        open.appendChild(el('span', item.desc, 'blv-dish__desc'));
                    }
                    open.addEventListener('click', function () {
                        openDish(at, i, open);
                    });
                    li.appendChild(open);

                    var move = el('span', null, 'blv-dish__move');
                    var itemUp = iconButton('caret', 'Subir ' + item.name, 'is-up');
                    var itemDown = iconButton('caret', 'Bajar ' + item.name);
                    itemUp.disabled = i === 0;
                    itemDown.disabled = i === section.items.length - 1;
                    [[itemUp, -1], [itemDown, 1]].forEach(function (pair) {
                        pair[0].addEventListener('click', function () {
                            var to = i + pair[1];
                            section.items.splice(to, 0, section.items.splice(i, 1)[0]);
                            commit();
                            render();
                            var rows = sheet.querySelectorAll('.blv-dish');
                            var target = rows[to] && rows[to].querySelector(pair[1] < 0 ? '.is-up' : '.blv-dish__move button:last-child');
                            if (target && !target.disabled) {
                                target.focus();
                            } else if (rows[to]) {
                                rows[to].querySelector('.blv-dish__open').focus();
                            }
                        });
                    });
                    move.appendChild(itemUp);
                    move.appendChild(itemDown);
                    li.appendChild(move);
                    dishes.appendChild(li);
                });
                sheet.appendChild(dishes);
            } else {
                var none = el('div', null, 'blv-menu-empty');
                none.appendChild(el('p', 'Esta sección todavía no tiene ' + kinds[kind].many + '. No se verá en la web hasta que añadas ' + kinds[kind].first + '.'));
                sheet.appendChild(none);
            }

            var addDish = textButton(kinds[kind].add, 'blv-hm-btn blv-menu-add', 'plus');
            addDish.addEventListener('click', function () {
                openDish(at, -1, addDish);
            });
            sheet.appendChild(addDish);
        }

        function render() {
            renderSwitcher();
            renderIndex();
            renderSheet();
        }

        /* Ficha de un plato, en una ventana. */
        var dialog = el('dialog', null, 'blv-dish-dialog');
        dialog.setAttribute('aria-labelledby', 'blv-dish-title');
        dialog.innerHTML =
            '<form method="dialog" class="blv-dish-form" novalidate>' +
            '<div class="blv-dish-form__head"><h2 id="blv-dish-title" class="blv-hm-h2"></h2></div>' +
            '<div class="blv-dish-form__body">' +
            '<label class="blv-hm-field"><span class="blv-hm-label">Nombre</span><input type="text" name="name" maxlength="120" required autocomplete="off"><span class="blv-dish-error" data-error hidden>Escribe el nombre.</span></label>' +
            '<label class="blv-hm-field"><span class="blv-hm-label">Descripción (opcional)</span><textarea name="desc" rows="3" maxlength="400"></textarea></label>' +
            '<div class="blv-dish-form__pair">' +
            '<label class="blv-hm-field blv-dish-price"><span class="blv-hm-label">Precio</span><span class="blv-dish-price__box"><input type="text" name="price" maxlength="80" inputmode="decimal" placeholder="12,50" autocomplete="off"><span class="blv-dish-price__euro" aria-hidden="true">€</span></span></label>' +
            '<label class="blv-hm-field"><span class="blv-hm-label">Sección</span><select name="section"></select></label>' +
            '</div>' +
            '<p class="blv-hm-hint">Escribe solo la cifra, por ejemplo 12,50: el € se añade solo. Si tiene dos precios, escríbelos así: Media 9,50 € · Ración 15,50 €</p>' +
            '<figure class="blv-dish-proof"><figcaption>Así se verá en la web</figcaption><div class="blv-dish-proof__row"><span class="blv-dish__name" data-proof-name></span><span class="blv-dish__leader"></span><span class="blv-dish__price" data-proof-price></span></div><p class="blv-dish__desc" data-proof-desc></p></figure>' +
            '</div>' +
            '<div class="blv-dish-form__foot">' +
            '<button type="button" class="blv-link-button blv-dish-remove" data-remove>Quitar de la carta</button>' +
            '<span class="blv-dish-form__end"><button type="button" class="blv-hm-btn blv-hm-btn--outline" data-cancel>Cancelar</button><button type="submit" class="blv-hm-btn">Guardar</button></span>' +
            '</div>' +
            '</form>';
        root.appendChild(dialog);

        var form = dialog.querySelector('form');
        var fields = {
            name: form.querySelector('[name="name"]'),
            desc: form.querySelector('[name="desc"]'),
            price: form.querySelector('[name="price"]'),
            section: form.querySelector('[name="section"]')
        };
        var error = form.querySelector('[data-error]');
        var editing = null;
        var opener = null;

        function proof() {
            var name = menuName(fields.name.value);
            var price = normPrice(fields.price.value);
            form.querySelector('[data-proof-name]').textContent = name || 'Nombre del ' + kinds[kind].one;
            form.querySelector('[data-proof-price]').textContent = price ? showPrice(price) : '';
            var desc = form.querySelector('[data-proof-desc]');
            desc.textContent = menuClean(fields.desc.value);
            desc.hidden = !desc.textContent;
        }

        form.addEventListener('input', function () {
            if (menuName(fields.name.value)) {
                error.hidden = true;
                fields.name.removeAttribute('aria-invalid');
            }
            proof();
        });

        fields.price.addEventListener('change', function () {
            fields.price.value = normPrice(fields.price.value);
            proof();
        });

        function openDish(sectionAt, itemAt, trigger) {
            var list = sections();
            var item = itemAt >= 0 ? list[sectionAt].items[itemAt] : { name: '', desc: '', price: '' };
            editing = { section: sectionAt, item: itemAt };
            opener = trigger;
            form.querySelector('#blv-dish-title').textContent = itemAt >= 0 ? 'Editar ' + kinds[kind].one : kinds[kind].add;
            fields.name.value = item.name;
            fields.desc.value = item.desc;
            fields.price.value = item.price;
            fields.section.textContent = '';
            list.forEach(function (section, i) {
                var option = el('option', section.title || 'Sección sin nombre');
                option.value = String(i);
                option.selected = i === sectionAt;
                fields.section.appendChild(option);
            });
            form.querySelector('[data-remove]').hidden = itemAt < 0;
            error.hidden = true;
            fields.name.removeAttribute('aria-invalid');
            proof();
            if (dialog.showModal) {
                dialog.showModal();
            } else {
                dialog.setAttribute('open', '');
            }
            fields.name.focus();
        }

        function closeDish(focusTarget) {
            if (dialog.open) {
                dialog.close();
            }
            var target = focusTarget || opener;
            if (target && document.body.contains(target)) {
                target.focus();
            }
        }

        form.querySelector('[data-cancel]').addEventListener('click', function () {
            closeDish();
        });

        form.querySelector('[data-remove]').addEventListener('click', function () {
            var list = sections();
            var removed = list[editing.section].items.splice(editing.item, 1)[0];
            undo = { kind: kind, type: 'item', section: editing.section, at: editing.item, data: removed };
            commit();
            render();
            closeDish(sheet.querySelector('.blv-menu-add'));
            say('«' + removed.name + '» quitado de la carta.', true);
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var name = menuName(fields.name.value);
            if (!name) {
                error.hidden = false;
                fields.name.setAttribute('aria-invalid', 'true');
                fields.name.focus();
                return;
            }
            var list = sections();
            var item = { name: name, desc: menuClean(fields.desc.value), price: normPrice(fields.price.value) };
            var to = parseInt(fields.section.value, 10);
            if (isNaN(to) || !list[to]) {
                to = editing.section;
            }
            var position;
            if (editing.item >= 0 && to === editing.section) {
                list[to].items[editing.item] = item;
                position = editing.item;
            } else {
                if (editing.item >= 0) {
                    list[editing.section].items.splice(editing.item, 1);
                }
                list[to].items.push(item);
                position = list[to].items.length - 1;
            }
            selected[kind] = to;
            undo = null;
            commit();
            render();
            var rows = sheet.querySelectorAll('.blv-dish__open');
            closeDish(rows[position]);
            say(editing.item >= 0 ? (to === editing.section ? '«' + name + '» actualizado.' : '«' + name + '» movido a «' + (list[to].title || 'sin nombre') + '».') : '«' + name + '» añadido.');
        });

        render();
    }

    /* ---- Datos de la sala: horario ---- */

    var hoursList = root.querySelector('[data-blv-hours]');
    var hourTemplate = root.querySelector('[data-blv-hour-template]');
    var week = [
        ['Monday', 'lunes', 'lunes', 'L'],
        ['Tuesday', 'martes', 'martes', 'M'],
        ['Wednesday', 'miércoles', 'miércoles', 'X'],
        ['Thursday', 'jueves', 'jueves', 'J'],
        ['Friday', 'viernes', 'viernes', 'V'],
        ['Saturday', 'sábado', 'sábados', 'S'],
        ['Sunday', 'domingo', 'domingos', 'D']
    ];

    function joinEs(parts) {
        if (parts.length < 2) {
            return parts.join('');
        }
        return parts.slice(0, -1).join(', ') + ' y ' + parts[parts.length - 1];
    }

    // Igual que blv_be_hours_label() en PHP.
    function hoursLabel(days, holidays) {
        var index = [];
        week.forEach(function (d, i) {
            if (days.indexOf(d[0]) !== -1) {
                index.push(i);
            }
        });
        if (!index.length) {
            return holidays ? 'Festivos' : '';
        }
        var label;
        var run = index.length >= 3 && index[index.length - 1] - index[0] === index.length - 1;
        if (run) {
            label = week[index[0]][1] + ' a ' + week[index[index.length - 1]][1] + (holidays ? ' y festivos' : '');
        } else {
            var parts = index.map(function (i) { return week[i][index.length > 1 || holidays ? 2 : 1]; });
            if (holidays) {
                parts.push('festivos');
            }
            label = joinEs(parts);
        }
        return label.charAt(0).toUpperCase() + label.slice(1);
    }

    // «3:00», «3.00» o «0300» pasan a «03:00»; lo que no es una hora queda vacío para el aviso.
    function normTime(value) {
        var m = String(value).trim().match(/^(\d{1,2})[:.h]?(\d{2})$/);
        if (!m || +m[1] > 23 || +m[2] > 59) {
            return '';
        }
        return (m[1].length === 1 ? '0' : '') + m[1] + ':' + m[2];
    }

    function paintHour(row) {
        var days = Array.prototype.map.call(row.querySelectorAll('input[name$="[days][]"]:checked'), function (input) { return input.value; });
        var holidays = row.querySelector('input[name$="[holidays]"]').checked;
        var opensRaw = row.querySelector('input[name$="[opens]"]').value;
        var closesRaw = row.querySelector('input[name$="[closes]"]').value;
        var opens = normTime(opensRaw);
        var closes = normTime(closesRaw);
        var label = hoursLabel(days, holidays);
        var preview = row.querySelector('[data-blv-hour-preview]');
        var complete = label && opens && closes;
        var badTime = (opensRaw.trim() && !opens) || (closesRaw.trim() && !closes);
        preview.textContent = complete ? label + ': ' + opens + ' – ' + closes : (badTime ? 'Escribe las horas en formato de 24 horas, por ejemplo 13:00 o 03:30.' : 'Elige los días y las horas de este tramo.');
        preview.classList.toggle('is-incomplete', !complete);
    }

    function syncHours() {
        var rows = hoursList.querySelectorAll('[data-blv-hour]');
        rows.forEach(function (row) {
            row.querySelector('[data-blv-hour-remove]').disabled = rows.length === 1;
        });
    }

    if (hoursList && hourTemplate) {
        var next = hoursList.querySelectorAll('[data-blv-hour]').length;
        hoursList.querySelectorAll('[data-blv-hour]').forEach(paintHour);
        hoursList.addEventListener('input', function (event) {
            paintHour(event.target.closest('[data-blv-hour]'));
        });
        hoursList.addEventListener('change', function (event) {
            var input = event.target;
            if (input.type === 'text' && normTime(input.value)) {
                input.value = normTime(input.value);
            }
            paintHour(event.target.closest('[data-blv-hour]'));
        });
        hoursList.addEventListener('click', function (event) {
            var remove = event.target.closest('[data-blv-hour-remove]');
            if (!remove) {
                return;
            }
            var row = remove.closest('[data-blv-hour]');
            var after = row.nextElementSibling || row.previousElementSibling;
            row.remove();
            syncHours();
            markDirty();
            if (after) {
                after.querySelector('input').focus();
            }
        });
        root.querySelector('[data-blv-hour-add]').addEventListener('click', function () {
            var html = hourTemplate.innerHTML.replace(/__i__/g, String(next++));
            var holder = document.createElement('ol');
            holder.innerHTML = html.trim();
            var row = holder.firstElementChild;
            row.classList.add('is-new');
            hoursList.appendChild(row);
            paintHour(row);
            syncHours();
            markDirty();
            row.querySelector('input').focus();
        });
        syncHours();
    }

    /* ---- Estadísticas ---- */

    var statsRoot = root.querySelector('[data-blv-stats]');
    if (!statsRoot) {
        return;
    }

    var statsDays = 30;
    var statsRequest = 0;
    var ranges = [[7, '7 días'], [30, '30 días'], [90, '90 días'], [365, '12 meses']];
    var contactKeys = ['llamar', 'correo', 'formulario-contacto', 'formulario-empleo'];
    var formatter = new Intl.NumberFormat('es-ES', { useGrouping: 'always' });
    function number(n) { return formatter.format(n); }
    function shortDate(day, opts) {
        return new Date(day + 'T12:00:00').toLocaleDateString('es-ES', opts || { day: 'numeric', month: 'short' }).replace('.', '');
    }

    function renderStats() {
        var head = el('div', null, 'blv-stats-head');
        var copy = el('div');
        copy.append(el('h2', 'Estadísticas'), el('p', 'Cuánta gente visita la web, de dónde llega y qué hace en ella.'));
        var range = el('div', null, 'blv-range');
        range.setAttribute('role', 'group');
        range.setAttribute('aria-label', 'Periodo');
        ranges.forEach(function (r) {
            var b = el('button', r[1]);
            b.type = 'button';
            b.setAttribute('aria-pressed', String(r[0] === statsDays));
            b.addEventListener('click', function () {
                statsDays = r[0];
                renderStats();
            });
            range.append(b);
        });
        head.append(copy, range);
        var body = el('div', null, 'blv-stats');
        body.setAttribute('aria-busy', 'true');
        body.append(el('p', 'Cargando estadísticas…', 'blv-stats-wait'));
        statsRoot.replaceChildren(head, body);
        loadStats(body);
    }

    function loadStats(body) {
        var request = ++statsRequest;
        var url = new URL(config.stats, window.location.href);
        url.searchParams.set('dias', statsDays);
        fetch(url, { headers: { 'X-WP-Nonce': config.nonce }, credentials: 'same-origin' })
            .then(function (reply) {
                if (!reply.ok) {
                    throw new Error(reply.status);
                }
                return reply.json();
            })
            .then(function (report) {
                if (request !== statsRequest) {
                    return;
                }
                body.replaceChildren.apply(body, statsView(report));
                body.removeAttribute('aria-busy');
            })
            .catch(function () {
                if (request !== statsRequest) {
                    return;
                }
                var retry = el('button', 'Volver a intentarlo', 'blv-link-button');
                retry.type = 'button';
                retry.addEventListener('click', renderStats);
                body.replaceChildren(el('p', 'No se han podido cargar las estadísticas. Comprueba la conexión y vuelve a intentarlo.', 'blv-stats-wait'), retry);
                body.removeAttribute('aria-busy');
            });
    }

    function delta(now, before, report) {
        if (!report.antes.hay) {
            return ['Aún no hay periodo anterior para comparar', ''];
        }
        var period = statsDays === 365 ? 'los 12 meses anteriores' : 'los ' + statsDays + ' días anteriores';
        if (!before) {
            return [now ? 'Sin datos en ' + period : 'Igual que ' + period, ''];
        }
        var change = Math.round((now - before) / before * 100);
        if (!change) {
            return ['Igual que ' + period, ''];
        }
        return [(change > 0 ? '+' : '−') + number(Math.abs(change)) + ' % frente a ' + period, change < 0 ? 'is-down' : ''];
    }

    function statsView(report) {
        var actions = {};
        report.acciones.forEach(function (a) { actions[a.clave] = a; });
        function sum(keys, field) {
            return keys.reduce(function (total, key) { return total + ((actions[key] && actions[key][field]) || 0); }, 0);
        }
        var started = report.inicio ? shortDate(report.inicio, { day: 'numeric', month: 'long', year: 'numeric' }) : null;
        var note = el('p', (started ? 'Se cuenta desde el ' + started + '. ' : '') + 'Sin cookies ni datos personales: no se guarda la IP ni nada que identifique a nadie. No se cuentan los robots, las visitas con la sesión iniciada en WordPress ni a quien pide a su navegador que no le rastreen.', 'blv-stats-note');
        var anything = report.totales.paginas || report.acciones.some(function (a) { return a.n; });
        if (!anything) {
            var empty = el('div', null, 'blv-stats-empty');
            empty.append(
                el('h3', 'Todavía no hay visitas en este periodo'),
                el('p', started ? 'Prueba con un periodo más largo.' : 'El contador ya está en marcha: los datos aparecerán aquí en cuanto entre la primera visita.')
            );
            return [empty, note];
        }
        var kpis = el('dl', null, 'blv-kpis');
        var figures = [
            ['Visitas', report.totales.visitas, report.antes.visitas, 'Veces que alguien entra en la web desde fuera: Google, Instagram, un enlace…'],
            ['Páginas vistas', report.totales.paginas, report.antes.paginas, 'Páginas abiertas en total. En una misma visita se pueden ver varias.'],
            ['Clics en «Cómo llegar»', sum(['como-llegar'], 'n'), sum(['como-llegar'], 'antes'), 'Veces que alguien abre la ruta a la sala en Google Maps desde la web.'],
            ['Contactos desde la web', sum(contactKeys, 'n'), sum(contactKeys, 'antes'), 'Clics en el teléfono o en el correo, más formularios enviados. El detalle está en «Qué hacen en la web».']
        ];
        figures.forEach(function (f) {
            var item = el('div');
            var value = el('dd');
            var change = delta(f[1], f[2], report);
            value.append(el('strong', number(f[1])), el('small', change[0], change[1]));
            item.append(el('dt', f[0]), value, el('dd', f[3], 'blv-kpi-help'));
            kpis.append(item);
        });
        return [kpis, visitsChart(report), statsLists(report), note];
    }

    function groupSeries(series) {
        if (statsDays <= 30) {
            return series.map(function (d) {
                return { label: shortDate(d.dia), full: shortDate(d.dia, { weekday: 'long', day: 'numeric', month: 'long' }), visitas: d.visitas, paginas: d.paginas };
            });
        }
        var groups = new Map();
        series.forEach(function (d) {
            var date = new Date(d.dia + 'T12:00:00');
            var key;
            var label;
            var full;
            if (statsDays === 365) {
                key = d.dia.slice(0, 7);
                label = date.toLocaleDateString('es-ES', { month: 'short' }).replace('.', '');
                full = date.toLocaleDateString('es-ES', { month: 'long', year: 'numeric' });
            } else {
                var monday = new Date(date);
                monday.setDate(date.getDate() - ((date.getDay() + 6) % 7));
                key = monday.toISOString().slice(0, 10);
                label = monday.toLocaleDateString('es-ES', { day: 'numeric', month: 'short' }).replace('.', '');
                full = 'Semana del ' + monday.toLocaleDateString('es-ES', { day: 'numeric', month: 'long' });
            }
            var g = groups.get(key) || { label: label, full: full, visitas: 0, paginas: 0 };
            g.visitas += d.visitas;
            g.paginas += d.paginas;
            groups.set(key, g);
        });
        return Array.from(groups.values());
    }

    function niceMax(value) {
        if (value <= 4) {
            return 4;
        }
        var step = Math.pow(10, Math.floor(Math.log10(value)));
        var steps = [1, 2, 2.5, 5, 10];
        for (var i = 0; i < steps.length; i++) {
            if (steps[i] * step >= value) {
                return steps[i] * step;
            }
        }
        return value;
    }

    function plural(n, one, many) {
        return number(n) + ' ' + (n === 1 ? one : many);
    }

    function visitsChart(report) {
        var unit = statsDays <= 30 ? 'día' : (statsDays === 365 ? 'mes' : 'semana');
        var block = el('section', null, 'blv-stat-block blv-chart-block');
        block.append(el('h3', 'Visitas por ' + unit));
        var points = groupSeries(report.serie);
        var top = niceMax(Math.max.apply(null, points.map(function (p) { return p.visitas; })));
        var plot = el('div', null, 'blv-plot');
        var axis = el('div', null, 'blv-plot-axis');
        axis.setAttribute('aria-hidden', 'true');
        [top, top / 2, 0].forEach(function (v) { axis.append(el('span', number(v))); });
        var bars = el('ol', null, 'blv-columns');
        bars.style.setProperty('--count', points.length);
        points.forEach(function (p, i) {
            var li = el('li');
            li.tabIndex = 0;
            if (i < points.length / 3) {
                li.className = 'is-start';
            } else if (i >= points.length * 2 / 3) {
                li.className = 'is-end';
            }
            li.setAttribute('aria-label', p.full + ': ' + plural(p.visitas, 'visita', 'visitas') + ', ' + plural(p.paginas, 'página vista', 'páginas vistas'));
            var bar = el('span', null, 'blv-column');
            bar.style.height = (p.visitas / top * 100) + '%';
            var tip = el('span', null, 'blv-tip');
            tip.setAttribute('aria-hidden', 'true');
            tip.append(el('b', p.full), el('span', plural(p.visitas, 'visita', 'visitas')), el('span', plural(p.paginas, 'página vista', 'páginas vistas')));
            li.append(bar, tip);
            if (i === 0 || i === points.length - 1 || (points.length > 12 && i === Math.floor((points.length - 1) / 2))) {
                var tick = el('span', p.label, 'blv-tick');
                tick.setAttribute('aria-hidden', 'true');
                li.append(tick);
            }
            bars.append(li);
        });
        plot.append(axis, bars);
        block.append(plot);
        return block;
    }

    function barList(title, rows, empty, total, help) {
        var block = el('section', null, 'blv-stat-block');
        block.append(el('h3', title));
        if (help) {
            block.append(el('p', help, 'blv-stat-help'));
        }
        var shown = rows.filter(function (r) { return r.n > 0; });
        if (!shown.length) {
            block.append(el('p', empty, 'blv-stats-wait'));
            return block;
        }
        var max = Math.max.apply(null, shown.map(function (r) { return r.n; }));
        var list = el('ol', null, 'blv-bars');
        shown.forEach(function (r) {
            var li = el('li');
            var value = total ? Math.round(r.n / total * 100) + ' %' : number(r.n);
            var name = el(r.enlace ? 'a' : 'span', r.nombre, 'blv-bar-name');
            if (r.enlace) {
                name.href = r.enlace;
                name.target = '_blank';
                name.rel = 'noopener noreferrer';
            }
            var track = el('span', null, 'blv-bar');
            track.style.setProperty('--share', (r.n / max * 100) + '%');
            li.append(name, el('span', value, 'blv-bar-value'), track);
            if (total) {
                li.title = number(r.n);
            }
            list.append(li);
        });
        block.append(list);
        return block;
    }

    function statsLists(report) {
        var grid = el('div', null, 'blv-stat-grid');
        var devices = report.dispositivos;
        var totalDevices = devices.movil + devices.ordenador + devices.tablet;
        grid.append(
            barList('De dónde llegan', report.origenes, 'Aún no hay visitas en este periodo.', 0, 'La web o la app desde la que entran. Si llegan desde un enlace de otra web, sale su dirección y puedes abrirla.'),
            barList('Qué hacen en la web', report.acciones, 'Aún nadie ha pulsado «Cómo llegar», llamar ni escribir en este periodo.', 0, 'Cuántas veces se pulsa cada botón, no si después se hace la llamada o el viaje. Los formularios solo cuentan cuando el mensaje se envía.'),
            barList('Páginas más vistas', report.paginas, 'Aún no hay páginas vistas en este periodo.'),
            barList('Desde qué dispositivo', [['movil', 'Móvil'], ['ordenador', 'Ordenador'], ['tablet', 'Tableta']].map(function (d) { return { clave: d[0], nombre: d[1], n: devices[d[0]] }; }), 'Aún no hay visitas en este periodo.', totalDevices)
        );
        return grid;
    }

    renderStats();
})();
