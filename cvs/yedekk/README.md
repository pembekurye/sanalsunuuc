
# Chrome ↔ Python (Flask) Entegrasyonu

## Kurulum
1) Python tarafı
   ```bash
   pip install -r requirements.txt
   python server.py
   ```
   Çalışınca http://127.0.0.1:5000/ üzerinde ayakta olur.

2) Chrome uzantısı
   - Chrome > Extensions > Developer Mode ON
   - Load unpacked > bu klasörü seç

## Kullanım
- Herhangi bir sayfadayken uzantı ikonuna tıkla.
- "Sayfayı Oku & Python'a Gönder" butonuna bas.
- Python HTML'i işler ve `output.csv`, `tel-out.csv` dosyalarına yazar.
- Popup'ta JSON sonucu görürsün.

## Notlar
- `manifest.json` içine `host_permissions` olarak `http://127.0.0.1:5000/*` eklendi.
- CORS: Chrome extension'dan `fetch` için bu izin yeterlidir.
- CSV dosyaları Python'un çalıştığı klasörde oluşur.
