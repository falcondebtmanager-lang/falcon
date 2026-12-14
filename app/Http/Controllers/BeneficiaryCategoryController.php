<?php

namespace App\Http\Controllers;

use App\Models\BeneficiaryCategory;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BeneficiaryCategoryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $categories = BeneficiaryCategory::query()
            ->availableTo($user->client_id)
            ->withCount('debtCases')
            ->orderByRaw('client_id is null')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('beneficiaries.categories', [
            'categories' => $categories,
            'colors' => BeneficiaryCategory::colors(),
            'canManageGlobal' => $user->isFalcon(),
        ]);
    }

    public function store(Request $request, AuditLogger $audit)
    {
        $user = $request->user();
        $clientId = $user->isFalcon() ? null : $user->client_id;
        abort_if(! $user->isFalcon() && ! $clientId, 403, 'Your account is not linked to a client.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', $this->uniqueNameRule($clientId)],
            'color' => ['required', Rule::in(BeneficiaryCategory::colors())],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $category = BeneficiaryCategory::create([
            'client_id' => $clientId,
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name'], $clientId),
            'color' => $data['color'],
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        $audit->log('beneficiary_category.created', $category, ['category_id' => $category->id, 'client_id' => $clientId]);

        return back()->with('status', 'Beneficiary category created.');
    }

    public function update(Request $request, BeneficiaryCategory $category, AuditLogger $audit)
    {
        $this->authorizeCategory($request->user(), $category);

        $clientId = $category->client_id;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', $this->uniqueNameRule($clientId, $category->id)],
            'color' => ['required', Rule::in(BeneficiaryCategory::colors())],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $category->update([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name'], $clientId, $category->id),
            'color' => $data['color'],
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        $audit->log('beneficiary_category.updated', $category, ['category_id' => $category->id, 'client_id' => $clientId]);

        return back()->with('status', 'Beneficiary category updated.');
    }

    public function destroy(Request $request, BeneficiaryCategory $category, AuditLogger $audit)
    {
        $this->authorizeCategory($request->user(), $category);

        if ($category->debtCases()->withTrashed()->exists()) {
            return back()->withErrors([
                'category' => 'This category is still assigned to beneficiaries. Reassign them before deleting it.',
            ]);
        }

        $categoryId = $category->id;
        $category->delete();

        $audit->log('beneficiary_category.deleted', null, ['category_id' => $categoryId, 'client_id' => $category->client_id]);

        return back()->with('status', 'Beneficiary category deleted.');
    }

    private function authorizeCategory($user, BeneficiaryCategory $category): void
    {
        if ($user->isFalcon()) {
            return;
        }

        abort_if($category->isGlobal() || $category->client_id !== $user->client_id, 403);
    }

    private function uniqueNameRule(?string $clientId, ?string $ignoreId = null)
    {
        return Rule::unique('beneficiary_categories', 'name')
            ->where(fn ($query) => $clientId === null ? $query->whereNull('client_id') : $query->where('client_id', $clientId))
            ->ignore($ignoreId);
    }

    private function uniqueSlug(string $name, ?string $clientId, ?string $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $suffix = 2;

        while (BeneficiaryCategory::query()
            ->where('slug', $slug)
            ->when($clientId === null, fn ($query) => $query->whereNull('client_id'), fn ($query) => $query->where('client_id', $clientId))
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
