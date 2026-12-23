<?php

namespace App\Livewire\Admin;

use App\Mcp\Journal;
use App\Models\McpActivity;
use App\Models\User;
use App\Support\McpTokens;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Laravel\Passport\Token;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

#[Title('Accès IA')]
class AiAccess extends Component
{
    use WithPagination;

    public string $tokenName = '';

    public ?string $newToken = null;

    public function createToken(): void
    {
        $this->validate(['tokenName' => ['required', 'string', 'max:80']], [], ['tokenName' => 'nom']);

        $this->newToken = McpTokens::create($this->user(), $this->tokenName);
        $this->reset('tokenName');
    }

    public function hideToken(): void
    {
        $this->newToken = null;
    }

    /**
     * Revoke a personal token, or every token of an OAuth client.
     */
    public function revoke(string $tokenId): void
    {
        $token = $this->user()->tokens()->with('client')->whereKey($tokenId)->firstOrFail();

        $tokens = $token->client->hasGrantType('personal_access')
            ? collect([$token])
            : $this->user()->tokens()->where('client_id', $token->client_id)->get();

        DB::transaction(function () use ($tokens) {
            $tokens->each->revoke();
            DB::table('oauth_refresh_tokens')->whereIn('access_token_id', $tokens->pluck('id'))->update(['revoked' => true]);
        });

        $this->dispatch('notify', message: 'Accès révoqué.');
    }

    public function undo(int $activityId): void
    {
        try {
            Journal::undo(McpActivity::query()->findOrFail($activityId));
            $this->dispatch('notify', message: 'Action annulée.');
        } catch (RuntimeException $exception) {
            $this->dispatch('notify', message: $exception->getMessage());
        }
    }

    public function render(): View
    {
        return view('livewire.admin.ai-access', [
            'mcpUrl' => route('mcp'),
            'accesses' => $this->activeAccesses(),
            'activities' => McpActivity::query()->latest('id')->paginate(20),
        ]);
    }

    /**
     * One line per personal token, and one per connected OAuth client.
     *
     * @return Collection<int, array{id: string, name: string, kind: string, created_at: mixed, expires_at: mixed}>
     */
    private function activeAccesses(): Collection
    {
        return $this->user()->tokens()->with('client')
            ->where('revoked', false)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest()
            ->get()
            ->unique(fn (Token $token) => $token->client->hasGrantType('personal_access') ? 'token-'.$token->id : 'client-'.$token->client_id)
            ->map(fn (Token $token) => [
                'id' => (string) $token->id,
                'name' => $token->client->hasGrantType('personal_access') ? (string) $token->name : $token->client->name,
                'kind' => $token->client->hasGrantType('personal_access') ? 'Jeton personnel' : 'Connexion OAuth',
                'created_at' => $token->created_at,
                'expires_at' => $token->expires_at,
            ])
            ->values();
    }

    private function user(): User
    {
        /** @var User */
        return auth()->user();
    }
}
