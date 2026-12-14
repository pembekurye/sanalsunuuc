<?php

// MP4 dosyasının yolu
$mp4File = 'video.mp4';

// MP3 dosyasının yolu
$mp3File = 'audio.mp3';

// ffmpeg komutunu oluştur
$ffmpegCommand = "ffmpeg -i $mp4File -vn -acodec libmp3lame -q:a 2 $mp3File";

// Komutu çalıştır
exec($ffmpegCommand, $output, $returnCode);

// Dönüş kodunu kontrol et
if ($returnCode === 0) {
    echo "Dönüştürme başarılı!";
} else {
    echo "Dönüştürme sırasında bir hata oluştu.";
}

