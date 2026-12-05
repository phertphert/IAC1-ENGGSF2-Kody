<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 28px; }
    body { font-family: DejaVu Sans, sans-serif; color: #0f172a; margin: 0; }
    .frame { border: 6px double #1d4ed8; padding: 36px 44px; min-height: 460px; position: relative; background: #f8fafc; }
    .eyebrow { font-size: 11px; letter-spacing: 3px; text-transform: uppercase; color: #1d4ed8; font-weight: bold; margin: 0 0 8px; }
    h1 { font-size: 32px; margin: 0 0 18px; color: #0f172a; }
    .lead { font-size: 14px; color: #475569; margin: 0 0 10px; }
    .recipient { font-size: 28px; font-weight: bold; color: #1d4ed8; margin: 0 0 16px; border-bottom: 2px solid #cbd5e1; padding-bottom: 8px; display: inline-block; }
    .course { font-size: 20px; font-weight: bold; color: #0f172a; margin: 8px 0 24px; }
    .meta { width: 100%; border-collapse: collapse; margin-top: 28px; }
    .meta td { vertical-align: top; padding-right: 20px; font-size: 12px; color: #334155; }
    .meta strong { display: block; color: #0f172a; font-size: 13px; margin-bottom: 3px; }
    .verify { margin-top: 26px; padding-top: 12px; border-top: 1px solid #cbd5e1; font-size: 10px; color: #64748b; }
</style>
</head>
<body>
<div class="frame">
    <p class="eyebrow">KODY VERIFIED COMPLETION CERTIFICATE</p>
    <h1>Certificate of Completion</h1>
    <p class="lead">This certifies that</p>
    <div class="recipient">{{ $learnerUsername }}</div>
    <p class="lead">has successfully completed all required lessons and assessments in the verified course</p>
    <div class="course">{{ $certificate->course_title }}</div>
    <table class="meta">
        <tr>
            <td><strong>Verified Instructor</strong>{{ $certificate->instructor_username }}</td>
            <td><strong>Issued On</strong>{{ \Carbon\CarbonImmutable::parse($certificate->issued_at)->setTimezone('Asia/Manila')->format('F j, Y') }}</td>
            <td><strong>Certificate Code</strong>{{ $certificate->certificate_code }}</td>
        </tr>
    </table>
    <div class="verify">
        Verify authenticity at {{ $verifyUrl }} · Issued by Kody only for 100% server-validated completion of courses authored by staff-verified Instructors.
    </div>
</div>
</body>
</html>
