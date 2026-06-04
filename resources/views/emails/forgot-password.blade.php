<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CinePass — Mật khẩu mới</title>
<style>
  body { margin:0; padding:0; background:#f3f4f6; font-family:'Segoe UI',Arial,sans-serif; color:#1f2937; }
  .wrap { max-width:540px; margin:36px auto; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 4px 20px rgba(0,0,0,.08); }
  .header { background:#0f172a; padding:28px 32px 22px; text-align:center; }
  .header-logo { font-size:22px; font-weight:800; color:#facc15; letter-spacing:.04em; }
  .header-sub { font-size:13px; color:#94a3b8; margin-top:4px; }
  .body { padding:32px 36px 28px; }
  .greeting { font-size:16px; font-weight:600; color:#1e293b; margin-bottom:8px; }
  .intro { font-size:14px; color:#475569; line-height:1.65; margin-bottom:24px; }
  .pw-box { background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:20px 24px; text-align:center; margin-bottom:24px; }
  .pw-label { font-size:12px; color:#64748b; text-transform:uppercase; letter-spacing:.08em; margin-bottom:8px; }
  .pw-value { font-size:26px; font-weight:800; letter-spacing:.18em; color:#0f172a; font-family:'Courier New',monospace; }
  .note { font-size:13px; color:#64748b; line-height:1.6; border-left:3px solid #facc15; padding-left:12px; margin-bottom:24px; }
  .btn-wrap { text-align:center; margin-bottom:28px; }
  .btn { display:inline-block; background:#facc15; color:#1a1200; font-size:14px; font-weight:700; padding:12px 32px; border-radius:8px; text-decoration:none; }
  .footer { background:#f8fafc; padding:18px 32px; text-align:center; font-size:12px; color:#94a3b8; border-top:1px solid #f1f5f9; }
</style>
</head>
<body>
<div class="wrap">
  <div class="header">
    <div class="header-logo">🎬 CINEPASS</div>
    <div class="header-sub">Hệ thống đặt vé xem phim trực tuyến</div>
  </div>

  <div class="body">
    <p class="greeting">Xin chào{{ $customerName ? ', ' . $customerName : '' }}!</p>
    <p class="intro">
      Chúng tôi đã nhận được yêu cầu đặt lại mật khẩu cho tài khoản CinePass của bạn.
      Dưới đây là mật khẩu mới được cấp tự động:
    </p>

    <div class="pw-box">
      <div class="pw-label">Mật khẩu mới</div>
      <div class="pw-value">{{ $newPassword }}</div>
    </div>

    <p class="note">
      Sau khi đăng nhập thành công, bạn nên vào <strong>Đổi mật khẩu</strong> để cập nhật mật khẩu mới theo ý muốn.
      Vui lòng không chia sẻ mật khẩu này với bất kỳ ai.
    </p>

    <div class="btn-wrap">
      <a href="{{ route('account.login') }}" class="btn">Đăng nhập ngay</a>
    </div>
  </div>

  <div class="footer">
    Email này được gửi tự động từ hệ thống CinePass. Vui lòng không trả lời email này.<br>
    © {{ date('Y') }} CinePass — Trang bán vé số 1 Việt Nam
  </div>
</div>
</body>
</html>
