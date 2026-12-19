<?php
	// Copyright (c) 2026 Walleson Oliveira. Todos os direitos reservados.
	class metasDAO {
		private $db;

		function __construct() {
			$this->db = new Query();
		}

		// 1. Calcula o saldo atual do usuário somando entradas e subtraindo saídas
		public function obterSaldoAtual($id_usuario) {
			try {
				$sql = "
					SELECT COALESCE(SUM(
						tmf.entrada_saida * mf.valor
					), 0) AS saldo
					FROM movimento_financeiro mf
					INNER JOIN tipo_movimento_financeiro tmf ON mf.id_timofi = tmf.id
					WHERE mf.id_usuari = $1
				";

				$res = $this->db->limpar()->adicionar($sql)->realizarQuery([(int)$id_usuario])->recuperar();
				return isset($res['saldo']) ? (float)$res['saldo'] : 0.0;
			} catch (Exception $e) {
				return 0.0;
			}
		}

		// 2. Lista todas as metas do usuário (ativas primeiro, realizadas por último)
		public function listarMetas($id_usuario) {
			try {
				$sql = "
					SELECT id, nome, cor, icone, valor, concluido
					FROM metas
					WHERE id_usuari = $1
					ORDER BY (concluido IS NOT NULL) ASC, id DESC
				";
				return $this->db->limpar()->adicionar($sql)->realizarQuery([(int)$id_usuario])->listar();
			} catch (Exception $e) {
				return [];
			}
		}

		// 3. Cria uma nova meta
		public function inserirMeta($campos, $id_usuario) {
			try {
				$sql = "INSERT INTO metas (id_usuari, nome, cor, icone, valor, concluido) VALUES ($1, $2, $3, $4, $5, NULL)";
				$params = [
					(int)$id_usuario,
					$campos['nome'],
					$campos['cor'],
					$campos['icone'] ?? 'fa-solid fa-bullseye',
					(float)$campos['valor']
				];
				$this->db->limpar()->adicionar($sql)->realizarQuery($params);
				return true;
			} catch (Exception $e) {
				return false;
			}
		}

		// 4. Atualiza uma meta (apenas se ainda não foi concluída)
		public function atualizarMeta($campos, $id_usuario) {
			try {
				$sql = "UPDATE metas SET nome = $1, cor = $2, icone = $3, valor = $4 WHERE id = $5 AND id_usuari = $6 AND concluido IS NULL";
				$params = [
					$campos['nome'],
					$campos['cor'],
					$campos['icone'] ?? 'fa-solid fa-bullseye',
					(float)$campos['valor'],
					(int)$campos['id_meta'],
					(int)$id_usuario
				];
				$this->db->limpar()->adicionar($sql)->realizarQuery($params);
				return true;
			} catch (Exception $e) {
				return false;
			}
		}

		// 5. Exclui uma meta
		public function excluirMeta($id_meta, $id_usuario) {
			try {
				$sql = "DELETE FROM metas WHERE id = $1 AND id_usuari = $2";
				$this->db->limpar()->adicionar($sql)->realizarQuery([(int)$id_meta, (int)$id_usuario]);
				return true;
			} catch (Exception $e) {
				return false;
			}
		}

		// 6. Conclui a meta: gera movimentação de saída e grava o ID no campo 'concluido'
		public function concluirMeta($id_meta, $id_usuario) {
			$this->db->limpar()->adicionar("BEGIN")->realizarQuery();
			try {
				// Busca a meta (incluindo o nome) e garante que pertence ao usuário e ainda não foi concluída
				$meta = $this->db->limpar()
					->adicionar("SELECT id, nome, valor, concluido FROM metas WHERE id = $1 AND id_usuari = $2")
					->realizarQuery([(int)$id_meta, (int)$id_usuario])
					->recuperar();

				if (empty($meta) || !empty($meta['concluido'])) {
					$this->db->limpar()->adicionar("ROLLBACK")->realizarQuery();
					return ['status' => false, 'mensagem' => 'Meta inválida ou já concluída.'];
				}

				$valorMeta = (float)$meta['valor'];
				$saldoAtual = $this->obterSaldoAtual($id_usuario);

				if ($saldoAtual < $valorMeta) {
					$this->db->limpar()->adicionar("ROLLBACK")->realizarQuery();
					return ['status' => false, 'mensagem' => 'Saldo insuficiente para concluir esta meta.'];
				}

				// Busca um tipo de movimento de SAÍDA
				$tipoSaida = $this->db->limpar()
					->adicionar("SELECT id FROM tipo_movimento_financeiro WHERE UPPER(LEFT(entrada_saida::text, 1)) = 'S' ORDER BY id ASC LIMIT 1")
					->realizarQuery()
					->recuperar();

				$id_timofi = !empty($tipoSaida['id']) ? (int)$tipoSaida['id'] : 2;
				$descricao = 'Meta: ' . $meta['nome'];

				// Insere a movimentação financeira de saída com a descrição
				$mov = $this->db->limpar()
					->adicionar("INSERT INTO movimento_financeiro (id_usuari, id_timofi, descricao, valor, data_registro) VALUES ($1, $2, $3, $4, CURRENT_TIMESTAMP) RETURNING id")
					->realizarQuery([(int)$id_usuario, $id_timofi, $descricao, $valorMeta])
					->recuperar();

				$id_movimento = (int)$mov['id'];

				// Preenche o campo 'concluido' da meta com o ID da movimentação gerada
				$this->db->limpar()
					->adicionar("UPDATE metas SET concluido = $1 WHERE id = $2 AND id_usuari = $3")
					->realizarQuery([$id_movimento, (int)$id_meta, (int)$id_usuario]);

				$this->db->limpar()->adicionar("COMMIT")->realizarQuery();
				return ['status' => true, 'id_movimento' => $id_movimento];
			} catch (Exception $e) {
				$this->db->limpar()->adicionar("ROLLBACK")->realizarQuery();
				return ['status' => false, 'mensagem' => 'Erro ao concluir meta no banco de dados.'];
			}
		}
	}
?>