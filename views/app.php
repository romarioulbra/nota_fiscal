<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comercial & NF-e Tocantins (SEFAZ-TO)</title>
    <link rel="stylesheet" href="public/css/app.css?v=<?= (int) @filemtime(__DIR__ . '/../public/css/app.css') ?>">
</head>
<body class="nf-app-bg text-slate-900 min-h-screen flex antialiased">

    <!-- Login Overlay -->
    <div id="login-overlay" class="nf-login-backdrop fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="nf-login-card w-full max-w-md rounded-2xl p-8 space-y-6">
            <div class="flex items-center gap-3.5">
                <div class="nf-brand-mark w-12 h-12 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center font-extrabold text-white text-base">TO</div>
                <div>
                    <h2 class="text-xl font-bold text-slate-900 leading-tight tracking-tight">Comercial &amp; NF-e</h2>
                    <p class="text-xs text-slate-500 font-medium">Acesso seguro e isolado por empresa • SEFAZ-TO</p>
                </div>
            </div>
            <div id="login-error" class="hidden px-3.5 py-2.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-medium"></div>
            <form id="form-login" method="post" onsubmit="return false;" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">E-mail corporativo</label>
                    <input type="email" name="email" required autocomplete="username" placeholder="admin@local" class="nf-input w-full rounded-xl border border-slate-300 bg-slate-50/70 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Senha de acesso</label>
                    <input type="password" name="senha" required autocomplete="current-password" placeholder="••••••" class="nf-input w-full rounded-xl border border-slate-300 bg-slate-50/70 px-3.5 py-2.5 text-sm">
                </div>
                <button type="submit" id="btn-login-submit" class="nf-btn-indigo w-full py-2.5 rounded-xl text-white text-sm font-semibold cursor-pointer">
                    Entrar no Sistema
                </button>
            </form>
            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                <span><span class="nf-pulse-dot text-emerald-500"></span>SVRS 4.00 • cUF 17</span>
                <span>Multi-empresa • AES-256</span>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <aside class="nf-sidebar w-64 text-slate-100 flex flex-col shrink-0 shadow-2xl">
        <div class="p-5 border-b border-slate-800/80">
            <div class="flex items-center gap-3">
                <div class="nf-brand-mark w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center font-extrabold text-white">TO</div>
                <div>
                    <h1 class="font-bold text-sm tracking-tight leading-tight">Comercial &amp; NF-e</h1>
                    <p class="text-[11px] text-indigo-300 font-medium">SEFAZ-TO / SVRS 4.00</p>
                </div>
            </div>
        </div>
        <nav class="p-3 space-y-1 flex-1 text-sm" id="nav-menu">
            <button data-tab="dashboard" class="nav-btn w-full flex items-center gap-2.5 text-left px-3.5 py-2.5 rounded-xl bg-indigo-600 text-white font-medium cursor-pointer transition">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6"/></svg>
                <span>Dashboard</span>
            </button>
            <button data-tab="vendas" class="nav-btn w-full flex items-center gap-2.5 text-left px-3.5 py-2.5 rounded-xl text-slate-300 hover:bg-slate-800/80 cursor-pointer transition">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2 9m12-9l2 9M9 21a1 1 0 100-2 1 1 0 000 2zm8 0a1 1 0 100-2 1 1 0 000 2z"/></svg>
                <span>Vendas &amp; Pedidos</span>
            </button>
            <button data-tab="notas" class="nav-btn w-full flex items-center gap-2.5 text-left px-3.5 py-2.5 rounded-xl text-slate-300 hover:bg-slate-800/80 cursor-pointer transition">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Notas Fiscais</span>
            </button>
            <button data-tab="clientes" class="nav-btn w-full flex items-center gap-2.5 text-left px-3.5 py-2.5 rounded-xl text-slate-300 hover:bg-slate-800/80 cursor-pointer transition">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m9-4a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                <span>Clientes</span>
            </button>
            <button data-tab="produtos" class="nav-btn w-full flex items-center gap-2.5 text-left px-3.5 py-2.5 rounded-xl text-slate-300 hover:bg-slate-800/80 cursor-pointer transition">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10"/></svg>
                <span>Produtos</span>
            </button>
            <button data-tab="config" class="nav-btn w-full flex items-center gap-2.5 text-left px-3.5 py-2.5 rounded-xl text-slate-300 hover:bg-slate-800/80 cursor-pointer transition">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                <span>Emitente &amp; Certificado A1</span>
            </button>
            <button data-tab="logs" class="nav-btn w-full flex items-center gap-2.5 text-left px-3.5 py-2.5 rounded-xl text-slate-300 hover:bg-slate-800/80 cursor-pointer transition">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                <span>Logs SEFAZ-TO</span>
            </button>
        </nav>
        <div class="p-4 border-t border-slate-800/80 bg-slate-900/50 text-[11px] text-slate-400 space-y-2.5">
            <div id="sidebar-user-box" class="hidden pb-2.5 border-b border-slate-800/80 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div id="sidebar-user-avatar" class="nf-avatar">A</div>
                    <div class="min-w-0">
                        <div id="sidebar-user-name" class="text-xs font-semibold text-slate-100 truncate"></div>
                        <div id="sidebar-user-email" class="text-[10px] text-slate-400 truncate"></div>
                    </div>
                </div>
                <button id="btn-logout" type="button" class="shrink-0 px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-red-600 text-slate-200 text-[10px] font-semibold cursor-pointer transition">Sair</button>
            </div>
            <div class="space-y-0.5">
                <div>Banco: <span class="text-slate-200 font-mono">comercio_nfe</span></div>
                <div>UF Autorizadora: <span class="text-slate-200">TO (cUF 17 / SVRS)</span></div>
            </div>
        </div>
    </aside>

    <!-- Main -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="nf-header px-6 py-4 flex flex-wrap items-center justify-between gap-4 shadow-sm">
            <div>
                <h2 id="page-title" class="text-xl font-bold tracking-tight text-slate-900">Dashboard</h2>
                <p id="emitente-subtitle" class="text-xs text-slate-500 mt-0.5">Carregando...</p>
            </div>
            <div class="flex items-center gap-2.5">
                <span id="badge-ambiente" class="px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200"><span class="nf-pulse-dot text-amber-500"></span>Homologação</span>
                <span id="badge-modo" class="px-3 py-1 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800 border border-indigo-200"><span class="nf-pulse-dot text-indigo-500"></span>Simulador Local</span>
                <button id="btn-status-sefaz" class="nf-btn-primary px-4 py-2 rounded-xl text-white text-xs font-semibold cursor-pointer">
                    Testar Status SEFAZ-TO
                </button>
            </div>
        </header>

        <main class="p-6 flex-1 overflow-y-auto">
            <!-- Toast -->
            <div id="toast" class="hidden fixed bottom-5 right-5 z-50 max-w-md px-4 py-3 rounded-lg shadow-lg text-sm font-medium text-white"></div>

            <!-- TAB: DASHBOARD -->
            <section id="tab-dashboard" class="tab-panel space-y-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4" id="dashboard-stats"></div>

                <!-- Ações Rápidas -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                    <button type="button" onclick="switchTab('vendas')" class="nf-quick-card">
                        <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-800 truncate">Nova Venda</div>
                            <div class="text-[11px] text-slate-500 truncate">Pedido &amp; emissão</div>
                        </div>
                    </button>
                    <button type="button" onclick="switchTab('notas')" class="nf-quick-card">
                        <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-800 truncate">Notas &amp; Importação</div>
                            <div class="text-[11px] text-slate-500 truncate">XML, PDF &amp; consulta</div>
                        </div>
                    </button>
                    <button type="button" onclick="switchTab('produtos')" class="nf-quick-card">
                        <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10"/></svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-800 truncate">Produtos &amp; NCM</div>
                            <div class="text-[11px] text-slate-500 truncate">Catálogo fiscal</div>
                        </div>
                    </button>
                    <button type="button" onclick="switchTab('config')" class="nf-quick-card">
                        <div class="w-9 h-9 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-800 truncate">Certificado A1</div>
                            <div class="text-[11px] text-slate-500 truncate">SEFAZ-TO &amp; emitente</div>
                        </div>
                    </button>
                </div>

                <div class="nf-surface overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                        <h3 class="font-semibold text-sm text-slate-800">Últimas Notas Fiscais</h3>
                        <button onclick="switchTab('notas')" class="text-xs text-indigo-600 hover:text-indigo-800 font-semibold cursor-pointer transition">Ver todas &rarr;</button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="nf-table w-full text-sm text-left">
                            <thead class="bg-slate-50/80 text-xs text-slate-500 uppercase tracking-wider">
                                <tr>
                                    <th class="px-4 py-2.5">Modelo / Nº</th>
                                    <th class="px-4 py-2.5">Cliente</th>
                                    <th class="px-4 py-2.5">Status</th>
                                    <th class="px-4 py-2.5 text-right">Valor</th>
                                    <th class="px-4 py-2.5 text-right">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="dashboard-notas-body" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- TAB: VENDAS -->
            <section id="tab-vendas" class="tab-panel hidden space-y-6">
                <div class="bg-white rounded-xl border border-slate-200 p-5">
                    <h3 class="font-semibold text-sm mb-4">Nova Venda / Pedido Comercial</h3>
                    <form id="form-venda" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-600 mb-1">Cliente</label>
                                <select id="venda-cliente" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-600 mb-1">Forma de Pagamento</label>
                                <select id="venda-pagamento" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    <option value="17">17 - PIX</option>
                                    <option value="01">01 - Dinheiro</option>
                                    <option value="03">03 - Cartão de Crédito</option>
                                    <option value="04">04 - Cartão de Débito</option>
                                    <option value="99">99 - Outros</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-600 mb-1">Desconto (R$)</label>
                                <input id="venda-desconto" type="number" step="0.01" value="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                        </div>
                        <div class="border border-slate-200 rounded-lg p-3 bg-slate-50 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-slate-700">Itens da Venda</span>
                                <button type="button" id="btn-add-item" class="text-xs px-2.5 py-1 rounded bg-slate-800 text-white hover:bg-slate-700 cursor-pointer">+ Adicionar Produto</button>
                            </div>
                            <div id="venda-itens-list" class="space-y-2"></div>
                        </div>
                        <div class="flex items-center justify-between">
                            <div class="text-sm font-bold">Total Estimado: <span id="venda-total-preview" class="text-indigo-700">R$ 0,00</span></div>
                            <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 cursor-pointer">Salvar Venda</button>
                        </div>
                    </form>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-200 font-semibold text-sm">Pedidos / Vendas Registradas</div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                                <tr>
                                    <th class="px-4 py-2.5">Pedido</th>
                                    <th class="px-4 py-2.5">Cliente</th>
                                    <th class="px-4 py-2.5">Status</th>
                                    <th class="px-4 py-2.5 text-right">Total</th>
                                    <th class="px-4 py-2.5 text-right">Emitir Fiscal</th>
                                </tr>
                            </thead>
                            <tbody id="vendas-body" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- TAB: NOTAS -->
            <section id="tab-notas" class="tab-panel hidden space-y-6">
                <div class="bg-white rounded-xl border border-slate-200 p-5">
                    <h3 class="font-semibold text-sm mb-2">Consultar Chave de Acesso NF-e / NFC-e (SEFAZ-TO)</h3>
                    <div class="mb-3 p-3 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-1">
                        <div class="font-semibold">Como funciona a consulta:</div>
                        <div>&bull; <strong>Chave já cadastrada no sistema</strong> (emitida aqui ou importada via XML): exibe emitente, destinatário, itens, impostos (ICMS, PIS, COFINS, IBS/CBS/IS) e transportador completos.</div>
                        <div>&bull; <strong>Chave nova de terceiros (sem certificado A1):</strong> a SEFAZ não disponibiliza dados completos apenas pela chave (sigilo fiscal). O sistema apenas decodifica e valida o DV da chave.</div>
                        <div>&bull; <strong>Para puxar uma nota completa automaticamente:</strong> use a aba <strong>Importar XML</strong> abaixo ou configure um <strong>Certificado Digital A1 (.pfx)</strong> em <em>Emitente &amp; Certificado A1</em>.</div>
                    </div>
                    <form id="form-consultar-chave" class="flex flex-wrap gap-3 items-end text-sm">
                        <div class="flex-1 min-w-[280px]">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Chave de Acesso (44 dígitos, com ou sem espaços)</label>
                            <input id="input-chave-consulta" placeholder="Ex: 1726 0836 3937 3300 0180 5500 1000 0001 7112 6762 2284" required class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs">
                        </div>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white font-medium hover:bg-slate-700 cursor-pointer">Consultar Chave</button>
                    </form>
                    <div id="resultado-chave" class="hidden mt-4 p-4 rounded-lg bg-slate-50 border border-slate-200 text-xs"></div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 p-5">
                    <div class="flex items-center gap-2 border-b border-slate-200 pb-3 mb-4">
                        <button type="button" data-import-tab="xml" class="import-tab-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-indigo-600 text-white cursor-pointer">Importar XML</button>
                        <button type="button" data-import-tab="pdf" class="import-tab-btn px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 cursor-pointer">Importar PDF (DANFE)</button>
                    </div>
                    <div id="import-panel-xml">
                        <p class="text-xs text-slate-500 mb-2">Envie um arquivo <code>.xml</code> (NF-e / NFC-e) para importar todos os dados, destinatário, impostos (ICMS, PIS, COFINS, IBS/CBS/IS) e itens automaticamente.</p>
                        <form id="form-importar-xml" class="flex flex-wrap items-center gap-3 text-sm">
                            <input type="file" name="xml_file" accept=".xml" required class="text-xs">
                            <button type="submit" class="px-4 py-1.5 rounded-lg bg-indigo-600 text-white font-medium hover:bg-indigo-700 cursor-pointer">Importar XML</button>
                        </form>
                    </div>
                    <div id="import-panel-pdf" class="hidden">
                        <p class="text-xs text-slate-500 mb-2">Envie um DANFE em <code>.pdf</code> (com texto selecionável) para extrair chave de acesso, CNPJ, número, série, protocolo e valor total.</p>
                        <form id="form-importar-pdf" class="flex flex-wrap items-center gap-3 text-sm">
                            <input type="file" name="pdf_file" accept=".pdf" required class="text-xs">
                            <button type="submit" class="px-4 py-1.5 rounded-lg bg-rose-600 text-white font-medium hover:bg-rose-700 cursor-pointer">Extrair Dados do PDF</button>
                        </form>
                        <div id="resultado-pdf" class="hidden mt-4 p-4 rounded-lg bg-slate-50 border border-slate-200 text-xs"></div>
                    </div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
                    <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold text-sm">Notas Fiscais Emitidas (NF-e 55 / NFC-e 65)</span>
                        <input type="search" data-filter-table="notas-body" placeholder="Filtrar por nº, chave, cliente..." class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs w-64 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                                <tr>
                                    <th class="px-4 py-2.5">Mod / Nº / Série</th>
                                    <th class="px-4 py-2.5">Chave de Acesso</th>
                                    <th class="px-4 py-2.5">Cliente</th>
                                    <th class="px-4 py-2.5">Status / cStat</th>
                                    <th class="px-4 py-2.5 text-right">Valor</th>
                                    <th class="px-4 py-2.5 text-right">Ações</th>
                                </tr>
                            </thead>
                            <tbody id="notas-body" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- TAB: CLIENTES -->
            <section id="tab-clientes" class="tab-panel hidden space-y-6">
                <div class="bg-white rounded-xl border border-slate-200 p-5">
                    <h3 class="font-semibold text-sm mb-4">Cadastrar Cliente</h3>
                    <form id="form-cliente" class="grid grid-cols-1 md:grid-cols-4 gap-3 text-sm">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">CPF / CNPJ *</label>
                            <div class="flex gap-1.5">
                                <input name="cpf_cnpj" id="cli-doc" placeholder="Somente números" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                <button type="button" id="btn-buscar-cnpj-cli" title="Consultar CNPJ" class="px-2.5 py-2 rounded-lg bg-slate-800 text-white text-xs font-medium hover:bg-slate-700 cursor-pointer shrink-0">Buscar</button>
                            </div>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Nome / Razão Social *</label>
                            <input name="nome_razao" placeholder="Nome completo ou razão social" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Indicador IE</label>
                            <select name="ind_ie_dest" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                <option value="9">9 - Não Contribuinte</option>
                                <option value="1">1 - Contribuinte ICMS</option>
                                <option value="2">2 - Isento</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Inscrição Estadual</label>
                            <input name="ie" placeholder="Se contribuinte" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">E-mail</label>
                            <input name="email" type="email" placeholder="cliente@email.com" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">CEP *</label>
                            <input name="cep" placeholder="77001002" value="77001002" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Logradouro *</label>
                            <input name="logradouro" placeholder="Rua / Avenida / Quadra" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Número *</label>
                            <input name="numero" placeholder="S/N" value="S/N" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Bairro *</label>
                            <input name="bairro" placeholder="CENTRO" value="CENTRO" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Município *</label>
                            <input name="municipio" placeholder="Palmas" value="Palmas" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <div class="col-span-2">
                                <label class="block text-xs font-medium text-slate-600 mb-1">Cód. IBGE *</label>
                                <input name="codigo_municipio_ibge" placeholder="1721000" value="1721000" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-600 mb-1">UF *</label>
                                <input name="uf" placeholder="TO" value="TO" maxlength="2" required class="w-full rounded-lg border border-slate-300 px-3 py-2 uppercase">
                            </div>
                        </div>
                        <div class="md:col-span-4 flex justify-end pt-1">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-medium hover:bg-indigo-700 cursor-pointer">Salvar Cliente</button>
                        </div>
                    </form>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                            <tr>
                                <th class="px-4 py-2.5">CPF/CNPJ</th>
                                <th class="px-4 py-2.5">Nome / Razão</th>
                                <th class="px-4 py-2.5">Município/UF</th>
                                <th class="px-4 py-2.5 text-right">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="clientes-body" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>
            </section>

            <!-- TAB: PRODUTOS -->
            <section id="tab-produtos" class="tab-panel hidden space-y-6">
                <div class="bg-white rounded-xl border border-slate-200 p-5">
                    <h3 class="font-semibold text-sm mb-3">Cadastrar Produto (com regras fiscais e Reforma Tributária IBS/CBS/IS)</h3>
                    <div id="prod-fiscal-status" class="hidden mb-4 p-3 rounded-lg bg-indigo-50 border border-indigo-200 text-xs text-slate-700 space-y-1"></div>
                    <form id="form-produto" class="grid grid-cols-1 md:grid-cols-4 gap-3 text-sm">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Código Interno *</label>
                            <input name="codigo" placeholder="Ex: PROD-005" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Descrição do Produto *</label>
                            <div class="flex gap-1.5">
                                <input name="descricao" id="prod-desc" placeholder="Nome comercial do produto" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                <button type="button" id="btn-auto-desc" class="px-2.5 py-2 rounded-lg bg-indigo-600 text-white text-xs font-medium hover:bg-indigo-700 cursor-pointer shrink-0">Auto-preencher</button>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">NCM (8 dígitos — busca automática) *</label>
                            <input name="ncm" id="prod-ncm" list="ncm-list" placeholder="Ex: 8471 ou teclado" maxlength="8" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            <datalist id="ncm-list"></datalist>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">GTIN / EAN (código de barras)</label>
                            <div class="flex gap-1.5">
                                <input name="ean" id="prod-gtin" placeholder="Ex: 7891000315507" maxlength="14" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                <button type="button" id="btn-buscar-gtin" class="px-2.5 py-2 rounded-lg bg-slate-800 text-white text-xs font-medium hover:bg-slate-700 cursor-pointer shrink-0">Buscar</button>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">CEST (7 dígitos — busca automática)</label>
                            <input name="cest" id="prod-cest" list="cest-list" placeholder="Ex: 2102900 ou 8471" maxlength="7" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            <datalist id="cest-list"></datalist>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">CFOP Interno (TO) *</label>
                            <input name="cfop_padrao" value="5102" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">CFOP Interestadual *</label>
                            <input name="cfop_interestadual" value="6102" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Unidade *</label>
                            <input name="unidade" value="UN" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Valor Unitário (R$) *</label>
                            <input name="valor_unitario" type="number" step="0.01" placeholder="0.00" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">CSOSN (Simples Nacional)</label>
                            <input name="csosn" value="102" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">CST ICMS (Regime Normal)</label>
                            <input name="cst_icms" value="00" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Alíquota ICMS (%)</label>
                            <input name="aliq_icms" type="number" step="0.01" value="18" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Estoque Atual</label>
                            <input name="estoque_atual" type="number" step="0.001" value="10" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>

                        <div class="md:col-span-4 border-t border-slate-200 pt-3 mt-1">
                            <p class="text-xs font-semibold text-indigo-700 mb-2">Novos Impostos — Reforma Tributária (IBS / CBS / IS)</p>
                            <div class="grid grid-cols-2 md:grid-cols-6 gap-3">
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 mb-1">CST IBS/CBS</label>
                                    <input name="cst_ibscbs" value="000" maxlength="3" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 mb-1">cClassTrib</label>
                                    <input name="cclasstrib" value="000001" maxlength="6" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 mb-1">Alíq. IBS UF (%)</label>
                                    <input name="aliq_ibs_uf" type="number" step="0.01" value="0.10" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 mb-1">Alíq. IBS Mun (%)</label>
                                    <input name="aliq_ibs_mun" type="number" step="0.01" value="0.00" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 mb-1">Alíq. CBS (%)</label>
                                    <input name="aliq_cbs" type="number" step="0.01" value="0.90" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 mb-1">Alíq. IS (%)</label>
                                    <input name="aliq_is" type="number" step="0.01" value="0.00" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                </div>
                            </div>
                        </div>

                        <div class="md:col-span-4 flex justify-end pt-1">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-medium hover:bg-indigo-700 cursor-pointer">Salvar Produto</button>
                        </div>
                    </form>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                            <tr>
                                <th class="px-4 py-2.5">Código</th>
                                <th class="px-4 py-2.5">Descrição</th>
                                <th class="px-4 py-2.5">NCM / CFOP</th>
                                <th class="px-4 py-2.5">CSOSN/CST</th>
                                <th class="px-4 py-2.5">IBS / CBS / IS</th>
                                <th class="px-4 py-2.5 text-right">Preço</th>
                                <th class="px-4 py-2.5 text-right">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="produtos-body" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>
            </section>

            <!-- TAB: CONFIG EMITENTE & CERTIFICADO A1 -->
            <section id="tab-config" class="tab-panel hidden space-y-6">
                <div class="bg-white rounded-xl border border-slate-200 p-5">
                    <h3 class="font-semibold text-sm mb-4">Dados do Emitente &amp; Parâmetros SEFAZ-TO</h3>
                    <form id="form-emitente" class="grid grid-cols-1 md:grid-cols-4 gap-3 text-sm">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">CNPJ</label>
                            <div class="flex gap-1.5">
                                <input name="cnpj" id="emit-cnpj" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                <button type="button" id="btn-buscar-cnpj-emit" title="Consultar CNPJ" class="px-2.5 py-2 rounded-lg bg-slate-800 text-white text-xs font-medium hover:bg-slate-700 cursor-pointer shrink-0">Buscar</button>
                            </div>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Razão Social</label>
                            <input name="razao_social" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Inscrição Estadual (TO)</label>
                            <input name="ie" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Nome Fantasia</label>
                            <input name="nome_fantasia" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Regime Tributário (CRT)</label>
                            <select name="crt" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                <option value="1">1 - Simples Nacional</option>
                                <option value="2">2 - Simples Nacional Excesso</option>
                                <option value="3">3 - Regime Normal</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">CEP</label>
                            <input name="cep" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Logradouro</label>
                            <input name="logradouro" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Número</label>
                            <input name="numero" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Bairro</label>
                            <input name="bairro" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Município</label>
                            <input name="municipio" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Código IBGE</label>
                            <input name="codigo_municipio_ibge" placeholder="Ex: 1721000" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">UF</label>
                            <input name="uf" maxlength="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 uppercase">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Ambiente SEFAZ-TO</label>
                            <select name="ambiente" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                <option value="2">2 - Homologação (Testes)</option>
                                <option value="1">1 - Produção (Validade Fiscal)</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Modo de Comunicação</label>
                            <select name="modo_simulacao" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                                <option value="1">Simulador Local (sem certificado A1)</option>
                                <option value="0">Comunicação Real SEFAZ-TO / SVRS (exige A1 .pfx)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Série NF-e (Mod 55)</label>
                            <input name="serie_nfe" type="number" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Série NFC-e (Mod 65)</label>
                            <input name="serie_nfce" type="number" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">ID CSC (NFC-e)</label>
                            <input name="id_csc" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-medium text-slate-600 mb-1">CSC / Token NFC-e SEFAZ-TO</label>
                            <input name="csc" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div class="md:col-span-4 flex justify-end gap-2 pt-1">
                            <button type="button" onclick="this.form.reset()" class="px-4 py-2 rounded-lg bg-slate-200 text-slate-700 font-medium hover:bg-slate-300 cursor-pointer">Limpar Campos</button>
                            <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-medium hover:bg-indigo-700 cursor-pointer">Salvar Configurações</button>
                        </div>
                    </form>
                </div>

                <div class="bg-white rounded-xl border border-slate-200 p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <h3 class="font-semibold text-sm">Certificado Digital A1 (.pfx / .p12)</h3>
                        <button id="btn-remove-cert" type="button" class="hidden px-3 py-1 rounded-lg bg-red-50 text-red-700 border border-red-200 text-xs font-semibold hover:bg-red-100 cursor-pointer">Remover Certificado</button>
                    </div>
                    <p id="cert-status-info" class="text-xs text-slate-600 mb-3">Nenhum certificado enviado.</p>
                    <form id="form-cert" class="flex flex-wrap items-center gap-3 text-sm">
                        <input type="file" name="pfx" accept=".pfx,.p12" required class="text-xs">
                        <input type="password" name="senha" placeholder="Senha do Certificado A1" required class="rounded-lg border border-slate-300 px-3 py-1.5">
                        <button type="submit" class="px-4 py-1.5 rounded-lg bg-slate-900 text-white font-medium hover:bg-slate-700 cursor-pointer">Validar e Enviar A1</button>
                    </form>
                </div>
            </section>

            <!-- TAB: LOGS SEFAZ -->
            <section id="tab-logs" class="tab-panel hidden">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-200 font-semibold text-sm">Logs de Comunicação SEFAZ-TO (SVRS)</div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-slate-50 text-slate-500 uppercase">
                                <tr>
                                    <th class="px-4 py-2.5">Data</th>
                                    <th class="px-4 py-2.5">Serviço</th>
                                    <th class="px-4 py-2.5">Amb</th>
                                    <th class="px-4 py-2.5">cStat</th>
                                    <th class="px-4 py-2.5">Retorno</th>
                                    <th class="px-4 py-2.5">Tempo</th>
                                    <th class="px-4 py-2.5">Endpoint</th>
                                </tr>
                            </thead>
                            <tbody id="logs-body" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <script src="public/js/app.js?v=<?= (int) @filemtime(__DIR__ . '/../public/js/app.js') ?>"></script>
</body>
</html>
