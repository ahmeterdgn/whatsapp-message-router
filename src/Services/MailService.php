<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Message;
use App\Models\Department;
use App\Helpers\Logger;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

/**
 * Handles email sending via PHPMailer
 */
class MailService
{
    private array $config;
    private Logger $logger;

    public function __construct()
    {
        $this->config = require __DIR__ . '/../../config/mail.php';
        $this->logger = new Logger();
    }

    /**
     * Send WhatsApp message to department email
     */
    public function sendToDepartment(Department $department, Message $message): bool
    {
        $mail = $this->createMailer();

        try {
            // Recipients
            $mail->setFrom(
                $this->config['from_address'],
                $this->config['from_name']
            );
            $mail->addAddress($department->getEmail(), $department->getName());

            // Content
            $mail->isHTML(true);
            $mail->Subject = $this->buildSubject($message);
            $mail->Body = $this->buildHtmlBody($message, $department);
            $mail->AltBody = $this->buildTextBody($message, $department);

            $mail->send();

            $this->logger->info('Email sent successfully', [
                'to' => $department->getEmail(),
                'subject' => $mail->Subject
            ]);

            return true;

        } catch (Exception $e) {
            $this->logger->error('Failed to send email', [
                'error' => $mail->ErrorInfo,
                'to' => $department->getEmail()
            ]);
            throw new \RuntimeException('Email sending failed: ' . $mail->ErrorInfo);
        }
    }

    /**
     * Create and configure PHPMailer instance
     */
    private function createMailer(): PHPMailer
    {
        $mail = new PHPMailer(true);

        // Server settings
        $mail->isSMTP();
        $mail->Host = $this->config['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $this->config['username'];
        $mail->Password = $this->config['password'];
        $mail->SMTPSecure = $this->config['encryption'] === 'tls'
            ? PHPMailer::ENCRYPTION_STARTTLS
            : PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = $this->config['port'];
        $mail->CharSet = 'UTF-8';

        // Debug level
        $mail->SMTPDebug = $this->config['debug'] ? SMTP::DEBUG_SERVER : SMTP::DEBUG_OFF;

        return $mail;
    }

    /**
     * Build email subject
     */
    private function buildSubject(Message $message): string
    {
        return sprintf(
            '[WhatsApp] %s - Yeni Mesaj',
            $message->getFromName()
        );
    }

    /**
     * Build HTML email body
     */
    private function buildHtmlBody(Message $message, Department $department): string
    {
        $timestamp = date('d.m.Y H:i:s', $message->getTimestamp());

        return <<<HTML
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
        </head>
        <body style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
            <div style="background-color: #25D366; color: white; padding: 20px; text-align: center;">
                <h1 style="margin: 0;">WhatsApp Mesaji</h1>
            </div>

            <div style="padding: 20px; background-color: #f5f5f5;">
                <p style="color: #666; margin: 0;">
                    Bu mesaj <strong>{$department->getName()}</strong> birimine yonlendirilmistir.
                </p>
            </div>

            <div style="padding: 20px;">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="padding: 10px; border-bottom: 1px solid #ddd; width: 120px;"><strong>Gonderen:</strong></td>
                        <td style="padding: 10px; border-bottom: 1px solid #ddd;">{$message->getFromName()}</td>
                    </tr>
                    <tr>
                        <td style="padding: 10px; border-bottom: 1px solid #ddd;"><strong>Telefon:</strong></td>
                        <td style="padding: 10px; border-bottom: 1px solid #ddd;">{$message->getFrom()}</td>
                    </tr>
                    <tr>
                        <td style="padding: 10px; border-bottom: 1px solid #ddd;"><strong>Tarih:</strong></td>
                        <td style="padding: 10px; border-bottom: 1px solid #ddd;">{$timestamp}</td>
                    </tr>
                    <tr>
                        <td style="padding: 10px; border-bottom: 1px solid #ddd;"><strong>Mesaj Tipi:</strong></td>
                        <td style="padding: 10px; border-bottom: 1px solid #ddd;">{$message->getType()}</td>
                    </tr>
                </table>

                <div style="margin-top: 20px; padding: 15px; background-color: #e8f5e9; border-left: 4px solid #25D366; border-radius: 4px;">
                    <strong>Mesaj Icerigi:</strong>
                    <p style="white-space: pre-wrap; margin: 10px 0 0 0;">{$message->getContent()}</p>
                </div>
            </div>

            <div style="padding: 15px; background-color: #f5f5f5; text-align: center; font-size: 12px; color: #666;">
                Bu mail WhatsApp Router sistemi tarafindan otomatik olarak gonderilmistir.
            </div>
        </body>
        </html>
        HTML;
    }

    /**
     * Build plain text email body
     */
    private function buildTextBody(Message $message, Department $department): string
    {
        $timestamp = date('d.m.Y H:i:s', $message->getTimestamp());

        return <<<TEXT
        WHATSAPP MESAJI
        ===============

        Birim: {$department->getName()}

        Gonderen: {$message->getFromName()}
        Telefon: {$message->getFrom()}
        Tarih: {$timestamp}
        Mesaj Tipi: {$message->getType()}

        MESAJ ICERIGI:
        {$message->getContent()}

        ---
        Bu mail WhatsApp Router sistemi tarafindan otomatik olarak gonderilmistir.
        TEXT;
    }
}
