<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Staff Account Notice — Learning Curve</title></head>
<body style="margin:0;padding:0;background:#f0f4f8;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif;">
@php
    $colors = [
        'blocked'   => ['bg' => '#dc2626', 'label' => 'Account Blocked'],
        'unblocked' => ['bg' => '#059669', 'label' => 'Account Restored'],
        'deleted'   => ['bg' => '#475569', 'label' => 'Account Deleted'],
        'updated'   => ['bg' => '#2563eb', 'label' => 'Account Updated'],
    ];
    $cfg = $colors[$actionType] ?? $colors['updated'];
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f0f4f8;">
<tr><td align="center" style="padding:28px 16px;">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px;max-width:600px;">

  <tr><td style="background:{{ $cfg['bg'] }};border-radius:14px 14px 0 0;padding:32px 36px;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
      <td width="48" style="vertical-align:middle;"><div style="width:44px;height:44px;border-radius:10px;background:#fff;text-align:center;line-height:44px;font-size:16px;font-weight:900;color:{{ $cfg['bg'] }};">LC</div></td>
      <td style="vertical-align:middle;padding-left:12px;">
        <div style="font-size:18px;font-weight:800;color:#fff;">Learning Curve</div>
        <div style="font-size:11px;color:rgba(255,255,255,0.75);letter-spacing:1.2px;text-transform:uppercase;margin-top:2px;">Staff Portal</div>
      </td>
    </tr></table>
  </td></tr>

  <tr><td style="background:#fff;padding:36px 36px 28px;">
    <div style="display:inline-block;background:#f1f5f9;border:1px solid #cbd5e1;color:#334155;font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;padding:4px 12px;border-radius:20px;">{{ $cfg['label'] }}</div>
    <h1 style="margin:16px 0 10px;font-size:24px;font-weight:800;color:#0f172a;">{{ $noticeTitle }}</h1>
    <p style="margin:0 0 8px;font-size:15px;color:#0f172a;">Dear <strong>{{ $staffName }}</strong>,</p>
    <p style="margin:0 0 20px;font-size:15px;line-height:1.7;color:#475569;">{{ $noticeMessage }}</p>

    @if(!empty($details))
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f8fafc;border-radius:10px;border:1px solid #e2e8f0;margin-bottom:20px;">
      @foreach($details as $k => $v)
      <tr>
        <td style="padding:12px 20px;font-size:13px;color:#64748b;{{ !$loop->last ? 'border-bottom:1px solid #e2e8f0;' : '' }}">{{ ucfirst(str_replace('_', ' ', $k)) }}</td>
        <td align="right" style="padding:12px 20px;font-size:13px;font-weight:700;color:#0f172a;{{ !$loop->last ? 'border-bottom:1px solid #e2e8f0;' : '' }}">{{ $v }}</td>
      </tr>
      @endforeach
    </table>
    @endif

    <p style="margin:0 0 24px;font-size:13px;line-height:1.7;color:#64748b;">If you have questions, contact the Main Administrator directly through the Staff Portal.</p>
    <div style="text-align:center;">
      <a href="{{ config('app.url') }}/admin/login" style="display:inline-block;background:{{ $cfg['bg'] }};color:#fff;font-size:14px;font-weight:700;text-decoration:none;padding:13px 32px;border-radius:8px;">Open Staff Portal</a>
    </div>
  </td></tr>

  <tr><td style="background:#1e293b;border-radius:0 0 14px 14px;padding:24px 36px;text-align:center;">
    <div style="font-size:14px;font-weight:700;color:#fff;">Learning Curve &nbsp;&bull;&nbsp; <span style="color:#94a3b8;font-weight:400;">LJ University</span></div>
    <div style="margin-top:10px;font-size:11px;color:#475569;">&copy; {{ date('Y') }} Learning Curve. All rights reserved.</div>
  </td></tr>

</table>
</td></tr></table>
</body></html>
