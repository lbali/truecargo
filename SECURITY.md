# Güvenlik Politikası

## Güvenlik Açığı Bildirme

TrueCargo'da bir güvenlik açığı bulursanız lütfen **kamuya açık issue AÇMAYIN**. Bunun yerine doğrudan özel bir yolla bildirin:

- **E-posta:** leventbali@gmail.com
- Konu satırı: `[GÜVENLİK] TrueCargo - <kısa özet>`

Bildiriminize şu bilgileri dahil etmeye çalışın:

- Açığın etkilediği sağlayıcı ve bileşen
- Yeniden üretme adımları (mümkünse minimal örnek)
- Potansiyel etki ve sömürü senaryosu
- Varsa önerilen düzeltme

Tüm makul bildirimlere 72 saat içinde geri dönüş yapılır.

## Güvenlik Uygulamaları

TrueCargo aşağıdaki güvenlik ilkelerini benimser:

### 1. Fail-Closed Webhook Doğrulama

Bir sağlayıcının webhook'u için hash/imza mekanizması tanımlı değilse veya gizli anahtar eksikse `validateWebhookPayload()` metodu `true` DÖNMEZ — fallback yoktur.

### 2. Hassas Veri Maskeleme

Log, event ve veritabanı yazımları öncesinde `SensitiveDataRedactor` aşağıdaki türden alanları maskeler:

- Kimlik doğrulama: `api_key`, `secret`, `token`, `password`, `signature`, `hmac`
- PII: `national_id`, `tc_kimlik`, `phone`, `email`, `address`
- ValueObject'ler `__debugInfo()` ile PII maskeler, `__serialize()` ile serileştirmeyi engeller

### 3. IP Allowlist

Webhook rotaları için `truecargo.webhook.allowed_ips` ayarı üzerinden IP allowlist middleware **üretim ortamında şiddetle tavsiye edilir**.

### 4. SSL Doğrulama

Üretim ortamında `verify_ssl = false` ayarı runtime'da exception fırlatır. Geliştirme dışında SSL doğrulaması asla devre dışı bırakılamaz.

### 5. Retry Güvenliği

`RetryCarrier` idempotent olmayan işlemleri (`createShipment`, `cancelShipment`) YENİDEN DENEMEZ. Yalnızca `track` ve `getRate` güvenle retry edilir.

### 6. Exception Bilgi Sızıntısı

Exception mesajlarında ham API yanıtı **200 karaktere** kırpılır — tam yanıt yalnızca yapısal log'larda tutulur.

## Desteklenen Sürümler

| Sürüm       | Güvenlik Güncellemeleri |
| :---------- | :---------------------- |
| 0.x (beta)  | ✅ En son yayın          |
| < 0.1       | ❌                      |

## Teşekkürler

Sorumlu bildirim yapan güvenlik araştırmacılarına açık teşekkürler CHANGELOG'da yer alır (rızası dahilinde).
