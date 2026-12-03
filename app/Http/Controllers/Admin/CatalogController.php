<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** CRUD produk (aturan konversi) dan event untuk super admin. */
class CatalogController extends Controller
{
    public function productForm(?Product $product = null)
    {
        return $this->view('konversi', 'produk-form', ['product' => $product ?? new Product(['type' => 'paket', 'vote_reward' => 2, 'is_active' => true])]);
    }

    public function productSave(Request $request, ?Product $product = null)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Product::TYPES))],
            'name' => ['required', 'string', 'max:80'],
            'price' => ['required', 'integer', 'min:1000', 'max:10000000'],
            'vote_reward' => ['required', 'integer', 'min:2', 'max:1000'],
            'quota_label' => ['nullable', 'string', 'max:30'],
            'validity_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'features' => ['nullable', 'string', 'max:600'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
        $data['features'] = collect(preg_split('/\r?\n/', $data['features'] ?? ''))->map(fn ($f) => trim($f))->filter()->values()->all();
        $data['sort'] = (int) ($data['sort'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');

        $isNew = ! $product?->exists;
        $product ??= new Product();
        if ($isNew) {
            $data['slug'] = $this->slug(Product::class, $data['name']);
        }
        $product->fill($data)->save();
        AuditLog::record($isNew ? 'conversion.create' : 'conversion.edit', ['product' => $product->name, 'to' => $product->vote_reward]);

        return redirect()->route('admin.index', 'konversi')->with('toast', $isNew ? 'Produk baru ditambahkan.' : 'Produk diperbarui.');
    }

    public function productDelete(Product $product)
    {
        if ($product->orders()->exists()) {
            $product->update(['is_active' => false]);

            return back()->with('toast', 'Produk sudah punya transaksi, jadi dinonaktifkan saja.');
        }
        AuditLog::record('conversion.delete', ['product' => $product->name]);
        $product->delete();

        return back()->with('toast', 'Produk dihapus.');
    }

    public function eventForm(?Event $event = null)
    {
        return $this->view('event', 'event-form', [
            'event' => $event ?? new Event(['theme' => 'blue', 'is_published' => true, 'start_at' => now()->startOfHour(), 'end_at' => now()->addWeeks(2)->startOfHour()]),
            'owners' => User::where('role', User::ROLE_PANITIA)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function eventSave(Request $request, ?Event $event = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'organizer' => ['required', 'string', 'max:120'],
            'location' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:2000'],
            'rules' => ['nullable', 'string', 'max:2000'],
            'theme' => ['required', Rule::in(['blue', 'pink', 'navy'])],
            'owner_id' => ['nullable', Rule::exists('users', 'id')->where('role', User::ROLE_PANITIA)],
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'announced_at' => ['nullable', 'date', 'after_or_equal:end_at'],
        ]);
        $data['is_published'] = $request->boolean('is_published');

        $isNew = ! $event?->exists;
        $event ??= new Event();
        if ($isNew) {
            $data['slug'] = $this->slug(Event::class, $data['name']);
        }
        $event->fill($data)->save();
        AuditLog::record($isNew ? 'event.create' : 'event.edit', ['event' => $event->name]);

        return redirect()->route('admin.index', 'event')->with('toast', $isNew ? 'Event baru dibuat.' : 'Event diperbarui.');
    }

    public function eventDelete(Event $event)
    {
        AuditLog::record('event.delete', ['event' => $event->name]);
        $event->delete();

        return back()->with('toast', 'Event dihapus beserta kandidat dan suaranya.');
    }

    private function view(string $section, string $page, array $data)
    {
        return view('pages.admin.'.$page, $data + AdminController::shell($section));
    }

    private function slug(string $model, string $name): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base;
        for ($i = 2; $model::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
