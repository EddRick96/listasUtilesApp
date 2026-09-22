<?php
require_once __DIR__ . '/../models/Usuario.php';

class UserController {
    public function index() {
        $usuarioModel = new Usuario();
        return $usuarioModel->getAll();
    }

    public function store() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nombre = sanitize($_POST['nombre_completo']);
            $email = sanitize($_POST['email']);
            $pass = $_POST['password'];
            $rol = sanitize($_POST['rol']);

            $usuarioModel = new Usuario();
            if ($usuarioModel->create($nombre, $email, $pass, $rol)) {
                redirect('/index.php?page=usuarios&msg=created');
            }
        }
    }

    public function updatePassword() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = $_SESSION['user_id'];
            $currentPass = $_POST['current_password'];
            $newPass = $_POST['new_password'];

            $usuarioModel = new Usuario();
            $user = $usuarioModel->findByEmail($_SESSION['user_email']);

            if ($user && password_verify($currentPass, $user['password'])) {
                $usuarioModel->updatePassword($id, $newPass);
                redirect('/index.php?page=perfil&msg=updated');
            } else {
                redirect('/index.php?page=perfil&error=invalid_pass');
            }
        }
    }

    public function delete($id) {
        $usuarioModel = new Usuario();
        $usuarioModel->delete($id);
        redirect('/index.php?page=usuarios&msg=deleted');
    }
}