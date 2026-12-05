@php($editing = $category->exists)
<x-app-layout :title="$editing ? 'Edit category' : 'Add category'">
    <a href="{{ route('categories.index') }}" class="mb-4 inline-flex items-center gap-2 text-sm text-muted hover:text-fg"><x-icon name="arrow-left" class="h-4 w-4" />Categories</a>
    <x-page-header :title="$editing ? 'Edit category' : 'Add category'" eyebrow="Catalog" />
    <div class="max-w-xl space-y-6">
        <form method="POST" action="{{ $editing ? route('categories.update', $category) : route('categories.store') }}" class="card card-pad space-y-5">
            @csrf
            @if ($editing) @method('PUT') @endif
            <x-field name="name" label="Name" :value="$category->name" required maxlength="100" autofocus />
            <div class="flex gap-2">
                <button class="btn-primary">{{ $editing ? 'Save changes' : 'Create category' }}</button>
                <a href="{{ route('categories.index') }}" class="btn-ghost">Cancel</a>
            </div>
        </form>
        @if ($editing)
            <form method="POST" action="{{ route('categories.destroy', $category) }}" data-confirm="Delete this category?">
                @csrf @method('DELETE')
                <button class="btn-danger btn-sm"><x-icon name="trash" class="h-4 w-4" />Delete category</button>
                <p class="hint">Only empty categories can be deleted.</p>
            </form>
        @endif
    </div>
</x-app-layout>
