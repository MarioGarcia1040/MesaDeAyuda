<?php
/*
 * Autor: Mario García - mariogarcia1040@gmail.com
 * Descripción: Controlador muestra la lista de tickets.
 * 2-Octubre-2026 | 2-Enero-2027
 * 
 */

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\TicketsModel;
use App\Models\TicketsHistoryModel;
use App\Models\TicketsCommentsModel;
use App\Models\CategoriesModel;
use App\Models\UserModel;
use App\Libraries\TicketNotifier;
use PhpParser\Node\Expr\Cast\Bool_;

class TicketsController extends BaseController
{
    public function myTickets(?string $status = null)
    {
        $ticketModel = new TicketsModel();
        $categoriesModel = new CategoriesModel();
        $userModel = new UserModel();

        return view('template/tickets', [
            'title'                 => 'Mis Tickets',
            'countTicketsByStatus'  => $ticketModel->applicant(auth()->id())->countByStatus(),
            'tickets'               => $ticketModel->withRelations()->applicant(auth()->id())->byStatus($status)->findAll(),
            'priorityLabel'         => TicketsModel::PRIORITY_LABELS,
            'categories'            => $categoriesModel->findAll(),
            'users'                 => $userModel->getUsersWithProfileDetails(),
            'applicant'             => auth()->id(),
            'canCreateTicket'       => true,
            'canAssignTicket'       => false,
        ]);
    }

    public function all(?string $status = null)
    {
        $ticketModel = new TicketsModel();
        $categoriesModel = new CategoriesModel();
        $userModel = new UserModel();

        return view('template/tickets', [
            'title'                 => 'Todos',
            'countTicketsByStatus'  => $ticketModel->countByStatus(),
            'tickets'               => $ticketModel->withRelations()->byStatus($status)->findAll(),
            'priorityLabel'         => TicketsModel::PRIORITY_LABELS,
            'categories'            => $categoriesModel->findAll(),
            'users'                 => $userModel->getUsersWithProfileDetails(),
            'applicant'             => null,
            'canCreateTicket'       => true,
            'canAssignTicket'       => true,
            'agents'                => $userModel->getUsersWithProfileDetails('support'),
        ]);
    }

    public function assigned(?string $status = null)
    {
        $ticketModel = new TicketsModel();
        $categoriesModel = new CategoriesModel();
        $userModel = new UserModel();

        return view('template/tickets', [
            'title'                 => 'Asignados',
            'countTicketsByStatus'  => $ticketModel->assigned(auth()->id())->countByStatus(),
            'tickets'               => $ticketModel->withRelations()->assigned(auth()->id())->byStatus($status)->findAll(),
            'priorityLabel'         => TicketsModel::PRIORITY_LABELS,
            'categories'            => $categoriesModel->findAll(),
            'users'                 => $userModel->getUsersWithProfileDetails(),
            'applicant'             => null,
            'canCreateTicket'       => false,
            'canAssignTicket'       => false,
        ]);
    }

    public function create()
    {
        if (! $this->validate('createTicket')) {
            return $this->response
                ->setStatusCode(422)
                ->setJSON([
                    'success' => false,
                    'errors'  => $this->validator->getErrors(),
                    'csrf'    => csrf_hash(),
                ]);
        }

        $ticketModel = new TicketsModel();

        $data = [
            'subject'      => $this->request->getPost('subject'),
            'category_id'  => $this->request->getPost('category_id') ?: null,
            'description'  => $this->request->getPost('description'),
            'status'       => TicketsModel::STATUS_OPEN,
            'priority'     => $this->request->getPost('priority'),
            'applicant_id' => $this->request->getPost('applicant_id'),
        ];

        $db = db_connect();
        $db->transBegin();

        $ticketId  = $ticketModel->insert($data);
        $commentId = null;
        $historyOk = false;

        if ($ticketId) {
            $commentId = $this->ticketComment([
                'ticket_id' => $ticketId,
                'user_id'   => auth()->id(),
                'comment'   => 'Ticket creado',
            ]);
        }

        if ($commentId) {
            $historyOk = $this->ticketHistory([
                'ticket_id'  => $ticketId,
                'user_id'    => auth()->id(),
                'field'      => 'status',
                'old_value'  => null,
                'new_value'  => $data['status'],
                'comment_id' => $commentId,
            ]);
        }

        $created = $historyOk && $db->transStatus();

        if ($created) {
            $db->transCommit();

            $ticket    = $ticketModel->find($ticketId);
            $applicant = auth()->getProvider()->findById($data['applicant_id']);

            $enviado = $applicant
                ? (new TicketNotifier())->created($ticket, $applicant->email)
                : false;

            session()->setFlashdata('success', 'Ticket creado correctamente');

            if (! $enviado) {
                session()->setFlashdata('warning', 'Ticket creado, pero no se pudo enviar la notificación por correo.');
            }
        } else {
            $db->transRollback();

            session()->setFlashdata('error', 'Error al crear el ticket');
        }

        return $this->response->setJSON([
            'success'  => $created,
            'redirect' => previous_url(),
            'csrf'     => csrf_hash(),
        ]);
    }

    public function showDescription($ticketId)
    {
        $ticketModel = new TicketsModel();
        $ticket = $ticketModel->find($ticketId);

        if (!$ticket) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'success' => false,
                    'message' => 'Ticket no encontrado',
                    'csrf'    => csrf_hash(),
                ]);
        }

        return $this->response->setJSON([
            'success'     => true,
            'description' => $ticket->description,
            'csrf'        => csrf_hash(),
        ]);
    }

    public function assign()
    {
        if (! auth()->user()->can('tickets.assign')) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'No tiene permiso para asignar tickets',
                'csrf'    => csrf_hash(),
            ]);
        }

        if (! $this->validate('assignTicket')) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'errors'  => $this->validator->getErrors(),
                'csrf'    => csrf_hash(),
            ]);
        }

        $ticketModel = new TicketsModel();

        $ticketId = (int) $this->request->getPost('ticket_id');
        $agentId  = (int) $this->request->getPost('assigned_to');
        $ticket   = $ticketModel->find($ticketId);

        if (! $ticket) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Ticket no encontrado',
                'csrf'    => csrf_hash(),
            ]);
        }

        $agent = auth()->getProvider()->findById($agentId);

        if (! $agent || ! $agent->inGroup('support')) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'errors'  => ['assigned_to' => 'El usuario no es agente de soporte'],
                'csrf'    => csrf_hash(),
            ]);
        }

        $statusOriginal = $ticket['status'];
        $cambios        = [];

        if ((int) ($ticket['assigned_id'] ?? 0) !== $agentId) {
            $cambios['assigned_id'] = $agentId;
        }

        if ($statusOriginal !== TicketsModel::STATUS_IN_PROGRESS) {
            $cambios['status'] = TicketsModel::STATUS_IN_PROGRESS;
        }

        if ($cambios === []) {
            session()->setFlashdata('warning', 'El ticket ya estaba asignado a ese agente');

            return $this->response->setJSON([
                'success'  => true,
                'redirect' => previous_url(),
                'csrf'     => csrf_hash(),
            ]);
        }

        $db = db_connect();
        $db->transBegin();

        $updated = $ticketModel->update($ticketId, $cambios);
        $ok      = (bool) $updated;

        // Solo se comenta si cambió el agente
        $commentId = null;

        if ($ok && isset($cambios['assigned_id'])) {
            $commentId = $this->ticketComment([
                'ticket_id' => $ticketId,
                'user_id'   => auth()->id(),
                'comment'   => 'Se asignó personal de soporte con ID #' . $agentId,
            ]);

            $ok = $commentId !== null;
        }

        if ($ok) {
            foreach ($cambios as $campo => $nuevo) {
                $ok = $this->ticketHistory([
                    'ticket_id'  => $ticketId,
                    'user_id'    => auth()->id(),
                    'field'      => $campo,
                    'old_value'  => $ticket[$campo],
                    'new_value'  => $nuevo,
                    'comment_id' => $campo === 'assigned_id' ? $commentId : null,
                ]);

                if (! $ok) {
                    break;
                }
            }
        }

        $assigned = $ok && $db->transStatus();

        if ($assigned) {
            $db->transCommit();
        } else {
            $db->transRollback();
        }

        if (! $assigned) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'Error al asignar el ticket',
                'csrf'    => csrf_hash(),
            ]);
        }

        session()->setFlashdata('success', 'Ticket asignado correctamente');

        $datos = $ticketModel->withRelations()->find($ticketId);
        $datos['assigned_name'] = trim((string) ($datos['assigned_name'] ?? '')) ?: $agent->email;

        if (isset($cambios['assigned_id'])) {
            try {
                (new TicketNotifier())->assigned($datos, $agent->email);
            } catch (\Throwable $e) {
                log_message('error', 'Error al notificar asignación: ' . $e->getMessage());
            }
        }
        if (isset($cambios['status'])) {
            try {
                $applicant = auth()->getProvider()->findById($ticket['applicant_id']);

                if ($applicant && $applicant->email) {
                    (new TicketNotifier())->statusChanged($datos, $applicant->email, (string) $statusOriginal);
                }
            } catch (\Throwable $e) {
                log_message('error', 'Error al notificar al solicitante: ' . $e->getMessage());
            }
        }

        return $this->response->setJSON([
            'success'  => true,
            'redirect' => previous_url(),
            'csrf'     => csrf_hash(),
        ]);
    }

    private function ticketHistory(array $data): bool
    {
        $ticketHistoryModel = new TicketsHistoryModel();

        return (bool) $ticketHistoryModel->insert($data);
    }

    private function ticketComment(array $data): ?int
    {
        $ticketCommentModel = new TicketsCommentsModel();
        $commentId = $ticketCommentModel->insert($data);

        return $commentId ? (int) $commentId : null;
    }
}
