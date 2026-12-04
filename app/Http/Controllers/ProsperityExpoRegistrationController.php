<?php

namespace App\Http\Controllers;

use App\Models\ParticipantRegisterProsperityExpo;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * Public registration for the Prosperity Expo: form, QR ticket (thank-you
 * page + PDF). Admins check people in by scanning the QR code
 * (EventCheckInController).
 */
class ProsperityExpoRegistrationController extends Controller
{
    /**
     * Stored values (the admin panel filters on them) => label, price, description.
     */
    public const PARTICIPANT_TYPES = [
        'Exhibitor : Rp. 10.000.000' => ['Exhibitor', 'Rp 10.000.000', 'Display your products and services to an international audience.'],
        'Sponsor : Rp. 25.000.000' => ['Sponsor', 'Rp 25.000.000', 'Premium visibility and branding opportunities.'],
        'Visitor : Free' => ['Visitor', 'Free', 'Explore the exhibition and meet exhibitors and partners.'],
    ];

    public function create()
    {
        return view('prosperity-expo.create', ['types' => self::PARTICIPANT_TYPES]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:participant_register_prosperity_expo,email',
            'company_name' => 'required|string|max:255',
            'position' => 'required|string|max:255',
            'contact' => 'required|string|max:50',
            'participant_type' => ['required', Rule::in(array_keys(self::PARTICIPANT_TYPES))],
            'company_type' => 'required|string|max:255',
            'product_description' => 'required|string|max:3000',
            'company_social_media_username' => 'nullable|string|max:255',
            'company_profile' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
        ], [
            'email.unique' => 'This email is already registered. Check your inbox or contact the organisers for your ticket.',
        ]);

        $participant = ParticipantRegisterProsperityExpo::create([
            ...$validated,
            'company_profile' => $request->file('company_profile')?->store('company_profiles', 'public'),
            'qr_code' => (string) Str::uuid(),
        ]);

        // QR image for the PDF ticket (the check-in desk scans the UUID).
        $qrPath = 'qr-codes/participant-'.$participant->id.'.png';
        Storage::disk('public')->put($qrPath, QrCode::format('png')->size(300)->generate($participant->qr_code));

        $pdf = Pdf::loadView('exports.registration-pdf', [
            'participant' => $participant,
            'qrPath' => storage_path('app/public/'.$qrPath),
        ]);
        Storage::put('pdfs/registration-'.$participant->id.'.pdf', $pdf->output());

        return redirect()->route('prosperity-expo.thankyou', ['qr_code' => $participant->qr_code]);
    }

    /**
     * The ticket page. The URL contains the UUID, so only the registrant has it.
     */
    public function thankYou(string $qrCode)
    {
        $participant = ParticipantRegisterProsperityExpo::where('qr_code', $qrCode)->firstOrFail();

        return view('prosperity-expo.thank-you', [
            'participant' => $participant,
            'type' => self::PARTICIPANT_TYPES[$participant->participant_type][0] ?? $participant->participant_type,
            'qrImage' => base64_encode(QrCode::format('png')->size(240)->margin(1)->generate($participant->qr_code)),
        ]);
    }

    public function downloadPdf(string $qrCode)
    {
        $participant = ParticipantRegisterProsperityExpo::where('qr_code', $qrCode)->firstOrFail();
        $filePath = 'pdfs/registration-'.$participant->id.'.pdf';

        abort_unless(Storage::exists($filePath), 404, 'PDF file not found.');

        return Storage::download($filePath, 'prosperity-expo-ticket.pdf');
    }
}
