<?php

namespace App\Models;

use PDO;
use PDOException;

class RodadasModel
{
    public function excluirTodasDoCampeonato(int $idCampeonato, int $idOrganizador): bool
    {
        global $pdo;
        try {
            $pdo->beginTransaction();
            $lock = $pdo->prepare('SELECT id FROM tb_campeonatos WHERE id = :campeonato AND id_organizador = :organizador FOR UPDATE');
            $lock->execute([':campeonato' => $idCampeonato, ':organizador' => $idOrganizador]);
            if (!$lock->fetchColumn()) { $pdo->rollBack(); return false; }

            $eventos = $pdo->prepare('DELETE FROM tb_eventos_partida WHERE id_partida IN (SELECT p.id FROM tb_partidas p JOIN tb_rodadas r ON r.id = p.id_rodada WHERE r.id_campeonato = :campeonato)');
            $eventos->execute([':campeonato' => $idCampeonato]);
            $partidas = $pdo->prepare('DELETE FROM tb_partidas WHERE id_rodada IN (SELECT id FROM tb_rodadas WHERE id_campeonato = :campeonato)');
            $partidas->execute([':campeonato' => $idCampeonato]);
            $rodadas = $pdo->prepare('DELETE FROM tb_rodadas WHERE id_campeonato = :campeonato');
            $rodadas->execute([':campeonato' => $idCampeonato]);
            $pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Erro ao remover rodadas: ' . $e->getMessage());
            return false;
        }
    }

    public function sortearGrupos(array $idsTimes, int $quantidadeGrupos, int $limiteMaximoGrupo): array|false
    {
        if ($quantidadeGrupos < 1 || $limiteMaximoGrupo < 3
            || count($idsTimes) < $quantidadeGrupos * 3
            || count($idsTimes) > $quantidadeGrupos * $limiteMaximoGrupo
            || count(array_unique($idsTimes)) !== count($idsTimes)) return false;

        shuffle($idsTimes);
        $gruposDosTimes = [];
        foreach ($idsTimes as $indice => $idTime) {
            $gruposDosTimes[(int)$idTime] = chr(65 + ($indice % $quantidadeGrupos));
        }
        return $gruposDosTimes;
    }

    public function criarPrevia(array $idsTimes, array $campeonato, array $gruposDosTimes = [], ?int $limiteMaximoGrupo = null): array|false
    {
        $formato = $campeonato['formato'] ?? 'PONTOS_CORRIDOS';
        $turnos = (int) ($campeonato['turnos'] ?? 1);

        if ($formato === 'MATA_MATA') {
            shuffle($idsTimes);
            if (count($idsTimes) < 2 || (count($idsTimes) & (count($idsTimes) - 1)) !== 0) return false;
            $partidas = [];
            for ($i = 0; $i < count($idsTimes); $i += 2) {
                $partidas[] = ['mandante' => (int)$idsTimes[$i], 'visitante' => (int)$idsTimes[$i + 1]];
            }
            return ['grupos' => [], 'confrontos' => [['fase'=>'MATA_MATA', 'etapa'=>1, 'grupo'=>null, 'partidas'=>$partidas, 'folga'=>null]]];
        }

        if ($formato === 'FASE_GRUPOS' || $formato === 'GRUPOS_MATA_MATA') {
            $quantidadeGrupos = (int) ($campeonato['quantidade_grupos'] ?? 2);
            if ($quantidadeGrupos < 2 || $limiteMaximoGrupo === null || $limiteMaximoGrupo < 3
                || count($idsTimes) < $quantidadeGrupos * 3
                || count($idsTimes) > $quantidadeGrupos * $limiteMaximoGrupo) return false;
            $idsAtribuidos = array_map('intval', array_keys($gruposDosTimes));
            sort($idsAtribuidos);
            $idsEsperados = array_map('intval', $idsTimes);
            sort($idsEsperados);
            $quantidadesPorGrupo = array_count_values($gruposDosTimes);
            $gruposEsperados = array_map(static fn($indice) => chr(65 + $indice), range(0, $quantidadeGrupos - 1));
            $gruposRecebidos = array_keys($quantidadesPorGrupo);
            sort($gruposRecebidos);
            if ($gruposDosTimes === [] || $idsAtribuidos !== $idsEsperados || $gruposRecebidos !== $gruposEsperados
                || min($quantidadesPorGrupo) < 3 || max($quantidadesPorGrupo) > $limiteMaximoGrupo) return false;

            $timesPorGrupo = array_fill_keys($gruposEsperados, []);
            foreach ($gruposDosTimes as $idTime => $grupo) {
                if (!isset($timesPorGrupo[$grupo])) return false;
                $timesPorGrupo[$grupo][] = (int)$idTime;
            }

            $confrontos = [];
            foreach ($timesPorGrupo as $grupo => $idsDoGrupo) {
                $rodadas = $this->sortearConfrontos($idsDoGrupo, $turnos);
                foreach ($rodadas as $indiceRodada => $rodada) {
                    $rodada['fase'] = 'GRUPOS';
                    $rodada['etapa'] = $indiceRodada + 1;
                    $rodada['grupo'] = $grupo;
                    $confrontos[] = $rodada;
                }
            }
            return ['grupos' => $gruposDosTimes, 'confrontos' => $confrontos];
        }

        shuffle($idsTimes);
        $confrontos = $this->sortearConfrontos($idsTimes, $turnos);
        foreach ($confrontos as $indice => &$rodada) {
            $rodada['fase'] = 'PONTOS_CORRIDOS';
            $rodada['etapa'] = $indice + 1;
            $rodada['grupo'] = null;
        }
        unset($rodada);
        return ['grupos' => [], 'confrontos' => $confrontos];
    }

    public function sortearConfrontos(array $idsTimes, int $turnos = 1): array
    {
        shuffle($idsTimes);
        if (count($idsTimes) % 2 !== 0) $idsTimes[] = null;
        $quantidade = count($idsTimes);
        $resultado = [];
        for ($r = 0; $r < $quantidade - 1; $r++) {
            $partidas = [];
            $folga = null;
            for ($i = 0; $i < $quantidade / 2; $i++) {
                $mandante = $idsTimes[$i];
                $visitante = $idsTimes[$quantidade - 1 - $i];
                if ($mandante === null || $visitante === null) { $folga = $mandante ?? $visitante; continue; }
                if (random_int(0, 1) === 1) [$mandante, $visitante] = [$visitante, $mandante];
                $partidas[] = ['mandante'=>(int)$mandante, 'visitante'=>(int)$visitante];
            }
            $resultado[] = ['partidas'=>$partidas, 'folga'=>$folga];
            $idsTimes = array_merge([$idsTimes[0], $idsTimes[$quantidade - 1]], array_slice($idsTimes, 1, $quantidade - 2));
        }
        if ($turnos === 2) {
            $ida = $resultado;
            foreach ($ida as $rodada) {
                $volta = [];
                foreach ($rodada['partidas'] as $partida) {
                    $volta[] = ['mandante' => $partida['visitante'], 'visitante' => $partida['mandante']];
                }
                $resultado[] = ['partidas' => $volta, 'folga' => $rodada['folga']];
            }
        }
        return $resultado;
    }

    public function gerarSorteio(int $idCampeonato, string $inicio, array $sorteio, array $gruposDosTimes = [], ?int $limiteMaximoGrupo = null): int|false
    {
        global $pdo;
        try {
            $pdo->beginTransaction();
            $lock = $pdo->prepare('SELECT id, formato, turnos, quantidade_grupos FROM tb_campeonatos WHERE id = :id FOR UPDATE');
            $lock->execute([':id' => $idCampeonato]);
            $campeonato = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$campeonato) { $pdo->rollBack(); return false; }

            $existentes = $pdo->prepare('SELECT COUNT(*) FROM tb_rodadas WHERE id_campeonato = :id');
            $existentes->execute([':id' => $idCampeonato]);
            if ((int) $existentes->fetchColumn() > 0) { $pdo->rollBack(); return false; }

            $buscarTimes = $pdo->prepare('SELECT id FROM tb_times WHERE id_campeonato = :id ORDER BY id');
            $buscarTimes->execute([':id' => $idCampeonato]);
            $times = array_map('intval', $buscarTimes->fetchAll(PDO::FETCH_COLUMN));
            if (count($times) < 2 || $sorteio === []) { $pdo->rollBack(); return false; }
            $formato=$campeonato['formato'];
            if ($formato === 'MATA_MATA' && ((count($times) & (count($times) - 1)) !== 0 || count($sorteio) !== 1 || count($sorteio[0]['partidas'] ?? []) !== count($times)/2)) { $pdo->rollBack(); return false; }
            if ($formato === 'PONTOS_CORRIDOS') {
                $rodadasEsperadas=(count($times)%2===0 ? count($times)-1 : count($times))*(int)$campeonato['turnos'];
                if ($gruposDosTimes!==[] || count($sorteio)!==$rodadasEsperadas) { $pdo->rollBack(); return false; }
            }
            if (in_array($formato, ['FASE_GRUPOS','GRUPOS_MATA_MATA'], true)) {
                $idsAtribuidos=array_map('intval',array_keys($gruposDosTimes)); sort($idsAtribuidos);
                $idsDoCampeonato=$times; sort($idsDoCampeonato);
                $quantidades=array_count_values($gruposDosTimes);
                $gruposEsperados=array_map(static fn($indice)=>chr(65+$indice),range(0,(int)$campeonato['quantidade_grupos']-1));
                $gruposRecebidos=array_keys($quantidades); sort($gruposRecebidos);
                if ($limiteMaximoGrupo===null || $limiteMaximoGrupo<3 || count($times)>(int)$campeonato['quantidade_grupos']*$limiteMaximoGrupo
                    || $idsAtribuidos!==$idsDoCampeonato || $gruposRecebidos!==$gruposEsperados
                    || min($quantidades ?: [0])<3 || max($quantidades ?: [0])>$limiteMaximoGrupo) { $pdo->rollBack(); return false; }
            }

            $limparGrupos=$pdo->prepare('UPDATE tb_times SET grupo=NULL WHERE id_campeonato=:id');
            $limparGrupos->execute([':id'=>$idCampeonato]);

            if ($gruposDosTimes !== []) {
                $atualizarGrupo = $pdo->prepare('UPDATE tb_times SET grupo = :grupo WHERE id = :time AND id_campeonato = :campeonato');
                foreach ($gruposDosTimes as $idTime => $grupo) {
                    if (!$atualizarGrupo->execute([':grupo'=>$grupo, ':time'=>$idTime, ':campeonato'=>$idCampeonato]) || $atualizarGrupo->rowCount() !== 1) { $pdo->rollBack(); return false; }
                }
            }

            $adicionarRodada = $pdo->prepare('INSERT INTO tb_rodadas (id_campeonato, numero, fase, etapa, grupo) VALUES (:campeonato, :numero, :fase, :etapa, :grupo) RETURNING id');
            $adicionarPartida = $pdo->prepare("INSERT INTO tb_partidas (id_rodada, id_time_mandante, id_time_visitante, data_hora, status) VALUES (:rodada, :mandante, :visitante, :data, 'AGENDADA')");
            $rodadasCriadas = count($sorteio);
            $dataInicial = new \DateTimeImmutable($inicio);

            foreach ($sorteio as $r => $dadosRodada) {
                $adicionarRodada->execute([':campeonato' => $idCampeonato, ':numero' => $r + 1, ':fase'=>$dadosRodada['fase'] ?? 'PONTOS_CORRIDOS', ':etapa'=>$dadosRodada['etapa'] ?? $r + 1, ':grupo'=>$dadosRodada['grupo'] ?? null]);
                $idRodada = (int) $adicionarRodada->fetchColumn();
                $dataRodada = $dataInicial->modify('+' . $r . ' weeks');
                foreach ($dadosRodada['partidas'] as $i => $partida) {
                    $mandante = (int)$partida['mandante'];
                    $visitante = (int)$partida['visitante'];
                    if (!in_array($mandante,$times,true) || !in_array($visitante,$times,true) || $mandante===$visitante) { $pdo->rollBack(); return false; }
                    $dataPartida = $dataRodada->modify('+' . ($i * 2) . ' hours')->format('Y-m-d H:i:s');
                    $adicionarPartida->execute([':rodada' => $idRodada, ':mandante' => $mandante, ':visitante' => $visitante, ':data' => $dataPartida]);
                }
            }
            $pdo->commit();
            return $rodadasCriadas;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Erro ao sortear rodadas: ' . $e->getMessage());
            return false;
        }
    }

    public function gerarProximaEtapaMataMata(int $idCampeonato, int $idOrganizador): bool
    {
        global $pdo;
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT formato, turnos, quantidade_grupos, classificados_por_grupo FROM tb_campeonatos WHERE id=:id AND id_organizador=:organizador FOR UPDATE');
            $stmt->execute([':id'=>$idCampeonato, ':organizador'=>$idOrganizador]);
            $campeonato = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$campeonato || !in_array($campeonato['formato'], ['MATA_MATA', 'GRUPOS_MATA_MATA'], true)) { $pdo->rollBack(); return false; }

            $fase = $pdo->prepare("SELECT COALESCE(MAX(etapa),0) FROM tb_rodadas WHERE id_campeonato=:id AND fase='MATA_MATA'");
            $fase->execute([':id'=>$idCampeonato]);
            $etapaAtual = (int)$fase->fetchColumn();
            $grupos = $pdo->prepare("SELECT COUNT(*) FROM tb_rodadas WHERE id_campeonato=:id AND fase='GRUPOS'");
            $grupos->execute([':id'=>$idCampeonato]);
            $temFaseDeGrupos = (int)$grupos->fetchColumn() > 0;

            if ($etapaAtual === 0 && $campeonato['formato'] === 'GRUPOS_MATA_MATA') {
                $esperado=$pdo->prepare('SELECT COALESCE(SUM(q.times*(q.times-1)/2),0) FROM (SELECT grupo,COUNT(*) AS times FROM tb_times WHERE id_campeonato=:id AND grupo IS NOT NULL GROUP BY grupo) q');
                $esperado->execute([':id'=>$idCampeonato]);
                $jogados=$pdo->prepare("SELECT COUNT(*) FROM tb_partidas p JOIN tb_rodadas r ON r.id=p.id_rodada WHERE r.id_campeonato=:id AND r.fase='GRUPOS' AND p.status='FINALIZADA'");
                $jogados->execute([':id'=>$idCampeonato]);
                $paresErrados=$pdo->prepare("SELECT COUNT(*) FROM tb_times a JOIN tb_times b ON b.id_campeonato=a.id_campeonato AND b.id>a.id AND b.grupo=a.grupo WHERE a.id_campeonato=:id AND a.grupo IS NOT NULL AND (SELECT COUNT(*) FROM tb_partidas p JOIN tb_rodadas r ON r.id=p.id_rodada WHERE r.id_campeonato=:id2 AND r.fase='GRUPOS' AND ((p.id_time_mandante=a.id AND p.id_time_visitante=b.id) OR (p.id_time_mandante=b.id AND p.id_time_visitante=a.id)))<>:turnos");
                $paresErrados->execute([':id'=>$idCampeonato, ':id2'=>$idCampeonato, ':turnos'=>(int)$campeonato['turnos']]);
                $quantidadeGrupos=$pdo->prepare('SELECT COUNT(DISTINCT grupo) FROM tb_times WHERE id_campeonato=:id AND grupo IS NOT NULL');
                $quantidadeGrupos->execute([':id'=>$idCampeonato]);
                $numeroGrupos=(int)$quantidadeGrupos->fetchColumn();
                $classificados=(int)$campeonato['classificados_por_grupo'];
                if (!$temFaseDeGrupos || $numeroGrupos!==(int)$campeonato['quantidade_grupos']
                    || (int)$jogados->fetchColumn() !== (int)$esperado->fetchColumn()*(int)$campeonato['turnos']
                    || (int)$paresErrados->fetchColumn() !== 0) { $pdo->rollBack(); return false; }
                $classificacao = (new PartidasModel())->classificacao($idCampeonato);
                if ($classificacao === false) { $pdo->rollBack(); return false; }
                $porGrupo = [];
                foreach ($classificacao as $linha) $porGrupo[$linha['grupo']][] = $linha;
                ksort($porGrupo);
                if (count($porGrupo) < 2) { $pdo->rollBack(); return false; }
                foreach ($porGrupo as $tabela) if (count($tabela) < $classificados) { $pdo->rollBack(); return false; }
                $idsClassificados = [];
                $gruposLista = array_keys($porGrupo);
                for ($i=0; $i<count($gruposLista); $i+=2) {
                    $grupoA=$porGrupo[$gruposLista[$i]]; $grupoB=$porGrupo[$gruposLista[$i+1]] ?? null;
                    if (!$grupoB) { $pdo->rollBack(); return false; }
                    $idsClassificados[] = (int)$grupoA[0]['id'];
                    $idsClassificados[] = (int)$grupoB[1]['id'];
                    $idsClassificados[] = (int)$grupoB[0]['id'];
                    $idsClassificados[] = (int)$grupoA[1]['id'];
                }
                $etapaAtual = 1;
            } else {
                if ($etapaAtual < 1) { $pdo->rollBack(); return false; }
                $pendentes = $pdo->prepare("SELECT COUNT(*) FROM tb_partidas p JOIN tb_rodadas r ON r.id=p.id_rodada WHERE r.id_campeonato=:id AND r.fase='MATA_MATA' AND r.etapa=:etapa AND p.status <> 'FINALIZADA'");
                $pendentes->execute([':id'=>$idCampeonato, ':etapa'=>$etapaAtual]);
                if ((int)$pendentes->fetchColumn() !== 0) { $pdo->rollBack(); return false; }
                $partidasDaEtapa=$pdo->prepare("SELECT COUNT(*) FROM tb_partidas p JOIN tb_rodadas r ON r.id=p.id_rodada WHERE r.id_campeonato=:id AND r.fase='MATA_MATA' AND r.etapa=:etapa");
                $partidasDaEtapa->execute([':id'=>$idCampeonato, ':etapa'=>$etapaAtual]);
                $quantidadePartidas=(int)$partidasDaEtapa->fetchColumn();
                if ($etapaAtual===1) {
                    $equipes=$pdo->prepare('SELECT COUNT(*) FROM tb_times WHERE id_campeonato=:id'); $equipes->execute([':id'=>$idCampeonato]);
                    $esperado=$campeonato['formato']==='GRUPOS_MATA_MATA' ? (int)$campeonato['quantidade_grupos'] : (int)$equipes->fetchColumn()/2;
                } else {
                    $anterior=$pdo->prepare("SELECT COUNT(*) FROM tb_partidas p JOIN tb_rodadas r ON r.id=p.id_rodada WHERE r.id_campeonato=:id AND r.fase='MATA_MATA' AND r.etapa=:etapa");
                    $anterior->execute([':id'=>$idCampeonato, ':etapa'=>$etapaAtual-1]);
                    $esperado=(int)$anterior->fetchColumn()/2;
                }
                if ($quantidadePartidas!==$esperado) { $pdo->rollBack(); return false; }
                $vencedores = $pdo->prepare("SELECT COALESCE(p.id_time_vencedor, CASE WHEN p.gols_time_mandante > p.gols_time_visitante THEN p.id_time_mandante WHEN p.gols_time_visitante > p.gols_time_mandante THEN p.id_time_visitante END) FROM tb_partidas p JOIN tb_rodadas r ON r.id=p.id_rodada WHERE r.id_campeonato=:id AND r.fase='MATA_MATA' AND r.etapa=:etapa ORDER BY p.id");
                $vencedores->execute([':id'=>$idCampeonato, ':etapa'=>$etapaAtual]);
                $idsClassificados = array_map('intval', array_filter($vencedores->fetchAll(PDO::FETCH_COLUMN)));
                if (count($idsClassificados) < 2 || count($idsClassificados) % 2 !== 0) { $pdo->rollBack(); return false; }
                $etapaAtual++;
            }

            $numeroStmt=$pdo->prepare('SELECT COALESCE(MAX(numero),0)+1 FROM tb_rodadas WHERE id_campeonato=:id');
            $numeroStmt->execute([':id'=>$idCampeonato]);
            $numero=(int)$numeroStmt->fetchColumn();
            $inserirRodada=$pdo->prepare("INSERT INTO tb_rodadas (id_campeonato,numero,fase,etapa) VALUES (:id,:numero,'MATA_MATA',:etapa) RETURNING id");
            $inserirRodada->execute([':id'=>$idCampeonato, ':numero'=>$numero, ':etapa'=>$etapaAtual]);
            $idRodada=(int)$inserirRodada->fetchColumn();
            $inserirPartida=$pdo->prepare("INSERT INTO tb_partidas (id_rodada,id_time_mandante,id_time_visitante,data_hora,status) VALUES (:rodada,:mandante,:visitante,NOW()+(CAST(:deslocamento AS INTEGER) * INTERVAL '2 hours'),'AGENDADA')");
            foreach (array_chunk($idsClassificados,2) as $indice=>$par) {
                $inserirPartida->execute([':rodada'=>$idRodada, ':mandante'=>$par[0], ':visitante'=>$par[1], ':deslocamento'=>$indice]);
            }
            $pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Erro ao gerar etapa de mata-mata: '.$e->getMessage());
            return false;
        }
    }

    public function listarPorCampeonato(int $idCampeonato): array|false
    {
        global $pdo;

        try {
            $stmt = $pdo->prepare(
                'SELECT id, numero, fase, etapa, grupo FROM tb_rodadas
                 WHERE id_campeonato = :id_campeonato ORDER BY numero'
            );
            $stmt->execute([':id_campeonato' => $idCampeonato]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao listar rodadas: ' . $e->getMessage());
            return false;
        }
    }

    public function criar(int $idCampeonato, int $numero): int|false
    {
        global $pdo;

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO tb_rodadas (id_campeonato, numero)
                 VALUES (:id_campeonato, :numero) RETURNING id'
            );
            $stmt->execute([':id_campeonato' => $idCampeonato, ':numero' => $numero]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('Erro ao criar rodada: ' . $e->getMessage());
            return false;
        }
    }

    public function buscarPorIdNoCampeonato(int $idRodada, int $idCampeonato): array|false
    {
        global $pdo;

        try {
            $stmt = $pdo->prepare(
                'SELECT id, id_campeonato, numero FROM tb_rodadas
                 WHERE id = :id_rodada AND id_campeonato = :id_campeonato'
            );
            $stmt->execute([':id_rodada' => $idRodada, ':id_campeonato' => $idCampeonato]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Erro ao buscar rodada: ' . $e->getMessage());
            return false;
        }
    }
}
