# PP-M3-003 — Medya kopyalama sırasında bütünlük doğrulaması

## Amaç
LocalPrivateStorage kaynak dosya hash'ini kopyalamadan önce alıyor. Kaynak dosya kopyalama sırasında değişirse hedef dosya hash'i metadata ile eşleşmeyebilir.

## Gereksinimler
1. Kaynak dosyanın başlangıç boyutu ve SHA-256 değerini al.
2. Geçici dosyaya bounded stream copy yap; hedef byte count ve hedef SHA-256 değerini yeniden hesapla.
3. Boyut/hash eşleşmezse temp dosyayı sil ve atomik rename yapma.
4. Final dosya sadece doğrulama sonrası rename ile görünür olsun.
5. Hata/yarım kopya cleanup testini ekle; dosya izinlerini private tut.
6. PHP 8.3 CI'de private storage integration testini çalıştır.
