<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>{{ $card['badge'] }} — {{ $card['name'] }}</title>
<style>
body { font-family: DejaVu Sans, sans-serif; background: #f8fafc; margin: 0; padding: 30px; color: #0f172a; }
.card { width: 420px; margin: 0 auto; background: #ffffff; border: 2px solid #cbd5e1; border-radius: 16px; overflow: hidden; }
.header { background: {{ $card['accent'] }}; color: #ffffff; padding: 18px 20px; }
.org { font-size: 15px; font-weight: bold; }
.sub { font-size: 10px; opacity: 0.9; text-transform: uppercase; letter-spacing: 1px; margin-top: 2px; }
.badge { display: inline-block; margin-top: 8px; padding: 3px 10px; background: rgba(255,255,255,0.2); border-radius: 99px; font-size: 9px; font-weight: bold; }
.body { padding: 20px; }
.name { font-size: 18px; font-weight: bold; margin: 0; }
.email { font-size: 11px; color: #64748b; margin: 3px 0 8px 0; }
.idnum { display: inline-block; background: #f1f5f9; padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: bold; }
table.grid { width: 100%; border-collapse: collapse; margin-top: 16px; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; }
table.grid td { padding: 8px 4px; width: 50%; vertical-align: top; }
.lbl { font-size: 9px; color: #94a3b8; text-transform: uppercase; font-weight: bold; display: block; }
.val { font-size: 11px; font-weight: bold; color: #1e293b; }
.footer { margin-top: 14px; font-size: 10px; color: #475569; }
.verified { color: #047857; font-weight: bold; font-size: 11px; }
</style>
</head>
<body>
<div class="card">
    <div class="header">
        <div class="org">Learning Curve — {{ $card['organization'] }}</div>
        <div class="sub">Official Verified Identity Card</div>
        <div class="badge">{{ $card['badge'] }}</div>
    </div>
    <div class="body">
        <p class="name">{{ $card['name'] }}</p>
        <p class="email">{{ $card['email'] }}</p>
        <span class="idnum">ID: {{ $card['id_number'] }}</span>

        <table class="grid">
            @if($card['kind'] === 'campus')
            <tr>
                <td><span class="lbl">Department</span><span class="val">{{ $card['department'] }}</span></td>
                <td><span class="lbl">Course</span><span class="val">{{ $card['course'] }}</span></td>
            </tr>
            <tr>
                <td><span class="lbl">Semester</span><span class="val">{{ $card['semester'] }}</span></td>
                <td><span class="lbl">Academic Year</span><span class="val">{{ $card['academic_year'] }}</span></td>
            </tr>
            <tr>
                <td><span class="lbl">Valid Until</span><span class="val">{{ $card['validity'] }}</span></td>
                <td><span class="lbl">Issued On</span><span class="val">{{ $card['issued_at'] }}</span></td>
            </tr>
            @else
            <tr>
                <td><span class="lbl">Designation</span><span class="val">{{ $card['designation'] }}</span></td>
                <td><span class="lbl">Role</span><span class="val">{{ $card['role_label'] }}</span></td>
            </tr>
            <tr>
                <td><span class="lbl">Department</span><span class="val">{{ $card['department'] }}</span></td>
                <td><span class="lbl">Joining Date</span><span class="val">{{ $card['joining_date'] }}</span></td>
            </tr>
            @endif
        </table>

        <div class="footer">
            <div class="verified">✔ {{ $card['status'] }}</div>
            <div>Verification URL: {{ $card['verify_url'] }}</div>
        </div>
    </div>
</div>
</body>
</html>
