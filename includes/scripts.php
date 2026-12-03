<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php if (!empty($_SESSION['flash'])): $f = $_SESSION['flash']; unset($_SESSION['flash']); ?>
<script>
Swal.fire({icon: <?= json_encode($f['icon']) ?>, text: <?= json_encode($f['text'], JSON_UNESCAPED_UNICODE) ?>,
           confirmButtonText: 'ตกลง', confirmButtonColor: '#e11d48'});
</script>
<?php endif; ?>
<script>
// ถ้าเลือกสภาพเป็น ชำรุด/สูญหาย ให้ช่องรายละเอียดเป็นช่องบังคับ
document.querySelectorAll('select[data-cond]').forEach(function (sel) {
  var row = sel.closest('.row');
  var detail = row.querySelector('input[name="item_detail[]"]');
  var qty = row.querySelector('input[name="item_qty[]"]');
  function sync() {
    var required = sel.value !== '1' && parseInt(qty.value, 10) > 0;
    detail.required = required;
    if (required) detail.classList.add('border-danger'); else detail.classList.remove('border-danger');
  }
  sel.addEventListener('change', sync);
  qty.addEventListener('input', sync);
  sync();
});
document.querySelectorAll('form[data-swal-confirm]').forEach(function (form) {
  form.addEventListener('submit', function (event) {
    if (form.dataset.swalConfirmed === 'true') return;
    event.preventDefault();
    Swal.fire({
      icon: form.dataset.swalIcon || 'warning',
      title: form.dataset.swalTitle || 'ยืนยันการทำรายการ?',
      text: form.dataset.swalText || '',
      showCancelButton: true,
      confirmButtonText: form.dataset.swalConfirmText || 'ยืนยัน',
      cancelButtonText: 'ยกเลิก',
      confirmButtonColor: '#e11d48',
      cancelButtonColor: '#64748b'
    }).then(function (result) {
      if (result.isConfirmed) {
        form.dataset.swalConfirmed = 'true';
        form.submit();
      }
    });
  });
});
document.querySelectorAll('[data-confirm-logout]').forEach(function (link) {
  link.addEventListener('click', function (event) {
    event.preventDefault();
    Swal.fire({
      icon: 'question',
      title: 'ยืนยันออกจากระบบ?',
      text: 'คุณต้องการออกจากระบบใช่หรือไม่',
      showCancelButton: true,
      confirmButtonText: 'ออกจากระบบ',
      cancelButtonText: 'ยกเลิก',
      confirmButtonColor: '#e11d48',
      cancelButtonColor: '#64748b'
    }).then(function (result) {
      if (result.isConfirmed) window.location.href = link.href;
    });
  });
});
</script>
