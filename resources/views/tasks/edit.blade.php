<x-layouts.app :title="__('Edit Task')">
    <div class="mx-auto flex w-full max-w-xl flex-1 flex-col gap-6">
        <div>
            <h1 class="text-2xl font-semibold text-neutral-900 dark:text-neutral-100">Edit Task</h1>
            <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">Update your todo item.</p>
        </div>

        <form method="POST" action="{{ route('tasks.update', $task) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="space-y-1">
                <label for="title"
                    class="block text-sm font-medium text-neutral-800 dark:text-neutral-200">Title</label>
                <input id="title" name="title" type="text" required value="{{ old('title', $task->title) }}"
                    class="block w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100">
                @error('title')
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1">
                <label for="description"
                    class="block text-sm font-medium text-neutral-800 dark:text-neutral-200">Description</label>
                <textarea id="description" name="description" rows="4"
                    class="block w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100">{{ old('description', $task->description) }}</textarea>
                @error('description')
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-2">
                <input id="is_done" name="is_done" type="checkbox" value="1" @checked(old('is_done', $task->is_done))
                    class="h-4 w-4 rounded border-neutral-300 text-blue-600 focus:ring-blue-500 dark:border-neutral-700 dark:bg-neutral-900">
                <label for="is_done" class="text-sm text-neutral-800 dark:text-neutral-200">Mark as done</label>
            </div>

            <div class="flex items-center justify-between gap-3 pt-4">
                <a href="{{ route('tasks.index') }}"
                    class="text-sm font-medium text-neutral-600 hover:underline dark:text-neutral-300">Back</a>
                <button type="submit"
                    class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-neutral-900">
                    Update task
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
