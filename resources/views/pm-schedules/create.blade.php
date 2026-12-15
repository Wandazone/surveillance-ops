<x-layouts.app title="Create PM Schedule" :breadcrumbs="['PM Schedules' => route('pm-schedules.index'), 'Create' => null]">
    <x-page-header
        title="Create Preventive Maintenance Program"
        description="Establish recurring inspection checklists and dispatch intervals for CCTV cameras, network switches, power supplies, and covered operational locations."
    />

    <form method="POST" action="{{ route('pm-schedules.store') }}" class="max-w-4xl rounded-lg border border-slate-200 bg-white p-6 shadow-xs dark:bg-slate-900 dark:border-slate-800">
        @csrf

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Program / Schedule Name <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Monthly WTP Area CCTV & Switch Inspection" class="mt-1 w-full rounded border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-primary focus:outline-hidden dark:bg-slate-800 dark:border-slate-700 dark:text-white">
                @error('name') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Inspection Frequency <span class="text-red-500">*</span></label>
                <select name="frequency" required class="mt-1 w-full rounded border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 dark:bg-slate-800 dark:border-slate-700 dark:text-white">
                    @foreach ($frequencies as $f)
                        <option value="{{ $f->value }}" @selected(old('frequency') === $f->value)>{{ $f->label() }}</option>
                    @endforeach
                </select>
                @error('frequency') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Specific Asset (Optional)</label>
                <select name="asset_id" class="mt-1 w-full rounded border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 dark:bg-slate-800 dark:border-slate-700 dark:text-white">
                    <option value="">Apply to all matching equipment</option>
                    @foreach ($assets as $asset)
                        <option value="{{ $asset->id }}" @selected(old('asset_id') == $asset->id)>
                            [{{ $asset->asset_tag }}] {{ $asset->name }} ({{ $asset->location?->name }})
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Equipment Types Array (Editable Dynamic List) --}}
            <div class="sm:col-span-2 rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40"
                 x-data="{
                     equipmentTypes: {{ \Illuminate\Support\Js::from(old('equipment_types', [
                         ['type' => 'camera', 'name' => 'Kamera CCTV', 'notes' => '']
                     ])) }},
                     presets: {{ \Illuminate\Support\Js::from(collect($equipmentTypes)->map(fn($t) => ['type' => $t->value, 'name' => $t->label()])) }},
                     addType(typeVal = 'camera', name = '', notes = '') {
                         if (!name) {
                             const found = this.presets.find(p => p.type === typeVal);
                             name = found ? found.name : typeVal;
                         }
                         this.equipmentTypes.push({
                             type: typeVal,
                             name: name,
                             notes: notes,
                             is_custom: typeVal === 'other'
                         });
                     },
                     removeType(index) {
                         this.equipmentTypes.splice(index, 1);
                     },
                     onPresetSelect(index, event) {
                         const val = event.target.value;
                         if (val === 'CUSTOM') {
                             this.equipmentTypes[index].type = 'other';
                             this.equipmentTypes[index].name = '';
                             this.equipmentTypes[index].is_custom = true;
                         } else if (val) {
                             const found = this.presets.find(p => p.type === val);
                             if (found) {
                                 this.equipmentTypes[index].type = found.type;
                                 this.equipmentTypes[index].name = found.name;
                                 this.equipmentTypes[index].is_custom = false;
                             }
                         }
                     }
                 }">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200/80 pb-3 dark:border-slate-700">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-blue-100 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                                </svg>
                            </span>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">
                                Equipment Types Array <span class="text-[11px] font-normal normal-case text-slate-500">(Daftar Tipe Perangkat yang Dicakup)</span>
                            </h3>
                        </div>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                            Pilih atau tambahkan satu atau beberapa tipe perangkat (CCTV, PoE Switch, Server NVR, dll.) dalam program inspeksi ini.
                        </p>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="addType('other', '', '')" class="inline-flex items-center gap-1 rounded border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            + Tipe Kustom
                        </button>
                        <button type="button" @click="addType('camera')" class="inline-flex items-center gap-1 rounded bg-blue-600 px-2.5 py-1 text-xs font-semibold text-white shadow-2xs hover:bg-blue-700">
                            + Tambah Tipe
                        </button>
                    </div>
                </div>

                {{-- Quick Preset Chips --}}
                <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                    <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Quick Add:</span>
                    <template x-for="preset in presets" :key="preset.type">
                        <button type="button"
                                @click="addType(preset.type, preset.name, '')"
                                class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-white px-2.5 py-0.5 text-[11px] font-medium text-slate-700 hover:border-blue-400 hover:text-blue-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            <span class="text-blue-500">+</span>
                            <span x-text="preset.name"></span>
                        </button>
                    </template>
                </div>

                {{-- Primary equipment type fallback input --}}
                <input type="hidden" name="equipment_type" :value="equipmentTypes[0]?.type || 'camera'">

                {{-- Dynamic Array Rows --}}
                <div class="mt-3 space-y-2.5" x-show="equipmentTypes.length > 0">
                    <template x-for="(eq, index) in equipmentTypes" :key="index">
                        <div class="flex flex-col gap-2 rounded-lg border border-slate-200 bg-white p-3 shadow-2xs sm:flex-row sm:items-center dark:border-slate-700 dark:bg-slate-900">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-blue-50 text-[10px] font-bold text-blue-600 dark:bg-blue-950 dark:text-blue-400" x-text="index + 1"></span>

                            {{-- Preset Selector --}}
                            <div class="w-full sm:w-48">
                                <label class="block text-[10px] font-medium text-slate-500 sm:hidden">Pilih Kategori</label>
                                <select @change="onPresetSelect(index, $event)" class="w-full rounded border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                    <optgroup label="Preset Standar">
                                        <template x-for="p in presets" :key="p.type">
                                            <option :value="p.type" :selected="eq.type === p.type" x-text="p.name"></option>
                                        </template>
                                    </optgroup>
                                    <option value="CUSTOM" :selected="eq.is_custom">✏️ Custom / Perangkat Lainnya</option>
                                </select>
                                <input type="hidden" :name="'equipment_types[' + index + '][type]'" :value="eq.type">
                            </div>

                            {{-- Equipment Name (Editable Text) --}}
                            <div class="flex-1 min-w-[160px]">
                                <label class="block text-[10px] font-medium text-slate-500 sm:hidden">Nama Perangkat / Tipe <span class="text-red-500">*</span></label>
                                <input type="text"
                                       :name="'equipment_types[' + index + '][name]'"
                                       x-model="eq.name"
                                       placeholder="Nama Tipe Perangkat (cth: Kamera CCTV, Switch Network PoE)"
                                       required
                                       class="w-full rounded border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-blue-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                            </div>

                            {{-- Notes / Target Details (Editable Text) --}}
                            <div class="w-full sm:w-56">
                                <label class="block text-[10px] font-medium text-slate-500 sm:hidden">Catatan / Spesifikasi Target</label>
                                <input type="text"
                                       :name="'equipment_types[' + index + '][notes]'"
                                       x-model="eq.notes"
                                       placeholder="Catatan (cth: PTZ 4K, Edge Switch 24p)"
                                       class="w-full rounded border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-blue-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                            </div>

                            {{-- Remove Button --}}
                            <button type="button" @click="removeType(index)" title="Hapus Tipe" class="shrink-0 self-end sm:self-center rounded p-1 text-slate-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-950/40">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </div>
                    </template>
                </div>
            </div>

            {{-- PM Location Array (Editable Dynamic List) --}}
            <div class="sm:col-span-2 rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40"
                 x-data="{
                     locations: {{ \Illuminate\Support\Js::from(old('locations', [])) }},
                     catalog: {{ \Illuminate\Support\Js::from($locations->map(fn($l) => ['id' => $l->id, 'name' => $l->name, 'code' => $l->code ?? ''])) }},
                     addLocation(locId = '', name = '', zone = '', notes = '') {
                         this.locations.push({
                             location_id: locId,
                             name: name,
                             zone: zone,
                             notes: notes,
                             is_custom: !locId
                         });
                     },
                     removeLocation(index) {
                         this.locations.splice(index, 1);
                     },
                     onSelectChange(index, event) {
                         const val = event.target.value;
                         if (val === 'CUSTOM') {
                             this.locations[index].location_id = '';
                             this.locations[index].name = '';
                             this.locations[index].zone = '';
                             this.locations[index].is_custom = true;
                         } else if (val) {
                             const found = this.catalog.find(c => c.id == val);
                             if (found) {
                                 this.locations[index].location_id = found.id;
                                 this.locations[index].name = found.name;
                                 this.locations[index].zone = found.code || '';
                                 this.locations[index].is_custom = false;
                             }
                         }
                     }
                 }">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200/80 pb-3 dark:border-slate-700">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-orange-100 text-orange-600 dark:bg-orange-950/60 dark:text-orange-400">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </span>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">
                                PM Covered Locations Array <span class="text-[11px] font-normal normal-case text-slate-500">(Daftar Lokasi / Area yang Dicakup)</span>
                            </h3>
                        </div>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                            Tambahkan satu atau beberapa lokasi / checkpoint yang masuk dalam cakupan inspeksi rutin jadwal PM ini.
                        </p>
                    </div>

                    <button type="button" @click="addLocation()" class="inline-flex items-center gap-1.5 rounded bg-primary px-3 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-primary-dark">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Tambah Lokasi</span>
                    </button>
                </div>

                {{-- Empty state when no locations added --}}
                <div x-show="locations.length === 0" class="py-4 text-center">
                    <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada rincian lokasi dalam array (Program berlaku untuk semua lokasi secara umum atau mengikuti Base Location).</p>
                    <button type="button" @click="addLocation()" class="mt-1.5 text-xs font-semibold text-primary hover:underline">
                        + Tambah Lokasi Spesifik Sekarang
                    </button>
                </div>

                {{-- Dynamic Array Rows --}}
                <div class="mt-3 space-y-2.5" x-show="locations.length > 0">
                    <template x-for="(loc, index) in locations" :key="index">
                        <div class="flex flex-col gap-2 rounded-lg border border-slate-200 bg-white p-3 shadow-2xs sm:flex-row sm:items-center dark:border-slate-700 dark:bg-slate-900">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-400" x-text="index + 1"></span>

                            {{-- Location Picker / Quick Selection --}}
                            <div class="w-full sm:w-44">
                                <label class="block text-[10px] font-medium text-slate-500 sm:hidden">Pilih Master</label>
                                <select @change="onSelectChange(index, $event)" class="w-full rounded border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                    <option value="">-- Master / Manual --</option>
                                    <option value="CUSTOM" :selected="loc.is_custom">✏️ Manual Input</option>
                                    <optgroup label="Master Lokasi">
                                        <template x-for="masterLoc in catalog" :key="masterLoc.id">
                                            <option :value="masterLoc.id" :selected="loc.location_id == masterLoc.id" x-text="masterLoc.name"></option>
                                        </template>
                                    </optgroup>
                                </select>
                                <input type="hidden" :name="'locations[' + index + '][location_id]'" :value="loc.location_id">
                            </div>

                            {{-- Location Name (Editable Text) --}}
                            <div class="flex-1 min-w-[140px]">
                                <label class="block text-[10px] font-medium text-slate-500 sm:hidden">Nama Lokasi / Area <span class="text-red-500">*</span></label>
                                <input type="text"
                                       :name="'locations[' + index + '][name]'"
                                       x-model="loc.name"
                                       placeholder="Nama Lokasi / Area (cth: WTP Intake, Clarifier 1)"
                                       required
                                       class="w-full rounded border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-primary dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                            </div>

                            {{-- Zone / Sub-location (Editable Text) --}}
                            <div class="w-full sm:w-40">
                                <label class="block text-[10px] font-medium text-slate-500 sm:hidden">Zona / Sub-lokasi</label>
                                <input type="text"
                                       :name="'locations[' + index + '][zone]'"
                                       x-model="loc.zone"
                                       placeholder="Zona / Lantai / Ruang"
                                       class="w-full rounded border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-primary dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                            </div>

                            {{-- Notes / Target Details --}}
                            <div class="w-full sm:w-44">
                                <label class="block text-[10px] font-medium text-slate-500 sm:hidden">Target / Catatan</label>
                                <input type="text"
                                       :name="'locations[' + index + '][notes]'"
                                       x-model="loc.notes"
                                       placeholder="Target Titik (cth: 4 Cam Dome)"
                                       class="w-full rounded border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-primary dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                            </div>

                            {{-- Remove Button --}}
                            <button type="button" @click="removeLocation(index)" title="Hapus Lokasi" class="shrink-0 self-end sm:self-center rounded p-1 text-slate-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-950/40">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </div>
                    </template>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Primary / Base Location (Optional)</label>
                <select name="location_id" class="mt-1 w-full rounded border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 dark:bg-slate-800 dark:border-slate-700 dark:text-white">
                    <option value="">All Locations / General</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('location_id') == $loc->id)>{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Start Date <span class="text-red-500">*</span></label>
                <input type="date" name="start_date" value="{{ old('start_date', date('Y-m-d')) }}" required class="mt-1 w-full rounded border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 dark:bg-slate-800 dark:border-slate-700 dark:text-white">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Due Days After Period</label>
                <input type="number" name="due_days_after_period" value="{{ old('due_days_after_period', 7) }}" min="1" max="30" class="mt-1 w-full rounded border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 dark:bg-slate-800 dark:border-slate-700 dark:text-white">
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Program Description</label>
                <textarea name="description" rows="2" placeholder="Objectives, scope, and precautions..." class="mt-1 w-full rounded border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 dark:bg-slate-800 dark:border-slate-700 dark:text-white">{{ old('description') }}</textarea>
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Work Instructions</label>
                <textarea name="work_instructions" rows="3" placeholder="Step-by-step SOP instructions for technicians during inspection..." class="mt-1 w-full rounded border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 dark:bg-slate-800 dark:border-slate-700 dark:text-white">{{ old('work_instructions') }}</textarea>
            </div>
        </div>

        <div class="mt-6 flex justify-end gap-3 border-t border-slate-100 pt-4 dark:border-slate-800">
            <a href="{{ route('pm-schedules.index') }}" class="rounded border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">Cancel</a>
            <button type="submit" class="rounded bg-primary px-4 py-2 text-xs font-semibold text-white hover:bg-primary-dark">Save PM Schedule</button>
        </div>
    </form>
</x-layouts.app>
