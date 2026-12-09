<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BeneficiaryApplication extends Model
{
    use HasFactory;


    protected $fillable = [
        'name',
        'email',
        'contact_number',
        'area_of_residence',
        'purpose_of_application',
        'programme',
        'beneficiary_image',
        'date_of_birth',
        'gender',
        'state_of_origin',
        'lga',
        'father_occupation',
        'mother_occupation',
        'school_name',
        'class_grade',
        'orphanhood_status',
        'disability_status',
        'disability_details',
        'school_fees_cost',
        'cgpa',

    ];

    const PROGRAMME_INSPIRE_SCHOLARSHIP = 1;
    const PROGRAMME_LIVELONG_DEVELOPMENT = 2;
    const PROGRAMME_MENTORSHIP_CAREER_DAY = 3;
    const PROGRAMME_SCHOOL_BUILDS = 4;
    const PROGRAMME_SPECIAL_SCHOLARSHIP = 5;
    const PROGRAMME_SPECIAL_SUMMER_SCHOOL = 6;

    public static function getProgrammeMapping()
    {
        return [
            self::PROGRAMME_INSPIRE_SCHOLARSHIP => 'The Inspire Scholarship',
            self::PROGRAMME_LIVELONG_DEVELOPMENT => 'Livelong Development',
            self::PROGRAMME_MENTORSHIP_CAREER_DAY => 'Mentorship/Career Day Programme',
            self::PROGRAMME_SCHOOL_BUILDS => 'School Build',
            self::PROGRAMME_SPECIAL_SCHOLARSHIP => 'Special Scholarship',
            self::PROGRAMME_SPECIAL_SUMMER_SCHOOL => 'Special Summer School',
        ];
    }

    public function beneficiaryImageUrl()
    {
        if (! $this->beneficiary_image) {
            return null;
        }

        if (preg_match('/^https?:\/\//i', $this->beneficiary_image)) {
            return $this->beneficiary_image;
        }

        return url('storage/' . $this->beneficiaryImageStoragePath());
    }

    public function beneficiaryImageStoragePath()
    {
        if (! $this->beneficiary_image || preg_match('/^https?:\/\//i', $this->beneficiary_image)) {
            return null;
        }

        $path = preg_replace('/^\/?storage\//i', '', $this->beneficiary_image);
        $path = preg_replace('/^public\//i', '', $path);

        return ltrim($path, '/');
    }

    public function toMappedArray()
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'contact_number' => $this->contact_number,
            'area_of_residence' => $this->area_of_residence,
            'purpose_of_application' => $this->purpose_of_application,
            'programme' => self::getProgrammeMapping()[$this->programme] ?? 'Unknown Programme',
            'date_of_birth' => $this->date_of_birth,
            'gender' => $this->gender,
            'state_of_origin' => $this->state_of_origin,
            'lga' => $this->lga,
            'father_occupation' => $this->father_occupation,
            'mother_occupation' => $this->mother_occupation,
            'school_name' => $this->school_name,
            'class_grade' => $this->class_grade,
            'orphanhood_status' => $this->orphanhood_status,
            'disability_status' => $this->disability_status,
            'disability_details' => $this->disability_details,
            'school_fees_cost' => $this->school_fees_cost,
            'cgpa' => $this->cgpa,
            'beneficiary_image' => $this->beneficiaryImageUrl(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
