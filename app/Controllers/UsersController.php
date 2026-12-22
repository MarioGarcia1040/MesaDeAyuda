<?php
/*
 * Autor: Mario García - mariogarcia1040@gmail.com
 * Descripción: Controlador muestra la lista de usuarios.
 * 26-Septiembre-2026 | 21-Diciembre-2026
 * 
 */

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\UserModel;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Authentication\Authenticators\Session;
use CodeIgniter\Shield\Models\UserIdentityModel;
use CodeIgniter\I18n\Time;
use App\Models\AccessLogModel;
use App\Models\UserProfilesModel;


class UsersController extends BaseController
{
    public function index()
    {
        $userProfiles = new UserModel();
        return view('template/users', [
            'title' => 'Usuarios',
            'users' => $userProfiles->getUsersWithProfileDetails(),
            'roles' => config('AuthGroups')->groups,
        ]);
    }

    public function detailUser($id)
    {
        $user = model(UserModel::class)->find($id);

        if (! $user) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return view('template/edit_user', [
            'title'       => 'Editar Usuario #' . $user->id,
            'breadcrumbs' => [
                'Usuarios' => site_url('users'),
            ],
            'user'        => $user,
            'accesses'    => model(AccessLogModel::class)->recentForUser($user),
            'profileData' => model(UserProfilesModel::class)->findByUserId($user->id),
        ]);
    }

    public function add()
    {
        if (! $this->validate('addUser')) {
            return $this->response
                ->setStatusCode(422)
                ->setJSON([
                    'success' => false,
                    'errors'  => $this->validator->getErrors(),
                    'csrf'    => csrf_hash(),
                ]);
        }

        $email = strtolower(trim($this->request->getPost('email')));
        $users = auth()->getProvider();

        $base = preg_replace('/[^a-z0-9._-]/', '', explode('@', $email)[0]);
        $base = substr($base !== '' ? $base : 'user', 0, 25);

        $username = $base;
        $counter  = 1;

        while ($users->withDeleted()->where('username', $username)->first()) {
            $username = $base . $counter++;
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $usuario = new User([
                'username' => $username,
                'email'    => $email,
                'password' => bin2hex(random_bytes(16)),
            ]);

            $users->save($usuario);

            $usuario = $users->findById($users->getInsertID());
            $users->addToDefaultGroup($usuario);
            $usuario->activate();

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transacción fallida');
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Error al crear usuario: ' . $e->getMessage());

            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'success' => false,
                    'message' => 'Error al crear el usuario.',
                    'csrf'    => csrf_hash(),
                ]);
        }

        $correoEnviado = $this->sendMagicLinkEmail($usuario);

        session()->setFlashdata(
            $correoEnviado ? 'success' : 'warning',
            $correoEnviado
                ? 'Usuario agregado correctamente. Se envió un correo de acceso.'
                : 'Usuario agregado, pero no se pudo enviar el correo de acceso.'
        );

        return $this->response->setJSON([
            'success'  => true,
            'redirect' => site_url('users'),
            'csrf'     => csrf_hash(),
        ]);
    }

    private function sendMagicLinkEmail(User $user): bool
    {
        try {
            $token = $this->createMagicLinkToken($user);

            $email = service('email');
            $email->setTo($user->email);
            $email->setSubject('Tu acceso al sistema');
            $email->setMessage(view('template/emails/registredbysupport', [
                'username' => $user->username,
                'link'     => url_to('verify-magic-link') . '?token=' . $token,
            ]));

            if (! $email->send(false)) {
                log_message('error', 'Email de acceso falló: ' . $email->printDebugger(['headers']));
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            log_message('error', 'Email de acceso: ' . $e->getMessage());
            return false;
        }
    }

    private function createMagicLinkToken(User $user): string
    {
        $identities = model(UserIdentityModel::class);

        // Elimina tokens anteriores para no acumularlos
        $identities->where('user_id', $user->id)
            ->where('type', Session::ID_TYPE_MAGIC_LINK)
            ->delete();

        $token = bin2hex(random_bytes(20));

        $identities->insert([
            'user_id' => $user->id,
            'type'    => Session::ID_TYPE_MAGIC_LINK,
            'secret'  => $token,
            'expires' => Time::now()
                ->addSeconds(setting('Auth.magicLinkLifetime'))
                ->format('Y-m-d H:i:s'),
        ]);

        return $token;
    }

    public function delete()
    {
        $userId = (int) $this->request->getPost('user_id');

        if (! $userId) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'success' => false,
                    'message' => 'ID de usuario no proporcionado.',
                    'csrf'    => csrf_hash(),
                ]);
        }

        $users = auth()->getProvider();
        $user  = $users->findById($userId);

        if (! $user) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'success' => false,
                    'message' => 'Usuario no encontrado.',
                    'csrf'    => csrf_hash(),
                ]);
        }

        if ($user->id === auth()->user()->id) {
            return $this->response
                ->setStatusCode(403)
                ->setJSON([
                    'success' => false,
                    'message' => 'No puedes eliminar tu propio usuario.',
                    'csrf'    => csrf_hash(),
                ]);
        }

        if ($user->inGroup('superadmin')) {
            return $this->response
                ->setStatusCode(403)
                ->setJSON([
                    'success' => false,
                    'message' => 'No puedes eliminar un super administrador.',
                    'csrf'    => csrf_hash(),
                ]);
        }

        try {
            if (! $users->delete($userId)) {
                throw new \RuntimeException('delete() devolvió false para el usuario ' . $userId);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Error al eliminar usuario: ' . $e->getMessage());

            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'success' => false,
                    'message' => 'Error al eliminar el usuario.',
                    'csrf'    => csrf_hash(),
                ]);
        }

        session()->setFlashdata('success', 'Usuario eliminado correctamente.');

        return $this->response->setJSON([
            'success'  => true,
            'redirect' => site_url('users'),
            'csrf'     => csrf_hash(),
        ]);
    }

    public function ban()
    {
        $userId = (int) $this->request->getPost('user_id');
        $reason = mb_strtolower(trim((string) $this->request->getPost('reason')), 'UTF-8');
        $reason = mb_substr($reason, 0, 255, 'UTF-8');

        if (! $userId) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'success' => false,
                    'message' => 'ID de usuario no proporcionado.',
                    'csrf'    => csrf_hash(),
                ]);
        }

        $users = auth()->getProvider();
        $user  = $users->findById($userId);

        if (! $user) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'success' => false,
                    'message' => 'Usuario no encontrado.',
                    'csrf'    => csrf_hash(),
                ]);
        }

        if ((int)$user->id === (int)auth()->user()->id) {
            return $this->response
                ->setStatusCode(403)
                ->setJSON([
                    'success' => false,
                    'message' => 'No puedes bloquear tu propio usuario.',
                    'csrf'    => csrf_hash(),
                ]);
        }

        if ($user->inGroup('superadmin')) {
            return $this->response
                ->setStatusCode(403)
                ->setJSON([
                    'success' => false,
                    'message' => 'No puedes bloquear un super administrador.',
                    'csrf'    => csrf_hash(),
                ]);
        }

        if ($user->isBanned()) {
            return $this->response
                ->setStatusCode(409)
                ->setJSON([
                    'success' => false,
                    'message' => 'El usuario ya está bloqueado.',
                    'csrf'    => csrf_hash(),
                ]);
        }

        try {
            $user->ban($reason ?: null);

            if (! $users->save($user)) {
                throw new \RuntimeException(implode(' ', $users->errors()) ?: 'save() devolvió false para el usuario ' . $userId);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Error al bloquear usuario: ' . $e->getMessage());

            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'success' => false,
                    'message' => 'Error al bloquear el usuario.',
                    'csrf'    => csrf_hash(),
                ]);
        }

        session()->setFlashdata('success', 'Usuario bloqueado correctamente.');

        return $this->response->setJSON([
            'success'  => true,
            'redirect' => site_url('users'),
            'csrf'     => csrf_hash(),
        ]);
    }

    public function unban()
    {

        $userId = (int) $this->request->getPost('user_id');

        if (! $userId) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'success' => false,
                    'message' => 'ID de usuario no proporcionado.',
                    'csrf'    => csrf_hash(),
                ]);
        }

        $users = auth()->getProvider();
        $user  = $users->findById($userId);

        if (! $user) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'success' => false,
                    'message' => 'Usuario no encontrado.',
                    'csrf'    => csrf_hash(),
                ]);
        }

        if (! $user->isBanned()) {
            return $this->response
                ->setStatusCode(409)
                ->setJSON([
                    'success' => false,
                    'message' => 'El usuario no está bloqueado.',
                    'csrf'    => csrf_hash(),
                ]);
        }

        try {
            $user->unBan();

            if (! $users->save($user)) {
                throw new \RuntimeException(implode(' ', $users->errors()) ?: 'save() devolvió false para el usuario ' . $userId);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Error al desbloquear usuario: ' . $e->getMessage());

            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'success' => false,
                    'message' => 'Error al desbloquear el usuario.',
                    'csrf'    => csrf_hash(),
                ]);
        }

        session()->setFlashdata('success', 'Usuario desbloqueado correctamente.');

        return $this->response->setJSON([
            'success'  => true,
            'redirect' => site_url('users'),
            'csrf'     => csrf_hash(),
        ]);
    }

    public function updatePassword()
    {
        $admin = auth()->user();

        if ($admin === null || ! $admin->can('users.edit')) {
            return $this->passwordError('No tienes permiso para realizar esta acción.');
        }

        $userId = (int) $this->request->getPost('user_id');
        $user   = $userId > 0 ? auth()->getProvider()->findById($userId) : null;

        if ($user === null) {
            return $this->passwordError('Usuario no encontrado.');
        }

        if ($user->inGroup('superadmin') && ! $admin->inGroup('superadmin')) {
            return $this->passwordError('No puedes modificar a un superadministrador.');
        }

        if (! $this->validate('changePasswordMagic')) {
            return redirect()->back()
                ->with('errors', $this->validator->getErrors())
                ->with('tab', 'password');
        }

        try {
            $user->setPassword($this->request->getPost('new-password'));
            auth()->getProvider()->save($user);

            auth('session')->getAuthenticator()->forget($user);
        } catch (\CodeIgniter\Shield\Exceptions\ValidationException $e) {
            return $this->passwordError($e->getMessage(), 'new-password');
        }

        log_message('notice', "Usuario {$admin->id} cambió la contraseña del usuario {$user->id}");

        return redirect()->back()
            ->with('success', 'Contraseña actualizada correctamente')
            ->with('tab', 'password');
    }

    private function passwordError(string $mensaje, string $campo = 'user_id')
    {
        return redirect()->back()
            ->with('errors', [$campo => $mensaje])
            ->with('tab', 'password');
    }

    public function updateEmail()
    {
        $admin = auth()->user();

        if ($admin === null || ! $admin->can('users.edit')) {
            return $this->emailError('No tienes permiso para realizar esta acción.');
        }

        $userId = (int) $this->request->getPost('user_id');
        $user   = $userId > 0 ? auth()->getProvider()->findById($userId) : null;

        if ($user === null) {
            return $this->emailError('Usuario no encontrado.');
        }

        if ($user->inGroup('superadmin') && ! $admin->inGroup('superadmin')) {
            return $this->emailError('No puedes modificar a un superadministrador.');
        }

        $post = $this->request->getPost();
        $post['profile-new-email'] = strtolower(trim($post['profile-new-email'] ?? ''));

        if (! $this->validateData($post, 'updateUserEmail')) {
            return redirect()->back()->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('tab', 'email');
        }

        $newEmail = $post['profile-new-email'];

        if ($newEmail === strtolower((string) $user->email)) {
            return $this->emailError('El email es igual al actual.');
        }

        if (model(UserModel::class)->emailInUse($newEmail, $user->id)) {
            return $this->emailError('Este email ya está registrado.');
        }

        try {
            $user->email = $newEmail;
            auth()->getProvider()->save($user);
        } catch (\CodeIgniter\Shield\Exceptions\ValidationException | \CodeIgniter\Database\Exceptions\DatabaseException $e) {
            log_message('error', 'Cambio de email falló: ' . $e->getMessage());

            return $this->emailError('No se pudo actualizar el email.');
        }

        log_message('notice', "Usuario {$admin->id} cambió el email del usuario {$user->id}");

        return redirect()->back()
            ->with('success', 'Email actualizado correctamente')
            ->with('tab', 'email');
    }

    private function emailError(string $mensaje, string $campo = 'profile-new-email')
    {
        return redirect()->back()->withInput()
            ->with('errors', [$campo => $mensaje])
            ->with('tab', 'email');
    }
}
