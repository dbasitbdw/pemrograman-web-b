<?php
class AuthController extends Controller {
    public function login(): void {
        if (!empty($_SESSION['user'])) $this->redirect('dashboard');
        $this->view('auth/login', ['title' => 'Login']);
    }

    public function authenticate(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect('auth/login');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $user = $this->model('User')->login($username, $password);
        if ($user) {
            Security::loginUser($user);
            $this->model('User')->touchLogin((int) $user['id']);
            $this->model('ActivityLog')->record(
                (int) $user['id'],
                'auth.login',
                'user',
                (int) $user['id'],
                'Login berhasil'
            );
            $this->flash('success', 'Selamat datang, ' . $user['full_name'] . '!');
            $this->redirect('dashboard');
        }

        $this->flash('danger', 'Username atau password salah.');
        $this->model('ActivityLog')->record(
            null,
            'auth.failed',
            'user',
            null,
            'Login gagal untuk username: ' . mb_substr($username, 0, 100)
        );
        $this->redirect('auth/login');
    }

    public function logout(): void
    {
        Security::logout();
        header('Location: ' . BASEURL . '/auth/login');
        exit;
    }
}
