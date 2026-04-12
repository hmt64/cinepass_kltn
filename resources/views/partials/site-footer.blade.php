<style>
    @import url('https://fonts.googleapis.com/css2?family=Oswald:wght@500;700&family=Roboto:wght@300;400;500;700&display=swap');

    .footer-wrapper {
        background: linear-gradient(90deg, #4e2285 0%, #3b5695 100%);
        padding: 50px 0 30px 0;
        font-family: 'Roboto', sans-serif;
        color: #ffffff;
        border-top: 2px solid #fcee21;
    }

    .footer-col { margin-bottom: 30px; }

    .footer-brand {
        font-family: 'Oswald', sans-serif; font-size: 36px; font-weight: bold;
        color: #ffffff; margin-bottom: 5px; line-height: 1;
    }
    .footer-brand span { color: #fcee21; }

    .footer-slogan { font-size: 13px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 20px; color: #e0e0e0; }

    .btn-cine-group { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }

    .btn-cine-primary {
        background-color: #fcee21; color: #000000; font-family: 'Oswald', sans-serif; font-weight: bold;
        text-transform: uppercase; padding: 8px 20px; border-radius: 4px; text-decoration: none !important;
        font-size: 16px; transition: 0.3s; border: 2px solid #fcee21;
    }
    .btn-cine-primary:hover { background-color: #ffffff; border-color: #ffffff; }

    .btn-cine-outline {
        background-color: transparent; color: #fcee21; font-family: 'Oswald', sans-serif; font-weight: bold;
        text-transform: uppercase; padding: 8px 20px; border-radius: 4px; text-decoration: none !important;
        font-size: 16px; transition: 0.3s; border: 2px solid #6b52a3;
    }
    .btn-cine-outline:hover { border-color: #fcee21; color: #ffffff; }

    .cine-social { display: flex; gap: 15px; margin-bottom: 20px; }
    .cine-social a { color: #ffffff; font-size: 18px; transition: 0.3s; }
    .cine-social a:hover { color: #fcee21; }

    .footer-heading {
        font-family: 'Oswald', sans-serif; font-size: 18px; text-transform: uppercase;
        color: #ffffff; margin-bottom: 15px; margin-top: 20px;
    }
    .footer-heading.first { margin-top: 0; }

    .footer-nav-list { list-style: none; padding: 0; margin: 0; }
    .footer-nav-list li { margin-bottom: 12px; }
    .footer-nav-list a { color: #d1d5db; text-decoration: none; font-size: 14px; transition: 0.3s; }
    .footer-nav-list a:hover { color: #fcee21; padding-left: 5px; }

    .copy {
        text-align: center; font-size: 13px; color: #9ca3af;
        border-top: 1px solid rgba(255, 255, 255, 0.1); padding-top: 20px; margin-top: 20px;
    }

    .overlay {
        background: rgba(15, 23, 42, 0.85) !important;
        backdrop-filter: blur(8px);
    }

    .login {
        background: linear-gradient(135deg, #4e2285 0%, #3b5695 100%);
        padding: 40px; border-radius: 12px; box-shadow: 0 20px 50px rgba(0,0,0,0.6);
        border: 1px solid rgba(252, 238, 33, 0.3); margin-top: 10vh; position: relative;
    }

    .overlay-close {
        position: absolute; top: -40px; right: 0; background: transparent; color: #fcee21;
        border: none; font-size: 16px; font-family: 'Oswald', sans-serif; text-transform: uppercase;
        cursor: pointer; transition: 0.3s;
    }
    .overlay-close:hover { color: #ffffff; }

    .login__title {
        font-family: 'Oswald', sans-serif; font-size: 32px; color: #fcee21; text-transform: uppercase;
        text-align: center; margin-bottom: 25px; line-height: 1.2;
    }

    .login-edition { font-family: 'Roboto', sans-serif; font-size: 14px; color: #e0e0e0; text-transform: none; }

    .login .social { justify-content: center; margin-bottom: 20px; display: flex; gap: 12px; }

    .social__variant {
        display: flex; justify-content: center; align-items: center;
        width: 40px; height: 40px; border-radius: 50%;
        background: rgba(255,255,255,0.1); color: #fff !important; transition: 0.3s; text-decoration: none;
    }
    .social__variant:hover { background: #fcee21; color: #000 !important; transform: translateY(-3px); }

    .login__tracker { text-align: center; color: #d1d5db; font-size: 14px; margin-bottom: 20px; position: relative; }
    .login__tracker::before, .login__tracker::after { content: ""; position: absolute; top: 50%; width: 35%; height: 1px; background: rgba(255, 255, 255, 0.2); }
    .login__tracker::before { left: 0; } .login__tracker::after { right: 0; }

    .login__input {
        width: 100%; background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2);
        padding: 12px 15px; border-radius: 6px; color: #fff; margin-bottom: 15px; font-family: 'Roboto', sans-serif; transition: 0.3s;
    }
    .login__input:focus { border-color: #fcee21; outline: none; background: rgba(255, 255, 255, 0.15); }

    .login__control { margin-top: 25px; text-align: center; }
    .btn-login-submit {
        width: 100%; background: #fcee21; color: #000; font-family: 'Oswald', sans-serif; font-weight: bold;
        text-transform: uppercase; border: none; padding: 12px; border-radius: 4px; font-size: 18px; transition: 0.3s; cursor: pointer;
    }
    .btn-login-submit:hover { background: #ffffff; }

    .form__tracker { display: block; margin-top: 15px; color: #e0e0e0 !important; transition: 0.3s; }
    .form__tracker:hover { color: #fcee21 !important; }

    .overlay-banner {
        background: rgba(0, 0, 0, 0.85);
        backdrop-filter: blur(5px);
        position: fixed; top: 0; left: 0; width: 100%; height: 100%;
        z-index: 999999 !important;
        display: none;
        align-items: center;
        justify-content: center;
    }

    .cinema-banner-modal {
        background-color: #242442;
        width: 90%;
        max-width: 500px;
        border-radius: 12px;
        overflow: hidden;
        position: relative;
        box-shadow: 0 20px 50px rgba(0,0,0,0.8);
        border: 1px solid #fcee21;
        animation: popIn 0.3s ease-out forwards;
    }

    @keyframes popIn {
        from { transform: scale(0.8); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }

    .banner-close-btn {
        position: absolute; top: 15px; right: 15px;
        background: rgba(0, 0, 0, 0.6); color: #fff; border: 2px solid #fff;
        width: 30px; height: 30px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center; font-size: 14px;
        cursor: pointer; z-index: 10; transition: 0.3s;
    }
    .banner-close-btn:hover { background: #fcee21; color: #000; border-color: #fcee21; }

    .cinema-banner-img { width: 100%; height: 250px; background-color: #000; }
    .cinema-banner-img img { width: 100%; height: 100%; object-fit: cover; }

    .cinema-banner-content { padding: 25px 30px 30px; font-family: 'Roboto', sans-serif; }
    .cinema-banner-title {
        font-family: 'Oswald', sans-serif; font-size: 26px; font-weight: 700;
        color: #fcee21; text-transform: uppercase; margin-top: 0; margin-bottom: 25px; text-align: center;
    }

    .cinema-banner-details p {
        margin-top: 0; margin-bottom: 15px; font-size: 15px; display: flex; align-items: center; gap: 15px;
        border-bottom: 1px dashed rgba(255, 255, 255, 0.2); padding-bottom: 15px; color: #8c8c9e;
    }
    .cinema-banner-details p:last-child { border-bottom: none; margin-bottom: 25px; }
    .cinema-banner-details i { color: #fcee21; font-size: 18px; width: 20px; text-align: center; }

    .btn-banner-book {
        display: block; width: 100%; background: #fcee21; color: #000; font-family: 'Oswald', sans-serif;
        font-size: 18px; font-weight: bold; text-transform: uppercase; text-align: center; padding: 12px;
        border-radius: 6px; text-decoration: none !important; transition: 0.3s;
    }
    .btn-banner-book:hover { background: #ffffff; color: #000; }
</style>

<footer class="footer-wrapper">
    <section class="container">
        <div class="row">
            <div class="col-xs-12 col-md-3 footer-col">
                <div class="footer-brand"><i class="fa fa-star" style="color:#fcee21;"></i> CINEPASS</div>
                <div class="footer-slogan">Be Happy, Be A Star</div>

                <div class="btn-cine-group">
                    <a href="{{ route('movies.now-showing') }}" class="btn-cine-primary">ĐẶT VÉ</a>
                    <a href="#" class="btn-cine-outline">ĐẶT BẮP NƯỚC</a>
                </div>

                <div class="cine-social">
                    <a href="#"><i class="fa fa-facebook"></i></a>
                    <a href="#"><i class="fa fa-youtube-play"></i></a>
                    <a href="#"><i class="fa fa-ticket"></i></a>
                    <a href="#"><i class="fa fa-comment"></i></a>
                </div>
            </div>

            <div class="col-xs-6 col-md-2 footer-col">
                <h4 class="footer-heading first">TÀI KHOẢN</h4>
                <ul class="footer-nav-list">
                    <li><a href="{{ route('account.login') }}">Đăng nhập</a></li>
                    <li><a href="{{ route('account.register') }}">Đăng ký</a></li>
                    <li><a href="{{ route('tickets.index') }}">Vé đã mua</a></li>
                </ul>

                <h4 class="footer-heading">XEM PHIM</h4>
                <ul class="footer-nav-list">
                    <li><a href="{{ route('movies.now-showing') }}">Phim đang chiếu</a></li>
                    <li><a href="{{ route('movies.coming-soon') }}">Phim sắp chiếu</a></li>
                    <li><a href="{{ route('movies.index') }}">Danh sách phim</a></li>
                </ul>
            </div>

            <div class="col-xs-6 col-md-2 footer-col">
                <h4 class="footer-heading first">THUÊ SỰ KIỆN</h4>
                <ul class="footer-nav-list">
                    <li><a href="#">Thuê rạp</a></li>
                    <li><a href="#">Các loại hình cho thuê khác</a></li>
                </ul>

                <h4 class="footer-heading">CINEPASS</h4>
                <ul class="footer-nav-list">
                    <li><a href="#">Giới thiệu</a></li>
                    <li><a href="{{ route('pages.contact') }}">Liên hệ</a></li>
                    <li><a href="#">Tuyển dụng</a></li>
                </ul>
            </div>

            <div class="col-xs-6 col-md-2 footer-col">
                <h4 class="footer-heading first">DỊCH VỤ KHÁC</h4>
                <ul class="footer-nav-list">
                    <li><a href="#">Nhà hàng</a></li>
                    <li><a href="#">Kidzone</a></li>
                    <li><a href="#">Bowling</a></li>
                    <li><a href="#">Billiards</a></li>
                    <li><a href="#">Gym</a></li>
                    <li><a href="#">Nhà hát Opera</a></li>
                    <li><a href="#">Coffee</a></li>
                </ul>
            </div>

            <div class="col-xs-6 col-md-3 footer-col">
                <h4 class="footer-heading first">HỆ THỐNG RẠP</h4>
                <ul class="footer-nav-list">
                    <li><a href="{{ route('pages.cinemas') }}">Tất cả hệ thống rạp</a></li>
                    <li><a href="#" class="show-cinema-banner" data-name="CINEPASS PARKCITY HÀ NỘI" data-address="Tầng 4, TTTM ParkCity, Lê Trọng Tấn, Hà Đông, HN" data-phone="1900 1234 56" data-time="08:00 - 23:30" data-banner="https://images.unsplash.com/photo-1517604931442-7e0c8ed2963c?q=80&amp;w=800&amp;auto=format&amp;fit=crop">CinePass Parkcity Hà Nội</a></li>
                    <li><a href="#" class="show-cinema-banner" data-name="CINEPASS QUỐC THANH (TP.HCM)" data-address="271 Nguyễn Trãi, Q.1, TP.HCM" data-phone="1900 1234 57" data-time="07:30 - 24:00" data-banner="https://images.unsplash.com/photo-1489599849927-2ee91cede3ba?q=80&amp;w=800&amp;auto=format&amp;fit=crop">CinePass Quốc Thanh (TP.HCM)</a></li>
                    <li><a href="#" class="show-cinema-banner" data-name="CINEPASS HAI BÀ TRƯNG (TP.HCM)" data-address="135 Hai Bà Trưng, Q.1, TP.HCM" data-phone="1900 1234 58" data-time="08:00 - 23:00" data-banner="https://images.unsplash.com/photo-1536440136628-849c177e76a1?q=80&amp;w=800&amp;auto=format&amp;fit=crop">CinePass Hai Bà Trưng (TP.HCM)</a></li>
                    <li><a href="#" class="show-cinema-banner" data-name="CINEPASS SINH VIÊN (TP.HCM)" data-address="Làng Đại Học Quốc Gia, Thủ Đức, TP.HCM" data-phone="1900 1234 59" data-time="08:00 - 22:30" data-banner="https://images.unsplash.com/photo-1598899134739-24c46f58b8c0?q=80&amp;w=800&amp;auto=format&amp;fit=crop">CinePass Sinh Viên (TP.HCM)</a></li>
                </ul>
            </div>
        </div>
        <div class="row">
            <div class="col-xs-12">
                <p class="copy">© 2026 CinePass. All rights reserved. Done by Ngoc Sang</p>
            </div>
        </div>
    </section>
</footer>

{{-- Nằm ngoài <footer> nhưng cùng partial: tránh view riêng partials.site-footer-overlays bị thiếu khi deploy --}}
<div class="overlay overlay-hugeinc">
    <section class="container">
        <div class="col-sm-6 col-md-4 col-sm-offset-3 col-md-offset-4">
            <div style="position: relative;">
                <button type="button" class="overlay-close"><i class="fa fa-times"></i> Close</button>
                <form id="login-form" class="login" method="get" novalidate="">
                    <p class="login__title">ĐĂNG NHẬP <br><span class="login-edition">Chào mừng đến với CinePass</span></p>

                    <div class="social">
                        <a href="#" class="social__variant"><i class="fa fa-facebook"></i></a>
                        <a href="#" class="social__variant"><i class="fa fa-google"></i></a>
                    </div>

                    <p class="login__tracker">Hoặc đăng nhập bằng Email</p>

                    <div class="field-wrap">
                        <input type="email" placeholder="Email" name="user-email" class="login__input" required>
                        <input type="password" placeholder="Password" name="user-password" class="login__input" required>

                        <div style="display: flex; align-items: center; gap: 8px; margin-top: 10px;">
                            <input type="checkbox" id="informed" class="login__check styled">
                            <label for="informed" style="color:#d1d5db; font-weight:normal; cursor:pointer; margin:0;">Nhớ mật khẩu</label>
                        </div>
                    </div>

                    <div class="login__control">
                        <button type="submit" class="btn-login-submit">ĐĂNG NHẬP</button>
                        <a href="#" class="form__tracker">Quên mật khẩu?</a>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div>

<div class="overlay-banner" id="bannerPopup">
    <div class="cinema-banner-modal">
        <button type="button" class="banner-close-btn" id="closeBannerBtn"><i class="fa fa-times"></i></button>
        <div class="cinema-banner-img"><img id="banner-img" src="" alt="Cinema Banner"></div>
        <div class="cinema-banner-content">
            <h3 class="cinema-banner-title" id="banner-name">TÊN RẠP</h3>
            <div class="cinema-banner-details">
                <p><i class="fa fa-map-marker"></i> <span id="banner-address">...</span></p>
                <p><i class="fa fa-phone"></i> <span id="banner-phone">...</span></p>
                <p><i class="fa fa-clock-o"></i> <span id="banner-time">...</span></p>
            </div>
            <a href="{{ route('movies.now-showing') }}" class="btn-banner-book">ĐẶT VÉ RẠP NÀY</a>
        </div>
    </div>
</div>
