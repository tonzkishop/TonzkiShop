{{--
    Shared product form for create and edit. $product is null when creating.
    Field names must stay in sync with ProductController's validation.
--}}
@php
    $editing = isset($product);
    $value = fn (string $field, $default = '') => old($field, $editing ? $product->{$field} : $default);
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6"
     x-data="productPhotoCropper({{ (float) $value('price', 0) }}, {{ (float) $value('cost', 0) }})">

    <div class="lg:col-span-2 space-y-4 sm:space-y-6">
        <x-card title="Product information" description="What customers and staff see when looking up this part.">
            <div class="space-y-5">
                <x-field label="Product name" for="name" :required="true">
                    <input type="text" name="name" id="name" value="{{ $value('name') }}" placeholder="e.g. Brake Pad Set – Front" class="t-input t-control" required>
                </x-field>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <x-field label="SKU" for="sku" :required="true" hint="Unique code printed on the label.">
                        <input type="text" name="sku" id="sku" value="{{ $value('sku') }}" placeholder="e.g. BR-4402" class="t-input t-control font-mono" required>
                    </x-field>

                    <x-field label="Category" for="category_id" :required="true">
                        <select name="category_id" id="category_id" class="t-input t-control" required>
                            <option value="" disabled @selected(! $value('category_id'))>Select a category</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) $value('category_id') === (string) $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </x-field>
                </div>

                <x-field label="Supplier" for="supplier_id" hint="Who you buy this part from.">
                    <select name="supplier_id" id="supplier_id" class="t-input t-control">
                        <option value="">No supplier</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((string) $value('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </x-field>

                <x-field label="Description" for="description">
                    <textarea name="description" id="description" rows="4" placeholder="Fitment, material, brand, anything that helps identify the part…" class="t-input t-control">{{ $value('description') }}</textarea>
                </x-field>
            </div>
        </x-card>

        <x-card title="Pricing" description="Margin updates as you type.">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <x-field label="Selling price" for="price" :required="true">
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-sm t-text-muted">@currency</span>
                        <input type="number" step="0.01" min="0" name="price" id="price" value="{{ $value('price', '0.00') }}" x-model.number="price" class="t-input t-control t-control-icon tabular-nums" required>
                    </div>
                </x-field>

                <x-field label="Unit cost" for="cost" :required="true">
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-sm t-text-muted">@currency</span>
                        <input type="number" step="0.01" min="0" name="cost" id="cost" value="{{ $value('cost', '0.00') }}" x-model.number="cost" class="t-input t-control t-control-icon tabular-nums" required>
                    </div>
                </x-field>

                <div>
                    <span class="t-field-label">Margin</span>
                    <div class="t-control rounded-lg border t-border t-surface tabular-nums font-semibold"
                         :class="margin >= 0 ? 't-success' : 't-danger'"
                         x-text="margin.toFixed(1) + '%'" aria-live="polite">0.0%</div>
                    <p class="t-field-hint" x-text="'@currency' + (price - cost).toFixed(2) + ' profit per item'"></p>
                </div>
            </div>
        </x-card>

        <x-card title="Stock" description="You'll get a low-stock alert when quantity reaches the minimum.">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <x-field label="Quantity on hand" for="quantity" :required="true" :hint="$editing ? 'Changing this records a stock adjustment.' : null">
                    <input type="number" min="0" name="quantity" id="quantity" value="{{ $value('quantity', 0) }}" class="t-input t-control tabular-nums" required>
                </x-field>

                <x-field label="Low-stock alert at" for="minimum_stock" :required="true" hint="Minimum quantity before it's flagged for reorder.">
                    <input type="number" min="0" name="minimum_stock" id="minimum_stock" value="{{ $value('minimum_stock', 5) }}" class="t-input t-control tabular-nums" required>
                </x-field>
            </div>
        </x-card>
    </div>

    <div class="space-y-4 sm:space-y-6">
        <x-card title="Status">
            <x-field label="Listing" for="status" hint="Inactive products move to the Inactive products tab and are hidden from sales.">
                <select name="status" id="status" class="t-input t-control">
                    <option value="active" @selected($value('status', 'active') === 'active')>Active</option>
                    <option value="inactive" @selected($value('status', 'active') === 'inactive')>Inactive</option>
                </select>
            </x-field>
        </x-card>

        <x-card title="Photos" description="Up to 6 images, 4 MB each.">
            @if ($editing && $product->images->isNotEmpty())
                <p class="t-field-hint mb-4">Select photos to remove, then save changes. Uncheck a photo to keep it.</p>
                <div class="grid grid-cols-3 gap-2 mb-4">
                    @foreach ($product->images as $image)
                        <div>
                            <div class="relative aspect-square rounded-md overflow-hidden border t-border">
                                <img src="{{ $image->public_url }}" alt="" class="w-full h-full object-cover">
                                @if ($image->is_primary)
                                    <span class="absolute bottom-1 left-1 text-[10px] font-semibold px-1.5 py-0.5 rounded t-tone-accent">Primary</span>
                                @endif
                            </div>
                            <label class="flex items-center gap-2 text-sm mt-2">
                                <input type="checkbox" name="remove_images[]" value="{{ $image->id }}" @checked(in_array($image->id, (array) old('remove_images', []))) aria-label="Remove photo {{ $loop->iteration }}">
                                Remove
                            </label>
                        </div>
                    @endforeach
                </div>
            @endif

            <label for="images" class="flex flex-col items-center justify-center gap-2 px-4 py-8 rounded-lg border-2 border-dashed t-dashed text-center cursor-pointer transition-colors hover:bg-[var(--color-bg-hover)] focus-within:border-[var(--color-accent)]">
                <svg class="w-8 h-8 t-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" /></svg>
                <span class="text-sm font-medium t-link">{{ $editing ? 'Add more photos' : 'Choose photos' }}</span>
                <span class="text-xs t-text-muted">PNG, JPG or WebP</span>
                <input id="images" type="file" class="sr-only" multiple accept="image/png,image/jpeg,image/webp" @change="pick($event)">
                <input x-ref="photoFiles" name="images[]" type="file" hidden multiple>
            </label>

            <template x-if="previews.length">
                <div class="grid grid-cols-3 gap-2 mt-3">
                    <template x-for="p in previews" :key="p.url">
                        <div>
                            <button type="button" class="block w-full rounded-md focus-visible:outline-2 focus-visible:outline-offset-2" @click="openCrop(p)" :aria-label="'Crop ' + p.name">
                                <img :src="p.url" :alt="p.name" class="aspect-square w-full rounded-md object-cover border t-border">
                            </button>
                            <div class="flex justify-between gap-2 mt-1 text-xs">
                                <button type="button" class="t-link" @click="openCrop(p)">Crop</button>
                                <button type="button" class="t-danger" @click="removePhoto(p)">Remove</button>
                            </div>
                        </div>
                    </template>
                </div>
            </template>

            <p x-show="error" x-text="error" class="mt-2 text-sm t-danger" role="alert"></p>

            <dialog x-ref="cropDialog" @cancel.prevent="cancelCrop()" class="m-auto w-[calc(100%-2rem)] max-w-md max-h-[90dvh] overflow-y-auto rounded-xl border t-border t-card p-5 shadow-xl backdrop:bg-black/60" aria-labelledby="crop-photo-title">
                <h2 id="crop-photo-title" class="text-lg font-semibold">Crop photo to square</h2>
                <p class="mb-2 text-xs t-text-muted truncate" x-text="current?.source.name"></p>
                <p x-show="!image && !error" class="py-8 text-center text-sm t-text-muted" role="status">Loading photo…</p>
                <canvas x-show="image" x-ref="cropCanvas" width="512" height="512" class="w-full aspect-square rounded-lg border t-border bg-white touch-none cursor-grab active:cursor-grabbing" aria-label="Drag photo to position; scroll to zoom within the square crop frame" @wheel.prevent="zoomByScroll($event)" @pointerdown="startDrag($event)" @pointermove="drag($event)" @pointerup="dragging = null" @pointercancel="dragging = null" @lostpointercapture="dragging = null"></canvas>
                <p x-show="error" x-text="error" class="mt-3 text-sm t-danger" role="alert"></p>
                <div class="flex justify-end gap-3 mt-5">
                    <x-button type="button" variant="secondary" @click="cancelCrop()" x-bind:disabled="busy">Cancel</x-button>
                    <x-button type="button" @click="applyCrop()" x-bind:disabled="!image || busy"><span x-text="busy ? 'Saving…' : 'Use square crop'"></span></x-button>
                </div>
            </dialog>

            @error('images') <p class="mt-2 text-sm t-danger">{{ $message }}</p> @enderror
            @error('images.*') <p class="mt-2 text-sm t-danger">{{ $message }}</p> @enderror
            @error('remove_images') <p class="mt-2 text-sm t-danger">{{ $message }}</p> @enderror
            @error('remove_images.*') <p class="mt-2 text-sm t-danger">{{ $message }}</p> @enderror
        </x-card>
    </div>
</div>
