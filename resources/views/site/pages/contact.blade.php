@extends('layouts.site')

@section('title', 'Liên hệ')

@section('content')
    @php
        $phoneDisplay = '0762 830 014';
        $phoneTel = '0762830014';
        $zaloUrl = 'https://zalo.me/84762830014';
        $facebookUrl = 'https://www.facebook.com/hangocsang9999/';
        $addressLine = 'Số 12 Nguyễn Văn Bảo, Phường Hạnh Thông, Thành phố Hồ Chí Minh';
        $mapsEmbed = 'https://maps.google.com/maps?q='.rawurlencode('12 Nguyễn Văn Bảo, Phường Hạnh Thông, Thành phố Hồ Chí Minh, Việt Nam').'&z=16&ie=UTF8&iwloc=&output=embed';
    @endphp

    <div class="cp-page">
        <div class="container cp-page__inner">
            <header class="cp-page-header">
                <h1 class="cp-hero-title">Liên hệ</h1>
                <p class="cp-hero-sub">CinePass — hỗ trợ nhanh qua điện thoại, Zalo và Facebook</p>
            </header>

            <div class="cp-contact-wrap">
                <p class="cp-contact-lead">
                    Ghé rạp hoặc nhắn tin trực tiếp. Đội ngũ tư vấn sẵn sàng hỗ trợ đặt vé và thông tin suất chiếu.
                </p>

                <div class="cp-contact-grid">
                    <a class="cp-contact-tile" href="tel:{{ $phoneTel }}">
                        <span class="cp-contact-tile__icon cp-contact-tile__icon--phone" aria-hidden="true">
                            <i class="fa-solid fa-phone"></i>
                        </span>
                        <div>
                            <p class="cp-contact-tile__label">Điện thoại</p>
                            <p class="cp-contact-tile__value">{{ $phoneDisplay }}</p>
                            <p class="cp-contact-tile__hint">Bấm để gọi ngay</p>
                        </div>
                    </a>

                    <a class="cp-contact-tile" href="{{ $zaloUrl }}" target="_blank" rel="noopener noreferrer">
                        <span class="cp-contact-tile__icon cp-contact-tile__icon--zalo" aria-hidden="true">
                            <i class="fa-solid fa-comments"></i>
                        </span>
                        <div>
                            <p class="cp-contact-tile__label">Zalo</p>
                            <p class="cp-contact-tile__value">{{ $phoneDisplay }}</p>
                            <p class="cp-contact-tile__hint">Cùng số điện thoại — mở Zalo</p>
                        </div>
                    </a>

                    <a class="cp-contact-tile" href="{{ $facebookUrl }}" target="_blank" rel="noopener noreferrer">
                        <span class="cp-contact-tile__icon cp-contact-tile__icon--fb" aria-hidden="true">
                            <i class="fa-brands fa-facebook-f"></i>
                        </span>
                        <div>
                            <p class="cp-contact-tile__label">Facebook</p>
                            <p class="cp-contact-tile__value">Fanpage / trang cá nhân</p>
                            <p class="cp-contact-tile__hint">facebook.com/hangocsang9999</p>
                        </div>
                    </a>

                    <div class="cp-contact-tile cp-contact-tile--static">
                        <span class="cp-contact-tile__icon cp-contact-tile__icon--map" aria-hidden="true">
                            <i class="fa-solid fa-location-dot"></i>
                        </span>
                        <div>
                            <p class="cp-contact-tile__label">Địa chỉ rạp</p>
                            <p class="cp-contact-tile__value">{{ $addressLine }}</p>
                            <p class="cp-contact-tile__hint">Xem bản đồ bên dưới</p>
                        </div>
                    </div>
                </div>

                <div class="cp-map-card">
                    <div class="cp-map-card__head">Google Maps</div>
                    <div class="cp-map-card__frame">
                        <iframe
                            title="Bản đồ CinePass — {{ $addressLine }}"
                            src="{{ $mapsEmbed }}"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen
                        ></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
