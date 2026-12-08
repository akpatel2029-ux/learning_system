<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Salary Credited — Learning Curve</title></head>
<body style="margin:0;padding:0;background:#f0f4f8;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f0f4f8;">
<tr><td align="center" style="padding:28px 16px;">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px;max-width:600px;">

  <tr><td style="background:linear-gradient(135deg,#059669,#0d9488);border-radius:14px 14px 0 0;padding:32px 36px;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
      <td width="48" style="vertical-align:middle;"><div style="width:44px;height:44px;border-radius:10px;background:#fff;text-align:center;line-height:44px;font-size:16px;font-weight:900;color:#059669;">LC</div></td>
      <td style="vertical-align:middle;padding-left:12px;">
        <div style="font-size:18px;font-weight:800;color:#fff;">Learning Curve</div>
        <div style="font-size:11px;color:rgba(255,255,255,0.75);letter-spacing:1.2px;text-transform:uppercase;margin-top:2px;">Finance Department</div>
      </td>
    </tr></table>
  </td></tr>

  <tr><td style="background:#fff;padding:36px 36px 28px;">
    <div style="display:inline-block;background:#ecfdf5;border:1px solid #6ee7b7;color:#065f46;font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;padding:4px 12px;border-radius:20px;">Salary Credited</div>
    <h1 style="margin:16px 0 10px;font-size:24px;font-weight:800;color:#0f172a;">Salary paid, {{ $staffName }}!</h1>
    <p style="margin:0 0 20px;font-size:15px;line-height:1.7;color:#475569;">Your salary for <strong>{{ $period }}</strong> has been processed and credited to your registered bank account. Thank you for your continued dedication.</p>

    <div style="background:linear-gradient(135deg,#ecfdf5,#f0fdf4);border:2px solid #6ee7b7;border-radius:12px;padding:28px 24px;text-align:center;margin-bottom:24px;">
      <div style="font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:#047857;margin-bottom:8px;">Amount Credited</div>
      <div style="font-size:40px;font-weight:800;color:#059669;line-height:1;">{{ $currency }} {{ number_format((float) $amount, 0) }}</div>
      <div style="margin-top:8px;font-size:12px;font-weight:600;color:#065f46;text-transform:uppercase;letter-spacing:1px;">{{ $period }}</div>
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f8fafc;border-radius:10px;border:1px solid #e2e8f0;margin-bottom:24px;">
      <tr><td style="padding:12px 20px;font-size:13px;color:#64748b;border-bottom:1px solid #e2e8f0;">Staff Name</td><td align="right" style="padding:12px 20px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $staffName }}</td></tr>
      <tr><td style="padding:12px 20px;font-size:13px;color:#64748b;border-bottom:1px solid #e2e8f0;">Period</td><td align="right" style="padding:12px 20px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $period }}</td></tr>
      <tr><td style="padding:12px 20px;font-size:13px;color:#64748b;border-bottom:1px solid #e2e8f0;">Days Present</td><td align="right" style="padding:12px 20px;font-size:13px;font-weight:700;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $hoursWorked }} days</td></tr>
      <tr><td style="padding:12px 20px;font-size:13px;color:#64748b;border-bottom:1px solid #e2e8f0;">Status</td><td align="right" style="padding:12px 20px;font-size:13px;font-weight:700;color:#059669;border-bottom:1px solid #e2e8f0;">Paid &amp; Approved</td></tr>
      <tr><td style="padding:12px 20px;font-size:13px;color:#64748b;">Authorized By</td><td align="right" style="padding:12px 20px;font-size:13px;font-weight:700;color:#0f172a;">{{ $paidBy }}</td></tr>
      @if($notes)
      <tr><td style="padding:12px 20px;font-size:13px;color:#64748b;border-top:1px solid #e2e8f0;">Notes</td><td align="right" style="padding:12px 20px;font-size:13px;color:#0f172a;border-top:1px solid #e2e8f0;">{{ $notes }}</td></tr>
      @endif
    </table>

    <div style="text-align:center;">
      <a href="{{ config('app.url') }}/admin/login" style="display:inline-block;background:linear-gradient(135deg,#059669,#0d9488);color:#fff;font-size:14px;font-weight:700;text-decoration:none;padding:13px 32px;border-radius:8px;">View Salary History</a>
    </div>
    <p style="margin:16px 0 0;font-size:12px;color:#94a3b8;text-align:center;">This is an official salary receipt from the Finance Department, Learning Curve.</p>
  </td></tr>

  <tr><td style="background:#1e293b;border-radius:0 0 14px 14px;padding:24px 36px;text-align:center;">
    <div style="font-size:14px;font-weight:700;color:#fff;">Learning Curve &nbsp;&bull;&nbsp; <span style="color:#94a3b8;font-weight:400;">LJ University</span></div>
    <div style="margin-top:10px;font-size:11px;color:#475569;">&copy; {{ date('Y') }} Learning Curve. All rights reserved.</div>
  </td></tr>

</table>
</td></tr></table>
</body></html>
