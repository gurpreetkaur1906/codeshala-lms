<?php
/*
 * Certificate renderer shared by the real certificate page, the public sample page and the admin preview.
 * Three designs: heritage (ornate classic), modern (bold split layout), minimal (clean typographic).
 */
const CERT_DESIGNS = [
    'heritage' => ['Heritage', 'Ornate classic frame with a gold seal: formal and traditional.'],
    'modern' => ['Modern', 'Bold blue side panel with large type: contemporary and confident.'],
    'minimal' => ['Minimal', 'Clean typographic layout with lots of white space: elegant and simple.'],
];

/** $d keys: name, course, date (Y-m-d), number, pct (float), verify_url */
function render_certificate(array $d, string $design, bool $sample = false): void
{
    if (!isset(CERT_DESIGNS[$design])) $design = 'heritage';
    $date = date('d F Y', strtotime($d['date']));
    $grade = grade_label((float)$d['pct']);
    ?>
<div class="cert cert-<?= $design ?>" id="cert">
  <?php if ($sample): ?><div class="watermark" aria-hidden="true">SAMPLE</div><?php endif; ?>
  <?php if ($design === 'heritage'): ?>
    <div class="corner tl"></div><div class="corner br"></div>
    <div class="frame"></div>
    <div class="inner">
      <div class="brand"><span class="m">&lt;/&gt;</span>Code<em>Shala</em></div>
      <h1>Certificate</h1>
      <div class="sub">of Completion</div>
      <div class="presented">This certificate is proudly presented to</div>
      <div class="name"><?= e($d['name']) ?></div>
      <div class="text">for successfully completing all required video lessons and passing the final examination of</div>
      <div class="course"><?= e($d['course']) ?></div>
      <div class="gradeline">with <strong><?= e($grade) ?></strong></div>
      <div class="foot">
        <div class="sig"><div class="val"><?= $date ?></div><div class="line">Date of issue</div></div>
        <div class="sig"><div class="val mono"><?= e($d['number']) ?></div><div class="line">Certificate number</div></div>
        <div class="seal" aria-hidden="true"><span>&lt;/&gt;</span></div>
        <div class="sig"><div class="val"><?= e(APP_NAME) ?> Academic Team</div><div class="line">Issued by</div></div>
        <div class="qr"><div class="qrcode"></div>Scan to verify</div>
      </div>
    </div>
  <?php elseif ($design === 'modern'): ?>
    <div class="side">
      <div class="brand"><span class="m">&lt;/&gt;</span>Code<em>Shala</em></div>
      <div class="side-mid"><div class="kicker">Certificate of</div><div class="big">Completion</div></div>
      <div class="qr"><div class="qrcode"></div><span>Scan to verify<br><span class="mono"><?= e($d['number']) ?></span></span></div>
    </div>
    <div class="main">
      <div class="label">Awarded to</div>
      <div class="name"><?= e($d['name']) ?></div>
      <div class="bar"></div>
      <div class="text">for completing every required lesson and passing the final exam of</div>
      <div class="course"><?= e($d['course']) ?></div>
      <div class="pills"><span><?= e($grade) ?></span><span><?= $date ?></span></div>
      <div class="foot"><div><div class="sigline"></div><?= e(APP_NAME) ?> Academic Team</div><div class="mono small-num"><?= e($d['number']) ?></div></div>
    </div>
  <?php else: ?>
    <div class="inner">
      <div class="top"><div class="brand"><span class="m">&lt;/&gt;</span>Code<em>Shala</em></div><div class="mono num"><?= e($d['number']) ?></div></div>
      <div class="center">
        <div class="kicker">Certificate of Completion</div>
        <div class="name"><?= e($d['name']) ?></div>
        <div class="text">has completed all required lessons and passed the final examination of</div>
        <div class="course"><?= e($d['course']) ?></div>
        <div class="grade"><?= e($grade) ?></div>
      </div>
      <div class="foot">
        <div><div class="val"><?= $date ?></div><div class="lbl">Date</div></div>
        <div><div class="val"><?= e(APP_NAME) ?></div><div class="lbl">Issuer</div></div>
        <div class="qr"><div class="qrcode"></div></div>
      </div>
    </div>
  <?php endif; ?>
</div>
<?php
}

function certificate_styles(): string
{
    return <<<'CSS'
<style>
  @page { size: A4 landscape; margin: 0; }
  * { box-sizing: border-box; }
  .cert { width: 297mm; height: 210mm; position: relative; overflow: hidden; flex: none; transform-origin: top center; box-shadow: 0 24px 60px rgba(30,27,24,.22); font-family: 'Plus Jakarta Sans', sans-serif; color: #1E1B18; }
  .cert .mono { font-family: 'JetBrains Mono', monospace; }
  .cert .brand { display: flex; align-items: center; gap: 10px; font-family: 'Fraunces', serif; font-weight: 700; font-size: 22px; }
  .cert .brand em { color: #EE7D8E; font-style: italic; }
  .cert .brand .m { width: 40px; height: 40px; border-radius: 12px; background: #4B5EAF; color: #fff; display: grid; place-items: center; font-family: 'JetBrains Mono', monospace; font-size: 14px; font-weight: 700; }
  .cert .qrcode img, .cert .qrcode canvas { width: 24mm !important; height: 24mm !important; }
  .watermark { position: absolute; inset: 0; display: grid; place-items: center; font-family: 'Fraunces', serif; font-size: 150px; font-weight: 700; color: rgba(224,122,95,.12); transform: rotate(-18deg); pointer-events: none; z-index: 5; letter-spacing: .1em; }

  /* heritage */
  .cert-heritage { background: #FFFDF7; }
  .cert-heritage .frame { position: absolute; inset: 9mm; border: 2.5px solid #C99A3B; }
  .cert-heritage .frame::after { content: ''; position: absolute; inset: 3mm; border: 1px solid #E6CF9A; }
  .cert-heritage .corner { position: absolute; width: 48mm; height: 48mm; transform: rotate(45deg); }
  .cert-heritage .corner.tl { top: -24mm; left: -24mm; background: #4B5EAF; }
  .cert-heritage .corner.br { bottom: -24mm; right: -24mm; background: #EE7D8E; }
  .cert-heritage .inner { position: absolute; inset: 17mm 24mm; display: flex; flex-direction: column; align-items: center; text-align: center; }
  .cert-heritage h1 { font-family: 'Fraunces', serif; font-weight: 700; font-size: 52px; letter-spacing: .07em; margin: 7mm 0 0; text-transform: uppercase; }
  .cert-heritage .sub { letter-spacing: .38em; text-transform: uppercase; font-size: 12px; color: #C99A3B; font-weight: 700; margin-top: 1.5mm; }
  .cert-heritage .presented { margin-top: 6mm; font-size: 14px; color: #6E665D; }
  .cert-heritage .name { font-family: 'Fraunces', serif; font-style: italic; font-weight: 600; font-size: 50px; line-height: 1.15; margin: 2mm 0; color: #4B5EAF; border-bottom: 1.5px solid #E6CF9A; padding: 0 14mm 1mm; }
  .cert-heritage .text { font-size: 14.5px; color: #3D3832; max-width: 200mm; line-height: 1.6; }
  .cert-heritage .course { font-family: 'Fraunces', serif; font-weight: 700; font-size: 27px; margin-top: 1mm; }
  .cert-heritage .gradeline { font-size: 14px; color: #6E665D; margin-top: 1mm; } .cert-heritage .gradeline strong { color: #D9586E; }
  .cert-heritage .foot { margin-top: auto; width: 100%; display: flex; justify-content: space-between; align-items: flex-end; }
  .cert-heritage .sig { width: 58mm; text-align: center; font-size: 12px; color: #6E665D; }
  .cert-heritage .sig .line { border-top: 1.5px solid #B9B0A4; padding-top: 2mm; margin-top: 2mm; }
  .cert-heritage .sig .val { font-weight: 700; color: #1E1B18; font-size: 13.5px; }
  .cert-heritage .seal { width: 32mm; height: 32mm; border-radius: 50%; background: radial-gradient(circle, #E9CF86, #C99A3B); display: grid; place-items: center; color: #fff; box-shadow: inset 0 0 0 2.5mm rgba(255,255,255,.35); font-family: 'JetBrains Mono', monospace; font-weight: 700; font-size: 20px; }
  .cert-heritage .qr { display: flex; flex-direction: column; align-items: center; gap: 1.5mm; font-size: 10px; color: #6E665D; }

  /* modern */
  .cert-modern { background: #FBF8F3; display: grid; grid-template-columns: 92mm 1fr; }
  .cert-modern .side { background: linear-gradient(160deg, #39468F, #4B5EAF); color: #F6F1E8; padding: 18mm 14mm; display: flex; flex-direction: column; justify-content: space-between; position: relative; }
  .cert-modern .side::after { content: '{ }'; position: absolute; right: -6mm; bottom: 38mm; font-family: 'JetBrains Mono', monospace; font-size: 120px; opacity: .08; }
  .cert-modern .side .brand { color: #fff; } .cert-modern .side .brand .m { background: #EE7D8E; }
  .cert-modern .kicker { text-transform: uppercase; letter-spacing: .3em; font-size: 12px; opacity: .8; }
  .cert-modern .big { font-family: 'Fraunces', serif; font-size: 44px; font-weight: 700; line-height: 1; margin-top: 2mm; }
  .cert-modern .side .qr { display: flex; gap: 4mm; align-items: center; font-size: 10.5px; }
  .cert-modern .side .qrcode { background: #fff; padding: 2mm; border-radius: 3mm; }
  .cert-modern .main { padding: 24mm 20mm 18mm; display: flex; flex-direction: column; }
  .cert-modern .label { text-transform: uppercase; letter-spacing: .25em; font-size: 12px; color: #EE7D8E; font-weight: 700; }
  .cert-modern .name { font-family: 'Fraunces', serif; font-size: 56px; font-weight: 700; line-height: 1.05; margin-top: 3mm; letter-spacing: -.02em; }
  .cert-modern .bar { width: 28mm; height: 5px; background: #EE7D8E; border-radius: 3px; margin: 7mm 0; }
  .cert-modern .text { font-size: 15px; color: #6E665D; max-width: 150mm; }
  .cert-modern .course { font-family: 'Fraunces', serif; font-size: 30px; font-weight: 600; margin-top: 2mm; color: #4B5EAF; }
  .cert-modern .pills { display: flex; gap: 3mm; margin-top: 6mm; } .cert-modern .pills span { border: 1.5px solid #E6DCCB; border-radius: 99px; padding: 1.5mm 4mm; font-size: 12.5px; font-weight: 600; }
  .cert-modern .foot { margin-top: auto; display: flex; justify-content: space-between; align-items: flex-end; font-size: 12px; color: #6E665D; }
  .cert-modern .sigline { width: 60mm; border-top: 1.5px solid #B9B0A4; margin-bottom: 2mm; }
  .cert-modern .small-num { font-size: 11px; }

  /* minimal */
  .cert-minimal { background: #FFFFFF; }
  .cert-minimal .inner { position: absolute; inset: 16mm 22mm; display: flex; flex-direction: column; border-top: 3px solid #1E1B18; padding-top: 6mm; }
  .cert-minimal .top { display: flex; justify-content: space-between; align-items: center; } .cert-minimal .num { font-size: 12px; color: #6E665D; }
  .cert-minimal .center { flex: 1; display: flex; flex-direction: column; justify-content: center; }
  .cert-minimal .kicker { font-size: 13px; letter-spacing: .3em; text-transform: uppercase; color: #6E665D; }
  .cert-minimal .name { font-family: 'Fraunces', serif; font-size: 66px; font-weight: 600; letter-spacing: -.025em; line-height: 1.05; margin: 4mm 0 5mm; }
  .cert-minimal .text { font-size: 15px; color: #6E665D; }
  .cert-minimal .course { font-family: 'Fraunces', serif; font-size: 30px; font-style: italic; color: #4B5EAF; margin-top: 1mm; }
  .cert-minimal .grade { display: inline-block; margin-top: 5mm; align-self: flex-start; background: #FCE6EA; color: #D9586E; padding: 1.5mm 5mm; border-radius: 99px; font-weight: 700; font-size: 13px; }
  .cert-minimal .foot { display: flex; gap: 22mm; align-items: flex-end; border-top: 1px solid #EAE2D6; padding-top: 5mm; }
  .cert-minimal .foot .val { font-weight: 700; font-size: 14px; } .cert-minimal .foot .lbl { font-size: 11px; color: #6E665D; text-transform: uppercase; letter-spacing: .15em; }
  .cert-minimal .foot .qr { margin-left: auto; }
</style>
CSS;
}

/** Full-page wrapper with toolbar, scaling and QR code. $toolbar is trusted HTML. */
function certificate_page(string $title, array $d, string $design, bool $sample, string $toolbar): void
{
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= e(APP_NAME) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400..700;1,9..144,400..700&family=JetBrains+Mono:wght@400;700&family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<?= certificate_styles() ?>
<style>
  body { margin: 0; background: #EEF0F6; font-family: 'Plus Jakarta Sans', sans-serif; color: #1E1B18; }
  .bar { display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; padding: 16px; }
  .bar a, .bar button { font: inherit; font-weight: 600; border: 0; border-radius: 999px; padding: 9px 16px; cursor: pointer; text-decoration: none; display: inline-flex; gap: 6px; align-items: center; font-size: 14px; }
  .bar .pri { background: #4B5EAF; color: #fff; } .bar .sec { background: #fff; color: #1E1B18; } .bar .li { background: #0A66C2; color: #fff; } .bar .wa { background: #25D366; color: #073B1E; }
  .bar .on { outline: 2px solid #4B5EAF; }
  .bar .note { width: 100%; text-align: center; font-size: 13px; color: #6E665D; }
  .scaler { display: flex; justify-content: center; padding: 0 12px 32px; }
  @media print { body { background: #fff; } .bar { display: none; } .scaler { padding: 0; } .cert { box-shadow: none; transform: none !important; } }
</style>
</head>
<body>
<div class="bar"><?= $toolbar ?></div>
<div class="scaler"><?php render_certificate($d, $design, $sample); ?></div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
  document.querySelectorAll('.qrcode').forEach(el => new QRCode(el, { text: <?= json_encode($d['verify_url']) ?>, width: 180, height: 180, correctLevel: QRCode.CorrectLevel.M }));
  function fit() {
    const el = document.getElementById('cert');
    const avail = document.documentElement.clientWidth - 24;
    if (avail <= 0) return; // page not laid out yet (e.g. hidden tab); the resize/load handlers retry
    const s = Math.min(1, avail / el.offsetWidth);
    el.style.transform = 'scale(' + s + ')';
    el.parentElement.style.height = (el.offsetHeight * s + 32) + 'px';
  }
  window.addEventListener('resize', fit); window.addEventListener('load', fit); document.addEventListener('visibilitychange', fit); fit();
  const copyBtn = document.getElementById('copyLink');
  if (copyBtn) copyBtn.onclick = () => navigator.clipboard.writeText(copyBtn.dataset.url).then(() => { copyBtn.innerHTML = '<i class="bi bi-check2"></i> Copied'; });
</script>
</body>
</html>
<?php
}
