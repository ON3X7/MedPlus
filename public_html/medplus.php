<?php
	header('Cross-Origin-Opener-Policy: same-origin-allow-popups');
	// Copyright (c) 2026 Walleson Oliveira. Todos os direitos reservados.
	
	//autoload do Composer
	require_once __DIR__ . '\..\vendor\autoload.php';
	
	include "../config/config.php"; //caminhos
	include $GLOBALS['caminho']['bibliotecas'].'lib1.php'; // biblioteca principal v1
	include $GLOBALS['caminho']['dao'].'usuarioDao.php'; // dao dos usuarios
	include $GLOBALS['caminho']['dao'].'agendaDao.php'; // dao da agenda
	include $GLOBALS['caminho']['dao'].'habitosDao.php'; // dao de habitos
	include $GLOBALS['caminho']['dao'].'financeiroDao.php'; // dao do financeiro
	include $GLOBALS['caminho']['dao'].'metasDao.php'; // dao de metas
	include $GLOBALS['caminho']['dao'].'imcDao.php'; // dao do imc
	
	Session::start();

	class Tela extends ObjetoConstrutor {
		function parametros() {			
			$this->campos = array(	'acao' => ''
			,						'lembrar' => 'não'
			);
			
			$this->nome = "login.html";
			$this->caminho = $GLOBALS['caminho']['templates'];
			$this->obterCampos();
			$this->acao = $this->campos['acao'];
			
			if ($this->acao === '') {
				$this->acao = 'estabelecerConexao';
			}
			
			$this->executar($this->acao);
		}
		
		// o objetivo principal dessa funcao e saber o que fazer com o usuario ao acessar o sistema
		// ha diversos casos, como primeiro login, login persistente, login invalido etc
		function estabelecerConexao() {
			
			if (Session::checar()) { // sessao persistente ou temporaria setada
			
				if (Session::validar()) { // validar sessao(oes)
					$this->TelaMenu();
				 
				} else { // sessao expirada, exibir aviso e pedir para relogar
					$alerta = new ObjetoAlerta();
					$alerta->configurarAlerta(
						'error', 
						'Sessão Expirada', 
						'Sua acesso está expirado. Por favor, efetue o login novamente para continuar.', 
						'/medplus.php', 
						'Tudo bem'
					);
					$alerta->imprimir();
					exit;
				}
				
			} else { // nenhuma sessao setada, fazer login
				$this->TelaLogin();
				
			}
		}
		
		// apenas imprime tela
		function TelaLogin() {
			$oCorpo = new ObjetoHtml($this->caminho, 'login.html');
			$oCorpo->imprimir();
		}
		
		// checa credenciais para um login seguro
		function validarLogin() {
			$oUsua = new usuarioDAO();
			$retorno = $oUsua->checarConta($this->campos);
			
			if (count($retorno) !== 0) {
				Session::contruirSessao($this->campos);
				$this->TelaMenu();
				
			} else {
				$alerta = new ObjetoAlerta();
				$alerta->configurarAlerta(
					'error', 
					'Conta não encontrada', 
					'Não foi possível encontrar uma conta com essas credenciais. Por favor, tente novamente.', 
					'/medplus.php', 
					'Tudo bem'
				);
				$alerta->imprimir();
				exit;
			}
		}
		
		// registrar usuario
		function criarConta() {
			$oUsua = new usuarioDAO();
			$retorno = $oUsua->checarEmail($this->campos);
			
			if (count($retorno) === 0) {
				$oUsua->novoUsuario($this->campos);
				
			} else {
				$alerta = new ObjetoAlerta();
				$alerta->configurarAlerta(
					'error', 
					'Conta já criada', 
					'Encontramos uma conta já criada com o e-mail utilizado. Por favor, tente efetuar o login.', 
					'/medplus.php', 
					'Tudo bem'
				);
				$alerta->imprimir();
				exit;
			}
			
			$this->campos['lembrar'] = false; // desativa o lembre-me para o primeiro acesso
			Session::contruirSessao($this->campos);
			$this->TelaMenu();
		}
		
		// menu principal da aplicacao, basicamente apenas controi ele e salva ultimo acesso
		function TelaMenu() {
			$oCorpo = new ObjetoHtml($this->caminho, 'menu.html');
			
			// 1. Dados Básicos da Sessão
			$nome = $_SESSION['user']['nome'] ?? 'Convidado';
			$email = $_SESSION['user']['email'] ?? 'Usuário convidado';
			$imagem = $_SESSION['user']['imagem'] ?? '';
			
			// Dados Adicionais para as telas de Ajuste (Tabela Usuario e IMC)
			if ($_SESSION['user']['data_nascimento'] != '') {
				$oNascimento = new DateTime($_SESSION['user']['data_nascimento']);
				$data_nascimento = $oNascimento->format('Y-m-d');
			} else {
				$data_nascimento = '';
			}
			
			$sexo = $_SESSION['user']['sexo'] ?? '';
			$via_google = $_SESSION['user']['via_google'] ?? false;
			$peso = $_SESSION['user']['peso'] ?? '';     // Virá da tabela imc via JOIN no login
			$altura = $_SESSION['user']['altura'] ?? ''; // Virá da tabela imc via JOIN no login
			
			// 2. Processamento da Foto de Perfil
			if (!empty($imagem)) {
				$fotoHtml = '<img src="' . $imagem . '" alt="Foto de perfil" referrerpolicy="no-referrer">';
				// Foto maior para o menu de configurações da conta
				$fotoHtmlGrande = '<img src="' . str_replace('=s96-c', '=s150-c', $imagem) . '" alt="Foto de perfil" style="width:100px; height:100px; border-radius:50%; object-fit:cover;" referrerpolicy="no-referrer">';
			} else {
				$arrayNome = explode(" ", $nome);
				$primeiroNome = $arrayNome[0];
				$ultimoNome = $arrayNome[count($arrayNome) - 1];
				$iniciais = strtoupper(substr($primeiroNome, 0, 1) . substr($ultimoNome, 0, 1));
				$fotoHtml = '<b>' . $iniciais . '</b>';
				$fotoHtmlGrande = '<b style="width:100px; height:100px; font-size:40px; border-radius:50%; display:grid; place-items:center; background:#0da99a; color:white;">' . $iniciais . '</b>';
			}
			
			// Ocultar campo de senha se logado via Google
			$displaySenha = $via_google ? 'style="display:none;"' : '';
			$mensagemGoogle = $via_google ? '<small class="w3-text-green"><i class="fa-brands fa-google"></i> Conta vinculada ao Google. A senha é gerida externamente.</small>' : '';
			
			// 3. Substituições Globais e de Perfil
			$html = $oCorpo->conteudo;
			$html = str_replace('{{FOTO_PERFIL}}', $fotoHtml, $html);
			$html = str_replace('{{FOTO_PERFIL_GRANDE}}', $fotoHtmlGrande, $html);
			$html = str_replace('{{NOME_USUARIO}}', $nome, $html);
			$html = str_replace('{{EMAIL_USUARIO}}', $email, $html);
			
			// Substituições do Formulário de Conta
			$html = str_replace('{{DATA_NASCIMENTO}}', $data_nascimento, $html);
			$html = str_replace('{{CHECK_SEXO_M}}', ($sexo == 'Masculino') ? 'selected' : '', $html);
			$html = str_replace('{{CHECK_SEXO_F}}', ($sexo == 'Feminino') ? 'selected' : '', $html);
			$html = str_replace('{{DISPLAY_SENHA}}', $displaySenha, $html);
			$html = str_replace('{{MSG_GOOGLE}}', $mensagemGoogle, $html);
			
			// Substituições do Formulário de Saúde (IMC)
			$html = str_replace('{{PESO_ATUAL}}', $peso, $html);
			$html = str_replace('{{ALTURA_ATUAL}}', $altura, $html);
			
			// 4. Substituições do Rodapé (Versão e Autores)
			$versao = $GLOBALS['version'] ?? '0.0.5 alpha';
			
			if (isset($GLOBALS['authors'])) {
				if (is_array($GLOBALS['authors'])) {
					// Se for um array (como esperado), junta os nomes com ", "
					$autores = implode(', ', $GLOBALS['authors']);
				} else {
					// Se por algum motivo for uma string, apenas a usa diretamente
					$autores = $GLOBALS['authors'];
				}
			} else {
				$autores = 'Equipe Med+';
			}
			
			$copyright = $GLOBALS['copyright'];
			
			$html = str_replace('{{VERSAO_APP}}', $versao, $html);
			$html = str_replace('{{AUTORES_APP}}', $autores, $html);
			$html = str_replace('{{COPYRIGHT_APP}}', $copyright, $html);
			
			$oCorpo->conteudo = $html;
			$oCorpo->imprimir();
		}
		
		// sai da aplicacao limpando a sessao
		function sair() {
			Session::limpar();
			$this->TelaLogin();
		}
		
		// AREA DE REQUISICOES VIA AJAX ASSINCRONO
		
		function checarCredenciaisLogin() {
			$oUsua = new usuarioDAO();
			$retorno = $oUsua->checarConta($this->campos);
			
			if (count($retorno) !== 0) {
				echo json_encode(array('status' => true));
			} else {
				echo json_encode(array('status' => false, 'mensagem' => 'A conta requisitada nao existe'));
			}
		}
		
		// registrar usuario
		function checarCredenciaisCadastro() {
			$oUsua = new usuarioDAO();
			$retorno = $oUsua->checarConta($this->campos);
			
			if (count($retorno) === 0) {
				echo json_encode(array('status' => true));
				
			} else {
				echo json_encode(array('status' => false, 'mensagem' => 'O e-mail utilizado já está sendo usado. Por favor, efetue o login.'));
			}
		}
		
		
		// AREA DE REQUISICAO GOOGLE
		function loginGoogle() {
			$token = $this->campos['credential'] ?? '';
			
			if (empty($token)) {
				echo json_encode(array('status' => false, 'mensagem' => 'Token ausente.'));
				return;
			}

			// Validação manual do token diretamente no servidor do Google (Sem Composer)
			$url = "https://oauth2.googleapis.com/tokeninfo?id_token=" . $token;
			
			// Suprime warnings caso o token seja inválido e retorne 400
			$response = @file_get_contents($url); 
			
			if ($response === false) {
				echo json_encode(array('status' => false, 'mensagem' => 'Token inválido ou expirado.'));
				return;
			}

			$payload = json_decode($response, true);

			// Se o Google validar o token, ele retorna os dados do usuário
			if (isset($payload['email'])) {
				$this->campos['email'] = $payload['email'];
				$this->campos['nome'] = $payload['name'];
				$this->campos['imagem'] = $payload['picture'];
				$this->campos['lembrar'] = 'sim'; // Para já criar o cookie de 30 dias no login via Google
				
				$oUsua = new usuarioDAO();
				
				// Verifica se a conta já existe através da função checarEmail()
				$contaExiste = $oUsua->checarEmail($this->campos);
				
				if (count($contaExiste) === 0) {
					// Conta nova: Cria o usuário marcando via_google = true
					$oUsua->novoUsuarioGoogle($this->campos);
				} else {
					// Conta existente: Atualiza a flag via_google para true, permitindo o login sem senha neste e em futuros acessos via Google
					$oUsua->ativarViaGoogle($this->campos);
				}
				
				// Constrói a sessão passando o segundo parâmetro como true (bypass de senha)
				Session::contruirSessao($this->campos, true);
				
				echo json_encode(array('status' => true));
			} else {
				echo json_encode(array('status' => false, 'mensagem' => 'Falha ao decodificar dados do Google.'));
			}
		}
		
		
		// AREA DE MODULO AGENDA
		function recuperarEventos() {
			// Garante que o usuário está logado
			if (!isset($_SESSION['user']['id'])) {
				echo json_encode(array('status' => false, 'mensagem' => 'Acesso negado.'));
				return;
			}
			
			$id_usuario = $_SESSION['user']['id'];
			$data_inicio = $this->campos['data_inicio'] ?? date('Y-m-01');
			$data_fim = $this->campos['data_fim'] ?? date('Y-m-t');
			
			$oAgda = new agendaDAO();
			$resultados = $oAgda->listarEventosPeriodo($id_usuario, $data_inicio, $data_fim);
			
			echo json_encode(array('status' => true, 'dados' => $resultados));
		}
		
		function cadastrarCompromisso() {
			if (!isset($_SESSION['user']['id'])) {
				echo json_encode(array('status' => false, 'mensagem' => 'Acesso negado.'));
				return;
			}

			$oAgda = new agendaDAO();
			$sucesso = false;

			// Como o ObjetoConstrutor já converteu $_POST em $this->campos, usamos diretamente
			if ($this->campos['tipo_cadastro'] === 'plantao') {
				$sucesso = $oAgda->inserirPlantao($this->campos, $_SESSION['user']['id']);
			} else {
				$sucesso = $oAgda->inserirEvento($this->campos, $_SESSION['user']['id']);
			}

			if ($sucesso) {
				echo json_encode(array('status' => true));
			} else {
				echo json_encode(array('status' => false, 'mensagem' => 'Ocorreu um erro no banco de dados.'));
			}
		}
		
		function editarCompromisso() {
			if (!isset($_SESSION['user']['id'])) return;
			$oAgda = new agendaDAO();
			
			if ($this->campos['tipo_cadastro'] === 'plantao') {
				$sucesso = $oAgda->atualizarPlantao($this->campos, $_SESSION['user']['id']);
			} else {
				$sucesso = $oAgda->atualizarEvento($this->campos, $_SESSION['user']['id']);
			}
			
			echo json_encode(array('status' => $sucesso !== false));
		}

		function marcarRecebido() {
			if (!isset($_SESSION['user']['id']) || empty($this->campos['id_pagamento'])) return;
			
			$oAgda = new agendaDAO();
			$sucesso = $oAgda->alterarStatusRecebimento($this->campos['id_pagamento'], $_SESSION['user']['id']);
			
			echo json_encode(array('status' => $sucesso !== false));
		}
		
		function excluirCompromisso() {
			if (!isset($_SESSION['user']['id']) || empty($this->campos['id'])) return;
			$oAgda = new agendaDAO();
			
			$excluir_todos = isset($this->campos['excluir_todos']) && $this->campos['excluir_todos'] === 'sim';
			
			if ($this->campos['tipo_cadastro'] === 'plantao') {
				$id_pagamento = $this->campos['id_pagamento'] ?? null;
				$sucesso = $oAgda->excluirPlantao($this->campos['id'], $id_pagamento, $_SESSION['user']['id'], $excluir_todos);
			} else {
				$sucesso = $oAgda->excluirEvento($this->campos['id'], $_SESSION['user']['id'], $excluir_todos); // Adapte o excluirEvento se quiser repetir Eventos normais
			}
			
			echo json_encode(array('status' => $sucesso !== false));
		}
		
		
		//AREA DO MODULO DE HABITOS
		function carregarPainelHabitos() {
			if (!isset($_SESSION['user']['id'])) return;
			$oHab = new habitosDAO();
			$resultados = $oHab->listarHabitosAtivos($_SESSION['user']['id']);
			echo json_encode(array('status' => true, 'dados' => $resultados));
		}

		function salvarHabitosIniciais() {
			if (!isset($_SESSION['user']['id']) || empty($this->campos['habitos_json'])) return;
			$listaHabitos = json_decode($this->campos['habitos_json'], true);
			$oHab = new habitosDAO();
			$sucesso = $oHab->inserirRotinaInicial($_SESSION['user']['id'], $listaHabitos);
			echo json_encode(array('status' => $sucesso));
		}

		function processarHabitoModal() {
			if (!isset($_SESSION['user']['id'])) return;
			$oHab = new habitosDAO();
			
			// Se o ID estiver vazio (novo), insere. Se estiver preenchido (edição), atualiza.
			if (empty($this->campos['id_habito'])) {
				$sucesso = $oHab->inserirHabitoUnico($this->campos, $_SESSION['user']['id']);
			} else {
				$sucesso = $oHab->atualizarHabito($this->campos, $_SESSION['user']['id']);
			}
			
			echo json_encode(array('status' => $sucesso));
		}

		function apagarHabito() {
			if (!isset($_SESSION['user']['id']) || empty($this->campos['id_habito'])) return;
			$oHab = new habitosDAO();
			$sucesso = $oHab->apagarHabitoCompleto($this->campos['id_habito'], $_SESSION['user']['id']);
			echo json_encode(array('status' => $sucesso));
		}

		function alternarConclusaoHabito() {
			if (!isset($_SESSION['user']['id'])) return;
			$oHab = new habitosDAO();
			$res = $oHab->alternarHistorico($this->campos['id_habito'], $_SESSION['user']['id'], $this->campos['data']);
			echo json_encode($res);
		}

		function obterHistoricoMes() {
			if (!isset($_SESSION['user']['id'])) return;
			$oHab = new habitosDAO();
			$resultados = $oHab->obterHistorico($this->campos['id_habito'], $this->campos['ano'], $this->campos['mes']);
			echo json_encode(array('status' => true, 'dados' => $resultados));
		}
		
		
		// AREA DO MODULO FINANCEIRO
		function carregarFinanceiro() {
			if (!isset($_SESSION['user']['id'])) return;
			$oFin = new financeiroDAO();
			$id_usuario = $_SESSION['user']['id'];

			$tipos = $oFin->listarTipos();
			$movimentos = $oFin->listarMovimentos($id_usuario);

			echo json_encode(array(
				'status' => true,
				'tipos' => $tipos,
				'dados' => $movimentos
			));
		}

		function salvarMovimento() {
			if (!isset($_SESSION['user']['id'])) return;
			$oFin = new financeiroDAO();

			if (empty($this->campos['id_movimento'])) {
				$sucesso = $oFin->inserirMovimento($this->campos, $_SESSION['user']['id']);
			} else {
				$sucesso = $oFin->atualizarMovimento($this->campos, $_SESSION['user']['id']);
			}

			echo json_encode(array('status' => $sucesso));
		}

		function excluirMovimento() {
			if (!isset($_SESSION['user']['id']) || empty($this->campos['id_movimento'])) return;
			$oFin = new financeiroDAO();
			$sucesso = $oFin->excluirMovimento($this->campos['id_movimento'], $_SESSION['user']['id']);
			echo json_encode(array('status' => $sucesso));
		}
		
		function importarExtrato() {
			if (!isset($_SESSION['user']['id'])) return;

			if (!isset($_FILES['extrato']) || $_FILES['extrato']['error'] !== UPLOAD_ERR_OK) {
				echo json_encode(['status' => false, 'mensagem' => 'Nenhum arquivo válido foi enviado.']);
				return;
			}

			$arquivo = $_FILES['extrato']['tmp_name'];
			$ext = strtolower(pathinfo($_FILES['extrato']['name'], PATHINFO_EXTENSION));
			$tipoExtrato = 'Vazio';

			// 1. Detecção do banco (mesma lógica do sistema original)
			if ($ext === 'xml' || $ext === 'ofx') {
				$ofx_content = file_get_contents($arquivo);
				$start_index = strpos($ofx_content, '<OFX>');
				if ($start_index !== false) {
					$xml = @simplexml_load_string(substr($ofx_content, $start_index));
					if ($xml !== false) {
						$tipoExtrato = 'Caixa Economica';
					} elseif ($ext === 'ofx') {
						$tipoExtrato = 'Itau';
					}
				}
			} elseif ($ext === 'csv') {
				$tmp = fopen($arquivo, 'r');
				$first_row = fgetcsv($tmp, 0, ';');
				$second_row = fgetcsv($tmp, 0, ';');
				fclose($tmp);

				if (isset($first_row[9]) && trim($first_row[9]) === 'Saldo Anterior') {
					$tipoExtrato = 'Banco do Brasil';
				} elseif (isset($second_row[0]) && trim($second_row[0]) === 'Data') {
					$tipoExtrato = 'Bradesco';
				}
			}

			if ($tipoExtrato === 'Vazio') {
				echo json_encode(['status' => false, 'mensagem' => 'Formato de extrato não suportado.']);
				return;
			}

			// 2. Extração dos lançamentos
			$itens = $this->extrairItensExtrato($arquivo, $tipoExtrato);
			if (empty($itens)) {
				echo json_encode(['status' => false, 'mensagem' => 'Nenhuma movimentação encontrada no arquivo.']);
				return;
			}

			// 3. Persistência no Financeiro
			$id_entrada = $this->campos['id_timofi_entrada'] ?? 1;
			$id_saida = $this->campos['id_timofi_saida'] ?? 2;

			$oFin = new financeiroDAO();
			$res = $oFin->importarMovimentosExtrato($_SESSION['user']['id'], $itens, $id_entrada, $id_saida);
			$res['banco'] = $tipoExtrato;

			echo json_encode($res);
		}

		private function extrairItensExtrato($arquivo, $tipoExtrato) {
			$itens = [];
			$toUtf8 = function($str) {
				return mb_convert_encoding(trim($str), 'UTF-8', 'ISO-8859-1, UTF-8');
			};

			if ($tipoExtrato === 'Caixa Economica') {
				$ofx_content = file_get_contents($arquivo);
				$start_index = strpos($ofx_content, '<OFX>');
				$xml = @simplexml_load_string(substr($ofx_content, $start_index));
				$lista = $xml->BANKMSGSRSV1->STMTTRNRS->STMTRS->BANKTRANLIST->children() ?? [];

				foreach ($lista as $dados) {
					if ($dados->getName() === 'STMTTRN') {
						$dt = substr((string)$dados->DTPOSTED, 0, 14);
						$dataFmt = substr($dt, 0, 4) . '-' . substr($dt, 4, 2) . '-' . substr($dt, 6, 2)
								 . ' ' . substr($dt, 8, 2) . ':' . substr($dt, 10, 2) . ':' . substr($dt, 12, 2);

						$itens[] = [
							'data' => $dataFmt,
							'valor' => (float)$dados->TRNAMT,
							'descricao' => trim((string)$dados->MEMO)
						];
					}
				}
			} elseif ($tipoExtrato === 'Banco do Brasil') {
				$handle = fopen($arquivo, 'r');
				fgetcsv($handle, 0, ';'); // Cabeçalho

				while (($line = fgets($handle)) !== false) {
					$row = str_getcsv($line, ';');
					if (!isset($row[8]) || $row[8] == '999') break;

					$hora = '00:00:00';
					if (isset($row[12]) && preg_match('/(\d{2}:\d{2})/', $row[12], $matches)) {
						$hora = $matches[0] . ':00';
					}

					$d = str_replace('/', '', trim($row[3]));
					$dataFmt = substr($d, 4, 4) . '-' . substr($d, 2, 2) . '-' . substr($d, 0, 2) . ' ' . $hora;
					$valor = (isset($row[11]) && trim($row[11]) === 'D') ? ((float)$row[10] * -1) / 100 : (float)$row[10] / 100;
					$desc = $toUtf8($row[9] ?? '');
					$comp = $toUtf8($row[12] ?? '');

					$itens[] = [
						'data' => $dataFmt,
						'valor' => $valor,
						'descricao' => $comp !== '' ? "$desc - $comp" : $desc
					];
				}
				fclose($handle);
			} elseif ($tipoExtrato === 'Bradesco') {
				$handle = fopen($arquivo, 'r');
				fgetcsv($handle, 0, ';');
				fgetcsv($handle, 0, ';');
				fgetcsv($handle, 0, ';');

				while (($line = fgets($handle)) !== false) {
					$row = str_getcsv($line, ';');
					if (!isset($row[0]) || trim($row[0]) === 'Total' || trim($row[0]) === '') break;

					$d = str_replace('/', '', trim($row[0]));
					$dataFmt = substr($d, 4, 4) . '-' . substr($d, 2, 2) . '-' . substr($d, 0, 2) . ' 00:00:00';
					$valStr = (isset($row[3]) && trim($row[3]) !== '') ? $row[3] : ($row[4] ?? '0');
					$valStr = str_replace(['.', ','], ['', '.'], trim($valStr));

					$itens[] = [
						'data' => $dataFmt,
						'valor' => (float)$valStr,
						'descricao' => $toUtf8($row[1] ?? '')
					];
				}
				fclose($handle);
			} elseif ($tipoExtrato === 'Itau') {
				$handle = fopen($arquivo, 'r');
				for ($k = 0; $k < 9; $k++) fgets($handle);

				$atual = ['data' => '', 'valor' => '', 'descricao' => ''];
				while (($line = fgets($handle)) !== false) {
					if (strpos($line, '<DTPOSTED>') !== false) {
						$dt = preg_replace('/\[[^\]]+\]/', '', str_replace('<DTPOSTED>', '', trim($line)));
						$atual['data'] = substr($dt, 0, 4) . '-' . substr($dt, 4, 2) . '-' . substr($dt, 6, 2)
									   . ' ' . substr($dt, 8, 2) . ':' . substr($dt, 10, 2) . ':' . substr($dt, 12, 2);
					} elseif (strpos($line, '<TRNAMT>') !== false) {
						$atual['valor'] = (float)str_replace('<TRNAMT>', '', trim($line));
					} elseif (strpos($line, '<MEMO>') !== false) {
						$atual['descricao'] = $toUtf8(str_replace('<MEMO>', '', trim($line)));
					}

					if ($atual['data'] !== '' && $atual['valor'] !== '' && $atual['descricao'] !== '') {
						$itens[] = $atual;
						$atual = ['data' => '', 'valor' => '', 'descricao' => ''];
					}
				}
				fclose($handle);
			}

			return $itens;
		}
		
		
		// AREA DO MODULO DE METAS
		function carregarMetas() {
			if (!isset($_SESSION['user']['id'])) return;
			$oMeta = new metasDAO();
			$id_usuario = $_SESSION['user']['id'];
			
			$saldo = $oMeta->obterSaldoAtual($id_usuario);
			$metas = $oMeta->listarMetas($id_usuario);
			
			echo json_encode(array('status' => true, 'saldo' => $saldo, 'dados' => $metas));
		}

		function salvarMeta() {
			if (!isset($_SESSION['user']['id'])) return;
			$oMeta = new metasDAO();
			
			if (empty($this->campos['id_meta'])) {
				$sucesso = $oMeta->inserirMeta($this->campos, $_SESSION['user']['id']);
			} else {
				$sucesso = $oMeta->atualizarMeta($this->campos, $_SESSION['user']['id']);
			}
			
			echo json_encode(array('status' => $sucesso));
		}

		function excluirMeta() {
			if (!isset($_SESSION['user']['id']) || empty($this->campos['id_meta'])) return;
			$oMeta = new metasDAO();
			$sucesso = $oMeta->excluirMeta($this->campos['id_meta'], $_SESSION['user']['id']);
			echo json_encode(array('status' => $sucesso));
		}

		function concluirMeta() {
			if (!isset($_SESSION['user']['id']) || empty($this->campos['id_meta'])) return;
			$oMeta = new metasDAO();
			$res = $oMeta->concluirMeta($this->campos['id_meta'], $_SESSION['user']['id']);
			echo json_encode($res);
		}
		
		
		// AREA DE MODULO AJUSTES (CONTA E SAÚDE)
		function atualizarConta() {
			if (!isset($_SESSION['user']['id'])) return;

			$oUsua = new usuarioDAO();
			$sucesso = $oUsua->atualizarConta($_SESSION['user']['id'], $this->campos);

			if ($sucesso) {
				// Atualiza a sessão para o HTML refletir imediatamente as mudanças
				$_SESSION['user']['nome'] = $this->campos['nome'];
				$_SESSION['user']['data_nascimento'] = $this->campos['data_nascimento'];
				$_SESSION['user']['sexo'] = $this->campos['sexo'];
				
				echo json_encode(['status' => true]);
			} else {
				echo json_encode(['status' => false, 'mensagem' => 'Erro ao atualizar dados no banco de dados.']);
			}
		}

		function atualizarSaude() {
			if (!isset($_SESSION['user']['id'])) return;

			$oImc = new imcDAO();
			$sucesso = $oImc->salvarIMC($_SESSION['user']['id'], $this->campos['altura'], $this->campos['peso']);

			if ($sucesso) {
				$_SESSION['user']['altura'] = $this->campos['altura'];
				$_SESSION['user']['peso'] = $this->campos['peso'];
				echo json_encode(['status' => true]);
			} else {
				echo json_encode(['status' => false, 'mensagem' => 'Erro ao registar o Índice de Massa Corporal.']);
			}
		}

		// Recebe, redimensiona, comprime e guarda a Foto de Perfil
		function uploadFotoPerfil() {
			if (!isset($_SESSION['user']['id'])) return;

			if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
				$id_usuario = $_SESSION['user']['id'];
				$nomeCompleto = $_SESSION['user']['nome'];
				
				// Formata o nome da pasta
				$nomeFormatado = preg_replace('/[^a-zA-Z0-9]+/', '_', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $nomeCompleto)));
				
				$pastaDestinoAbsoluta = __DIR__ . "/img/users/" . $nomeFormatado;
				
				// Forçamos a extensão para .jpg para garantir maior compressão
				$nomeArquivo = "user_profile_" . $id_usuario . ".jpg";
				$caminhoCompleto = $pastaDestinoAbsoluta . "/" . $nomeArquivo;
				$caminhoRelativo = "/img/users/" . $nomeFormatado . "/" . $nomeArquivo;
				
				if (!is_dir($pastaDestinoAbsoluta)) {
					mkdir($pastaDestinoAbsoluta, 0755, true);
				}

				$arquivoTemp = $_FILES['foto']['tmp_name'];
				$tipoMime = mime_content_type($arquivoTemp);

				// 1. Carrega a imagem original para a memória RAM do PHP baseado no tipo
				switch ($tipoMime) {
					case 'image/jpeg': $imagemOriginal = imagecreatefromjpeg($arquivoTemp); break;
					case 'image/png':  $imagemOriginal = imagecreatefrompng($arquivoTemp); break;
					case 'image/webp': $imagemOriginal = imagecreatefromwebp($arquivoTemp); break;
					default:
						echo json_encode(['status' => false, 'mensagem' => 'Formato de imagem não suportado.']);
						return;
				}

				// 2. Lê as dimensões da foto original
				list($larguraOriginal, $alturaOriginal) = getimagesize($arquivoTemp);

				// 3. Calcula as novas dimensões mantendo a proporção (Máximo de 400px)
				$tamanhoMaximo = 250;
				if ($larguraOriginal > $tamanhoMaximo || $alturaOriginal > $tamanhoMaximo) {
					$proporcao = min($tamanhoMaximo / $larguraOriginal, $tamanhoMaximo / $alturaOriginal);
					$novaLargura = round($larguraOriginal * $proporcao);
					$novaAltura = round($alturaOriginal * $proporcao);
				} else {
					$novaLargura = $larguraOriginal;
					$novaAltura = $alturaOriginal;
				}

				// 4. Cria um "quadro em branco" com o novo tamanho
				$imagemRedimensionada = imagecreatetruecolor($novaLargura, $novaAltura);

				// Preenche o fundo de branco (evita que PNGs transparentes fiquem com fundo preto ao virar JPG)
				$fundoBranco = imagecolorallocate($imagemRedimensionada, 255, 255, 255);
				imagefill($imagemRedimensionada, 0, 0, $fundoBranco);

				// 5. Copia e redimensiona a imagem original para dentro do novo quadro suavemente
				imagecopyresampled($imagemRedimensionada, $imagemOriginal, 0, 0, 0, 0, $novaLargura, $novaAltura, $larguraOriginal, $alturaOriginal);

				// 6. Guarda o novo quadro comprimido no disco rígido (75 é a qualidade de 0 a 100)
				if (imagejpeg($imagemRedimensionada, $caminhoCompleto, 75)) {
					
					// Salva o caminho no banco de dados
					$oUsua = new usuarioDAO();
					$oUsua->atualizarFoto($id_usuario, $caminhoRelativo);
					
					$_SESSION['user']['imagem'] = $caminhoRelativo;
					echo json_encode(['status' => true, 'nova_url' => $caminhoRelativo]);
					
				} else {
					echo json_encode(['status' => false, 'mensagem' => 'Erro ao processar e salvar a imagem.']);
				}

				// 7. Limpa a memória RAM do servidor
				imagedestroy($imagemOriginal);
				imagedestroy($imagemRedimensionada);

			} else {
				echo json_encode(['status' => false, 'mensagem' => 'Nenhuma imagem foi recebida.']);
			}
		}
	}
	
	$oTela = new Tela();
	$oTela->parametros();
?>