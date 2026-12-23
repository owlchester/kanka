<x-box>
    <form wire:submit="submit" class="flex flex-col gap-6">
        <div>
            <h2 class="text-2xl">{{ __('campaigns/import.markdown.mapping_title') }}</h2>
            <p class="text-sm opacity-75 mt-1">
                {{ __('campaigns/import.markdown.mapping_helper', ['total' => count($files), 'mapped' => $mappedCount]) }}
            </p>
        </div>

        @error('files')
            <div class="alert alert-error text-sm">{{ $message }}</div>
        @enderror

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4 rounded-lg bg-base-200/50">
            <div class="flex flex-col gap-2">
                <label class="text-xs font-semibold opacity-80">{{ __('campaigns/import.markdown.default_category') }}</label>
                <div class="flex flex-wrap gap-2 items-center">
                    <select wire:model="defaultEntityType" class="form-control flex-1 min-w-40">
                        <option value="">{{ __('campaigns/import.markdown.skip') }}</option>
                        @foreach ($entityTypes as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="button" wire:click="applyDefaultCategory(true)" class="btn2 btn-sm btn-outline">
                        {{ __('campaigns/import.markdown.apply_all') }}
                    </button>
                </div>
            </div>

            <div class="flex flex-col gap-2 justify-center">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="isPrivate" class="checkbox checkbox-sm" />
                    <span class="text-sm">{{ __('campaigns/import.markdown.is_private') }}</span>
                </label>
            </div>
        </div>

        @if (!empty($folders))
            <div class="flex flex-col gap-2">
                <h3 class="text-sm font-semibold opacity-80">{{ __('campaigns/import.markdown.folder_bulk') }}</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                    @foreach ($folders as $folder)
                        <div class="flex items-center gap-2 p-2 rounded bg-base-200/40">
                            <span class="text-xs font-mono truncate flex-1" title="{{ $folder }}">{{ $folder }}/</span>
                            <select wire:model="folderDefaults.{{ $folder }}" class="form-control text-xs w-44">
                                <option value="">{{ __('campaigns/import.markdown.skip') }}</option>
                                @foreach ($entityTypes as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <button type="button" wire:click="applyFolderCategory('{{ addslashes($folder) }}')" class="btn2 btn-xs btn-outline">
                                {{ __('campaigns/import.markdown.apply') }}
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="flex flex-col gap-2">
            <h3 class="text-sm font-semibold opacity-80">{{ $tagLabel }}</h3>
            <livewire:campaigns.tags
                :campaign="$campaign"
                wire:model="tags"
            />
        </div>

        <div class="overflow-x-auto">
            <table class="table-auto w-full border-collapse">
                <thead>
                    <tr class="border-b border-base-300 text-left text-xs uppercase opacity-75">
                        <th class="py-2 px-2">{{ __('campaigns/import.markdown.file') }}</th>
                        <th class="py-2 px-2">{{ __('crud.fields.name') }}</th>
                        <th class="py-2 px-2">{{ __('crud.fields.category') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($files as $index => $file)
                        <tr class="border-b border-base-200" wire:key="md-file-{{ $index }}">
                            <td class="py-2 px-2 text-xs font-mono opacity-75 max-w-xs truncate" title="{{ $file['path'] }}">
                                {{ $file['path'] }}
                            </td>
                            <td class="py-2 px-2">
                                <input
                                    type="text"
                                    wire:model="files.{{ $index }}.name"
                                    class="form-control w-full"
                                />
                                @error("files.{$index}.name")
                                    <p class="text-xs text-error mt-1">{{ $message }}</p>
                                @enderror
                            </td>
                            <td class="py-2 px-2">
                                <select wire:model.live="files.{{ $index }}.entity_type_id" class="form-control w-full">
                                    <option value="">{{ __('campaigns/import.markdown.skip') }}</option>
                                    @foreach ($entityTypes as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error("files.{$index}.entity_type_id")
                                    <p class="text-xs text-error mt-1">{{ $message }}</p>
                                @enderror
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn2 btn-primary">
                {{ __('campaigns/import.markdown.submit') }}
            </button>
        </div>
    </form>
</x-box>
