<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập quản trị — CinePass</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Roboto:400,500,700">
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #0f172a; font-family: Roboto, sans-serif; color: #e2e8f0; }
        .box { width: 100%; max-width: 400px; padding: 32px; background: #1e293b; border-radius: 16px; border: 1px solid #334155; }
        h1 { margin: 0 0 20px; font-size: 1.35rem; color: #facc15; }
        label { display: block; margin-bottom: 6px; font-size: 13px; color: #94a3b8; }
        input { width: 100%; box-sizing: border-box; padding: 12px; border-radius: 8px; border: 1px solid #475569; background: #0f172a; color: #f8fafc; margin-bottom: 16px; }
        button { width: 100%; padding: 12px; border: none; border-radius: 8px; background: #facc15; color: #0f172a; font-weight: 700; cursor: pointer; font-size: 15px; }
        .err { color: #fca5a5; margin-bottom: 14px; font-size: 14px; }
        a { color: #facc15; font-size: 13px; }
    </style>
</head>
<body>
<div class="box">
    <h1>Quản trị CinePass</h1>
    @isset($error)
        <p class="err">{{ $error }}</p>
    @endisset
    <form method="post" action="{{ route('admin.login.submit') }}">
        @csrf
        <label for="user">Tài khoản</label>
        <input id="user" type="text" name="user" value="{{ old('user') }}" required autocomplete="username">
        <label for="pass">Mật khẩu</label>
        <input id="pass" type="password" name="pass" required autocomplete="current-password">
        <button type="submit">Đăng nhập</button>
    </form>
    <p style="margin-top:20px;text-align:center;"><a href="{{ route('home') }}">← Về trang chủ</a></p>
</div>
</body>
</html>
