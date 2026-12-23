@component('layouts.admin-guest', ['title' => 'Autoriser un assistant IA'])
    <div class="flex flex-col gap-6">
        <div>
            <p class="eyebrow mb-2 text-violet">Accès IA</p>
            <h1 class="mb-2 font-display text-[36px] font-extrabold leading-tight tracking-display">Autoriser « {{ $client->name }} » ?</h1>
            <p class="text-muted">Cette application demande à administrer votre portfolio à votre place.</p>
        </div>

        <div class="rounded-2xl bg-mist p-5 text-[15px]">
            <p class="mb-3 font-semibold">Elle pourra :</p>
            <ul class="flex list-disc flex-col gap-1.5 pl-5">
                <li>lire et modifier le profil, les projets, les compétences, le parcours, les technologies et la méthode ;</li>
                <li>publier, dépublier ou supprimer des projets ;</li>
                <li>lire et ranger les messages de contact ;</li>
                <li>ajouter ou supprimer des images et modifier les paramètres.</li>
            </ul>
            <p class="mt-3 text-muted">Elle ne pourra ni changer votre mot de passe, ni envoyer d'e-mail. Chaque action est inscrite dans le journal « Accès IA » et peut être annulée.</p>
        </div>

        @if ($scopes)
            <p class="text-sm text-muted">Autorisations demandées : {{ collect($scopes)->map->description->implode(', ') }}.</p>
        @endif

        <div class="flex flex-wrap gap-3">
            <form method="POST" action="{{ route('passport.authorizations.approve') }}">
                @csrf
                <input type="hidden" name="state" value="{{ $request->state }}">
                <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
                <input type="hidden" name="auth_token" value="{{ $authToken }}">
                <button type="submit" class="btn btn-ink">Autoriser</button>
            </form>

            <form method="POST" action="{{ route('passport.authorizations.deny') }}">
                @csrf
                @method('DELETE')
                <input type="hidden" name="state" value="{{ $request->state }}">
                <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
                <input type="hidden" name="auth_token" value="{{ $authToken }}">
                <button type="submit" class="btn btn-mist">Refuser</button>
            </form>
        </div>

        <p class="text-sm text-muted">Connecté en tant que {{ $user->email }}. Vous pourrez révoquer cet accès à tout moment depuis l'administration.</p>
    </div>
@endcomponent
