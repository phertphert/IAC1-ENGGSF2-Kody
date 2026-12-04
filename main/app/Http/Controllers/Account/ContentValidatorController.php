<?php

namespace App\Http\Controllers\Account;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Services\Account\ContentValidators;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class ContentValidatorController extends Controller
{
    public function show(Request $request, ContentValidators $validators): Response
    {
        abort_unless($request->user()->account_role === Role::Instructor, 403);
        $qualifications = $validators->qualifications($request->user());
        $application = DB::table('content_validator_applications')->where('user_id', $request->user()->id)->first();

        return response()->view('account.content-validator', compact('qualifications', 'application'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request, ContentValidators $validators): RedirectResponse
    {
        abort_unless($request->user()->account_role === Role::Instructor, 403);
        $data = $request->validate([
            'motivation' => ['required', 'string', 'min:20', 'max:500', 'not_regex:/\x00/'],
            'confirmed' => ['required', 'accepted'],
        ]);

        $validators->apply($request->user(), $request->session()->getId(), $data['motivation']);

        return redirect()->route('validator.application.show')
            ->with('status', 'Content Validator application submitted. An Administrator will review your eligibility.');
    }

    public function index(Request $request): Response
    {
        abort_unless($request->user()->account_role === Role::Administrator, 403);
        $applications = DB::table('content_validator_applications')
            ->join('users', 'users.id', '=', 'content_validator_applications.user_id')
            ->orderByRaw("CASE WHEN content_validator_applications.status = 'Pending' THEN 0 ELSE 1 END")
            ->orderByDesc('content_validator_applications.updated_at')
            ->get([
                'content_validator_applications.*',
                'users.username',
            ]);

        return response()->view('account.content-validator-reviews', compact('applications'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function decide(Request $request, int $application, ContentValidators $validators): RedirectResponse
    {
        abort_unless($request->user()->account_role === Role::Administrator, 403);
        $data = $request->validate([
            'record_version' => ['required', 'integer', 'min:1'],
            'decision' => ['required', 'in:Approved,Rejected,Revoked'],
            'review_notes' => ['nullable', 'string', 'max:500', 'not_regex:/\x00/'],
            'confirmed' => ['required', 'accepted'],
        ]);

        $validators->decide(
            $request->user(),
            $request->session()->getId(),
            $application,
            (int) $data['record_version'],
            $data['decision'],
            $data['review_notes'] ?? null
        );

        return redirect()->route('validator.reviews.index')->with('status', 'Content Validator decision saved.');
    }
}
