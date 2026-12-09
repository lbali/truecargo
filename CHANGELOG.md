# Değişiklik Günlüğü

Bu proje [Semantic Versioning](https://semver.org/lang/tr/) kurallarını takip eder.

## [Yayınlanmamış]

### Düzeltilenler

- Yurtiçi, Aras ve PTT yanıt ayrıştırıcıları sonuç kodu olmayan ya da SOAP Fault içeren yanıtı artık başarılı saymıyor. Bu durumda `UNRECOGNIZED_RESPONSE` veya Fault kodu ile başarısız `ShipmentResponse` dönüyor.
- `XmlSerializer`, ad alanlı (`soap:` önekli) SOAP Fault'u yakalayıp `['Fault' => [...]]` olarak döndürüyor.
- `truecargo_shipments.reference_number` sütunu boş bırakılabilir oldu; `EloquentShipmentRepository::persist()` artık NOT NULL hatası vermiyor. İsteğe bağlı ikinci parametreyle referans numarası da yazılabiliyor.
- Yurtiçi ve PTT webhook doğrulaması boş kullanıcı adı veya şifreyle yapılandırıldığında isteği reddediyor.
- `WebhookController`, yapılandırılmamış `{carrier}` için 500 yerine 404 dönüyor.
- `LoggingCarrier` exception mesajını `SensitiveDataRedactor::redactString()` ile maskeleyerek logluyor.
- Yurtiçi `taxOfficeId` alanına vergi numarası yerine `Recipient::$taxOfficeId` gönderiliyor.
- `RetryCarrier` 4xx istemci hatalarını (408 ve 429 hariç) yeniden denemiyor.

## [0.1.0-beta] — 2026-04-17

### Eklenenler

- İlk beta sürüm
- **12 Sağlayıcı**: Yurtiçi Kargo, Aras Kargo, MNG Kargo, PTT Kargo, Sürat Kargo, HepsiJet, Trendyol Express, Sendeo, Kolay Gelsin, UPS, DHL, FedEx
- Framework-bağımsız çekirdek (PSR-18 HTTP, PSR-14 event, PSR-16 cache, PSR-3 log)
- Laravel köprüsü: `TrueCargoServiceProvider`, `TrueCargo` facade, config, migration
- OOP Tasarım Kalıpları:
  - Template Method — `AbstractCarrier`
  - Strategy — HashGenerator, Serializer, ResponseParser
  - Factory + Registry — `CarrierFactory`
  - Builder — `ShipmentRequestBuilder` (immutable, her method clone döner)
  - Adapter — ResponseParser'lar
  - Decorator — `LoggingCarrier`, `RetryCarrier`
  - Observer — PSR-14 plain readonly event DTO'ları
  - State — `ShipmentStateMachine`
  - Chain of Responsibility — `ValidationPipeline`
  - Value Object — `Address`, `Package`, `Money`, `Sender`, `Recipient`
  - Null Object — `NullShipmentRepository`
- Güvenlik:
  - Fail-closed webhook doğrulama (imza yoksa `return false`)
  - `SensitiveDataRedactor` — PII ve kimlik alanları maskeleme
  - Üretim ortamında SSL doğrulama zorunluluğu
  - Retry güvenliği — `createShipment` ASLA retry edilmez
- Ortak Serializer'lar — `JsonSerializer`, `XmlSerializer`, `FormSerializer`
- Eloquent `Shipment` model + `truecargo_shipments` migration
- `WebhookController` — birleşik webhook endpoint'i

### Bilinen Kısıtlamalar

- `getRate()` metodu henüz çoğu sağlayıcıda `UnsupportedOperationException` fırlatıyor
- Etiket PDF indirme yardımcı metotları yok (sadece URL)
- Çoklu paket gönderimi bazı sağlayıcılarda kümülatif metriklerle tek ana paket olarak gönderiliyor
