<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Territory;
use App\Models\User;
use App\Services\SensitiveActionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Périmètres supplémentaires d'un compte de coordination : ville, pays, continent
 * (pôle Afrique, pôle Europe...) ou global. Ajout et retrait validés par le super admin
 * (route « sensitive:2,update_user_scopes »). Les périmètres posés par le comité
 * (grade country_lead) se gèrent depuis « Grades du comité ».
 */
class UserScopeController extends Controller
{
    public function index(User $user): View
    {
        return view('admin.users.scopes', [
            'target' => $user->loadMissing('territory'),
            'scopes' => $this->rows($user),
            'territories' => Territory::orderBy('city')->get(['id', 'city', 'country']),
            'countries' => Territory::query()->distinct()->orderBy('country')->pluck('country'),
            'continents' => (array) config('jnuaf_access.continents', []),
        ]);
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        if ($error = $this->refusal($user)) {
            return back()->withErrors(['scope_type' => $error]);
        }

        $data = $request->validate([
            'scope_type' => ['required', Rule::in(User::SCOPE_TYPES)],
            'scope_value' => ['nullable', 'string', 'max:100'],
        ]);

        $type = $data['scope_type'];
        $value = trim((string) ($data['scope_value'] ?? ''));
        $row = ['scope_id' => null, 'scope_value' => null];

        $valid = match ($type) {
            'city' => ctype_digit($value) && Territory::whereKey((int) $value)->exists(),
            'country' => $value !== '' && Territory::where('country', $value)->exists(),
            'continent' => in_array($value, (array) config('jnuaf_access.continents', []), true),
            'global' => true,
        };

        if (! $valid) {
            return back()->withErrors(['scope_value' => 'Choisissez une valeur valide pour ce type de périmètre.']);
        }

        if ($type === 'city') {
            $row['scope_id'] = (int) $value;
        } elseif ($type !== 'global') {
            $row['scope_value'] = $value;
        }

        $exists = DB::table('user_scopes')->where('user_id', $user->id)->where('scope_type', $type)
            ->where('scope_id', $row['scope_id'])->where('scope_value', $row['scope_value'])->exists();

        if ($exists) {
            return back()->withErrors(['scope_type' => 'Ce périmètre est déjà attribué.']);
        }

        $insert = $row + [
            'user_id' => $user->id,
            'scope_type' => $type,
            'role' => 'coordinator',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('user_scopes', 'source')) {
            $insert['source'] = 'manual';
        }

        DB::table('user_scopes')->insert($insert);

        $this->audit($request, $user, 'Périmètre ajouté', $this->describe($type, $row));

        return back()->with('status', 'Périmètre ajouté.');
    }

    public function destroy(Request $request, User $user, int $scope): RedirectResponse
    {
        $row = DB::table('user_scopes')->where('id', $scope)->where('user_id', $user->id)->first();
        abort_if($row === null, 404);

        if (($row->source ?? 'manual') === 'committee') {
            return back()->withErrors(['scope_type' => 'Ce périmètre vient du grade : modifiez le grade dans « Grades du comité ».']);
        }

        DB::table('user_scopes')->where('id', $row->id)->delete();

        $this->audit($request, $user, 'Périmètre retiré', $this->describe($row->scope_type, (array) $row));

        return back()->with('status', 'Périmètre retiré.');
    }

    private function refusal(User $user): ?string
    {
        return match (true) {
            $user->isAdmin() => 'Un administrateur voit déjà tous les territoires.',
            ! $user->canCoordinate() => "Ce compte est membre : un périmètre élargi n'a d'effet que pour une coordination. Changez d'abord son grade ou son rôle.",
            $user->suspended_at !== null => 'Ce compte est suspendu.',
            default => null,
        };
    }

    private function rows(User $user)
    {
        $cities = Territory::pluck('city', 'id');

        return DB::table('user_scopes')->where('user_id', $user->id)->orderBy('scope_type')->get()
            ->map(function ($s) use ($cities) {
                $s->label = $this->describe($s->scope_type, (array) $s, $cities)['Périmètre'];
                $s->source = $s->source ?? 'manual';

                return $s;
            });
    }

    private function describe(string $type, array $row, $cities = null): array
    {
        $cities ??= Territory::pluck('city', 'id');

        $label = match ($type) {
            'city' => 'Ville : '.($cities[$row['scope_id'] ?? 0] ?? '#'.($row['scope_id'] ?? '?')),
            'country' => 'Pays : '.($row['scope_value'] ?? '?'),
            'continent' => 'Continent : '.($row['scope_value'] ?? '?'),
            'global' => 'Tous les territoires (global)',
            default => $type,
        };

        return ['Périmètre' => $label];
    }

    private function audit(Request $request, User $target, string $title, array $details): void
    {
        $audit = app(SensitiveActionService::class);

        try {
            $audit->log($request, $request->user(), $title, $details + ['Compte' => $target->email]);
        } catch (\Throwable $e) {
            report($e);
        }

        $audit->notify($target, $title, $details + ['Par' => (string) $request->user()->name], $request);
    }
}
