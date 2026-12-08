<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Ticket Status Updated — Learning Curve</title></head>
<body style="margin:0;padding:0;background:#f0f4f8;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif;">
@php
    $sc = ['open'=>'#d97706','in_progress'=>'#2563eb','resolved'=>'#059669','closed'=>'#475569'][$newStatus] ?? '#059669';
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f0f4f8;">
<tr><td align="center" style="padding:28px 16px;">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px;max-width:600px;">

  <tr><td style="background:linear-gradient(135deg,#059669,#0d9488);border-radius:14px 14px 0 0;padding:32px 36px;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
      <td width="48" style="vertical-align:middle;"><div style="width:44px;height:44px;border-radius:10px;background:#fff;text-align:center;line-height:44px;font-size:16px;font-weight:900;color:#059669;">LC</div></td>
      <td style="vertical-align:middle;padding-left:12px;">
        <div style="font-size:18px;font-weight:800;color:#fff;">Learning Curve</div>
        <div style="font-size:11px;color:rgba(255,255,255,0.75);letter-spacing:1.2px;text-transform:uppercase;margin-top:2px;">Help Center Update</div>
      </td>
    </tr></table>
  </td></tr>

  <tr><td style="background:#fff;padding:36px 36px 28px;">
    <div style="display:inline-block;background:#f0fdf4;border:1px solid #bbf7d0;color:#065f46;font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;padding:4px 12px;border-radius:20px;">Ticket #{{ $ticketId }}</div>
    <h1 style="margin:16px 0 10px;font-size:24px;font-weight:800;color:#0f172a;">Your ticket status has changed</h1>
    <p style="margin:0 0 20px;font-size:15px;line-height:1.7;color:#475569;">Hi <strong>{{ $recipientName }}</strong>, the status of your support ticket <strong>"{{ $ticketSubject }}"</strong> has been updated.</p>

    <div style="text-align:center;margin:20px 0 24px;">
      <span style="display:inline-block;background:{{ $sc }};color:#fff;font-size:15px;font-weight:700;text-transform:uppercase;letter-spacing:1px;padding:12px 28px;border-radius:8px;">{{ ucfirst(str_replace('_',' ',$newStatus)) }}</span>
    </div>

    <p style="margin:0 0 24px;font-size:14px;line-height:1.7;color:#475569;">Log in to view the full conversation history and any notes added by the support team.</p>
    <div style="text-align:center;">
      <a href="{{ route('help.ticket', $ticketId) }}" style="display:inline-block;background:linear-gradient(135deg,#059669,#0d9488);color:#fff;font-size:14px;font-weight:700;text-decoration:none;padding:13px 32px;border-radius:8px;">View Ticket Details</a>
    </div>
  </td></tr>

  <tr><td style="background:#1e293b;border-radius:0 0 14px 14px;padding:24px 36px;text-align:center;">
    <div style="font-size:14px;font-weight:700;color:#fff;">Learning Curve &nbsp;&bull;&nbsp; <span style="color:#94a3b8;font-weight:400;">LJ University</span></div>
    <div style="margin-top:10px;font-size:11px;color:#475569;">&copy; {{ date('Y') }} Learning Curve. All rights reserved.</div>
  </td></tr>

</table>
</td></tr></table>
</body></html>
