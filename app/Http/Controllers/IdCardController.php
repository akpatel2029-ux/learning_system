<?php

namespace App\Http\Controllers;

use App\Models\CampusStudent;
use App\Models\CollegeAdmin;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class IdCardController extends Controller
{
    public function campusIdCard()
    {
        $student = Auth::guard('campus')->user();
        $college = $this->resolveCollege($student);
        $card    = $this->buildCampusCardData($student, $college);

        return view('id-cards.show', [
            'layout' => 'campus.layout',
            'card'   => $card,
            'pdfUrl' => route('campus.id-card.pdf'),
        ]);
    }

    public function campusIdCardPdf()
    {
        $student = Auth::guard('campus')->user();
        $college = $this->resolveCollege($student);
        $card    = $this->buildCampusCardData($student, $college);

        $pdf = Pdf::loadView('id-cards.pdf', ['card' => $card]);
        return $pdf->download('College-ID-Card-' . ($card['id_number'] ?? $student->id) . '.pdf');
    }

    public function staffIdCard()
    {
        $user = Auth::user();
        $card = $this->buildEmployeeCardData($user, 'Staff');

        return view('id-cards.show', [
            'layout' => 'admin.layout',
            'card'   => $card,
            'pdfUrl' => route('staff.id-card.pdf'),
        ]);
    }

    public function staffIdCardPdf()
    {
        $user = Auth::user();
        $card = $this->buildEmployeeCardData($user, 'Staff');

        $pdf = Pdf::loadView('id-cards.pdf', ['card' => $card]);
        return $pdf->download('Staff-ID-Card-' . ($card['id_number'] ?? $user->id) . '.pdf');
    }

    public function financeIdCard()
    {
        $user = Auth::user();
        $card = $this->buildEmployeeCardData($user, 'Finance');

        return view('id-cards.show', [
            'layout' => 'admin.layout',
            'card'   => $card,
            'pdfUrl' => route('finance.id-card.pdf'),
        ]);
    }

    public function financeIdCardPdf()
    {
        $user = Auth::user();
        $card = $this->buildEmployeeCardData($user, 'Finance');

        $pdf = Pdf::loadView('id-cards.pdf', ['card' => $card]);
        return $pdf->download('Finance-ID-Card-' . ($card['id_number'] ?? $user->id) . '.pdf');
    }

    public function verify(string $type, string $code)
    {
        $verified = false;
        $record   = null;

        if ($type === 'campus') {
            $id = (int) preg_replace('/[^0-9]/', '', $code);
            $student = CampusStudent::find($id)
                ?? CampusStudent::where('student_id', $code)->first();
            if ($student && $student->isApproved()) {
                $verified = true;
                $college  = $this->resolveCollege($student);
                $record   = $this->buildCampusCardData($student, $college);
            }
        } elseif (in_array($type, ['staff', 'finance'])) {
            $id   = (int) preg_replace('/[^0-9]/', '', $code);
            $user = User::find($id) ?? User::where('employee_id', $code)->first();
            if ($user && !$user->is_blocked && in_array($user->role, ['staff', 'finance', 'admin'])) {
                $verified = true;
                $record   = $this->buildEmployeeCardData($user, ucfirst($type));
            }
        }

        return view('id-cards.verify', compact('verified', 'record', 'type', 'code'));
    }

    private function resolveCollege(CampusStudent $student): ?CollegeAdmin
    {
        if ($student->college_admin_id) {
            $c = CollegeAdmin::find($student->college_admin_id);
            if ($c) return $c;
        }
        if ($student->college_name) {
            return CollegeAdmin::whereRaw('LOWER(TRIM(college_name)) = LOWER(TRIM(?))', [$student->college_name])->first();
        }
        return null;
    }

    private function buildCampusCardData(CampusStudent $student, ?CollegeAdmin $college): array
    {
        $idNumber = $student->student_id ?: ('LC-STU-' . str_pad($student->id, 5, '0', STR_PAD_LEFT));
        $verifyUrl = route('id-card.verify', ['type' => 'campus', 'code' => $student->id]);

        return [
            'kind'           => 'campus',
            'badge'          => 'OFFICIAL COLLEGE STUDENT ID',
            'accent'         => '#059669',
            'accent_dark'    => '#047857',
            'name'           => $student->name,
            'email'          => $student->college_email,
            'photo'          => $student->photo ? asset('storage/' . $student->photo) : null,
            'id_number'      => $idNumber,
            'organization'   => $college?->college_name ?? $student->college_name ?? 'Learning Curve Campus',
            'org_logo'       => ($college && $college->logo) ? asset('storage/' . $college->logo) : null,
            'department'     => $student->department ?? 'General Studies',
            'course'         => $student->course ?? 'Campus Program',
            'semester'       => $student->semester ?? 'Current',
            'academic_year'  => $student->academic_year ?? (now()->year . '-' . (now()->year + 1)),
            'validity'       => $student->valid_until ? $student->valid_until->format('d M Y') : now()->addYear()->format('d M Y'),
            'status'         => 'Verified Active Student',
            'verify_url'     => $verifyUrl,
            'qr_payload'     => $verifyUrl,
            'issued_at'      => ($student->approved_at ?? $student->created_at ?? now())->format('d M Y'),
        ];
    }

    private function buildEmployeeCardData(User $user, string $portalLabel): array
    {
        $prefix = $user->isFinance() ? 'LC-FIN-' : 'LC-STF-';
        $idNumber = $user->employee_id ?: ($prefix . str_pad($user->id, 4, '0', STR_PAD_LEFT));
        $type = $user->isFinance() ? 'finance' : 'staff';
        $verifyUrl = route('id-card.verify', ['type' => $type, 'code' => $user->id]);

        return [
            'kind'           => $type,
            'badge'          => strtoupper($portalLabel) . ' DIGITAL ID CARD',
            'accent'         => $user->isFinance() ? '#d97706' : '#0284c7',
            'accent_dark'    => $user->isFinance() ? '#b45309' : '#0369a1',
            'name'           => $user->name,
            'email'          => $user->email,
            'photo'          => $user->avatar ? asset('storage/' . $user->avatar) : null,
            'id_number'      => $idNumber,
            'organization'   => 'Learning Curve LMS',
            'org_logo'       => null,
            'designation'    => $user->position ?: ($user->isFinance() ? 'Finance Officer' : 'Staff Member'),
            'role_label'     => ucfirst($user->role),
            'department'     => $user->department ?: ($user->isFinance() ? 'Finance & Accounts' : 'Operations & Academic Staff'),
            'joining_date'   => $user->joining_date ? $user->joining_date->format('d M Y') : ($user->created_at?->format('d M Y') ?? now()->format('d M Y')),
            'status'         => $user->is_blocked ? 'Suspended' : 'Verified Active Employee',
            'verify_url'     => $verifyUrl,
            'qr_payload'     => $verifyUrl,
        ];
    }
}
