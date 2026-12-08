<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Password Changed — Learning Curve</title></head>
<body style="margin:0;padding:0;background:#f0f4f8;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f0f4f8;">
<tr><td align="center" style="padding:28px 16px;">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px;max-width:600px;">

  <tr><td style="background:linear-gradient(135deg,#d97706,#b45309);border-radius:14px 14px 0 0;padding:32px 36px;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
      <td width="48" style="vertical-align:middle;"><div style="width:44px;height:44px;border-radius:10px;background:#fff;text-align:center;line-height:44px;font-size:16px;font-weight:900;color:#d97706;">LC</div></td>
      <td style="vertical-align:middle;padding-left:12px;">
        <div style="font-size:18px;font-weight:800;color:#fff;">Learning Curve</div>
        <div style="font-size:11px;color:rgba(255,255,255,0.75);letter-spacing:1.2px;text-transform:uppercase;margin-top:2px;">Security Alert</div>
      </td>
    </tr></table>
  </td></tr>

  <tr><td style="background:#fff;padding:36px 36px 28px;">
    <div style="display:inline-block;background:#fffbeb;border:1px solid #fcd34d;color:#92400e;font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;padding:4px 12px;border-radius:20px;">Password Updated</div>
    <h1 style="margin:16px 0 10px;font-size:24px;font-weight:800;color:#0f172a;">Your password was changed</h1>
    <p style="margin:0 0 20px;font-size:15px;line-height:1.7;color:#475569;">Hi <strong>{{ $userName }}</strong>, the password for your Learning Curve account was updated on <strong>{{ $changedAt }}</strong>. If you made this change, you're all set.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#fffbeb;border-radius:10px;border:1px solid #fde68a;margin-bottom:20px;">
      <tr><td style="padding:12px 20px;font-size:13px;color:#92400e;border-bottom:1px solid #fef3c7;">Account</td><td align="right" style="padding:12px 20px;font-size:13px;font-weight:700;color:#78350f;border-bottom:1px solid #fef3c7;">{{ $userName }}</td></tr>
      <tr><td style="padding:12px 20px;font-size:13px;color:#92400e;">Changed At</td><td align="right" style="padding:12px 20px;font-size:13px;font-weight:700;color:#78350f;">{{ $changedAt }}</td></tr>
    </table>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#fef2f2;border-radius:10px;border:1px solid #fecaca;margin-bottom:24px;">
      <tr><td style="padding:14px 20px;font-size:13px;line-height:1.6;color:#991b1b;">
        <strong>Didn't do this?</strong> If you did not change your password, reset it immediately using Forgot Password on the login page, or contact our support team right away.
      </td></tr>
    </table>

    <div style="text-align:center;">
      <a href="{{ config('app.url') }}/login" style="display:inline-block;background:linear-gradient(135deg,#d97706,#b45309);color:#fff;font-size:14px;font-weight:700;text-decoration:none;padding:13px 32px;border-radius:8px;">Secure My Account</a>
    </div>
  </td></tr>

  <tr><td style="background:#1e293b;border-radius:0 0 14px 14px;padding:24px 36px;text-align:center;">
    <div style="font-size:14px;font-weight:700;color:#fff;">Learning Curve &nbsp;&bull;&nbsp; <span style="color:#94a3b8;font-weight:400;">LJ University</span></div>
    <div style="margin-top:10px;font-size:11px;color:#475569;">&copy; {{ date('Y') }} Learning Curve. All rights reserved.</div>
  </td></tr>

</table>
</td></tr></table>
</body></html>
