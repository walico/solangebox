(() => {
    const init = () => {
        const tip = document.createElement('div');
        tip.className = 'shared-chart-tooltip';
        tip.id = 'shared-chart-tooltip';
        tip.setAttribute('role', 'tooltip');
        tip.hidden = true;
        document.body.appendChild(tip);

        const guide = document.createElement('div');
        guide.className = 'shared-chart-guide';
        guide.hidden = true;
        document.body.appendChild(guide);

        const dot = document.createElement('div');
        dot.className = 'shared-chart-dot';
        dot.hidden = true;
        document.body.appendChild(dot);

        let active = null;

        const hide = () => {
            tip.hidden = true;
            guide.hidden = true;
            dot.hidden = true;
            if (active) active.removeAttribute('aria-describedby');
            active = null;
        };

        const clamp = (value, min, max) => Math.max(min, Math.min(value, Math.max(min, max)));

        const show = (owner, data, x, y, top, bottom, color, vertical = true) => {
            if (active && active !== owner) active.removeAttribute('aria-describedby');
            active = owner;
            owner.setAttribute('aria-describedby', tip.id);

            tip.replaceChildren();
            const value = document.createElement('strong');
            value.textContent = data.value ?? '';
            tip.appendChild(value);
            [data.label, ...(data.details || [])].forEach((line) => {
                if (line === undefined || line === null || line === '') return;
                const span = document.createElement('span');
                span.textContent = line;
                tip.appendChild(span);
            });
            tip.hidden = false;

            const width = tip.offsetWidth;
            const height = tip.offsetHeight;
            const margin = 8;
            const left = clamp(x - width / 2, margin, document.documentElement.clientWidth - width - margin);
            let tipTop = y - height - 12;
            if (tipTop < margin) tipTop = y + 12;
            tipTop = clamp(tipTop, margin, window.innerHeight - height - margin);
            tip.style.left = left + 'px';
            tip.style.top = tipTop + 'px';

            guide.hidden = !vertical;
            if (vertical) {
                guide.style.left = x + 'px';
                guide.style.top = top + 'px';
                guide.style.height = Math.max(0, bottom - top) + 'px';
            }
            dot.hidden = !color;
            if (color) {
                dot.style.left = x + 'px';
                dot.style.top = y + 'px';
                dot.style.background = color;
            }
        };

        const parse = (element) => {
            if (!element) return null;
            if (element.dataset.chartTip) {
                try { return JSON.parse(element.dataset.chartTip); } catch (e) { return null; }
            }
            return null;
        };

        const nearest = (items, position, getPosition) => {
            let best = 0;
            let distance = Infinity;
            items.forEach((item, index) => {
                const d = Math.abs(getPosition(item) - position);
                if (d < distance) {
                    distance = d;
                    best = index;
                }
            });
            return best;
        };

        const bind = (owner, render, count) => {
            let index = 0;
            owner.setAttribute('tabindex', '0');
            owner.classList.add('has-chart-tooltip');
            const pointer = (event) => {
                index = render(event.clientX, event.clientY, null);
            };
            owner.addEventListener('pointermove', pointer);
            owner.addEventListener('pointerdown', pointer);
            owner.addEventListener('pointerleave', (event) => {
                if (event.pointerType !== 'touch') hide();
            });
            owner.addEventListener('focus', () => {
                if (owner.matches(':focus-visible')) render(0, 0, index);
            });
            owner.addEventListener('blur', hide);
            owner.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    hide();
                    return;
                }
                if (!['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'].includes(event.key)) return;
                event.preventDefault();
                if (event.key === 'Home') index = 0;
                else if (event.key === 'End') index = count - 1;
                else index = clamp(index + (event.key === 'ArrowLeft' || event.key === 'ArrowUp' ? -1 : 1), 0, count - 1);
                render(0, 0, index);
            });
        };

        document.querySelectorAll('[data-chart] > svg').forEach((svg) => {
            const points = [...svg.querySelectorAll('[data-point]')];
            if (!points.length) return;
            const screen = (x, y) => {
                const point = svg.createSVGPoint();
                point.x = Number(x);
                point.y = Number(y);
                return point.matrixTransform(svg.getScreenCTM());
            };
            bind(svg, (clientX, clientY, selected) => {
                const index = selected ?? nearest(points, clientX, (p) => screen(p.getAttribute('cx'), p.getAttribute('cy')).x);
                const point = points[index];
                const data = parse(point) || {value: point.dataset.point};
                const position = screen(point.getAttribute('cx'), point.getAttribute('cy'));
                const grid = [...svg.querySelectorAll(':scope > line')];
                const ys = grid.map((line) => screen(line.getAttribute('x1'), line.getAttribute('y1')).y);
                const box = svg.getBoundingClientRect();
                const top = ys.length ? Math.min(...ys) : box.top;
                const bottom = ys.length ? Math.max(...ys) : box.bottom;
                const paths = [...svg.querySelectorAll(':scope > path')].filter((p) => p.getAttribute('fill') === 'none');
                const path = paths[paths.length - 1];
                const color = path ? getComputedStyle(path).stroke : getComputedStyle(document.documentElement).getPropertyValue('--ad-highlight').trim();
                show(svg, data, position.x, position.y, top, bottom, color || '#262626');
                return index;
            }, points.length);
        });

        document.querySelectorAll('.hour-chart, .week-bars, .po-bar-groups').forEach((chart) => {
            const columns = [...chart.children].filter((child) => child.matches('.hour-col, .week-col, .po-bar-group'));
            if (!columns.some((column) => parse(column))) return;
            bind(chart, (clientX, clientY, selected) => {
                const index = selected ?? nearest(columns, clientX, (column) => {
                    const box = column.getBoundingClientRect();
                    return box.left + box.width / 2;
                });
                const column = columns[index];
                const data = parse(column);
                if (!data) return index;
                const box = column.getBoundingClientRect();
                const plot = column.querySelector('.hour-bars') || column;
                const plotBox = plot.getBoundingClientRect();
                const bars = [...column.querySelectorAll('b, i')];
                const visible = bars.map((bar) => bar.getBoundingClientRect()).filter((bar) => bar.height > 0);
                const label = column.querySelector(':scope > span');
                const bottom = column.querySelector('.hour-bars') ? plotBox.bottom : (label ? label.getBoundingClientRect().top : box.bottom);
                const y = visible.length ? Math.min(...visible.map((bar) => bar.top)) : bottom;
                show(chart, data, box.left + box.width / 2, y, plotBox.top, bottom, null);
                return index;
            }, columns.length);
        });

        document.querySelectorAll('.cat-stack-seg[data-chart-tip], .donut-wrap [data-chart-tip]').forEach((segment) => {
            const render = (event) => {
                const data = parse(segment);
                if (!data) return;
                const box = segment.getBoundingClientRect();
                const x = event && typeof event.clientX === 'number' ? event.clientX : box.left + box.width / 2;
                const y = event && typeof event.clientY === 'number' ? event.clientY : box.top;
                show(segment, data, x, y, 0, 0, null, false);
            };
            segment.addEventListener('pointermove', render);
            segment.addEventListener('pointerdown', render);
            segment.addEventListener('pointerleave', (event) => {
                if (event.pointerType !== 'touch') hide();
            });
            segment.addEventListener('focus', () => render(null));
            segment.addEventListener('blur', hide);
        });

        document.querySelectorAll('.bar-list, .po-drawer-bars').forEach((chart) => {
            const rows = [...chart.children].filter((row) => row.matches('.bar-row, .po-drawer-bar'));
            if (!rows.length) return;
            bind(chart, (clientX, clientY, selected) => {
                const index = selected ?? nearest(rows, clientY, (row) => {
                    const box = row.getBoundingClientRect();
                    return box.top + box.height / 2;
                });
                const row = rows[index];
                const name = row.querySelector(':scope > span');
                const value = row.querySelector(':scope > strong, :scope > b');
                const box = row.getBoundingClientRect();
                show(chart, {
                    value: value ? value.textContent.trim() : '',
                    label: name ? name.textContent.trim() : ''
                }, selected === null ? clientX : box.left + box.width / 2, box.top, 0, 0, null, false);
                return index;
            }, rows.length);
        });

        document.addEventListener('pointerdown', (event) => {
            if (active && !active.contains(event.target)) hide();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') hide();
        });
        document.addEventListener('click', (event) => {
            if (event.target.closest('[data-hour-metric]')) hide();
        });
        window.addEventListener('scroll', hide, true);
        window.addEventListener('resize', hide);
    };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
