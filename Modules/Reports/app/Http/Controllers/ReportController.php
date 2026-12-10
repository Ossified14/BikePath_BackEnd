<?php

namespace Modules\Reports\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Modules\Reports\Enums\ReportStatus;
use Modules\Reports\Http\Requests\StoreReportRequest;
use Modules\Reports\Http\Requests\UpdateReportRequest;
use Modules\Reports\Http\Requests\VerifyReportRequest;
use Modules\Reports\Http\Resources\ReportResource;
use Modules\Reports\Models\Report;
use Modules\Reports\Services\GeocodingService;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    public function __construct(
        private readonly GeocodingService $geocodingService,
    ) {}

    /**
     * Display reports: admins see all reports, regular users see only their own.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $query = Report::query()
            ->with(['reporter', 'verifier'])
            ->latest();

        if (! $user->isAdmin()) {
            $query->where('reporter_id', $user->id);
        }

        return ReportResource::collection($query->paginate(15));
    }

    /**
     * Store a newly created report with optional photo upload and reverse geocoded address.
     */
    public function store(StoreReportRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $address = isset($validated['address']) && trim($validated['address']) !== ''
            ? $validated['address']
            : $this->geocodingService->reverseGeocode(
                (float) $validated['latitude'],
                (float) $validated['longitude'],
            );

        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('reports', 'public')
            : null;

        $report = Report::query()->create([
            'reporter_id' => $request->user()->id,
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'address' => $address,
            'photo_path' => $photoPath,
            'description' => $validated['description'],
            'status' => ReportStatus::Pending,
        ]);

        return (new ReportResource($report->load(['reporter', 'verifier'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified report if the user is the reporter or an admin.
     */
    public function show(Request $request, Report $report): ReportResource|JsonResponse
    {
        $user = $request->user();

        if (! $user->isAdmin() && $report->reporter_id !== $user->id) {
            return response()->json([
                'message' => 'Forbidden. You are not allowed to view this report.',
            ], Response::HTTP_FORBIDDEN);
        }

        return new ReportResource($report->load(['reporter', 'verifier']));
    }

    /**
     * Update a pending report's location, address, photo, or description.
     */
    public function update(UpdateReportRequest $request, Report $report): ReportResource|JsonResponse
    {
        if ($report->status !== ReportStatus::Pending) {
            return response()->json([
                'message' => 'Only pending reports can be updated.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $request->validated();
        $coordinatesChanged = array_key_exists('latitude', $validated) || array_key_exists('longitude', $validated);

        $latitude = array_key_exists('latitude', $validated)
            ? (float) $validated['latitude']
            : (float) $report->latitude;

        $longitude = array_key_exists('longitude', $validated)
            ? (float) $validated['longitude']
            : (float) $report->longitude;

        $hasManualAddress = array_key_exists('address', $validated)
            && $validated['address'] !== null
            && trim((string) $validated['address']) !== '';

        if (! $hasManualAddress && $coordinatesChanged) {
            $validated['address'] = $this->geocodingService->reverseGeocode($latitude, $longitude);
        }

        if ($request->hasFile('photo')) {
            if ($report->photo_path !== null) {
                Storage::disk('public')->delete($report->photo_path);
            }

            $validated['photo_path'] = $request->file('photo')->store('reports', 'public');
        }

        unset($validated['photo']);

        $report->update($validated);

        return new ReportResource($report->load(['reporter', 'verifier']));
    }

    /**
     * Verify or reject a report as an admin.
     */
    public function verify(VerifyReportRequest $request, Report $report): ReportResource
    {
        $validated = $request->validated();

        $report->update([
            'status' => $validated['status'],
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        return new ReportResource($report->load(['reporter', 'verifier']));
    }
}
