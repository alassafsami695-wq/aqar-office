<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LeadRequest;
use App\Models\Lead;
use App\Models\Project;
use App\Models\Property;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;

/**
 * استقبال العملاء المحتملين (Leads) من نماذج التواصل والاستفسار عن العقارات والمشاريع.
 */
class LeadController extends Controller
{
    public function store(LeadRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Honeypot: إذا امتلأ الحقل المخفي نُعيد نجاحاً وهمياً دون حفظ (للروبوتات)
        if (! empty($data['website'])) {
            return response()->json([
                'data' => ['message' => 'تم إرسال طلبك بنجاح، سيتواصل معك فريق المكتب قريباً.'],
            ], 201);
        }

        $property = ! empty($data['property_code'])
            ? Property::query()->where('code', $data['property_code'])->first()
            : null;

        $project = ! empty($data['project_slug'])
            ? Project::query()->where('slug', $data['project_slug'])->first()
            : null;

        $vehicle = ! empty($data['vehicle_code'])
            ? Vehicle::query()->where('code', $data['vehicle_code'])->first()
            : null;

        $source = isset($data['source'])
            ? (LeadSource::tryFrom($data['source']) ?? LeadSource::ContactForm)
            : ($property ? LeadSource::PropertyInquiry : ($project ? LeadSource::ProjectInquiry : ($vehicle ? LeadSource::VehicleInquiry : LeadSource::ContactForm)));

        $lead = Lead::query()->create([
            'property_id' => $property?->id,
            'project_id' => $project?->id,
            'vehicle_id' => $vehicle?->id,
            'name' => $data['name'] ?? null,
            'phone' => $data['phone'],
            'message' => isset($data['message']) ? strip_tags((string) $data['message']) : null,
            'source' => $source,
            'status' => LeadStatus::New,
        ]);

        return response()->json([
            'data' => [
                'id' => $lead->id,
                'message' => 'تم إرسال طلبك بنجاح، سيتواصل معك فريق المكتب قريباً.',
            ],
        ], 201);
    }
}
