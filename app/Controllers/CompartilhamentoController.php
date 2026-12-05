<?php

namespace App\Controllers;

use App\Models\CampeonatosModel;
use App\Models\PartidasModel;

class CompartilhamentoController extends BaseCampeonatoController
{
    public function gerarLinkCampeonato(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        $campeonato = $cid ? $this->campeonatoDoUsuario($cid) : false;
        if (!$cid || !$campeonato) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        if (!empty($campeonato['tem_link_publico']) && ($_POST['confirmar_substituicao'] ?? '') !== '1')
            $this->voltarComErro($cid, 'Confirme a substituicao do link publico atual.');
        $token = bin2hex(random_bytes(32));
        if (!(new CampeonatosModel())->salvarTokenPublico($cid, (int) $_SESSION['usuario_id'], hash('sha256', $token)))
            $this->voltarComErro($cid, 'Não foi possível gerar o link público.');
        $_SESSION['links_publicos'][$cid] = BASE_URL . '/c/' . $token;
        if (($_POST['acao'] ?? '') === 'abrir_telao') {
            header('Location: ' . BASE_URL . '/tv/' . rawurlencode($token));
            exit;
        }
        $_SESSION['sucesso_gerenciamento'] = 'Link de visitantes gerado. Copie e guarde-o agora; ele nao sera exibido novamente depois desta sessao.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#compartilhar');
        exit;
    }

    public function gerarLinkSumula(string $idCampeonato, string $idPartida): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $pid = $this->idValido($idPartida);
        if (!$cid || !$pid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        $partida = (new PartidasModel())->buscarDetalhe($pid);
        if (!$partida || (int) $partida['id_campeonato'] !== $cid) {
            http_response_code(404);
            return;
        }
        if (!empty($partida['tem_link_sumula']) && ($_POST['confirmar_substituicao'] ?? '') !== '1')
            $this->voltarComErro($cid, 'Confirme a substituicao do link da sumula atual.');
        if (!$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        $token = bin2hex(random_bytes(32));
        if (!(new PartidasModel())->salvarTokenSumula($pid, (int) $_SESSION['usuario_id'], hash('sha256', $token)))
            $this->voltarComErro($cid, 'Não foi possível gerar o link da súmula.');
        $_SESSION['links_sumula_gerados'][$cid][$pid] = BASE_URL . '/sumula-compartilhada/' . $token;
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#compartilhar');
        exit;
    }

    public function revogarLinkPublico(string $id): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($id);
        if (!$cid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        if (!$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Sessão expirada. Tente novamente.');
        if (!(new CampeonatosModel())->salvarTokenPublico($cid, (int) $_SESSION['usuario_id'], null))
            $this->voltarComErro($cid, 'Não foi possível revogar o link.');
        unset($_SESSION['links_publicos'][$cid]);
        $_SESSION['sucesso_gerenciamento'] = 'Link de visitantes revogado.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#compartilhar');
        exit;
    }

    public function revogarLinkSumula(string $idCampeonato, string $idPartida): void
    {
        $this->exigirLogin();
        $cid = $this->idValido($idCampeonato);
        $pid = $this->idValido($idPartida);
        if (!$cid || !$pid || !$this->campeonatoDoUsuario($cid)) {
            http_response_code(404);
            return;
        }
        $partida = (new PartidasModel())->buscarDetalhe($pid);
        if (!$partida || (int) $partida['id_campeonato'] !== $cid || !$this->validarTokenCsrf())
            $this->voltarComErro($cid, 'Não foi possível revogar o link.');
        if (!(new PartidasModel())->salvarTokenSumula($pid, (int) $_SESSION['usuario_id'], null))
            $this->voltarComErro($cid, 'Não foi possível revogar o link.');
        unset($_SESSION['links_sumula_gerados'][$cid][$pid]);
        $_SESSION['sucesso_gerenciamento'] = 'Link de súmula revogado.';
        header('Location: ' . BASE_URL . '/campeonatos/' . $cid . '/gerenciar#compartilhar');
        exit;
    }

}
