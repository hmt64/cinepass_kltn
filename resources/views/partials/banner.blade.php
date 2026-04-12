<section class="home-video-hero" aria-label="Video giới thiệu">
    <video
        class="home-video-hero__media"
        autoplay
        muted
        loop
        playsinline
        preload="metadata"
        src="{{ asset('site/video/goku.mp4') }}"
    ></video>
</section>
<style>
    .home-video-hero {
        width: 100%;
        background: #000;
    }
    .home-video-hero__media {
        display: block;
        width: 100%;
        height: 82vh;
        min-height: 580px;
        max-height: 960px;
        object-fit: contain;
        object-position: center center;
    }
    @media (max-width: 767px) {
        .home-video-hero__media {
            height: 58vh;
            min-height: 300px;
            max-height: none;
        }
    }
</style>
