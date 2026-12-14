document.getElementById('read-content').addEventListener('click', async () => {
    const [tab] = await chrome.tabs.query({ active: true, currentWindow: true });
    
    // Sadece sahibinden.com'da çalışsın
    if (!tab.url.includes('sahibinden.com')) {
        document.getElementById("result").value = "ERROR: Bu eklenti sadece sahibinden.com'da çalışır!";
        return;
    }

    function getContent() {
        return document.documentElement.outerHTML;
    }

    chrome.scripting.executeScript({
        target: { tabId: tab.id },
        func: getContent,
    }, (results) => {
        if (results && results[0] && results[0].result) {
            const htmlContent = results[0].result;

            fetch("http://127.0.0.1:5000/process", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ html: htmlContent })
            })
            .then(r => r.json())
            .then(data => {
                console.log("Python response:", data);
                const ta = document.getElementById("result");
                if (ta) {
                    // Sadece başlığı göster
                    ta.value = `Başlık: ${data.classified_title || "Bulunamadı"}\n\nTam Sonuç:\n${JSON.stringify(data, null, 2)}`;
                }
            })
            .catch(err => {
                console.error("Fetch error:", err);
                document.getElementById("result").value = "HATA: Python sunucusuna bağlanılamadı!";
            });
        } else {
            document.getElementById("result").value = "HATA: Sayfa içeriği alınamadı!";
        }
    });
});