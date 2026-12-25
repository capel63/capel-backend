@props(['logo', 'logoHeight' => 43, 'head' => null])
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">{{ $head }}</head>
<body style="margin:0;padding:0;background:#eef2f9;font-family:Arial,Helvetica,sans-serif">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef2f9">
<tr><td align="center" style="padding:28px 12px">
  <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 8px 30px rgba(15,23,42,0.08)">
    <tr><td align="center" style="padding:26px 24px">
      <img src="{{ $logo }}" width="160" height="{{ $logoHeight }}" alt="Capel" style="display:block;margin:0 auto;border:0;width:160px;height:{{ $logoHeight }}px;font-size:24px;font-weight:bold;color:#2563eb">
    </td></tr>
    {{ $slot }}
  </table>
</td></tr>
</table>
</body>
</html>
