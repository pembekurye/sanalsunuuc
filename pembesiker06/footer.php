</div> <!-- /page-content -->
</div> <!-- /main-content -->

<!-- Logout Modal -->
<div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content" style="border-radius:14px; border:none; box-shadow:0 20px 60px rgba(0,0,0,0.15);">
            <div class="modal-body text-center" style="padding:32px 24px 24px;">
                <div style="width:56px;height:56px;background:#fee2e2;border-radius:16px;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:24px;color:#ef4444;">
                    <i class="fas fa-arrow-right-from-bracket"></i>
                </div>
                <h5 style="font-weight:700;color:#1e293b;margin-bottom:8px;">Çıkış Yap</h5>
                <p style="font-size:13px;color:#94a3b8;margin-bottom:24px;">Oturumunu sonlandırmak istediğine emin misin?</p>
                <div class="d-flex gap-2" style="gap:8px;">
                    <button class="btn btn-light flex-fill" data-dismiss="modal" style="border-radius:10px;font-weight:500;">İptal</button>
                    <a href="logout.php" class="btn btn-danger flex-fill" style="border-radius:10px;font-weight:500;background:#ef4444;border-color:#ef4444;">Çıkış Yap</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Şifre Değiştir Modal -->
<div class="modal fade" id="changePassModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content" style="border-radius:14px;border:none;box-shadow:0 20px 60px rgba(0,0,0,0.15);">
            <div class="modal-header" style="border-bottom:1px solid #f1f5f9;padding:18px 20px 14px;">
                <h5 class="modal-title" style="font-weight:700;color:#1e293b;font-size:15px;">
                    <i class="fas fa-key mr-2" style="color:#6366f1;"></i>Şifre Değiştir
                </h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body" style="padding:20px;">
                <div id="cpAlert" style="display:none;margin-bottom:12px;"></div>
                <div class="form-group mb-3">
                    <label style="font-size:12px;font-weight:600;color:#64748b;text-transform:uppercase;letter-spacing:.5px;">Mevcut Şifre</label>
                    <input type="password" id="cpCurrent" class="form-control" placeholder="••••••••">
                </div>
                <div class="form-group mb-3">
                    <label style="font-size:12px;font-weight:600;color:#64748b;text-transform:uppercase;letter-spacing:.5px;">Yeni Şifre</label>
                    <input type="password" id="cpNew" class="form-control" placeholder="••••••••">
                </div>
                <div class="form-group mb-0">
                    <label style="font-size:12px;font-weight:600;color:#64748b;text-transform:uppercase;letter-spacing:.5px;">Yeni Şifre (Tekrar)</label>
                    <input type="password" id="cpConfirm" class="form-control" placeholder="••••••••">
                </div>
            </div>
            <div class="modal-footer" style="border-top:1px solid #f1f5f9;padding:14px 20px;">
                <button type="button" class="btn btn-light" data-dismiss="modal" style="border-radius:10px;">İptal</button>
                <button type="button" class="btn btn-primary" id="cpSaveBtn" onclick="savePassword()" style="border-radius:10px;">
                    <i class="fas fa-save mr-1"></i>Kaydet
                </button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // DataTable default init (sayfalar override edebilir)
    if ($.fn.DataTable && $('#myTable').length && !$.fn.DataTable.isDataTable('#myTable')) {
        $('#myTable').DataTable({
            language: {
                url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/tr.json'
            },
            pageLength: 25,
            order: [],
            responsive: true
        });
    }

    // Toastr config
    toastr.options = {
        positionClass: 'toast-bottom-right',
        timeOut: 3000,
        progressBar: true,
        closeButton: true
    };
});

async function savePassword() {
    var cur     = document.getElementById('cpCurrent').value.trim();
    var nw      = document.getElementById('cpNew').value.trim();
    var confirm = document.getElementById('cpConfirm').value.trim();
    var alert   = document.getElementById('cpAlert');

    function showAlert(msg, type) {
        alert.style.display = 'block';
        alert.innerHTML = '<div class="alert alert-' + type + '" style="font-size:13px;border-radius:8px;padding:10px 14px;margin:0;">' + msg + '</div>';
    }

    if (!cur || !nw || !confirm) { showAlert('Tüm alanları doldurun.', 'warning'); return; }
    if (nw.length < 6)           { showAlert('Yeni şifre en az 6 karakter olmalı.', 'warning'); return; }
    if (nw !== confirm)          { showAlert('Yeni şifreler eşleşmiyor.', 'danger'); return; }

    var btn = document.getElementById('cpSaveBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Kaydediliyor...';

    try {
        var fd = new FormData();
        fd.append('current_password', cur);
        fd.append('new_password', nw);
        var res  = await fetch('change_password.php', { method: 'POST', body: fd });
        var data = await res.json();
        if (data.success) {
            showAlert('<i class="fas fa-check-circle mr-1"></i>Şifre başarıyla değiştirildi!', 'success');
            document.getElementById('cpCurrent').value = '';
            document.getElementById('cpNew').value     = '';
            document.getElementById('cpConfirm').value = '';
            setTimeout(function() { $('#changePassModal').modal('hide'); alert.style.display = 'none'; }, 1500);
        } else {
            showAlert(data.message || 'Bir hata oluştu.', 'danger');
        }
    } catch(e) {
        showAlert('Bağlantı hatası: ' + e.message, 'danger');
    }

    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-save mr-1"></i>Kaydet';
}

$('#changePassModal').on('hidden.bs.modal', function() {
    document.getElementById('cpAlert').style.display = 'none';
    document.getElementById('cpCurrent').value = '';
    document.getElementById('cpNew').value     = '';
    document.getElementById('cpConfirm').value = '';
});
</script>

</body>
</html>
