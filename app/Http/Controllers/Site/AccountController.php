<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Mail\ForgotPasswordMail;
use App\Services\Site\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class AccountController extends Controller
{
    public function __construct(
        private AccountService $account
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

        $row = $this->account->findByCredentials($user, $pass);
        if (is_object($row) && (int) ($row->vai_tro ?? 1) === 0) {
            session(['user' => json_decode(json_encode($row), true)]);

            $intended = session('url.intended');
            if (is_string($intended) && str_contains($intended, '/booking/movies/')) {
                session()->flash('booking_login_ok', true);
            }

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
        if ($this->account->findByEmail((string) $email)) {
            return view('site.account.register', ['thongbao' => 'Email đã tồn tại!']);
        }

        $phoneDigits = preg_replace('/\D+/', '', (string) $phone) ?? '';
        if (strlen($phoneDigits) < 9 || strlen($phoneDigits) > 15) {
            return view('site.account.register', ['thongbao' => 'Số điện thoại không hợp lệ (9–15 chữ số).']);
        }

        $this->account->register((string) $email, (string) $username, (string) $pass, (string) $name, $phoneDigits, (string) $address);

        return redirect()
            ->route('account.login')
            ->with('register_success', 'Đăng ký thành công. Vui lòng đăng nhập.');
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
        $user = $this->account->find($id);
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
            $account = json_decode(json_encode($this->account->find($id)), true);

            return view('site.account.profile', [
                'account' => $account,
                'thongbao' => 'Vui lòng điền đầy đủ thông tin.',
            ]);
        }
        if (! preg_match('/^[a-zA-Z0-9_]+$/', (string) $request->input('user'))) {
            $account = json_decode(json_encode($this->account->find($id)), true);

            return view('site.account.profile', [
                'account' => $account,
                'thongbao' => 'Tên người dùng không hợp lệ. Tên người dùng không được chứa khoảng trắng và dấu.',
            ]);
        }

        $this->account->updateProfile(
            $id,
            (string) $request->input('user'),
            (string) $request->input('email'),
            (string) $request->input('phone'),
            (string) $request->input('dia_chi')
        );

        session(['user' => json_decode(json_encode($this->account->find($id)), true)]);

        return view('site.account.profile', [
            'account' => session('user', []),
            'thongbao' => 'Sửa thành công ',
        ]);
    }

    public function forgotPasswordForm(): View
    {
        return view('site.account.forgot-password');
    }

    public function forgotPassword(Request $request): View
    {
        $email = trim((string) $request->input('email', ''));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return view('site.account.forgot-password', [
                'error' => 'Vui lòng nhập địa chỉ email hợp lệ.',
            ]);
        }

        $customer = $this->account->findByEmail($email);

        if ($customer === null) {
            return view('site.account.forgot-password', [
                'error' => 'Email này chưa được đăng ký tài khoản. Vui lòng kiểm tra lại.',
            ]);
        }

        // Tạo mật khẩu ngẫu nhiên 10 ký tự (chữ + số)
        $newPassword = Str::random(6) . rand(10, 99);

        // Cập nhật mật khẩu mới vào CSDL (tự động hash bcrypt)
        $this->account->updatePassword((int) $customer->id, $newPassword);

        // Gửi email
        try {
            Mail::to($email)->send(new ForgotPasswordMail(
                customerName: (string) ($customer->name ?? ''),
                newPassword: $newPassword,
            ));
        } catch (Throwable) {
            return view('site.account.forgot-password', [
                'error' => 'Đã cập nhật mật khẩu nhưng không thể gửi email. Vui lòng liên hệ hỗ trợ.',
            ]);
        }

        return view('site.account.forgot-password', [
            'success' => "Mật khẩu mới đã được gửi tới {$email}. Vui lòng kiểm tra hộp thư (kể cả thư mục Spam).",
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
            $old = (string) ($this->account->currentPassword($id) ?? '');
            $oldMatches = false;
            try {
                $oldMatches = Hash::check($pass, $old);
            } catch (RuntimeException) {
                $oldMatches = false;
            }
            $oldMatches = $oldMatches || hash_equals($old, $pass);

            if ($pass === '' || $new === '' || $new2 === '') {
                $error = 'vui lòng không để trống';
            } elseif (! $oldMatches) {
                $error = 'Mật khẩu cũ không đúng';
            } elseif ($new !== $new2) {
                $error = 'Mật khẩu mới không trùng nhau';
            } else {
                $this->account->updatePassword($id, $new);
                $error = 'đổi mật khẩu thành công';
            }
        }

        return view('site.account.change-password', ['error' => $error]);
    }
}
