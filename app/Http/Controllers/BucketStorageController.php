<?php

namespace App\Http\Controllers;

use App\Models\Bucket;
use App\Models\Folder;
use App\Models\StoredFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BucketStorageController extends Controller
{
    public function index(Request $request): View
    {
        $buckets = Bucket::withCount('files')->withSum('files', 'size_bytes')->orderBy('id')->get();

        $selectedBucketId = $request->query('bucket_id');
        $activeBucket = $selectedBucketId
            ? $buckets->firstWhere('id', (int) $selectedBucketId)
            : $buckets->first();

        $activeFolder = null;
        $breadcrumbs = [];

        if ($activeBucket && $request->filled('folder_id')) {
            $activeFolder = Folder::where('bucket_id', $activeBucket->id)
                ->find($request->query('folder_id'));

            $current = $activeFolder;
            while ($current) {
                array_unshift($breadcrumbs, $current);
                $current = $current->parent;
            }
        }

        $subFolders = collect();
        $files = collect();

        if ($activeBucket) {
            $subFolders = Folder::where('bucket_id', $activeBucket->id)
                ->where('parent_id', $activeFolder?->id)
                ->orderBy('name')
                ->get();

            $files = StoredFile::with(['bucket', 'folder'])
                ->where('bucket_id', $activeBucket->id)
                ->where('folder_id', $activeFolder?->id)
                ->latest()
                ->get();
        }

        $search = trim((string) $request->query('search', ''));
        $searchResults = collect();

        if ($search !== '') {
            $searchQuery = StoredFile::with(['bucket', 'folder'])
                ->where('original_name', 'like', '%' . $search . '%');

            if ($request->boolean('current_bucket_only') && $activeBucket) {
                $searchQuery->where('bucket_id', $activeBucket->id);
            }

            $searchResults = $searchQuery->latest()->get();
        }

        $totalUsedBytes = (int) StoredFile::sum('size_bytes');

        return view('storage.index', [
            'buckets' => $buckets,
            'activeBucket' => $activeBucket,
            'activeFolder' => $activeFolder,
            'breadcrumbs' => $breadcrumbs,
            'subFolders' => $subFolders,
            'files' => $files,
            'search' => $search,
            'searchResults' => $searchResults,
            'totalUsedBytes' => $totalUsedBytes,
        ]);
    }

    public function storeBucket(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9_-]+$/', 'unique:buckets,name'],
            'purpose' => ['nullable', 'string', 'max:255'],
        ]);

        $bucket = Bucket::create([
            'name' => Str::lower($validated['name']),
            'purpose' => $validated['purpose'] ?? null,
        ]);

        Storage::disk('public')->makeDirectory('buckets/' . $bucket->name);

        return redirect()->route('storage.index', ['bucket_id' => $bucket->id])
            ->with('status', 'Bucket "' . $bucket->name . '" berhasil dibuat.');
    }

    public function updateBucket(Request $request, Bucket $bucket): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-zA-Z0-9_-]+$/',
                'unique:buckets,name,' . $bucket->id,
            ],
            'purpose' => ['nullable', 'string', 'max:255'],
        ]);

        $oldName = $bucket->name;
        $newName = Str::lower($validated['name']);
        $oldRoot = 'buckets/' . $oldName;
        $newRoot = 'buckets/' . $newName;

        if ($oldName !== $newName) {
            if (Storage::disk('public')->exists($oldRoot)) {
                if (!Storage::disk('public')->exists($newRoot)) {
                    Storage::disk('public')->makeDirectory($newRoot);
                }
                $allOldFiles = Storage::disk('public')->allFiles($oldRoot);
                foreach ($allOldFiles as $oldFilePath) {
                    $suffix = Str::after($oldFilePath, $oldRoot . '/');
                    $targetPath = $newRoot . '/' . $suffix;
                    Storage::disk('public')->makeDirectory(dirname($targetPath));
                    if (Storage::disk('public')->move($oldFilePath, $targetPath)) {
                        StoredFile::where('bucket_id', $bucket->id)
                            ->where('stored_path', $oldFilePath)
                            ->update(['stored_path' => $targetPath]);
                    }
                }
                Storage::disk('public')->deleteDirectory($oldRoot);
            } else {
                Storage::disk('public')->makeDirectory($newRoot);
            }
        }

        $bucket->update([
            'name' => $newName,
            'purpose' => array_key_exists('purpose', $validated) ? $validated['purpose'] : $bucket->purpose,
        ]);

        return redirect()->route('storage.index', ['bucket_id' => $bucket->id])
            ->with('status', 'Bucket "' . $bucket->name . '" berhasil diperbarui.');
    }

    public function destroyBucket(Bucket $bucket): RedirectResponse
    {
        $bucketName = $bucket->name;
        Storage::disk('public')->deleteDirectory('buckets/' . $bucketName);
        $bucket->delete();

        $nextBucket = Bucket::orderBy('id')->first();

        return redirect()->route('storage.index', $nextBucket ? ['bucket_id' => $nextBucket->id] : [])
            ->with('status', 'Bucket "' . $bucketName . '" berhasil dihapus.');
    }

    public function storeFolder(Request $request, Bucket $bucket): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer', 'exists:folders,id'],
        ]);

        $cleanFolderName = trim($validated['name']);

        $folder = Folder::create([
            'bucket_id' => $bucket->id,
            'parent_id' => $validated['parent_id'] ?? null,
            'name' => $cleanFolderName,
        ]);

        $folderDiskPath = $this->buildFolderStoragePath($bucket, $folder);
        Storage::disk('public')->makeDirectory($folderDiskPath);

        return redirect()->route('storage.index', [
            'bucket_id' => $bucket->id,
            'folder_id' => $folder->parent_id,
        ])->with('status', 'Folder "' . $folder->name . '" berhasil dibuat.');
    }

    public function updateFolder(Request $request, Folder $folder): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $bucket = $folder->bucket;
        $oldPath = $this->buildFolderStoragePath($bucket, $folder);

        $folder->update([
            'name' => trim($validated['name']),
        ]);

        $newPath = $this->buildFolderStoragePath($bucket, $folder->fresh());

        if ($oldPath !== $newPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->makeDirectory($newPath);
            $filesInOldPath = Storage::disk('public')->allFiles($oldPath);
            foreach ($filesInOldPath as $oldFilePath) {
                $suffix = Str::after($oldFilePath, $oldPath . '/');
                $targetPath = $newPath . '/' . $suffix;
                Storage::disk('public')->makeDirectory(dirname($targetPath));
                if (Storage::disk('public')->move($oldFilePath, $targetPath)) {
                    StoredFile::where('bucket_id', $bucket->id)
                        ->where('stored_path', $oldFilePath)
                        ->update(['stored_path' => $targetPath]);
                }
            }
            Storage::disk('public')->deleteDirectory($oldPath);
        }

        return redirect()->route('storage.index', [
            'bucket_id' => $bucket->id,
            'folder_id' => $folder->parent_id,
        ])->with('status', 'Folder "' . $folder->name . '" berhasil diubah.');
    }

    public function destroyFolder(Folder $folder): RedirectResponse
    {
        $bucket = $folder->bucket;
        $parentId = $folder->parent_id;
        $folderPath = $this->buildFolderStoragePath($bucket, $folder);

        $descendantFolderIds = $this->collectDescendantFolderIds($folder);
        $allTargetFolderIds = array_merge([$folder->id], $descendantFolderIds);

        $filesToDelete = StoredFile::whereIn('folder_id', $allTargetFolderIds)->get();
        foreach ($filesToDelete as $file) {
            if ($file->stored_path && Storage::disk('public')->exists($file->stored_path)) {
                Storage::disk('public')->delete($file->stored_path);
            }
            $file->delete();
        }

        if (Storage::disk('public')->exists($folderPath)) {
            Storage::disk('public')->deleteDirectory($folderPath);
        }

        $folder->delete();

        return redirect()->route('storage.index', [
            'bucket_id' => $bucket->id,
            'folder_id' => $parentId,
        ])->with('status', 'Folder beserta isinya berhasil dihapus.');
    }

    public function uploadFile(Request $request, Bucket $bucket): RedirectResponse
    {
        $validated = $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => [
                'required',
                'file',
                'max:20480',
                'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg',
            ],
            'folder_id' => ['nullable', 'integer', 'exists:folders,id'],
        ]);

        $folder = null;
        if (!empty($validated['folder_id'])) {
            $folder = Folder::where('bucket_id', $bucket->id)->find($validated['folder_id']);
        }

        $relativeFolderPath = $this->buildFolderStoragePath($bucket, $folder);

        foreach ($validated['files'] as $uploadedFile) {
            $originalName = $uploadedFile->getClientOriginalName();
            $extension = strtolower($uploadedFile->getClientOriginalExtension());
            $mimeType = $uploadedFile->getMimeType();
            $sizeBytes = (int) $uploadedFile->getSize();
            $uniqueName = time() . '_' . Str::random(8) . '.' . $extension;

            $storedPath = $uploadedFile->storeAs($relativeFolderPath, $uniqueName, 'public');

            StoredFile::create([
                'bucket_id' => $bucket->id,
                'folder_id' => $folder?->id,
                'original_name' => $originalName,
                'stored_path' => $storedPath,
                'extension' => $extension,
                'mime_type' => $mimeType,
                'size_bytes' => $sizeBytes,
            ]);
        }

        return redirect()->route('storage.index', [
            'bucket_id' => $bucket->id,
            'folder_id' => $folder?->id,
        ])->with('status', count($validated['files']) . ' file berhasil diunggah.');
    }

    public function updateFile(Request $request, StoredFile $file): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $newName = trim($validated['name']);
        $currentExt = '.' . strtolower($file->extension);

        if ($currentExt !== '.' && !Str::endsWith(Str::lower($newName), $currentExt)) {
            $newName .= $currentExt;
        }

        $file->update([
            'original_name' => $newName,
        ]);

        return redirect()->route('storage.index', [
            'bucket_id' => $file->bucket_id,
            'folder_id' => $file->folder_id,
        ])->with('status', 'Nama file berhasil diubah menjadi "' . $file->original_name . '".');
    }

    public function destroyFile(StoredFile $file): RedirectResponse
    {
        $bucketId = $file->bucket_id;
        $folderId = $file->folder_id;

        if ($file->stored_path && Storage::disk('public')->exists($file->stored_path)) {
            Storage::disk('public')->delete($file->stored_path);
        }

        $file->delete();

        return redirect()->route('storage.index', [
            'bucket_id' => $bucketId,
            'folder_id' => $folderId,
        ])->with('status', 'File berhasil dihapus.');
    }

    private function buildFolderStoragePath(Bucket $bucket, ?Folder $folder): string
    {
        $path = 'buckets/' . $bucket->name;
        if (!$folder) {
            return $path;
        }

        $chain = [];
        $curr = $folder;
        while ($curr) {
            array_unshift($chain, Str::slug($curr->name, '_'));
            $curr = $curr->parent;
        }

        return $path . '/' . implode('/', $chain);
    }

    private function collectDescendantFolderIds(Folder $folder): array
    {
        $ids = [];
        foreach ($folder->children as $child) {
            $ids[] = $child->id;
            $ids = array_merge($ids, $this->collectDescendantFolderIds($child));
        }
        return $ids;
    }
}