<?php

namespace App\Http\Controllers;


use App\Models\BeneficiaryApplication;
use App\Services\CloudinaryService;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BeneficiaryApplicationController extends Controller
{
    public function index()
    {
        $applications = BeneficiaryApplication::query()
            ->when(request()->query('search', '') != '', function ($query) {
                $query->where('name', 'like', '%' . request()->query('search') . '%');
                $query->orWhere('email', 'like', '%' . request()->query('search') . '%');
                $query->orWhere('contact_number', 'like', '%' . request()->query('search') . '%');
                return $query;
            })->latest()
            ->paginate(20);

        return view('admin.application.beneficiary.index')
            ->with('applications', $applications)
            ->with('programmeMapping', BeneficiaryApplication::getProgrammeMapping());
    }

    public function show($id)
    {
        $application = BeneficiaryApplication::find($id);
        return view('admin.application.beneficiary.show')
            ->with('application', $application)
            ->with('programmeMapping', BeneficiaryApplication::getProgrammeMapping());
    }

    public function store(Request $request, CloudinaryService $cloudinary)
    {
        $this->validate($request, [
            'name' => 'required|string',
            'email' => 'required|email',
            'contact_number' => 'required|string',
            'area_of_residence' => 'required|string',
            'purpose_of_application' => 'string',
            'programme' => 'required|numeric',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|string',
            'state_of_origin' => 'nullable|string',
            'lga' => 'nullable|string',
            'father_occupation' => 'nullable|string',
            'mother_occupation' => 'nullable|string',
            'school_name' => 'nullable|string',
            'class_grade' => 'nullable|string',
            'orphanhood_status' => 'nullable|in:Yes,No',
            'disability_status' => 'nullable|in:Yes,No',
            'disability_details' => 'nullable|string',
            'school_fees_cost' => 'nullable|numeric|min:0',
            'cgpa' => 'nullable|string|max:30',
            'beneficiary_image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $application = new BeneficiaryApplication;
        $application->name = $request->name;
        $application->email = $request->email;
        $application->contact_number = $request->contact_number;
        $application->area_of_residence = $request->area_of_residence;
        $application->purpose_of_application = $request->purpose_of_application;
        $application->programme = $request->programme;
        $application->date_of_birth = $request->date_of_birth;
        $application->gender = $request->gender;
        $application->state_of_origin = $request->state_of_origin;
        $application->lga = $request->lga;
        $application->father_occupation = $request->father_occupation;
        $application->mother_occupation = $request->mother_occupation;
        $application->school_name = $request->school_name;
        $application->class_grade = $request->class_grade;
        $application->orphanhood_status = $request->orphanhood_status;
        $application->disability_status = $request->disability_status;
        $application->disability_details = $request->disability_details;
        $application->school_fees_cost = $request->school_fees_cost;
        $application->cgpa = $request->cgpa;

        if ($request->hasFile('beneficiary_image')) {
            if ($cloudinary->isConfigured()) {
                try {
                    $application->beneficiary_image = $cloudinary->uploadBeneficiaryImage(
                        $request->file('beneficiary_image')
                    );
                } catch (\Throwable $e) {
                    Log::error('Error uploading beneficiary image to Cloudinary: ' . $e->getMessage());

                    return back()
                        ->withErrors(['beneficiary_image' => 'We could not upload the beneficiary image. Please try again.'])
                        ->withInput();
                }
            } else {
                $application->beneficiary_image = $request->file('beneficiary_image')
                    ->store('beneficiaries', 'public');
            }
        }

        $application->save();

        try {
            \Illuminate\Support\Facades\Notification::route('mail', env('MAIL_ADMIN_ADDRESS'))
                ->notify(new \App\Notifications\AppEvent([
                    'action' => "New beneficiary application",
                    'link' => '/admin/beneficiaries',
                ]));
        } catch (\Exception $e) {
            \Log::error('Error sending beneficiary application notification: ' . $e->getMessage());
        }

        return back()->with('success', 'Application Created');
    }


    public function destroy($id)
    {
        $application = BeneficiaryApplication::find($id);
        $application->delete();
        return back()->with('success', 'Application Deleted');
    }

    public function downloadImage($id)
    {
        $application = BeneficiaryApplication::findOrFail($id);

        if (! $application->beneficiary_image) {
            return back()->with('error', 'No beneficiary image found.');
        }

        if (preg_match('/^https?:\/\//i', $application->beneficiary_image)) {
            try {
                $response = Http::timeout(30)->get($application->beneficiary_image);
            } catch (\Throwable $e) {
                Log::error('Error downloading remote beneficiary image: ' . $e->getMessage());

                return back()->with('error', 'Could not download beneficiary image.');
            }

            if (! $response->successful()) {
                return back()->with('error', 'Could not download beneficiary image.');
            }

            $extension = pathinfo(parse_url($application->beneficiary_image, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION) ?: 'jpg';
            $filename = $this->beneficiaryImageFilename($application, $extension);

            return response()->streamDownload(
                fn () => print $response->body(),
                $filename,
                ['Content-Type' => $response->header('Content-Type') ?: 'image/jpeg']
            );
        }

        $path = $application->beneficiaryImageStoragePath();

        if (! $path || ! Storage::disk('public')->exists($path)) {
            return back()->with('error', 'Beneficiary image file was not found on the server.');
        }

        $extension = pathinfo($path, PATHINFO_EXTENSION) ?: 'jpg';

        return Storage::disk('public')->download(
            $path,
            $this->beneficiaryImageFilename($application, $extension)
        );
    }

    private function beneficiaryImageFilename(BeneficiaryApplication $application, string $extension): string
    {
        $name = Str::slug($application->name ?: 'beneficiary');

        return $name . '-beneficiary-image.' . strtolower($extension);
    }
}
