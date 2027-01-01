<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DriveFile;
use App\Models\User;
use App\Support\PoleAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Drive du comité d'organisation :
 *  - « Mon drive » : visible uniquement par son propriétaire ;
 *  - « Drive du pays » : partagé par tous les membres du comité d'un même pays (jamais par les autres pays) ;
 *  - « Drive commun JNUAF » : lu par tout le comité ; alimenté par le Bureau, les responsables et les coordinations.
 * Les fichiers sont stockés hors du site et ne sont téléchargeables qu'après ces contrôles.
 */
class DriveController extends Controller
{
    private function country(User $user, Request $request): ?string
    {
        $c = PoleAccess::country($user);

        return $c ?? (string) $request->input('pays', $request->query('pays', "Côte d'Ivoire"));
    }

    private function canWrite(User $user, string $space): bool
    {
        return $space !== 'jnuaf' || $user->isAdmin() || PoleAccess::isLead($user) || $user->canCoordinate();
    }

    private function canSee(User $user, DriveFile $f): bool
    {
        return match ($f->space) {
            'perso' => $f->owner_id === $user->id,
            'pays' => $user->isAdmin() || ($f->country !== null && PoleAccess::country($user) === $f->country),
            'jnuaf' => true,
            default => false,
        };
    }

    private function scoped(User $user, string $space, ?string $country)
    {
        return DriveFile::with('owner:id,name')->where('space', $space)
            ->when($space === 'perso', fn ($q) => $q->where('owner_id', $user->id))
            ->when($space === 'pays', fn ($q) => $q->where('country', $country));
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $space = (string) $request->query('espace', 'perso');
        abort_unless(isset(DriveFile::SPACES[$space]), 404);
        $country = $this->country($user, $request);
        abort_if($space === 'pays' && $country === '', 403, 'Aucun pays n’est rattaché à votre compte.');
        $files = $this->scoped($user, $space, $country)->orderBy('folder')->orderBy('name')->get();

        return view('admin.drive.index', [
            'space' => $space, 'country' => $country, 'files' => $files->groupBy('folder'),
            'used' => (int) $files->sum('bytes'), 'quota' => DriveFile::QUOTAS[$space],
            'canWrite' => $this->canWrite($user, $space), 'allCountries' => PoleAccess::country($user) === null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'space' => ['required', Rule::in(array_keys(DriveFile::SPACES))],
            'folder' => ['nullable', 'string', 'max:80', 'regex:/^[\pL\pN _\-\.]*$/u'],
            'files' => ['required', 'array', 'max:10'],
            'files.*' => ['file', 'max:20480', 'mimes:'.implode(',', DriveFile::EXTENSIONS)],
        ], ['files.*.max' => 'Chaque fichier doit faire 20 Mo au maximum.', 'files.*.mimes' => 'Type de fichier non accepté.', 'folder.regex' => 'Nom de dossier : lettres, chiffres, espaces et tirets uniquement.']);
        $space = $data['space'];
        abort_unless($this->canWrite($user, $space), 403);
        $country = $space === 'pays' ? $this->country($user, $request) : null;
        abort_if($space === 'pays' && $country === '', 403);

        $used = (int) $this->scoped($user, $space, $country)->sum('bytes');
        $incoming = array_sum(array_map(fn ($f) => $f->getSize(), $request->file('files')));
        if ($used + $incoming > DriveFile::QUOTAS[$space]) {
            return back()->withErrors(['files' => 'Espace insuffisant dans ce drive : supprimez d’anciens fichiers.']);
        }

        File::ensureDirectoryExists(DriveFile::dir(), 0750);
        foreach ($request->file('files') as $file) {
            $ext = mb_strtolower($file->getClientOriginalExtension());
            $stored = Str::random(40).'.'.$ext;
            $name = mb_substr(preg_replace('/[^\pL\pN ._()\-]+/u', '', $file->getClientOriginalName()) ?: 'fichier.'.$ext, 0, 190);
            $bytes = $file->getSize();
            $mime = $file->getMimeType();
            $file->move(DriveFile::dir(), $stored);
            DriveFile::create(['space' => $space, 'owner_id' => $user->id, 'country' => $country, 'folder' => trim((string) ($data['folder'] ?? '')),
                'name' => $name, 'stored' => $stored, 'bytes' => $bytes, 'mime' => $mime]);
        }

        return back()->with('status', count($request->file('files')).' fichier(s) ajouté(s).');
    }

    public function download(Request $request, DriveFile $file): BinaryFileResponse
    {
        abort_unless($this->canSee($request->user(), $file) && is_file($file->path()), 404);

        return response()->download($file->path(), $file->name, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    public function destroy(Request $request, DriveFile $file): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->canSee($user, $file), 404);
        abort_unless($file->owner_id === $user->id || $user->isAdmin() || ($file->space !== 'perso' && (PoleAccess::isLead($user) || $user->canCoordinate())), 403);
        @unlink($file->path());
        $file->delete();

        return back()->with('status', 'Fichier supprimé.');
    }
}
