<?php

namespace App\Http\Controllers\Gamification;

use App\Http\Controllers\Controller;
use App\Models\LearningCourse;
use App\Services\Documents\PdfDocuments;
use App\Services\Gamification\VerifiedCertificates;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class CertificateController extends Controller
{
    public function download(Request $request, LearningCourse $course, VerifiedCertificates $certificates, PdfDocuments $pdfs): Response
    {
        $certificate = $certificates->issueOrFetch($request->user(), $request->session()->getId(), $course);
        $bytes = $pdfs->render('certificates.pdf', [
            'certificate' => $certificate,
            'learnerUsername' => $request->user()->username,
            'verifyUrl' => route('certificates.verify', $certificate->certificate_code),
        ]);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="kody-certificate-'.$certificate->certificate_code.'.pdf"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function verify(string $code): Response
    {
        $clean = strtoupper(trim($code));
        $certificate = preg_match('/\AKODY-CERT-[A-Z0-9]{10}\z/', $clean) === 1
            ? DB::table('course_certificates')
                ->join('users', 'users.id', '=', 'course_certificates.user_id')
                ->where('course_certificates.certificate_code', $clean)
                ->first([
                    'course_certificates.certificate_code',
                    'course_certificates.course_title',
                    'course_certificates.instructor_username',
                    'course_certificates.issued_at',
                    'users.username as learner_username',
                ])
            : null;

        return response()->view('certificates.verify', [
            'code' => $clean,
            'certificate' => $certificate,
        ], $certificate ? 200 : 404)->header('Cache-Control', 'no-store');
    }
}
