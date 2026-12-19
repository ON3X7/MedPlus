// ==========================================
//   MÓDULO DE METAS
// ==========================================
let metasState = {
    saldo: 0,
    metas: []
};

function formatarMoedaBR(valor) {
    const num = parseFloat(valor) || 0;
    return num.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

function corSuaveMeta(hex) {
    if (!hex) return 'rgba(13, 169, 154, 0.12)';
    const limpo = hex.replace('#', '');
    const r = parseInt(limpo.substring(0, 2), 16);
    const g = parseInt(limpo.substring(2, 4), 16);
    const b = parseInt(limpo.substring(4, 6), 16);
    return `rgba(${r}, ${g}, ${b}, 0.12)`;
}

async function carregarMetas() {
    let api = new CustomFetch();
    api.add("acao", "carregarMetas");

    try {
        const res = await api.send("medplus.php");
        const json = JSON.parse(res);
        if (json.status) {
            metasState.saldo = parseFloat(json.saldo) || 0;
            metasState.metas = json.dados || [];
            renderizarMetas();
        }
    } catch (e) {
        console.error("Erro ao carregar metas:", e);
    }
}

function renderizarMetas() {
    const elSaldo = document.getElementById('meta-saldo-valor');
    const container = document.getElementById('lista-metas');
    if (!container) return;

    if (elSaldo) {
        elSaldo.textContent = formatarMoedaBR(metasState.saldo);
    }

    if (metasState.metas.length === 0) {
        container.innerHTML = `
            <div class="meta-empty">
                <i class="fa-solid fa-bullseye" style="font-size: 3rem; margin-bottom: 12px; color: #d5e0e5;"></i>
                <p style="margin-bottom: 15px;">Você ainda não cadastrou nenhuma meta financeira.</p>
                <button class="btn-primary with-ripple" onclick="abrirModalMeta()">
                    <i class="fa-solid fa-plus"></i> Criar minha primeira meta
                </button>
            </div>
        `;
        return;
    }

    container.innerHTML = metasState.metas.map((meta, indice) => {
        const valorMeta = parseFloat(meta.valor) || 0;
        const realizada = meta.concluido !== null && meta.concluido !== "" && meta.concluido !== undefined;
        const saldoVisivel = realizada ? valorMeta : Math.max(0, metasState.saldo);
        const percentual = valorMeta > 0 ? Math.min(100, Math.round((saldoVisivel / valorMeta) * 100)) : 0;
        const podeConcluir = !realizada && metasState.saldo >= valorMeta && valorMeta > 0;
        const cor = meta.cor || "#0da99a";
		const icone = meta.icone || "fa-solid fa-bullseye";

        return `
            <article class="meta-card ${realizada ? 'realizada' : ''}" style="--meta-color:${cor}; --meta-soft:${corSuaveMeta(cor)}; animation-delay: ${indice * 45}ms">
                <div>
                    <div class="meta-card-header">
                        <span class="meta-card-icon">
							<i class="${icone}"></i>
						</span>
                        <div class="meta-card-actions">
                            ${!realizada ? `
                                <button type="button" title="Editar meta" onclick="abrirModalMeta(${meta.id})">
                                    <i class="fa-regular fa-pen-to-square"></i>
                                </button>
								<button type="button" class="btn-del" title="Excluir meta" onclick="excluirMeta(${meta.id})">
									<i class="fa-regular fa-trash-can"></i>
								</button>
                            ` : ''}
                        </div>
                    </div>

                    <span class="meta-card-tag">${realizada ? 'META REALIZADA' : 'META FINANCEIRA'}</span>
                    <h3 class="meta-card-title">${meta.nome}</h3>
                </div>

                <div>
                    <div class="meta-valores">
                        <strong>${formatarMoedaBR(saldoVisivel)}</strong>
                        <small>de ${formatarMoedaBR(valorMeta)}</small>
                    </div>

                    <div class="meta-progress-track">
                        <div class="meta-progress-fill" style="width: ${percentual}%;"></div>
                    </div>

                    <div class="meta-card-footer">
                        <span class="meta-percent">${realizada ? '100% concluída' : `${percentual}% alcançado`}</span>
                        ${realizada ? `
                            <span class="badge-realizada"><i class="fa-solid fa-circle-check"></i> Realizada</span>
                        ` : (podeConcluir ? `
                            <button type="button" class="btn-concluir-meta with-ripple" onclick="concluirMeta(${meta.id})">
                                <i class="fa-solid fa-check"></i> Concluir
                            </button>
                        ` : '')}
                    </div>
                </div>
            </article>
        `;
    }).join("");
}

function abrirModalMeta(id = null) {
    const inputId = document.getElementById('meta-id');
    const inputNome = document.getElementById('meta-nome');
    const inputValor = document.getElementById('meta-valor');
    const inputCor = document.getElementById('meta-cor');
    const titulo = document.getElementById('modal-meta-titulo');
    const btnTexto = document.getElementById('btn-salvar-meta-texto');
	const inputIcone = document.getElementById('meta-icone');
   
   if (id) {
        const meta = metasState.metas.find(m => m.id == id);
        if (!meta) return;

        inputId.value = meta.id;
        inputNome.value = meta.nome;
        inputCor.value = meta.cor || "#0da99a";

        let valFormatado = parseFloat(meta.valor).toFixed(2).replace(".", ",");
        valFormatado = valFormatado.replace(/(\d)(?=(\d{3})+(?!\d))/g, "$1.");
        inputValor.value = valFormatado;

        titulo.innerHTML = '<i class="fa-solid fa-bullseye"></i> Editar meta';
        btnTexto.textContent = 'Salvar alterações';
		inputIcone.value = meta.icone || 'fa-solid fa-bullseye';
    } else {
        inputId.value = '';
        inputNome.value = '';
        inputValor.value = '';
        inputCor.value = '#0da99a';

        titulo.innerHTML = '<i class="fa-solid fa-bullseye"></i> Nova meta';
        btnTexto.textContent = 'Criar meta';
		inputIcone.selectedIndex = 0;
    }

    abrirModal('modal-metas');
}

async function salvarMeta() {
    const id_meta = document.getElementById('meta-id').value;
    const nome = document.getElementById('meta-nome').value.trim();
    const valorSujo = document.getElementById('meta-valor').value;
    const valorLimpo = valorSujo ? valorSujo.replace(/\./g, '').replace(',', '.') : "0";
    const cor = document.getElementById('meta-cor').value;
	const icone = document.getElementById('meta-icone').value;

    if (!nome) {
        showNotification('error', 'Informe o nome da meta.');
        return;
    }
    if (parseFloat(valorLimpo) <= 0) {
        showNotification('error', 'Informe um valor maior que zero.');
        return;
    }

    let api = new CustomFetch();
    api.add("acao", "salvarMeta");
    api.add("id_meta", id_meta);
    api.add("nome", nome);
    api.add("valor", valorLimpo);
    api.add("cor", cor);
	api.add("icone", icone);

    try {
        const res = await api.send("medplus.php");
        const json = JSON.parse(res);
        if (json.status) {
            showNotification('success', id_meta ? 'Meta atualizada!' : 'Meta criada com sucesso!');
            fecharModal('modal-metas');
            carregarMetas();
        } else {
            showNotification('error', 'Erro ao salvar a meta.');
        }
    } catch (e) {
        showNotification('error', 'Erro de conexão com o servidor.');
    }
}

async function concluirMeta(id) {
    const meta = metasState.metas.find(m => m.id == id);
    if (!meta) return;

    if (!confirm(`Deseja concluir a meta "${meta.nome}"?\n\nSerá registrada uma saída de ${formatarMoedaBR(meta.valor)} no seu financeiro.`)) {
        return;
    }

    let api = new CustomFetch();
    api.add("acao", "concluirMeta");
    api.add("id_meta", id);

    try {
        const res = await api.send("medplus.php");
        const json = JSON.parse(res);
        if (json.status) {
            showNotification('success', 'Parabéns! Meta concluída e registrada no financeiro.');
            carregarMetas();
			if (typeof carregarFinanceiro === 'function') carregarFinanceiro();
        } else {
            showNotification('error', json.mensagem || 'Não foi possível concluir a meta.');
        }
    } catch (e) {
        showNotification('error', 'Erro de conexão com o servidor.');
    }
}

async function excluirMeta(id) {
    if (!confirm("Tem certeza que deseja excluir esta meta?")) return;

    let api = new CustomFetch();
    api.add("acao", "excluirMeta");
    api.add("id_meta", id);

    try {
        const res = await api.send("medplus.php");
        const json = JSON.parse(res);
        if (json.status) {
            showNotification('success', 'Meta excluída.');
            carregarMetas();
        } else {
            showNotification('error', 'Erro ao excluir a meta.');
        }
    } catch (e) {
        showNotification('error', 'Erro de conexão com o servidor.');
    }
}

// Máscara de moeda no input do modal (mesmo padrão da agenda)
document.addEventListener("DOMContentLoaded", () => {
    const inputValor = document.getElementById('meta-valor');
    if (inputValor) {
        inputValor.addEventListener('input', function(e) {
            let valor = e.target.value.replace(/\D/g, "");
            if (valor === "") {
                e.target.value = "";
                return;
            }
            valor = (parseInt(valor, 10) / 100).toFixed(2).replace(".", ",");
            valor = valor.replace(/(\d)(?=(\d{3})+(?!\d))/g, "$1.");
            e.target.value = valor;
        });
    }

    carregarMetas();
});