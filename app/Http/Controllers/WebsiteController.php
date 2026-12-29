<?php

namespace App\Http\Controllers;

use App\Support\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class WebsiteController extends Controller
{
    private const SECTIONS = ['hero' => 'Hero halaman depan', 'info' => 'Info bengkel', 'partner' => 'Partner', 'portofolio' => 'Portofolio', 'lokasi' => 'Lokasi peta'];

    public function show(string $section)
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);

        return view('admin.website', [
            'section' => $section, 'title' => self::SECTIONS[$section],
            'partners' => Site::all()['partners'] ?? [],
            'photos' => array_map('basename', preg_grep('/\.(png|jpe?g|webp)$/i', glob(public_path('img/portfolio/*')) ?: [])),
        ]);
    }

    public function save(Request $request, string $section)
    {
        match ($section) {
            'hero' => $this->hero($request),
            'info' => $this->info($request),
            'partner' => $this->partner($request),
            'portofolio' => $this->portfolio($request),
            'lokasi' => $this->locations($request),
            default => abort(404),
        };

        return back()->with('ok', 'Website diperbarui.');
    }

    public function destroy(Request $request, string $section)
    {
        $name = basename((string) $request->input('name'));

        if ($section === 'hero') {
            File::delete(public_path('img/bengkel.jpg'));
        } elseif ($section === 'portofolio') {
            File::delete(public_path("img/portfolio/$name"));
        } elseif ($section === 'partner') {
            $partners = Site::all()['partners'] ?? [];
            $index = (int) $request->input('index');
            if (! empty($partners[$index]['logo'])) {
                File::delete(public_path('img/partners/'.basename($partners[$index]['logo'])));
            }
            array_splice($partners, $index, 1);
            Site::save(['partners' => $partners]);
        }

        return back()->with('ok', 'Sudah dihapus.');
    }

    private function upload($file, string $folder, string $title): string
    {
        $name = (Str::slug($title) ?: 'foto').'--'.Str::lower(Str::random(6)).'.'.$file->extension();
        $file->move(public_path($folder), $name);

        return $name;
    }

    private function hero(Request $request): void
    {
        $data = $request->validate([
            'hero_title' => 'required|max:120',
            'hero_text' => 'required|max:250',
            'photo' => 'nullable|image|mimes:jpg,jpeg|max:5120',
        ]);
        Site::save(['company' => array_merge(Site::all()['company'] ?? [], collect($data)->except('photo')->all())]);
        if ($request->hasFile('photo')) {
            $request->file('photo')->move(public_path('img'), 'bengkel.jpg');
        }
    }

    private function info(Request $request): void
    {
        $data = $request->validate([
            'name' => 'required|max:80', 'tagline' => 'required|max:150', 'address' => 'required|max:200',
            'phone' => 'required|max:30', 'whatsapp' => 'required|max:30', 'hours' => 'required|max:100',
        ]);
        $data['whatsapp'] = preg_replace('/^0/', '62', preg_replace('/\D/', '', $data['whatsapp']));
        Site::save(['company' => array_merge(Site::all()['company'] ?? [], $data)]);
    }

    private function partner(Request $request): void
    {
        $data = $request->validate(['name' => 'required|max:80', 'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048']);
        $partners = Site::all()['partners'] ?? [];
        $partners[] = ['name' => $data['name'], 'logo' => $request->hasFile('logo') ? $this->upload($request->file('logo'), 'img/partners', $data['name']) : null];
        Site::save(['partners' => $partners]);
    }

    private function portfolio(Request $request): void
    {
        $data = $request->validate(['title' => 'required|max:80', 'photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120']);
        $this->upload($request->file('photo'), 'img/portfolio', $data['title']);
    }

    private function locations(Request $request): void
    {
        $data = $request->validate(['names' => 'array', 'names.*' => 'nullable|max:60', 'places' => 'array', 'places.*' => 'nullable|max:200']);
        $locations = [];
        foreach ($data['names'] ?? [] as $i => $name) {
            if ($name && ! empty($data['places'][$i])) {
                $locations[$name] = $data['places'][$i];
            }
        }
        if (! $locations) {
            throw \Illuminate\Validation\ValidationException::withMessages(['names' => 'Isi minimal satu lokasi.']);
        }
        Site::save(['locations' => $locations]);
    }
}
