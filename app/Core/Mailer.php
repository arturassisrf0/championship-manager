<?php

namespace App\Core;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Classe responsável pelo envio de e-mails.
 * Depende do PHPMailer: composer require phpmailer/phpmailer
 * As credenciais ficam em config/mail.php
 */
class Mailer
{
    private array $config;

    public function __construct()
    {
        $this->config = [
            'host' => $_ENV['MAIL_HOST'] ?? 'localhost',
            'port' => (int) ($_ENV['MAIL_PORT'] ?? 1025),
            'encryption' => $_ENV['MAIL_ENCRYPTION'] ?? 'none',
            'username' => $_ENV['MAIL_USERNAME'] ?? '',
            'password' => $_ENV['MAIL_PASSWORD'] ?? '',
            'from_email' => $_ENV['MAIL_FROM_ADDRESS'] ?? 'nao-responda@localhost',
            'from_name' => $_ENV['MAIL_FROM_NAME'] ?? 'Championship Manager',
        ];
    }

    /**
     * Envia um e-mail HTML.
     * Retorna true em caso de sucesso e false em caso de falha.
     */
    public function send(string $to, string $subject, string $htmlBody, ?string $altBody = null): bool
    {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = $this->config['host'];
            $mail->SMTPAuth   = $this->config['username'] !== '';
            $mail->Username   = $this->config['username'];
            $mail->Password   = $this->config['password'];
            $mail->SMTPSecure = $this->config['encryption'] === 'none'
                ? ''
                : $this->config['encryption']; // 'tls' ou 'ssl'
            $mail->Port       = $this->config['port'];
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom($this->config['from_email'], $this->config['from_name']);
            $mail->addAddress($to);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = $altBody ?? strip_tags($htmlBody);

            $mail->send();
            return true;
        } catch (Exception $e) {
            // Não exponha o erro ao usuário; registre no log do PHP
            error_log('Erro ao enviar e-mail: ' . $mail->ErrorInfo);
            return false;
        }
    }

    /**
     * E-mail pronto para redefinição de senha.
     */
    public function sendPasswordReset(string $to, string $link): bool
    {
        $subject = 'Redefinição de senha - Championship Manager';

        $body = '
            <div style="font-family: Arial, sans-serif; max-width: 480px; margin: 0 auto;">
                <h2>Redefinição de senha</h2>
                <p>Recebemos um pedido para redefinir a senha da sua conta.</p>
                <p>
                    <a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '"
                       style="display:inline-block;padding:12px 20px;background:#0d6efd;color:#fff;
                              text-decoration:none;border-radius:6px;">
                        Criar nova senha
                    </a>
                </p>
                <p>Este link vale por <strong>1 hora</strong> e só pode ser usado uma vez.</p>
                <p style="color:#666;font-size:13px;">
                    Se você não fez esse pedido, ignore este e-mail. Sua senha continuará a mesma.
                </p>
            </div>
        ';

        return $this->send($to, $subject, $body);
    }

    public function sendStatusInscricao(string $to, string $campeonato, string $status, string $motivo = ''): bool
    {
        $confirmada = $status === 'CONFIRMADA';
        $subject = $confirmada
            ? 'Inscrição confirmada - ' . $campeonato
            : 'Inscrição recusada - ' . $campeonato;
        $titulo = $confirmada ? 'Sua inscrição foi confirmada' : 'Sua inscrição foi recusada';
        $conteudo = $confirmada
            ? '<p>Seu time já aparece no campeonato e poderá participar do sorteio.</p>'
            : '<p>O organizador não confirmou a inscrição.</p>';
        if (!$confirmada && $motivo !== '') {
            $conteudo .= '<p><strong>Motivo:</strong> ' . htmlspecialchars($motivo, ENT_QUOTES, 'UTF-8') . '</p>';
        }
        $body = '<div style="font-family:Arial,sans-serif;max-width:480px">'
            . '<h2>' . $titulo . '</h2>'
            . '<p>Campeonato: <strong>' . htmlspecialchars($campeonato, ENT_QUOTES, 'UTF-8') . '</strong></p>'
            . $conteudo
            . '</div>';
        return $this->send($to, $subject, $body);
    }

    public function sendHorarioAlterado(string $to, string $campeonato, string $novaDataHora): bool
    {
        $subject = 'Horário alterado - ' . $campeonato;
        $body = '<div style="font-family:Arial,sans-serif;max-width:480px">'
            . '<h2>O horário da partida mudou</h2>'
            . '<p>Campeonato: <strong>' . htmlspecialchars($campeonato, ENT_QUOTES, 'UTF-8') . '</strong></p>'
            . '<p>Novo horário: <strong>' . htmlspecialchars($novaDataHora, ENT_QUOTES, 'UTF-8') . '</strong></p>'
            . '<p>Confirme novamente a ciência do horário no painel da equipe.</p>'
            . '</div>';
        return $this->send($to, $subject, $body);
    }
}
