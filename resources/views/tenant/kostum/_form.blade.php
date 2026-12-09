@php
    $sizeMap = $costume->sizes->keyBy('size');
    $isActive = old('is_active', $costume->exists ? $costume->is_active : true);
    $isPopular = old('is_popular', $costume->exists ? $costume->is_popular : false);
    $previewUrl = $costume->exists ? $costume->primaryImageUrl() : null;
    $hasPreview = $previewUrl && ! str_contains($previewUrl, 'placeholder.svg');
    $previewCategory = $costume->exists ? ($costume->category?->name ?? 'Tanpa kategori') : 'Tanpa kategori';
@endphp

<div class="row g-4 align-items-start">
    <div class="col-lg-7">
        <section class="search-card p-4 p-lg-5">
            <div class="mb-4">
                <label for="film_name" class="form-label auth-label">Nama film / anime</label>
                <input id="film_name"
                       name="film_name"
                       type="text"
                       value="{{ old('film_name', $costume->film_name) }}"
                       class="form-control auth-input @error('film_name') is-invalid @enderror"
                       required>
                @error('film_name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-4">
                <label for="category_id" class="form-label auth-label">Kategori</label>
                <select id="category_id" name="category_id"
                        class="form-select auth-input @error('category_id') is-invalid @enderror">
                    <option value="">Tanpa kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id', $costume->category_id) === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
                @error('category_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-4">
                <label for="character_name" class="form-label auth-label">Nama tokoh / kostum</label>
                <input id="character_name" name="character_name" type="text"
                       value="{{ old('character_name', $costume->character_name) }}"
                       class="form-control auth-input @error('character_name') is-invalid @enderror" required>
                @error('character_name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6">
                    <label for="gender" class="form-label auth-label">Gender</label>
                        <select id="gender" name="gender"
                            class="form-select auth-input @error('gender') is-invalid @enderror">
                        @foreach (\App\Models\Costume::GENDERS as $value => $label)
                            <option value="{{ $value }}" @selected(old('gender', $costume->gender ?? 'unisex') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('gender')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="city" class="form-label auth-label">Kota</label>
                    <input id="city"
                           name="city"
                           type="text"
                           value="{{ old('city', $costume->city ?? auth()->user()->tenant->city) }}"
                           class="form-control auth-input @error('city') is-invalid @enderror"
                           >
                    @error('city')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="mb-4">
                <label for="description" class="form-label auth-label">Deskripsi</label>
                <textarea id="description" name="description" rows="5"
                          class="form-control auth-input @error('description') is-invalid @enderror"
                          required>{{ old('description', $costume->description) }}</textarea>
                @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-4">
                <label for="accessories" class="form-label auth-label">Aksesori</label>
                <textarea id="accessories" name="accessories" rows="3"
                          class="form-control auth-input @error('accessories') is-invalid @enderror"
                          placeholder="Satu item per baris">{{ old('accessories', $costume->accessories) }}</textarea>
                @error('accessories')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6">
                    <label for="price_per_day" class="form-label auth-label">Harga sewa per hari</label>
                    <input id="price_per_day"
                           name="price_per_day"
                           type="number"
                           min="1000"
                           step="1"
                           value="{{ old('price_per_day', $costume->price_per_day ?? 150000) }}"
                           class="form-control auth-input @error('price_per_day') is-invalid @enderror"
                           >
                    @error('price_per_day')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="deposit" class="form-label auth-label">Deposit (opsional)</label>
                    <input id="deposit"
                           name="deposit"
                           type="number"
                           min="0"
                           step="1"
                           value="{{ old('deposit', $costume->deposit ?? 0) }}"
                           class="form-control auth-input @error('deposit') is-invalid @enderror">
                    <div class="booking-hint mt-1">Kosongkan untuk memakai deposit default.</div>
                    @error('deposit')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div>
            <h3 class="section-title fs-5 mb-3">Stok per ukuran</h3>

            <div class="row g-3 mb-4">
                @foreach (\App\Models\Costume::SIZES as $size)
                    @php($field = 'stock_'.strtolower($size))
                    <div class="col-6 col-md-3">
                        <label for="{{ $field }}" class="form-label auth-label">Ukuran {{ $size }}</label>
                        <input id="{{ $field }}"
                               name="{{ $field }}"
                               type="number"
                               min="0"
                               max="999"
                               step="1"
                               value="{{ old($field, $sizeMap->get($size)?->stock ?? ($size === 'M' ? 1 : 0)) }}"
                               class="form-control auth-input @error($field) is-invalid @enderror">
                        @error($field)
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                @endforeach
            </div>
            </div>

            <div>
            <h3 class="section-title fs-5 mb-3">Foto</h3>

            <div class="mb-4">
                <label for="images" class="form-label auth-label">Foto utama</label>
                <input id="images" name="images[]" type="file" accept="image/*"
                       class="form-control auth-input @error('images') is-invalid @enderror">
                @error('images')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            </div>

            <div class="mb-4">
                <label for="gallery" class="form-label auth-label">Galeri tambahan</label>
                <input id="gallery" name="images[]" type="file" accept="image/*" multiple
                       class="form-control auth-input @error('images.*') is-invalid @enderror">
                @error('images.*')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            @if ($costume->exists && $costume->images->isNotEmpty())
                <div class="mb-4">
                    <p class="form-label auth-label mb-2">Foto saat ini</p>
                    <div class="d-flex flex-wrap gap-3">
                        @foreach ($costume->images as $image)
                            <label class="d-block text-center" style="max-width: 120px;">
                                <img src="{{ $image->url() }}"
                                     alt="Foto kostum {{ $costume->character_name }}"
                                     style="width: 120px; height: 90px; object-fit: cover; border-radius: 0.5rem;">
                                <span class="d-flex align-items-center justify-content-center gap-1 mt-1 small text-muted-ci">
                                    <input type="checkbox" name="remove_images[]" value="{{ $image->id }}">
                                    Hapus
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="mb-4">
                <input type="hidden" name="is_active" value="0">
                <input type="hidden" name="is_popular" value="0">
                <div class="form-check mb-2">
                    <input id="is_active" name="is_active" type="checkbox" value="1" class="form-check-input"
                           @checked($isActive)>
                    <label for="is_active" class="form-check-label">Kostum aktif dan tampil di katalog</label>
                </div>
                <div class="form-check">
                    <input id="is_popular" name="is_popular" type="checkbox" value="1" class="form-check-input"
                           @checked($isPopular)>
                    <label for="is_popular" class="form-check-label">Tandai sebagai kostum populer</label>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 auth-submit">Simpan kostum</button>
        </section>
    </div>

    <div class="col-lg-5">
        <section class="search-card p-4 p-lg-5">
            <label for="costume_images" class="form-label auth-label">Foto kostum</label>
            <input id="costume_images" name="images[]" type="file" accept="image/jpeg,image/png,image/webp"
                   class="form-control auth-input @error('images') is-invalid @enderror">
            @error('images')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror

            <div class="tenant-costume-upload-preview mb-3" style="border-radius: 1rem; overflow: hidden;">
                @if ($hasPreview)
                    <img src="{{ $previewUrl }}"
                         alt="Pratinjau foto kostum"
                         style="width: 100%; height: 100%; object-fit: cover; display: block;">
                @else
                    <span>Foto kostum</span>
                @endif
            </div>

            <p id="costumePreviewName" class="catalog-card-title mb-1 d-none">
                {{ old('character_name', $costume->character_name) ?: 'Nama karakter' }}
            </p>
            <p id="costumePreviewCategory" class="catalog-card-meta mb-2 d-none">{{ $previewCategory }}</p>
            <p id="costumePreviewPrice" class="costume-price mb-0 d-none">
                {{ rupiah(old('price_per_day', $costume->price_per_day ?? 150000)) }}
                <span class="per-day">/ hari</span>
            </p>
            @if ($costume->exists && $costume->images->isNotEmpty())
                <label class="form-check mb-3">
                    <input type="checkbox" name="remove_images[]" value="{{ $costume->images->first()->id }}" class="form-check-input">
                    <span class="form-check-label">Hapus foto utama</span>
                </label>
            @endif
            <button type="submit" class="btn btn-primary w-100 auth-submit">Simpan kostum</button>
        </section>
    </div>
</div>

@once
    @push('scripts')
        <script>
            (function () {
                const name = document.getElementById('character_name');
                const category = document.getElementById('category_id');
                const price = document.getElementById('price_per_day');
                const previewName = document.getElementById('costumePreviewName');
                const previewCategory = document.getElementById('costumePreviewCategory');
                const previewPrice = document.getElementById('costumePreviewPrice');

                function sync() {
                    if (previewName) {
                        previewName.textContent = name.value.trim() || 'Nama karakter';
                    }

                    if (previewCategory) {
                        const selected = category.options[category.selectedIndex];
                        previewCategory.textContent = selected ? selected.textContent.trim() : 'Tanpa kategori';
                    }

                    if (previewPrice) {
                        const amount = parseInt(price.value || '0', 10);
                        previewPrice.textContent = 'Rp' + amount.toLocaleString('id-ID') + ' / hari';
                    }
                }

                [name, category, price].forEach(function (field) {
                    if (field) {
                        field.addEventListener('input', sync);
                        field.addEventListener('change', sync);
                    }
                });

                sync();
            })();
        </script>
    @endpush
@endonce
