<?php
/*
 * Autor: Mario García - mariogarcia1040@gmail.com
 * Descripción: Controlador muestra la lista de tickets.
 * 2-Octubre-2026 | 01-Diciembre-2026
 * 
 */

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\TicketsModel;
use App\Models\CategoriesModel;
use App\Models\UserModel;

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

        $created = (bool) $ticketModel->insert($data);

        if ($created) {
            session()->setFlashdata('success', 'Ticket creado correctamente');
        } else {
            session()->setFlashdata('error', 'Error al crear el ticket');
        }

        $this->emailNotification(
            $ticketModel->getInsertID(),
            'Nuevo Ticket Creado',
            'Se ha creado un nuevo ticket con el asunto: ' . $data['subject']
        );

        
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

    private function emailNotification($ticketId, $subject, $message)
    {
        $ticketModel = new TicketsModel();
        $ticket = $ticketModel->find($ticketId);

        if (!$ticket) {
            return false;
        }

        $email = \Config\Services::email();

        $email->setTo($ticket->applicant_email);
        $email->setSubject($subject);
        $email->setMessage($message);

        return $email->send();
    }

}
