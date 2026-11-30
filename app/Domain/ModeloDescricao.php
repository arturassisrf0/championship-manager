<?php

namespace App\Domain;

final class ModeloDescricao
{
    public static function gerar(array $dados): string
    {
        $nome = trim((string) ($dados['nome'] ?? 'Campeonato'));
        $categoria = trim((string) ($dados['categoria'] ?? 'Livre'));
        $formato = trim((string) ($dados['formato'] ?? 'Pontos corridos'));
        $inicio = trim((string) ($dados['data_inicio'] ?? 'a definir'));
        $fim = trim((string) ($dados['data_fim'] ?? 'a definir'));
        $local = trim((string) ($dados['local'] ?? 'a definir'));

        return "Campeonato: {$nome}\n"
            . "Categoria: {$categoria}\n"
            . "Formato: {$formato}\n"
            . "Datas: {$inicio} a {$fim}\n"
            . "Local: {$local}\n"
            . "Inscrição: informe aqui taxa, período e como se inscrever.\n"
            . "Premiação: informe os prêmios e a entrega.\n"
            . "Contato: informe telefone ou e-mail.";
    }
}
