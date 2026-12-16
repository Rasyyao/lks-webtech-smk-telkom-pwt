<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModuleFileType;
use App\Enums\ModuleStatus;
use App\Enums\SubmissionStatus;
use App\Enums\TestItemPart;
use App\Http\Controllers\Controller;
use App\Jobs\GradeSubmission;
use App\Models\Module;
use App\Models\ModuleFile;
use App\Models\Submission;
use App\Models\TestItem;
use App\Services\Grading\ScoreCalculator;
use App\Services\Modules\CollectionParser;
use App\Services\Modules\ModuleScheduleService;
use App\Services\Modules\SpecParser;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminModuleController extends Controller
{
    public function __construct(
        private readonly ModuleScheduleService $scheduleService,
        private readonly CollectionParser $collectionParser,
        private readonly SpecParser $specParser,
        private readonly ScoreCalculator $scoreCalculator,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Module::class);

        $statusFilter = $request->query('status');
        $modules = Module::query()
            ->when(filled($statusFilter), fn ($q) => $q->where('status', $statusFilter))
            ->orderByDesc('opens_at')
            ->orderByDesc('id')
            ->get();

        return view('admin.modules.index', [
            'modules' => $modules,
            'statusFilter' => $statusFilter,
            'displayTimezone' => (string) config('app.display_timezone', 'Asia/Jakarta'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Module::class);

        return view('admin.modules.create', [
            'statuses' => ModuleStatus::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Module::class);

        $data = $this->validateModuleData($request);
        $module = Module::query()->create($data);

        return redirect()
            ->route('admin.modules.edit', $module)
            ->with('status', "Module {$module->title} created.");
    }

    public function edit(Module $module): View
    {
        $this->authorize('update', $module);

        return view('admin.modules.edit', [
            'module' => $module->load(['files', 'testItems' => fn ($q) => $q->orderBy('sort_order')]),
            'statuses' => ModuleStatus::cases(),
            'fileTypes' => ModuleFileType::cases(),
            'displayTimezone' => (string) config('app.display_timezone', 'Asia/Jakarta'),
        ]);
    }

    public function update(Request $request, Module $module): RedirectResponse
    {
        $this->authorize('update', $module);

        $data = $this->validateModuleData($request, $module);
        $module->update($data);

        return redirect()
            ->route('admin.modules.edit', $module)
            ->with('status', "Module {$module->title} updated.");
    }

    public function publish(Module $module): RedirectResponse
    {
        $this->authorize('update', $module);

        try {
            $this->scheduleService->publish($module);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('status', "Module {$module->title} published.");
    }

    public function archive(Module $module): RedirectResponse
    {
        $this->authorize('update', $module);

        $this->scheduleService->archive($module);

        return back()->with('status', "Module {$module->title} archived.");
    }

    public function storeFile(Request $request, Module $module): RedirectResponse
    {
        $this->authorize('update', $module);

        $validated = $request->validate([
            'type' => ['required', Rule::enum(ModuleFileType::class)],
            'file' => ['required', 'file', 'max:51200'],
        ]);

        $uploaded = $request->file('file');
        $path = $uploaded->store("modules/{$module->id}", 'local');
        $type = ModuleFileType::from($validated['type']);

        $module->files()->create([
            'type' => $type,
            'path' => $path,
            'original_name' => $uploaded->getClientOriginalName(),
        ]);

        $this->scheduleService->bumpVersionIfNeeded($module, $type);

        return back()->with('status', 'File uploaded.');
    }

    public function destroyFile(Module $module, ModuleFile $file): RedirectResponse
    {
        $this->authorize('update', $module);
        abort_if($file->module_id !== $module->id, 404);

        $type = $file->type;
        Storage::disk('local')->delete($file->path);
        $file->delete();

        $this->scheduleService->bumpVersionIfNeeded($module, $type);

        return back()->with('status', 'File deleted.');
    }

    public function importCollection(Request $request, Module $module): RedirectResponse
    {
        $this->authorize('update', $module);

        $request->validate([
            'collection' => ['required', 'file', 'max:10240'],
        ]);

        $uploaded = $request->file('collection');
        $json = (string) file_get_contents($uploaded->getRealPath());
        $parsed = $this->collectionParser->parse($json);

        $path = $uploaded->store("modules/{$module->id}", 'local');

        $module->files()->where('type', ModuleFileType::Collection)->get()->each(function (ModuleFile $old): void {
            Storage::disk('local')->delete($old->path);
            $old->delete();
        });

        $module->files()->create([
            'type' => ModuleFileType::Collection,
            'path' => $path,
            'original_name' => $uploaded->getClientOriginalName(),
        ]);

        $importedCodes = [];

        foreach ($parsed as $item) {
            $importedCodes[] = $item['code'];

            $existing = TestItem::query()
                ->where('module_id', $module->id)
                ->where('code', $item['code'])
                ->first();

            if ($existing !== null) {
                $existing->update([
                    'name' => $item['name'],
                    'part' => TestItemPart::Backend,
                    'sort_order' => $item['sort_order'],
                ]);
            } else {
                TestItem::query()->create([
                    'module_id' => $module->id,
                    'part' => TestItemPart::Backend,
                    'code' => $item['code'],
                    'name' => $item['name'],
                    'weight' => 10.00,
                    'sort_order' => $item['sort_order'],
                ]);
            }
        }

        TestItem::query()
            ->where('module_id', $module->id)
            ->where('part', TestItemPart::Backend)
            ->whereNotIn('code', $importedCodes)
            ->delete();

        $this->scheduleService->bumpVersionIfNeeded($module, ModuleFileType::Collection);

        return back()->with('status', 'Imported '.count($parsed).' backend test items.');
    }

    public function importSpec(Request $request, Module $module): RedirectResponse
    {
        $this->authorize('update', $module);

        $request->validate([
            'spec' => ['required', 'file', 'max:10240'],
        ]);

        $uploaded = $request->file('spec');
        $source = (string) file_get_contents($uploaded->getRealPath());
        $parsed = $this->specParser->parse($source);

        $path = $uploaded->store("modules/{$module->id}", 'local');

        $module->files()->where('type', ModuleFileType::PlaywrightSpec)->get()->each(function (ModuleFile $old): void {
            Storage::disk('local')->delete($old->path);
            $old->delete();
        });

        $module->files()->create([
            'type' => ModuleFileType::PlaywrightSpec,
            'path' => $path,
            'original_name' => $uploaded->getClientOriginalName(),
        ]);

        $importedCodes = [];

        foreach ($parsed as $item) {
            $importedCodes[] = $item['code'];

            $existing = TestItem::query()
                ->where('module_id', $module->id)
                ->where('code', $item['code'])
                ->first();

            $defaultWeight = $item['part'] === TestItemPart::Connection ? 0.00 : 10.00;

            if ($existing !== null) {
                $existing->update([
                    'name' => $item['name'],
                    'part' => $item['part'],
                    'weight' => $item['part'] === TestItemPart::Connection ? 0.00 : $existing->weight,
                    'sort_order' => 100 + $item['sort_order'],
                ]);
            } else {
                TestItem::query()->create([
                    'module_id' => $module->id,
                    'part' => $item['part'],
                    'code' => $item['code'],
                    'name' => $item['name'],
                    'weight' => $defaultWeight,
                    'expected_checks' => $item['part'] === TestItemPart::Frontend ? 1 : null,
                    'sort_order' => 100 + $item['sort_order'],
                ]);
            }
        }

        TestItem::query()
            ->where('module_id', $module->id)
            ->whereIn('part', [TestItemPart::Frontend, TestItemPart::Connection])
            ->whereNotIn('code', $importedCodes)
            ->delete();

        $this->scheduleService->bumpVersionIfNeeded($module, ModuleFileType::PlaywrightSpec);

        return back()->with('status', 'Imported '.count($parsed).' Playwright test items.');
    }

    public function updateTestItems(Request $request, Module $module): RedirectResponse
    {
        $this->authorize('update', $module);

        $validated = $request->validate([
            'items' => ['required', 'array'],
            'items.*.weight' => ['required', 'numeric', 'min:0', 'max:9999'],
            'items.*.hint' => ['nullable', 'string', 'max:500'],
        ]);

        foreach ($validated['items'] as $id => $attrs) {
            TestItem::query()
                ->where('module_id', $module->id)
                ->where('id', (int) $id)
                ->update([
                    'weight' => (float) $attrs['weight'],
                    'hint' => filled($attrs['hint'] ?? null) ? trim((string) $attrs['hint']) : null,
                ]);
        }

        // Recalculate existing graded submissions' backend scores without re-running tests
        $backendItems = $module->testItems()->where('part', TestItemPart::Backend)->get();
        $gradedSubmissions = $module->submissions()
            ->where('status', SubmissionStatus::Graded)
            ->whereNotNull('backend_path')
            ->with('itemResults')
            ->get();

        foreach ($gradedSubmissions as $submission) {
            if ($submission->itemResults->isEmpty()) {
                continue;
            }

            $newScore = round(
                $this->scoreCalculator->calculatePartScore($backendItems, $submission->itemResults),
                2,
            );
            $submission->forceFill(['backend_score' => $newScore])->save();
        }

        return back()->with('status', 'Test item weights and hints saved.');
    }

    public function check(Module $module): RedirectResponse
    {
        $this->authorize('update', $module);

        $refBackend = $module->files()->where('type', ModuleFileType::ReferenceBackend)->latest('id')->first();
        $refFrontend = $module->files()->where('type', ModuleFileType::ReferenceFrontend)->latest('id')->first();
        $collection = $module->files()->where('type', ModuleFileType::Collection)->latest('id')->first();
        $dump = $module->files()->where('type', ModuleFileType::Dump)->latest('id')->first();

        if ($refBackend === null || $collection === null || $dump === null) {
            return back()->withErrors([
                'module_check' => 'Upload a database dump, Postman collection, and reference backend before running the module check.',
            ]);
        }

        $submission = Submission::query()->create([
            'student_id' => null,
            'module_id' => $module->id,
            'module_version' => $module->version,
            'is_module_check' => true,
            'is_late' => false,
            'backend_path' => $refBackend->path,
            'frontend_path' => $refFrontend?->path,
            'status' => SubmissionStatus::Queued,
        ]);

        GradeSubmission::dispatch($submission->id);

        return back()->with('status', "Module check queued (run #{$submission->id}).");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateModuleData(Request $request, ?Module $module = null): array
    {
        $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('modules', 'slug')->ignore($module?->id),
            ],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::enum(ModuleStatus::class)],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date'],
            'backend_weight' => ['required', 'integer', 'min:0', 'max:100'],
            'frontend_weight' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        $status = ModuleStatus::from($validated['status']);
        $opensAt = filled($validated['opens_at'] ?? null)
            ? Carbon::parse($validated['opens_at'], $displayTimezone)->utc()
            : null;
        $closesAt = filled($validated['closes_at'] ?? null)
            ? Carbon::parse($validated['closes_at'], $displayTimezone)->utc()
            : null;

        $this->scheduleService->validateWeights(
            (int) $validated['backend_weight'],
            (int) $validated['frontend_weight'],
        );

        $this->scheduleService->validateSchedule(
            $opensAt,
            $closesAt,
            requireSchedule: $status === ModuleStatus::Published,
        );

        $slug = filled($validated['slug'] ?? null)
            ? $validated['slug']
            : Str::slug($validated['title']);

        return [
            'title' => $validated['title'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'status' => $status,
            'opens_at' => $opensAt,
            'closes_at' => $closesAt,
            'backend_weight' => (int) $validated['backend_weight'],
            'frontend_weight' => (int) $validated['frontend_weight'],
        ];
    }
}
