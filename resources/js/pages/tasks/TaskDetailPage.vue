<template>
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <button @click="$router.back()" class="text-gray-400 hover:text-gray-600">
                    <ArrowLeftIcon class="w-5 h-5" />
                </button>
                <h2 class="text-xl font-bold text-gray-900">Detail Task</h2>
            </div>
            <div class="flex items-center gap-2">
                <button 
                    @click="toggleWatchStatus" 
                    :class="['btn-sm flex items-center gap-1.5 transition-all duration-150', task?.is_watching ? 'bg-primary-50 border border-primary-200 text-primary-700 font-semibold shadow-sm rounded-lg' : 'btn-secondary rounded-lg']"
                >
                    <BellIcon class="w-4 h-4" :class="task?.is_watching ? 'fill-primary-600 stroke-primary-600 text-primary-600' : 'text-gray-500'" />
                    {{ task?.is_watching ? 'Diikuti' : 'Ikuti Task' }}
                </button>
            </div>
        </div>

        <div v-if="loading" class="card p-8 text-center">
            <div class="w-8 h-8 border-2 border-primary-500 border-t-transparent rounded-full animate-spin mx-auto"></div>
        </div>

        <div v-else-if="task" class="space-y-4">
            <div class="card p-6">
                <div class="flex flex-wrap items-center gap-2 mb-3">
                    <span :class="statusClass(task.status)">{{ statusLabel(task.status) }}</span>
                    <span :class="priorityClass(task.priority)">{{ task.priority }}</span>
                    <span v-if="task.is_overdue" class="badge bg-red-100 text-red-700">Overdue</span>
                </div>
                <h1 class="text-2xl font-bold text-gray-900 mb-4">{{ task.title }}</h1>

                <div class="grid grid-cols-2 md:grid-cols-5 gap-4 text-sm mb-5">
                    <div>
                        <p class="text-gray-400 mb-1">Dibuat oleh</p>
                        <p class="font-medium text-gray-800">{{ task.creator?.name }}</p>
                    </div>
                    <div>
                        <p class="text-gray-400 mb-1">Ditugaskan ke</p>
                        <div class="flex items-center gap-2">
                            <img v-if="task.assignee" :src="task.assignee.avatar_url" class="w-5 h-5 rounded-full" />
                            <p class="font-medium text-gray-800">{{ task.assignee?.name || '—' }}</p>
                        </div>
                    </div>
                    <div>
                        <p class="text-gray-400 mb-1">Sprint / Milestone</p>
                        <div class="flex items-center gap-1">
                            <span class="font-medium text-gray-800 truncate max-w-[120px]" :title="task.sprint?.name || 'Belum diatur'">
                                {{ task.sprint?.name || '—' }}
                            </span>
                            <button @click="showSprintModal = true" class="text-primary-500 hover:text-primary-600 p-0.5 ml-1 transition-all" title="Ubah Sprint">
                                <PencilSquareIcon class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                    <div>
                        <p class="text-gray-400 mb-1">Deadline</p>
                        <p :class="['font-medium', task.is_overdue ? 'text-red-600' : 'text-gray-800']">
                            {{ task.deadline ? formatDate(task.deadline) : '—' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-gray-400 mb-1">Estimasi Kerja</p>
                        <p class="font-medium text-gray-800">{{ task.estimated_hours ? task.estimated_hours + ' jam' : '—' }}</p>
                    </div>
                </div>

                <div v-if="task.description" class="bg-gray-50 rounded-lg p-4 mb-6">
                    <p class="text-sm text-gray-700 whitespace-pre-wrap">{{ task.description }}</p>
                </div>

                <!-- Custom Fields Section -->
                <div v-if="task.custom_fields && task.custom_fields.length" class="mt-6 border-t border-gray-100 pt-6">
                    <h3 class="font-semibold text-gray-900 mb-3 flex items-center gap-2">
                        <PencilSquareIcon class="w-5 h-5 text-gray-500" /> Kolom Kustom (Custom Fields)
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-gray-50 p-4 rounded-xl border border-gray-100">
                        <div v-for="cf in task.custom_fields" :key="cf.id" class="space-y-1">
                            <label class="block text-xs font-semibold text-gray-500 uppercase">{{ cf.name }}</label>
                            <!-- Text input -->
                            <input 
                                v-if="cf.type === 'text'" 
                                v-model="customFieldValuesForm[cf.id]" 
                                type="text" 
                                class="form-input text-xs py-1 px-2.5 bg-white" 
                                placeholder="Masukkan teks..." 
                                @change="saveCustomFields"
                            />
                            <!-- Number input -->
                            <input 
                                v-else-if="cf.type === 'number'" 
                                v-model="customFieldValuesForm[cf.id]" 
                                type="number" 
                                class="form-input text-xs py-1 px-2.5 bg-white" 
                                placeholder="Masukkan angka..." 
                                @change="saveCustomFields"
                            />
                            <!-- Select dropdown -->
                            <select 
                                v-else-if="cf.type === 'select'" 
                                v-model="customFieldValuesForm[cf.id]" 
                                class="form-input text-xs py-1 px-2 bg-white" 
                                @change="saveCustomFields"
                            >
                                <option value="">— Pilih opsi —</option>
                                <option v-for="opt in cf.options" :key="opt" :value="opt">{{ opt }}</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Dependencies Section -->
                <div class="mt-6 border-t border-gray-100 pt-6">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="font-semibold text-gray-900 flex items-center gap-2">
                            <ArrowPathIcon class="w-5 h-5 text-gray-500" /> Ketergantungan Tugas (Dependencies)
                        </h3>
                    </div>

                    <!-- List dependencies -->
                    <div class="space-y-2 mb-3">
                        <div v-for="dep in task.dependencies" :key="dep.id" class="flex items-center justify-between text-xs bg-white border border-gray-100 rounded-xl p-3 shadow-sm">
                            <div class="flex items-center gap-2 min-w-0">
                                <span :class="['w-2 h-2 rounded-full', dep.status === 'done' ? 'bg-green-500' : 'bg-orange-500']"></span>
                                <RouterLink :to="`/tasks/${dep.id}`" class="font-semibold text-gray-800 hover:underline truncate">{{ dep.title }}</RouterLink>
                                <span :class="dep.status === 'done' ? 'text-green-600 font-bold bg-green-50 px-1.5 py-0.5 rounded text-[10px]' : 'text-orange-600 font-bold bg-orange-50 px-1.5 py-0.5 rounded text-[10px]'">
                                    {{ dep.status === 'done' ? 'Selesai' : 'Belum Selesai' }}
                                </span>
                            </div>
                            <button @click="deleteDependency(dep.id)" class="text-gray-400 hover:text-red-600 p-0.5 rounded hover:bg-gray-100 transition-colors">
                                <TrashIcon class="w-4 h-4" />
                            </button>
                        </div>
                        <p v-if="!task.dependencies?.length" class="text-xs text-gray-400 py-1.5">Tidak ada tugas prasyarat yang memblokir task ini.</p>
                    </div>

                    <!-- Add Dependency form -->
                    <div class="flex gap-2">
                        <select v-model="newDependencyId" class="form-input text-xs py-1.5 flex-1 bg-white">
                            <option :value="null">— Tambah Ketergantungan Tugas —</option>
                            <option v-for="t in otherTasksList" :key="t.id" :value="t.id" :disabled="t.id === task.id || isAlreadyDependency(t.id)">
                                {{ t.title }} ({{ t.status }})
                            </option>
                        </select>
                        <button 
                            @click="addDependency" 
                            :disabled="!newDependencyId"
                            class="btn-primary btn-sm rounded-lg py-1 px-3"
                        >
                            Tambah
                        </button>
                    </div>
                </div>

                <!-- Time Tracking Section -->
                <div class="mt-6 border-t border-gray-100 pt-6">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="font-semibold text-gray-900 flex items-center gap-2">
                            <ClockIcon class="w-5 h-5 text-gray-500" /> Waktu Pengerjaan
                        </h3>
                        <span class="text-xs text-gray-500 bg-gray-100 px-2 py-1 rounded">
                            Estimasi: {{ task.estimated_hours || 0 }}j | Aktual: {{ task.actual_hours || 0 }}j
                        </span>
                    </div>

                    <div class="flex flex-col md:flex-row md:items-center gap-4 bg-gray-50 rounded-2xl p-4 border border-gray-100 shadow-inner">
                        <!-- Timer controls -->
                        <div class="flex items-center gap-2 shrink-0">
                            <button v-if="!activeTimer" @click="startTaskTimer" class="btn-sm bg-green-600 hover:bg-green-700 text-white flex items-center gap-1.5 rounded-lg shadow-sm font-semibold transition-all">
                                <PlayIcon class="w-4 h-4" /> Mulai Timer
                            </button>
                            <div v-else class="flex items-center gap-2">
                                <span class="text-xs font-bold text-orange-600 animate-pulse bg-orange-100 border border-orange-200 px-2 py-1 rounded-lg flex items-center gap-1.5">
                                    <span class="w-2 h-2 bg-orange-600 rounded-full animate-ping"></span> Kerja Berjalan...
                                </span>
                                <button @click="showStopTimerModal = true" class="btn-sm bg-red-600 hover:bg-red-700 text-white flex items-center gap-1.5 rounded-lg shadow-sm font-semibold transition-all">
                                    <StopIcon class="w-4 h-4" /> Stop Timer
                                </button>
                            </div>
                            <button @click="showManualLogModal = true" class="btn-sm bg-white hover:bg-gray-100 text-gray-700 border border-gray-200 flex items-center gap-1.5 rounded-lg shadow-sm transition-all">
                                <ClockIcon class="w-4 h-4 text-gray-500" /> Catat Manual
                            </button>
                        </div>
                        <!-- Progress bar -->
                        <div class="flex-1 w-full">
                            <div class="w-full bg-gray-200 h-2.5 rounded-full overflow-hidden shadow-inner">
                                <div class="bg-primary-500 h-full transition-all" :style="{ width: Math.min(100, ((task.actual_hours || 0) / (task.estimated_hours || 1)) * 100) + '%' }"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Time logs list -->
                    <div v-if="timeLogs.length" class="mt-4 space-y-2 max-h-[200px] overflow-y-auto pr-1">
                        <div v-for="log in timeLogs" :key="log.id" class="flex items-center justify-between text-xs bg-white border border-gray-100 rounded-xl p-3 shadow-sm hover:border-gray-200 transition-all">
                            <div class="flex items-center gap-2">
                                <img v-if="log.user" :src="log.user.avatar_url" class="w-5 h-5 rounded-full" />
                                <span class="font-semibold text-gray-800">{{ log.user?.name }}</span>
                                <span class="text-gray-300">·</span>
                                <span class="text-gray-500">{{ log.description || 'Auto logged via timer' }}</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-gray-400">{{ formatDate(log.date) }}</span>
                                <span class="font-semibold text-primary-700 bg-primary-50 border border-primary-100 px-2 py-0.5 rounded">{{ log.hours }} jam</span>
                                <button @click="deleteTaskTimeLog(log.id)" class="text-gray-400 hover:text-red-600 transition-all">
                                    <TrashIcon class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Checklist / Subtasks -->
            <div class="card p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-gray-900 flex items-center gap-2">
                        <ClipboardDocumentCheckIcon class="w-5 h-5 text-gray-500" /> Subtask & Checklist
                    </h3>
                    <span class="text-xs text-gray-500 bg-gray-100 px-2 py-1 rounded">
                        Progress: {{ checklistCompletedCount }} / {{ checklistItems.length }} selesai
                    </span>
                </div>

                <!-- Add item input -->
                <div class="flex gap-2 mb-4">
                    <input
                        v-model="newChecklistTitle"
                        type="text"
                        class="form-input text-sm flex-1"
                        placeholder="Tambah sub-tugas baru... (Tekan Enter)"
                        @keydown.enter="addChecklistItem"
                    />
                    <button
                        @click="addChecklistItem"
                        :disabled="!newChecklistTitle.trim() || addingChecklistItem"
                        class="btn-primary btn-sm rounded-lg shrink-0"
                    >
                        Tambah
                    </button>
                </div>

                <!-- Progress bar -->
                <div v-if="checklistItems.length" class="mb-4">
                    <div class="w-full bg-gray-200 h-1.5 rounded-full overflow-hidden shadow-inner">
                        <div class="bg-green-500 h-full transition-all duration-300" :style="{ width: checklistProgress + '%' }"></div>
                    </div>
                </div>

                <!-- Checklist items list -->
                <div class="space-y-2 max-h-[300px] overflow-y-auto pr-1">
                    <div
                        v-for="item in checklistItems"
                        :key="item.id"
                        class="flex items-center justify-between gap-3 p-3 rounded-xl border border-gray-100 hover:border-gray-200 bg-gray-50/50 hover:bg-white hover:shadow-sm transition-all"
                    >
                        <div class="flex items-center gap-3 flex-1 min-w-0">
                            <input
                                type="checkbox"
                                :checked="item.is_completed"
                                @change="toggleChecklistItem(item)"
                                class="w-4.5 h-4.5 text-primary-600 border-gray-300 rounded focus:ring-primary-500 cursor-pointer"
                            />
                            <!-- Title or edit input -->
                            <input
                                v-if="editingChecklistId === item.id"
                                v-model="editingChecklistTitle"
                                type="text"
                                class="form-input py-0.5 px-2 text-sm flex-1"
                                @blur="saveChecklistTitle(item)"
                                @keydown.enter="saveChecklistTitle(item)"
                                @keydown.esc="editingChecklistId = null"
                                v-focus
                            />
                            <span
                                v-else
                                @click="startEditChecklist(item)"
                                :class="['text-sm cursor-pointer select-none truncate flex-1', item.is_completed ? 'line-through text-gray-400' : 'text-gray-700 hover:text-gray-900']"
                                title="Klik untuk mengedit"
                            >
                                {{ item.title }}
                            </span>
                        </div>
                        <button
                            @click="deleteChecklistItem(item.id)"
                            class="text-gray-400 hover:text-red-600 p-1 rounded-md hover:bg-gray-100 transition-all shrink-0"
                        >
                            <TrashIcon class="w-4 h-4" />
                        </button>
                    </div>
                    <p v-if="!checklistItems.length" class="text-sm text-gray-400 text-center py-4">Belum ada daftar checklist</p>
                </div>
            </div>

            <!-- Attachments -->
            <div class="card p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-gray-900 flex items-center gap-2">
                        <PaperClipIcon class="w-5 h-5 text-gray-500" /> Lampiran ({{ task.attachments?.length || 0 }})
                    </h3>
                    <label class="btn-sm bg-primary-600 hover:bg-primary-700 text-white flex items-center gap-1.5 rounded-lg cursor-pointer shadow-sm transition-all">
                        <ArrowUpTrayIcon class="w-4 h-4" /> Upload File
                        <input type="file" multiple class="hidden" @change="handleFileUpload" />
                    </label>
                </div>

                <div v-if="uploadingFiles" class="flex items-center gap-2 text-xs text-primary-600 bg-primary-50 border border-primary-100 rounded-lg p-3 mb-3 animate-pulse">
                    <ArrowPathIcon class="w-4 h-4 animate-spin" /> Mengunggah berkas lampiran...
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div v-for="attachment in task.attachments" :key="attachment.id" class="flex items-center justify-between border border-gray-100 rounded-xl p-3 bg-gray-50 hover:bg-white hover:shadow-sm transition-all">
                        <div class="flex items-center gap-3 min-w-0">
                            <DocumentIcon class="w-5 h-5 text-gray-400 shrink-0" />
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-gray-800 truncate" :title="attachment.filename">{{ attachment.filename }}</p>
                                <p class="text-[10px] text-gray-400">{{ attachment.formatted_size }} · {{ attachment.uploader }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a :href="attachment.url" download class="text-gray-400 hover:text-primary-600 p-1 rounded-md hover:bg-gray-100 transition-all">
                                <ArrowDownTrayIcon class="w-4 h-4" />
                            </a>
                            <button @click="deleteTaskAttachment(attachment.id)" class="text-gray-400 hover:text-red-600 p-1 rounded-md hover:bg-gray-100 transition-all">
                                <TrashIcon class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                    <p v-if="!task.attachments?.length" class="text-sm text-gray-400 text-center py-4 col-span-2">Belum ada file lampiran</p>
                </div>
            </div>

            <!-- Comments -->
            <div class="card p-6">
                <h3 class="font-semibold text-gray-900 mb-4">Komentar ({{ task.comments?.length || 0 }})</h3>

                <div class="flex gap-3 mb-6">
                    <img :src="authStore.user?.avatar_url" class="w-8 h-8 rounded-full shrink-0" />
                    <div class="flex-1">
                        <textarea
                            v-model="newComment"
                            class="form-input resize-none"
                            rows="3"
                            placeholder="Tulis komentar... (Ctrl+Enter untuk kirim)"
                            @keydown.ctrl.enter="addComment"
                        ></textarea>
                        <div class="flex justify-end mt-2">
                            <button @click="addComment" :disabled="!newComment.trim() || addingComment" class="btn-primary btn-sm rounded-lg">
                                {{ addingComment ? 'Mengirim...' : 'Kirim Komentar' }}
                            </button>
                        </div>
                    </div>
                </div>

                <div class="space-y-4">
                    <div v-for="comment in task.comments" :key="comment.id" class="flex gap-3">
                        <img :src="comment.user.avatar_url" class="w-8 h-8 rounded-full shrink-0 mt-0.5" />
                        <div class="flex-1 bg-gray-50 rounded-xl px-4 py-3 border border-gray-100 relative group">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="text-sm font-semibold text-gray-900">{{ comment.user.name }}</span>
                                <span class="text-xs text-gray-400 flex items-center gap-2">
                                    {{ formatRelative(comment.created_at) }}
                                    <button v-if="comment.user.id === authStore.user?.id" @click="deleteComment(comment.id)" class="text-gray-400 hover:text-red-600 opacity-0 group-hover:opacity-100 transition-all">
                                        <TrashIcon class="w-3.5 h-3.5" />
                                    </button>
                                </span>
                            </div>
                            <p class="text-sm text-gray-700 whitespace-pre-wrap">{{ comment.content }}</p>
                        </div>
                    </div>
                    <p v-if="!task.comments?.length" class="text-sm text-gray-400 text-center py-4">Belum ada komentar</p>
                </div>
            </div>

            <!-- Activity Logs -->
            <div class="card p-6">
                <h3 class="font-semibold text-gray-900 mb-4 flex items-center gap-2">
                    <ListBulletIcon class="w-5 h-5 text-gray-500" /> Log Aktivitas Task
                </h3>
                <div class="space-y-4 relative before:absolute before:left-[11px] before:top-2 before:bottom-2 before:w-0.5 before:bg-gray-100 max-h-[300px] overflow-y-auto pr-1">
                    <div v-for="act in activities" :key="act.id" class="flex gap-4 relative">
                        <div class="w-6 h-6 rounded-full bg-white border-2 border-primary-500 flex items-center justify-center shrink-0 z-10">
                            <div class="w-2 h-2 rounded-full bg-primary-500"></div>
                        </div>
                        <div class="flex-1 bg-gray-50 border border-gray-100 rounded-xl p-3 shadow-sm text-xs">
                            <div class="flex justify-between items-center mb-1">
                                <span class="font-semibold text-gray-800">{{ act.causer?.name || 'Sistem' }}</span>
                                <span class="text-gray-400 text-[10px]">{{ formatRelative(act.created_at) }}</span>
                            </div>
                            <p class="text-gray-600">
                                Event: <span class="font-bold text-gray-800 uppercase">{{ act.event }}</span>
                            </p>
                            <!-- Detail changes -->
                            <div v-if="Object.keys(act.changes).length" class="mt-2 space-y-1 border-t border-gray-200 pt-2 text-[11px] text-gray-500">
                                <div v-for="(change, field) in act.changes" :key="field">
                                    <span class="font-semibold text-gray-700 capitalize">{{ field }}</span>:
                                    <span class="line-through text-red-500">{{ change.old !== null ? change.old : 'kosong' }}</span>
                                    <span> → </span>
                                    <span class="text-green-600 font-semibold">{{ change.new }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <p v-if="!activities.length" class="text-sm text-gray-400 text-center py-4">Belum ada riwayat aktivitas</p>
                </div>
            </div>
        </div>

        <!-- Modals -->

        <!-- Modal Manual Log -->
        <div v-if="showManualLogModal" class="fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-50">
            <div class="bg-white rounded-2xl p-6 w-full max-w-md shadow-xl border border-gray-100">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Catat Waktu Manual</h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Durasi Kerja (Jam)</label>
                        <input type="number" step="0.01" min="0.01" max="24" v-model="manualLogForm.hours" class="form-input" placeholder="Contoh: 1.5" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Tanggal</label>
                        <input type="date" v-model="manualLogForm.date" class="form-input" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Keterangan Pekerjaan</label>
                        <textarea v-model="manualLogForm.description" rows="3" class="form-input resize-none animate-none" placeholder="Tulis apa saja yang dikerjakan..."></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 mt-6">
                    <button @click="showManualLogModal = false" class="btn-sm bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg">Batal</button>
                    <button @click="saveManualLog" :disabled="!manualLogForm.hours || savingManualLog" class="btn-sm btn-primary rounded-lg">
                        {{ savingManualLog ? 'Menyimpan...' : 'Simpan Log' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Stop Timer -->
        <div v-if="showStopTimerModal" class="fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-50">
            <div class="bg-white rounded-2xl p-6 w-full max-w-md shadow-xl border border-gray-100">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Hentikan Timer</h3>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Keterangan Pekerjaan</label>
                    <textarea v-model="stopTimerForm.description" rows="3" class="form-input resize-none" placeholder="Apa yang Anda selesaikan selama timer berjalan?"></textarea>
                </div>
                <div class="flex justify-end gap-2 mt-6">
                    <button @click="showStopTimerModal = false" class="btn-sm bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg">Batal</button>
                    <button @click="stopTaskTimer" :disabled="stoppingTimer" class="btn-sm bg-red-600 hover:bg-red-700 text-white rounded-lg shadow-sm">
                        {{ stoppingTimer ? 'Menghentikan...' : 'Stop Timer' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Sprint Selection -->
        <div v-if="showSprintModal" class="fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-50">
            <div class="bg-white rounded-2xl p-6 w-full max-w-md shadow-xl border border-gray-100">
                <h3 class="text-lg font-bold text-gray-900 mb-4">Pilih Sprint / Milestone</h3>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Pilih Sprint</label>
                    <select v-model="selectedSprintId" class="form-input">
                        <option :value="null">Tidak ada Sprint (—)</option>
                        <option v-for="sprint in sprintsList" :key="sprint.id" :value="sprint.id">
                            {{ sprint.name }} ({{ sprint.status }})
                        </option>
                    </select>
                </div>
                <div class="flex justify-end gap-2 mt-6">
                    <button @click="showSprintModal = false" class="btn-sm bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg">Batal</button>
                    <button @click="updateTaskSprint" :disabled="updatingSprint" class="btn-sm btn-primary rounded-lg">
                        {{ updatingSprint ? 'Menyimpan...' : 'Simpan Pilihan' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted, computed, reactive } from 'vue';
import { useRoute } from 'vue-router';
import {
    ArrowLeftIcon,
    PlayIcon,
    StopIcon,
    ClockIcon,
    TrashIcon,
    PaperClipIcon,
    ArrowUpTrayIcon,
    DocumentIcon,
    ArrowDownTrayIcon,
    ListBulletIcon,
    PencilSquareIcon,
    ArrowPathIcon,
    ClipboardDocumentCheckIcon,
    BellIcon
} from '@heroicons/vue/24/outline';
import { useTaskStore } from '@/stores/tasks';
import { useAuthStore } from '@/stores/auth';

const route = useRoute();
const taskStore = useTaskStore();
const authStore = useAuthStore();

const task = ref(null);
const loading = ref(true);
const newComment = ref('');
const addingComment = ref(false);

// Sprints
const sprintsList = ref([]);
const selectedSprintId = ref(null);
const updatingSprint = ref(false);
const showSprintModal = ref(false);

// Time Logs & Timers
const timeLogs = ref([]);
const activeTimer = ref(null);
const showManualLogModal = ref(false);
const showStopTimerModal = ref(false);
const savingManualLog = ref(false);
const stoppingTimer = ref(false);
const manualLogForm = ref({ hours: '', description: '', date: new Date().toISOString().substr(0, 10) });
const stopTimerForm = ref({ description: '' });

// Activities & Attachments
const activities = ref([]);
const uploadingFiles = ref(false);

// Checklist & Subtasks
const checklistItems = ref([]);
const newChecklistTitle = ref('');
const addingChecklistItem = ref(false);
const editingChecklistId = ref(null);
const editingChecklistTitle = ref('');

const checklistCompletedCount = computed(() => checklistItems.value.filter(item => item.is_completed).length);
const checklistProgress = computed(() => checklistItems.value.length ? Math.round((checklistCompletedCount.value / checklistItems.value.length) * 100) : 0);

// Focus directive helper
const vFocus = {
    mounted: (el) => el.focus(),
};

// Watchers, Dependencies, and Custom Fields States
const otherTasksList = ref([]);
const newDependencyId = ref(null);
const customFieldValuesForm = ref({});

onMounted(async () => {
    try {
        const taskId = parseInt(route.params.id);
        task.value = await taskStore.fetchTask(taskId);
        selectedSprintId.value = task.value.sprint_id;

        // Initialize custom field values form
        if (task.value.custom_fields) {
            task.value.custom_fields.forEach(f => {
                customFieldValuesForm.value[f.id] = f.value || '';
            });
        }
        
        // Fetch other tasks for dependencies select
        try {
            const resp = await taskStore.fetchTasks(task.value.project_id, { limit: 100 });
            otherTasksList.value = resp.data || [];
        } catch (err) {
            console.error('Failed to load other project tasks', err);
        }
        
        await Promise.all([
            loadTimeLogs(),
            loadActivities(),
            loadSprints(),
            loadChecklistItems()
        ]);
    } catch (e) {
        console.error('Failed to load page data', e);
    } finally {
        loading.value = false;
    }
});

async function loadTimeLogs() {
    try {
        const logs = await taskStore.fetchTimeLogs(task.value.id);
        timeLogs.value = logs;
        // Cari timer aktif milik user ini
        activeTimer.value = logs.find(log => log.is_running && log.user?.id === authStore.user?.id) || null;
    } catch (e) {
        console.error('Gagal mengambil data log waktu', e);
    }
}

async function loadActivities() {
    try {
        activities.value = await taskStore.fetchTaskActivities(task.value.id);
    } catch (e) {
        console.error('Gagal mengambil aktivitas', e);
    }
}

async function loadSprints() {
    try {
        sprintsList.value = await taskStore.fetchSprints(task.value.project_id);
    } catch (e) {
        console.error('Gagal mengambil data sprint', e);
    }
}

async function startTaskTimer() {
    try {
        await taskStore.startTimer(task.value.id);
        await loadTimeLogs();
        await loadActivities();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memulai timer');
    }
}

async function stopTaskTimer() {
    stoppingTimer.value = true;
    try {
        await taskStore.stopTimer(task.value.id, { description: stopTimerForm.value.description });
        showStopTimerModal.value = false;
        stopTimerForm.value.description = '';
        
        // Segarkan data task, log waktu, dan aktivitas
        task.value = await taskStore.fetchTask(task.value.id);
        await loadTimeLogs();
        await loadActivities();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menghentikan timer');
    } finally {
        stoppingTimer.value = false;
    }
}

async function saveManualLog() {
    savingManualLog.value = true;
    try {
        await taskStore.logTime(task.value.id, manualLogForm.value);
        showManualLogModal.value = false;
        manualLogForm.value = { hours: '', description: '', date: new Date().toISOString().substr(0, 10) };
        
        task.value = await taskStore.fetchTask(task.value.id);
        await loadTimeLogs();
        await loadActivities();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menyimpan log waktu');
    } finally {
        savingManualLog.value = false;
    }
}

async function deleteTaskTimeLog(logId) {
    if (!confirm('Hapus log waktu ini?')) return;
    try {
        await taskStore.deleteTimeLog(task.value.id, logId);
        task.value = await taskStore.fetchTask(task.value.id);
        await loadTimeLogs();
        await loadActivities();
    } catch (e) {
        alert('Gagal menghapus log waktu');
    }
}

async function updateTaskSprint() {
    updatingSprint.value = true;
    try {
        const updated = await taskStore.updateTask(task.value.id, { sprint_id: selectedSprintId.value });
        task.value = updated;
        showSprintModal.value = false;
        await loadActivities();
    } catch (e) {
        alert('Gagal memperbarui Sprint');
    } finally {
        updatingSprint.value = false;
    }
}

async function handleFileUpload(event) {
    const files = event.target.files;
    if (!files.length) return;
    
    const formData = new FormData();
    for (let i = 0; i < files.length; i++) {
        formData.append('files[]', files[i]);
    }
    formData.append('file', files[0]);

    uploadingFiles.value = true;
    try {
        await taskStore.uploadAttachments(task.value.id, formData);
        task.value = await taskStore.fetchTask(task.value.id);
        await loadActivities();
    } catch (e) {
        alert('Gagal mengupload lampiran');
    } finally {
        uploadingFiles.value = false;
    }
}

async function deleteTaskAttachment(attachmentId) {
    if (!confirm('Hapus lampiran ini?')) return;
    try {
        await taskStore.deleteAttachment(task.value.id, attachmentId);
        task.value = await taskStore.fetchTask(task.value.id);
        await loadActivities();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menghapus lampiran');
    }
}

async function addComment() {
    if (!newComment.value.trim()) return;
    addingComment.value = true;
    try {
        const comment = await taskStore.addComment(task.value.id, { content: newComment.value });
        task.value.comments = task.value.comments || [];
        task.value.comments.push(comment);
        newComment.value = '';
        await loadActivities();
    } finally {
        addingComment.value = false;
    }
}

async function deleteComment(commentId) {
    if (!confirm('Hapus komentar ini?')) return;
    try {
        await taskStore.deleteComment(task.value.id, commentId);
        task.value.comments = task.value.comments.filter(c => c.id !== commentId);
        await loadActivities();
    } catch (e) {
        alert('Gagal menghapus komentar');
    }
}

// Checklist Methods
async function loadChecklistItems() {
    try {
        checklistItems.value = await taskStore.fetchChecklistItems(task.value.id);
    } catch (e) {
        console.error('Failed to load checklist items', e);
    }
}
async function addChecklistItem() {
    if (!newChecklistTitle.value.trim()) return;
    addingChecklistItem.value = true;
    try {
        const newItem = await taskStore.createChecklistItem(task.value.id, { title: newChecklistTitle.value });
        checklistItems.value.push(newItem);
        newChecklistTitle.value = '';
        task.value = await taskStore.fetchTask(task.value.id);
    } catch (e) {
        alert('Gagal menambah item checklist');
    } finally {
        addingChecklistItem.value = false;
    }
}
async function toggleChecklistItem(item) {
    try {
        const updated = await taskStore.updateChecklistItem(task.value.id, item.id, { is_completed: !item.is_completed });
        const index = checklistItems.value.findIndex(i => i.id === item.id);
        if (index !== -1) checklistItems.value[index] = updated;
        task.value = await taskStore.fetchTask(task.value.id);
    } catch (e) {
        alert('Gagal memperbarui status checklist');
    }
}
function startEditChecklist(item) {
    editingChecklistId.value = item.id;
    editingChecklistTitle.value = item.title;
}
async function saveChecklistTitle(item) {
    if (!editingChecklistTitle.value.trim()) {
        editingChecklistId.value = null;
        return;
    }
    if (editingChecklistTitle.value === item.title) {
        editingChecklistId.value = null;
        return;
    }
    try {
        const updated = await taskStore.updateChecklistItem(task.value.id, item.id, { title: editingChecklistTitle.value });
        const index = checklistItems.value.findIndex(i => i.id === item.id);
        if (index !== -1) checklistItems.value[index] = updated;
        editingChecklistId.value = null;
    } catch (e) {
        alert('Gagal memperbarui judul checklist');
    }
}
async function deleteChecklistItem(itemId) {
    if (!confirm('Hapus item checklist ini?')) return;
    try {
        await taskStore.deleteChecklistItem(task.value.id, itemId);
        checklistItems.value = checklistItems.value.filter(i => i.id !== itemId);
        task.value = await taskStore.fetchTask(task.value.id);
    } catch (e) {
        alert('Gagal menghapus item checklist');
    }
}

// Watchers Actions
async function toggleWatchStatus() {
    try {
        const resp = await taskStore.toggleWatch(task.value.id);
        task.value.is_watching = resp.is_watching;
    } catch (e) {
        alert('Gagal mengubah status pengikut tugas');
    }
}

// Dependencies Actions
function isAlreadyDependency(targetId) {
    return task.value.dependencies?.some(d => d.id === targetId);
}
async function addDependency() {
    if (!newDependencyId.value) return;
    try {
        const data = await taskStore.addDependency(task.value.id, newDependencyId.value);
        task.value.dependencies = data;
        newDependencyId.value = null;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menambahkan ketergantungan');
    }
}
async function deleteDependency(dependencyId) {
    if (!confirm('Hapus ketergantungan tugas ini?')) return;
    try {
        const data = await taskStore.removeDependency(task.value.id, dependencyId);
        task.value.dependencies = data;
    } catch (e) {
        alert('Gagal menghapus ketergantungan');
    }
}

// Custom Fields Actions
async function saveCustomFields() {
    try {
        const payload = Object.entries(customFieldValuesForm.value).map(([fieldId, value]) => ({
            field_id: parseInt(fieldId),
            value: value
        }));
        await taskStore.saveCustomFieldValues(task.value.id, payload);
    } catch (e) {
        console.error('Gagal menyimpan nilai kolom kustom', e);
    }
}

function statusLabel(status) {
    return { todo: 'To Do', in_progress: 'In Progress', review: 'Review', done: 'Done' }[status] || status;
}
function statusClass(status) {
    return { todo: 'badge-todo', in_progress: 'badge-in-progress', review: 'badge-review', done: 'badge-done' }[status] || 'badge';
}
function priorityClass(priority) {
    return { low: 'badge-low', medium: 'badge-medium', high: 'badge-high', urgent: 'badge-urgent' }[priority] || 'badge';
}
function formatDate(date) {
    return new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
}
function formatRelative(date) {
    const diff = Math.floor((new Date() - new Date(date)) / 1000);
    if (diff < 60) return 'Baru saja';
    if (diff < 3600) return `${Math.floor(diff / 60)} menit lalu`;
    if (diff < 86400) return `${Math.floor(diff / 3600)} jam lalu`;
    return new Date(date).toLocaleDateString('id-ID');
}
</script>
