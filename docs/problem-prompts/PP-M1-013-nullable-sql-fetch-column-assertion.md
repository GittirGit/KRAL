# PP-M1-013 — SQL NULL ile PDO fetchColumn false ayrımı

Kanıt: Run #208 atomic generation MariaDB testinde insufficient-credit işlemi doğru biçimde rollback oldu; test `SELECT used_at` sonucu SQL NULL döndürdüğü halde `fetchColumn() !== false` kontrolüyle yanlış alarm üretti. PDO fetchColumn null değerini false değil null döndürür.

Düzeltme: Kullanılmayan quote assertion'ında `fetchColumn() !== null` kullan; satır bulunmama durumunu ayrı kontrol et. Uygulama rollback davranışını değiştirme. MariaDB CI PASS ile doğrula.
