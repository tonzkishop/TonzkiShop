<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $query = Service::where('is_active', true)->withCount(['saleItems as times_sold' => fn ($q) => $q->whereHas('sale', fn ($s) => $s->where('status', 'completed'))]);

        if ($search = $request->query('search')) {
            $query->where('name', 'like', "%{$search}%");
        }

        $services = $query->orderBy('name')->paginate(15)->withQueryString();

        return view('services.index', compact('services'));
    }

    public function create()
    {
        return view('services.create');
    }

    public function store(Request $request)
    {
        Service::create($this->validated($request));

        return redirect()->route('services.index')->with('success', 'Service added successfully.');
    }

    public function edit(Service $service)
    {
        return view('services.edit', compact('service'));
    }

    public function update(Request $request, Service $service)
    {
        $service->update($this->validated($request));

        return redirect()->route('services.index')->with('success', 'Service updated successfully.');
    }

    /**
     * Deactivate rather than delete, so past sales keep their service.
     */
    public function destroy(Service $service)
    {
        $service->update(['is_active' => false]);

        return redirect()->route('services.index')->with('success', "{$service->name} was removed from the service list.");
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'default_commission' => 'required|numeric|min:0',
            'status' => 'required|in:active,inactive',
        ]);

        $data['is_active'] = $data['status'] === 'active';
        unset($data['status']);

        return $data;
    }
}
