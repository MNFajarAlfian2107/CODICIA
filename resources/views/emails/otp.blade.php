<!doctype html>
<html lang="id">
<body style="margin:0;padding:24px;background:#f4f4f6;font-family:Arial,Helvetica,sans-serif;color:#0f0f11">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
    <tr><td align="center">
      <table role="presentation" width="480" cellpadding="0" cellspacing="0" style="max-width:480px;background:#fff;border-radius:14px;padding:32px">
        <tr><td style="font-size:26px;font-weight:900;letter-spacing:-1.5px">codicia©</td></tr>
        <tr><td style="padding-top:20px;font-size:15px;line-height:1.6">
          Halo {{ $name }},<br>
          Gunakan kode berikut untuk mengatur ulang kata sandi akun CODICIA kamu.
        </td></tr>
        <tr><td align="center" style="padding:24px 0">
          <div style="display:inline-block;background:#171719;color:#fff;font-size:34px;font-weight:700;letter-spacing:10px;padding:14px 24px;border-radius:10px">{{ $otp }}</div>
        </td></tr>
        <tr><td style="font-size:13px;line-height:1.6;color:#52525b">
          Kode berlaku selama {{ $minutes }} menit dan hanya dapat dipakai sekali.
          Jangan bagikan kode ini kepada siapa pun, termasuk pihak yang mengaku dari CODICIA.
          Jika kamu tidak meminta reset kata sandi, abaikan email ini.
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
