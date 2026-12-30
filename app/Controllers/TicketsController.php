<?php
/*
 * Autor: Mario García - mariogarcia1040@gmail.com
 * Descripción: Controlador muestra la lista de tickets.
 * 2-Octubre-2026 | 24-Diciembre-2026
 * 
 */

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\TicketsModel;
use App\Models\CategoriesModel;
use App\Models\UserModel;
use App\Libraries\TicketNotifier;

class TicketsController extends BaseController
{
    public function myTickets()
    {
        $ticketModel = new TicketsModel();
        $categoriesModel = new CategoriesModel();
        $userModel = new UserModel();

        return view('template/tickets', [
            'title'                 => 'Mis Tickets',
            'countTicketsByStatus'  => $ticketModel->applicant(auth()->id())->countByStatus(),
            'tickets'               => $ticketModel->withRelations()->applicant(auth()->id())->findAll(),
            'priorityLabel'         => TicketsModel::PRIORITY_LABELS,
            'categories'            => $categoriesModel->findAll(),
            'users'                 => $userModel->getUsersWithProfileDetails(),
            'applicant'             => auth()->id(),
            'canCreateTicket'       => true,
            'canAssignTicket'       => false,
        ]);
    }

    public function all()
    {
        $ticketModel = new TicketsModel();
        $categoriesModel = new CategoriesModel();
        $userModel = new UserModel();

        return view('template/tickets', [
            'title'                 => 'Todos',
            'countTicketsByStatus'  => $ticketModel->countByStatus(),
            'tickets'               => $ticketModel->withRelations()->findAll(),
            'priorityLabel'         => TicketsModel::PRIORITY_LABELS,
            'categories'            => $categoriesModel->findAll(),
            'users'                 => $userModel->getUsersWithProfileDetails(),
            'applicant'             => null,
            'canCreateTicket'       => true,
            'canAssignTicket'       => true,
            'agents'                => $userModel->getUsersWithProfileDetails('support'),
        ]);
    }

    public function assigned()
    {
        $ticketModel = new TicketsModel();
        $categoriesModel = new CategoriesModel();
        $userModel = new UserModel();

        return view('template/tickets', [
            'title'                 => 'Asignados',
            'countTicketsByStatus'  => $ticketModel->assigned(auth()->id())->countByStatus(),
            'tickets'               => $ticketModel->withRelations()->assigned(auth()->id())->findAll(),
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

        $ticketId = $ticketModel->insert($data);
        $created  = (bool) $ticketId;

        if ($created) {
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

        $ticketId = $this->request->getPost('ticket_id');
        $agentId  = $this->request->getPost('assigned_to');
        $ticket   = $ticketModel->find($ticketId);
        

        if (! $ticket) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Ticket no encontrado',
                'csrf'    => csrf_hash(),
            ]);
        }

        $agent = auth()->getProvider()->findById($agentId);
        $statusOriginal   = $ticket['status'];

        if (! $agent || ! $agent->inGroup('support')) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'errors'  => ['assigned_to' => 'El usuario no es agente de soporte'],
                'csrf'    => csrf_hash(),
            ]);
        }

        $updated = $ticketModel->update($ticketId, [
            'assigned_id' => $agentId,
            'status'      => TicketsModel::STATUS_IN_PROGRESS,
        ]);

        if ($updated) {
            session()->setFlashdata('success', 'Ticket asignado correctamente');
            $datos = $ticketModel->withRelations()->find($ticketId);
            $datos['assigned_name'] = trim((string) ($datos['assigned_name'] ?? '')) ?: $agent->email;

            try {
                (new TicketNotifier())->assigned($datos, $agent->email);
            } catch (\Throwable $e) {
                log_message('error', 'Error al notificar asignación: ' . $e->getMessage());
            }

            try {
                $applicant = auth()->getProvider()->findById($ticket['applicant_id']);

                if ($applicant && $applicant->email) {
                    (new TicketNotifier())->statusChanged($datos, $applicant->email, (string) $statusOriginal);
                }
            } catch (\Throwable $e) {
                log_message('error', 'Error al notificar al solicitante: ' . $e->getMessage());
            }
        } else {
            session()->setFlashdata('error', 'Error al asignar el ticket');
        }

        return $this->response->setJSON([
            'success'  => (bool) $updated,
            'redirect' => previous_url(),
            'csrf'     => csrf_hash(),
        ]);
    }
}
