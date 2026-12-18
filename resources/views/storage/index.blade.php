<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bucket Storage - Cloud Computing</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div>
            <div class="brand-header">
                <div class="brand-badge">CS</div>
                <div>
                    <div class="brand-title">Bucket Storage</div>
                    <div class="brand-subtitle">Cloud Object Workspace</div>
                </div>
            </div>

            <div class="create-bucket-card">
                <div class="section-label" style="padding: 0; margin-bottom: 8px;">Bucket Baru</div>
                <form action="{{ route('buckets.store') }}" method="POST">
                    @csrf
                    <input type="text" name="name" class="input" placeholder="Contoh: bucket-arsip-2" required style="width: 100%; margin-bottom: 8px;">
                    <input type="text" name="purpose" class="input" placeholder="Fungsi bucket (opsional)" style="width: 100%; margin-bottom: 8px;">
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Buat Bucket</button>
                </form>
            </div>

            <div class="section-label">Daftar Bucket ({{ $buckets->count() }})</div>
            <div class="bucket-list">
                @foreach($buckets as $bucket)
                    @php
                        $isActive = $activeBucket && $activeBucket->id === $bucket->id;
                        $bucketBytes = (int) ($bucket->files_sum_size_bytes ?? 0);
                    @endphp
                    <a href="{{ route('storage.index', ['bucket_id' => $bucket->id]) }}"
                       class="bucket-item {{ $isActive ? 'active' : '' }}">
                        <span class="bucket-name">{{ $bucket->name }}</span>
                        <span class="bucket-size">{{ $bucketBytes }} B</span>
                    </a>
                @endforeach
            </div>
        </div>

        <div class="sidebar-footer">
            Total terpakai: <strong>{{ $totalUsedBytes }} B</strong> di <strong>{{ $buckets->count() }}</strong> bucket
        </div>
    </aside>

    <main class="main-area">
        @if(session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-error">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="page-header">
            <div>
                <h1 class="breadcrumb-heading">
                    @if($activeBucket)
                        <a href="{{ route('storage.index', ['bucket_id' => $activeBucket->id]) }}">
                            {{ $activeBucket->name }}
                        </a>
                        @foreach($breadcrumbs as $crumb)
                            <span class="breadcrumb-sep">/</span>
                            <a href="{{ route('storage.index', ['bucket_id' => $activeBucket->id, 'folder_id' => $crumb->id]) }}" style="color: var(--text-main);">
                                {{ $crumb->name }}
                            </a>
                        @endforeach
                    @else
                        Belum ada bucket
                    @endif
                </h1>
                @if($activeBucket && $activeBucket->purpose)
                    <div class="bucket-purpose">{{ $activeBucket->purpose }}</div>
                @endif
            </div>

            <div class="toolbar">
                <form action="{{ route('storage.index') }}" method="GET" class="inline-form">
                    @if($activeBucket)
                        <input type="hidden" name="bucket_id" value="{{ $activeBucket->id }}">
                    @endif
                    <input type="text" name="search" value="{{ $search }}" class="input" placeholder="Cari nama file...">
                    @if($activeBucket)
                        <label class="checkbox-label">
                            <input type="checkbox" name="current_bucket_only" value="1" {{ request()->boolean('current_bucket_only') ? 'checked' : '' }}>
                            Bucket ini saja
                        </label>
                    @endif
                    <button type="submit" class="btn">Cari</button>
                </form>

                @if($activeBucket)
                    <div class="rename-box">
                        <button type="button" class="btn" data-rename-toggle="edit-bucket-form">Edit Bucket</button>
                        <form id="edit-bucket-form" action="{{ route('buckets.update', $activeBucket) }}" method="POST" class="rename-editor">
                            @csrf
                            @method('PUT')
                            <input type="text" name="name" value="{{ $activeBucket->name }}" class="input" placeholder="Nama bucket..." required>
                            <input type="text" name="purpose" value="{{ $activeBucket->purpose }}" class="input" placeholder="Fungsi bucket...">
                            <button type="submit" class="btn btn-primary">Simpan</button>
                            <button type="button" class="btn" data-rename-cancel="edit-bucket-form">Batal</button>
                        </form>
                    </div>

                    <form action="{{ route('folders.store', $activeBucket) }}" method="POST" class="inline-form">
                        @csrf
                        @if($activeFolder)
                            <input type="hidden" name="parent_id" value="{{ $activeFolder->id }}">
                        @endif
                        <input type="text" name="name" class="input" placeholder="Nama folder baru..." required>
                        <button type="submit" class="btn">Folder baru</button>
                    </form>

                    <form action="{{ route('buckets.destroy', $activeBucket) }}" method="POST" onsubmit="return confirm('Hapus bucket {{ $activeBucket->name }} beserta seluruh isinya?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Hapus bucket</button>
                    </form>
                @endif
            </div>
        </div>

        @if($search !== '')
            <div class="card">
                <div class="card-header-row">
                    <div>
                        <h2 class="card-title">Hasil Pencarian "{{ $search }}"</h2>
                        <p class="card-subtitle">Ditemukan {{ $searchResults->count() }} file</p>
                    </div>
                </div>

                @if($searchResults->isEmpty())
                    <div class="empty-state">Tidak ditemukan file yang cocok dengan kata kunci tersebut.</div>
                @else
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th>Nama File</th>
                                <th>Bucket</th>
                                <th>Folder</th>
                                <th>Ukuran</th>
                                <th>Aksi</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($searchResults as $resFile)
                                <tr>
                                    <td><strong>{{ $resFile->original_name }}</strong></td>
                                    <td><span class="badge">{{ $resFile->bucket?->name }}</span></td>
                                    <td>{{ $resFile->folder?->name ?? 'Root' }}</td>
                                    <td>{{ $resFile->size_bytes }} B</td>
                                    <td>
                                        <a href="{{ asset('storage/' . $resFile->stored_path) }}" target="_blank" class="btn btn-sm">Buka</a>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif

        @if($activeBucket)
            <div class="card">
                <div class="card-header-row">
                    <div>
                        <h2 class="card-title">Unggah Berkas</h2>
                        <p class="card-subtitle">Format yang didukung: PDF, DOCX, XLSX, JPG</p>
                    </div>
                </div>

                <form action="{{ route('files.upload', $activeBucket) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @if($activeFolder)
                        <input type="hidden" name="folder_id" value="{{ $activeFolder->id }}">
                    @endif

                    <div id="dropzone-area" class="dropzone">
                        Seret file ke sini atau klik untuk memilih file ke
                        <strong>{{ $activeBucket->name }}/{{ $activeFolder ? $activeFolder->name . '/' : '' }}</strong>
                    </div>

                    <input id="file-upload-input" type="file" name="files[]" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg" style="display: none;">

                    <div class="upload-footer">
                        <div id="selected-files-preview" class="file-preview-text">
                            Belum ada file dipilih.
                        </div>
                        <button type="submit" class="btn btn-primary">Unggah file</button>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="card-header-row">
                    <div>
                        <h2 class="card-title">Struktur Folder & File</h2>
                        <p class="card-subtitle">{{ $subFolders->count() }} folder, {{ $files->count() }} file pada lokasi ini</p>
                    </div>
                </div>

                @if($subFolders->isEmpty() && $files->isEmpty())
                    <div class="empty-state">
                        Folder ini kosong. Unggah file atau buat folder baru.
                    </div>
                @else
                    <div class="table-wrap">
                        <table>
                            <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Tipe</th>
                                <th>Ukuran</th>
                                <th>Aksi</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($subFolders as $folder)
                                @php $folderEditorId = 'edit-folder-' . $folder->id; @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('storage.index', ['bucket_id' => $activeBucket->id, 'folder_id' => $folder->id]) }}" class="item-link">
                                            {{ $folder->name }}
                                        </a>
                                    </td>
                                    <td><span class="badge">Folder</span></td>
                                    <td>-</td>
                                    <td>
                                        <div class="row-actions">
                                            <a href="{{ route('storage.index', ['bucket_id' => $activeBucket->id, 'folder_id' => $folder->id]) }}" class="btn btn-sm">Buka</a>

                                            <div class="rename-box">
                                                <button type="button" class="btn btn-sm" data-rename-toggle="{{ $folderEditorId }}">Edit Nama</button>
                                                <form id="{{ $folderEditorId }}" action="{{ route('folders.update', $folder) }}" method="POST" class="rename-editor">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="text" name="name" value="{{ $folder->name }}" class="input input-sm" required style="width: 145px;">
                                                    <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                                    <button type="button" class="btn btn-sm" data-rename-cancel="{{ $folderEditorId }}">Batal</button>
                                                </form>
                                            </div>

                                            <form action="{{ route('folders.destroy', $folder) }}" method="POST" onsubmit="return confirm('Hapus folder {{ $folder->name }} beserta seluruh sub-folder dan file di dalamnya?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach

                            @foreach($files as $file)
                                @php $fileEditorId = 'edit-file-' . $file->id; @endphp
                                <tr>
                                    <td><strong>{{ $file->original_name }}</strong></td>
                                    <td><span class="badge">{{ strtoupper($file->extension) }}</span></td>
                                    <td>{{ $file->size_bytes }} B</td>
                                    <td>
                                        <div class="row-actions">
                                            <a href="{{ asset('storage/' . $file->stored_path) }}" target="_blank" class="btn btn-sm">Lihat / Unduh</a>

                                            <div class="rename-box">
                                                <button type="button" class="btn btn-sm" data-rename-toggle="{{ $fileEditorId }}">Edit Nama</button>
                                                <form id="{{ $fileEditorId }}" action="{{ route('files.update', $file) }}" method="POST" class="rename-editor">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="text" name="name" value="{{ $file->original_name }}" class="input input-sm" required style="width: 175px;">
                                                    <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                                    <button type="button" class="btn btn-sm" data-rename-cancel="{{ $fileEditorId }}">Batal</button>
                                                </form>
                                            </div>

                                            <form action="{{ route('files.destroy', $file) }}" method="POST" onsubmit="return confirm('Hapus file {{ $file->original_name }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif
    </main>
</div>
</body>
</html>