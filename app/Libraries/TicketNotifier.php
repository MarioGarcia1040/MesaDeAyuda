<?php
/*
 * Autor: Mario García - mariogarcia1040@gmail.com
 * Descripción: Controlador muestra la lista de tickets.
 * 2-Octubre-2026 | 05-Diciembre-2026
 * 
 */

namespace App\Libraries;

class TicketNotifier
{
    /**
     * Envío genérico. Devuelve true/false, nunca lanza excepción.
     */
    public function send(string|array $to, string $subject, string $view, array $data = []): bool
    {
        try {
            $email = service('email');
            $email->clear(true);
            $email->setTo($to);
            $email->setSubject($subject);
            $email->setMessage(view($view, $data));

            if (! $email->send(false)) {
                log_message('error', 'Email "{subject}" falló: {debug}', [
                    'subject' => $subject,
                    'debug'   => $email->printDebugger(['headers']),
                ]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            log_message('error', 'Email "' . $subject . '": ' . $e->getMessage());
            return false;
        }
    }

    public function created(array $ticket, string $toEmail): bool
    {
        return $this->send(
            $toEmail,
            "Ticket #{$ticket['id']} creado: {$ticket['subject']}",
            'template/emails/newticket',
            ['ticket' => $ticket, 'link' => site_url('tickets/my-tickets/id/' . $ticket['id'])]
        );
    }

    public function assigned(array $ticket, string $toEmail): bool
    {
        return $this->send(
            $toEmail,
            "Se te asignó el ticket #{$ticket['id']}",
            'template/emails/ticket_assigned',
            ['ticket' => $ticket, 'link' => site_url('tickets/' . $ticket['id'])]
        );
    }

    public function statusChanged(array $ticket, string $toEmail, string $oldStatus): bool
    {
        return $this->send(
            $toEmail,
            "Ticket #{$ticket['id']}: cambió su estado",
            'template/emails/ticket_status',
            ['ticket' => $ticket, 'oldStatus' => $oldStatus, 'link' => site_url('tickets/' . $ticket['id'])]
        );
    }
}