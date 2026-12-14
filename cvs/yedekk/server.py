from flask import Flask, request, jsonify
import re
import csv
import os
from bs4 import BeautifulSoup

app = Flask(__name__)

def find_between(s, first, last):
    try:
        start = s.index(first) + len(first)
        end = s.index(last, start)
        return s[start:end]
    except ValueError:
        return ""

def process_html_content(content):
    result = {}

    # ÖNCE classifiedDetailTitle'dan başlık çekme (ASIL BAŞLIK)
    soup = BeautifulSoup(content, 'html.parser')
    title_div = soup.find('div', class_='classifiedDetailTitle')
    classified_title = ""
    
    if title_div:
        h1 = title_div.find('h1')
        if h1:
            classified_title = h1.get_text(strip=True)
    
    # Title olarak classified_title kullan
    result["title"] = classified_title

    # ID'yi regex ile bul (hala gerekli)
    title_match = re.search(r'<title>.*? - (\d+)</title>', content)
    if title_match:
        id_value = title_match.group(1).strip()
        result["id"] = id_value
    else:
        return {"error": "ID not found!"}

    # URL
    URL = find_between(content, '<meta property="og:url" content="','"')
    result["url"] = URL

    # Phone number
    phone_match = re.search(r'<span[^>]+data-content="([^"]+)"', content)
    if phone_match:
        phone_number = phone_match.group(1).strip()
        formatedPhone = "+90" + phone_number.replace(' ', '').replace('(', '').replace(')', '').replace('-', '').lstrip('0')
        result["phone"] = formatedPhone
    else:
        result["phone"] = ""

    # First image
    image_match = re.search(r'<img[^>]+(?:src|data-src)="(https://[^"]+\.jpg)"', content)
    result["image"] = image_match.group(1) if image_match else ""

    # Price
    try:
        price = find_between(content, '<span class="sticky-price"> ', " TL")
        result["price"] = price
    except:
        result["price"] = "0"

    # Seller Name
    seller_match = re.search(
        r"<div class=\"paris-name\"[^>]*>\s*<style>.*?content:\s*'([^']+)'",
        content,
        re.S
    )
    result["seller"] = seller_match.group(1).strip() if seller_match else ""

    # Save to CSV
    try:
        file_exists = os.path.isfile("output.csv")
        with open("output.csv", mode="a", newline='', encoding='utf-8') as file:
            writer = csv.writer(file)
            if not file_exists:
                writer.writerow(["URL", "Title", "ID", "Phone", "Image", "Price", "Seller"])
            writer.writerow([
                result.get("url",""),
                result.get("title",""),  # Artık sadece classified_title
                result.get("id",""),
                result.get("phone",""),
                result.get("image",""),
                result.get("price",""),
                result.get("seller","")
            ])
    except Exception as e:
        return {"error": f"CSV write error: {e}"}

    # Phone only CSV
    try:
        file_exists = os.path.isfile("tel-out.csv")
        with open("tel-out.csv", mode="a", newline='', encoding='utf-8') as file:
            writer = csv.writer(file)
            if not file_exists:
                writer.writerow(["Numara"])
            writer.writerow([result.get("phone","")])
    except Exception as e:
        return {"error": f"Phone CSV error: {e}"}

    return result


@app.route("/process", methods=["POST"])
def process():
    data = request.get_json()
    html = data.get("html", "")
    if not html:
        return jsonify({"error": "No HTML provided"}), 400

    result = process_html_content(html)
    return jsonify(result)


if __name__ == "__main__":
    app.run(port=5000, debug=True)