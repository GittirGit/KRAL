# PP-M1-012 — MariaDB entegrasyon fixture public_id uzunluğu

Kanıt: Run #199 gerçek MariaDB 10.5 testinde model fixture inserti `Data too long for column public_id` ile başarısız oldu. Test sabitleri CHAR(26) kolonuna 27-29 karakter gönderiyordu.

İş: users/models/quotes fixture public_id değerlerinin her birini tam 26 karakter yap; uygulama ID üretimini değiştirme. CI testinde public_id length kontrolü ekle ve MariaDB 10.5 run PASS doğrula.
