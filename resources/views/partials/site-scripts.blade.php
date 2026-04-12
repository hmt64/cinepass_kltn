<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
<script src="{{ asset('site/js/external/jquery-migrate-1.2.1.min.js') }}"></script>
<script src="https://netdna.bootstrapcdn.com/bootstrap/3.0.2/js/bootstrap.min.js"></script>
<script type="text/javascript" src="{{ asset('site/rs-plugin/js/jquery.themepunch.plugins.min.js') }}"></script>
<script type="text/javascript" src="{{ asset('site/rs-plugin/js/jquery.themepunch.revolution.min.js') }}"></script>
<script src="{{ asset('site/js/external/infobox.js') }}"></script>
<script src="{{ asset('site/js/jquery.mobile.menu.js') }}"></script>
<script src="{{ asset('site/js/external/jquery.selectbox-0.2.min.js') }}"></script>
<script src="{{ asset('site/js/external/jquery.raty.js') }}"></script>
<script src="{{ asset('site/js/external/form-element.js') }}"></script>
<script src="{{ asset('site/js/form.js') }}"></script>
<script src="{{ asset('site/js/custom.js') }}"></script>
<script src="{{ asset('site/login-ui2/login-ui2/js/common.js') }}"></script>

<script type="text/javascript">
    $(document).ready(function () {
        try {
            if (typeof init_Home === 'function' && $('.banner').length) {
                init_Home();
            }
        } catch (e) {
            console.warn('init_Home:', e);
        }
    });

    document.addEventListener('click', function (e) {
        var cinemaLink = e.target.closest('.show-cinema-banner');
        if (cinemaLink) {
            e.preventDefault();
            var name = cinemaLink.getAttribute('data-name');
            var address = cinemaLink.getAttribute('data-address');
            var phone = cinemaLink.getAttribute('data-phone');
            var time = cinemaLink.getAttribute('data-time');
            var bannerSrc = cinemaLink.getAttribute('data-banner');
            var elName = document.getElementById('banner-name');
            if (!elName) return;
            document.getElementById('banner-name').innerText = name;
            document.getElementById('banner-address').innerText = address;
            document.getElementById('banner-phone').innerText = phone;
            document.getElementById('banner-time').innerText = time;
            document.getElementById('banner-img').setAttribute('src', bannerSrc);
            document.getElementById('bannerPopup').style.display = 'flex';
        }
        var closeBtn = e.target.closest('.banner-close-btn');
        if (closeBtn) {
            var p = document.getElementById('bannerPopup');
            if (p) p.style.display = 'none';
        }
        if (e.target.id === 'bannerPopup') {
            e.target.style.display = 'none';
        }
    });
</script>
