<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Department;
use App\Models\User;
use App\Services\QrCodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function index(Request $request): View
    {
        $facilityId = auth()->user()->facility_id;

        $query = Asset::with(['department', 'assignedTo'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        if ($request->filled('department')) {
            $query->where('department_id', $request->integer('department'));
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search'));
            $query->where(function ($q) use ($search) {
                $q->where('asset_code', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('serial_number', 'like', "%{$search}%")
                  ->orWhere('brand', 'like', "%{$search}%")
                  ->orWhere('model', 'like', "%{$search}%");
            });
        }

        $assets = $query->paginate(10)->withQueryString();

        $stats = [
            'total'    => Asset::count(),
            'active'   => Asset::where('status', 'Active')->count(),
            'repair'   => Asset::where('status', 'Under Repair')->count(),
            'warranty' => Asset::whereNotNull('warranty_expires_at')
                ->whereDate('warranty_expires_at', '<=', now()->addDays(60))
                ->whereDate('warranty_expires_at', '>=', now())
                ->count(),
        ];

        $departments = Department::where('facility_id', $facilityId)->orderBy('name')->get();

        return view('assets.index', compact('assets', 'stats', 'departments'));
    }

    public function create(): View
    {
        $facilityId = auth()->user()->facility_id;

        $departments = Department::where('facility_id', $facilityId)->orderBy('name')->get();
        $users = User::where('facility_id', $facilityId)->where('is_active', true)->orderBy('name')->get();

        return view('assets.create', compact('departments', 'users'));
    }

    public function store(Request $request): RedirectResponse
    {
        $facilityId = auth()->user()->facility_id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(['Computer', 'Printer', 'Scanner', 'Network', 'Biometric', 'Medical', 'Power', 'Other'])],
            'brand' => ['nullable', 'string', 'max:120'],
            'model' => ['nullable', 'string', 'max:120'],
            'serial_number' => ['nullable', 'string', 'max:120'],
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('facility_id', $facilityId)],
            'assigned_to_id' => ['nullable', Rule::exists('users', 'id')->where('facility_id', $facilityId)],
            'status' => ['required', Rule::in(['Active', 'Under Repair', 'Retired', 'Lost'])],
            'condition' => ['required', Rule::in(['Good', 'Fair', 'Poor'])],
            'purchased_at' => ['nullable', 'date'],
            'warranty_expires_at' => ['nullable', 'date', 'after_or_equal:purchased_at'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $asset = Asset::create([
            ...$validated,
            'facility_id' => $facilityId,
            'asset_code'  => Asset::nextAssetCode($facilityId),
        ]);

        return redirect()
            ->route('assets.show', $asset)
            ->with('success', "Asset {$asset->asset_code} registered successfully.");
    }

    public function show(Asset $asset): View
    {
        $facilityId = auth()->user()->facility_id;

        $asset->load(['department', 'assignedTo']);

        $departments = Department::where('facility_id', $facilityId)->orderBy('name')->get();
        $users = User::where('facility_id', $facilityId)->where('is_active', true)->orderBy('name')->get();

        $qrSvg = QrCodeGenerator::svg(route('assets.show', $asset), 180);

        return view('assets.show', compact('asset', 'departments', 'users', 'qrSvg'));
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        $facilityId = auth()->user()->facility_id;

        $validated = $request->validate([
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('facility_id', $facilityId)],
            'assigned_to_id' => ['nullable', Rule::exists('users', 'id')->where('facility_id', $facilityId)],
            'status' => ['required', Rule::in(['Active', 'Under Repair', 'Retired', 'Lost'])],
            'condition' => ['required', Rule::in(['Good', 'Fair', 'Poor'])],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $asset->update($validated);

        return redirect()
            ->route('assets.show', $asset)
            ->with('success', 'Asset updated successfully.');
    }

    public function label(Asset $asset): View
    {
        $asset->load(['facility', 'department']);

        $qrSvg = QrCodeGenerator::svg(route('assets.show', $asset), 220);

        return view('assets.label', compact('asset', 'qrSvg'));
    }
}