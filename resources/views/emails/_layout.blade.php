{{--
  Shared email layout — modern, 600px, table-based, fully inline CSS.
  Usage inside any email view:
      @extends('emails._layout') or @include with $slot
  Variables: $accentColor, $accentLight, $accentText, $headerSub, $emailTitle
--}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<title>{{ $emailTitle ?? 'Learning Curve' }}</title>
</head>
<body style="margin:0;padding:0;background:#f0f4f8;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif;-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f0f4f8;">
<tr><td align="center" style="padding:28px 16px;">

<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px;max-width:600px;">

  {{-- TOP BAR --}}
  <tr>
    <td style="background:{{ $accentColor ?? '#059669' }};border-radius:14px 14px 0 0;padding:28px 36px;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
          <td width="48" style="vertical-align:middle;">
            <div style="width:44px;height:44px;border-radius:10px;background:#fff;text-align:center;line-height:44px;font-size:16px;font-weight:900;color:{{ $accentColor ?? '#059669' }};">LC</div>
          </td>
          <td style="vertical-align:middle;padding-left:12px;">
            <div style="font-size:18px;font-weight:800;color:#fff;line-height:1.2;">Learning Curve</div>
            <div style="font-size:11px;color:{{ $accentLight ?? 'rgba(255,255,255,0.75)' }};letter-spacing:1.2px;text-transform:uppercase;margin-top:2px;">{{ $headerSub ?? 'LJ University Platform' }}</div>
          </td>
        </tr>
      </table>
    </td>
  </tr>

  {{-- BODY --}}
  <tr>
    <td style="background:#ffffff;padding:36px 36px 28px;">
      {{ $slot ?? '' }}
      {!! $bodyHtml ?? '' !!}
    </td>
  </tr>

  {{-- FOOTER --}}
  <tr>
    <td style="background:#1e293b;border-radius:0 0 14px 14px;padding:24px 36px;text-align:center;">
      <div style="font-size:14px;font-weight:700;color:#fff;">Learning Curve &nbsp;&bull;&nbsp; <span style="color:#94a3b8;font-weight:400;">LJ University</span></div>
      <div style="margin-top:12px;font-size:12px;">
        <a href="{{ config('app.url') }}" style="color:#34d399;text-decoration:none;">Home</a>
        <span style="color:#334155;padding:0 8px;">|</span>
        <a href="{{ config('app.url') }}/dashboard" style="color:#34d399;text-decoration:none;">Dashboard</a>
        <span style="color:#334155;padding:0 8px;">|</span>
        <a href="{{ config('app.url') }}/courses" style="color:#34d399;text-decoration:none;">Courses</a>
        <span style="color:#334155;padding:0 8px;">|</span>
        <a href="{{ config('app.url') }}/help" style="color:#34d399;text-decoration:none;">Help Center</a>
      </div>
      <div style="margin-top:10px;font-size:11px;color:#475569;">&copy; {{ date('Y') }} Learning Curve. All rights reserved.</div>
    </td>
  </tr>

</table>
</td></tr>
</table>
</body>
</html>
