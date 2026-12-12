<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePromoRequest;
use App\Http\Requests\UpdatePromoRequest;
use App\Models\Promo;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PromoController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Promo::class);

        return view('manage.promos.index', [
            'promos' => Promo::latest('start_date')->paginate(15),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Promo::class);

        return view('manage.promos.form', [
            'promo' => new Promo(['start_date' => today(), 'is_active' => true]),
        ]);
    }

    public function store(StorePromoRequest $request): RedirectResponse
    {
        $promo = Promo::create($this->payload($request));

        (new ActivityLogger)->log('activity', 'promo.created', $promo, null, $promo->only([
            'title', 'start_date', 'end_date', 'is_active',
        ]));

        return redirect()->route('manage.promos.index')->with('status', 'Promo dibuat.');
    }

    public function edit(Promo $promo): View
    {
        $this->authorize('update', $promo);

        return view('manage.promos.form', compact('promo'));
    }

    public function update(UpdatePromoRequest $request, Promo $promo): RedirectResponse
    {
        $this->authorize('update', $promo);
        $old = $promo->only(['title', 'body', 'start_date', 'end_date', 'is_active']);
        $promo->update($this->payload($request));

        (new ActivityLogger)->log('activity', 'promo.updated', $promo, $old, $promo->only([
            'title', 'start_date', 'end_date', 'is_active',
        ]));

        return redirect()->route('manage.promos.index')->with('status', 'Promo diperbarui.');
    }

    public function destroy(Request $request, Promo $promo): RedirectResponse
    {
        $this->authorize('delete', $promo);
        $reason = $request->validate(['reason' => ['required', 'string', 'max:255']])['reason'];
        $promo->delete();

        (new ActivityLogger)->log('activity', 'promo.deleted', $promo, $promo->only(['title']), [
            'reason' => $reason,
        ]);

        return redirect()->route('manage.promos.index')->with('status', 'Promo dihapus.');
    }

    private function payload(Request $request): array
    {
        $data = $request->validated();

        return [
            'title' => $data['title'],
            'body' => $data['body'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
