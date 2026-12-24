const one = (selector, root = document) => root.querySelector(selector);
const all = (selector, root = document) => Array.from(root.querySelectorAll(selector));

for (const button of all('[data-theme]')) {
    button.onclick = () => {
        const theme = document.documentElement.dataset.mode === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.mode = theme;
        try { localStorage.setItem('panel-mode', theme); } catch {}
    };
}

if (one('#sidebar')) {
    const menu = one('#menu');
    const closeMenu = () => document.body.classList.remove('open');
    menu.onclick = () => document.body.classList.toggle('open');
    one('.veil').onclick = closeMenu;
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeMenu(); });

    const query = one('#query');
    const filter = one('#filter');
    const entries = all('.entry');
    let offset = 0;
    let limit = 5;
    function list(start = 0) {
        offset = start;
        const key = query.value.toLowerCase().trim();
        const rows = entries.filter(row => {
            row.hidden = true;
            const status = filter.value === 'all' || filter.value === row.dataset.state ||
                (filter.value === 'soon' && row.dataset.soon === '1');
            return status && row.dataset.search.toLowerCase().includes(key);
        });
        rows.slice(offset, offset + limit).forEach(row => row.hidden = false);
        one('#none').hidden = rows.length > 0;
        one('#result').textContent = rows.length ? (offset+1)+' – '+Math.min(offset+limit, rows.length)+' من '+rows.length : '';
        one('#prev').disabled = offset === 0;
        one('#next').disabled = offset + limit >= rows.length;
    }
    query.oninput = filter.onchange = () => list();
    one('#prev').onclick = () => list(offset-limit);
    one('#next').onclick = () => list(offset+limit);

    const nav = all('[data-nav]');
    let preset;
    function render() {
        const active = nav.find(a => a.hash === location.hash) || nav[0];
        const view = active.dataset.nav;
        nav.forEach(a => {
            a.classList.toggle('on', a === active);
            if (a === active) a.setAttribute('aria-current','page'); else a.removeAttribute('aria-current');
        });
        one('#current').textContent = active.textContent.trim().replace(/\d+$/, '');
        all('[data-view]').forEach(el => el.hidden = !el.dataset.view.split(' ').includes(view));
        one('#list-title').textContent = view === 'subscriptions' ? 'اشتراكات المكاتب' : 'المكاتب العقارية';
        limit = view === 'home' ? 5 : 15;
        query.value = '';
        filter.value = preset || 'all';
        preset = null;
        list();
        closeMenu();
        window.scrollTo(0,0);
    }
    all('[data-filter]').forEach(a => a.onclick = () => {preset = a.dataset.filter;});
    nav.forEach(a => a.addEventListener('click',closeMenu));
    window.addEventListener('hashchange', () => {
        one('[role=status]')?.remove();
        render();
    });
    render();

    const wizard = one('#wizard');
    const steps = all('section',wizard);
    const next = one('#forward');
    const back = one('#back');
    let step = 0;
    function show(index) {
        step = index;
        steps.forEach((el,i) => el.hidden = i !== step);
        all('.steps b',wizard).forEach((el,i) => el.classList.toggle('on',i<=step));
        next.hidden = step === steps.length-1;
        one('[value="create"]',wizard).hidden = !next.hidden;
        back.hidden = step === 0;
        if (next.hidden) {
            const fields = wizard.elements;
            one('#review').textContent = [fields.namedItem('name').value,fields.email.value,
                fields.domain.disabled ? fields.slug.value : fields.domain.value,
                one(':checked[name=design]',wizard).parentElement.textContent.trim()].join(' · ');
        }
    }
    function advance() {
        if (all('input, select',steps[step]).every(input => input.reportValidity())) show(step+1);
    }
    next.onclick = advance;
    back.onclick = () => show(step-1);
    wizard.elements.address.onchange = e => {
        const custom = e.target.value === 'custom';
        for (const input of [wizard.elements.domain,wizard.elements.slug]) {
            input.disabled = input.hidden = (input.name==='domain') !== custom;
            input.required = !input.disabled;
        }
    };
    wizard.onsubmit = e => {
        if (step < steps.length-1) { e.preventDefault(); advance(); }
    };
    all('[data-open]').forEach(btn => btn.onclick = () => {
        const dialog = document.getElementById(btn.dataset.open);
        if (dialog.id === 'create') show(0);
        dialog.showModal();
        dialog.scrollTop = 0;
    });
    all('[data-close]').forEach(btn => btn.onclick = () => btn.closest('dialog').close());
    document.addEventListener('submit',e=>{
        if(e.defaultPrevented) return;
        const prompt = e.submitter?.dataset.confirm;
        if(e.target.dataset.busy || (prompt && !confirm(prompt))) {
            e.preventDefault();
            return;
        }
        e.target.dataset.busy='1';
    });
    window.addEventListener('pageshow',()=>all('form').forEach(form=>delete form.dataset.busy));
}
