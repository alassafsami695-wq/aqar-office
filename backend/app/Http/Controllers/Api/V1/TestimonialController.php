<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\TestimonialResource;
use App\Models\Testimonial;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TestimonialController extends Controller
{
    /**
     * آراء العملاء السابقين.
     * GET /api/v1/testimonials
     */
    public function index(): AnonymousResourceCollection
    {
        return TestimonialResource::collection(
            Testimonial::query()->active()->orderBy('sort_order')->orderByDesc('id')->get()
        );
    }
}
