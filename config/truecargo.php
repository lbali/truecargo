<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Varsayılan Sağlayıcı
    |--------------------------------------------------------------------------
    |
    | Uygulama genelinde kullanılacak varsayılan kargo sağlayıcısı. Aşağıdaki
    | "carriers" dizisinde tanımlı bir ayar adı olmalıdır.
    */

    'default' => env('TRUECARGO_DEFAULT', 'yurtici'),

    /*
    |--------------------------------------------------------------------------
    | HTTP İstemci Ayarları
    |--------------------------------------------------------------------------
    */

    'http_timeout' => (int) env('TRUECARGO_HTTP_TIMEOUT', 30),
    'verify_ssl' => (bool) env('TRUECARGO_VERIFY_SSL', true),

    /*
    |--------------------------------------------------------------------------
    | Gönderi Log'laması
    |--------------------------------------------------------------------------
    |
    | Eloquent tabanlı depoyu etkinleştirir. false ise NullShipmentRepository
    | kullanılır (hiçbir şey yazılmaz).
    */

    'shipment_logging' => (bool) env('TRUECARGO_SHIPMENT_LOGGING', true),

    /*
    |--------------------------------------------------------------------------
    | Ham Yanıt Saklama Güvenliği
    |--------------------------------------------------------------------------
    |
    | `mask_raw_response` true ise raw_response sütununa yazmadan önce
    | SensitiveDataRedactor devreye girer (PII ve kimlik alanları maskelenir).
    | `store_raw_response` false ise raw_response hiç yazılmaz — en katı seçenek.
    */

    'mask_raw_response' => (bool) env('TRUECARGO_MASK_RAW_RESPONSE', true),
    'store_raw_response' => (bool) env('TRUECARGO_STORE_RAW_RESPONSE', true),

    /*
    |--------------------------------------------------------------------------
    | Webhook Güvenliği
    |--------------------------------------------------------------------------
    */

    'webhook' => [
        'prefix' => env('TRUECARGO_WEBHOOK_PREFIX', 'truecargo/webhook'),
        'middleware' => ['api'],
        'allowed_ips' => array_filter(explode(',', (string) env('TRUECARGO_ALLOWED_IPS', ''))),
    ],

    /*
    |--------------------------------------------------------------------------
    | Global Log / Retry Varsayılanları
    |--------------------------------------------------------------------------
    */

    'logging' => (bool) env('TRUECARGO_LOGGING', false),

    /*
    |--------------------------------------------------------------------------
    | Sağlayıcı Ayarları
    |--------------------------------------------------------------------------
    |
    | Her anahtar bir sağlayıcı örneğidir. Aynı sağlayıcının farklı
    | hesaplarını birden çok anahtar altında tanımlayabilirsiniz.
    | "driver" alanı hangi sürücünün kullanılacağını belirler.
    */

    'carriers' => [

        'yurtici' => [
            'driver' => 'yurtici',
            'endpoint' => env('TRUECARGO_YURTICI_ENDPOINT', 'https://webservices.yurticikargo.com/KObisunum/wsShippingOrder.asmx'),
            'username' => env('TRUECARGO_YURTICI_USERNAME', ''),
            'password' => env('TRUECARGO_YURTICI_PASSWORD', ''),
            'language' => 'TR',
            'webhook_user' => env('TRUECARGO_YURTICI_WEBHOOK_USER'),
            'webhook_password' => env('TRUECARGO_YURTICI_WEBHOOK_PASSWORD'),
            'logging' => true,
            'retry' => true,
        ],

        'aras' => [
            'driver' => 'aras',
            'endpoint' => env('TRUECARGO_ARAS_ENDPOINT', 'https://customerservices.araskargo.com.tr/arascargoservice.asmx'),
            'username' => env('TRUECARGO_ARAS_USERNAME', ''),
            'password' => env('TRUECARGO_ARAS_PASSWORD', ''),
            'customer_code' => env('TRUECARGO_ARAS_CUSTOMER_CODE', ''),
            'webhook_secret' => env('TRUECARGO_ARAS_WEBHOOK_SECRET'),
            'logging' => true,
            'retry' => true,
        ],

        'mng' => [
            'driver' => 'mng',
            'endpoint' => env('TRUECARGO_MNG_ENDPOINT', 'https://mngapi.mngkargo.com.tr/mngapi/api/shipments'),
            'api_key' => env('TRUECARGO_MNG_API_KEY', ''),
            'api_secret' => env('TRUECARGO_MNG_API_SECRET', ''),
            'customer_number' => env('TRUECARGO_MNG_CUSTOMER_NUMBER', ''),
            'logging' => true,
            'retry' => true,
        ],

        'ptt' => [
            'driver' => 'ptt',
            'endpoint' => env('TRUECARGO_PTT_ENDPOINT', 'https://epttavmservis.ptt.gov.tr/service.asmx'),
            'username' => env('TRUECARGO_PTT_USERNAME', ''),
            'password' => env('TRUECARGO_PTT_PASSWORD', ''),
        ],

        'surat' => [
            'driver' => 'surat',
            'endpoint' => env('TRUECARGO_SURAT_ENDPOINT', 'https://kurumsalapi.suratkargo.com.tr/Services.svc'),
            'username' => env('TRUECARGO_SURAT_USERNAME', ''),
            'password' => env('TRUECARGO_SURAT_PASSWORD', ''),
            'customer_id' => env('TRUECARGO_SURAT_CUSTOMER_ID', ''),
        ],

        'hepsijet' => [
            'driver' => 'hepsijet',
            'endpoint' => env('TRUECARGO_HEPSIJET_ENDPOINT', 'https://open-api.hepsijet.com'),
            'api_key' => env('TRUECARGO_HEPSIJET_API_KEY', ''),
            'merchant_id' => env('TRUECARGO_HEPSIJET_MERCHANT_ID', ''),
        ],

        'trendyolexpress' => [
            'driver' => 'trendyolexpress',
            'endpoint' => env('TRUECARGO_TRENDYOL_ENDPOINT', 'https://api.trendyol.com/integration/delivery'),
            'api_key' => env('TRUECARGO_TRENDYOL_API_KEY', ''),
            'api_secret' => env('TRUECARGO_TRENDYOL_API_SECRET', ''),
            'supplier_id' => env('TRUECARGO_TRENDYOL_SUPPLIER_ID', ''),
        ],

        'sendeo' => [
            'driver' => 'sendeo',
            'endpoint' => env('TRUECARGO_SENDEO_ENDPOINT', 'https://api.sendeo.com.tr'),
            'api_key' => env('TRUECARGO_SENDEO_API_KEY', ''),
            'api_secret' => env('TRUECARGO_SENDEO_API_SECRET', ''),
        ],

        'kolaygelsin' => [
            'driver' => 'kolaygelsin',
            'endpoint' => env('TRUECARGO_KG_ENDPOINT', 'https://api.kolaygelsin.com'),
            'api_key' => env('TRUECARGO_KG_API_KEY', ''),
        ],

        'ups' => [
            'driver' => 'ups',
            'endpoint' => env('TRUECARGO_UPS_ENDPOINT', 'https://onlinetools.ups.com/rest'),
            'api_key' => env('TRUECARGO_UPS_API_KEY', ''),
            'username' => env('TRUECARGO_UPS_USERNAME', ''),
            'password' => env('TRUECARGO_UPS_PASSWORD', ''),
            'account_number' => env('TRUECARGO_UPS_ACCOUNT_NUMBER', ''),
        ],

        'dhl' => [
            'driver' => 'dhl',
            'endpoint' => env('TRUECARGO_DHL_ENDPOINT', 'https://api-mock.dhl.com/mydhlapi'),
            'api_key' => env('TRUECARGO_DHL_API_KEY', ''),
            'api_secret' => env('TRUECARGO_DHL_API_SECRET', ''),
            'account_number' => env('TRUECARGO_DHL_ACCOUNT_NUMBER', ''),
        ],

        'fedex' => [
            'driver' => 'fedex',
            'endpoint' => env('TRUECARGO_FEDEX_ENDPOINT', 'https://apis.fedex.com'),
            'api_key' => env('TRUECARGO_FEDEX_API_KEY', ''),
            'api_secret' => env('TRUECARGO_FEDEX_API_SECRET', ''),
            'account_number' => env('TRUECARGO_FEDEX_ACCOUNT_NUMBER', ''),
        ],

    ],

];
