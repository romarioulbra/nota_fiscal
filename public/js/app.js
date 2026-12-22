const state = {
    emitente: null,
    clientes: [],
    produtos: [],
    user: null,
};

function showLogin(msg = '') {
    state.user = null;
    const overlay = document.getElementById('login-overlay');
    const errBox = document.getElementById('login-error');
    const userBox = document.getElementById('sidebar-user-box');
    if (overlay) overlay.classList.remove('hidden');
    if (userBox) userBox.classList.add('hidden');
    if (errBox) {
        if (msg) {
            errBox.textContent = msg;
            errBox.classList.remove('hidden');
        } else {
            errBox.classList.add('hidden');
        }
    }
}

function hideLogin(user) {
    state.user = user;
    const overlay = document.getElementById('login-overlay');
    const errBox = document.getElementById('login-error');
    const userBox = document.getElementById('sidebar-user-box');
    if (overlay) overlay.classList.add('hidden');
    if (errBox) errBox.classList.add('hidden');
    if (userBox && user) {
        const nome = user.nome || 'Usuário';
        document.getElementById('sidebar-user-name').textContent = nome;
        document.getElementById('sidebar-user-email').textContent = `${user.email || ''} • #${user.emitente_id || ''}`;
        const av = document.getElementById('sidebar-user-avatar');
        if (av) {
            av.textContent = nome.trim().charAt(0).toUpperCase() || 'U';
        }
        userBox.classList.remove('hidden');
    }
}

function animateCount(el, target, isMoney = false, duration = 480) {
    if (!el) return;
    const end = Number(target || 0);
    const startTime = performance.now();
    const tick = (now) => {
        const p = Math.min(1, (now - startTime) / duration);
        const eased = 1 - Math.pow(1 - p, 3);
        const val = end * eased;
        el.textContent = isMoney ? fmtMoney(val) : Math.round(val).toLocaleString('pt-BR');
        if (p < 1) requestAnimationFrame(tick);
        else el.textContent = isMoney ? fmtMoney(end) : end.toLocaleString('pt-BR');
    };
    requestAnimationFrame(tick);
}

const fmtMoney = (v) =>
    Number(v || 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });

const esc = (s) =>
    String(s ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

function toast(msg, type = 'ok') {
    const el = document.getElementById('toast');
    el.textContent = msg;
    el.className =
        'fixed bottom-5 right-5 z-50 max-w-md px-4 py-3 rounded-lg shadow-lg text-sm font-medium text-white ' +
        (type === 'error' ? 'bg-red-600' : type === 'warn' ? 'bg-amber-600' : 'bg-emerald-600');
    clearTimeout(toast._t);
    toast._t = setTimeout(() => el.classList.add('hidden'), 4500);
}

async function api(action, body = null) {
    const opts = body !== null
        ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) }
        : { method: 'GET' };
    const res = await fetch(`?api=${encodeURIComponent(action)}`, opts);
    const data = await res.json();
    if (res.status === 401 && action !== 'login') {
        showLogin(data.error || 'Sessão expirada. Faça login novamente.');
        throw new Error(data.error || 'Não autenticado');
    }
    if (!res.ok || !data.ok) {
        throw new Error(data.error || 'Erro na requisição');
    }
    return data;
}

const badgeStatus = (st) => {
    const map = {
        autorizada: 'bg-emerald-100 text-emerald-800',
        rascunho: 'bg-amber-100 text-amber-900 border border-amber-300',
        cancelada: 'bg-red-100 text-red-800',
        rejeitada: 'bg-rose-100 text-rose-800',
        faturada: 'bg-indigo-100 text-indigo-800',
        aberta: 'bg-amber-100 text-amber-800',
    };
    const label = st === 'rascunho' ? 'prévia' : st;
    return `<span class="inline-block whitespace-nowrap px-2 py-0.5 rounded-full text-xs font-medium ${map[st] || 'bg-slate-100 text-slate-700'}">${esc(label)}</span>`;
};

const titles = {
    dashboard: 'Dashboard Comercial & Fiscal',
    vendas: 'Vendas & Pedidos Comerciais',
    notas: 'Notas Fiscais (NF-e 55 / NFC-e 65)',
    clientes: 'Clientes / Destinatários',
    produtos: 'Produtos & Regras Fiscais',
    config: 'Emitente & Certificado Digital A1',
    logs: 'Logs de Comunicação SEFAZ-TO',
};

function switchTab(tab) {
    document.querySelectorAll('.tab-panel').forEach((p) => p.classList.add('hidden'));
    document.getElementById(`tab-${tab}`)?.classList.remove('hidden');
    document.getElementById('page-title').textContent = titles[tab] || tab;

    document.querySelectorAll('.nav-btn').forEach((b) => {
        const active = b.dataset.tab === tab;
        b.classList.toggle('bg-indigo-600', active);
        b.classList.toggle('text-white', active);
        b.classList.toggle('text-slate-300', !active);
    });

    if (tab === 'dashboard') loadDashboard();
    if (tab === 'vendas') loadVendasTab();
    if (tab === 'notas') loadNotas();
    if (tab === 'clientes') loadClientes();
    if (tab === 'produtos') loadProdutos();
    if (tab === 'config') loadConfig();
    if (tab === 'logs') loadLogs();
}

function updateHeader(em) {
    state.emitente = em;
    document.getElementById('emitente-subtitle').textContent =
        `${em.razao_social} • CNPJ ${em.cnpj} • ${em.municipio}/${em.uf}`;
    const bAmb = document.getElementById('badge-ambiente');
    if (Number(em.ambiente) === 1) {
        bAmb.innerHTML = '<span class="nf-pulse-dot text-emerald-500"></span>Produção';
        bAmb.className = 'px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200';
    } else {
        bAmb.innerHTML = '<span class="nf-pulse-dot text-amber-500"></span>Homologação';
        bAmb.className = 'px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200';
    }
    const bModo = document.getElementById('badge-modo');
    if (Number(em.modo_simulacao) === 1) {
        bModo.innerHTML = '<span class="nf-pulse-dot text-indigo-500"></span>Simulador Local';
        bModo.className = 'px-3 py-1 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800 border border-indigo-200';
    } else {
        bModo.innerHTML = '<span class="nf-pulse-dot text-sky-500"></span>SEFAZ-TO Real (SVRS)';
        bModo.className = 'px-3 py-1 rounded-full text-xs font-semibold bg-sky-100 text-sky-800 border border-sky-200';
    }
}

async function loadDashboard() {
    const { data } = await api('dashboard');
    updateHeader(data.emitente);
    const s = data.stats;
    document.getElementById('dashboard-stats').innerHTML = `
        <div class="nf-stat-card bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
            <div class="flex items-start justify-between">
                <div>
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Clientes Ativos</div>
                    <div class="text-3xl font-extrabold mt-2 text-slate-800 tabular-nums" data-stat="clientes">0</div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m9-4a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </div>
            </div>
        </div>
        <div class="nf-stat-card bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
            <div class="flex items-start justify-between">
                <div>
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Produtos</div>
                    <div class="text-3xl font-extrabold mt-2 text-slate-800 tabular-nums" data-stat="produtos">0</div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10"/></svg>
                </div>
            </div>
        </div>
        <div class="nf-stat-card bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
            <div class="flex items-start justify-between">
                <div>
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Vendas Abertas</div>
                    <div class="text-3xl font-extrabold mt-2 text-amber-600 tabular-nums" data-stat="vendas_abertas">0</div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
        </div>
        <div class="nf-stat-card bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
            <div class="flex items-start justify-between">
                <div>
                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Notas Autorizadas</div>
                    <div class="text-3xl font-extrabold mt-2 text-emerald-600 tabular-nums" data-stat="notas_autorizadas">0</div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
        </div>
        <div class="nf-stat-card nf-btn-indigo rounded-2xl p-5 text-white">
            <div class="flex items-start justify-between">
                <div>
                    <div class="text-[11px] font-semibold text-indigo-100 uppercase tracking-wider">Total Faturado</div>
                    <div class="text-2xl font-extrabold mt-2 tracking-tight tabular-nums" data-stat="total_faturado">R$ 0,00</div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-white/15 text-white flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
        </div>
    `;
    animateCount(document.querySelector('[data-stat="clientes"]'), s.clientes);
    animateCount(document.querySelector('[data-stat="produtos"]'), s.produtos);
    animateCount(document.querySelector('[data-stat="vendas_abertas"]'), s.vendas_abertas);
    animateCount(document.querySelector('[data-stat="notas_autorizadas"]'), s.notas_autorizadas);
    animateCount(document.querySelector('[data-stat="total_faturado"]'), s.total_faturado, true);
    const body = document.getElementById('dashboard-notas-body');
    body.innerHTML = data.ultimas_notas.length
        ? data.ultimas_notas.map((n) => `
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-2.5 font-medium">${n.modelo === '65' ? 'NFC-e' : 'NF-e'} #${n.numero} <span class="text-xs text-slate-400">S${n.serie}</span></td>
                <td class="px-4 py-2.5">${esc(n.cliente_nome || 'Consumidor Final')}</td>
                <td class="px-4 py-2.5">${badgeStatus(n.status)}</td>
                <td class="px-4 py-2.5 text-right font-medium">${fmtMoney(n.valor_total)}</td>
                <td class="px-4 py-2.5 text-right">
                    <div class="inline-flex items-center gap-1">
                        <a href="?danfe=${n.id}" target="_blank" data-tip="Visualizar DANFE" class="tip-indigo p-1.5 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg></a>
                        <a href="?pdf=${n.id}" data-tip="Baixar PDF" class="tip-rose p-1.5 rounded-lg bg-rose-50 text-rose-700 hover:bg-rose-100 transition"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg></a>
                        <a href="?xml=${n.id}" data-tip="Baixar XML" class="tip-slate p-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 transition"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg></a>
                    </div>
                </td>
            </tr>`).join('')
        : '<tr><td colspan="5" class="px-4 py-6 text-center text-slate-400 text-sm">Nenhuma nota emitida ainda. Vá em <strong>Vendas &amp; Pedidos</strong> e clique em Emitir NF-e / NFC-e.</td></tr>';
}

async function loadClientes() {
    const { data } = await api('clientes');
    state.clientes = data;
    document.getElementById('clientes-body').innerHTML = data.map((c) => `
        <tr class="hover:bg-slate-50">
            <td class="px-4 py-2.5 font-mono text-xs">${esc(c.cpf_cnpj)}</td>
            <td class="px-4 py-2.5 font-medium">${esc(c.nome_razao)}</td>
            <td class="px-4 py-2.5">${esc(c.municipio)}/${esc(c.uf)}</td>
            <td class="px-4 py-2.5 text-right"><button onclick="deleteCliente(${c.id})" data-tip="Excluir Cliente" class="tip-red p-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 cursor-pointer transition"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button></td>
        </tr>`).join('');
}

async function deleteCliente(id) {
    if (!confirm('Remover este cliente?')) return;
    await api('cliente_delete', { id });
    toast('Cliente removido.');
    loadClientes();
}

async function loadProdutos() {
    const { data } = await api('produtos');
    state.produtos = data;
    document.getElementById('produtos-body').innerHTML = data.map((p) => {
        const ibs = (Number(p.aliq_ibs_uf || 0) + Number(p.aliq_ibs_mun || 0)).toFixed(2);
        const cbs = Number(p.aliq_cbs || 0).toFixed(2);
        const isv = Number(p.aliq_is || 0).toFixed(2);
        return `
        <tr class="hover:bg-slate-50">
            <td class="px-4 py-2.5 font-mono text-xs whitespace-nowrap">${esc(p.codigo)}</td>
            <td class="px-4 py-2.5 font-medium">${esc(p.descricao)}</td>
            <td class="px-4 py-2.5 font-mono text-xs whitespace-nowrap">${esc(p.ncm)} / ${esc(p.cfop_padrao)}</td>
            <td class="px-4 py-2.5 text-xs whitespace-nowrap">${esc(p.csosn)} / ${esc(p.cst_icms)}</td>
            <td class="px-4 py-2.5 text-xs font-mono text-indigo-700 whitespace-nowrap">${ibs}% / ${cbs}% / ${isv}%</td>
            <td class="px-4 py-2.5 text-right font-medium whitespace-nowrap">${fmtMoney(p.valor_unitario)}</td>
            <td class="px-4 py-2.5 text-right whitespace-nowrap"><button onclick="deleteProduto(${p.id})" data-tip="Excluir Produto" class="tip-red p-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 cursor-pointer transition"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button></td>
        </tr>`;
    }).join('');
}

async function deleteProduto(id) {
    if (!confirm('Remover este produto?')) return;
    await api('produto_delete', { id });
    toast('Produto removido.');
    loadProdutos();
}

function addVendaItemRow() {
    const container = document.getElementById('venda-itens-list');
    const options = state.produtos.map((p) => `<option value="${p.id}" data-price="${p.valor_unitario}">${esc(p.codigo)} - ${esc(p.descricao)} (${fmtMoney(p.valor_unitario)})</option>`).join('');
    const row = document.createElement('div');
    row.className = 'grid grid-cols-12 gap-2 items-center item-row';
    row.innerHTML = `
        <select class="col-span-6 rounded-lg border border-slate-300 px-2 py-1.5 text-xs bg-white prod-select">${options}</select>
        <input type="number" step="0.001" min="0.001" value="1" class="col-span-2 rounded-lg border border-slate-300 px-2 py-1.5 text-xs bg-white prod-qtd" placeholder="Qtd">
        <input type="number" step="0.01" min="0" class="col-span-3 rounded-lg border border-slate-300 px-2 py-1.5 text-xs bg-white prod-unit" placeholder="Valor Unit.">
        <button type="button" class="col-span-1 text-red-600 text-xs font-bold cursor-pointer btn-rm">X</button>
    `;
    const sel = row.querySelector('.prod-select');
    const unit = row.querySelector('.prod-unit');
    const syncPrice = () => {
        unit.value = sel.selectedOptions[0]?.dataset.price || 0;
        recalcVenda();
    };
    sel.addEventListener('change', syncPrice);
    row.querySelector('.prod-qtd').addEventListener('input', recalcVenda);
    unit.addEventListener('input', recalcVenda);
    row.querySelector('.btn-rm').addEventListener('click', () => { row.remove(); recalcVenda(); });
    container.appendChild(row);
    syncPrice();
}

function recalcVenda() {
    let sum = 0;
    document.querySelectorAll('#venda-itens-list .item-row').forEach((r) => {
        sum += (parseFloat(r.querySelector('.prod-qtd').value) || 0) * (parseFloat(r.querySelector('.prod-unit').value) || 0);
    });
    const desc = parseFloat(document.getElementById('venda-desconto').value) || 0;
    document.getElementById('venda-total-preview').textContent = fmtMoney(Math.max(0, sum - desc));
}

async function loadVendasTab() {
    const [cliRes, prodRes, venRes] = await Promise.all([api('clientes'), api('produtos'), api('vendas')]);
    state.clientes = cliRes.data;
    state.produtos = prodRes.data;

    document.getElementById('venda-cliente').innerHTML =
        '<option value="">Consumidor não identificado (NFC-e)</option>' +
        state.clientes.map((c) => `<option value="${c.id}">${esc(c.nome_razao)} (${esc(c.municipio)}/${esc(c.uf)})</option>`).join('');

    const list = document.getElementById('venda-itens-list');
    if (list.children.length === 0 && state.produtos.length > 0) addVendaItemRow();

    document.getElementById('vendas-body').innerHTML = venRes.data.map((v) => `
        <tr class="hover:bg-slate-50">
            <td class="px-4 py-2.5 font-mono text-xs font-semibold">${esc(v.numero_pedido)}</td>
            <td class="px-4 py-2.5">${esc(v.cliente_nome || 'Consumidor Final')}</td>
            <td class="px-4 py-2.5">${badgeStatus(v.status)}</td>
            <td class="px-4 py-2.5 text-right font-medium">${fmtMoney(v.total)}</td>
            <td class="px-4 py-2.5 text-right space-x-1 whitespace-nowrap">
                <button onclick="gerarPrevia(${v.id}, '55')" class="px-2.5 py-1 rounded bg-amber-500 text-white text-xs font-medium hover:bg-amber-600 cursor-pointer">Prévia NF-e (55)</button>
                <button onclick="gerarPrevia(${v.id}, '65')" class="px-2.5 py-1 rounded bg-amber-600 text-white text-xs font-medium hover:bg-amber-700 cursor-pointer">Prévia NFC-e (65)</button>
                <button onclick="emitirNota(${v.id}, '55')" class="px-2 py-1 rounded bg-indigo-600 text-white text-xs hover:bg-indigo-700 cursor-pointer" title="Emitir e transmitir direto sem prévia">Emitir Direto</button>
            </td>
        </tr>`).join('');
}

async function gerarPrevia(vendaId, modelo) {
    try {
        toast(`Gerando prévia de ${modelo === '65' ? 'NFC-e' : 'NF-e'} e validando regras fiscais...`, 'warn');
        const res = await api('nota_previa', { venda_id: vendaId, modelo });
        const d = res.data;
        const erros = d.validacoes?.erros || [];
        const avisos = d.validacoes?.avisos || [];
        if (erros.length > 0) {
            toast(`Prévia salva com pendências: ${erros.join(' | ')}`, 'error');
        } else if (avisos.length > 0) {
            toast(`${res.message} (${avisos.length} aviso(s))`, 'warn');
        } else {
            toast(res.message);
        }
        switchTab('notas');
    } catch (e) {
        toast(e.message, 'error');
    }
}

async function transmitirPrevia(id) {
    if (!confirm('Confirma a validação e transmissão oficial desta prévia para a SEFAZ-TO?')) return;
    try {
        toast('Assinando XML e transmitindo para SEFAZ-TO...', 'warn');
        const res = await api('nota_transmitir_previa', { id });
        const d = res.data;
        toast(`${res.message} (cStat ${d.cstat || '-'} / Protocolo ${d.protocolo || '-'})`);
        loadNotas();
    } catch (e) {
        toast(e.message, 'error');
    }
}

async function descartarPrevia(id) {
    if (!confirm('Descartar esta prévia/rascunho?')) return;
    try {
        const res = await api('nota_descartar_previa', { id });
        toast(res.message);
        loadNotas();
    } catch (e) {
        toast(e.message, 'error');
    }
}

async function emitirNota(vendaId, modelo) {
    try {
        toast(`Transmitindo ${modelo === '65' ? 'NFC-e' : 'NF-e'} para SEFAZ-TO...`, 'warn');
        const res = await api('nota_emitir', { venda_id: vendaId, modelo });
        const d = res.data;
        toast(`${res.message} (cStat ${d.cstat || '-'} / Protocolo ${d.protocolo || '-'})`);
        switchTab('notas');
    } catch (e) {
        toast(e.message, 'error');
    }
}

async function loadNotas() {
    const { data } = await api('notas');
    document.getElementById('notas-body').innerHTML = data.length
        ? data.map((n) => `
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-2.5 font-medium">${n.modelo === '65' ? 'NFC-e' : 'NF-e'} #${n.numero}<div class="text-[11px] text-slate-400">Série ${n.serie} • Amb ${n.ambiente}</div></td>
                <td class="px-4 py-2.5 font-mono text-[11px]">${esc(n.chave_acesso)}</td>
                <td class="px-4 py-2.5">${esc(n.cliente_nome || 'Consumidor Final')}</td>
                <td class="px-4 py-2.5">${badgeStatus(n.status)}<div class="text-[11px] text-slate-500 mt-0.5">${esc(n.cstat || '')} ${esc(n.xmotivo || '')}</div></td>
                <td class="px-4 py-2.5 text-right font-medium">${fmtMoney(n.valor_total)}</td>
                <td class="px-4 py-2.5 text-right">
                    <div class="inline-flex flex-wrap items-center justify-end gap-1">
                        <a href="?danfe=${n.id}" target="_blank" data-tip="Visualizar DANFE" class="tip-indigo p-1.5 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg></a>
                        <a href="?pdf=${n.id}" data-tip="Baixar PDF" class="tip-rose p-1.5 rounded-lg bg-rose-50 text-rose-700 hover:bg-rose-100 transition"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg></a>
                        <a href="?xml=${n.id}" data-tip="Baixar XML" class="tip-slate p-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 transition"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg></a>
                        ${n.status === 'rascunho' ? `
                            <button onclick="transmitirPrevia(${n.id})" data-tip="Validar e Transmitir" class="tip-emerald p-1.5 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 cursor-pointer transition"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></button>
                            <button onclick="descartarPrevia(${n.id})" data-tip="Descartar Prévia" class="tip-red p-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 cursor-pointer transition"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button>
                        ` : ''}
                        ${n.status === 'autorizada' ? `
                            <button onclick="enviarCce(${n.id})" data-tip="Carta de Correção (CC-e)" class="tip-amber p-1.5 rounded-lg bg-amber-50 text-amber-700 hover:bg-amber-100 cursor-pointer transition"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg></button>
                            <button onclick="cancelarNota(${n.id})" data-tip="Cancelar NF-e" class="tip-red p-1.5 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 cursor-pointer transition"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
                        ` : ''}
                    </div>
                </td>
            </tr>`).join('')
        : '<tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">Nenhuma nota fiscal registrada.</td></tr>';
}

async function cancelarNota(id) {
    const just = prompt('Justificativa do cancelamento (mínimo 15 caracteres):');
    if (!just) return;
    try {
        const res = await api('nota_cancelar', { id, justificativa: just });
        toast(res.message);
        loadNotas();
    } catch (e) {
        toast(e.message, 'error');
    }
}

async function enviarCce(id) {
    const texto = prompt('Texto da Carta de Correção (mínimo 15 caracteres):');
    if (!texto) return;
    try {
        const res = await api('nota_cce', { id, texto });
        toast(res.message);
        loadNotas();
    } catch (e) {
        toast(e.message, 'error');
    }
}

async function loadConfig() {
    const { data } = await api('emitente');
    updateHeader(data);
    const form = document.getElementById('form-emitente');
    Object.keys(data).forEach((k) => {
        if (form.elements[k]) form.elements[k].value = data[k] ?? '';
    });
    document.getElementById('cert-status-info').textContent = data.certificado_arquivo
        ? `Certificado ativo: ${data.certificado_titular || data.certificado_arquivo} (Validade: ${data.certificado_validade || '-'})`
        : 'Nenhum certificado A1 (.pfx) enviado ainda. Enquanto isso, o Simulador Local permite testar todo o fluxo.';
    const btnRemoveCert = document.getElementById('btn-remove-cert');
    if (btnRemoveCert) {
        btnRemoveCert.classList.toggle('hidden', !data.certificado_arquivo);
    }
}

async function loadLogs() {
    const { data } = await api('logs');
    document.getElementById('logs-body').innerHTML = data.length
        ? data.map((l) => `
            <tr class="hover:bg-slate-50">
                <td class="px-4 py-2 whitespace-nowrap">${esc(l.created_at)}</td>
                <td class="px-4 py-2 font-mono font-semibold">${esc(l.servico)}</td>
                <td class="px-4 py-2">${l.ambiente == 1 ? 'Prod' : 'Homol'}</td>
                <td class="px-4 py-2 font-mono">${esc(l.cstat || '-')}</td>
                <td class="px-4 py-2">${esc(l.xmotivo || '-')}</td>
                <td class="px-4 py-2">${l.tempo_ms ?? 0}ms</td>
                <td class="px-4 py-2 font-mono text-[10px] text-slate-500">${esc(l.endpoint)}</td>
            </tr>`).join('')
        : '<tr><td colspan="7" class="px-4 py-6 text-center text-slate-400">Nenhum log de comunicação registrado.</td></tr>';
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.nav-btn').forEach((btn) =>
        btn.addEventListener('click', () => switchTab(btn.dataset.tab))
    );

    document.getElementById('btn-status-sefaz').addEventListener('click', async (e) => {
        const btn = e.currentTarget;
        const original = btn.innerHTML;
        try {
            btn.disabled = true;
            btn.innerHTML = '<span class="nf-spinner"></span>Consultando...';
            toast('Consultando status SEFAZ-TO (cUF 17 / SVRS)...', 'warn');
            const res = await api('sefaz_status', { modelo: '55' });
            toast(`SEFAZ-TO cStat ${res.data.cstat}: ${res.data.xmotivo}`);
        } catch (err) {
            toast(err.message, 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = original;
        }
    });

    document.getElementById('btn-add-item').addEventListener('click', addVendaItemRow);
    document.getElementById('venda-desconto').addEventListener('input', recalcVenda);

    document.getElementById('form-venda').addEventListener('submit', async (e) => {
        e.preventDefault();
        const itens = [...document.querySelectorAll('#venda-itens-list .item-row')].map((r) => ({
            produto_id: r.querySelector('.prod-select').value,
            quantidade: r.querySelector('.prod-qtd').value,
            valor_unitario: r.querySelector('.prod-unit').value,
        }));
        try {
            const res = await api('venda_save', {
                cliente_id: document.getElementById('venda-cliente').value || null,
                forma_pagamento: document.getElementById('venda-pagamento').value,
                desconto: document.getElementById('venda-desconto').value,
                itens,
            });
            toast(res.message);
            e.target.reset();
            const list = document.getElementById('venda-itens-list');
            list.innerHTML = '';
            if (state.produtos.length > 0) addVendaItemRow();
            recalcVenda();
            loadVendasTab();
        } catch (err) {
            toast(err.message, 'error');
        }
    });

    document.getElementById('form-cliente').addEventListener('submit', async (e) => {
        e.preventDefault();
        const payload = Object.fromEntries(new FormData(e.target).entries());
        try {
            const res = await api('cliente_save', payload);
            toast(res.message);
            e.target.reset();
            loadClientes();
        } catch (err) {
            toast(err.message, 'error');
        }
    });

    document.getElementById('form-produto').addEventListener('submit', async (e) => {
        e.preventDefault();
        const payload = Object.fromEntries(new FormData(e.target).entries());
        try {
            const res = await api('produto_save', payload);
            toast(res.message);
            e.target.reset();
            document.getElementById('prod-fiscal-status').classList.add('hidden');
            loadProdutos();
        } catch (err) {
            toast(err.message, 'error');
        }
    });

    document.getElementById('form-emitente').addEventListener('submit', async (e) => {
        e.preventDefault();
        const payload = Object.fromEntries(new FormData(e.target).entries());
        try {
            const res = await api('emitente_save', payload);
            updateHeader(res.data);
            e.target.reset();
            toast(res.message);
        } catch (err) {
            toast(err.message, 'error');
        }
    });

    document.getElementById('form-cert').addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        try {
            const r = await fetch('?api=cert_upload', { method: 'POST', body: fd });
            const res = await r.json();
            if (r.status === 401) {
                showLogin(res.error || 'Sessão expirada.');
                return;
            }
            if (!res.ok) throw new Error(res.error);
            if (res.data && res.data.health && Array.isArray(res.data.health.warnings) && res.data.health.warnings.length) {
                toast(res.message + ' Atenção: ' + res.data.health.warnings.join(' '), 'warn');
            } else {
                toast(res.message);
            }
            e.target.reset();
            loadConfig();
        } catch (err) {
            toast(err.message, 'error');
        }
    });

    async function consultarCnpj(rawDoc, targetForm, isEmitente = false) {
        const digits = String(rawDoc || '').replace(/\D/g, '');
        if (digits.length !== 14) {
            toast('Digite um CNPJ com 14 dígitos para consultar.', 'warn');
            return;
        }
        try {
            toast('Consultando CNPJ na Receita / BrasilAPI...', 'warn');
            const r = await fetch(`?api=cnpj_lookup&cnpj=${encodeURIComponent(digits)}`);
            const res = await r.json();
            if (!r.ok || !res.ok) throw new Error(res.error || 'Erro ao consultar CNPJ');
            const d = res.data;
            const set = (name, val) => { if (targetForm.elements[name] && val) targetForm.elements[name].value = val; };
            set(isEmitente ? 'razao_social' : 'nome_razao', d.razao_social);
            set('nome_fantasia', d.nome_fantasia);
            set('cep', d.cep);
            set('logradouro', d.logradouro);
            set('numero', d.numero);
            set('bairro', d.bairro);
            set('municipio', d.municipio);
            set('codigo_municipio_ibge', d.codigo_municipio_ibge);
            set('uf', d.uf);
            set('email', d.email);
            if (!isEmitente && targetForm.elements['ind_ie_dest']) {
                targetForm.elements['ind_ie_dest'].value = '1';
            }
            toast(`CNPJ encontrado: ${d.razao_social}${d.situacao ? ' (' + d.situacao + ')' : ''}`);
        } catch (err) {
            toast(err.message, 'error');
        }
    }

    document.getElementById('btn-buscar-cnpj-cli').addEventListener('click', () => {
        consultarCnpj(document.getElementById('cli-doc').value, document.getElementById('form-cliente'), false);
    });
    document.getElementById('cli-doc').addEventListener('blur', (e) => {
        if (e.target.value.replace(/\D/g, '').length === 14) {
            consultarCnpj(e.target.value, document.getElementById('form-cliente'), false);
        }
    });
    document.getElementById('btn-buscar-cnpj-emit').addEventListener('click', () => {
        consultarCnpj(document.getElementById('emit-cnpj').value, document.getElementById('form-emitente'), true);
    });

    document.getElementById('form-consultar-chave').addEventListener('submit', async (e) => {
        e.preventDefault();
        const box = document.getElementById('resultado-chave');
        const chave = document.getElementById('input-chave-consulta').value;
        try {
            toast('Validando e consultando chave na SEFAZ-TO...', 'warn');
            const res = await api('nota_consultar_chave', { chave });
            const d = res.data.decodificada;
            const s = res.data.sefaz;
            const det = res.data.detalhes;
            box.classList.remove('hidden');

            let html = `
                <div class="font-semibold text-emerald-700 mb-2">Chave válida (DV ${esc(d.dv)}) — cStat ${esc(s.cstat || '-')}: ${esc(s.xmotivo || '-')}</div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-2 mb-3">
                    <div><span class="text-slate-500">UF (cUF):</span> <strong class="font-mono">${esc(d.cUF)}</strong></div>
                    <div><span class="text-slate-500">Ano/Mês:</span> <strong class="font-mono">${esc(d.aamm)}</strong></div>
                    <div><span class="text-slate-500">CNPJ Emitente:</span> <strong class="font-mono">${esc(d.cnpj)}</strong></div>
                    <div><span class="text-slate-500">Modelo:</span> <strong class="font-mono">${esc(d.modelo)}</strong></div>
                    <div><span class="text-slate-500">Série / Nº:</span> <strong class="font-mono">${esc(d.serie)} / ${esc(d.numero)}</strong></div>
                    <div><span class="text-slate-500">Tipo Emissão:</span> <strong class="font-mono">${esc(d.tpEmis)}</strong></div>
                    <div><span class="text-slate-500">cNF:</span> <strong class="font-mono">${esc(d.cnf)}</strong></div>
                    <div><span class="text-slate-500">Endpoint:</span> <strong class="font-mono">${esc(s.endpoint || '-')}</strong></div>
                </div>
            `;

            if (det) {
                const em = det.emitente || {};
                const dest = det.destinatario;
                const imp = det.impostos || {};
                const itensHtml = (det.itens || []).length
                    ? det.itens.map((it) => `
                        <tr class="border-t border-slate-200">
                            <td class="px-2 py-1 font-mono">${esc(it.codigo)}</td>
                            <td class="px-2 py-1">${esc(it.descricao)}</td>
                            <td class="px-2 py-1 font-mono">${esc(it.ncm)}</td>
                            <td class="px-2 py-1 font-mono">${esc(it.cfop)}</td>
                            <td class="px-2 py-1 text-right">${Number(it.quantidade).toLocaleString('pt-BR')}</td>
                            <td class="px-2 py-1 text-right">${fmtMoney(it.valor_unitario)}</td>
                            <td class="px-2 py-1 text-right font-medium">${fmtMoney(it.valor_total)}</td>
                        </tr>`).join('')
                    : '<tr><td colspan="7" class="px-2 py-2 text-center text-slate-400">Sem itens detalhados (nota importada apenas via resumo do PDF).</td></tr>';

                html += `
                    <div class="space-y-3 border-t border-slate-300 pt-3">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div class="p-3 bg-white border border-slate-200 rounded">
                                <div class="font-bold text-slate-700 mb-1 uppercase text-[10px]">Identificação do Emitente</div>
                                <div><strong>${esc(em.razao_social || '-')}</strong></div>
                                <div>CNPJ: <span class="font-mono">${esc(em.cnpj || '-')}</span> | IE: <span class="font-mono">${esc(em.ie || '-')}</span></div>
                                <div>${esc(em.logradouro || '')}, ${esc(em.numero || '')} — ${esc(em.municipio || '')}/${esc(em.uf || '')}</div>
                                <div class="mt-1"><strong>Natureza da Operação:</strong> ${esc(det.natureza_operacao || '-')}</div>
                                <div><strong>Protocolo:</strong> <span class="font-mono">${esc(det.protocolo || '-')}</span></div>
                            </div>
                            <div class="p-3 bg-white border border-slate-200 rounded">
                                <div class="font-bold text-slate-700 mb-1 uppercase text-[10px]">Destinatário / Remetente</div>
                                ${dest ? `
                                    <div><strong>${esc(dest.nome_razao)}</strong></div>
                                    <div>CPF/CNPJ: <span class="font-mono">${esc(dest.cpf_cnpj)}</span> | IE: <span class="font-mono">${esc(dest.ie || '-')}</span></div>
                                    <div>${esc(dest.logradouro || '')}, ${esc(dest.numero || '')} — ${esc(dest.municipio || '')}/${esc(dest.uf || '')}</div>
                                ` : '<div class="text-slate-400">Consumidor não identificado / não vinculado.</div>'}
                                <div class="mt-2 pt-2 border-t border-slate-200">
                                    <div class="font-bold text-slate-700 uppercase text-[10px]">Transportador</div>
                                    <div>Frete: <strong>${esc(det.transportador?.modalidade_frete || '9 - Sem Frete')}</strong></div>
                                </div>
                            </div>
                        </div>

                        <div class="bg-white border border-slate-200 rounded overflow-hidden">
                            <div class="px-3 py-1.5 bg-slate-100 font-bold text-slate-700 uppercase text-[10px]">Dados dos Produtos / Serviços</div>
                            <table class="w-full text-[11px] text-left">
                                <thead class="bg-slate-50 text-slate-500">
                                    <tr><th class="px-2 py-1">Cód.</th><th class="px-2 py-1">Descrição</th><th class="px-2 py-1">NCM</th><th class="px-2 py-1">CFOP</th><th class="px-2 py-1 text-right">Qtd</th><th class="px-2 py-1 text-right">V. Unit</th><th class="px-2 py-1 text-right">V. Total</th></tr>
                                </thead>
                                <tbody>${itensHtml}</tbody>
                            </table>
                        </div>

                        <div class="p-3 bg-white border border-slate-200 rounded">
                            <div class="font-bold text-slate-700 mb-1.5 uppercase text-[10px]">Cálculo do Imposto</div>
                            <div class="grid grid-cols-2 md:grid-cols-5 gap-2 text-right">
                                <div><span class="block text-[10px] text-slate-500">Produtos</span><strong>${fmtMoney(imp.valor_produtos)}</strong></div>
                                <div><span class="block text-[10px] text-slate-500">Desconto</span><strong>${fmtMoney(imp.valor_desconto)}</strong></div>
                                <div><span class="block text-[10px] text-slate-500">Frete</span><strong>${fmtMoney(imp.valor_frete)}</strong></div>
                                <div><span class="block text-[10px] text-slate-500">ICMS</span><strong>${fmtMoney(imp.valor_icms)}</strong></div>
                                <div><span class="block text-[10px] text-slate-500">Total NF-e</span><strong class="text-indigo-700">${fmtMoney(imp.valor_total)}</strong></div>
                                <div><span class="block text-[10px] text-slate-500">PIS</span><strong>${fmtMoney(imp.valor_pis)}</strong></div>
                                <div><span class="block text-[10px] text-slate-500">COFINS</span><strong>${fmtMoney(imp.valor_cofins)}</strong></div>
                                <div><span class="block text-[10px] text-slate-500">IBS (Reforma)</span><strong>${fmtMoney(imp.valor_ibs)}</strong></div>
                                <div><span class="block text-[10px] text-slate-500">CBS (Reforma)</span><strong>${fmtMoney(imp.valor_cbs)}</strong></div>
                                <div><span class="block text-[10px] text-slate-500">IS (Seletivo)</span><strong>${fmtMoney(imp.valor_is)}</strong></div>
                            </div>
                        </div>
                    </div>
                `;
            }

            box.innerHTML = html;
            toast(`Chave validada! cStat ${s.cstat || '-'}`);
        } catch (err) {
            box.classList.add('hidden');
            toast(err.message, 'error');
        }
    });

    const ncmInput = document.getElementById('prod-ncm');
    let ncmTimer = null;
    ncmInput.addEventListener('input', () => {
        clearTimeout(ncmTimer);
        const q = ncmInput.value.trim();
        if (q.length < 2) return;
        ncmTimer = setTimeout(async () => {
            try {
                const r = await fetch(`?api=ncm_search&q=${encodeURIComponent(q)}`);
                const res = await r.json();
                if (!res.ok) return;
                document.getElementById('ncm-list').innerHTML = res.data
                    .map((it) => `<option value="${esc(it.codigo)}">${esc(it.codigo_fmt)} - ${esc(it.descricao)}</option>`)
                    .join('');
            } catch (_) {}
        }, 250);
    });

    const cestInput = document.getElementById('prod-cest');
    let cestTimer = null;
    cestInput.addEventListener('input', () => {
        clearTimeout(cestTimer);
        const q = cestInput.value.trim();
        if (q.length < 2) return;
        cestTimer = setTimeout(async () => {
            try {
                const r = await fetch(`?api=cest_search&q=${encodeURIComponent(q)}`);
                const res = await r.json();
                if (!res.ok) return;
                document.getElementById('cest-list').innerHTML = res.data
                    .map((it) => `<option value="${esc(it.cest)}">${esc(it.cest)} (NCM ${esc(it.ncm)}) - ${esc(it.descricao)}</option>`)
                    .join('');
            } catch (_) {}
        }, 250);
    });

    document.getElementById('btn-buscar-gtin').addEventListener('click', async () => {
        const gtin = document.getElementById('prod-gtin').value.replace(/\D/g, '');
        if (![8, 12, 13, 14].includes(gtin.length)) {
            toast('Informe um GTIN/EAN com 8, 12, 13 ou 14 dígitos.', 'warn');
            return;
        }
        try {
            toast('Consultando GTIN / EAN...', 'warn');
            const r = await fetch(`?api=gtin_lookup&gtin=${encodeURIComponent(gtin)}`);
            const res = await r.json();
            if (!r.ok || !res.ok) throw new Error(res.error || 'Erro ao consultar GTIN');
            const d = res.data;
            const form = document.getElementById('form-produto');
            if (d.descricao && form.elements['descricao']) {
                form.elements['descricao'].value = (d.descricao + (d.marca ? ' ' + d.marca : '')).toUpperCase().slice(0, 120);
            }
            toast(res.message, d.dv_valido ? 'ok' : 'warn');
        } catch (err) {
            toast(err.message, 'error');
        }
    });

    async function autoPreencherProduto(query) {
        const q = String(query || '').trim();
        if (q.length < 2) {
            toast('Digite ao menos 2 caracteres (descrição, NCM, CEST ou GTIN).', 'warn');
            return;
        }
        try {
            const r = await fetch(`?api=produto_fiscal_lookup&q=${encodeURIComponent(q)}`);
            const res = await r.json();
            if (!r.ok || !res.ok) throw new Error(res.error || 'Erro na busca fiscal');
            const d = res.data;
            const form = document.getElementById('form-produto');
            if (d.descricao && !form.elements['descricao'].value.trim()) form.elements['descricao'].value = d.descricao;
            if (d.ncm) form.elements['ncm'].value = d.ncm;
            if (d.cest) form.elements['cest'].value = d.cest;
            if (d.gtin) form.elements['ean'].value = d.gtin;

            const box = document.getElementById('prod-fiscal-status');
            box.classList.remove('hidden');
            const j = d.justificativas || {};
            box.innerHTML = `
                <div class="font-semibold text-indigo-800">Análise fiscal automática para "${esc(q)}"</div>
                <div><strong>NCM:</strong> ${d.ncm ? esc(d.ncm) : '<span class="text-amber-700">' + esc(j.ncm) + '</span>'}</div>
                <div><strong>CEST:</strong> ${d.cest ? esc(d.cest) : '<span class="text-amber-700">' + esc(j.cest) + '</span>'}</div>
                <div><strong>GTIN/EAN:</strong> ${d.gtin && d.gtin.toUpperCase() !== 'SEM GTIN' ? esc(d.gtin) : '<span class="text-amber-700">' + esc(j.gtin) + '</span>'}</div>
            `;
            toast('Dados fiscais analisados e carregados!');
        } catch (err) {
            toast(err.message, 'error');
        }
    }

    document.getElementById('btn-auto-desc').addEventListener('click', () => {
        autoPreencherProduto(document.getElementById('prod-desc').value);
    });
    document.getElementById('prod-ncm').addEventListener('blur', (e) => {
        if (e.target.value.replace(/\D/g, '').length === 8) autoPreencherProduto(e.target.value);
    });
    document.getElementById('prod-cest').addEventListener('blur', (e) => {
        if (e.target.value.replace(/\D/g, '').length === 7) autoPreencherProduto(e.target.value);
    });

    document.querySelectorAll('.import-tab-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.importTab;
            document.querySelectorAll('.import-tab-btn').forEach((b) => {
                const active = b.dataset.importTab === target;
                b.className = 'import-tab-btn px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer ' +
                    (active ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200');
            });
            document.getElementById('import-panel-xml').classList.toggle('hidden', target !== 'xml');
            document.getElementById('import-panel-pdf').classList.toggle('hidden', target !== 'pdf');
        });
    });

    document.getElementById('form-importar-xml').addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        try {
            toast('Lendo e importando XML da NF-e...', 'warn');
            const r = await fetch('?api=nota_importar_xml', { method: 'POST', body: fd });
            const res = await r.json();
            if (!r.ok || !res.ok) throw new Error(res.error || 'Erro ao importar XML');
            toast(res.message);
            e.target.reset();
            loadNotas();
        } catch (err) {
            toast(err.message, 'error');
        }
    });

    document.getElementById('form-importar-pdf').addEventListener('submit', async (e) => {
        e.preventDefault();
        const box = document.getElementById('resultado-pdf');
        const fd = new FormData(e.target);
        try {
            toast('Extraindo dados do DANFE PDF...', 'warn');
            const r = await fetch('?api=nota_importar_pdf', { method: 'POST', body: fd });
            const res = await r.json();
            if (!r.ok || !res.ok) throw new Error(res.error || 'Erro ao ler PDF');
            const d = res.data;
            if (d.chave) {
                document.getElementById('input-chave-consulta').value = d.chave;
            }
            box.classList.remove('hidden');
            box.innerHTML = `
                <div class="font-semibold text-indigo-800 mb-3">Dados extraídos do PDF — revise e salve no sistema</div>
                <form id="form-salvar-pdf" class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                    <div class="md:col-span-2">
                        <label class="block text-slate-600 font-medium mb-1">Chave de Acesso (44 dígitos)</label>
                        <input name="chave" value="${esc(d.chave || '')}" required class="w-full rounded border border-slate-300 px-2.5 py-1.5 font-mono bg-white">
                    </div>
                    <div>
                        <label class="block text-slate-600 font-medium mb-1">Protocolo</label>
                        <input name="protocolo" value="${esc(d.protocolo || '')}" class="w-full rounded border border-slate-300 px-2.5 py-1.5 font-mono bg-white">
                    </div>
                    <div>
                        <label class="block text-slate-600 font-medium mb-1">Natureza da Operação</label>
                        <input name="natureza_operacao" value="${esc(d.natureza_operacao || 'VENDA DE MERCADORIA')}" class="w-full rounded border border-slate-300 px-2.5 py-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-slate-600 font-medium mb-1">Data de Emissão</label>
                        <input name="data_emissao" type="date" value="${esc(d.data_emissao || '')}" class="w-full rounded border border-slate-300 px-2.5 py-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-slate-600 font-medium mb-1">Inscrição Estadual</label>
                        <input name="ie" value="${esc(d.ie || '')}" class="w-full rounded border border-slate-300 px-2.5 py-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-slate-600 font-medium mb-1">Valor Produtos (R$)</label>
                        <input name="valor_produtos" type="number" step="0.01" value="${esc(d.valor_produtos ?? d.valor_total ?? 0)}" class="w-full rounded border border-slate-300 px-2.5 py-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-slate-600 font-medium mb-1">Desconto (R$)</label>
                        <input name="valor_desconto" type="number" step="0.01" value="${esc(d.valor_desconto ?? 0)}" class="w-full rounded border border-slate-300 px-2.5 py-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-slate-600 font-medium mb-1">Valor Total da Nota (R$)</label>
                        <input name="valor_total" type="number" step="0.01" value="${esc(d.valor_total ?? 0)}" class="w-full rounded border border-slate-300 px-2.5 py-1.5 font-bold bg-white">
                    </div>
                    <div class="md:col-span-3 text-slate-600">
                        <strong>CNPJs encontrados:</strong> <span class="font-mono">${esc((d.cnpjs_encontrados || []).join(', ') || '-')}</span>
                    </div>
                    <div class="md:col-span-3 flex justify-end pt-1">
                        <button type="submit" class="px-4 py-1.5 rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-700 cursor-pointer">Salvar Nota no Sistema</button>
                    </div>
                </form>
            `;
            document.getElementById('form-salvar-pdf').addEventListener('submit', async (ev) => {
                ev.preventDefault();
                try {
                    const payload = Object.fromEntries(new FormData(ev.target).entries());
                    const saved = await api('nota_salvar_pdf', payload);
                    toast(saved.message);
                    document.getElementById('form-importar-pdf').reset();
                    document.getElementById('input-chave-consulta').value = '';
                    box.classList.add('hidden');
                    box.innerHTML = '';
                    loadNotas();
                } catch (saveErr) {
                    toast(saveErr.message, 'error');
                }
            });
            toast(res.message);
        } catch (err) {
            box.classList.add('hidden');
            toast(err.message, 'error');
        }
    });

    document.querySelectorAll('[data-filter-table]').forEach((input) => {
        input.addEventListener('input', () => {
            const tbody = document.getElementById(input.dataset.filterTable);
            if (!tbody) return;
            const term = input.value.trim().toLowerCase();
            tbody.querySelectorAll('tr').forEach((tr) => {
                tr.style.display = term === '' || tr.textContent.toLowerCase().includes(term) ? '' : 'none';
            });
        });
    });

    const formLogin = document.getElementById('form-login');
    if (formLogin) {
        formLogin.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = document.getElementById('btn-login-submit');
            const errBox = document.getElementById('login-error');
            const payload = Object.fromEntries(new FormData(formLogin).entries());
            try {
                if (btn) btn.disabled = true;
                if (errBox) errBox.classList.add('hidden');
                const res = await api('login', payload);
                formLogin.reset();
                hideLogin(res.data.user);
                toast(res.message || 'Login realizado!');
                switchTab('dashboard');
            } catch (err) {
                if (errBox) {
                    errBox.textContent = err.message;
                    errBox.classList.remove('hidden');
                }
            } finally {
                if (btn) btn.disabled = false;
            }
        });
    }

    const btnLogout = document.getElementById('btn-logout');
    if (btnLogout) {
        btnLogout.addEventListener('click', async () => {
            try {
                await api('logout');
            } catch (_) {
                // ignore
            }
            showLogin();
            toast('Sessão encerrada.', 'warn');
        });
    }

    const btnRemoveCert = document.getElementById('btn-remove-cert');
    if (btnRemoveCert) {
        btnRemoveCert.addEventListener('click', async () => {
            if (!confirm('Remover o certificado A1 atual e voltar ao Simulador Local?')) return;
            try {
                const res = await api('cert_remove', {});
                toast(res.message);
                loadConfig();
            } catch (err) {
                toast(err.message, 'error');
            }
        });
    }

    (async () => {
        try {
            const res = await api('me');
            if (res.data && res.data.authenticated && res.data.user) {
                hideLogin(res.data.user);
                loadDashboard();
            } else {
                showLogin();
            }
        } catch (_) {
            showLogin();
        }
    })();
});
