@php($tracking = \App\Models\SiteSetting::getTrackingSettings())
@if(!empty($tracking['site_verification']))
    <meta name="google-site-verification" content="{{ $tracking['site_verification'] }}">
@endif
@if($tracking['enabled'] && !empty($tracking['gtm_id']))
    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer',@json($tracking['gtm_id']));</script>
    <!-- End Google Tag Manager -->
@endif
@if($tracking['enabled'] && !empty($tracking['ga4_id']))
    <!-- Google Analytics 4 (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($tracking['ga4_id']) }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', @json($tracking['ga4_id']));
    </script>
@endif
