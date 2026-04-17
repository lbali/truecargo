# Katkıda Bulunma Kılavuzu

TrueCargo'ya katkıda bulunmak için teşekkürler! Bu belge katkı sürecini ve beklentileri özetler.

## Geliştirme Ortamı

```bash
git clone https://github.com/lbali/truecargo.git
cd truecargo
composer install
```

## Kod Standartları

- **PHP 8.2+** gereksinimleri: `declare(strict_types=1);` zorunludur
- **Pint** (Laravel preset) ile biçimlendirme: `composer lint`
- **PHPStan seviye 8** — sıfır hata hedefi: `composer analyse`
- **PHPUnit** testleri yeşil olmalı: `composer test`
- Tek komutla hepsi: `composer check`

## Yeni Sağlayıcı Eklemek

1. `src/Carriers/YeniSaglayici/` altında 3 dosya oluşturun:
   - `YeniSaglayiciCarrier.php` — `AbstractCarrier` uzantısı, `WebhookInterface` implementasyonu
   - `YeniSaglayiciHashGenerator.php` — `HashGeneratorInterface`
   - `YeniSaglayiciResponseParser.php` — `ResponseParserInterface`
2. `src/Enums/Carrier.php` enum'una yeni case ekleyin
3. `src/Factory/CarrierFactory.php`'nin `ensureDefaultsRegistered()` metoduna kaydı ekleyin
4. `config/truecargo.php`'ye örnek ayar bloku ekleyin
5. **Testler**:
   - `tests/Unit/Carriers/YeniSaglayici/ResponseParserTest.php` — başarılı/başarısız/webhook senaryoları
   - `tests/Unit/Carriers/YeniSaglayici/HashGeneratorTest.php` — deterministik çıktı + doğrulama
   - `tests/Fixtures/YeniSaglayici/` — gerçek API yanıtları (hassas veriler maskelenmiş)
6. README'deki özellik matrisini güncelleyin

## Sağlayıcıya Özel Serializer Kullanmayın

Ortak `src/Serializers/{Json,Xml,Form}Serializer.php` sınıfları yeterlidir. Özel bir serializer gerçekten gerekiyorsa PR'da gerekçe sunun.

## Güvenlik Kuralları

- Webhook doğrulaması sırasında hash yoksa `return false` — fallback YOK
- `createShipment()` retry yapılmaz — idempotent değildir
- PII ve kimlik alanları maskelenmeli — `__debugInfo()` kullanın
- Exception mesajlarında ham yanıtı 200 karaktere kırpın

## Commit Mesajları

Türkçe yazın, kısa ve net olsun. Örnekler:

- `Yurtiçi Kargo SOAP action header'ı düzelt`
- `Aras ResponseParser: teslim tarihi boş olabilir`
- `composer.json: psr/simple-cache v3 sürümüne çıkar`

## Pull Request Süreci

1. Branch adı: `feature/...`, `fix/...`, `docs/...`
2. PR başlığı Türkçe
3. PR açıklaması:
   - Ne eklendi/değişti
   - Neden (motivasyon / bağlam)
   - Nasıl test edildi
4. `composer check` yeşil olmalı
5. README/CHANGELOG güncellemelerini unutmayın

## Davranış Kuralları

Saygılı ve yapıcı olun. Teknik eleştiri kişisel olmaz. Farklı görüşlere açık olun, tartışmaları kanıt ve referans üzerinden yürütün.
