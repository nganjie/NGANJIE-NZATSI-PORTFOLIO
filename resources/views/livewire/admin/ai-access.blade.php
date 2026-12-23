<div>
    <x-admin.page-header title="Accès IA" subtitle="Connectez un assistant IA (Claude…) pour gérer le portfolio en conversation." />

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="admin-card flex flex-col gap-4" aria-labelledby="mcp-connect">
            <h2 id="mcp-connect" class="admin-card-title">Se connecter</h2>
            <div>
                <p class="admin-label mb-2">Adresse du serveur MCP</p>
                <div class="flex flex-wrap items-center gap-2" x-data="{ copied: false }">
                    <code class="rounded-lg bg-mist px-3 py-2 text-[15px] break-all">{{ $mcpUrl }}</code>
                    <button type="button" class="admin-btn admin-btn-sm bg-mist text-ink" x-on:click="navigator.clipboard.writeText(@js($mcpUrl)); copied = true; setTimeout(() => copied = false, 2000)">
                        <span x-text="copied ? 'Copié' : 'Copier'">Copier</span>
                    </button>
                </div>
            </div>

            <div class="flex flex-col gap-3 text-[15px]">
                <div>
                    <h3 class="font-semibold">Claude.ai, Claude Desktop ou l'application mobile</h3>
                    <p class="text-muted">Paramètres → Connecteurs → Ajouter un connecteur personnalisé, collez l'adresse ci-dessus, puis connectez-vous et cliquez sur « Autoriser ». Aucun jeton à copier.</p>
                </div>
                <div>
                    <h3 class="font-semibold">Claude Code ou un autre client</h3>
                    <p class="text-muted">Créez un jeton ci-dessous, puis :</p>
                    <code class="mt-2 block rounded-lg bg-ink px-3 py-2.5 text-[13px] break-all text-white">claude mcp add --transport http portfolio {{ $mcpUrl }} --header "Authorization: Bearer VOTRE_JETON"</code>
                </div>
            </div>
        </section>

        <section class="admin-card flex flex-col gap-4" aria-labelledby="mcp-tokens">
            <h2 id="mcp-tokens" class="admin-card-title">Jetons personnels</h2>

            @if ($newToken)
                <div role="status" class="flex flex-col gap-3 rounded-xl bg-lime-soft p-4">
                    <p class="font-semibold text-success">Jeton créé. Copiez-le maintenant : il ne sera plus affiché.</p>
                    <code class="max-h-32 overflow-auto rounded-lg bg-white px-3 py-2 text-[12px] break-all">{{ $newToken }}</code>
                    <div class="flex gap-2" x-data="{ copied: false }">
                        <button type="button" class="admin-btn admin-btn-sm bg-ink text-white" x-on:click="navigator.clipboard.writeText(@js($newToken)); copied = true">
                            <span x-text="copied ? 'Copié' : 'Copier le jeton'">Copier le jeton</span>
                        </button>
                        <button type="button" class="admin-btn admin-btn-sm bg-white text-ink" wire:click="hideToken">J'ai copié le jeton</button>
                    </div>
                </div>
            @endif

            <form wire:submit="createToken" class="flex flex-wrap items-end gap-3">
                <x-admin.field label="Nom de l'appareil ou du client" for="tokenName" class="min-w-56 flex-1">
                    <input id="tokenName" type="text" wire:model="tokenName" placeholder="Claude Code — PC portable" class="admin-input">
                </x-admin.field>
                <button type="submit" class="admin-btn bg-ink text-white">Créer un jeton</button>
            </form>
            <p class="admin-help">Un jeton donne les mêmes droits que votre compte, pendant un an. Ne le partagez pas ; révoquez-le si vous le perdez.</p>
        </section>
    </div>

    <section class="admin-card mt-6" aria-labelledby="mcp-accesses">
        <h2 id="mcp-accesses" class="admin-card-title">Accès actifs</h2>
        @if ($accesses->isEmpty())
            <p class="text-muted">Aucun assistant n'est connecté.</p>
        @else
            <ul class="divide-y divide-mist">
                @foreach ($accesses as $access)
                    <li wire:key="access-{{ $access['id'] }}" class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div>
                            <p class="font-semibold">{{ $access['name'] }}</p>
                            <p class="text-sm text-muted">{{ $access['kind'] }} · depuis le {{ $access['created_at']?->locale('fr')->isoFormat('D MMM YYYY') }}@if ($access['expires_at']) · expire le {{ $access['expires_at']->locale('fr')->isoFormat('D MMM YYYY') }}@endif</p>
                        </div>
                        <button type="button" class="admin-btn admin-btn-sm bg-mist text-danger" wire:click="revoke('{{ $access['id'] }}')" wire:confirm="Révoquer l'accès « {{ $access['name'] }} » ? L'assistant ne pourra plus rien faire sur le portfolio.">Révoquer</button>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="admin-card mt-6" aria-labelledby="mcp-journal">
        <h2 id="mcp-journal" class="admin-card-title">Journal des actions de l'IA</h2>
        @if ($activities->isEmpty())
            <p class="text-muted">Aucune action pour l'instant. Chaque modification faite par un assistant apparaîtra ici, et pourra être annulée.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-[15px]">
                    <thead class="text-sm text-muted">
                        <tr>
                            <th scope="col" class="py-2 pr-4 font-semibold">Date</th>
                            <th scope="col" class="py-2 pr-4 font-semibold">Action</th>
                            <th scope="col" class="py-2 pr-4 font-semibold">Assistant</th>
                            <th scope="col" class="py-2 font-semibold"><span class="sr-only">Annuler</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-mist">
                        @foreach ($activities as $activity)
                            <tr wire:key="activity-{{ $activity->id }}" @class(['text-muted' => $activity->undone_at])>
                                <td class="py-3 pr-4 whitespace-nowrap">{{ $activity->created_at->locale('fr')->isoFormat('D MMM, HH:mm') }}</td>
                                <td class="py-3 pr-4">
                                    <span @class(['line-through' => $activity->undone_at])>{{ $activity->summary }}</span>
                                    @if ($activity->undone_at)<span class="ml-2 rounded-full bg-mist px-2 py-0.5 text-xs font-semibold">annulée</span>@endif
                                </td>
                                <td class="py-3 pr-4 text-sm text-muted">{{ $activity->client ?? '—' }}</td>
                                <td class="py-3 text-right">
                                    @if ($activity->isUndoable())
                                        <button type="button" class="admin-btn admin-btn-sm bg-mist text-ink" wire:click="undo({{ $activity->id }})" wire:confirm="Annuler « {{ $activity->summary }} » ?">Annuler</button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $activities->links() }}</div>
        @endif
    </section>
</div>
