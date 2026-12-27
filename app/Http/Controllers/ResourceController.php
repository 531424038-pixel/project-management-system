<?php

namespace App\Http\Controllers;

use App\Models\Resource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResourceController extends Controller
{
    public function index(): View
    {
        $resources = Resource::with(['activities.project'])
            ->withCount('activities')
            ->orderBy('name')
            ->get();

        return view('resources.index', compact('resources'));
    }

    public function create(): View
    {
        return view('resources.create', ['resource' => new Resource()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateResource($request);
        Resource::create($data);

        return redirect()
            ->route('resources.index')
            ->with('success', 'Sumber daya "' . $data['name'] . '" berhasil ditambahkan.');
    }

    public function edit(Resource $resource): View
    {
        return view('resources.edit', compact('resource'));
    }

    public function update(Request $request, Resource $resource): RedirectResponse
    {
        $data = $this->validateResource($request);
        $resource->update($data);

        return redirect()
            ->route('resources.index')
            ->with('success', 'Sumber daya "' . $resource->name . '" berhasil diperbarui.');
    }

    public function destroy(Resource $resource): RedirectResponse
    {
        $name = $resource->name;
        $resource->delete();

        return redirect()
            ->route('resources.index')
            ->with('success', 'Sumber daya "' . $name . '" berhasil dihapus beserta penugasannya.');
    }

    private function validateResource(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
        ], [
            'name.required' => 'Nama anggota wajib diisi.',
            'role.required' => 'Peran atau jabatan wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);
    }
}
