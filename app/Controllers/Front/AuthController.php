<?php

namespace App\Controllers\Front;

use App\Controllers\BaseController;
use App\Models\UserModel;

class AuthController extends BaseController
{
    public function loginForm()
    {
        if (session()->get('user_id')) {
            return redirect()->to('/groupbuy');
        }
        return view('front/auth/login', ['error' => session()->getFlashdata('error')]);
    }

    public function login()
    {
        $email    = $this->request->getPost('email');
        $password = $this->request->getPost('password');

        $user = (new UserModel())->findByEmail($email);

        if (! $user || ! password_verify($password, $user['password'])) {
            return redirect()->back()->with('error', '이메일 또는 비밀번호가 올바르지 않습니다.');
        }

        session()->set([
            'user_id' => $user['id'],
            'name'    => $user['name'],
            'role'    => $user['role'],
            'email'   => $user['email'],
        ]);

        return redirect()->to('/groupbuy');
    }

    public function guestLogin()
    {
        $role  = $this->request->getPost('role') ?? 'user';
        $email = $role === 'admin' ? 'admin@demo.com' : 'user1@demo.com';

        $user = (new UserModel())->findByEmail($email);

        session()->set([
            'user_id' => $user['id'],
            'name'    => $user['name'],
            'role'    => $user['role'],
            'email'   => $user['email'],
        ]);

        return redirect()->to('/groupbuy');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/login');
    }
}
