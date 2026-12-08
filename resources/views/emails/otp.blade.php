<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Password Reset OTP — Learning Curve</title>
</head>
<body style="margin:0;padding:0;background:#f0f4f8;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f0f4f8;">
<tr><td align="center" style="padding:28px 16px;">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px;max-width:600px;">

  <tr>
    <td style="background:linear-gradient(135deg,#7c3aed 0%,#4f46e5 100%);border-radius:14px 14px 0 0;padding:32px 36px;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
        <td width="48" style="vertical-align:middle;">
          <div style="width:44px;height:44px;border-radius:10px;background:#fff;text-align:center;line-height:44px;font-size:16px;font-weight:900;color:#7c3aed;">LC</div>
        </td>
        <td style="vertical-align:middle;padding-left:12px;">
          <div style="font-size:18px;font-weight:800;color:#fff;">Learning Curve</div>
          <div style="font-size:11px;color:rgba(255,255,255,0.75);letter-spacing:1.2px;text-transform:uppercase;margin-top:2px;">Password Reset</div>
        </td>
      </tr></table>
    </td>
  </tr>

  <tr><td style="background:#fff;padding:36px 36px 28px;">
    <h1 style="margin:0 0 10px;font-size:24px;font-weight:800;color:#0f172a;">Your reset code is here</h1>
    <p style="margin:0 0 24px;font-size:15px;line-height:1.7;color:#475569;">Hi <strong>{{ $userName }}</strong>, use the one-time code below to reset your Learning Curve password. Do not share this with anyone.</p>

    <div style="background:#f5f3ff;border:2px solid #c4b5fd;border-radius:12px;padding:28px 24px;text-align:center;margin-bottom:24px;">
      <div style="font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#6d28d9;margin-bottom:12px;">One-Time Password</div>
      <div style="display:inline-block;background:#fff;border:2px solid #a78bfa;border-radius:10px;padding:12px 28px;font-size:34px;font-weight:800;letter-spacing:10px;color:#4c1d95;font-family:'Courier New',monospace;">{{ $otp }}</div>
      <div style="margin-top:12px;font-size:12px;font-weight:600;color:#7c3aed;">Valid for 5 minutes only</div>
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;margin-bottom:24px;">
      <tr><td style="padding:14px 20px;font-size:13px;line-height:1.6;color:#991b1b;">
        <strong>Security notice:</strong> If you did not request a password reset, ignore this email — your account remains secure.
      </td></tr>
    </table>

    <div style="text-align:center;">
      <a href="{{ config('app.url') }}/forgot-password" style="display:inline-block;background:linear-gradient(135deg,#7c3aed,#4f46e5);color:#fff;font-size:14px;font-weight:700;text-decoration:none;padding:13px 32px;border-radius:8px;">Reset My Password</a>
    </div>
  </td></tr>

  <tr>
    <td style="background:#1e293b;border-radius:0 0 14px 14px;padding:24px 36px;text-align:center;">
      <div style="font-size:14px;font-weight:700;color:#fff;">Learning Curve &nbsp;&bull;&nbsp; <span style="color:#94a3b8;font-weight:400;">LJ University</span></div>
      <div style="margin-top:10px;font-size:11px;color:#475569;">&copy; {{ date('Y') }} Learning Curve. All rights reserved.</div>
    </td>
  </tr>

</table>
</td></tr></table>
</body>
</html>
