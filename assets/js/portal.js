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

    /* ---- Carta: recuento de secciones y platos ---- */

    function countMenu(text) {
        var sections = 0;
        var items = 0;
        var odd = 0;
        text.split(/\r?\n/).forEach(function (line) {
            line = line.trim();
            if (!line) {
                return;
            }
            if (line.charAt(0) === '#') {
                sections++;
            } else if (line.charAt(0) !== '>') {
                items++;
                if (line.indexOf('|') === -1) {
                    odd++;
                }
            }
        });
        return { sections: sections, items: items, odd: odd };
    }

    root.querySelectorAll('[data-blv-menu-text]').forEach(function (area) {
        var hint = area.parentNode.querySelector('[data-blv-menu-count]');
        function paint() {
            var c = countMenu(area.value);
            var text = c.sections + (c.sections === 1 ? ' sección, ' : ' secciones, ') + c.items + (c.items === 1 ? ' línea con precio' : ' líneas con precio');
            if (c.odd) {
                text += '. ' + c.odd + (c.odd === 1 ? ' línea no lleva' : ' líneas no llevan') + ' «|»: revisa que tengan nombre y precio.';
            }
            hint.textContent = text;
            hint.classList.toggle('is-warning', c.odd > 0);
        }
        area.addEventListener('input', paint);
        paint();
    });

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
