<?php
/** Regras de negócio do campeonato, compartilhadas pelo painel e pelos testes. */
function inteiroIntervalo($valor, int $min, int $max, string $campo): int
{
    $n = filter_var($valor, FILTER_VALIDATE_INT);
    if ($n === false || $n < $min || $n > $max) {
        throw new InvalidArgumentException(
            "{$campo}: informe um inteiro entre {$min} e {$max}.",
        );
    }
    return $n;
}

function executarTransacao(PDO $pdo, callable $acao)
{
    $propria = !$pdo->inTransaction();
    if ($propria) {
        $pdo->beginTransaction();
    }
    try {
        $resultado = $acao();
        if ($propria) {
            $pdo->commit();
        }
        return $resultado;
    } catch (Throwable $e) {
        if ($propria && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function salvarJogo(PDO $pdo, array $dados, bool $somenteAgendamento = false): void
{
    executarTransacao($pdo, function () use ($pdo, $dados, $somenteAgendamento) {
        $id = (int) ($dados["edit_id"] ?? 0);
        $rodada = inteiroIntervalo($dados["rodada"] ?? "", 1, 50, "Rodada");
        $casa = inteiroIntervalo(
            $dados["time_casa"] ?? "",
            1,
            PHP_INT_MAX,
            "Time da casa",
        );
        $fora = inteiroIntervalo(
            $dados["time_fora"] ?? "",
            1,
            PHP_INT_MAX,
            "Visitante",
        );
        if ($casa === $fora) {
            throw new InvalidArgumentException(
                "Os times devem ser diferentes.",
            );
        }
        $st = $pdo->prepare(
            "SELECT id FROM times WHERE id IN (?,?) AND ativo=1 ORDER BY id FOR UPDATE",
        );
        $st->execute([$casa, $fora]);
        if (count($st->fetchAll()) !== 2) {
            throw new InvalidArgumentException(
                "Selecione duas equipes ativas.",
            );
        }
        $data = str_replace("T", " ", trim($dados["data_hora"] ?? ""));
        $dt = DateTimeImmutable::createFromFormat("!Y-m-d H:i", $data);
        if (!$dt || $dt->format("Y-m-d H:i") !== $data) {
            throw new InvalidArgumentException("Data ou horário inválido.");
        }
        $antigo = null;
        if ($id) {
            $st = $pdo->prepare("SELECT * FROM jogos WHERE id=? FOR UPDATE");
            $st->execute([$id]);
            $antigo = $st->fetch();
            if (!$antigo) {
                throw new InvalidArgumentException("Jogo não encontrado.");
            }
        }
        $st = $pdo->prepare(
            "SELECT COUNT(*) FROM jogos WHERE rodada=? AND id<>? AND (time_casa_id IN (?,?) OR time_fora_id IN (?,?))",
        );
        $st->execute([$rodada, $id, $casa, $fora, $casa, $fora]);
        if ((int) $st->fetchColumn() > 0) {
            throw new InvalidArgumentException(
                "Cada equipe pode disputar apenas uma partida por rodada. Um dos times já está escalado nesta rodada.",
            );
        }
        $status = $dados["status"] ?? "";
        if ($somenteAgendamento) {
            if (
                $antigo &&
                in_array($antigo["status"], ["em_andamento", "finalizado"], true)
            ) {
                $status = $antigo["status"];
                $gc = $antigo["gols_casa"];
                $gf = $antigo["gols_fora"];
            } else {
                if (!in_array($status, ["agendado", "adiado", "cancelado"], true)) {
                    throw new InvalidArgumentException("Status de agendamento inválido.");
                }
                $gc = $gf = null;
            }
        } else {
            if (
                !in_array(
                    $status,
                    [
                        "agendado",
                        "em_andamento",
                        "finalizado",
                        "adiado",
                        "cancelado",
                    ],
                    true,
                )
            ) {
                throw new InvalidArgumentException("Status inválido.");
            }
            $gc =
                ($dados["gols_casa"] ?? "") === ""
                    ? null
                    : inteiroIntervalo($dados["gols_casa"], 0, 99, "Gols da casa");
            $gf =
                ($dados["gols_fora"] ?? "") === ""
                    ? null
                    : inteiroIntervalo(
                        $dados["gols_fora"],
                        0,
                        99,
                        "Gols do visitante",
                    );
            if (
                in_array($status, ["finalizado", "em_andamento"], true) &&
                ($gc === null || $gf === null)
            ) {
                throw new InvalidArgumentException(
                    "Preencha os dois placares para um jogo em andamento ou finalizado.",
                );
            }
            if (!in_array($status, ["finalizado", "em_andamento"], true)) {
                $gc = $gf = null;
            }
        }
        if (mb_strlen($dados["local"] ?? "") > 150) {
            throw new InvalidArgumentException(
                "O local deve ter até 150 caracteres.",
            );
        }
        if ($id) {
            $total = 0;
            foreach (["artilheiros", "assistencias", "cartoes"] as $tabela) {
                $st = $pdo->prepare(
                    "SELECT COUNT(*) FROM {$tabela} WHERE jogo_id=?",
                );
                $st->execute([$id]);
                $total += (int) $st->fetchColumn();
            }
            if (
                $total &&
                (!in_array($status,["em_andamento","finalizado"],true) ||
                    ($antigo["status"] === "finalizado" && $status !== "finalizado") ||
                    (int) $antigo["time_casa_id"] !== $casa ||
                    (int) $antigo["time_fora_id"] !== $fora)
            ) {
                throw new InvalidArgumentException(
                    "Remova as estatísticas vinculadas antes de alterar as equipes ou reabrir este jogo.",
                );
            }
            if ($total) {
                foreach (
                    [[$casa, $fora, $gc], [$fora, $casa, $gf]]
                    as [$time, $oponente, $placar]
                ) {
                    $st = $pdo->prepare(
                        "SELECT COALESCE(SUM(gols),0) FROM artilheiros WHERE jogo_id=? AND ((time_id=? AND tipo<>'contra') OR (time_id=? AND tipo='contra'))",
                    );
                    $st->execute([$id, $time, $oponente]);
                    if ((int) $st->fetchColumn() > $placar) {
                        throw new InvalidArgumentException(
                            "O placar não pode ser menor que os gols já registrados.",
                        );
                    }
                    $st = $pdo->prepare('SELECT COALESCE(SUM(quantidade),0) FROM assistencias WHERE jogo_id=? AND time_id=?');
                    $st->execute([$id, $time]);
                    if ((int)$st->fetchColumn() > $placar) {
                        throw new InvalidArgumentException('O placar não pode ser menor que as assistências já registradas.');
                    }
                }
            }
        }
        $params = [
            $rodada,
            $casa,
            $fora,
            $dt->format("Y-m-d H:i:s"),
            trim($dados["local"] ?? "") ?: null,
            $gc,
            $gf,
            $status,
            trim($dados["observacoes"] ?? "") ?: null,
        ];
        if ($id) {
            $pdo->prepare(
                "UPDATE jogos SET rodada=?,time_casa_id=?,time_fora_id=?,data_hora=?,local=?,gols_casa=?,gols_fora=?,status=?,observacoes=? WHERE id=?",
            )->execute([...$params, $id]);
        } else {
            $pdo->prepare(
                "INSERT INTO jogos (rodada,time_casa_id,time_fora_id,data_hora,local,gols_casa,gols_fora,status,observacoes) VALUES (?,?,?,?,?,?,?,?,?)",
            )->execute($params);
        }
        recalcularClassificacao($pdo);
    });
}

function excluirJogo(PDO $pdo, int $id): void
{
    executarTransacao($pdo, function () use ($pdo, $id) {
        $st = $pdo->prepare("SELECT id FROM jogos WHERE id=? FOR UPDATE");
        $st->execute([$id]);
        if (!$st->fetchColumn()) {
            throw new InvalidArgumentException("Jogo não encontrado.");
        }
        foreach (["artilheiros", "assistencias", "cartoes"] as $tabela) {
            $pdo->prepare("DELETE FROM {$tabela} WHERE jogo_id=?")->execute([
                $id,
            ]);
        }
        $pdo->prepare("DELETE FROM jogos WHERE id=?")->execute([$id]);
        recalcularClassificacao($pdo);
    });
}

function salvarEstatistica(PDO $pdo, string $acao, array $dados): void
{
    executarTransacao($pdo, function () use ($pdo, $acao, $dados) {
        $jogadorId = inteiroIntervalo(
            $dados["jogador_id"] ?? "",
            1,
            PHP_INT_MAX,
            "Jogador",
        );
        $jogoId = inteiroIntervalo(
            $dados["jogo_id"] ?? "",
            1,
            PHP_INT_MAX,
            "Partida",
        );
        $st = $pdo->prepare("SELECT * FROM jogos WHERE id=? FOR UPDATE");
        $st->execute([$jogoId]);
        $jogo = $st->fetch();
        if (!$jogo || $jogo["status"] !== "finalizado") {
            throw new InvalidArgumentException(
                "Selecione uma partida finalizada.",
            );
        }
        $st = $pdo->prepare(
            "SELECT time_id FROM jogadores WHERE id=? AND ativo=1",
        );
        $st->execute([$jogadorId]);
        $time = (int) $st->fetchColumn();
        if (
            !$time ||
            !in_array(
                $time,
                [(int) $jogo["time_casa_id"], (int) $jogo["time_fora_id"]],
                true,
            )
        ) {
            throw new InvalidArgumentException(
                "O jogador precisa pertencer a uma das equipes da partida.",
            );
        }
        if ($acao === "salvar_gol") {
            $qtd = inteiroIntervalo($dados["gols"] ?? "", 1, 99, "Gols");
            $tipo = $dados["tipo"] ?? "";
            if (
                !in_array($tipo, ["normal", "penalti", "falta", "contra"], true)
            ) {
                throw new InvalidArgumentException("Tipo de gol inválido.");
            }
            $oponente =
                $time === (int) $jogo["time_casa_id"]
                    ? (int) $jogo["time_fora_id"]
                    : (int) $jogo["time_casa_id"];
            $beneficiado = $tipo === "contra" ? $oponente : $time;
            $adversario = $beneficiado === $time ? $oponente : $time;
            $limite =
                $beneficiado === (int) $jogo["time_casa_id"]
                    ? (int) $jogo["gols_casa"]
                    : (int) $jogo["gols_fora"];
            $st = $pdo->prepare(
                "SELECT COALESCE(SUM(gols),0) FROM artilheiros WHERE jogo_id=? AND ((time_id=? AND tipo<>'contra') OR (time_id=? AND tipo='contra'))",
            );
            $st->execute([$jogoId, $beneficiado, $adversario]);
            if ((int) $st->fetchColumn() + $qtd > $limite) {
                throw new InvalidArgumentException(
                    "A quantidade ultrapassa o placar da equipe beneficiada. Corrija o resultado primeiro.",
                );
            }
            $pdo->prepare(
                "INSERT INTO artilheiros (jogador_id,time_id,jogo_id,gols,tipo) VALUES (?,?,?,?,?)",
            )->execute([$jogadorId, $time, $jogoId, $qtd, $tipo]);
        } elseif ($acao === "salvar_assist") {
            $qtd = inteiroIntervalo(
                $dados["quantidade"] ?? "",
                1,
                99,
                "Assistências",
            );
            $limite =
                $time === (int) $jogo["time_casa_id"]
                    ? (int) $jogo["gols_casa"]
                    : (int) $jogo["gols_fora"];
            $st = $pdo->prepare(
                "SELECT COALESCE(SUM(quantidade),0) FROM assistencias WHERE jogo_id=? AND time_id=?",
            );
            $st->execute([$jogoId, $time]);
            if ((int) $st->fetchColumn() + $qtd > $limite) {
                throw new InvalidArgumentException(
                    "As assistências da equipe não podem ultrapassar seu placar.",
                );
            }
            $pdo->prepare(
                "INSERT INTO assistencias (jogador_id,time_id,jogo_id,quantidade) VALUES (?,?,?,?)",
            )->execute([$jogadorId, $time, $jogoId, $qtd]);
        } elseif ($acao === "salvar_cartao") {
            $tipo = $dados["tipo"] ?? "";
            if (
                !in_array(
                    $tipo,
                    ["amarelo", "vermelho", "amarelo_vermelho"],
                    true,
                )
            ) {
                throw new InvalidArgumentException("Tipo de cartão inválido.");
            }
            $minuto =
                ($dados["minuto"] ?? "") === ""
                    ? null
                    : inteiroIntervalo($dados["minuto"], 0, 150, "Minuto");
            $pdo->prepare(
                "INSERT INTO cartoes (jogador_id,time_id,jogo_id,tipo,minuto) VALUES (?,?,?,?,?)",
            )->execute([$jogadorId, $time, $jogoId, $tipo, $minuto]);
        } else {
            throw new InvalidArgumentException("Ação inválida.");
        }
    });
}
