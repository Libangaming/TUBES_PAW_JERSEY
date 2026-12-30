<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTemplateRequest;
use App\Http\Requests\Admin\UpdateTemplateRequest;
use App\Models\AdminActivityLog;
use App\Models\CustomDesignTemplate;
use App\Models\OrderCustomDesign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TemplateController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Auth::user()->isOwner(), 403);

        $sortOptions = [
            'newest' => ['created_at', 'desc'],
            'name_asc' => ['name', 'asc'],
            'name_desc' => ['name', 'desc'],
            'price_asc' => ['base_price', 'asc'],
            'price_desc' => ['base_price', 'desc'],
        ];
        $sort = $request->query('sort', 'newest');
        [$sortColumn, $sortDirection] = $sortOptions[$sort] ?? $sortOptions['newest'];
        $query = CustomDesignTemplate::query()->orderBy($sortColumn, $sortDirection)->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $keyword = trim((string) $request->query('search'));
            $query->where(function ($builder) use ($keyword) {
                $builder->where('code', 'like', "%{$keyword}%")
                    ->orWhere('name', 'like', "%{$keyword}%")
                    ->orWhere('sleeve_type', 'like', "%{$keyword}%")
                    ->orWhere('fit_type', 'like', "%{$keyword}%");
            });
        }

        $templates = $query->paginate(10)->withQueryString();

        return view('admin.templates', compact('templates', 'sort'));
    }

    public function store(StoreTemplateRequest $request)
    {
        $template = CustomDesignTemplate::create($request->validated());

        AdminActivityLog::record(
            'template_created',
            'templates',
            "Menambahkan template custom {$template->name} ({$template->code}).",
            CustomDesignTemplate::class,
            $template->id,
            $template->code
        );

        return back()->with('success', 'Template custom jersey berhasil ditambahkan.');
    }

    public function update(UpdateTemplateRequest $request, $id)
    {
        $template = CustomDesignTemplate::findOrFail($id);
        $template->update($request->validated());

        AdminActivityLog::record(
            'template_updated',
            'templates',
            "Memperbarui template custom {$template->name} ({$template->code}).",
            CustomDesignTemplate::class,
            $template->id,
            $template->code
        );

        return back()->with('success', 'Template custom jersey berhasil diperbarui.');
    }

    public function destroy($id)
    {
        abort_unless(Auth::user()->isOwner(), 403);

        $template = CustomDesignTemplate::findOrFail($id);
        if (OrderCustomDesign::where('custom_design_template_id', $template->id)->exists()) {
            return back()->with('error', 'Template sudah digunakan pada pesanan dan tidak dapat dihapus.');
        }

        $code = $template->code;
        $name = $template->name;
        $templateId = $template->id;
        $template->delete();

        AdminActivityLog::record(
            'template_deleted',
            'templates',
            "Menghapus template custom {$name} ({$code}).",
            CustomDesignTemplate::class,
            $templateId,
            $code
        );

        return back()->with('success', 'Template custom jersey berhasil dihapus.');
    }
}
