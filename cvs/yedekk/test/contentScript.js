// contentScript.js
(function() {
    try {
        // Sayfanın tüm HTML içeriğini al
        let htmlContent = document.documentElement.outerHTML;

        // Flask server'a POST isteği gönder
        fetch("http://127.0.0.1:5000/process", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ html: htmlContent })
        })
        .then(response => response.json())
        .then(data => {
            console.log("✅ Python'dan gelen yanıt:", data);
        })
        .catch(error => {
            console.error("❌ Gönderim hatası:", error);
        });

    } catch (err) {
        console.error("❌ contentScript hata:", err);
    }
})();
