/* HandsOff CRM: сохранение полей на месте, перенос мышью, живое обновление. Разметка описывает действия через data-*. */
(() => {
const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
const on = (ev, sel, fn) => document.addEventListener(ev, e => { const t = e.target.closest && e.target.closest(sel); if (t) fn(e, t); });
let busy = 0, drag = null;

function toast(text, bad) {
    const t = $('#toast'); t.textContent = text; t.className = 'on' + (bad ? ' bad' : '');
    clearTimeout(toast.t); toast.t = setTimeout(() => t.className = '', bad ? 4500 : 2200);
}
async function post(url, data = {}) {
    const body = data instanceof FormData ? data : Object.entries(data).reduce((f, [k, v]) => (f.append(k, v), f), new FormData());
    busy++;
    try {
        const r = await fetch(url, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const j = await r.json();
        if (!j.ok) { toast(j.error || 'Не получилось сохранить', true); return null; }
        if (j.toast) toast(j.toast);
        if (j.go) { location.href = j.go; return j; }
        return j;
    } catch (e) { toast('Нет связи с сервером, попробуйте ещё раз', true); return null; } finally { busy--; }
}

/* Обновить экран, не теряя места: прокрутка, открытые вкладки и набранный текст остаются */
async function refresh() {
    const r = await fetch(location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    if (!r.ok || r.redirected && r.url.includes('/auth/')) return;
    const doc = new DOMParser().parseFromString(await r.text(), 'text/html'), now = $('#page'), next = $('#page', doc);
    if (!next || drag) return;
    const key = el => (el.closest('[data-stage]')?.dataset.stage || el.closest('[data-bucket]')?.dataset.bucket || '') + el.className.split(' ')[0] + (el.dataset.feed ?? '');
    const pos = $$('.board,.col-list,.card-left,.events,.scroll,.feed-scroll,.sheet,.dialogs,.rules', now).map(e => [key(e), e.scrollTop, e.scrollLeft, e.scrollHeight - e.scrollTop - e.clientHeight < 40]);
    const state = { tab: $('[data-tabs] .on')?.dataset.tab, mode: $('[data-composer] .on')?.dataset.mode, feed: $('[data-feed-filter] .on')?.dataset.type, add: $('#add-service') && !$('#add-service').hidden };
    const typed = $$('input:not([type=hidden]):not([data-save]),textarea:not([data-save])', now).filter(i => i.value !== i.defaultValue && i.type !== 'checkbox').map(i => [i.form?.getAttribute('action') || '', i.name, i.value]);
    const f = document.activeElement, focus = f && now.contains(f) && f.name ? [f.form?.getAttribute('action') || f.dataset.save || '', f.name, f.selectionStart] : null;
    now.replaceWith(next);
    $('.side-list').replaceWith($('.side-list', doc)); document.body.dataset.pulse = doc.body.dataset.pulse;
    const map = Object.fromEntries(pos.map(p => [p[0], p]));
    if (state.tab) tab(state.tab); if (state.mode) mode(state.mode); if (state.feed) feed(state.feed); if (state.add && $('#add-service')) $('#add-service').hidden = false;
    $$('.board,.col-list,.card-left,.events,.scroll,.feed-scroll,.sheet,.dialogs,.rules').forEach(e => { const p = map[key(e)]; if (p) { e.scrollLeft = p[2]; e.scrollTop = e.dataset.feed !== undefined && p[3] ? e.scrollHeight : p[1]; } });
    const same = (i, a, n) => i.name === n && (i.form?.getAttribute('action') || i.dataset.save || '') === a;
    typed.forEach(([a, n, v]) => { const i = $$('input,textarea').find(i => same(i, a, n)); if (i) i.value = v; });
    if (focus) { const i = $$('input,textarea,select').find(i => same(i, focus[0], focus[1])); if (i) { i.focus({ preventScroll: true }); try { i.setSelectionRange(focus[2], focus[2]); } catch (e) {} } }
    ready();
}
window.crm = { refresh, post, toast };

/* действия */
on('submit', 'form[data-ajax]', async (e, f) => {
    e.preventDefault();
    if (f.dataset.ask && !confirm(f.dataset.ask)) return;
    const btn = $('button:not([type=button])', f); if (btn) { if (btn.disabled) return; btn.disabled = true; }
    const j = await post(f.getAttribute('action'), new FormData(f));
    if (btn) btn.disabled = false;
    if (!j || j.go) return;
    f.closest('dialog')?.close(); f.reset(); f.classList.remove('open');
    await refresh();
});
on('click', '[data-post]', async (e, b) => {
    e.preventDefault();
    if (b.dataset.ask && !confirm(b.dataset.ask)) return;
    const d = {}; if (b.dataset.name) d.name = b.dataset.name; if (b.dataset.value !== undefined) d.value = b.dataset.value;
    const j = await post(b.dataset.post, d); if (j && !j.go) refresh();
});
on('change', '[data-save]', async (e, i) => {
    const j = await post(i.dataset.save, { name: i.name, value: i.type === 'checkbox' ? (i.checked ? '1' : '') : i.value.trim() });
    if (!j) { if (i.type !== 'checkbox' && i.tagName !== 'SELECT') i.value = i.defaultValue; return refresh(); }
    await refresh();
    const n = $$('[data-save]').find(x => x.name === i.name && x.dataset.save === i.dataset.save); n?.classList.add('saved');
});
on('keydown', 'input[data-save],textarea.card-title', (e, i) => { if (e.key === 'Enter') { e.preventDefault(); i.blur(); } if (e.key === 'Escape') { i.value = i.defaultValue; i.blur(); } });
on('focusin', '[data-money]', (e, i) => { i.value = i.value.replace(/\D/g, ''); i.select(); });
on('focusout', '[data-money]', (e, i) => { if (i.value.replace(/\D/g, '') === i.defaultValue.replace(/\D/g, '')) i.value = i.defaultValue; });
on('change', '[data-pick]', async (e, s) => { if (s.value && await post(s.dataset.pick, { [s.name]: s.value })) refresh(); });
on('change', '[data-submit]', (e, s) => s.form.submit());
on('change', '[data-auto]', (e, s) => { if (s.value) s.form.requestSubmit(); });
on('click', '[data-toggle]', (e, b) => { const t = document.getElementById(b.dataset.toggle); t.hidden = !t.hidden; if (!t.hidden) $('input,select', t)?.focus(); });
on('click', '[data-open]', (e, b) => { const d = document.getElementById(b.dataset.open); d.showModal(); $('input:not([type=hidden])', d)?.focus(); });
on('click', '[data-goto]', (e, b) => {
    b.closest('dialog').close(); tab(b.dataset.gotoTab);
    const add = $('#add-service'); if (add && b.dataset.gotoTab === 'services') add.hidden = false;
    const i = b.dataset.goto && $('[data-pane="' + b.dataset.gotoTab + '"] ' + b.dataset.goto); if (i) { i.focus({ preventScroll: true }); i.scrollIntoView({ block: 'center' }); }
});
on('click', '[data-close]', (e, b) => b.closest('dialog').close());
on('click', 'dialog', (e, d) => { if (e.target === d) d.close(); });
on('click', '[data-menu],.veil', () => document.body.classList.toggle('menu'));
on('click', '.quick .quick-open', (e, b) => { b.form.classList.add('open'); $('input', b.form).focus(); });
on('click', '[data-quick-close]', (e, b) => b.form.classList.remove('open'));
on('keydown', 'form[data-ajax] textarea[name=message],[data-composer] textarea', (e, t) => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); if (t.value.trim()) t.form.requestSubmit(); } });

/* порядок этапов и причин */
let line = null;
document.addEventListener('pointerdown', e => { if (e.target.classList?.contains('grip')) { line = e.target.closest('.line'); line.classList.add('moving'); e.preventDefault(); } });
document.addEventListener('pointermove', e => { if (!line) return; const o = document.elementFromPoint(e.clientX, e.clientY)?.closest('.line'); if (o && o !== line && o.parentNode === line.parentNode && !o.classList.contains('fixed')) { const r = o.getBoundingClientRect(); o.parentNode.insertBefore(line, e.clientY > r.top + r.height / 2 ? o.nextSibling : o); } });
document.addEventListener('pointerup', async () => { if (!line) return; const l = line, box = l.closest('[data-sort]'); line = null; l.classList.remove('moving'); if (box) { await post(box.dataset.sort, { value: $$('[data-id]', box).map(x => x.dataset.id).join(',') }); refresh(); } });

/* Digital воронка и шаблоны писем */
on('click', '[data-rule-new]', (e, b) => { b.hidden = true; b.nextElementSibling.hidden = false; $('select', b.nextElementSibling).focus(); });
on('click', '[data-rule-edit]', (e, b) => { const c = b.closest('[data-rule]'); c.hidden = true; c.nextElementSibling.hidden = false; });
on('click', '[data-rule-close]', (e, b) => refresh());
on('change', '[data-rule-action]', (e, s) => $$('[data-for]', s.form).forEach(d => d.hidden = d.dataset.for !== s.value));
on('change', '[data-template]', (e, s) => { const o = s.selectedOptions[0]; s.form.subject.value = o.dataset.subject || ''; s.form.body.value = o.dataset.body || ''; });

/* вкладки карточки, строка ввода, фильтр ленты */
const pickOn = (box, b) => $$('button', box).forEach(x => x.classList.toggle('on', x === b));
function tab(n) { const b = $(`[data-tabs] [data-tab="${n}"]`); if (b) { pickOn(b.parentNode, b); $$('[data-pane]').forEach(p => p.hidden = p.dataset.pane !== n); } }
function mode(n) { const b = $(`[data-composer] [data-mode="${n}"]`); if (b) { pickOn(b.parentNode, b); $$('[data-mode-form]').forEach(p => p.hidden = p.dataset.modeForm !== n); } }
function feed(n) { const b = $(`[data-feed-filter] [data-type="${n}"]`); if (b) { pickOn(b.parentNode, b); $$('.events .ev').forEach(v => v.hidden = n && v.dataset.type !== n); } }
on('click', '[data-tab]', (e, b) => tab(b.dataset.tab));
on('click', '[data-mode]', (e, b) => { mode(b.dataset.mode); $(`[data-mode-form="${b.dataset.mode}"] textarea,[data-mode-form="${b.dataset.mode}"] input`)?.focus(); });
on('click', '[data-feed-filter] button', (e, b) => { feed(b.dataset.type); const f = $('[data-feed]'); f.scrollTop = f.scrollHeight; });

/* смена этапа: у отказа спрашиваем причину */
function reason() {
    return new Promise(ok => {
        const d = $('#reason'); if (!d) return ok(null);
        let v = null; const pick = e => { const b = e.target.closest('[data-reason]'); if (b) { v = b.dataset.reason; d.close(); } };
        d.addEventListener('click', pick); d.addEventListener('close', () => { d.removeEventListener('click', pick); ok(v); }, { once: true }); d.showModal();
    });
}
async function move(url, stage, kind) {
    const data = { stage };
    if (kind === 'lost') { data.reason = await reason(); if (!data.reason) return false; }
    return await post(url, data);
}
on('change', '[data-stage-select]', async (e, s) => { const o = s.selectedOptions[0]; await move(s.dataset.stageSelect, s.value, o.dataset.kind); refresh(); });

/* теги */
function tags(box, more, less) { const now = $$('[data-tag]', box).map(t => t.dataset.tag).filter(t => t !== less); if (more) now.push(more); return post(box.dataset.tags, { value: now.join(',') }).then(j => j && refresh()); }
on('click', '[data-tags] .tag button', (e, b) => tags(b.closest('[data-tags]'), null, b.parentNode.dataset.tag));
on('change', '[data-tags] input', (e, i) => { const v = i.value.trim(); i.value = ''; if (v) tags(i.closest('[data-tags]'), v); });

/* перенос карточек и задач */
document.addEventListener('pointerdown', e => {
    const el = e.target.closest('.deal[data-deal],.task[data-task]');
    if (!el || e.button || e.pointerType === 'touch' || e.target.closest('input,button,form') || !el.closest('.board')) return;
    const r = el.getBoundingClientRect(); drag = { el, x: e.clientX, y: e.clientY, dx: e.clientX - r.left, dy: e.clientY - r.top, w: r.width };
});
document.addEventListener('pointermove', e => {
    if (!drag) return;
    if (!drag.ghost) {
        if (Math.hypot(e.clientX - drag.x, e.clientY - drag.y) < 6) return;
        drag.ghost = drag.el.cloneNode(true); drag.ghost.classList.add('drag'); drag.ghost.style.width = drag.w + 'px'; document.body.append(drag.ghost); drag.el.classList.add('hole'); document.body.classList.add('dragging');
    }
    drag.ghost.style.left = e.clientX - drag.dx + 'px'; drag.ghost.style.top = e.clientY - drag.dy + 'px';
    const col = document.elementFromPoint(e.clientX, e.clientY)?.closest('.col'); $$('.col.over').forEach(c => c !== col && c.classList.remove('over')); col?.classList.add('over'); drag.col = col;
    const b = $('.board'), br = b.getBoundingClientRect(); if (e.clientX > br.right - 40) b.scrollLeft += 14; else if (e.clientX < br.left + 40) b.scrollLeft -= 14;
});
document.addEventListener('pointerup', async () => {
    if (!drag) return; const d = drag; drag = null; if (!d.ghost) return;
    d.ghost.remove(); document.body.classList.remove('dragging'); $$('.col.over').forEach(c => c.classList.remove('over')); d.el.classList.remove('hole');
    const eat = e => { e.preventDefault(); e.stopPropagation(); };
    document.addEventListener('click', eat, { capture: true, once: true }); setTimeout(() => document.removeEventListener('click', eat, true), 60);
    const from = d.el.closest('.col'); if (!d.col || d.col === from) return;
    const list = $('.col-list', d.col); list.insertBefore(d.el, $('.deal,.task', list));
    if (d.el.dataset.deal) await move('/app/deals/' + d.el.dataset.deal + '/move', d.col.dataset.stage, d.col.dataset.kind);
    else if (d.col.dataset.bucket !== 'late') await post('/app/tasks/' + d.el.dataset.task + '/shift', { to: d.col.dataset.bucket });
    refresh();
});
document.addEventListener('dragstart', e => e.preventDefault());

/* поиск: сделки, контакты и компании сразу; стрелки и Enter */
let timer;
const box = () => { let r = $('.find .results'); if (!r) { r = document.createElement('div'); r.className = 'drop results'; $('[data-find]').append(r); } return r; };
on('focusin', '.find input[type=search]', (e, i) => { i.parentNode.classList.add('open'); if (i.value.length > 1) search(i); });
on('input', '.find input[type=search]', (e, i) => { clearTimeout(timer); timer = setTimeout(() => search(i), 160); });
async function search(i) {
    const q = i.value.trim(), r = box(), flt = $('.find .filter'); if (flt) flt.style.display = q.length > 1 ? 'none' : ''; r.style.display = q.length > 1 ? 'block' : 'none'; if (q.length < 2) return;
    const j = await (await fetch('/app/search?q=' + encodeURIComponent(q))).json(), esc = s => { const d = document.createElement('i'); d.textContent = s; return d.innerHTML; };
    r.innerHTML = Object.entries(j).map(([h, l]) => `<h4>${h}</h4>` + l.map(x => `<a href="${x.url}"><b>${esc(x.title)}</b><span>${esc(x.note)}</span>${x.color ? `<em class="stage" style="--c:${x.color}">${esc(x.side)}</em>` : `<em class="dim">${esc(x.side)}</em>`}</a>`).join('')).join('') || '<p class="nothing">Ничего не нашлось</p>';
}
on('keydown', '.find input[type=search]', (e, i) => {
    const a = $$('.results a'), n = a.findIndex(x => x.classList.contains('on'));
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); a[n]?.classList.remove('on'); const t = a[(n + (e.key === 'ArrowDown' ? 1 : -1) + a.length) % a.length]; t?.classList.add('on'); t?.scrollIntoView({ block: 'nearest' }); }
    if (e.key === 'Enter') { if (n >= 0) location.href = a[n].href; else if (document.body.dataset.section !== 'desktop') { const u = new URL(location.href); i.value.trim() ? u.searchParams.set('q', i.value.trim()) : u.searchParams.delete('q'); location.href = u; } }
    if (e.key === 'Escape') { i.blur(); $('[data-find]').classList.remove('open'); }
});
document.addEventListener('pointerdown', e => { $$('details.more[open]').forEach(d => d.contains(e.target) || (d.open = false)); if (!e.target.closest('[data-find]')) $('[data-find]')?.classList.remove('open'); });

/* массовые действия в списке */
on('change', '[data-bulk] input[type=checkbox]', (e, c) => {
    const box = c.closest('[data-bulk]'); if (c.dataset.all !== undefined) $$('tbody input[type=checkbox]', box).forEach(x => x.checked = c.checked);
    const ids = $$('tbody input:checked', box).map(x => x.value); $$('tbody tr', box).forEach(t => t.classList.toggle('sel', !!$('input:checked', t)));
    $('.bulk', box).hidden = !ids.length; $('[data-bulk-count]', box).textContent = 'Выбрано: ' + ids.length; $$('input[name=ids]', box).forEach(i => i.value = ids.join(','));
});

/* пришло новое - экран обновляется сам */
async function pulse() {
    if (!document.hidden && !busy && !drag && !$('dialog[open]') && !$('.rule-new>div:not([hidden]),[data-rule][hidden]')) try {
        const j = await (await fetch('/app/pulse')).json();
        if (j.key && j.key !== document.body.dataset.pulse) { const a = document.activeElement; if (!(a && a.matches('select,[data-save]') && a.closest('#page')) && !$('[data-bulk] tbody input:checked')) await refresh(); }
    } catch (e) {}
    setTimeout(pulse, 2000);
}
function ready() { }
const f = $('[data-feed]'); if (f) f.scrollTop = f.scrollHeight;
setTimeout(pulse, 2000);
})();
