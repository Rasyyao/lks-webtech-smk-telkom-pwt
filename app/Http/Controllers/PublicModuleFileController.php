<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\ModuleFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicModuleFileController extends Controller
{
    public function __invoke(Module $module, ModuleFile $file): StreamedResponse
    {
        abort_if($file->module_id !== $module->id, 404);
        abort_if(! $file->type->isPublic(), 404);
        abort_if(! $module->isOpen(), 404);
        abort_if(! Storage::disk('local')->exists($file->path), 404);

        return Storage::disk('local')->download($file->path, $file->original_name);
    }
}
