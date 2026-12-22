<?php

namespace App\Services\Access;

use App\Models\Practice;
use App\Models\PracticeMembership;
use App\Models\Practitioner;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use App\Services\Security\SafeLog as Log;
use Illuminate\Validation\ValidationException;

final class TeamStore
{
    public function create(array $data): PracticeMembership
    {
        Gate::authorize('team');
        abort_unless(app()->environment(['local', 'testing']), 403);
        $actor = app(CurrentPractice::class)->resolve();
        if ($data['role'] === 'owner') {
            Gate::authorize('ownership');
        }

        return DB::transaction(function () use ($data, $actor) {
            if (User::where('email', $data['email'])->exists()) {
                throw ValidationException::withMessages(['email' => __('access.email_taken')]);
            }
            $u = User::create(array_intersect_key($data, array_flip(['name', 'email', 'password', 'locale'])));
            $m = new PracticeMembership(['role' => $data['role'], 'status' => 'active', 'joined_at' => now()]);
            $m->practice_id = $actor->practice_id;
            $m->user_id = $u->id;
            $m->save();
            if ($data['role'] === 'practitioner' || ! empty($data['profession'])) {
                $p = new Practitioner(['display_name' => $u->name, 'profession' => $data['profession'], 'locale' => $u->locale, 'status' => 'active']);
                $p->practice_id = $m->practice_id;
                $p->user_id = $u->id;
                $p->save();
            }

            return $m;
        });
    }

    public function update(string $publicId, array $data): void
    {
        Gate::authorize('team');
        $actor = app(CurrentPractice::class)->resolve();
        DB::transaction(function () use ($publicId, $data, $actor) {
            Practice::whereKey($actor->practice_id)->lockForUpdate()->firstOrFail();
            $m = PracticeMembership::where('practice_id', $actor->practice_id)->where('public_id', $publicId)->lockForUpdate()->firstOrFail();
            if ($m->role === 'owner' || $data['role'] === 'owner') {
                Gate::authorize('ownership');
            }
            if ($m->user_id === $actor->user_id && $data['status'] !== 'active') {
                throw ValidationException::withMessages(['membership' => __('access.self_suspend')]);
            }
            if ($m->role === 'owner' && $m->status === 'active' && ($data['role'] !== 'owner' || $data['status'] !== 'active') && PracticeMembership::where('practice_id', $m->practice_id)->where('role', 'owner')->where('status', 'active')->whereHas('user', fn ($q) => $q->where('status', 'active'))->count() <= 1) {
                throw ValidationException::withMessages(['membership' => __('access.last_owner')]);
            }
            $m->update($data);
            Log::info('Membership updated', ['membership_id' => $m->id, 'actor_id' => $actor->user_id]);
        });
    }
}
