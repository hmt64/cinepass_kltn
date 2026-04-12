<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\CinepassDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(
        private CinepassDataService $data
    ) {}

    public function loginForm(): View
    {
        return view('site.account.login');
    }

    public function login(Request $request): RedirectResponse|View
    {
        $request->validate([
            'user' => ['required', 'string'],
            'pass' => ['required', 'string'],
        ]);

        $user = $request->string('user')->toString();
        $pass = $request->string('pass')->toString();

        if ($user === '' || $pass === '') {
            return view('site.account.login', ['error' => 'Vui lòng không để trống']);
        }

        $row = $this->data->findCustomer($user, $pass);
        if (is_object($row) && (int) ($row->vai_tro ?? 1) === 0) {
            session(['user' => json_decode(json_encode($row), true)]);

            return redirect()->intended(route('home'));
        }

        return view('site.account.login', [
            'thongbao' => 'Đăng nhập không thành công. Vui lòng kiểm tra tài khoản của bạn.',
        ]);
    }

    public function registerForm(): View
    {
        return view('site.account.register');
    }

    public function register(Request $request): RedirectResponse|View
    {
        if (! $request->isMethod('post')) {
            return $this->registerForm();
        }

        $min = 6;
        $name = $request->input('name');
        $phone = $request->input('phone');
        $address = $request->input('dia_chi');
        $username = $request->input('user');
        $pass = $request->input('pass');
        $email = $request->input('email');

        if (empty($name) || empty($phone) || empty($address) || empty($username) || empty($pass) || empty($email)) {
            return view('site.account.register', ['thongbao' => 'Vui lòng điền đầy đủ thông tin.']);
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return view('site.account.register', ['thongbao' => 'Vui lòng nhập một địa chỉ email hợp lệ.']);
        }
        if (strlen((string) $pass) < $min) {
            return view('site.account.register', ['thongbao' => "Mật khẩu phải chứa ít nhất {$min} ký tự."]);
        }
        if (! preg_match('/^[a-zA-Z0-9_]+$/', (string) $username)) {
            return view('site.account.register', ['thongbao' => 'Tên người dùng không hợp lệ. Tên người dùng không được chứa khoảng trắng và dấu.']);
        }
        if ($this->data->findCustomerByEmail((string) $email)) {
            return view('site.account.register', ['thongbao' => 'Email đã tồn tại!']);
        }

        $this->data->insertCustomer((string) $email, (string) $username, (string) $pass, (string) $name, (string) $phone, (string) $address);

        return view('site.account.register', ['thongbao' => 'Đăng ký thành công xin mời đăng nhập!']);
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('user');

        return redirect()->route('account.login');
    }

    public function profile(Request $request): View
    {
        $id = (int) ($request->session()->get('user.id') ?? 0);
        abort_if($id === 0, 403);
        $user = $this->data->customer($id);
        abort_if($user === null, 404);

        return view('site.account.profile', [
            'account' => json_decode(json_encode($user), true),
            'thongbao' => null,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse|View
    {
        $id = (int) ($request->session()->get('user.id') ?? 0);
        abort_if($id === 0, 403);

        $request->validate([
            'user' => ['required', 'string'],
            'email' => ['required', 'email'],
            'phone' => ['required', 'string'],
            'dia_chi' => ['required', 'string'],
        ]);

        if (! filter_var($request->input('email'), FILTER_VALIDATE_EMAIL)) {
            $account = json_decode(json_encode($this->data->customer($id)), true);

            return view('site.account.profile', [
                'account' => $account,
                'thongbao' => 'Vui lòng điền đầy đủ thông tin.',
            ]);
        }
        if (! preg_match('/^[a-zA-Z0-9_]+$/', (string) $request->input('user'))) {
            $account = json_decode(json_encode($this->data->customer($id)), true);

            return view('site.account.profile', [
                'account' => $account,
                'thongbao' => 'Tên người dùng không hợp lệ. Tên người dùng không được chứa khoảng trắng và dấu.',
            ]);
        }

        $this->data->updateCustomer(
            $id,
            (string) $request->input('user'),
            (string) $request->input('email'),
            (string) $request->input('phone'),
            (string) $request->input('dia_chi')
        );

        session(['user' => json_decode(json_encode($this->data->customer($id)), true)]);

        return view('site.account.profile', [
            'account' => session('user', []),
            'thongbao' => 'Sửa thành công ',
        ]);
    }

    public function changePassword(Request $request): View
    {
        $user = session('user', []);
        $id = (int) ($user['id'] ?? 0);
        abort_if($id === 0, 403);

        $error = null;
        if ($request->isMethod('post') && $request->filled('capnhat')) {
            $pass = (string) $request->input('pass', '');
            $new = (string) $request->input('passmoi', '');
            $new2 = (string) $request->input('passmoi1', '');
            $old = (string) ($this->data->currentPassword($id) ?? '');

            if ($pass === '' || $new === '' || $new2 === '') {
                $error = 'vui lòng không để trống';
            } elseif ($pass !== $old) {
                $error = 'Mật khẩu cũ không đúng';
            } elseif ($new !== $new2) {
                $error = 'Mật khẩu mới không trùng nhau';
            } else {
                $this->data->updatePassword($id, $new);
                $error = 'đổi mật khẩu thành công';
            }
        }

        return view('site.account.change-password', ['error' => $error]);
    }
}
