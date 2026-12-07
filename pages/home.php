<?php
$today = date('Y-m-d');
$total = cpr_total($pdo);
$avail = cpr_available($pdo, $today, $today);
?>
<section class="hero">
  <div class="container">
    <div class="row align-items-center g-4">
      <div class="col-lg-7">
        <h1 class="display-5 mb-3">ยืม-คืนหุ่น CPR<br>ง่าย ๆ ไม่ต้องสมัครสมาชิก</h1>
        <p class="lead mb-4">กรอกคำขอยืมอุปกรณ์ออนไลน์ เจ้าหน้าที่จะตรวจสอบคำขอและบันทึกการรับคืน — แทนการกรอกใบยืมกระดาษ</p>
        <a href="index.php?page=loan_form" class="btn btn-light btn-lg me-2 mb-2"><i class="bi bi-pencil-square text-brand"></i> ขอยืมอุปกรณ์</a>
      </div>
      <div class="col-lg-5">
        <div class="glass p-4">
          <div class="small opacity-75 mb-1">หุ่น CPR ที่ว่างวันนี้</div>
          <div class="d-flex align-items-end gap-2">
            <span class="display-3 fw-semibold lh-1"><?= $avail ?></span>
            <span class="fs-5 mb-1">/ <?= $total ?> ตัว</span>
          </div>
          <div class="progress mt-3" style="height:8px;background:rgba(255,255,255,.25)">
            <div class="progress-bar bg-white" style="width:<?= $total ? round($avail / $total * 100) : 0 ?>%"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<div class="container overlap pb-5">
  <div class="row g-3">
    <?php foreach ([
      ['bi-pencil-square', '1. กรอกคำขอยืม', 'ระบุผู้ยืม หน่วยงาน ช่วงวันที่ และเลือกชื่อหุ่น/อุปกรณ์ที่ต้องการ'],
      ['bi-patch-check',   '2. รอเจ้าหน้าที่อนุมัติ', 'เจ้าหน้าที่ตรวจสอบคำขอและดำเนินการอนุมัติ'],
      ['bi-box-arrow-in-down', '3. ส่งคืนอุปกรณ์', 'นำอุปกรณ์มาส่งเจ้าหน้าที่เพื่อตรวจสภาพและบันทึกการรับคืน'],
    ] as [$ic, $t, $d]): ?>
    <div class="col-md-4">
      <div class="card h-100"><div class="card-body d-flex gap-3">
        <span class="icon-circle"><i class="bi <?= $ic ?>"></i></span>
        <div><h6 class="mb-1"><?= $t ?></h6><p class="text-muted small mb-0"><?= $d ?></p></div>
      </div></div>
    </div>
    <?php endforeach; ?>
  </div>

</div>
