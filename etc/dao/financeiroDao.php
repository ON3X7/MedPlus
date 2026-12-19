<?php
	// Copyright (c) 2026 Walleson Oliveira. Todos os direitos reservados.
	class financeiroDAO {
		private $db;

		function __construct() {
			$this->db = new Query();
		}

		// 1. Lista os tipos de movimento financeiro cadastrados no sistema
		public function listarTipos() {
			try {
				$sql = "SELECT id, nome, entrada_saida FROM tipo_movimento_financeiro ORDER BY entrada_saida ASC, nome ASC";
				return $this->db->limpar()->adicionar($sql)->realizarQuery()->listar();
			} catch (Exception $e) {
				return [];
			}
		}

		// 2. Lista todas as movimentações do usuário com descrição, categoria e tipo (E/S)
		public function listarMovimentos($id_usuario) {
			try {
				$sql = "
					SELECT 
						mf.id,
						mf.id_timofi,
						mf.descricao,
						mf.valor,
						mf.data_registro,
						tmf.nome AS categoria,
						UPPER(LEFT(tmf.entrada_saida::text, 1)) AS tipo
					FROM movimento_financeiro mf
					INNER JOIN tipo_movimento_financeiro tmf ON mf.id_timofi = tmf.id
					WHERE mf.id_usuari = $1
					ORDER BY mf.data_registro DESC, mf.id DESC
				";
				return $this->db->limpar()->adicionar($sql)->realizarQuery([(int)$id_usuario])->listar();
			} catch (Exception $e) {
				return [];
			}
		}

		// 3. Insere uma nova movimentação
		public function inserirMovimento($campos, $id_usuario) {
			try {
				$data = !empty($campos['data_registro']) ? str_replace('T', ' ', $campos['data_registro']) : date('Y-m-d H:i:s');
				$descricao = trim($campos['descricao'] ?? '');
				$sql = "INSERT INTO movimento_financeiro (id_usuari, id_timofi, descricao, valor, data_registro) VALUES ($1, $2, $3, $4, $5)";
				$params = [
					(int)$id_usuario,
					(int)$campos['id_timofi'],
					$descricao,
					(float)$campos['valor'],
					$data
				];
				$this->db->limpar()->adicionar($sql)->realizarQuery($params);
				return true;
			} catch (Exception $e) {
				return false;
			}
		}

		// 4. Atualiza uma movimentação existente
		public function atualizarMovimento($campos, $id_usuario) {
			try {
				$data = !empty($campos['data_registro']) ? str_replace('T', ' ', $campos['data_registro']) : date('Y-m-d H:i:s');
				$descricao = trim($campos['descricao'] ?? '');
				$sql = "UPDATE movimento_financeiro SET id_timofi = $1, descricao = $2, valor = $3, data_registro = $4 WHERE id = $5 AND id_usuari = $6";
				$params = [
					(int)$campos['id_timofi'],
					$descricao,
					(float)$campos['valor'],
					$data,
					(int)$campos['id_movimento'],
					(int)$id_usuario
				];
				$this->db->limpar()->adicionar($sql)->realizarQuery($params);
				return true;
			} catch (Exception $e) {
				return false;
			}
		}

		// 5. Exclui uma movimentação
		public function excluirMovimento($id_movimento, $id_usuario) {
			try {
				$sql = "DELETE FROM movimento_financeiro WHERE id = $1 AND id_usuari = $2";
				$this->db->limpar()->adicionar($sql)->realizarQuery([(int)$id_movimento, (int)$id_usuario]);
				return true;
			} catch (Exception $e) {
				return false;
			}
		}
		
		// 6. Importa movimentações vindas de extrato bancário (com proteção contra duplicidade)
		public function importarMovimentosExtrato($id_usuario, $itens, $id_timofi_entrada, $id_timofi_saida) {
			$this->db->limpar()->adicionar("BEGIN")->realizarQuery();
			$inseridos = 0;
			$duplicados = 0;

			try {
				foreach ($itens as $item) {
					$valorBruto = (float)$item['valor'];
					if ($valorBruto == 0) continue;

					$ehEntrada = $valorBruto > 0;
					$valorAbs = abs($valorBruto);
					$id_timofi = $ehEntrada ? (int)$id_timofi_entrada : (int)$id_timofi_saida;
					$data = $item['data'];
					$descricao = trim($item['descricao']);

					// Evita importar o mesmo lançamento duas vezes
					$existe = $this->db->limpar()
						->adicionar("SELECT id FROM movimento_financeiro WHERE id_usuari = $1 AND data_registro = $2 AND valor = $3 AND descricao = $4 LIMIT 1")
						->realizarQuery([(int)$id_usuario, $data, $valorAbs, $descricao])
						->recuperar();

					if (!empty($existe)) {
						$duplicados++;
						continue;
					}

					$this->db->limpar()
						->adicionar("INSERT INTO movimento_financeiro (id_usuari, id_timofi, descricao, valor, data_registro) VALUES ($1, $2, $3, $4, $5)")
						->realizarQuery([(int)$id_usuario, $id_timofi, $descricao, $valorAbs, $data]);

					$inseridos++;
				}

				$this->db->limpar()->adicionar("COMMIT")->realizarQuery();
				return ['status' => true, 'inseridos' => $inseridos, 'duplicados' => $duplicados];
			} catch (Exception $e) {
				$this->db->limpar()->adicionar("ROLLBACK")->realizarQuery();
				return ['status' => false, 'mensagem' => 'Erro ao gravar extrato no banco de dados.'];
			}
		}
	}
?>