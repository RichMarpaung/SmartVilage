@php
    $todayIso = \App\Support\LocalTime::now()->toDateString();
@endphp

<div
    class="space-y-6"
    x-data="{
        activeTab: @js($section),
        stuntingLoaded: @js($stuntingLoaded),
        stuntingMapLoaded: @js($stuntingMapLoaded),
        diseases: @js($diseasesJson),
        visits: @js($visitsJson),
        measurements: @js($measurementsJson),
        programs: @js($programsJson),
        healthFacilities: @js($healthFacilitiesJson),
        facilities: @js($facilitiesJson),
        stuntingData: @js($stuntingMonitoring),
        stuntingTab: 'children',
        stuntingOnly: true,
        stuntingSearch: '',
        stuntingDetailChild: null,
        childMeasureTarget: null,
        childMeasureForm: { recorded_at: @js($todayIso), weight_kg: '', height_cm: '', method: 'HEIGHT', notes: '' },
        serviceOutcomeReg: null,
        serviceOutcomeForm: { weight_kg: '', height_cm: '', method: 'HEIGHT', flag_stunting: false, has_disease: false, disease_name: '', disease_category: 'INFECTIOUS', disease_severity: 'MODERATE', disease_symptoms: '', service_notes: '' },
        contagiousPresets: [
            'ISPA (Infeksi Saluran Pernapasan Akut)',
            'Demam Berdarah Dengue (DBD)',
            'Diare / Gastroenteritis',
            'Tuberkulosis (TBC)',
            'Malaria',
            'Demam Tifoid (Tipes)',
            'Penyakit Kulit / Scabies'
        ],
        perPage: 10,

        // Filters (100% client-side JS - 0ms)
        dSearch: '', dCat: '', dStatus: '', dAlert: '', dHamlet: '', dPage: 1,
        vSearch: '', vUnit: '', vReferral: '', vFunding: '', vHamlet: '', vPage: 1,
        mSearch: '', mHamlet: '', mPage: 1,
        pSearch: '', pCat: '', pStatus: '', pPage: 1,

        // Detail & Delete Modals (100% client-side JS - 0ms)
        detailModal: null,
        deleteModal: null,
        rosterProgramUid: null,
        rosterResidentId: '',
        rosterNotes: '',
        submitting: false,

        // Form Modals (100% client-side JS, only submit hits server)
        activeForm: null, // 'disease' | 'visit' | 'measurement' | 'program' | null
        editingUid: null,
        residentQuery: '',
        residentResults: [],
        residentDropdownOpen: false,
        residentLoading: false,
        residentTimer: null,
        selectedResidentInfo: null,

        facilityQuery: '',
        facilityDropdownOpen: false,

        diseaseForm: {},
        visitForm: {},
        measurementForm: {},
        programForm: {},

        syncDataset(payload) {
            this.diseases = payload.diseases;
            this.visits = payload.visits;
            this.measurements = payload.measurements;
            this.programs = payload.programs || [];
            this.healthFacilities = payload.healthFacilities || [];
            this.facilities = payload.facilities;
            if (payload.stuntingData) this.stuntingData = payload.stuntingData;
            this.submitting = false;
            this.activeForm = null;
            this.deleteModal = null;
            this.editingUid = null;
            this.serviceOutcomeReg = null;
            this.childMeasureTarget = null;
        },
        get filteredStuntingChildren() {
            const list = this.stuntingData?.children || [];
            const q = this.stuntingSearch.trim().toLowerCase();
            return list.filter(c => {
                if (this.stuntingOnly && !c.is_stunted) return false;
                if (q && !(c.name + ' ' + c.posyandu_name + ' ' + c.hfa_label).toLowerCase().includes(q)) return false;
                return true;
            });
        },
        openServiceOutcome(reg) {
            this.serviceOutcomeReg = reg;
            this.serviceOutcomeForm = {
                weight_kg: '',
                height_cm: '',
                method: (reg.resident_age_months !== null && reg.resident_age_months < 24) ? 'LENGTH' : 'HEIGHT',
                flag_stunting: false,
                has_disease: false,
                disease_name: '',
                disease_category: 'INFECTIOUS',
                disease_severity: 'MODERATE',
                disease_symptoms: '',
                service_notes: reg.citizen_notes || ''
            };
        },
        async submitServiceOutcome() {
            if (!this.serviceOutcomeReg) return;
            this.submitting = true;
            try {
                await this.$wire.recordProgramServiceOutcome(this.serviceOutcomeReg.uid, this.serviceOutcomeForm);
            } finally {
                this.submitting = false;
            }
        },
        openChildMeasure(child) {
            this.childMeasureTarget = child;
            this.childMeasureForm = {
                recorded_at: @js($todayIso),
                weight_kg: child.weight_kg || '',
                height_cm: child.height_cm || '',
                method: (child.age_months !== null && child.age_months < 24) ? 'LENGTH' : 'HEIGHT',
                notes: ''
            };
        },
        async submitChildMeasure() {
            if (!this.childMeasureTarget) return;
            this.submitting = true;
            try {
                await this.$wire.recordChildMeasurement(this.childMeasureTarget.uid, this.childMeasureForm);
            } finally {
                this.submitting = false;
            }
        },
        async validateChildRecord(recordUid, decision) {
            this.submitting = true;
            try {
                await this.$wire.validateStuntingRecord(recordUid, decision);
            } finally {
                this.submitting = false;
            }
        },
        async decideIntervention(uid, decision) {
            this.submitting = true;
            try {
                await this.$wire.decideStuntingIntervention(uid, decision);
            } finally {
                this.submitting = false;
            }
        },

        switchTab(tab) {
            const routes = {
                health_overview: @js(\App\Support\PortalPages::url('health_overview')),
                health_programs: @js(\App\Support\PortalPages::url('health_programs')),
                health_diseases: @js(\App\Support\PortalPages::url('health_diseases')),
                health_puskesmas: @js(\App\Support\PortalPages::url('health_puskesmas')),
                health_measurements: @js(\App\Support\PortalPages::url('health_measurements')),
                health_stunting: @js(\App\Support\PortalPages::url('health_stunting')),
            };
            if (routes[tab] && window.Livewire && typeof window.Livewire.navigate === 'function') {
                window.Livewire.navigate(routes[tab]);
                return;
            }
            this.activeTab = tab;
            if (tab === 'health_stunting' && !this.stuntingLoaded) {
                this.stuntingLoaded = true;
                this.$wire.loadStunting();
            }
        },

        // --- Disease Filtering & Pagination ---
        get filteredDiseases() {
            const q = this.dSearch.trim().toLowerCase();
            return this.diseases.filter(r => {
                if (this.dCat && r.disease_category !== this.dCat) return false;
                if (this.dStatus && r.status !== this.dStatus) return false;
                if (this.dAlert === 'contagious' && !r.is_contagious) return false;
                if (this.dAlert === 'outbreak' && !r.is_outbreak_alert) return false;
                if (this.dHamlet && r.hamlet_id !== this.dHamlet) return false;
                if (q && !r.search_blob.includes(q)) return false;
                return true;
            });
        },
        get dLastPage() { return Math.max(1, Math.ceil(this.filteredDiseases.length / this.perPage)); },
        get pagedDiseases() {
            const p = Math.min(this.dPage, this.dLastPage);
            const start = (p - 1) * this.perPage;
            return this.filteredDiseases.slice(start, start + this.perPage);
        },

        // --- Visit Filtering & Pagination ---
        get filteredVisits() {
            const q = this.vSearch.trim().toLowerCase();
            return this.visits.filter(r => {
                if (this.vUnit && r.service_unit !== this.vUnit) return false;
                if (this.vReferral && r.referral_status !== this.vReferral) return false;
                if (this.vFunding && r.funding_type !== this.vFunding) return false;
                if (this.vHamlet && r.hamlet_id !== this.vHamlet) return false;
                if (q && !r.search_blob.includes(q)) return false;
                return true;
            });
        },
        get vLastPage() { return Math.max(1, Math.ceil(this.filteredVisits.length / this.perPage)); },
        get pagedVisits() {
            const p = Math.min(this.vPage, this.vLastPage);
            const start = (p - 1) * this.perPage;
            return this.filteredVisits.slice(start, start + this.perPage);
        },

        // --- Measurement Filtering & Pagination ---
        get filteredMeasurements() {
            const q = this.mSearch.trim().toLowerCase();
            return this.measurements.filter(r => {
                if (this.mHamlet && r.hamlet_id !== this.mHamlet) return false;
                if (q && !r.search_blob.includes(q)) return false;
                return true;
            });
        },
        get mLastPage() { return Math.max(1, Math.ceil(this.filteredMeasurements.length / this.perPage)); },
        get pagedMeasurements() {
            const p = Math.min(this.mPage, this.mLastPage);
            const start = (p - 1) * this.perPage;
            return this.filteredMeasurements.slice(start, start + this.perPage);
        },

        // --- Health Programs / Immunization Filtering & Pagination ---
        get filteredPrograms() {
            const q = this.pSearch.trim().toLowerCase();
            return this.programs.filter(r => {
                if (this.pCat && r.category !== this.pCat) return false;
                if (this.pStatus && r.status !== this.pStatus) return false;
                if (q && !r.search_blob.includes(q)) return false;
                return true;
            });
        },
        get pLastPage() { return Math.max(1, Math.ceil(this.filteredPrograms.length / this.perPage)); },
        get pagedPrograms() {
            const p = Math.min(this.pPage, this.pLastPage);
            const start = (p - 1) * this.perPage;
            return this.filteredPrograms.slice(start, start + this.perPage);
        },
        get activeRosterProgram() {
            if (!this.rosterProgramUid) return null;
            return this.programs.find(p => p.uid === this.rosterProgramUid) || null;
        },

        // --- Client-side Facility Search ---
        get filteredFacilities() {
            const q = this.facilityQuery.trim().toLowerCase();
            if (!q) return this.facilities.slice(0, 12);
            return this.facilities.filter(f => (f.name + ' ' + f.code).toLowerCase().includes(q)).slice(0, 12);
        },

        // --- Async Renderless Resident Search ---
        onResidentInput() {
            this.residentDropdownOpen = true;
            if (this.activeForm === 'disease') this.diseaseForm.resident_id = '';
            if (this.activeForm === 'visit') this.visitForm.resident_id = '';
            if (this.activeForm === 'measurement') this.measurementForm.resident_id = '';
            this.selectedResidentInfo = null;

            clearTimeout(this.residentTimer);
            this.residentTimer = setTimeout(async () => {
                this.residentLoading = true;
                try {
                    this.residentResults = await this.$wire.searchResidentsAsync(this.residentQuery);
                } finally {
                    this.residentLoading = false;
                }
            }, 220);
        },
        async openResidentDropdown() {
            this.residentDropdownOpen = true;
            if (this.residentResults.length === 0) {
                this.residentLoading = true;
                try {
                    this.residentResults = await this.$wire.searchResidentsAsync(this.residentQuery);
                } finally {
                    this.residentLoading = false;
                }
            }
        },
        pickResident(item) {
            this.residentQuery = item.label;
            this.selectedResidentInfo = item;
            this.residentDropdownOpen = false;
            if (this.activeForm === 'disease') {
                this.diseaseForm.resident_id = String(item.id);
                if (item.healthcare_facility && !this.diseaseForm.institution_id && !this.diseaseForm.facility_name) {
                    this.diseaseForm.facility_name = item.healthcare_facility;
                }
            } else if (this.activeForm === 'visit') {
                this.visitForm.resident_id = String(item.id);
                if (item.bpjs_status === 'PBI') this.visitForm.funding_type = 'BPJS_PBI';
                else if (item.bpjs_status === 'NON_PBI') this.visitForm.funding_type = 'BPJS_NON_PBI';
                if (item.healthcare_facility && !this.visitForm.institution_id && !this.visitForm.facility_name) {
                    this.visitForm.facility_name = item.healthcare_facility;
                }
            } else if (this.activeForm === 'measurement') {
                this.measurementForm.resident_id = String(item.id);
            } else if (this.rosterProgramUid) {
                this.rosterResidentId = String(item.id);
            }
        },
        pickFacility(inst) {
            this.facilityQuery = inst.name;
            this.facilityDropdownOpen = false;
            if (this.activeForm === 'disease') {
                this.diseaseForm.institution_id = String(inst.id);
                this.diseaseForm.facility_manual = false;
                this.diseaseForm.facility_name = '';
            } else if (this.activeForm === 'visit') {
                this.visitForm.institution_id = String(inst.id);
                this.visitForm.facility_manual = false;
                this.visitForm.facility_name = '';
            }
        },

        // --- Open Form Modals (0ms) ---
        openNewDisease() {
            this.editingUid = null;
            this.residentQuery = '';
            this.selectedResidentInfo = null;
            this.facilityQuery = '';
            this.diseaseForm = {
                resident_id: '', institution_id: '', facility_manual: false, facility_name: '',
                disease_category: 'INFECTIOUS', disease_preset: '', disease_name: '', icd_code: '',
                severity: 'MODERATE', status: 'ACTIVE', diagnosed_at: @js($todayIso), recovered_at: '',
                is_contagious: false, is_outbreak_alert: false, symptoms: '', treatment_notes: '', sync_to_resident: true
            };
            this.activeForm = 'disease';
        },
        openEditDisease(rec) {
            this.editingUid = rec.uid;
            this.residentQuery = rec.resident_label;
            this.selectedResidentInfo = { nik: rec.resident_nik_masked, hamlet: rec.hamlet_name, bpjs_status: '' };
            this.facilityQuery = rec.facility_source === 'REFERENCE' ? rec.resolved_facility : '';
            this.diseaseForm = {
                resident_id: String(rec.resident_id),
                institution_id: rec.institution_id || '',
                facility_manual: rec.facility_source === 'MANUAL',
                facility_name: rec.facility_name || '',
                disease_category: rec.disease_category,
                disease_preset: rec.disease_name,
                disease_name: rec.disease_name,
                icd_code: rec.icd_code || '',
                severity: rec.severity,
                status: rec.status,
                diagnosed_at: rec.diagnosed_at || @js($todayIso),
                recovered_at: rec.recovered_at || '',
                is_contagious: !!rec.is_contagious,
                is_outbreak_alert: !!rec.is_outbreak_alert,
                symptoms: rec.symptoms || '',
                treatment_notes: rec.treatment_notes || '',
                sync_to_resident: !!rec.sync_to_resident
            };
            this.activeForm = 'disease';
        },
        onDiseasePresetChange() {
            const p = this.diseaseForm.disease_preset;
            if (p && p !== 'Lainnya (Isi Manual)') {
                this.diseaseForm.disease_name = p;
                if (this.contagiousPresets.includes(p)) {
                    this.diseaseForm.is_contagious = true;
                    if (this.diseaseForm.disease_category === 'CHRONIC') this.diseaseForm.disease_category = 'INFECTIOUS';
                }
            } else if (p === 'Lainnya (Isi Manual)') {
                this.diseaseForm.disease_name = '';
            }
        },
        onDiseaseStatusChange() {
            if (this.diseaseForm.status === 'RECOVERED' && !this.diseaseForm.recovered_at) {
                this.diseaseForm.recovered_at = @js($todayIso);
            }
        },
        openNewVisit() {
            this.editingUid = null;
            this.residentQuery = '';
            this.selectedResidentInfo = null;
            this.facilityQuery = '';
            this.visitForm = {
                resident_id: '', institution_id: '', facility_manual: false, facility_name: '',
                visit_date: @js($todayIso), service_unit: 'POLI_UMUM', funding_type: 'BPJS_PBI',
                complaint: '', diagnosis: '', treatment: '', blood_pressure: '', body_temperature_c: '',
                referral_status: 'NONE', referral_target: '', referral_notes: '', follow_up_date: '',
                officer_name: '', sync_to_resident: true
            };
            this.activeForm = 'visit';
        },
        openEditVisit(vis) {
            this.editingUid = vis.uid;
            this.residentQuery = vis.resident_label;
            this.selectedResidentInfo = { nik: vis.resident_nik_masked, hamlet: vis.hamlet_name, bpjs_status: vis.funding_type_label };
            this.facilityQuery = vis.facility_source === 'REFERENCE' ? vis.resolved_facility : '';
            this.visitForm = {
                resident_id: String(vis.resident_id),
                institution_id: vis.institution_id || '',
                facility_manual: vis.facility_source === 'MANUAL',
                facility_name: vis.facility_name || '',
                visit_date: vis.visit_date || @js($todayIso),
                service_unit: vis.service_unit,
                funding_type: vis.funding_type,
                complaint: vis.complaint || '',
                diagnosis: vis.diagnosis || '',
                treatment: vis.treatment || '',
                blood_pressure: vis.blood_pressure || '',
                body_temperature_c: vis.body_temperature_c || '',
                referral_status: vis.referral_status,
                referral_target: vis.referral_target || '',
                referral_notes: vis.referral_notes || '',
                follow_up_date: vis.follow_up_date || '',
                officer_name: vis.officer_name || '',
                sync_to_resident: true
            };
            this.activeForm = 'visit';
        },
        openNewMeasurement() {
            this.editingUid = null;
            this.residentQuery = '';
            this.selectedResidentInfo = null;
            this.measurementForm = {
                resident_id: '', measured_at: @js($todayIso), height_cm: '', weight_kg: '', notes: ''
            };
            this.activeForm = 'measurement';
        },
        async submitDisease() {
            this.submitting = true;
            try { await this.$wire.saveDisease(this.diseaseForm, this.editingUid); }
            finally { this.submitting = false; }
        },
        async submitVisit() {
            this.submitting = true;
            try { await this.$wire.saveVisit(this.visitForm, this.editingUid); }
            finally { this.submitting = false; }
        },
        async submitMeasurement() {
            this.submitting = true;
            try { await this.$wire.saveMeasurement(this.measurementForm); }
            finally { this.submitting = false; }
        },
        openNewProgram() {
            this.editingUid = null;
            const defaultVillage = @js(count($villageOptions) === 1 ? (string) array_key_first($villageOptions) : '');
            this.programForm = {
                title: '',
                category: 'IMMUNIZATION',
                target_group: 'TODDLER',
                village_id: defaultVillage,
                hamlet_id: '',
                health_facility_id: '',
                vaccine_or_service: '',
                location_name: '',
                location_address: '',
                event_date: @js($todayIso),
                start_time: '08:00',
                end_time: '12:00',
                quota: 60,
                requirements: 'Membawa Buku KIA / KTP / Fotokopi KK.',
                description: '',
                officer_in_charge: '',
                contact_phone: '',
                status: 'OPEN',
                notify_citizens: true
            };
            this.activeForm = 'program';
        },
        openEditProgram(p) {
            this.editingUid = p.uid;
            this.programForm = {
                title: p.title || '',
                category: p.category || 'IMMUNIZATION',
                target_group: p.target_group || 'ALL',
                village_id: p.village_id || '',
                hamlet_id: p.hamlet_id || '',
                health_facility_id: p.health_facility_id || '',
                vaccine_or_service: p.vaccine_or_service || '',
                location_name: p.location_name || '',
                location_address: p.location_address || '',
                event_date: p.event_date || @js($todayIso),
                start_time: p.start_time || '08:00',
                end_time: p.end_time || '12:00',
                quota: p.quota ?? '',
                requirements: p.requirements || '',
                description: p.description || '',
                officer_in_charge: p.officer_in_charge || '',
                contact_phone: p.contact_phone || '',
                status: p.status || 'OPEN',
                notify_citizens: false
            };
            this.activeForm = 'program';
        },
        onPickProgramFacility(id) {
            this.programForm.health_facility_id = id;
            const f = this.healthFacilities.find(item => item.id === String(id));
            if (f) {
                this.programForm.location_name = f.name;
                if (f.address) this.programForm.location_address = f.address;
                if (f.phone && !this.programForm.contact_phone) this.programForm.contact_phone = f.phone;
                if (f.village_id && !this.programForm.village_id) this.programForm.village_id = f.village_id;
            }
        },
        openRoster(p) {
            this.rosterProgramUid = p.uid;
            this.rosterResidentId = '';
            this.rosterNotes = '';
            this.residentQuery = '';
            this.selectedResidentInfo = null;
        },
        async submitProgram() {
            this.submitting = true;
            try { await this.$wire.saveProgram(this.programForm, this.editingUid); }
            finally { this.submitting = false; }
        },
        async notifyProgram(uid) {
            this.submitting = true;
            try { await this.$wire.publishAndNotifyProgram(uid); }
            finally { this.submitting = false; }
        },
        async updateRegStatus(regUid, status) {
            this.submitting = true;
            try { await this.$wire.updateRegistrationStatus(regUid, status); }
            finally { this.submitting = false; }
        },
        async submitRosterAddResident() {
            if (!this.rosterProgramUid || !this.rosterResidentId) return;
            this.submitting = true;
            try {
                await this.$wire.registerResidentToProgram(this.rosterProgramUid, Number(this.rosterResidentId), this.rosterNotes);
                this.rosterResidentId = '';
                this.rosterNotes = '';
                this.residentQuery = '';
                this.selectedResidentInfo = null;
            } finally { this.submitting = false; }
        },
        programStatusBadge(status) {
            if (status === 'OPEN') return 'bg-emerald-50 text-emerald-700 ring-emerald-200';
            if (status === 'ONGOING') return 'bg-sky-50 text-sky-700 ring-sky-200';
            if (status === 'COMPLETED') return 'bg-stone-100 text-stone-700 ring-stone-200';
            if (status === 'CANCELLED') return 'bg-rose-50 text-rose-700 ring-rose-200';
            return 'bg-amber-50 text-amber-800 ring-amber-200';
        },
        regStatusBadge(status) {
            if (status === 'SERVED') return 'bg-emerald-50 text-emerald-700 ring-emerald-200';
            if (status === 'ATTENDED') return 'bg-sky-50 text-sky-700 ring-sky-200';
            if (status === 'CANCELLED' || status === 'NO_SHOW') return 'bg-rose-50 text-rose-700 ring-rose-200';
            return 'bg-amber-50 text-amber-800 ring-amber-200';
        },
        async executeDelete() {
            if (!this.deleteModal) return;
            this.submitting = true;
            try { await this.$wire.deleteRecord(this.deleteModal.type, this.deleteModal.uid); }
            finally { this.submitting = false; }
        },
        diseaseBadgeClass(status) {
            if (status === 'RECOVERED') return 'bg-emerald-50 text-emerald-700 ring-emerald-100';
            if (status === 'REFERRED') return 'bg-sky-50 text-sky-700 ring-sky-100';
            if (status === 'UNDER_TREATMENT') return 'bg-amber-50 text-amber-800 ring-amber-100';
            if (status === 'DECEASED') return 'bg-stone-200 text-stone-700 ring-stone-300';
            return 'bg-rose-50 text-rose-700 ring-rose-100';
        }
    }"
    x-on:health-modal-closed.window="activeForm = null; deleteModal = null; editingUid = null; submitting = false"
>
    {{-- Sinkronisasi ulang dataset JS setelah simpan / hapus (hanya setelah mutasi agar payload awal tidak dobel) --}}
    @if ($flash > 0)
        <span
            class="hidden"
            wire:key="health-data-sync-{{ $flash }}"
            x-init="syncDataset({ diseases: @js($diseasesJson), visits: @js($visitsJson), measurements: @js($measurementsJson), programs: @js($programsJson), healthFacilities: @js($healthFacilitiesJson), facilities: @js($facilitiesJson), stuntingData: @js($stuntingMonitoring) })"
        ></span>
    @endif

    <x-toast :notice="$notice" :error="$error" :flash="$flash" />

    {{-- TAB 1: RINGKASAN KESEHATAN --}}
    @if ($canViewHealth && $section === 'health_overview' && $overview)
        <div x-show="activeTab === 'health_overview'" class="space-y-6">
            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <article class="rounded-[1.5rem] border border-white/80 bg-white/95 p-5 shadow-md shadow-emerald-950/5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Kasus Penyakit Aktif</span>
                        <span class="grid h-10 w-10 place-items-center rounded-2xl bg-rose-50 text-rose-600"><x-icon name="alert" class="h-5 w-5" /></span>
                    </div>
                    <p class="mt-3 text-3xl font-extrabold tabular-nums text-stone-900">{{ number_format($overview['active_diseases'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-stone-500">
                        <strong class="text-rose-600">{{ $overview['contagious_active'] }}</strong> menular / KLB · {{ $overview['recovered_diseases'] }} sembuh
                    </p>
                </article>

                <article class="rounded-[1.5rem] border border-white/80 bg-white/95 p-5 shadow-md shadow-emerald-950/5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Kunjungan Puskesmas</span>
                        <span class="grid h-10 w-10 place-items-center rounded-2xl bg-sky-50 text-sky-600"><x-icon name="building" class="h-5 w-5" /></span>
                    </div>
                    <p class="mt-3 text-3xl font-extrabold tabular-nums text-stone-900">{{ number_format($overview['visits_this_month'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-stone-500">
                        Kunjungan bulan ini · <strong class="text-sky-700">{{ $overview['referred_count'] }}</strong> rujukan tercatat
                    </p>
                </article>

                <article class="rounded-[1.5rem] border border-white/80 bg-white/95 p-5 shadow-md shadow-emerald-950/5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Cakupan BPJS / JKN</span>
                        <span class="grid h-10 w-10 place-items-center rounded-2xl bg-emerald-50 text-emerald-600"><x-icon name="shield" class="h-5 w-5" /></span>
                    </div>
                    <p class="mt-3 text-3xl font-extrabold tabular-nums text-stone-900">{{ $overview['bpjs_percent'] }}%</p>
                    <p class="mt-1 text-xs text-stone-500">
                        {{ number_format($overview['bpjs_active'], 0, ',', '.') }} dari {{ number_format($overview['total_residents'], 0, ',', '.') }} penduduk hidup
                    </p>
                </article>

                <article class="rounded-[1.5rem] border border-white/80 bg-white/95 p-5 shadow-md shadow-emerald-950/5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Stunting &amp; Posyandu</span>
                        <span class="grid h-10 w-10 place-items-center rounded-2xl bg-amber-50 text-amber-600"><x-icon name="heart" class="h-5 w-5" /></span>
                    </div>
                    <p class="mt-3 text-3xl font-extrabold tabular-nums text-stone-900">{{ number_format($overview['stunting_active'], 0, ',', '.') }}</p>
                    <div class="mt-1 flex items-center justify-between gap-2 text-xs text-stone-500">
                        <span>Sasaran aktif · {{ number_format($overview['measurement_count'], 0, ',', '.') }} ukur BB/TB</span>
                        @if ($canViewStunting)
                            <button type="button" @click="switchTab('health_stunting')" class="shrink-0 cursor-pointer font-bold text-emerald-700 hover:underline">Buka &rarr;</button>
                        @endif
                    </div>
                </article>
            </section>

            <section class="grid gap-6 xl:grid-cols-2">
                <article class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5">
                    <div class="flex items-center justify-between gap-3 p-5 sm:px-6">
                        <div>
                            <h3 class="text-lg font-bold text-stone-900">Sebaran Penyakit Masyarakat</h3>
                            <p class="text-xs text-stone-500">Kasus penyakit yang paling sering tercatat di wilayah Anda.</p>
                        </div>
                        <button type="button" @click="switchTab('health_diseases')" class="cursor-pointer rounded-xl bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 hover:bg-emerald-100">Lihat Semua</button>
                    </div>
                    <div class="divide-y divide-stone-100 border-t border-stone-100">
                        @forelse ($overview['top_diseases'] as $row)
                            <div class="flex items-center justify-between gap-3 px-5 py-3.5 sm:px-6">
                                <div>
                                    <p class="text-sm font-bold text-stone-800">{{ $row['disease_name'] }}</p>
                                    <p class="text-xs text-stone-500">{{ $row['category_label'] }}</p>
                                </div>
                                <div class="text-right">
                                    <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700 ring-1 ring-rose-100">{{ $row['active_cases'] }} aktif</span>
                                    <p class="mt-0.5 text-[11px] text-stone-400">Total {{ $row['total_cases'] }} kasus</p>
                                </div>
                            </div>
                        @empty
                            <div class="px-6 py-10 text-center text-sm text-stone-500">Belum ada pencatatan penyakit masyarakat.</div>
                        @endforelse
                    </div>
                </article>

                <article class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5">
                    <div class="flex items-center justify-between gap-3 p-5 sm:px-6">
                        <div>
                            <h3 class="text-lg font-bold text-stone-900">Kunjungan Puskesmas Terbaru</h3>
                            <p class="text-xs text-stone-500">Pelayanan &amp; rujukan warga terbaru pada faskes desa/kecamatan.</p>
                        </div>
                        <button type="button" @click="switchTab('health_puskesmas')" class="cursor-pointer rounded-xl bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 hover:bg-emerald-100">Lihat Semua</button>
                    </div>
                    <div class="divide-y divide-stone-100 border-t border-stone-100">
                        @forelse ($overview['recent_visits'] as $visit)
                            <div class="flex items-center justify-between gap-3 px-5 py-3.5 sm:px-6">
                                <div>
                                    <p class="text-sm font-bold text-stone-800">{{ $visit['resident_name'] }}</p>
                                    <p class="text-xs text-stone-500">{{ $visit['resolved_facility'] }} · {{ $visit['service_unit_label'] }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs font-bold text-stone-700">{{ $visit['visit_date_fmt'] }}</p>
                                    <span class="inline-flex rounded-full bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-sky-700">{{ $visit['referral_status_label'] }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="px-6 py-10 text-center text-sm text-stone-500">Belum ada data kunjungan Puskesmas.</div>
                        @endforelse
                    </div>
                </article>
            </section>

            @if (! empty($overview['mapped_facilities']) || $overview['facilities']->isNotEmpty())
                <section class="rounded-[1.7rem] border border-white/80 bg-white/95 p-5 shadow-lg shadow-emerald-950/5 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="text-base font-bold text-stone-900">Fasilitas Kesehatan, Ambulans &amp; Kesiapan Sarana</h3>
                            <p class="mt-0.5 text-xs text-stone-500">Ringkasan kapasitas Puskesmas, Pustu, Poskesdes, dan Posyandu beserta jumlah ambulans, tempat tidur, tenaga kesehatan, dan layanan tersedia.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-xl bg-sky-50 px-3 py-1.5 text-xs font-bold text-sky-700 ring-1 ring-sky-100">{{ $overview['total_ambulances'] }} Ambulans</span>
                            <span class="rounded-xl bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 ring-1 ring-emerald-100">{{ $overview['total_beds'] }} Tempat Tidur</span>
                            <span class="rounded-xl bg-stone-100 px-3 py-1.5 text-xs font-bold text-stone-700">{{ $overview['total_health_staff'] }} Tenaga Kesehatan</span>
                            @if ($canManageHealth)
                                <a href="{{ \App\Support\PortalPages::url('map_health') }}" wire:navigate.hover class="inline-flex cursor-pointer items-center gap-1 rounded-xl border border-teal-200 bg-teal-50 px-3 py-1.5 text-xs font-bold text-teal-800 hover:bg-teal-100">
                                    Kelola Faskes &amp; Sarana &rarr;
                                </a>
                            @endif
                        </div>
                    </div>

                    @if (! empty($overview['mapped_facilities']))
                        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($overview['mapped_facilities'] as $fac)
                                <div class="rounded-2xl border border-stone-200/80 bg-stone-50/60 p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-1.5">
                                        <span class="rounded-full bg-teal-50 px-2.5 py-0.5 text-[11px] font-bold text-teal-700">{{ $fac['type_label'] }}</span>
                                        <div class="flex gap-1">
                                            @if ($fac['has_igd'])
                                                <span class="rounded-full bg-rose-600 px-2 py-0.5 text-[10px] font-bold text-white">IGD 24 Jam</span>
                                            @endif
                                            @if ($fac['bpjs_partner'])
                                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-200">BPJS</span>
                                            @endif
                                        </div>
                                    </div>
                                    <p class="mt-2 text-sm font-bold text-stone-900">{{ $fac['name'] }}</p>
                                    @if ($fac['address'])
                                        <p class="mt-0.5 text-xs text-stone-500">{{ $fac['address'] }}</p>
                                    @endif

                                    <div class="mt-3 flex flex-wrap gap-1.5 text-[11px] font-bold">
                                        @if ($fac['ambulance_count'] > 0)
                                            <span class="rounded-lg bg-sky-50 px-2 py-0.5 text-sky-700 ring-1 ring-sky-200">{{ $fac['ambulance_count'] }} Ambulans</span>
                                        @endif
                                        @if ($fac['bed_count'] > 0)
                                            <span class="rounded-lg bg-emerald-50 px-2 py-0.5 text-emerald-700 ring-1 ring-emerald-200">{{ $fac['bed_count'] }} Tempat Tidur</span>
                                        @endif
                                        @if ($fac['doctor_count'] > 0)
                                            <span class="rounded-lg bg-white px-2 py-0.5 text-stone-700 ring-1 ring-stone-200">{{ $fac['doctor_count'] }} Dokter</span>
                                        @endif
                                        @if ($fac['midwife_count'] > 0)
                                            <span class="rounded-lg bg-white px-2 py-0.5 text-stone-700 ring-1 ring-stone-200">{{ $fac['midwife_count'] }} Bidan</span>
                                        @endif
                                        @if ($fac['nurse_count'] > 0)
                                            <span class="rounded-lg bg-white px-2 py-0.5 text-stone-700 ring-1 ring-stone-200">{{ $fac['nurse_count'] }} Perawat</span>
                                        @endif
                                        @if ($fac['has_inpatient'])
                                            <span class="rounded-lg bg-indigo-50 px-2 py-0.5 text-indigo-700">Rawat Inap</span>
                                        @endif
                                        @if ($fac['has_maternity'])
                                            <span class="rounded-lg bg-pink-50 px-2 py-0.5 text-pink-700">Persalinan</span>
                                        @endif
                                        @if ($fac['has_lab'])
                                            <span class="rounded-lg bg-amber-50 px-2 py-0.5 text-amber-700">Lab</span>
                                        @endif
                                        @if ($fac['has_pharmacy'])
                                            <span class="rounded-lg bg-teal-50 px-2 py-0.5 text-teal-700">Apotek</span>
                                        @endif
                                    </div>

                                    @if (! empty($fac['service_labels']))
                                        <p class="mt-2 text-[11px] text-stone-500">
                                            <strong class="text-stone-700">Layanan:</strong> {{ implode(', ', $fac['service_labels']) }}
                                        </p>
                                    @endif

                                    @if ($fac['operating_hours'] || $fac['phone'])
                                        <p class="mt-1.5 text-[11px] text-stone-400">
                                            {{ $fac['operating_hours'] ?: '' }}{{ ($fac['operating_hours'] && $fac['phone']) ? ' · ' : '' }}{{ $fac['phone'] ? 'Telp: '.$fac['phone'] : '' }}
                                        </p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach ($overview['facilities'] as $inst)
                                <div class="rounded-2xl border border-stone-100 bg-stone-50/70 p-3.5">
                                    <p class="text-sm font-bold text-stone-800">{{ $inst->name }}</p>
                                    <p class="mt-1 text-xs text-stone-500">{{ $inst->code ?: 'Faskes' }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endif
        </div>
    @endif

    {{-- TAB: KEGIATAN & LAYANAN (POSYANDU / IMUNISASI / PEMERIKSAAN + KUNJUNGAN PUSKESMAS) --}}
    @if ($canViewHealth && in_array($section, ['health_programs', 'health_puskesmas'], true))
        <div x-show="activeTab === 'health_programs'" @if ($section !== 'health_programs') x-cloak @endif>
            <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5">
                <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6 pb-3">
                    <div>
                        <div class="inline-flex flex-wrap gap-1 rounded-2xl bg-stone-100/90 p-1">
                            <button type="button" @click="activeTab = 'health_programs'" class="cursor-pointer rounded-xl bg-white px-3.5 py-1.5 text-xs font-bold text-emerald-700 shadow-xs">
                                Jadwal Kegiatan &amp; Posyandu (<span x-text="programs.length"></span>)
                            </button>
                            <button type="button" @click="activeTab = 'health_puskesmas'" class="cursor-pointer rounded-xl px-3.5 py-1.5 text-xs font-bold text-stone-600 hover:text-stone-900">
                                Kunjungan &amp; Rujukan Puskesmas (<span x-text="visits.length"></span>)
                            </button>
                        </div>
                        <h3 class="mt-3 text-xl font-bold text-stone-900 sm:text-2xl">Jadwal Imunisasi, Posyandu &amp; Kegiatan Kesehatan</h3>
                        <p class="mt-1 max-w-3xl text-sm text-stone-500">
                            Satu pintu layanan kesehatan warga. Saat melayani peserta antrean, hasil ukur balita yang terindikasi stunting otomatis masuk ke <strong>Pemantauan Stunting</strong>, dan temuan penyakit otomatis masuk ke <strong>Penyakit Masyarakat</strong>.
                        </p>
                    </div>
                    @if ($canManageHealth)
                        <button type="button" @click="openNewProgram()" class="inline-flex cursor-pointer items-center gap-1.5 rounded-2xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700">
                            <x-icon name="spark" class="h-4 w-4" /> Buat Jadwal Kegiatan
                        </button>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-stone-100 bg-stone-50/60 px-5 py-2.5 text-xs text-stone-500 sm:px-6">
                    <p><strong class="text-stone-800" x-text="filteredPrograms.length"></strong> jadwal kegiatan ditemukan · <strong class="text-emerald-700" x-text="programs.filter(p => p.status === 'OPEN' || p.status === 'ONGOING').length"></strong> sedang dibuka untuk warga</p>
                    <button type="button" x-show="pSearch || pCat || pStatus" @click="pSearch=''; pCat=''; pStatus=''; pPage=1" class="cursor-pointer font-bold text-rose-600 hover:underline">Reset Filter</button>
                </div>

                <div class="grid gap-3 border-t border-stone-100 bg-white px-5 py-3.5 sm:grid-cols-3 sm:px-6">
                    <input type="text" x-model="pSearch" @input="pPage = 1" placeholder="Cari judul kegiatan, jenis vaksin, lokasi, atau petugas..." class="w-full rounded-xl border border-stone-200 bg-stone-50/50 px-3 py-2 text-xs text-stone-800 focus:border-emerald-500 focus:bg-white focus:outline-none">
                    <select x-model="pCat" @change="pPage = 1" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs text-stone-700 focus:border-emerald-500 focus:outline-none">
                        <option value="">Semua jenis kegiatan</option>
                        @foreach ($programCategories as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                    <select x-model="pStatus" @change="pPage = 1" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs text-stone-700 focus:border-emerald-500 focus:outline-none">
                        <option value="">Semua status</option>
                        @foreach ($programStatuses as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                </div>

                <div class="overflow-x-auto border-t border-stone-100">
                    <table class="min-w-full text-left text-sm">
                        <thead>
                            <tr class="bg-stone-50/70">
                                <th class="w-12 px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-400">#</th>
                                <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Kegiatan &amp; Sasaran</th>
                                <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Jadwal &amp; Lokasi</th>
                                <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Pendaftar Warga</th>
                                <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Status &amp; Notifikasi</th>
                                <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(p, idx) in pagedPrograms" :key="p.uid">
                                <tr class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/40">
                                    <td class="px-5 py-3.5 text-sm font-semibold tabular-nums text-stone-400" x-text="((Math.min(pPage, pLastPage) - 1) * perPage) + idx + 1"></td>
                                    <td class="px-5 py-3.5">
                                        <p class="font-bold text-stone-900" x-text="p.title"></p>
                                        <p class="mt-0.5 text-xs text-stone-500">
                                            <span class="font-semibold text-pink-700" x-text="p.category_label"></span>
                                            <span> · </span>
                                            <span x-text="p.target_group_label"></span>
                                        </p>
                                        <p x-show="p.vaccine_or_service" class="mt-0.5 text-[11px] text-stone-400" x-text="'Layanan: ' + p.vaccine_or_service"></p>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs">
                                        <p class="font-bold text-stone-800" x-text="p.event_date_fmt + ' (' + p.start_time + '–' + p.end_time + ')'"></p>
                                        <p class="mt-0.5 font-semibold text-emerald-700" x-text="p.location_name"></p>
                                        <p class="text-[11px] text-stone-400" x-text="p.village_name + ' · ' + p.hamlet_name"></p>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs">
                                        <button type="button" @click="openRoster(p)" class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-1.5 font-bold text-emerald-800 hover:bg-emerald-100">
                                            <x-icon name="users" class="h-3.5 w-3.5" />
                                            <span x-text="p.registered_count + (p.quota ? ' / ' + p.quota : '') + ' Warga'"></span>
                                        </button>
                                        <p class="mt-1 text-[11px] text-stone-400" x-text="p.served_count + ' selesai dilayani'"></p>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold ring-1" :class="programStatusBadge(p.status)" x-text="p.status_label"></span>
                                        <p x-show="p.notified_at_fmt" class="mt-1 text-[11px] text-stone-400" x-text="'Info dikirim ke ' + p.notified_count + ' warga (' + p.notified_at_fmt + ')'"></p>
                                        <p x-show="!p.notified_at_fmt" class="mt-1 text-[11px] text-amber-600">Belum kirim notifikasi warga</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <div class="inline-flex flex-wrap justify-end gap-1.5">
                                            <button type="button" @click="openRoster(p)" class="cursor-pointer rounded-xl border border-stone-200 bg-white px-2.5 py-1 text-xs font-bold text-stone-700 hover:bg-stone-50">Antrean</button>
                                            @if ($canManageHealth)
                                                <button type="button" @click="notifyProgram(p.uid)" :disabled="submitting" class="cursor-pointer rounded-xl border border-sky-200 bg-sky-50 px-2.5 py-1 text-xs font-bold text-sky-700 hover:bg-sky-100 disabled:opacity-50" title="Publikasikan dan kirim notifikasi lonceng ke akun warga wilayah sasaran">Umumkan</button>
                                                <button type="button" @click="openEditProgram(p)" class="cursor-pointer rounded-xl border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700 hover:bg-emerald-100">Ubah</button>
                                                <button type="button" @click="deleteModal = { type: 'program', uid: p.uid, label: p.title }" class="cursor-pointer rounded-xl border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100">Hapus</button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="pagedPrograms.length === 0">
                                <td colspan="6" class="px-6 py-14 text-center">
                                    <div class="mx-auto flex max-w-sm flex-col items-center">
                                        <span class="grid h-14 w-14 place-items-center rounded-2xl bg-pink-50 text-pink-500"><x-icon name="spark" class="h-7 w-7" /></span>
                                        <p class="mt-4 text-base font-bold text-stone-800">Belum ada jadwal imunisasi atau kegiatan kesehatan</p>
                                        <p class="mt-1 text-sm text-stone-500">Buat jadwal imunisasi, Posyandu, atau cek kesehatan gratis agar warga dapat melihat dan mendaftar antrean secara daring.</p>
                                        @if ($canManageHealth)
                                            <button type="button" @click="openNewProgram()" class="mt-4 cursor-pointer rounded-2xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700">Buat Jadwal Pertama</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4 sm:px-6">
                    <p class="text-sm font-medium text-stone-500">Halaman <span class="tabular-nums" x-text="Math.min(pPage, pLastPage)"></span> dari <span class="tabular-nums" x-text="pLastPage"></span></p>
                    <div class="flex gap-2">
                        <button type="button" @click="if (pPage > 1) pPage--" :disabled="pPage <= 1" class="cursor-pointer rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-bold text-stone-700 disabled:opacity-40">Sebelumnya</button>
                        <button type="button" @click="if (pPage < pLastPage) pPage++" :disabled="pPage >= pLastPage" class="cursor-pointer rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-bold text-stone-700 disabled:opacity-40">Berikutnya</button>
                    </div>
                </div>
            </section>
        </div>
    @endif

    {{-- TAB 2: PENCATATAN PENYAKIT MASYARAKAT + RIWAYAT PENGUKURAN BB/TB --}}
    @if ($canViewHealth && in_array($section, ['health_diseases', 'health_measurements'], true))
        <div x-show="activeTab === 'health_diseases'" @if ($section !== 'health_diseases') x-cloak @endif>
            <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5">
                <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6 pb-3">
                    <div>
                        <div class="inline-flex flex-wrap gap-1 rounded-2xl bg-stone-100/90 p-1">
                            <button type="button" @click="activeTab = 'health_diseases'" class="cursor-pointer rounded-xl bg-white px-3.5 py-1.5 text-xs font-bold text-emerald-700 shadow-xs">
                                Kasus Penyakit Warga (<span x-text="diseases.length"></span>)
                            </button>
                            <button type="button" @click="activeTab = 'health_measurements'" class="cursor-pointer rounded-xl px-3.5 py-1.5 text-xs font-bold text-stone-600 hover:text-stone-900">
                                Riwayat Pengukuran BB/TB (<span x-text="measurements.length"></span>)
                            </button>
                        </div>
                        <h3 class="mt-3 text-xl font-bold text-stone-900 sm:text-2xl">Pencatatan Penyakit Masyarakat</h3>
                        <p class="mt-1 max-w-3xl text-sm text-stone-500">Catat penyakit menular, kronis (PTM), dan potensi KLB per penduduk (terisi langsung maupun otomatis dari pemeriksaan kegiatan kesehatan).</p>
                    </div>
                    @if ($canManageHealth)
                        <button type="button" @click="openNewDisease()" class="inline-flex cursor-pointer items-center gap-1.5 rounded-2xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700">
                            <x-icon name="file-plus" class="h-4 w-4" /> Tambah Catatan Penyakit
                        </button>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-stone-100 bg-stone-50/50 px-5 py-3 text-xs text-stone-500 sm:px-6">
                    <p><strong class="text-stone-800" x-text="filteredDiseases.length"></strong> catatan penyakit ditemukan</p>
                    <button type="button" x-show="dSearch || dCat || dStatus || dAlert || dHamlet" @click="dSearch=''; dCat=''; dStatus=''; dAlert=''; dHamlet=''; dPage=1" class="cursor-pointer font-bold text-rose-600 hover:underline">Reset Filter</button>
                </div>

                <div class="grid gap-3 border-t border-stone-100 bg-white px-5 py-3.5 sm:grid-cols-2 lg:grid-cols-5 sm:px-6">
                    <input type="text" x-model="dSearch" @input="dPage = 1" placeholder="Cari penduduk, NIK, penyakit, ICD..." class="w-full rounded-xl border border-stone-200 bg-stone-50/50 px-3 py-2 text-xs text-stone-800 focus:border-emerald-500 focus:bg-white focus:outline-none">
                    <select x-model="dCat" @change="dPage = 1" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs text-stone-700 focus:border-emerald-500 focus:outline-none">
                        <option value="">Semua kategori</option>
                        @foreach ($diseaseCategories as $code => $label)
                            <option value="{{ $code }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <select x-model="dStatus" @change="dPage = 1" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs text-stone-700 focus:border-emerald-500 focus:outline-none">
                        <option value="">Semua status</option>
                        @foreach ($diseaseStatuses as $code => $label)
                            <option value="{{ $code }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <select x-model="dAlert" @change="dPage = 1" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs text-stone-700 focus:border-emerald-500 focus:outline-none">
                        <option value="">Semua kewaspadaan</option>
                        <option value="contagious">Penyakit Menular</option>
                        <option value="outbreak">Peringatan KLB / Wabah</option>
                    </select>
                    <select x-model="dHamlet" @change="dPage = 1" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs text-stone-700 focus:border-emerald-500 focus:outline-none">
                        <option value="">Semua dusun</option>
                        @foreach ($hamletOptions as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="overflow-x-auto border-t border-stone-100">
                    <table class="min-w-full text-left text-sm">
                        <thead>
                            <tr class="bg-stone-50/70">
                                <th class="w-12 px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-400">#</th>
                                <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Penduduk &amp; Wilayah</th>
                                <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Penyakit &amp; Kategori</th>
                                <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Faskes &amp; Diagnosa</th>
                                <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Status</th>
                                <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(record, idx) in pagedDiseases" :key="record.uid">
                                <tr class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/40">
                                    <td class="px-5 py-3.5 text-sm font-semibold tabular-nums text-stone-400" x-text="((Math.min(dPage, dLastPage) - 1) * perPage) + idx + 1"></td>
                                    <td class="px-5 py-3.5">
                                        <p class="font-bold text-stone-800" x-text="record.resident_name"></p>
                                        <p class="mt-0.5 text-xs tabular-nums text-stone-500" x-text="'NIK ' + record.resident_nik_masked"></p>
                                        <p class="mt-0.5 text-xs text-stone-400" x-text="record.hamlet_name + ' · ' + record.village_name"></p>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <p class="font-bold text-stone-900" x-text="record.disease_name"></p>
                                            <span x-show="record.is_outbreak_alert" class="inline-flex rounded-md bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold text-white">KLB</span>
                                            <span x-show="!record.is_outbreak_alert && record.is_contagious" class="inline-flex rounded-md bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800">Menular</span>
                                        </div>
                                        <p class="mt-0.5 text-xs text-stone-500" x-text="record.disease_category_label + ' · ' + record.severity_label + (record.icd_code ? ' · ICD ' + record.icd_code : '')"></p>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <p class="text-sm font-semibold text-stone-700" x-text="record.resolved_facility"></p>
                                        <p class="mt-0.5 text-xs text-stone-400" x-text="'Diagnosa: ' + record.diagnosed_at_fmt"></p>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1" :class="diseaseBadgeClass(record.status)" x-text="record.status_label"></span>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="flex justify-end gap-1.5">
                                            <button type="button" @click="detailModal = { type: 'disease', record }" class="cursor-pointer rounded-xl bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-emerald-700 hover:bg-emerald-100">Detail</button>
                                            @if ($canManageHealth)
                                                <button type="button" @click="openEditDisease(record)" class="cursor-pointer rounded-xl border border-stone-200 bg-white px-2.5 py-1.5 text-xs font-bold text-stone-700 hover:bg-stone-50">Edit</button>
                                                <button type="button" @click="deleteModal = { type: 'disease', uid: record.uid, label: record.disease_name + ' - ' + record.resident_name }" class="cursor-pointer rounded-xl bg-rose-50 px-2.5 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-100">Hapus</button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="pagedDiseases.length === 0">
                                <td colspan="6" class="px-6 py-14 text-center">
                                    <div class="mx-auto flex max-w-sm flex-col items-center">
                                        <span class="grid h-14 w-14 place-items-center rounded-2xl bg-rose-50 text-rose-500"><x-icon name="heart" class="h-7 w-7" /></span>
                                        <p class="mt-4 text-base font-bold text-stone-800">Belum ada catatan penyakit yang sesuai</p>
                                        <p class="mt-1 text-sm text-stone-500">Catat kasus penyakit menular, kronis, atau keluhan warga agar terpantau oleh desa dan Puskesmas.</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4 sm:px-6">
                    <p class="text-sm font-medium text-stone-500">Halaman <span class="tabular-nums" x-text="Math.min(dPage, dLastPage)"></span> dari <span class="tabular-nums" x-text="dLastPage"></span></p>
                    <div class="flex gap-2">
                        <button type="button" @click="if (dPage > 1) dPage--" :disabled="dPage <= 1" class="cursor-pointer rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-bold text-stone-700 disabled:opacity-40">Sebelumnya</button>
                        <button type="button" @click="if (dPage < dLastPage) dPage++" :disabled="dPage >= dLastPage" class="cursor-pointer rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-bold text-stone-700 disabled:opacity-40">Berikutnya</button>
                    </div>
                </div>
            </section>
        </div>
    @endif

    {{-- TAB 3: LAYANAN PUSKESMAS & RUJUKAN (TERPADU DI DALAM KEGIATAN & LAYANAN) --}}
    @if ($canViewHealth && in_array($section, ['health_programs', 'health_puskesmas'], true))
        <div x-show="activeTab === 'health_puskesmas'" @if ($section !== 'health_puskesmas') x-cloak @endif>
            <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5">
                <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6 pb-3">
                    <div>
                        <div class="inline-flex flex-wrap gap-1 rounded-2xl bg-stone-100/90 p-1">
                            <button type="button" @click="activeTab = 'health_programs'" class="cursor-pointer rounded-xl px-3.5 py-1.5 text-xs font-bold text-stone-600 hover:text-stone-900">
                                Jadwal Kegiatan &amp; Posyandu (<span x-text="programs.length"></span>)
                            </button>
                            <button type="button" @click="activeTab = 'health_puskesmas'" class="cursor-pointer rounded-xl bg-white px-3.5 py-1.5 text-xs font-bold text-emerald-700 shadow-xs">
                                Kunjungan &amp; Rujukan Puskesmas (<span x-text="visits.length"></span>)
                            </button>
                        </div>
                        <h3 class="mt-3 text-xl font-bold text-stone-900 sm:text-2xl">Layanan Puskesmas &amp; Rujukan</h3>
                        <p class="mt-1 max-w-3xl text-sm text-stone-500">Catat kunjungan warga ke Puskesmas/Pustu/Poskesdes, pemeriksaan poli, kepesertaan BPJS/JKN, rujukan RSUD, dan jadwal kontrol.</p>
                    </div>
                    @if ($canManageHealth)
                        <button type="button" @click="openNewVisit()" class="inline-flex cursor-pointer items-center gap-1.5 rounded-2xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700">
                            <x-icon name="file-plus" class="h-4 w-4" /> Catat Kunjungan Puskesmas
                        </button>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-stone-100 bg-stone-50/50 px-5 py-3 text-xs text-stone-500 sm:px-6">
                    <p><strong class="text-stone-800" x-text="filteredVisits.length"></strong> kunjungan Puskesmas ditemukan</p>
                    <button type="button" x-show="vSearch || vUnit || vReferral || vFunding || vHamlet" @click="vSearch=''; vUnit=''; vReferral=''; vFunding=''; vHamlet=''; vPage=1" class="cursor-pointer font-bold text-rose-600 hover:underline">Reset Filter</button>
                </div>

                <div class="grid gap-3 border-t border-stone-100 bg-white px-5 py-3.5 sm:grid-cols-2 lg:grid-cols-5 sm:px-6">
                    <input type="text" x-model="vSearch" @input="vPage = 1" placeholder="Cari pasien, keluhan, diagnosa, petugas..." class="w-full rounded-xl border border-stone-200 bg-stone-50/50 px-3 py-2 text-xs text-stone-800 focus:border-emerald-500 focus:bg-white focus:outline-none">
                    <select x-model="vUnit" @change="vPage = 1" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs text-stone-700 focus:border-emerald-500 focus:outline-none">
                        <option value="">Semua unit layanan</option>
                        @foreach ($serviceUnits as $code => $label)
                            <option value="{{ $code }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <select x-model="vReferral" @change="vPage = 1" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs text-stone-700 focus:border-emerald-500 focus:outline-none">
                        <option value="">Semua status rujukan</option>
                        @foreach ($referralStatuses as $code => $label)
                            <option value="{{ $code }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <select x-model="vFunding" @change="vPage = 1" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs text-stone-700 focus:border-emerald-500 focus:outline-none">
                        <option value="">Semua pembiayaan</option>
                        @foreach ($fundingTypes as $code => $label)
                            <option value="{{ $code }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <select x-model="vHamlet" @change="vPage = 1" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs text-stone-700 focus:border-emerald-500 focus:outline-none">
                        <option value="">Semua dusun</option>
                        @foreach ($hamletOptions as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="overflow-x-auto border-t border-stone-100">
                    <table class="min-w-full text-left text-sm">
                        <thead>
                            <tr class="bg-stone-50/70">
                                <th class="w-12 px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-400">#</th>
                                <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Pasien &amp; Tanggal</th>
                                <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Faskes &amp; Unit Layanan</th>
                                <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Keluhan &amp; Diagnosa</th>
                                <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Rujukan &amp; BPJS</th>
                                <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(visit, idx) in pagedVisits" :key="visit.uid">
                                <tr class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/40">
                                    <td class="px-5 py-3.5 text-sm font-semibold tabular-nums text-stone-400" x-text="((Math.min(vPage, vLastPage) - 1) * perPage) + idx + 1"></td>
                                    <td class="px-5 py-3.5">
                                        <p class="font-bold text-stone-800" x-text="visit.resident_name"></p>
                                        <p class="mt-0.5 text-xs tabular-nums text-stone-500" x-text="visit.visit_date_fmt + ' · ' + visit.hamlet_name"></p>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <p class="font-bold text-stone-800" x-text="visit.resolved_facility"></p>
                                        <p class="mt-0.5 text-xs font-semibold text-emerald-700" x-text="visit.service_unit_label"></p>
                                        <p x-show="visit.officer_name" class="text-[11px] text-stone-400" x-text="'Petugas: ' + visit.officer_name"></p>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <p class="text-sm font-semibold text-stone-800" x-text="visit.complaint_short"></p>
                                        <p class="mt-0.5 text-xs text-stone-500" x-text="(visit.diagnosis || 'Belum ada diagnosa') + (visit.blood_pressure ? ' · TD ' + visit.blood_pressure : '') + (visit.body_temperature_c ? ' · Suhu ' + visit.body_temperature_c + '°C' : '')"></p>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1" :class="['REFERRED_PUSKESMAS', 'REFERRED_HOSPITAL'].includes(visit.referral_status) ? 'bg-amber-50 text-amber-800 ring-amber-200' : 'bg-emerald-50 text-emerald-700 ring-emerald-100'" x-text="visit.referral_status_label"></span>
                                        <p class="mt-1 text-[11px] text-stone-500" x-text="visit.funding_type_label"></p>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="flex justify-end gap-1.5">
                                            <button type="button" @click="detailModal = { type: 'visit', record: visit }" class="cursor-pointer rounded-xl bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-emerald-700 hover:bg-emerald-100">Detail</button>
                                            @if ($canManageHealth)
                                                <button type="button" @click="openEditVisit(visit)" class="cursor-pointer rounded-xl border border-stone-200 bg-white px-2.5 py-1.5 text-xs font-bold text-stone-700 hover:bg-stone-50">Edit</button>
                                                <button type="button" @click="deleteModal = { type: 'visit', uid: visit.uid, label: visit.resident_name + ' · ' + visit.visit_date_fmt }" class="cursor-pointer rounded-xl bg-rose-50 px-2.5 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-100">Hapus</button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="pagedVisits.length === 0">
                                <td colspan="6" class="px-6 py-14 text-center">
                                    <div class="mx-auto flex max-w-sm flex-col items-center">
                                        <span class="grid h-14 w-14 place-items-center rounded-2xl bg-sky-50 text-sky-500"><x-icon name="building" class="h-7 w-7" /></span>
                                        <p class="mt-4 text-base font-bold text-stone-800">Belum ada kunjungan Puskesmas</p>
                                        <p class="mt-1 text-sm text-stone-500">Catat kunjungan warga ke Puskesmas, Pustu, Poskesdes, maupun rujukan ke Rumah Sakit di sini.</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4 sm:px-6">
                    <p class="text-sm font-medium text-stone-500">Halaman <span class="tabular-nums" x-text="Math.min(vPage, vLastPage)"></span> dari <span class="tabular-nums" x-text="vLastPage"></span></p>
                    <div class="flex gap-2">
                        <button type="button" @click="if (vPage > 1) vPage--" :disabled="vPage <= 1" class="cursor-pointer rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-bold text-stone-700 disabled:opacity-40">Sebelumnya</button>
                        <button type="button" @click="if (vPage < vLastPage) vPage++" :disabled="vPage >= vLastPage" class="cursor-pointer rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-bold text-stone-700 disabled:opacity-40">Berikutnya</button>
                    </div>
                </div>
            </section>
        </div>
    @endif

    {{-- TAB 4: PEMERIKSAAN & PENGUKURAN KESEHATAN UMUM (TERPADU DI DALAM PENYAKIT MASYARAKAT) --}}
    @if ($canViewHealth && in_array($section, ['health_diseases', 'health_measurements'], true))
        <div x-show="activeTab === 'health_measurements'" @if ($section !== 'health_measurements') x-cloak @endif>
            <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5">
                <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6 pb-3">
                    <div>
                        <div class="inline-flex flex-wrap gap-1 rounded-2xl bg-stone-100/90 p-1">
                            <button type="button" @click="activeTab = 'health_diseases'" class="cursor-pointer rounded-xl px-3.5 py-1.5 text-xs font-bold text-stone-600 hover:text-stone-900">
                                Kasus Penyakit Warga (<span x-text="diseases.length"></span>)
                            </button>
                            <button type="button" @click="activeTab = 'health_measurements'" class="cursor-pointer rounded-xl bg-white px-3.5 py-1.5 text-xs font-bold text-emerald-700 shadow-xs">
                                Riwayat Pengukuran BB/TB (<span x-text="measurements.length"></span>)
                            </button>
                        </div>
                        <h3 class="mt-3 text-xl font-bold text-stone-900 sm:text-2xl">Pemeriksaan &amp; Pengukuran Kesehatan</h3>
                        <p class="mt-1 max-w-3xl text-sm text-stone-500">Riwayat pengukuran tinggi badan, berat badan, dan IMT warga dari Posyandu, Posbindu, dan pemeriksaan rutin.</p>
                    </div>
                    @if ($canManageHealth)
                        <button type="button" @click="openNewMeasurement()" class="inline-flex cursor-pointer items-center gap-1.5 rounded-2xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700">
                            <x-icon name="heart" class="h-4 w-4" /> Catat Pengukuran Baru
                        </button>
                    @endif
                </div>

                <div class="grid gap-3 border-t border-stone-100 bg-white px-5 py-3.5 sm:grid-cols-2 sm:px-6">
                    <input type="text" x-model="mSearch" @input="mPage = 1" placeholder="Cari nama penduduk atau NIK..." class="w-full rounded-xl border border-stone-200 bg-stone-50/50 px-3 py-2 text-xs text-stone-800 focus:border-emerald-500 focus:bg-white focus:outline-none">
                    <select x-model="mHamlet" @change="mPage = 1" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs text-stone-700 focus:border-emerald-500 focus:outline-none">
                        <option value="">Semua dusun</option>
                        @foreach ($hamletOptions as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="overflow-x-auto border-t border-stone-100">
                    <table class="min-w-full text-left text-sm">
                        <thead>
                            <tr class="bg-stone-50/70">
                                <th class="w-12 px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-400">#</th>
                                <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Penduduk</th>
                                <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Tanggal Ukur</th>
                                <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">TB / BB</th>
                                <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">IMT (BMI)</th>
                                <th class="px-5 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">Catatan &amp; Petugas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(item, idx) in pagedMeasurements" :key="item.uid">
                                <tr class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/40">
                                    <td class="px-5 py-3.5 text-sm font-semibold tabular-nums text-stone-400" x-text="((Math.min(mPage, mLastPage) - 1) * perPage) + idx + 1"></td>
                                    <td class="px-5 py-3.5">
                                        <p class="font-bold text-stone-800" x-text="item.resident_name"></p>
                                        <p class="text-xs text-stone-400" x-text="item.hamlet_name + ' · ' + item.village_name"></p>
                                    </td>
                                    <td class="px-5 py-3.5 font-semibold tabular-nums text-stone-700" x-text="item.measured_at_fmt"></td>
                                    <td class="px-5 py-3.5 tabular-nums text-stone-800">
                                        <strong x-text="item.height_cm + ' cm'"></strong> / <strong x-text="item.weight_kg + ' kg'"></strong>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700" x-text="item.bmi + ' (' + item.bmi_label + ')'"></span>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-stone-600">
                                        <p x-text="item.notes"></p>
                                        <p class="mt-0.5 text-stone-400" x-text="'Dicatat oleh ' + item.creator_name"></p>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="pagedMeasurements.length === 0">
                                <td colspan="6" class="px-6 py-14 text-center">
                                    <div class="mx-auto flex max-w-sm flex-col items-center">
                                        <span class="grid h-14 w-14 place-items-center rounded-2xl bg-emerald-50 text-emerald-600"><x-icon name="heart" class="h-7 w-7" /></span>
                                        <p class="mt-4 text-base font-bold text-stone-800">Belum ada riwayat pengukuran kesehatan</p>
                                        <p class="mt-1 text-sm text-stone-500">Catat tinggi dan berat badan penduduk untuk memantau status gizi dan IMT desa.</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 px-5 py-4 sm:px-6">
                    <p class="text-sm font-medium text-stone-500">Halaman <span class="tabular-nums" x-text="Math.min(mPage, mLastPage)"></span> dari <span class="tabular-nums" x-text="mLastPage"></span></p>
                    <div class="flex gap-2">
                        <button type="button" @click="if (mPage > 1) mPage--" :disabled="mPage <= 1" class="cursor-pointer rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-bold text-stone-700 disabled:opacity-40">Sebelumnya</button>
                        <button type="button" @click="if (mPage < mLastPage) mPage++" :disabled="mPage >= mLastPage" class="cursor-pointer rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-bold text-stone-700 disabled:opacity-40">Berikutnya</button>
                    </div>
                </div>
            </section>
        </div>
    @endif

    {{-- TAB 5: PEMANTAUAN STUNTING (FOKUS KHUSUS ANAK STUNTING — 3 TAB SEDERHANA) --}}
    @if ($canViewStunting && $section === 'health_stunting')
        <div x-show="activeTab === 'health_stunting'" class="space-y-5">
            @if ($showAdvancedStunting)
                <section class="rounded-[1.5rem] border border-emerald-100/90 bg-white/95 px-4 py-3 shadow-sm sm:px-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-emerald-700">Mode Lengkap · Seluruh Modul Stunting &amp; KIA</span>
                        <button type="button" wire:click="$set('showAdvancedStunting', false)" class="cursor-pointer rounded-xl border border-stone-200 bg-white px-3 py-1 text-xs font-bold text-stone-700 hover:bg-stone-50">
                            &larr; Kembali ke Tampilan Ringkas
                        </button>
                    </div>
                    <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                        @foreach ($allowedStuntingSections as $stKey => $stLabel)
                            <button
                                type="button"
                                wire:click="switchStuntingSection('{{ $stKey }}')"
                                class="cursor-pointer rounded-xl px-3 py-1.5 text-xs font-semibold transition {{ $stuntingSection === $stKey ? 'bg-emerald-600 text-white shadow-xs' : 'bg-stone-50 text-stone-600 ring-1 ring-stone-200/70 hover:bg-emerald-50 hover:text-emerald-800' }}"
                            >
                                {{ $stLabel }}
                            </button>
                        @endforeach
                    </div>
                </section>
                <div wire:key="health-stunting-wrapper-{{ $stuntingSection }}">
                    <livewire:stunting-workspace :section="'stunting_'.$stuntingSection" :key="'health-stunting-'.$stuntingSection" />
                </div>
            @else
                {{-- 3 KARTU KPI RINGKAS ANAK STUNTING --}}
                <section class="grid gap-4 sm:grid-cols-3">
                    <article class="rounded-[1.5rem] border border-white/80 bg-white/95 p-5 shadow-sm shadow-emerald-950/5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Anak Terindikasi Stunting</p>
                        <div class="mt-2 flex items-baseline justify-between gap-2">
                            <p class="text-3xl font-extrabold tabular-nums text-rose-600" x-text="stuntingData.summary?.stunted ?? 0"></p>
                            <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-bold text-rose-700 ring-1 ring-rose-100" x-text="(stuntingData.summary?.severely_stunted ?? 0) + ' sangat pendek'"></span>
                        </div>
                        <p class="mt-1 text-xs text-stone-500">Hasil pengukuran PB/TB menurut umur WHO (&lt; −2 SD).</p>
                    </article>

                    <article class="rounded-[1.5rem] border border-white/80 bg-white/95 p-5 shadow-sm shadow-emerald-950/5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Total Balita Terpantau</p>
                        <div class="mt-2 flex items-baseline justify-between gap-2">
                            <p class="text-3xl font-extrabold tabular-nums text-stone-900" x-text="stuntingData.summary?.total_children ?? 0"></p>
                            <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-bold text-amber-700 ring-1 ring-amber-100" x-text="(stuntingData.summary?.pending_validation ?? 0) + ' tunggu validasi'"></span>
                        </div>
                        <p class="mt-1 text-xs text-stone-500">Masuk otomatis dari Posyandu / Kegiatan Kesehatan.</p>
                    </article>

                    <article class="rounded-[1.5rem] border border-white/80 bg-white/95 p-5 shadow-sm shadow-emerald-950/5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Intervensi &amp; Kunjungan</p>
                        <div class="mt-2 flex items-baseline justify-between gap-2">
                            <p class="text-3xl font-extrabold tabular-nums text-emerald-700" x-text="stuntingData.summary?.active_interventions ?? 0"></p>
                            <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-bold text-sky-700 ring-1 ring-sky-100" x-text="(stuntingData.summary?.upcoming_visits ?? 0) + ' jadwal kunjungan'"></span>
                        </div>
                        <p class="mt-1 text-xs text-stone-500">Program PMT, sanitasi, dan pendampingan rumah tangga.</p>
                    </article>
                </section>

                {{-- 1 KARTU UTAMA PEMANTAUAN STUNTING (3 TAB BERSIH) --}}
                <section class="overflow-hidden rounded-[1.7rem] border border-white/80 bg-white/95 shadow-lg shadow-emerald-950/5">
                    <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6 pb-3">
                        <div>
                            <div class="inline-flex flex-wrap gap-1 rounded-2xl bg-stone-100/90 p-1">
                                <button type="button" @click="stuntingTab = 'children'" :class="stuntingTab === 'children' ? 'bg-white text-emerald-700 shadow-xs' : 'text-stone-600 hover:text-stone-900'" class="cursor-pointer rounded-xl px-3.5 py-1.5 text-xs font-bold transition">
                                    Daftar Anak Stunting
                                </button>
                                <button type="button" @click="stuntingTab = 'interventions'" :class="stuntingTab === 'interventions' ? 'bg-white text-emerald-700 shadow-xs' : 'text-stone-600 hover:text-stone-900'" class="cursor-pointer rounded-xl px-3.5 py-1.5 text-xs font-bold transition">
                                    Intervensi &amp; Kunjungan (<span x-text="(stuntingData.interventions || []).length"></span>)
                                </button>
                                <button type="button" @click="stuntingTab = 'map_report'; if (!stuntingMapLoaded) { stuntingMapLoaded = true; $wire.loadStuntingMap(); }" :class="stuntingTab === 'map_report' ? 'bg-white text-emerald-700 shadow-xs' : 'text-stone-600 hover:text-stone-900'" class="cursor-pointer rounded-xl px-3.5 py-1.5 text-xs font-bold transition">
                                    Peta &amp; Laporan
                                </button>
                            </div>
                            <h3 class="mt-3 text-xl font-bold text-stone-900 sm:text-2xl">Pemantauan Khusus Anak Stunting</h3>
                            <p class="mt-1 max-w-3xl text-sm text-stone-500">
                                Daftar anak balita yang terindikasi <strong>Pendek</strong> atau <strong>Sangat Pendek</strong> dari hasil pengukuran Posyandu, Imunisasi, maupun pemeriksaan Puskesmas untuk dipantau perkembangan dan intervensinya.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ \App\Support\PortalPages::url('health_programs') }}" class="inline-flex cursor-pointer items-center gap-1.5 rounded-2xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700">
                                <x-icon name="spark" class="h-4 w-4" /> Buka Jadwal Posyandu
                            </a>
                            <button type="button" wire:click="$set('showAdvancedStunting', true)" class="cursor-pointer rounded-2xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-bold text-stone-600 hover:bg-stone-50">
                                Mode Lengkap &rarr;
                            </button>
                        </div>
                    </div>

                    {{-- SUB-TAB 1: DAFTAR ANAK STUNTING --}}
                    <div x-show="stuntingTab === 'children'">
                        @if ($stuntingMonitoring['can_individual'])
                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 bg-stone-50/60 px-5 py-3 sm:px-6">
                                <p class="text-xs text-stone-500">
                                    Menampilkan <strong class="text-stone-800" x-text="filteredStuntingChildren.length"></strong> anak
                                    <span x-show="stuntingOnly">berstatus <strong>Pendek / Sangat Pendek</strong></span>
                                    <span x-show="!stuntingOnly">dari seluruh balita terpantau</span>
                                </p>
                                <div class="flex flex-wrap items-center gap-3">
                                    <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-bold text-stone-700">
                                        <input type="checkbox" x-model="stuntingOnly" class="h-3.5 w-3.5 rounded border-stone-300 text-rose-600">
                                        <span>Hanya Anak Stunting</span>
                                    </label>
                                    <input type="text" x-model="stuntingSearch" placeholder="Cari nama anak atau Posyandu..." class="rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs text-stone-800 focus:border-emerald-500 focus:outline-none">
                                </div>
                            </div>

                            <div class="overflow-x-auto border-t border-stone-100">
                                <table class="min-w-full text-left text-sm">
                                    <thead>
                                        <tr class="bg-stone-50/70 text-[11px] font-bold uppercase tracking-[0.12em] text-stone-500">
                                            <th class="w-12 px-5 py-3 text-stone-400">#</th>
                                            <th class="px-5 py-3">Nama Anak &amp; Posyandu</th>
                                            <th class="px-5 py-3">Pengukuran Terakhir</th>
                                            <th class="px-5 py-3">Status Gizi WHO</th>
                                            <th class="px-5 py-3">Validasi</th>
                                            <th class="px-5 py-3 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="(child, idx) in filteredStuntingChildren" :key="child.uid">
                                            <tr class="border-t border-stone-100 transition odd:bg-stone-50/30 hover:bg-emerald-50/40">
                                                <td class="px-5 py-3.5 text-sm font-semibold tabular-nums text-stone-400" x-text="idx + 1"></td>
                                                <td class="px-5 py-3.5">
                                                    <p class="font-bold text-stone-900" x-text="child.name"></p>
                                                    <p class="mt-0.5 text-xs text-stone-500" x-text="child.gender_label + ' · ' + child.age_label + ' · ' + child.posyandu_name"></p>
                                                </td>
                                                <td class="px-5 py-3.5 text-xs">
                                                    <p class="font-bold text-stone-800" x-text="child.weight_kg !== null ? (child.weight_kg + ' kg / ' + child.height_cm + ' cm') : 'Belum ada ukuran'"></p>
                                                    <p class="mt-0.5 text-stone-400" x-text="child.recorded_at_fmt"></p>
                                                </td>
                                                <td class="px-5 py-3.5">
                                                    <span
                                                        class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold ring-1"
                                                        :class="child.hfa_class === 'SEVERELY_STUNTED' ? 'bg-rose-600 text-white ring-rose-600' : (child.hfa_class === 'STUNTED' ? 'bg-rose-50 text-rose-700 ring-rose-200' : (child.hfa_class === 'NORMAL' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-stone-100 text-stone-600 ring-stone-200'))"
                                                        x-text="child.hfa_label + (child.hfa_z !== null ? ' (' + child.hfa_z + ' SD)' : '')"
                                                    ></span>
                                                </td>
                                                <td class="px-5 py-3.5">
                                                    <span
                                                        class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold ring-1"
                                                        :class="child.record_status === 'VALIDATED' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : (child.record_status === 'SUBMITTED' ? 'bg-amber-50 text-amber-700 ring-amber-200' : 'bg-stone-100 text-stone-600 ring-stone-200')"
                                                        x-text="child.record_status_label"
                                                    ></span>
                                                </td>
                                                <td class="px-5 py-3.5 text-right">
                                                    <div class="inline-flex flex-wrap justify-end gap-1.5">
                                                        <button type="button" @click="stuntingDetailChild = child" class="cursor-pointer rounded-xl bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-emerald-700 hover:bg-emerald-100">Detail</button>
                                                        @if ($stuntingMonitoring['can_input'])
                                                            <button type="button" @click="openChildMeasure(child)" class="cursor-pointer rounded-xl border border-stone-200 bg-white px-2.5 py-1.5 text-xs font-bold text-stone-700 hover:bg-stone-50">Ukur Ulang</button>
                                                        @endif
                                                        <button type="button" x-show="child.can_validate_pending" @click="validateChildRecord(child.pending_record_uid, 'VALIDATE')" :disabled="submitting" class="cursor-pointer rounded-xl bg-sky-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-sky-700">Validasi</button>
                                                    </div>
                                                </td>
                                            </tr>
                                        </template>
                                        <tr x-show="filteredStuntingChildren.length === 0">
                                            <td colspan="6" class="px-6 py-12 text-center text-sm text-stone-500">
                                                <p class="font-bold text-stone-700">Tidak ada anak stunting yang cocok dengan filter saat ini.</p>
                                                <p class="mt-1 text-xs text-stone-400">Hilangkan centang "Hanya Anak Stunting" untuk melihat seluruh balita, atau catat pengukuran melalui jadwal Posyandu di <strong>Kegiatan &amp; Layanan</strong>.</p>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="border-t border-stone-100 p-6 text-sm text-stone-600">
                                Peran Anda memiliki akses ringkasan agregat (tanpa daftar nama klinis individu). Buka tab <strong>Intervensi &amp; Kunjungan</strong> untuk persetujuan program, atau tab <strong>Peta &amp; Laporan</strong> untuk ringkasan capaian desa.
                            </div>
                        @endif
                    </div>

                    {{-- SUB-TAB 2: INTERVENSI & KUNJUNGAN --}}
                    <div x-show="stuntingTab === 'interventions'" x-cloak class="space-y-5 border-t border-stone-100 p-5 sm:p-6">
                        <div>
                            <h4 class="text-sm font-bold text-stone-800">Program Intervensi (PMT, Sanitasi, Gizi)</h4>
                            <div class="mt-2.5 overflow-x-auto rounded-2xl border border-stone-200/80">
                                <table class="min-w-full text-left text-xs">
                                    <thead>
                                        <tr class="bg-stone-50 text-[11px] font-bold uppercase text-stone-500">
                                            <th class="px-4 py-2.5">Intervensi &amp; Sasaran</th>
                                            <th class="px-4 py-2.5">Rencana &amp; Target</th>
                                            <th class="px-4 py-2.5">Penanggung Jawab</th>
                                            <th class="px-4 py-2.5">Status</th>
                                            @if ($stuntingMonitoring['can_approve'])
                                                <th class="px-4 py-2.5 text-right">Persetujuan</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="inv in (stuntingData.interventions || [])" :key="inv.uid">
                                            <tr class="border-t border-stone-100 odd:bg-stone-50/30">
                                                <td class="px-4 py-3">
                                                    <p class="font-bold text-stone-900" x-text="inv.service_label"></p>
                                                    <p class="text-[11px] text-stone-500" x-text="inv.child_name + ' · ' + inv.category_label"></p>
                                                </td>
                                                <td class="px-4 py-3 text-stone-600">
                                                    <p x-text="inv.plan"></p>
                                                    <p class="mt-0.5 text-[11px] text-stone-400" x-text="'Target selesai: ' + inv.due_at_fmt"></p>
                                                </td>
                                                <td class="px-4 py-3 font-semibold text-stone-700" x-text="inv.responsible_name"></td>
                                                <td class="px-4 py-3">
                                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold ring-1" :class="inv.status === 'APPROVED' || inv.status === 'COMPLETED' ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-amber-50 text-amber-700 ring-amber-200'" x-text="inv.status_label"></span>
                                                </td>
                                                @if ($stuntingMonitoring['can_approve'])
                                                    <td class="px-4 py-3 text-right">
                                                        <button type="button" x-show="inv.status === 'PLANNED'" @click="decideIntervention(inv.uid, 'APPROVED')" :disabled="submitting" class="cursor-pointer rounded-xl bg-emerald-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-emerald-700">Setujui</button>
                                                    </td>
                                                @endif
                                            </tr>
                                        </template>
                                        <tr x-show="(stuntingData.interventions || []).length === 0">
                                            <td colspan="5" class="px-4 py-8 text-center text-stone-400">Belum ada rencana intervensi stunting.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div x-show="(stuntingData.visits || []).length > 0">
                            <h4 class="text-sm font-bold text-stone-800">Jadwal Kunjungan Rumah &amp; Konseling</h4>
                            <div class="mt-2.5 grid gap-3 sm:grid-cols-2">
                                <template x-for="vis in (stuntingData.visits || [])" :key="vis.uid">
                                    <div class="rounded-2xl border border-stone-200/80 bg-stone-50/50 p-3.5 text-xs">
                                        <div class="flex items-center justify-between gap-2">
                                            <strong class="text-sm text-stone-900" x-text="vis.child_name"></strong>
                                            <span class="rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-bold text-sky-700" x-text="vis.kind_label"></span>
                                        </div>
                                        <p class="mt-1 font-semibold text-emerald-700" x-text="vis.scheduled_at_fmt + ' · PJ: ' + vis.responsible_name"></p>
                                        <p x-show="vis.notes" class="mt-1 text-stone-500" x-text="vis.notes"></p>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- SUB-TAB 3: PETA & LAPORAN --}}
                    <div x-show="stuntingTab === 'map_report'" x-cloak class="space-y-4 border-t border-stone-100 p-5 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4">
                            <div>
                                <p class="text-sm font-bold text-stone-900">Unduh Laporan Resmi Stunting Desa</p>
                                <p class="text-xs text-stone-500">Format rekap agregat bulanan standar WHO untuk pelaporan desa dan Puskesmas.</p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('stunting.report', ['format' => 'csv', 'start' => \App\Support\LocalTime::now()->startOfMonth()->toDateString(), 'end' => \App\Support\LocalTime::now()->toDateString()]) }}" class="rounded-xl border border-emerald-200 bg-white px-3.5 py-2 text-xs font-bold text-emerald-700 hover:bg-emerald-50">Unduh CSV</a>
                                <a href="{{ route('stunting.report', ['format' => 'pdf', 'start' => \App\Support\LocalTime::now()->startOfMonth()->toDateString(), 'end' => \App\Support\LocalTime::now()->toDateString()]) }}" class="rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-emerald-700">Unduh PDF</a>
                            </div>
                        </div>

                        @if ($stuntingMapLoaded)
                            <div wire:key="health-stunting-map-embed">
                                <livewire:stunting-workspace section="stunting_map" key="health-stunting-map-embed" />
                            </div>
                        @else
                            <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-stone-200 bg-stone-50/60 px-6 py-10 text-center">
                                <p class="text-sm font-bold text-stone-700">Memuat Peta &amp; Konvergensi Stunting...</p>
                                <p class="mt-1 text-xs text-stone-500">Peta hanya dimuat saat tab ini dibuka agar halaman Pemantauan Stunting tetap ringan.</p>
                            </div>
                        @endif
                    </div>
                </section>
            @endif
        </div>
    @endif

    {{-- MODAL FORM PENYAKIT MASYARAKAT (Alpine JS + CSS, 1 request saat Simpan) --}}
    @if ($canViewHealth && in_array($section, ['health_diseases', 'health_measurements'], true))
    <div x-show="activeForm === 'disease'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/50 p-4 backdrop-blur-xs">
        <div @click.away="activeForm = null" class="flex max-h-[calc(100vh-3rem)] w-full max-w-3xl flex-col overflow-hidden rounded-3xl border border-white/80 bg-white shadow-2xl">
            <div class="flex shrink-0 items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-rose-700">Surveilans Kesehatan Masyarakat</p>
                    <h3 class="mt-1 text-xl font-bold text-stone-900" x-text="editingUid ? 'Edit Catatan Penyakit Masyarakat' : 'Catat Penyakit Masyarakat'"></h3>
                </div>
                <button type="button" @click="activeForm = null" class="grid h-10 w-10 cursor-pointer place-items-center rounded-xl text-stone-500 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button>
            </div>

            <form @submit.prevent="submitDisease()" class="flex min-h-0 flex-1 flex-col overflow-hidden">
                <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-5 sm:p-6">
                    @if ($errors->any())
                        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-700">
                            @foreach ($errors->all() as $msg)<p>{{ $msg }}</p>@endforeach
                        </div>
                    @endif

                    {{-- Pencarian Penduduk Renderless --}}
                    <div class="relative rounded-2xl border border-stone-100 bg-stone-50/70 p-4">
                        <label class="mb-1.5 block text-sm font-bold text-stone-700">Pilih Penduduk *</label>
                        <input type="text" x-model="residentQuery" @focus="openResidentDropdown()" @input="onResidentInput()" placeholder="Ketik nama penduduk, NIK, atau nomor KK..." class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800 focus:border-emerald-500 focus:outline-none">
                        <div x-show="residentDropdownOpen" @click.away="residentDropdownOpen = false" class="absolute left-4 right-4 z-20 mt-1 max-h-56 overflow-y-auto rounded-2xl border border-stone-200 bg-white shadow-xl">
                            <p x-show="residentLoading" class="px-4 py-3 text-xs text-stone-400">Mencari penduduk...</p>
                            <template x-for="item in residentResults" :key="item.id">
                                <button type="button" @click="pickResident(item)" class="flex w-full cursor-pointer flex-col border-b border-stone-50 px-4 py-2.5 text-left hover:bg-emerald-50">
                                    <span class="text-sm font-bold text-stone-800" x-text="item.label"></span>
                                    <span class="text-xs text-stone-500" x-text="item.hamlet + (item.bpjs_status ? ' · BPJS ' + item.bpjs_status : '')"></span>
                                </button>
                            </template>
                            <p x-show="!residentLoading && residentResults.length === 0" class="px-4 py-3 text-xs text-stone-400">Penduduk tidak ditemukan.</p>
                        </div>
                        <div x-show="selectedResidentInfo" class="mt-2.5 grid gap-2 rounded-xl border border-emerald-100 bg-white p-3 text-xs sm:grid-cols-3">
                            <div><span class="text-stone-400">NIK:</span> <strong class="tabular-nums text-stone-800" x-text="selectedResidentInfo?.nik"></strong></div>
                            <div><span class="text-stone-400">Dusun:</span> <strong class="text-stone-800" x-text="selectedResidentInfo?.hamlet"></strong></div>
                            <div><span class="text-stone-400">BPJS:</span> <strong class="text-stone-800" x-text="selectedResidentInfo?.bpjs_status || 'Belum tercatat'"></strong></div>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-bold text-stone-700">Kategori Penyakit</span>
                            <select x-model="diseaseForm.disease_category" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800 focus:border-emerald-500 focus:outline-none">
                                @foreach ($diseaseCategories as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-bold text-stone-700">Pilih Penyakit Umum</span>
                            <select x-model="diseaseForm.disease_preset" @change="onDiseasePresetChange()" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800 focus:border-emerald-500 focus:outline-none">
                                <option value="">Pilih dari daftar penyakit umum...</option>
                                @foreach ($commonDiseases as $preset)
                                    <option value="{{ $preset }}">{{ $preset }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-bold text-stone-700">Nama Penyakit *</span>
                            <input type="text" x-model="diseaseForm.disease_name" required placeholder="Contoh: Hipertensi, DBD, TBC, ISPA..." class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800 focus:border-emerald-500 focus:outline-none">
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-bold text-stone-700">Kode ICD-10 (Opsional)</span>
                            <input type="text" x-model="diseaseForm.icd_code" placeholder="Contoh: A91, I10, J06" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800 focus:border-emerald-500 focus:outline-none">
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-bold text-stone-700">Tingkat Keparahan</span>
                            <select x-model="diseaseForm.severity" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800 focus:border-emerald-500 focus:outline-none">
                                @foreach ($diseaseSeverities as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-bold text-stone-700">Status Kondisi</span>
                            <select x-model="diseaseForm.status" @change="onDiseaseStatusChange()" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800 focus:border-emerald-500 focus:outline-none">
                                @foreach ($diseaseStatuses as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-bold text-stone-700">Tanggal Diagnosa *</span>
                            <input type="date" x-model="diseaseForm.diagnosed_at" required class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800 focus:border-emerald-500 focus:outline-none">
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-bold text-stone-700">Tanggal Sembuh</span>
                            <input type="date" x-model="diseaseForm.recovered_at" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800 focus:border-emerald-500 focus:outline-none">
                        </label>
                    </div>

                    {{-- Pencarian Faskes Client-Side (0ms) --}}
                    <div class="relative space-y-2.5 rounded-2xl border border-stone-100 bg-stone-50/70 p-4">
                        <label class="block text-sm font-bold text-stone-700">Puskesmas / Faskes Pemeriksa</label>
                        <input type="text" x-model="facilityQuery" @focus="facilityDropdownOpen = true" @input="facilityDropdownOpen = true; diseaseForm.institution_id = ''" placeholder="Cari Puskesmas, Pustu, atau Dinas Kesehatan..." class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800 focus:border-emerald-500 focus:outline-none">
                        <div x-show="facilityDropdownOpen" @click.away="facilityDropdownOpen = false" class="absolute left-4 right-4 z-20 max-h-44 overflow-y-auto rounded-2xl border border-stone-200 bg-white shadow-xl">
                            <template x-for="inst in filteredFacilities" :key="inst.id">
                                <button type="button" @click="pickFacility(inst)" class="flex w-full cursor-pointer items-center justify-between border-b border-stone-50 px-4 py-2 text-left text-xs hover:bg-emerald-50">
                                    <span class="font-bold text-stone-800" x-text="inst.name"></span>
                                    <span class="text-stone-400" x-text="inst.code"></span>
                                </button>
                            </template>
                        </div>
                        <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-stone-600">
                            <input type="checkbox" x-model="diseaseForm.facility_manual" class="h-4 w-4 rounded border-stone-300 text-emerald-600">
                            <span>Isi nama faskes secara manual</span>
                        </label>
                        <input x-show="diseaseForm.facility_manual || !diseaseForm.institution_id" type="text" x-model="diseaseForm.facility_name" placeholder="Contoh: Puskesmas Topoyo / Pustu Desa" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-sm text-stone-800 focus:border-emerald-500 focus:outline-none">
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-bold text-stone-700">Gejala / Keluhan</span>
                            <textarea rows="2" x-model="diseaseForm.symptoms" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-sm text-stone-800 focus:border-emerald-500 focus:outline-none"></textarea>
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-bold text-stone-700">Catatan Pengobatan</span>
                            <textarea rows="2" x-model="diseaseForm.treatment_notes" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-sm text-stone-800 focus:border-emerald-500 focus:outline-none"></textarea>
                        </label>
                    </div>

                    <div class="grid gap-2.5 rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-stone-800">
                            <input type="checkbox" x-model="diseaseForm.is_contagious" class="h-4 w-4 rounded border-stone-300 text-amber-600">
                            <span>Penyakit Menular</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-rose-700">
                            <input type="checkbox" x-model="diseaseForm.is_outbreak_alert" class="h-4 w-4 rounded border-stone-300 text-rose-600">
                            <span>Tandai Peringatan KLB / Wabah</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 text-sm font-bold text-emerald-900 sm:col-span-2">
                            <input type="checkbox" x-model="diseaseForm.sync_to_resident" class="h-4 w-4 rounded border-stone-300 text-emerald-600">
                            <span>Sinkronkan otomatis ke Riwayat Penyakit &amp; Faskes di Data Penduduk</span>
                        </label>
                    </div>
                </div>

                <div class="flex shrink-0 justify-end gap-3 border-t border-stone-100 bg-white p-5">
                    <button type="button" @click="activeForm = null" class="cursor-pointer rounded-2xl border border-stone-200 bg-white px-4 py-2 text-xs font-bold text-stone-700 hover:bg-stone-50">Batal</button>
                    <button type="submit" :disabled="submitting" class="cursor-pointer rounded-2xl bg-emerald-600 px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-50" x-text="submitting ? 'Menyimpan...' : 'Simpan Catatan Penyakit'"></button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- MODAL FORM KUNJUNGAN PUSKESMAS (Alpine JS + CSS) --}}
    @if ($canViewHealth && in_array($section, ['health_programs', 'health_puskesmas'], true))
    <div x-show="activeForm === 'visit'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/50 p-4 backdrop-blur-xs">
        <div @click.away="activeForm = null" class="flex max-h-[calc(100vh-3rem)] w-full max-w-3xl flex-col overflow-hidden rounded-3xl border border-white/80 bg-white shadow-2xl">
            <div class="flex shrink-0 items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-sky-700">Pelayanan Faskes &amp; Rujukan</p>
                    <h3 class="mt-1 text-xl font-bold text-stone-900" x-text="editingUid ? 'Edit Kunjungan Puskesmas' : 'Catat Kunjungan Puskesmas / Faskes'"></h3>
                </div>
                <button type="button" @click="activeForm = null" class="grid h-10 w-10 cursor-pointer place-items-center rounded-xl text-stone-500 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button>
            </div>

            <form @submit.prevent="submitVisit()" class="flex min-h-0 flex-1 flex-col overflow-hidden">
                <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-5 sm:p-6">
                    @if ($errors->any())
                        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-700">
                            @foreach ($errors->all() as $msg)<p>{{ $msg }}</p>@endforeach
                        </div>
                    @endif

                    <div class="relative rounded-2xl border border-stone-100 bg-stone-50/70 p-4">
                        <label class="mb-1.5 block text-sm font-bold text-stone-700">Pilih Pasien (Data Penduduk) *</label>
                        <input type="text" x-model="residentQuery" @focus="openResidentDropdown()" @input="onResidentInput()" placeholder="Ketik nama penduduk, NIK, atau nomor KK..." class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800 focus:border-emerald-500 focus:outline-none">
                        <div x-show="residentDropdownOpen" @click.away="residentDropdownOpen = false" class="absolute left-4 right-4 z-20 mt-1 max-h-56 overflow-y-auto rounded-2xl border border-stone-200 bg-white shadow-xl">
                            <p x-show="residentLoading" class="px-4 py-3 text-xs text-stone-400">Mencari penduduk...</p>
                            <template x-for="item in residentResults" :key="item.id">
                                <button type="button" @click="pickResident(item)" class="flex w-full cursor-pointer flex-col border-b border-stone-50 px-4 py-2.5 text-left hover:bg-emerald-50">
                                    <span class="text-sm font-bold text-stone-800" x-text="item.label"></span>
                                    <span class="text-xs text-stone-500" x-text="item.hamlet + (item.bpjs_status ? ' · BPJS ' + item.bpjs_status : '')"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div class="relative space-y-2.5 rounded-2xl border border-stone-100 bg-stone-50/70 p-4">
                        <label class="block text-sm font-bold text-stone-700">Puskesmas / Faskes Tujuan</label>
                        <input type="text" x-model="facilityQuery" @focus="facilityDropdownOpen = true" @input="facilityDropdownOpen = true; visitForm.institution_id = ''" placeholder="Cari Puskesmas, Pustu, Poskesdes, atau RS..." class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800 focus:border-emerald-500 focus:outline-none">
                        <div x-show="facilityDropdownOpen" @click.away="facilityDropdownOpen = false" class="absolute left-4 right-4 z-20 max-h-44 overflow-y-auto rounded-2xl border border-stone-200 bg-white shadow-xl">
                            <template x-for="inst in filteredFacilities" :key="inst.id">
                                <button type="button" @click="pickFacility(inst)" class="flex w-full cursor-pointer items-center justify-between border-b border-stone-50 px-4 py-2 text-left text-xs hover:bg-emerald-50">
                                    <span class="font-bold text-stone-800" x-text="inst.name"></span>
                                    <span class="text-stone-400" x-text="inst.code"></span>
                                </button>
                            </template>
                        </div>
                        <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-stone-600">
                            <input type="checkbox" x-model="visitForm.facility_manual" class="h-4 w-4 rounded border-stone-300 text-emerald-600">
                            <span>Isi nama faskes secara manual</span>
                        </label>
                        <input x-show="visitForm.facility_manual || !visitForm.institution_id" type="text" x-model="visitForm.facility_name" placeholder="Contoh: Puskesmas Topoyo / Poskesdes Desa" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-sm text-stone-800 focus:border-emerald-500 focus:outline-none">
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <label class="block"><span class="mb-1.5 block text-sm font-bold text-stone-700">Tanggal Kunjungan *</span><input type="date" x-model="visitForm.visit_date" required class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800"></label>
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-bold text-stone-700">Unit / Poli</span>
                            <select x-model="visitForm.service_unit" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800">
                                @foreach ($serviceUnits as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-bold text-stone-700">Pembiayaan / JKN</span>
                            <select x-model="visitForm.funding_type" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800">
                                @foreach ($fundingTypes as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach
                            </select>
                        </label>
                        <label class="block"><span class="mb-1.5 block text-sm font-bold text-stone-700">Tekanan Darah</span><input type="text" x-model="visitForm.blood_pressure" placeholder="120/80" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800"></label>
                        <label class="block"><span class="mb-1.5 block text-sm font-bold text-stone-700">Suhu Tubuh (°C)</span><input type="number" step="0.1" x-model="visitForm.body_temperature_c" placeholder="36.8" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800"></label>
                        <label class="block"><span class="mb-1.5 block text-sm font-bold text-stone-700">Petugas / Dokter</span><input type="text" x-model="visitForm.officer_name" placeholder="dr. Andi / Bidan Siti" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800"></label>
                    </div>

                    <label class="block"><span class="mb-1.5 block text-sm font-bold text-stone-700">Keluhan Utama *</span><textarea rows="2" x-model="visitForm.complaint" required class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-sm text-stone-800"></textarea></label>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block"><span class="mb-1.5 block text-sm font-bold text-stone-700">Diagnosa Pemeriksaan</span><input type="text" x-model="visitForm.diagnosis" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-sm text-stone-800"></label>
                        <label class="block"><span class="mb-1.5 block text-sm font-bold text-stone-700">Jadwal Kontrol Ulang</span><input type="date" x-model="visitForm.follow_up_date" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-sm text-stone-800"></label>
                    </div>

                    <label class="block"><span class="mb-1.5 block text-sm font-bold text-stone-700">Tindakan / Obat / Edukasi</span><textarea rows="2" x-model="visitForm.treatment" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-sm text-stone-800"></textarea></label>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1.5 block text-sm font-bold text-stone-700">Status Tindak Lanjut / Rujukan</span>
                            <select x-model="visitForm.referral_status" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-sm text-stone-800">
                                @foreach ($referralStatuses as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach
                            </select>
                        </label>
                        <label class="block" x-show="['REFERRED_PUSKESMAS', 'REFERRED_HOSPITAL'].includes(visitForm.referral_status)">
                            <span class="mb-1.5 block text-sm font-bold text-stone-700">Faskes / RS Tujuan Rujukan</span>
                            <input type="text" x-model="visitForm.referral_target" placeholder="Contoh: RSUD Mamuju Tengah" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-sm text-stone-800">
                        </label>
                    </div>

                    <label class="flex cursor-pointer items-center gap-2 rounded-2xl border border-emerald-100 bg-emerald-50/50 p-3.5 text-sm font-bold text-emerald-900">
                        <input type="checkbox" x-model="visitForm.sync_to_resident" class="h-4 w-4 rounded border-stone-300 text-emerald-600">
                        <span>Sinkronkan Faskes Tingkat 1 &amp; status BPJS ke Data Penduduk</span>
                    </label>
                </div>

                <div class="flex shrink-0 justify-end gap-3 border-t border-stone-100 bg-white p-5">
                    <button type="button" @click="activeForm = null" class="cursor-pointer rounded-2xl border border-stone-200 bg-white px-4 py-2 text-xs font-bold text-stone-700 hover:bg-stone-50">Batal</button>
                    <button type="submit" :disabled="submitting" class="cursor-pointer rounded-2xl bg-emerald-600 px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-50" x-text="submitting ? 'Menyimpan...' : 'Simpan Kunjungan'"></button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- MODAL PENGUKURAN KESEHATAN UMUM (Alpine JS + CSS) --}}
    @if ($canViewHealth && in_array($section, ['health_diseases', 'health_measurements'], true))
    <div x-show="activeForm === 'measurement'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/50 p-4 backdrop-blur-xs">
        <div @click.away="activeForm = null" class="flex max-h-[calc(100vh-3rem)] w-full max-w-xl flex-col overflow-hidden rounded-3xl border border-white/80 bg-white shadow-2xl">
            <div class="flex shrink-0 items-start justify-between gap-4 border-b border-stone-100 p-5">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Pengukuran Kesehatan Penduduk</p>
                    <h3 class="mt-1 text-xl font-bold text-stone-900">Catat Pengukuran BB &amp; TB</h3>
                </div>
                <button type="button" @click="activeForm = null" class="grid h-10 w-10 cursor-pointer place-items-center rounded-xl text-stone-500 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button>
            </div>

            <form @submit.prevent="submitMeasurement()" class="flex min-h-0 flex-1 flex-col overflow-hidden">
                <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-5">
                    <div class="relative">
                        <label class="mb-1.5 block text-sm font-bold text-stone-700">Pilih Penduduk *</label>
                        <input type="text" x-model="residentQuery" @focus="openResidentDropdown()" @input="onResidentInput()" placeholder="Ketik nama penduduk atau NIK..." class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800 focus:border-emerald-500 focus:outline-none">
                        <div x-show="residentDropdownOpen" @click.away="residentDropdownOpen = false" class="absolute left-0 right-0 z-20 mt-1 max-h-52 overflow-y-auto rounded-2xl border border-stone-200 bg-white shadow-xl">
                            <template x-for="item in residentResults" :key="item.id">
                                <button type="button" @click="pickResident(item)" class="flex w-full cursor-pointer flex-col border-b border-stone-50 px-4 py-2 text-left hover:bg-emerald-50">
                                    <span class="text-sm font-bold text-stone-800" x-text="item.label"></span>
                                    <span class="text-xs text-stone-500" x-text="item.hamlet"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <label class="block"><span class="mb-1.5 block text-sm font-bold text-stone-700">Tanggal Pengukuran *</span><input type="date" x-model="measurementForm.measured_at" required class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800"></label>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block"><span class="mb-1.5 block text-sm font-bold text-stone-700">Tinggi Badan (cm) *</span><input type="number" step="0.1" x-model="measurementForm.height_cm" required placeholder="165.5" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800"></label>
                        <label class="block"><span class="mb-1.5 block text-sm font-bold text-stone-700">Berat Badan (kg) *</span><input type="number" step="0.1" x-model="measurementForm.weight_kg" required placeholder="58.2" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800"></label>
                    </div>

                    <label class="block"><span class="mb-1.5 block text-sm font-bold text-stone-700">Catatan Pemeriksaan</span><textarea rows="2" x-model="measurementForm.notes" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-sm text-stone-800"></textarea></label>
                </div>

                <div class="flex shrink-0 justify-end gap-3 border-t border-stone-100 bg-white p-5">
                    <button type="button" @click="activeForm = null" class="cursor-pointer rounded-2xl border border-stone-200 bg-white px-4 py-2 text-xs font-bold text-stone-700 hover:bg-stone-50">Batal</button>
                    <button type="submit" :disabled="submitting" class="cursor-pointer rounded-2xl bg-emerald-600 px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-50" x-text="submitting ? 'Menyimpan...' : 'Simpan Pengukuran'"></button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- MODAL FORM JADWAL IMUNISASI & KEGIATAN KESEHATAN + ANTREAN + HASIL LAYANAN --}}
    @if ($canViewHealth && in_array($section, ['health_programs', 'health_puskesmas'], true))
    <div x-show="activeForm === 'program'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/50 p-4 backdrop-blur-xs">
        <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl border border-white/80 bg-white shadow-2xl">
            <div class="flex shrink-0 items-center justify-between border-b border-stone-100 px-6 py-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-pink-700">Publikasi ke Portal Warga</p>
                    <h3 class="mt-0.5 text-lg font-bold text-stone-900" x-text="editingUid ? 'Ubah Jadwal Kegiatan Kesehatan' : 'Buat Jadwal Imunisasi / Kegiatan Kesehatan'"></h3>
                </div>
                <button type="button" @click="activeForm = null" class="grid h-9 w-9 cursor-pointer place-items-center rounded-xl text-stone-500 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button>
            </div>
            <form @submit.prevent="submitProgram()" class="flex min-h-0 flex-1 flex-col">
                <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-6 py-5 text-sm">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold text-stone-700">Judul Kegiatan *</span>
                        <input type="text" x-model="programForm.title" required placeholder="Contoh: Imunisasi Dasar Lengkap & Polio Balita Desa Topoyo" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800 focus:border-emerald-500 focus:outline-none">
                    </label>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold text-stone-700">Jenis Kegiatan *</span>
                            <select x-model="programForm.category" required class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800">
                                @foreach ($programCategories as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold text-stone-700">Kelompok Sasaran *</span>
                            <select x-model="programForm.target_group" required class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800">
                                @foreach ($programTargets as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                            </select>
                        </label>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold text-stone-700">Wilayah Desa Sasaran</span>
                            <select x-model="programForm.village_id" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800">
                                @if (count($villageOptions) > 1)
                                    <option value="">Seluruh Desa dalam Kecamatan</option>
                                @endif
                                @foreach ($villageOptions as $vId => $vName)<option value="{{ $vId }}">{{ $vName }}</option>@endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold text-stone-700">Dusun Sasaran (Opsional)</span>
                            <select x-model="programForm.hamlet_id" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800">
                                <option value="">Semua Dusun</option>
                                @foreach ($hamletOptions as $hId => $hName)<option value="{{ $hId }}">{{ $hName }}</option>@endforeach
                            </select>
                        </label>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold text-stone-700">Pilih Lokasi dari Data Faskes / Posyandu</span>
                            <select :value="programForm.health_facility_id" @change="onPickProgramFacility($event.target.value)" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800">
                                <option value="">-- Isi lokasi manual / pilih Faskes --</option>
                                <template x-for="f in healthFacilities" :key="f.id">
                                    <option :value="f.id" x-text="f.name + ' (' + f.type_label + ')'"></option>
                                </template>
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold text-stone-700">Nama Tempat / Lokasi *</span>
                            <input type="text" x-model="programForm.location_name" required placeholder="UPTD Puskesmas Topoyo / Posyandu Melati" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800">
                        </label>
                    </div>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold text-stone-700">Alamat Lokasi</span>
                        <input type="text" x-model="programForm.location_address" placeholder="Jl. Poros Topoyo / Balai Dusun..." class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800">
                    </label>

                    <div class="grid gap-4 sm:grid-cols-4">
                        <label class="block sm:col-span-2">
                            <span class="mb-1.5 block text-xs font-bold text-stone-700">Tanggal Pelaksanaan *</span>
                            <input type="date" x-model="programForm.event_date" required class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800">
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold text-stone-700">Mulai *</span>
                            <input type="time" x-model="programForm.start_time" required class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800">
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold text-stone-700">Selesai *</span>
                            <input type="time" x-model="programForm.end_time" required class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800">
                        </label>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <label class="block sm:col-span-2">
                            <span class="mb-1.5 block text-xs font-bold text-stone-700">Jenis Vaksin / Layanan yang Disediakan</span>
                            <input type="text" x-model="programForm.vaccine_or_service" placeholder="Polio, BCG, DPT-HB-Hib, Vitamin A, Cek Gula Darah..." class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800">
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold text-stone-700">Kuota Peserta</span>
                            <input type="number" min="1" x-model="programForm.quota" placeholder="Kosong = bebas" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800">
                        </label>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold text-stone-700">Penanggung Jawab</span>
                            <input type="text" x-model="programForm.officer_in_charge" placeholder="Bidan / Dokter PJ" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800">
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold text-stone-700">No. HP / Kontak</span>
                            <input type="text" x-model="programForm.contact_phone" placeholder="08..." class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800">
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-bold text-stone-700">Status Publikasi *</span>
                            <select x-model="programForm.status" required class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800">
                                @foreach ($programStatuses as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                            </select>
                        </label>
                    </div>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold text-stone-700">Persyaratan / Berkas yang Perlu Dibawa Warga</span>
                        <textarea rows="2" x-model="programForm.requirements" placeholder="Buku KIA, Fotokopi KK/KTP, Kartu BPJS..." class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800"></textarea>
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-bold text-stone-700">Deskripsi &amp; Informasi Tambahan</span>
                        <textarea rows="2" x-model="programForm.description" placeholder="Keterangan tambahan mengenai kegiatan..." class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-stone-800"></textarea>
                    </label>

                    <label class="flex cursor-pointer items-center gap-2.5 rounded-2xl border border-emerald-100 bg-emerald-50/70 px-4 py-3 text-xs font-semibold text-emerald-900">
                        <input type="checkbox" x-model="programForm.notify_citizens" class="h-4 w-4 rounded border-emerald-300 text-emerald-600 focus:ring-emerald-500">
                        <span>Langsung kirim notifikasi pengumuman ke seluruh akun warga wilayah sasaran saat disimpan (jika status Dibuka).</span>
                    </label>
                </div>

                <div class="flex shrink-0 justify-end gap-3 border-t border-stone-100 bg-white px-6 py-4">
                    <button type="button" @click="activeForm = null" class="cursor-pointer rounded-2xl border border-stone-200 bg-white px-4 py-2 text-xs font-bold text-stone-700 hover:bg-stone-50">Batal</button>
                    <button type="submit" :disabled="submitting" class="cursor-pointer rounded-2xl bg-emerald-600 px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-50" x-text="submitting ? 'Menyimpan...' : (editingUid ? 'Simpan Perubahan' : 'Publikasikan Jadwal')"></button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL DAFTAR PESERTA & ANTREAN WARGA --}}
    <div x-show="activeRosterProgram" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/50 p-4 backdrop-blur-xs">
        <div class="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-3xl border border-white/80 bg-white shadow-2xl">
            <div class="flex shrink-0 items-start justify-between gap-4 border-b border-stone-100 px-6 py-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-emerald-700">Daftar Peserta &amp; Antrean Warga</p>
                    <h3 class="mt-0.5 text-lg font-bold text-stone-900" x-text="activeRosterProgram?.title"></h3>
                    <p class="mt-0.5 text-xs text-stone-500" x-text="(activeRosterProgram?.event_date_fmt || '') + ' · ' + (activeRosterProgram?.start_time || '') + '–' + (activeRosterProgram?.end_time || '') + ' · ' + (activeRosterProgram?.location_name || '')"></p>
                </div>
                <button type="button" @click="rosterProgramUid = null" class="grid h-9 w-9 cursor-pointer place-items-center rounded-xl text-stone-500 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button>
            </div>

            <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-6 py-5">
                @if ($canManageHealth)
                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">Daftarkan Warga Secara Langsung (Walk-In / Posyandu)</p>
                        <div class="mt-2.5 grid gap-2.5 sm:grid-cols-[1.4fr_1fr_auto]">
                            <div class="relative">
                                <input type="text" x-model="residentQuery" @focus="openResidentDropdown()" @input="onResidentInput()" placeholder="Cari nama penduduk atau NIK..." class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs text-stone-800 focus:border-emerald-500 focus:outline-none">
                                <div x-show="residentDropdownOpen" @click.away="residentDropdownOpen = false" class="absolute z-20 mt-1 max-h-48 w-full overflow-y-auto rounded-xl border border-stone-200 bg-white shadow-lg">
                                    <div x-show="residentLoading" class="px-3 py-2 text-xs text-stone-400">Mencari penduduk...</div>
                                    <template x-for="item in residentResults" :key="item.id">
                                        <button type="button" @click="pickResident(item)" class="block w-full cursor-pointer border-b border-stone-100 px-3 py-2 text-left text-xs hover:bg-emerald-50">
                                            <span class="font-bold text-stone-800" x-text="item.label"></span>
                                            <span class="block text-[11px] text-stone-400" x-text="item.hamlet"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                            <input type="text" x-model="rosterNotes" placeholder="Catatan singkat (mis. Imunisasi Polio 2)" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-xs text-stone-800">
                            <button type="button" @click="submitRosterAddResident()" :disabled="!rosterResidentId || submitting" class="cursor-pointer rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-40">+ Daftarkan</button>
                        </div>
                    </div>
                @endif

                <div class="overflow-x-auto rounded-2xl border border-stone-200">
                    <table class="min-w-full text-left text-xs">
                        <thead>
                            <tr class="bg-stone-50">
                                <th class="px-4 py-2.5 font-bold uppercase tracking-wider text-stone-500">Antrean</th>
                                <th class="px-4 py-2.5 font-bold uppercase tracking-wider text-stone-500">Nama Warga</th>
                                <th class="px-4 py-2.5 font-bold uppercase tracking-wider text-stone-500">Catatan</th>
                                <th class="px-4 py-2.5 font-bold uppercase tracking-wider text-stone-500">Status</th>
                                @if ($canManageHealth)
                                    <th class="px-4 py-2.5 text-right font-bold uppercase tracking-wider text-stone-500">Tandai Layanan</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="reg in (activeRosterProgram?.registrations || [])" :key="reg.uid">
                                <tr class="border-t border-stone-100 odd:bg-stone-50/30 hover:bg-emerald-50/30">
                                    <td class="px-4 py-3 font-mono">
                                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-emerald-600 text-xs font-extrabold text-white" x-text="reg.queue_number"></span>
                                        <span class="mt-0.5 block text-[10px] text-stone-400" x-text="reg.ticket_code"></span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-bold text-stone-900" x-text="reg.resident_name"></p>
                                        <p class="text-[11px] text-stone-400" x-text="'NIK ' + reg.resident_nik_masked + ' · ' + reg.resident_age + ' · ' + reg.hamlet_name"></p>
                                    </td>
                                    <td class="px-4 py-3 text-stone-600">
                                        <p x-text="reg.citizen_notes || reg.officer_notes || '-'"></p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold ring-1" :class="regStatusBadge(reg.status)" x-text="reg.status_label"></span>
                                    </td>
                                    @if ($canManageHealth)
                                        <td class="px-4 py-3 text-right">
                                            <div class="inline-flex flex-wrap justify-end gap-1">
                                                <button type="button" x-show="reg.status === 'REGISTERED' || reg.status === 'ATTENDED'" @click="openServiceOutcome(reg)" :disabled="submitting" class="cursor-pointer rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-emerald-700">Layani &amp; Catat Hasil</button>
                                                <button type="button" x-show="reg.status === 'REGISTERED'" @click="updateRegStatus(reg.uid, 'ATTENDED')" :disabled="submitting" class="cursor-pointer rounded-lg border border-sky-200 bg-sky-50 px-2 py-1 text-[11px] font-bold text-sky-700 hover:bg-sky-100">Hadir</button>
                                                <button type="button" x-show="reg.status === 'REGISTERED'" @click="updateRegStatus(reg.uid, 'NO_SHOW')" :disabled="submitting" class="cursor-pointer rounded-lg border border-rose-200 bg-rose-50 px-2 py-1 text-[11px] font-bold text-rose-700 hover:bg-rose-100">Tidak Hadir</button>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            </template>
                            <tr x-show="(activeRosterProgram?.registrations || []).length === 0">
                                <td colspan="5" class="px-4 py-10 text-center text-stone-500">Belum ada warga yang mendaftar untuk kegiatan ini.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex shrink-0 justify-end border-t border-stone-100 px-6 py-4">
                <button type="button" @click="rosterProgramUid = null" class="cursor-pointer rounded-2xl border border-stone-200 bg-white px-4 py-2 text-xs font-bold text-stone-700 hover:bg-stone-50">Tutup</button>
            </div>
        </div>
    </div>

    {{-- MODAL LAYANI PESERTA & TERUSKAN HASIL OTOMATIS (STUNTING / PENYAKIT) --}}
    <div x-show="serviceOutcomeReg" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-stone-950/55 p-4 backdrop-blur-xs">
        <div class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl border border-white/80 bg-white shadow-2xl">
            <div class="flex shrink-0 items-start justify-between gap-4 border-b border-stone-100 px-6 py-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-emerald-700">Catat Hasil Pelayanan Peserta</p>
                    <h3 class="mt-0.5 text-lg font-bold text-stone-900" x-text="serviceOutcomeReg?.resident_name"></h3>
                    <p class="text-xs text-stone-500" x-text="(serviceOutcomeReg?.resident_age || '-') + ' · ' + (serviceOutcomeReg?.hamlet_name || '-')"></p>
                </div>
                <button type="button" @click="serviceOutcomeReg = null" class="grid h-9 w-9 cursor-pointer place-items-center rounded-xl text-stone-500 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button>
            </div>
            <form @submit.prevent="submitServiceOutcome()" class="flex min-h-0 flex-1 flex-col">
                <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-6 py-5 text-sm">
                    <div class="space-y-3 rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">1. Pengukuran Berat &amp; Tinggi Badan (Opsional)</p>
                            <span x-show="serviceOutcomeReg?.resident_is_toddler" class="rounded-full bg-rose-50 px-2.5 py-0.5 text-[10px] font-bold text-rose-700 ring-1 ring-rose-200">Balita: Deteksi Stunting WHO Otomatis</span>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-3">
                            <label class="block">
                                <span class="mb-1 block text-xs font-bold text-stone-700">Berat Badan (kg)</span>
                                <input type="number" step="0.1" min="0.5" max="200" x-model="serviceOutcomeForm.weight_kg" placeholder="Contoh: 9.5" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800">
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-xs font-bold text-stone-700">Tinggi / Panjang (cm)</span>
                                <input type="number" step="0.1" min="30" max="220" x-model="serviceOutcomeForm.height_cm" placeholder="Contoh: 76.5" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800">
                            </label>
                            <label class="block" x-show="serviceOutcomeReg?.resident_is_toddler">
                                <span class="mb-1 block text-xs font-bold text-stone-700">Metode Ukur Balita</span>
                                <select x-model="serviceOutcomeForm.method" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800">
                                    <option value="LENGTH">Telentang (&lt;2 thn)</option>
                                    <option value="HEIGHT">Berdiri (&ge;2 thn)</option>
                                </select>
                            </label>
                        </div>
                        <label x-show="serviceOutcomeReg?.resident_is_toddler" class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-stone-700">
                            <input type="checkbox" x-model="serviceOutcomeForm.flag_stunting" class="h-4 w-4 rounded border-stone-300 text-rose-600">
                            <span>Paksa masukkan ke <strong>Pemantauan Stunting</strong> (jika Z-score &lt; −2 SD sistem sudah otomatis memasukkan)</span>
                        </label>
                    </div>

                    <div class="space-y-3 rounded-2xl border border-rose-100 bg-rose-50/40 p-4">
                        <label class="flex cursor-pointer items-center gap-2 text-xs font-bold uppercase tracking-wider text-rose-800">
                            <input type="checkbox" x-model="serviceOutcomeForm.has_disease" class="h-4 w-4 rounded border-rose-300 text-rose-600">
                            <span>2. Ada Temuan Penyakit / Keluhan Medis (Otomatis masuk Penyakit Masyarakat)</span>
                        </label>
                        <div x-show="serviceOutcomeForm.has_disease" class="grid gap-3 sm:grid-cols-2">
                            <label class="block sm:col-span-2">
                                <span class="mb-1 block text-xs font-bold text-stone-700">Nama Penyakit / Diagnosa *</span>
                                <input type="text" x-model="serviceOutcomeForm.disease_name" :required="serviceOutcomeForm.has_disease" placeholder="Contoh: ISPA, DBD, Hipertensi, Diare..." class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800">
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-xs font-bold text-stone-700">Kategori</span>
                                <select x-model="serviceOutcomeForm.disease_category" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800">
                                    @foreach ($diseaseCategories as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach
                                </select>
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-xs font-bold text-stone-700">Tingkat Keparahan</span>
                                <select x-model="serviceOutcomeForm.disease_severity" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800">
                                    @foreach ($diseaseSeverities as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach
                                </select>
                            </label>
                            <label class="block sm:col-span-2">
                                <span class="mb-1 block text-xs font-bold text-stone-700">Gejala / Catatan Medis</span>
                                <input type="text" x-model="serviceOutcomeForm.disease_symptoms" placeholder="Demam, batuk, tekanan darah tinggi..." class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2 text-sm text-stone-800">
                            </label>
                        </div>
                    </div>

                    <label class="block">
                        <span class="mb-1 block text-xs font-bold text-stone-700">3. Catatan Layanan / Vaksin / Vitamin yang Diberikan</span>
                        <textarea rows="2" x-model="serviceOutcomeForm.service_notes" placeholder="Contoh: Diberikan Imunisasi Polio 2 + Vitamin A biru..." class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-sm text-stone-800"></textarea>
                    </label>
                </div>
                <div class="flex shrink-0 justify-end gap-2 border-t border-stone-100 bg-white px-6 py-4">
                    <button type="button" @click="serviceOutcomeReg = null" class="cursor-pointer rounded-2xl border border-stone-200 bg-white px-4 py-2 text-xs font-bold text-stone-700">Batal</button>
                    <button type="submit" :disabled="submitting" class="cursor-pointer rounded-2xl bg-emerald-600 px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-50" x-text="submitting ? 'Menyimpan...' : 'Simpan Hasil &amp; Tandai Dilayani'"></button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- MODAL DETAIL & UKUR ULANG ANAK STUNTING --}}
    @if ($canViewStunting && $section === 'health_stunting')
    <div x-show="stuntingDetailChild" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/50 p-4 backdrop-blur-xs">
        <div @click.away="stuntingDetailChild = null" class="flex max-h-[88vh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl border border-white/80 bg-white shadow-2xl">
            <div class="flex shrink-0 items-start justify-between gap-4 border-b border-stone-100 px-6 py-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-rose-700">Detail Pemantauan Anak Stunting</p>
                    <h3 class="mt-0.5 text-lg font-bold text-stone-900" x-text="stuntingDetailChild?.name"></h3>
                    <p class="text-xs text-stone-500" x-text="(stuntingDetailChild?.gender_label || '') + ' · Usia ' + (stuntingDetailChild?.age_label || '-') + ' · Lahir ' + (stuntingDetailChild?.birth_date_fmt || '-')"></p>
                </div>
                <button type="button" @click="stuntingDetailChild = null" class="grid h-9 w-9 cursor-pointer place-items-center rounded-xl text-stone-500 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button>
            </div>
            <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-6 py-5 text-sm">
                <div class="grid gap-3 rounded-2xl border border-stone-100 bg-stone-50/70 p-4 sm:grid-cols-2">
                    <div><span class="block text-[11px] font-bold uppercase text-stone-400">Posyandu &amp; Desa</span><p class="mt-0.5 font-semibold text-stone-800" x-text="(stuntingDetailChild?.posyandu_name || '-') + ' · Desa ' + (stuntingDetailChild?.village_name || '-')"></p></div>
                    <div><span class="block text-[11px] font-bold uppercase text-stone-400">Status Gizi WHO</span><p class="mt-0.5 font-bold text-rose-700" x-text="(stuntingDetailChild?.hfa_label || '-') + (stuntingDetailChild?.hfa_z !== null && stuntingDetailChild?.hfa_z !== undefined ? ' (' + stuntingDetailChild.hfa_z + ' SD)' : '')"></p></div>
                    <div><span class="block text-[11px] font-bold uppercase text-stone-400">Ukuran Terakhir</span><p class="mt-0.5 font-semibold text-stone-800" x-text="stuntingDetailChild?.weight_kg ? (stuntingDetailChild.weight_kg + ' kg / ' + stuntingDetailChild.height_cm + ' cm (' + stuntingDetailChild.recorded_at_fmt + ')') : 'Belum ada ukuran'"></p></div>
                    <div><span class="block text-[11px] font-bold uppercase text-stone-400">Status Validasi</span><p class="mt-0.5 font-semibold text-stone-800" x-text="stuntingDetailChild?.record_status_label || '-'"></p></div>
                    <div class="sm:col-span-2"><span class="block text-[11px] font-bold uppercase text-stone-400">Catatan Petugas</span><p class="mt-0.5 text-stone-700" x-text="stuntingDetailChild?.notes || '-'"></p></div>
                </div>

                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-stone-500">Riwayat Pengukuran Tervalidasi</h4>
                    <div class="mt-2 space-y-2">
                        <template x-for="pt in (stuntingDetailChild?.growth_points || [])" :key="pt.date">
                            <div class="flex items-center justify-between rounded-xl border border-stone-100 bg-white px-3.5 py-2.5 text-xs">
                                <div>
                                    <strong class="text-stone-800" x-text="pt.date"></strong>
                                    <span class="ml-2 text-stone-500" x-text="'BB ' + pt.weight_kg + ' kg · TB ' + pt.height_cm + ' cm'"></span>
                                </div>
                                <span class="rounded-full px-2 py-0.5 font-bold" :class="pt.hfa < -2 ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700'" x-text="'Z-Score: ' + pt.hfa + ' SD'"></span>
                            </div>
                        </template>
                        <p x-show="(stuntingDetailChild?.growth_points || []).length === 0" class="rounded-xl bg-stone-50 p-3 text-xs text-stone-500">Belum ada pengukuran tervalidasi.</p>
                    </div>
                </div>
            </div>
            <div class="flex shrink-0 justify-end gap-2 border-t border-stone-100 px-6 py-4">
                <button type="button" @click="stuntingDetailChild = null" class="cursor-pointer rounded-2xl border border-stone-200 bg-white px-4 py-2 text-xs font-bold text-stone-700">Tutup</button>
            </div>
        </div>
    </div>

    {{-- MODAL UKUR ULANG ANAK STUNTING --}}
    <div x-show="childMeasureTarget" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/50 p-4 backdrop-blur-xs">
        <div class="w-full max-w-lg overflow-hidden rounded-3xl border border-white/80 bg-white shadow-2xl">
            <div class="flex items-start justify-between gap-4 border-b border-stone-100 px-6 py-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-emerald-700">Catat Pengukuran Berkala</p>
                    <h3 class="mt-0.5 text-lg font-bold text-stone-900" x-text="childMeasureTarget?.name"></h3>
                </div>
                <button type="button" @click="childMeasureTarget = null" class="grid h-9 w-9 cursor-pointer place-items-center rounded-xl text-stone-500 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button>
            </div>
            <form @submit.prevent="submitChildMeasure()" class="space-y-4 p-6 text-sm">
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="block"><span class="mb-1 block text-xs font-bold text-stone-700">Tanggal Ukur *</span><input type="date" x-model="childMeasureForm.recorded_at" required class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm"></label>
                    <label class="block">
                        <span class="mb-1 block text-xs font-bold text-stone-700">Metode Ukur *</span>
                        <select x-model="childMeasureForm.method" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm">
                            <option value="LENGTH">Telentang (panjang badan)</option>
                            <option value="HEIGHT">Berdiri (tinggi badan)</option>
                        </select>
                    </label>
                    <label class="block"><span class="mb-1 block text-xs font-bold text-stone-700">Berat Badan (kg) *</span><input type="number" step="0.1" x-model="childMeasureForm.weight_kg" required class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm"></label>
                    <label class="block"><span class="mb-1 block text-xs font-bold text-stone-700">Panjang / Tinggi (cm) *</span><input type="number" step="0.1" x-model="childMeasureForm.height_cm" required class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm"></label>
                </div>
                <label class="block"><span class="mb-1 block text-xs font-bold text-stone-700">Catatan Perkembangan</span><textarea rows="2" x-model="childMeasureForm.notes" placeholder="Perkembangan nafsu makan, konsumsi PMT..." class="w-full rounded-xl border border-stone-200 px-3 py-2 text-sm"></textarea></label>
                <div class="flex justify-end gap-2 border-t border-stone-100 pt-4">
                    <button type="button" @click="childMeasureTarget = null" class="cursor-pointer rounded-2xl border border-stone-200 bg-white px-4 py-2 text-xs font-bold text-stone-700">Batal</button>
                    <button type="submit" :disabled="submitting" class="cursor-pointer rounded-2xl bg-emerald-600 px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-50" x-text="submitting ? 'Menyimpan...' : 'Simpan &amp; Hitung Z-Score'"></button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- MODAL DETAIL & HAPUS READ-ONLY (100% Pure JS - 0ms) --}}
    @if ($canViewHealth && in_array($section, ['health_programs', 'health_puskesmas', 'health_diseases', 'health_measurements'], true))
    <div x-show="detailModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/50 p-4 backdrop-blur-xs">
        <div @click.away="detailModal = null" class="w-full max-w-2xl overflow-hidden rounded-3xl border border-white/80 bg-white shadow-2xl">
            <div class="flex items-start justify-between gap-4 border-b border-stone-100 p-5 sm:p-6">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.15em] text-emerald-700" x-text="detailModal?.type === 'disease' ? 'Detail Catatan Penyakit Masyarakat' : 'Detail Kunjungan Puskesmas'"></p>
                    <h3 class="mt-1 text-xl font-bold text-stone-900" x-text="detailModal?.record?.resident_name"></h3>
                    <p class="mt-0.5 text-xs text-stone-500" x-text="'NIK ' + (detailModal?.record?.resident_nik_masked || '-') + ' · ' + (detailModal?.record?.hamlet_name || '-') + ' · Desa ' + (detailModal?.record?.village_name || '-')"></p>
                </div>
                <button type="button" @click="detailModal = null" class="grid h-10 w-10 cursor-pointer place-items-center rounded-xl text-stone-500 hover:bg-stone-100"><x-icon name="close" class="h-5 w-5" /></button>
            </div>

            <div class="max-h-[65vh] overflow-y-auto p-5 text-sm sm:p-6">
                <div x-show="detailModal?.type === 'disease'" class="grid gap-4 rounded-2xl border border-stone-100 bg-stone-50/70 p-4 sm:grid-cols-2">
                    <div><span class="block text-xs font-bold uppercase text-stone-400">Penyakit</span><p class="mt-1 font-bold text-stone-900" x-text="detailModal?.record?.disease_name"></p></div>
                    <div><span class="block text-xs font-bold uppercase text-stone-400">Kategori &amp; Keparahan</span><p class="mt-1 font-semibold text-stone-800" x-text="(detailModal?.record?.disease_category_label || '') + ' · ' + (detailModal?.record?.severity_label || '')"></p></div>
                    <div><span class="block text-xs font-bold uppercase text-stone-400">Status</span><p class="mt-1 font-bold text-emerald-700" x-text="detailModal?.record?.status_label"></p></div>
                    <div><span class="block text-xs font-bold uppercase text-stone-400">Faskes Pemeriksa</span><p class="mt-1 font-semibold text-stone-800" x-text="detailModal?.record?.resolved_facility"></p></div>
                    <div><span class="block text-xs font-bold uppercase text-stone-400">Tanggal Diagnosa</span><p class="mt-1 font-semibold text-stone-800" x-text="detailModal?.record?.diagnosed_at_fmt"></p></div>
                    <div><span class="block text-xs font-bold uppercase text-stone-400">Tanggal Sembuh</span><p class="mt-1 font-semibold text-stone-800" x-text="detailModal?.record?.recovered_at_fmt"></p></div>
                    <div class="sm:col-span-2"><span class="block text-xs font-bold uppercase text-stone-400">Gejala</span><p class="mt-1 text-stone-700" x-text="detailModal?.record?.symptoms || '-'"></p></div>
                    <div class="sm:col-span-2"><span class="block text-xs font-bold uppercase text-stone-400">Catatan Pengobatan</span><p class="mt-1 text-stone-700" x-text="detailModal?.record?.treatment_notes || '-'"></p></div>
                </div>

                <div x-show="detailModal?.type === 'visit'" class="grid gap-4 rounded-2xl border border-stone-100 bg-stone-50/70 p-4 sm:grid-cols-2">
                    <div><span class="block text-xs font-bold uppercase text-stone-400">Faskes</span><p class="mt-1 font-bold text-stone-900" x-text="detailModal?.record?.resolved_facility"></p></div>
                    <div><span class="block text-xs font-bold uppercase text-stone-400">Unit &amp; Tanggal</span><p class="mt-1 font-semibold text-stone-800" x-text="(detailModal?.record?.service_unit_label || '') + ' · ' + (detailModal?.record?.visit_date_fmt || '')"></p></div>
                    <div><span class="block text-xs font-bold uppercase text-stone-400">Pembiayaan</span><p class="mt-1 font-semibold text-stone-800" x-text="detailModal?.record?.funding_type_label"></p></div>
                    <div><span class="block text-xs font-bold uppercase text-stone-400">Tanda Vital</span><p class="mt-1 font-semibold text-stone-800" x-text="'TD ' + (detailModal?.record?.blood_pressure || '-') + ' · Suhu ' + (detailModal?.record?.body_temperature_c ? detailModal.record.body_temperature_c + '°C' : '-')"></p></div>
                    <div><span class="block text-xs font-bold uppercase text-stone-400">Rujukan</span><p class="mt-1 font-bold text-sky-700" x-text="(detailModal?.record?.referral_status_label || '') + (detailModal?.record?.referral_target ? ' (' + detailModal.record.referral_target + ')' : '')"></p></div>
                    <div><span class="block text-xs font-bold uppercase text-stone-400">Petugas</span><p class="mt-1 font-semibold text-stone-800" x-text="detailModal?.record?.officer_name || '-'"></p></div>
                    <div class="sm:col-span-2"><span class="block text-xs font-bold uppercase text-stone-400">Keluhan Utama</span><p class="mt-1 text-stone-700" x-text="detailModal?.record?.complaint || '-'"></p></div>
                    <div class="sm:col-span-2"><span class="block text-xs font-bold uppercase text-stone-400">Diagnosa &amp; Tindakan</span><p class="mt-1 text-stone-700" x-text="(detailModal?.record?.diagnosis || '-') + ' — ' + (detailModal?.record?.treatment || '-')"></p></div>
                </div>
            </div>

            <div class="flex justify-end border-t border-stone-100 p-5">
                <button type="button" @click="detailModal = null" class="cursor-pointer rounded-2xl border border-stone-200 bg-white px-4 py-2 text-xs font-bold text-stone-700 hover:bg-stone-50">Tutup</button>
            </div>
        </div>
    </div>

    {{-- MODAL KONFIRMASI HAPUS (100% Pure JS sampai klik Ya, Hapus) --}}
    <div x-show="deleteModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/50 p-4 backdrop-blur-xs">
        <div @click.away="deleteModal = null" class="w-full max-w-md rounded-3xl border border-white/80 bg-white p-6 shadow-2xl">
            <div class="flex items-start gap-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-rose-50 text-rose-600"><x-icon name="alert" class="h-5 w-5" /></span>
                <div>
                    <h3 class="text-base font-bold text-stone-900">Hapus Catatan Kesehatan?</h3>
                    <p class="mt-1 text-sm text-stone-500">Anda yakin ingin menghapus catatan <strong x-text="deleteModal?.label"></strong>?</p>
                </div>
            </div>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="deleteModal = null" class="cursor-pointer rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-bold text-stone-700 hover:bg-stone-50">Batal</button>
                <button type="button" @click="executeDelete()" :disabled="submitting" class="cursor-pointer rounded-xl bg-rose-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-rose-700 disabled:opacity-50" x-text="submitting ? 'Menghapus...' : 'Ya, Hapus'"></button>
            </div>
        </div>
    </div>
    @endif
</div>
