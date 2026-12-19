// ==========================================
//   MÓDULO FINANCEIRO
// ==========================================
let finState = {
    tipos: [],
    movimentos: [],
    type: 'all',
    query: '',
    category: '',
    period: 'all',
    sort: 'date_desc'
};

function finFormatarMoeda(valor) {
    const num = parseFloat(valor) || 0;
    return num.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

function finFormatarDataCurta(dataStr) {
    if (!dataStr) return '--';
    const d = new Date(dataStr.replace(' ', 'T'));
    if (isNaN(d.getTime())) return dataStr;
    return d.toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

function finDataLocalInput(dateObj = new Date()) {
    const pad = (n) => String(n).padStart(2, '0');
    return `${dateObj.getFullYear()}-${pad(dateObj.getMonth() + 1)}-${pad(dateObj.getDate())}T${pad(dateObj.getHours())}:${pad(dateObj.getMinutes())}`;
}

async function carregarFinanceiro() {
    let api = new CustomFetch();
    api.add("acao", "carregarFinanceiro");

    try {
        const res = await api.send("medplus.php");
        const json = JSON.parse(res);
        if (json.status) {
            finState.tipos = json.tipos || [];
            finState.movimentos = json.dados || [];
            popularSelectsFinanceiro();
            renderizarResumoFinanceiro();
            renderizarListaFinanceiro();
        }
    } catch (e) {
        console.error("Erro ao carregar financeiro:", e);
    }
}

function popularSelectsFinanceiro() {
    const selectFiltro = document.getElementById('fin-filter-category');
    const selectModal = document.getElementById('fin-tipo');
    if (!selectFiltro || !selectModal) return;

    const categoriaAtual = selectFiltro.value;
    selectFiltro.innerHTML = '<option value="">Todas as categorias</option>';
    selectModal.innerHTML = '';

    finState.tipos.forEach(t => {
        const ehEntrada = String(t.entrada_saida).toUpperCase().startsWith('E');
        const tag = ehEntrada ? '(Entrada)' : '(Saída)';

        selectFiltro.add(new Option(t.nome, t.id));
        selectModal.add(new Option(`${t.nome} ${tag}`, t.id));
    });

    selectFiltro.value = categoriaAtual;
}

function renderizarResumoFinanceiro() {
    const agora = new Date();
    const mesAtual = agora.getMonth();
    const anoAtual = agora.getFullYear();

    let saldo = 0;
    let entradasMes = 0;
    let saidasMes = 0;

    finState.movimentos.forEach(m => {
        const valor = parseFloat(m.valor) || 0;
        const ehEntrada = m.tipo === 'E';
        const d = new Date(m.data_registro.replace(' ', 'T'));
        const mesmoMes = !isNaN(d.getTime()) && d.getMonth() === mesAtual && d.getFullYear() === anoAtual;

        if (ehEntrada) {
            saldo += valor;
            if (mesmoMes) entradasMes += valor;
        } else {
            saldo -= valor;
            if (mesmoMes) saidasMes += valor;
        }
    });

    document.getElementById('fin-balance').textContent = finFormatarMoeda(saldo);
    document.getElementById('fin-income').textContent = finFormatarMoeda(entradasMes);
    document.getElementById('fin-expenses').textContent = finFormatarMoeda(saidasMes);

    const labelMes = agora.toLocaleDateString('pt-BR', { month: 'long', year: 'numeric' });
    document.querySelectorAll('.fin-month-label').forEach(el => {
        el.textContent = labelMes;
    });
}

function obterMovimentosFiltrados() {
    const agora = new Date();
    const limite30d = new Date();
    limite30d.setDate(agora.getDate() - 30);

    const q = finState.query.trim().toLowerCase();

    let lista = finState.movimentos.filter(m => {
        if (finState.type !== 'all' && m.tipo !== finState.type) return false;
        if (finState.category && String(m.id_timofi) !== String(finState.category)) return false;

        if (q) {
            const texto = `${m.descricao || ''} ${m.categoria} ${m.valor}`.toLowerCase();
            if (!texto.includes(q)) return false;
        }

        if (finState.period !== 'all') {
            const d = new Date(m.data_registro.replace(' ', 'T'));
            if (isNaN(d.getTime())) return false;
            if (finState.period === 'month' && (d.getMonth() !== agora.getMonth() || d.getFullYear() !== agora.getFullYear())) return false;
            if (finState.period === '30d' && d < limite30d) return false;
        }

        return true;
    });

    lista.sort((a, b) => {
        if (finState.sort === 'date_asc') return new Date(a.data_registro) - new Date(b.data_registro);
        if (finState.sort === 'val_desc') return parseFloat(b.valor) - parseFloat(a.valor);
        if (finState.sort === 'val_asc') return parseFloat(a.valor) - parseFloat(b.valor);
        return new Date(b.data_registro) - new Date(a.data_registro);
    });

    return lista;
}

function renderizarListaFinanceiro() {
    const ul = document.getElementById('fin-movement-list');
    const countEl = document.getElementById('fin-movement-count');
    const noResults = document.getElementById('fin-no-results');
    const clearBtn = document.getElementById('fin-clear-filters');
    if (!ul) return;

    document.querySelectorAll('#fin-types button').forEach(btn => {
        btn.setAttribute('aria-pressed', String(btn.dataset.type === finState.type));
    });

    const temFiltro = finState.type !== 'all' || finState.query !== '' || finState.category !== '' || finState.period !== 'all' || finState.sort !== 'date_desc';
    if (clearBtn) clearBtn.hidden = !temFiltro;

    const filtrados = obterMovimentosFiltrados();
    countEl.textContent = `${filtrados.length} ${filtrados.length === 1 ? 'movimentação' : 'movimentações'}`;
    noResults.hidden = filtrados.length > 0;

    ul.innerHTML = filtrados.map((m, index) => {
        const ehEntrada = m.tipo === 'E';
        const sinal = ehEntrada ? '+' : '-';
        const icone = ehEntrada ? 'fa-arrow-down' : 'fa-arrow-up';
        const titulo = (m.descricao && m.descricao.trim() !== '') ? m.descricao : m.categoria;
        const delay = Math.min(index * 35, 350);

        return `
            <li class="movement-grid" style="animation-delay: ${delay}ms;">
                <div class="movement-name">
                    <span class="fin-icon ${ehEntrada ? 'income' : 'expense'}">
                        <i class="fa-solid ${icone}" aria-hidden="true"></i>
                    </span>
                    <div class="movement-text">
                        <b>${titulo}</b>
                        <small>${m.categoria}</small>
                    </div>
                </div>
                <span class="movement-badge ${ehEntrada ? 'income' : ''}">${ehEntrada ? 'Entrada' : 'Saída'}</span>
                <time datetime="${m.data_registro}">${finFormatarDataCurta(m.data_registro)}</time>
                <strong class="${ehEntrada ? 'income' : ''}">${sinal} ${finFormatarMoeda(m.valor)}</strong>
                <div class="movement-row-actions">
                    <button type="button" class="with-ripple" title="Editar" onclick="abrirModalFinanceiro(${m.id})">
                        <i class="fa-regular fa-pen-to-square"></i>
                    </button>
                    <button type="button" class="btn-del with-ripple" title="Excluir" onclick="excluirMovimento(${m.id})">
                        <i class="fa-regular fa-trash-can"></i>
                    </button>
                </div>
            </li>
        `;
    }).join('');
}

function abrirModalFinanceiro(id = null) {
    const inputId = document.getElementById('fin-id');
    const selectTipo = document.getElementById('fin-tipo');
    const inputValor = document.getElementById('fin-valor');
    const inputData = document.getElementById('fin-data');
	const inputDescricao = document.getElementById('fin-descricao');
    const titulo = document.getElementById('modal-fin-titulo');

    if (id) {
        const mov = finState.movimentos.find(m => m.id == id);
        if (!mov) return;

        inputId.value = mov.id;
        selectTipo.value = mov.id_timofi;

        let valFormatado = parseFloat(mov.valor).toFixed(2).replace('.', ',');
        valFormatado = valFormatado.replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1.');
        inputValor.value = valFormatado;

        inputData.value = mov.data_registro.replace(' ', 'T').substring(0, 16);
		inputDescricao.value = mov.descricao || '';
        titulo.innerHTML = '<i class="fa-solid fa-pen"></i> Editar movimentação';
    } else {
        inputId.value = '';
        if (selectTipo.options.length > 0) selectTipo.selectedIndex = 0;
        inputValor.value = '';
        inputData.value = finDataLocalInput();
		inputDescricao.value = '';
        titulo.innerHTML = '<i class="fa-solid fa-wallet"></i> Nova movimentação';
    }

    abrirModal('modal-financeiro');
}

async function salvarMovimento() {
    const id_movimento = document.getElementById('fin-id').value;
    const id_timofi = document.getElementById('fin-tipo').value;
    const valorSujo = document.getElementById('fin-valor').value;
    const valorLimpo = valorSujo ? valorSujo.replace(/\./g, '').replace(',', '.') : '0';
    const data_registro = document.getElementById('fin-data').value;
	const descricao = document.getElementById('fin-descricao').value.trim();

	if (!descricao) {
        showNotification('error', 'Informe uma descrição para a movimentação.');
        return;
    }

    if (!id_timofi) {
        showNotification('error', 'Selecione uma categoria.');
        return;
    }
    if (parseFloat(valorLimpo) <= 0) {
        showNotification('error', 'Informe um valor maior que zero.');
        return;
    }

    let api = new CustomFetch();
    api.add("acao", "salvarMovimento");
    api.add("id_movimento", id_movimento);
    api.add("id_timofi", id_timofi);
    api.add("valor", valorLimpo);
    api.add("data_registro", data_registro);
	api.add("descricao", descricao);

    try {
        const res = await api.send("medplus.php");
        const json = JSON.parse(res);
        if (json.status) {
            showNotification('success', id_movimento ? 'Movimentação atualizada!' : 'Movimentação registrada!');
            fecharModal('modal-financeiro');
            carregarFinanceiro();
            if (typeof carregarMetas === 'function') carregarMetas();
        } else {
            showNotification('error', 'Erro ao salvar movimentação.');
        }
    } catch (e) {
        showNotification('error', 'Erro de conexão com o servidor.');
    }
}

async function excluirMovimento(id) {
    if (!confirm("Deseja realmente excluir esta movimentação?")) return;

    let api = new CustomFetch();
    api.add("acao", "excluirMovimento");
    api.add("id_movimento", id);

    try {
        const res = await api.send("medplus.php");
        const json = JSON.parse(res);
        if (json.status) {
            showNotification('success', 'Movimentação excluída.');
            carregarFinanceiro();
            if (typeof carregarMetas === 'function') carregarMetas();
        } else {
            showNotification('error', 'Erro ao excluir movimentação.');
        }
    } catch (e) {
        showNotification('error', 'Erro de conexão com o servidor.');
    }
}

document.addEventListener("DOMContentLoaded", () => {
    // Máscara de moeda no modal
    const inputValor = document.getElementById('fin-valor');
    if (inputValor) {
        inputValor.addEventListener('input', (e) => {
            let v = e.target.value.replace(/\D/g, '');
            if (v === '') { e.target.value = ''; return; }
            v = (parseInt(v, 10) / 100).toFixed(2).replace('.', ',');
            v = v.replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1.');
            e.target.value = v;
        });
    }

    // Filtros de tipo (Todas / Entradas / Saídas)
    document.querySelectorAll('#fin-types button').forEach(btn => {
        btn.addEventListener('click', () => {
            finState.type = btn.dataset.type;
            renderizarListaFinanceiro();
        });
    });

    // Filtros de busca, categoria, período e ordenação
    const bind = (id, key) => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('input', () => { finState[key] = el.value; renderizarListaFinanceiro(); });
    };
    bind('fin-filter-query', 'query');
    bind('fin-filter-category', 'category');
    bind('fin-filter-period', 'period');
    bind('fin-filter-sort', 'sort');

    const clearBtn = document.getElementById('fin-clear-filters');
    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            finState.type = 'all';
            finState.query = '';
            finState.category = '';
            finState.period = 'all';
            finState.sort = 'date_desc';
            document.getElementById('fin-filter-query').value = '';
            document.getElementById('fin-filter-category').value = '';
            document.getElementById('fin-filter-period').value = 'all';
            document.getElementById('fin-filter-sort').value = 'date_desc';
            renderizarListaFinanceiro();
        });
    }

    carregarFinanceiro();
});

// ==========================================
//   GRÁFICOS E DETECÇÃO DE PADRÕES
// ==========================================
function abrirGraficosFinanceiro() {
    document.getElementById('fin-main-view').style.display = 'none';
    document.getElementById('fin-charts-view').style.display = 'block';
    renderizarGraficosFinanceiro();
}

function voltarFinanceiroPrincipal() {
    document.getElementById('fin-charts-view').style.display = 'none';
    document.getElementById('fin-main-view').style.display = 'block';
}

function renderizarGraficosFinanceiro() {
    const periodo = document.getElementById('fin-chart-period')?.value || 'all';
    const agora = new Date();
    const limite90d = new Date();
    limite90d.setDate(agora.getDate() - 90);

    const filtrados = finState.movimentos.filter(m => {
        if (periodo === 'all') return true;
        const d = new Date(m.data_registro.replace(' ', 'T'));
        if (isNaN(d.getTime())) return false;
        if (periodo === 'month') return d.getMonth() === agora.getMonth() && d.getFullYear() === agora.getFullYear();
        if (periodo === '90d') return d >= limite90d;
        return true;
    });

    renderizarGraficoMensal();
    renderizarGraficoCategorias(filtrados);
    renderizarPadroesGastos(finState.movimentos); // Padrões analisam todo o histórico para achar recorrências
}

function renderizarGraficoMensal() {
    const container = document.getElementById('fin-monthly-chart');
    if (!container) return;

    const agora = new Date();
    const meses = [];

    for (let i = 5; i >= 0; i--) {
        const d = new Date(agora.getFullYear(), agora.getMonth() - i, 1);
        meses.push({
            ano: d.getFullYear(),
            mes: d.getMonth(),
            label: d.toLocaleDateString('pt-BR', { month: 'short' }).replace('.', ''),
            entradas: 0,
            saidas: 0
        });
    }

    finState.movimentos.forEach(m => {
        const d = new Date(m.data_registro.replace(' ', 'T'));
        if (isNaN(d.getTime())) return;
        const slot = meses.find(x => x.ano === d.getFullYear() && x.mes === d.getMonth());
        if (!slot) return;

        const val = parseFloat(m.valor) || 0;
        if (m.tipo === 'E') slot.entradas += val;
        else slot.saidas += val;
    });

    const maxVal = Math.max(1, ...meses.flatMap(m => [m.entradas, m.saidas]));

    container.innerHTML = meses.map(m => {
        const hIn = Math.round((m.entradas / maxVal) * 100);
        const hOut = Math.round((m.saidas / maxVal) * 100);
        return `
            <div class="fin-bar-col">
                <div class="fin-bar-pair">
                    <div class="fin-bar income" style="height: ${hIn}%;" title="Entradas (${m.label}): ${finFormatarMoeda(m.entradas)}"></div>
                    <div class="fin-bar expense" style="height: ${hOut}%;" title="Saídas (${m.label}): ${finFormatarMoeda(m.saidas)}"></div>
                </div>
                <span class="fin-bar-label">${m.label}</span>
            </div>
        `;
    }).join('');
}

function renderizarGraficoCategorias(movimentos) {
    const container = document.getElementById('fin-category-chart');
    if (!container) return;

    const saidas = movimentos.filter(m => m.tipo === 'S');
    if (saidas.length === 0) {
        container.innerHTML = '<div class="fin-empty-chart">Nenhuma saída registrada neste período.</div>';
        return;
    }

    const mapa = {};
    let totalSaidas = 0;

    saidas.forEach(m => {
        const cat = m.categoria || 'Outros';
        const val = parseFloat(m.valor) || 0;
        mapa[cat] = (mapa[cat] || 0) + val;
        totalSaidas += val;
    });

    const ordenado = Object.entries(mapa).sort((a, b) => b[1] - a[1]);

    container.innerHTML = ordenado.map(([cat, val]) => {
        const pct = totalSaidas > 0 ? Math.round((val / totalSaidas) * 100) : 0;
        return `
            <div class="fin-cat-item">
                <div class="fin-cat-top">
                    <b>${cat}</b>
                    <span>${finFormatarMoeda(val)} (${pct}%)</span>
                </div>
                <div class="fin-cat-track">
                    <div class="fin-cat-fill" style="width: ${pct}%;"></div>
                </div>
            </div>
        `;
    }).join('');
}

function renderizarPadroesGastos(movimentos) {
    const container = document.getElementById('fin-patterns-list');
    const countEl = document.getElementById('fin-patterns-count');
    if (!container) return;

    const saidas = movimentos.filter(m => m.tipo === 'S');
    const grupos = {};

    saidas.forEach(m => {
        const nomeBase = (m.descricao && m.descricao.trim() !== '') ? m.descricao.trim() : m.categoria;
        const chave = nomeBase.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        const d = new Date(m.data_registro.replace(' ', 'T'));
        const mesAno = !isNaN(d.getTime()) ? `${d.getFullYear()}-${d.getMonth()}` : 'sem-data';

        if (!grupos[chave]) {
            grupos[chave] = {
                nome: nomeBase,
                categoria: m.categoria,
                ocorrencias: 0,
                total: 0,
                meses: new Set()
            };
        }

        grupos[chave].ocorrencias += 1;
        grupos[chave].total += parseFloat(m.valor) || 0;
        grupos[chave].meses.add(mesAno);
    });

    // Considera padrão/recorrente tudo que apareceu 2 ou mais vezes
    const padroes = Object.values(grupos)
        .filter(g => g.ocorrencias >= 2)
        .sort((a, b) => b.total - a.total);

    if (countEl) {
        countEl.textContent = `${padroes.length} ${padroes.length === 1 ? 'padrão detectado' : 'padrões detectados'}`;
    }

    if (padroes.length === 0) {
        container.innerHTML = `
            <div class="fin-empty-chart">
                <i class="fa-solid fa-magnifying-glass-chart" style="font-size: 1.8rem; color: #b0bec5; margin-bottom: 8px; display: block;"></i>
                Ainda não há gastos repetidos suficientes para identificar padrões.<br>
                Conforme você registrar lançamentos com a mesma descrição, eles aparecerão aqui automaticamente.
            </div>
        `;
        return;
    }

    container.innerHTML = padroes.map(p => {
        const media = p.total / p.ocorrencias;
        const qtdMeses = p.meses.size;
        const badgeTexto = qtdMeses >= 2 ? `${qtdMeses} meses seguidos/distintos` : `${p.ocorrencias}x no período`;

        return `
            <article class="fin-pattern-card">
                <div class="fin-pattern-top">
                    <small style="color: #08796f; font-weight: 700; font-size: 10px; text-transform: uppercase;">${p.categoria}</small>
                    <span class="fin-pattern-badge"><i class="fa-solid fa-repeat"></i> ${badgeTexto}</span>
                </div>
                <h3>${p.nome}</h3>
                <div class="fin-pattern-meta">
                    <span>Média: <b>${finFormatarMoeda(media)}</b></span>
                    <span>Total: <strong>${finFormatarMoeda(p.total)}</strong></span>
                </div>
            </article>
        `;
    }).join('');
}

// ==========================================
//   IMPORTAÇÃO DE EXTRATO BANCÁRIO
// ==========================================
function abrirModalExtrato() {
    const selEntrada = document.getElementById('fin-extrato-cat-entrada');
    const selSaida = document.getElementById('fin-extrato-cat-saida');
    const inputArq = document.getElementById('fin-extrato-arquivo');

    if (inputArq) inputArq.value = '';
    if (selEntrada && selSaida) {
        selEntrada.innerHTML = '';
        selSaida.innerHTML = '';

        finState.tipos.forEach(t => {
            const ehEntrada = String(t.entrada_saida).toUpperCase().startsWith('E');
            if (ehEntrada) selEntrada.add(new Option(t.nome, t.id));
            else selSaida.add(new Option(t.nome, t.id));
        });
    }

    abrirModal('modal-importar-extrato');
}

async function enviarExtrato() {
    const inputArq = document.getElementById('fin-extrato-arquivo');
    const btn = document.getElementById('btn-enviar-extrato');
    const arquivo = inputArq?.files[0];

    if (!arquivo) {
        showNotification('error', 'Selecione um arquivo de extrato (.ofx, .xml ou .csv).');
        return;
    }

    let api = new CustomFetch();
    api.add('acao', 'importarExtrato');
    api.add('extrato', arquivo);
    api.add('id_timofi_entrada', document.getElementById('fin-extrato-cat-entrada').value);
    api.add('id_timofi_saida', document.getElementById('fin-extrato-cat-saida').value);

    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Importando...';

    try {
        const res = await api.send('medplus.php');
        const json = JSON.parse(res);

        if (json.status) {
            const msg = `${json.banco}: ${json.inseridos} importado(s)` + (json.duplicados > 0 ? ` (${json.duplicados} duplicado(s) ignorado(s))` : '.');
            showNotification('success', msg);
            fecharModal('modal-importar-extrato');
            carregarFinanceiro();
            if (typeof carregarMetas === 'function') carregarMetas();
        } else {
            showNotification('error', json.mensagem || 'Não foi possível importar o extrato.');
        }
    } catch (e) {
        showNotification('error', 'Erro de conexão ao enviar o extrato.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-upload"></i> Importar';
    }
}